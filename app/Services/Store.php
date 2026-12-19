<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Store
{
    public static function setting(string $key, string $default = ''): string
    {
        return (string) (DB::table('store_settings')->where('key', $key)->value('value') ?? $default);
    }

    public static function balances(int $userId): array
    {
        $balances = array_fill_keys(['topup', 'cancellation', 'refund'], 0);
        foreach (DB::table('wallet_entries')->where('user_id', $userId)
            ->selectRaw('source, SUM(amount) AS balance')->groupBy('source')->get() as $row) {
            $balances[$row->source] = (int) $row->balance;
        }

        return $balances;
    }

    public static function lockUser(int $id): User
    {
        return User::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public static function writable(User $user): void
    {
        abort_if($user->isReadOnly(), 403, 'Akun ini hanya dapat melihat data. Hubungi owner untuk mengaktifkan kembali akses perubahan.');
    }

    public static function reseller(User $user): void
    {
        abort_unless($user->role === 'reseller' && $user->approval === 'approved', 403,
            'Akun reseller harus disetujui sebelum bertransaksi.');
    }

    public static function staff(): void
    {
        abort_unless(in_array(Auth::user()->role, ['owner', 'admin'], true), 403);
    }

    public static function owner(): void
    {
        abort_unless(Auth::user()->role === 'owner', 403);
    }

    public static function entry(int $user, string $source, int $amount, string $key, string $note): void
    {
        DB::table('wallet_entries')->insert([
            'user_id' => $user, 'source' => $source, 'amount' => $amount, 'key' => $key,
            'note' => $note, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function debit(int $user, int $amount, string $key): void
    {
        $balances = self::balances($user);
        self::check(array_sum($balances) >= $amount, 'Saldo belum cukup. Top-up dulu atau pilih DOKU.');
        foreach (['refund', 'cancellation', 'topup'] as $source) {
            $take = min($balances[$source], $amount);
            if ($take > 0) {
                self::entry($user, $source, -$take, $key.':'.$source, 'Pembayaran pesanan');
                $amount -= $take;
            }
        }
    }

    public static function fee(int $amount, string $flow, string $method): int
    {
        return PaymentSettings::fee($amount, $flow, $method);
    }

    public static function check(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['store' => $message]);
        }
    }

    public static function audit(string $action, string $subject): void
    {
        DB::table('store_audits')->insert([
            'actor_id' => Auth::id(), 'action' => $action, 'subject' => $subject, 'created_at' => now(),
        ]);
        if (in_array($action, ['category_create', 'product_save', 'variant_save', 'stock_create', 'stock_checked', 'catalog_removed', 'promotion_save', 'promotion_remove', 'settings_save', 'admin_create', 'account_removed', 'account_role_changed', 'account_status_changed'], true)) {
            NotificationCenter::staff(\App\Support\StoreLabels::activity($action).'.',
                str_starts_with($action, 'promotion') ? 'information' : (in_array($action, ['category_create', 'product_save', 'variant_save', 'stock_create', 'stock_checked', 'catalog_removed']) ? 'stock' : 'account'),
                '/toko?bagian=aktivitas', ['owner']);
        }
    }

    public static function notify(int $user, string $message, ?int $order = null, ?int $case = null, ?string $category = null): void
    {
        NotificationCenter::send($user, $message, $category ?? ($case ? 'support' : ($order ? 'orders' : 'account')),
            $case ? '/bantuan/tiket/'.$case : ($order ? '/pesanan/'.$order : '/akun'), $order, $case);
    }

    public static function updates(int $user): string
    {
        $staff = in_array(DB::table('users')->where('id', $user)->value('role'), ['owner', 'admin'], true);
        $staffUpdates = [];
        if ($staff) {
            foreach (['orders', 'order_items', 'topups', 'withdrawals'] as $table) {
                $staffUpdates[$table] = DB::table($table)->selectRaw('status, COUNT(*) as total, MAX(updated_at) as last_change')->groupBy('status')->orderBy('status')->get();
            }
        }
        return hash('sha256', json_encode([
            $staffUpdates,
            DB::table('users')->where('id',$user)->first(['account_status','account_status_reason']),
            DB::table('orders')->where('user_id', $user)->orderByDesc('id')->limit(30)->get(['id', 'status']),
            DB::table('order_items')->whereIn('order_id', DB::table('orders')->where('user_id', $user)->select('id'))
                ->orderByDesc('id')->limit(100)->get(['id', 'status']),
            DB::table('topups')->where('user_id', $user)->orderByDesc('id')->limit(30)->get(['id', 'status']),
            DB::table('withdrawals')->where('user_id', $user)->orderByDesc('id')->limit(30)->get(['id', 'status']),
            DB::table('wallet_entries')->where('user_id', $user)->max('id'),
            DB::table('store_notifications')->where('user_id', $user)->max('id'),
        ], JSON_THROW_ON_ERROR));
    }
}

