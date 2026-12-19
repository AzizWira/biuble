<?php

namespace App\Http\Controllers;

use App\Services\NotificationCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = NotificationCenter::inbox($request->user());
        $readThrough = (clone $query)->max('id');
        $query->where('id', '<=', $readThrough ?? 0);
        if ($request->boolean('unread')) $query->whereNull('read_at');
        if (array_key_exists($request->string('category')->toString(), NotificationCenter::CATEGORIES)) $query->where('category', $request->string('category')->toString());
        return response()->view('notifications', ['notifications' => $query->latest('id')->paginate(20)->withQueryString(),
            'readThrough' => $readThrough,
            'categories' => NotificationCenter::CATEGORIES,
            'preferences' => DB::table('notification_preferences')->where('user_id', $request->user()->id)->pluck('push', 'category')])
            ->header('Cache-Control', 'no-store');
    }

    public function read(Request $request)
    {
        $data = $request->validate(['id' => 'nullable|integer|min:1', 'through' => 'required_without:id|nullable|integer|min:1']);
        $query = NotificationCenter::inbox($request->user());
        if (isset($data['id'])) {
            abort_unless((clone $query)->where('id', $data['id'])->exists(), 404);
            $query->where('id', $data['id']);
        } else $query->where('id', '<=', $data['through']);
        $query->whereNull('read_at')->update(['read_at' => now()]);
        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Notifikasi ditandai dibaca.');
    }

    public function preferences(Request $request)
    {
        $data = $request->validate(['push' => 'nullable|array', 'push.*' => [Rule::in(array_keys(NotificationCenter::CATEGORIES))]]);
        foreach (NotificationCenter::CATEGORIES as $key => $label) {
            DB::table('notification_preferences')->updateOrInsert(['user_id' => $request->user()->id, 'category' => $key],
                ['push' => in_array($key, $data['push'] ?? [], true)]);
        }
        return back()->with('status', 'Pilihan notifikasi perangkat disimpan. Riwayat notifikasi tetap tersedia.');
    }

    public static function validEndpoint(string $endpoint): bool
    {
        $url = parse_url($endpoint);
        if (! $url || ($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass']) || isset($url['fragment']) || (isset($url['port']) && $url['port'] !== 443)) return false;
        $host = strtolower($url['host'] ?? '');
        return in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com'], true)
            || str_ends_with($host, '.push.services.mozilla.com') || str_ends_with($host, '.notify.windows.com');
    }

    public function subscribe(Request $request)
    {
        abort_unless(config('webpush.public_key') && config('webpush.private_key'), 503, 'Notifikasi perangkat belum dikonfigurasi.');
        $data = $request->validate(['endpoint' => 'required|string|max:2048', 'keys.p256dh' => 'required|string|max:100', 'keys.auth' => 'required|string|max:32']);
        abort_unless(self::validEndpoint($data['endpoint']), 422, 'Alamat layanan push tidak didukung.');
        foreach (['p256dh' => 65, 'auth' => 16] as $key => $length) {
            $value = $data['keys'][$key];
            $decoded = base64_decode(strtr($value, '-_', '+/'), true);
            abort_unless(preg_match('/^[A-Za-z0-9_-]+={0,2}$/D', $value) && $decoded !== false && strlen($decoded) === $length
                && ($key !== 'p256dh' || ord($decoded[0]) === 4), 422, 'Kunci perangkat tidak valid.');
        }
        DB::transaction(function () use ($request, $data) {
            $user = \App\Services\Store::lockUser($request->user()->id);
            \App\Services\Store::writable($user);
            $hash = hash('sha256', $data['endpoint']);
            $existing = DB::table('push_subscriptions')->where('endpoint_hash', $hash)->lockForUpdate()->first();
            if ($existing && ((int) $existing->user_id !== $user->id || $existing->role !== $user->role)) {
                DB::table('push_subscriptions')->where('id', $existing->id)->delete();
            }
            abort_if(DB::table('push_subscriptions')->where('user_id', $user->id)->where('endpoint_hash', '!=', $hash)->count() >= 10, 422, 'Batas 10 perangkat tercapai. Nonaktifkan perangkat yang tidak digunakan.');
            DB::table('push_subscriptions')->updateOrInsert(['endpoint_hash' => $hash], [
                'user_id' => $user->id, 'endpoint' => $data['endpoint'], 'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'], 'role' => $user->role,
                'session_hash' => hash('sha256', $request->session()->getId()), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
        $request->session()->put('push_endpoint_hash', hash('sha256', $data['endpoint']));
        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:2048']);
        DB::table('push_subscriptions')->where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();
        $request->session()->forget('push_endpoint_hash');
        return response()->json(['ok' => true]);
    }
}
