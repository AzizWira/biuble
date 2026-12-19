<?php

namespace Tests\Feature;

use App\Models\{Announcement, User};
use App\Services\{NotificationCenter as N, NotificationReminders, PushSender, Wallet};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private function subscription(User $user): int
    {
        return DB::table('push_subscriptions')->insertGetId(['user_id' => $user->id,
            'role' => $user->role, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.Str::random(12),
            'endpoint_hash' => hash('sha256', Str::random(32)), 'public_key' => 'test', 'auth_token' => 'test',
            'session_hash' => 'test', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_inbox_and_read_receipts_are_owned_and_role_scoped(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $buyer = User::factory()->create(['approval' => 'approved']);
        N::send($owner->id, 'Kabar rahasia owner');
        N::send($buyer->id, 'Kabar reseller');
        $foreign = N::inbox($owner)->value('id');
        $own = N::inbox($buyer)->value('id');
        $this->actingAs($buyer)->get('/notifikasi')->assertOk()->assertSee('Kabar reseller')->assertDontSee('Kabar rahasia owner');
        $this->postJson('/notifikasi/dibaca', ['id' => $foreign])->assertNotFound();
        $this->postJson('/notifikasi/dibaca', ['id' => $own])->assertOk();
        $this->assertNotNull(N::inbox($buyer)->value('read_at'));
        $this->assertNull(N::inbox($owner)->value('read_at'));
        $owner->forceFill(['role' => 'reseller'])->save();
        $this->actingAs($owner)->get('/notifikasi')->assertOk()->assertDontSee('Kabar rahasia owner');
        $this->get('/akun')->assertOk()->assertDontSee('Kabar rahasia owner');
    }

    public function test_notifications_and_outbox_rollback_together_and_event_keys_deduplicate(): void
    {
        $user = User::factory()->create(); $this->subscription($user);
        DB::beginTransaction();
        N::send($user->id, 'Dibatalkan transaksi', key: 'rollback');
        DB::rollBack();
        $this->assertDatabaseCount('store_notifications', 0);
        $this->assertDatabaseCount('push_deliveries', 0);
        N::send($user->id, 'Satu pengingat', key: 'once');
        N::send($user->id, 'Satu pengingat', key: 'once');
        $this->assertDatabaseCount('store_notifications', 1);
        $this->assertDatabaseCount('push_deliveries', 1);
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'category' => 'information', 'push' => false]);
        N::send($user->id, 'Pengumuman tetap di inbox', 'information');
        $this->assertDatabaseCount('store_notifications', 2);
        $this->assertDatabaseCount('push_deliveries', 1);
    }

    public function test_subscription_rejects_private_endpoints_and_other_users_cannot_remove_it(): void
    {
        config(['webpush.public_key' => 'test', 'webpush.private_key' => 'test']);
        $user = User::factory()->create();
        $encode = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $data = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/test', 'keys' => ['p256dh' => $encode(chr(4).str_repeat('x', 64)), 'auth' => $encode(str_repeat('a', 16))]];
        foreach (['https://127.0.0.1/test', 'https://fcm.googleapis.com.evil.test/test', 'http://fcm.googleapis.com/test', 'https://fcm.googleapis.com:8443/test', 'https://user@fcm.googleapis.com/test'] as $endpoint) {
            $this->actingAs($user)->postJson('/notifikasi/perangkat', array_replace($data, ['endpoint' => $endpoint]))->assertUnprocessable();
        }
        $this->postJson('/notifikasi/perangkat', $data)->assertOk();
        $other = User::factory()->create();
        $this->actingAs($other)->deleteJson('/notifikasi/perangkat', ['endpoint' => $data['endpoint']])->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
        // Signing in again binds this browser's subscription to the current session.
        $this->actingAs($user)->postJson('/notifikasi/perangkat', $data)->assertOk();
        $this->actingAs($user)->post('/keluar')->assertRedirect();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_payment_events_reach_only_relevant_roles_and_do_not_repeat_on_touch(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['approval' => 'approved']);
        $other = User::factory()->create();
        $topup = app(Wallet::class)->topup($buyer, ['amount' => 10000, 'method' => 'manual'], (string) Str::uuid(), 'test.jpg');
        foreach ([$owner, $admin, $buyer] as $user) $this->assertSame(1, N::inbox($user)->count());
        $this->assertSame(0, N::inbox($other)->count());
        $topup->touch();
        $this->assertSame(1, N::inbox($buyer)->count());
        app(Wallet::class)->approveTopup($topup->id, 'approve');
        $this->assertSame(2, N::inbox($buyer)->count());
        $this->assertStringContainsString('Sudah dibayar', N::inbox($buyer)->latest('id')->value('message'));
    }

    public function test_scheduled_announcements_only_publish_when_live_and_once_per_revision(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $buyer = User::factory()->create(['approval' => 'approved']);
        $a = Announcement::create(['user_id' => $owner->id, 'title' => 'Info mendatang', 'body' => 'Isi', 'published' => true, 'starts_at' => now()->addHour(), 'ends_at' => now()->addDay()]);
        app(NotificationReminders::class)->run();
        $this->assertSame(0, N::inbox($buyer)->count());
        $this->travel(2)->hours();
        app(NotificationReminders::class)->run(); app(NotificationReminders::class)->run();
        $this->assertSame(1, N::inbox($buyer)->count());
        $a->increment('revision');
        app(NotificationReminders::class)->run();
        $this->assertSame(2, N::inbox($buyer)->count());
    }

    public function test_push_retries_then_succeeds_and_expired_subscription_is_removed(): void
    {
        config(['webpush.public_key' => 'test', 'webpush.private_key' => 'test']);
        $user = User::factory()->create(); $this->subscription($user);
        N::send($user->id, 'Privat: jangan kirim detail ke layar kunci');
        $sender = \Mockery::mock(PushSender::class)->makePartial();
        $sender->shouldReceive('send')->once()->withArgs(fn ($s, $payload) => !str_contains($payload['body'], 'Privat'))->andReturn('retry');
        $sender->drain();
        $this->assertDatabaseHas('push_deliveries', ['status' => 'pending', 'attempts' => 1]);
        $this->travel(3)->minutes();
        $sender->shouldReceive('send')->once()->andReturn('sent');
        $sender->drain();
        $this->assertDatabaseHas('push_deliveries', ['status' => 'sent', 'attempts' => 2]);
        N::send($user->id, 'Perangkat lama');
        $sender->shouldReceive('send')->once()->andReturn('expired');
        $sender->drain();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_read_notifications_do_not_push_and_read_all_respects_snapshot(): void
    {
        config(['webpush.public_key' => 'test', 'webpush.private_key' => 'test']);
        $user = User::factory()->create(); $this->subscription($user);
        N::send($user->id, 'Lama'); $id = N::inbox($user)->max('id');
        N::send($user->id, 'Baru');
        $this->actingAs($user)->postJson('/notifikasi/dibaca', ['through' => $id])->assertOk();
        $this->assertSame(1, N::inbox($user)->whereNull('read_at')->count());
        $sender = \Mockery::mock(PushSender::class)->makePartial();
        $sender->shouldReceive('send')->once()->andReturn('sent');
        $sender->drain();
        $this->assertDatabaseHas('push_deliveries', ['notification_id' => $id, 'status' => 'skipped']);
    }

    public function test_pwa_manifest_icons_and_page_are_available_without_caching_private_data(): void
    {
        $this->get('/')->assertOk()->assertSee('manifest.webmanifest')->assertSee('pwa.js');
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $size = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], $size[0].'x'.$size[1]);
        }
        $worker = file_get_contents(public_path('sw.js'));
        $this->assertStringNotContainsString('cache.put(', $worker);
        $this->assertStringContainsString("cache.add('/offline.html')", $worker);
    }
}
