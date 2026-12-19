<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationCenter
{
    public const CATEGORIES = [
        'orders' => 'Pesanan & pembayaran', 'wallet' => 'Saldo & penarikan',
        'support' => 'Garansi, laporan & bukti login', 'account' => 'Akun & persetujuan',
        'stock' => 'Stok & katalog', 'information' => 'Pengumuman & promo',
    ];

    public static function inbox(User $user)
    {
        return DB::table('store_notifications')->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('audience_role')->orWhere('audience_role', $user->role));
    }

    public static function send(int $userId, string $message, string $category = 'account', string $url = '/akun',
        ?int $order = null, ?int $case = null, ?string $key = null): void
    {
        $user = User::find($userId);
        if (! $user || $user->isArchived()) return;
        DB::transaction(function () use ($user, $message, $category, $url, $order, $case, $key) {
            $values = ['user_id' => $user->id, 'message' => mb_substr($message, 0, 255),
                'category' => $category, 'url' => $url, 'audience_role' => $user->role,
                'order_id' => $order, 'support_case_id' => $case, 'created_at' => now(),
                'event_key' => $key ? hash('sha256', $user->id.':'.$key) : null];
            if ($key) {
                if (! DB::table('store_notifications')->insertOrIgnore($values)) return;
                $id = DB::table('store_notifications')->where('event_key', $values['event_key'])->value('id');
            } else {
                $id = DB::table('store_notifications')->insertGetId($values);
            }
            if (DB::table('notification_preferences')->where('user_id', $user->id)->where('category', $category)->where('push', false)->exists()) return;
            $subscriptions = DB::table('push_subscriptions')->where('user_id', $user->id)
                ->where('role', $user->role)->orderBy('id')->lockForUpdate()->pluck('id');
            foreach ($subscriptions as $subscription) {
                DB::table('push_deliveries')->insert(['notification_id' => $id, 'subscription_id' => $subscription,
                    'available_at' => now(), 'created_at' => now()]);
            }
        }, 3);
    }

    public static function staff(string $message, string $category, string $url, array $roles = ['owner', 'admin'], ?string $key = null): void
    {
        User::whereIn('role', $roles)->where('account_status', 'active')->where('id', '!=', auth()->id() ?? 0)
            ->eachById(fn ($user) => self::send($user->id, $message, $category, $url, key: $key));
    }
}
