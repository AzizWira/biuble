<?php

namespace App\Observers;

use App\Models\{Order, OrderItem, Topup, Withdrawal, SupportMessage, SupportCase, LoginProof, User, AccountRemovalRequest};
use App\Services\NotificationCenter as N;
use App\Support\StoreLabels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StoreNotificationObserver
{
    public function created(Model $record): void { $this->changed($record, true); }
    public function updated(Model $record): void { $this->changed($record, false); }

    private function changed(Model $r, bool $new): void
    {
        $status = $r->status ?? 'pending';
        $label = StoreLabels::status($status);
        if ($r instanceof Order && ($new || $r->wasChanged('status'))) {
            N::send($r->user_id, "Pesanan {$r->reference}: {$label}.", 'orders', '/pesanan/'.$r->id, $r->id);
            N::staff("Pesanan {$r->reference}: {$label}.", 'orders', '/toko?bagian=pesanan', ['owner']);
        } elseif ($r instanceof OrderItem && ! $new && $r->wasChanged('status')) {
            // Akses siap dan refund sudah dikirim melalui Store::notify pada alur transaksi.
            if (in_array($status, ['waiting', 'review', 'refund_requested'], true)) {
                $roles = $r->delivery === 'invite' && $status !== 'refund_requested' ? ['owner', 'admin'] : ['owner'];
                N::staff('Item #'.$r->id.' perlu ditangani: '.$label.'.', 'orders', '/pesanan/'.$r->order_id, $roles);
            }
            if (in_array($status, ['waiting', 'review', 'cancelled'], true)) {
                N::send($r->order->user_id, 'Item #'.$r->id.': '.$label.'.', 'orders', '/pesanan/'.$r->order_id, $r->order_id);
            }
            if ($status === 'delivered' && $r->delivery !== 'stock') {
                $roles = $r->delivery === 'invite' ? ['owner', 'admin'] : ['owner'];
                N::staff('Akses item #'.$r->id.' sudah diserahkan.', 'orders', '/pesanan/'.$r->order_id, $roles);
            }
        } elseif ($r instanceof Order && ! $new && $r->wasChanged('method')) {
            N::send($r->user_id, 'Metode pembayaran pesanan '.$r->reference.' diperbarui.', 'orders', '/pesanan/'.$r->id, $r->id);
        } elseif ($r instanceof Topup && ($new || $r->wasChanged('status'))) {
            N::send($r->user_id, "Top-up {$r->reference}: {$label}.", 'wallet', '/saldo');
            N::staff("Top-up {$r->reference}: {$label}.", 'wallet', '/toko?bagian=topup', $r->method === 'manual' ? ['owner', 'admin'] : ['owner']);
        } elseif ($r instanceof Withdrawal && ($new || $r->wasChanged('status'))) {
            N::send($r->user_id, "Penarikan #{$r->id}: {$label}.", 'wallet', '/saldo');
            N::staff("Penarikan #{$r->id}: {$label}.", 'wallet', '/toko?bagian=penarikan', ['owner']);
        } elseif ($r instanceof LoginProof && ($new || ($r->wasChanged('status') && $status === 'submitted'))) {
            N::staff('Bukti login item #'.$r->order_item_id.' menunggu pemeriksaan.', 'support', '/bantuan/garansi');
        } elseif ($r instanceof SupportCase && ! $new && $r->wasChanged('status') && $status === 'waiting_owner') {
            N::staff('Pengajuan #'.$r->id.' menunggu keputusan owner.', 'support', '/bantuan/tiket/'.$r->id, ['owner']);
        } elseif ($r instanceof SupportMessage && $new) {
            $case = SupportCase::find($r->support_case_id);
            if ($case && $r->user_id === $case->user_id) {
                N::staff('Pesan reseller pada '.$case->kind.' #'.$case->id.'.', 'support', '/bantuan/tiket/'.$case->id);
            }
        } elseif ($r instanceof User && ! $new) {
            if ($r->wasChanged(['role', 'account_status'])) {
                // Jangan biarkan perangkat lama menerima informasi role yang sebelumnya dimiliki.
                DB::table('push_subscriptions')->where('user_id', $r->id)->delete();
                N::send($r->id, 'Role atau status akunmu telah diperbarui. Periksa halaman akun.', 'account', '/akun');
            }
            if ($r->wasChanged('approval')) {
                N::send($r->id, 'Pengajuan reseller: '.StoreLabels::status($r->approval).'.', 'account', '/akun');
                if ($r->approval === 'pending') N::staff('Ada pengajuan reseller baru untuk diperiksa.', 'account', '/toko?bagian=pengajuan', ['owner']);
            }
        } elseif ($r instanceof AccountRemovalRequest && ($new || $r->wasChanged('status'))) {
            N::staff('Pengajuan hapus akun #'.$r->id.': '.$label.'.', 'account', '/toko?bagian=penghapusan', ['owner']);
            if (! $new && $r->requested_by) N::send($r->requested_by, 'Pengajuan hapus akun #'.$r->id.': '.$label.'.', 'account', '/toko?bagian=pengajuan');
        }
    }
}
