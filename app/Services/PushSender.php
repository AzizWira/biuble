<?php

namespace App\Services;

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\{WebPush, Subscription};

class PushSender
{
    public function __construct(private readonly ?\Psr\Http\Client\ClientInterface $http = null) {}

    public function send(object $subscription, array $payload): string
    {
        if (! NotificationController::validEndpoint($subscription->endpoint)) return 'expired';
        $client = new WebPush(['VAPID' => ['subject' => config('webpush.subject'),
            'publicKey' => config('webpush.public_key'), 'privateKey' => config('webpush.private_key')]],
            ['TTL' => 3600, 'urgency' => 'normal'], $this->http ?? new \GuzzleHttp\Client(['timeout' => 10, 'connect_timeout' => 5, 'allow_redirects' => false]));
        $report = $client->sendOneNotification(Subscription::create([
            'endpoint' => $subscription->endpoint, 'publicKey' => $subscription->public_key,
            'authToken' => $subscription->auth_token, 'contentEncoding' => 'aes128gcm',
        ]), json_encode($payload, JSON_THROW_ON_ERROR));
        return $report->isSuccess() ? 'sent' : ($report->isSubscriptionExpired() ? 'expired' : 'retry');
    }

    public function drain(): void
    {
        if (! config('webpush.public_key') || ! config('webpush.private_key')) return;
        DB::table('push_deliveries')->where('status', 'sending')->where('available_at', '<', now()->subMinutes(10))->update(['status' => 'pending']);
        foreach (DB::table('push_deliveries')->where('status', 'pending')->where('available_at', '<=', now())->orderBy('id')->limit(50)->get() as $job) {
            if ($job->attempts >= 5) {
                DB::table('push_deliveries')->where('id', $job->id)->update(['status' => 'failed']);
                continue;
            }
            if (! DB::table('push_deliveries')->where('id', $job->id)->where('status', 'pending')->where('attempts', $job->attempts)->where('available_at', '<=', now())->update(['status' => 'sending', 'available_at' => now(), 'attempts' => $job->attempts + 1])) continue;
            $n = DB::table('store_notifications')->find($job->notification_id);
            $s = DB::table('push_subscriptions')->find($job->subscription_id);
            $user = $s ? \App\Models\User::find($s->user_id) : null;
            $skip = ! $n || ! $s || ! $user || $user->isArchived() || $n->read_at || $n->user_id !== $s->user_id
                || $n->audience_role !== $user->role || $s->role !== $user->role || $job->created_at < now()->subDay()->toDateTimeString();
            if (! $skip) $skip = DB::table('notification_preferences')->where('user_id', $user->id)->where('category', $n->category)->where('push', false)->exists();
            if ($skip) {
                DB::table('push_deliveries')->where('id', $job->id)->update(['status' => 'skipped']);
                continue;
            }
            try {
                $result = $this->send($s, ['title' => 'Biuble · '.(NotificationCenter::CATEGORIES[$n->category] ?? 'Notifikasi'),
                    'body' => 'Ada pembaruan untuk akunmu. Buka Biuble untuk melihat detail.',
                    'url' => '/notifikasi', 'tag' => 'biuble-'.$n->id]);
            } catch (\Throwable $exception) {
                // Endpoint dan kunci perangkat tidak ditulis ke log.
                \Illuminate\Support\Facades\Log::warning('Push belum terkirim.', ['delivery_id' => $job->id, 'error_type' => get_class($exception)]);
                $result = 'retry';
            }
            if ($result === 'expired') {
                DB::table('push_subscriptions')->where('id', $s->id)->delete();
            } else {
                DB::table('push_deliveries')->where('id', $job->id)->update([
                    'status' => $result === 'sent' ? 'sent' : ($job->attempts >= 4 ? 'failed' : 'pending'),
                    'available_at' => now()->addMinutes(2 ** ($job->attempts + 1)),
                ]);
            }
        }
        DB::table('push_deliveries')->whereIn('status', ['sent', 'failed', 'skipped'])->where('created_at', '<', now()->subDays(30))->delete();
    }
}
