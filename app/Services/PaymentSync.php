<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PaymentSync
{
    public function forUser(User $user): void
    {
        $doku = app(Doku::class);
        if (! $doku->available()) return;
        $query = Payment::where('status', 'pending')->whereNotNull('url')->where('created_at', '>=', now()->subDays(14));
        if (! in_array($user->role, ['owner', 'admin'], true)) {
            $query->where(function ($query) use ($user) {
                $query->where(fn ($q) => $q->where('kind', 'order')->whereIn('target_id', DB::table('orders')->where('user_id', $user->id)->select('id')))
                    ->orWhere(fn ($q) => $q->where('kind', 'topup')->whereIn('target_id', DB::table('topups')->where('user_id', $user->id)->select('id')));
            });
        }
        foreach ($query->orderBy('updated_at')->limit(3)->get() as $payment) {
            if (! Cache::add('doku:auto-check:'.$payment->id, true, 20)) continue;
            try {
                $doku->reconcile($payment);
            } catch (\Throwable $exception) {
                report($exception);
            } finally {
                $payment->touch();
            }
        }
    }
}
