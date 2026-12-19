<?php

namespace App\Services;

use App\Models\{Announcement, Promotion, User, Order, OrderItem, Variant};

class NotificationReminders
{
    public function run(): void
    {
        Announcement::live()->eachById(function ($a) {
            User::where('role', 'reseller')->where('approval', 'approved')->where('account_status', 'active')
                ->eachById(fn ($u) => NotificationCenter::send($u->id, 'Pengumuman: '.$a->title, 'information', '/pusat-informasi', key: 'announcement:'.$a->id.':'.$a->revision));
        });
        Promotion::live()->eachById(function ($p) {
            User::where('role', 'reseller')->where('approval', 'approved')->where('account_status', 'active')
                ->eachById(fn ($u) => NotificationCenter::send($u->id, 'Promo sedang berlangsung: '.$p->title, 'information', '/diskon', key: 'promotion:'.$p->id.':'.$p->starts_at->timestamp));
        });
        Order::where('status', 'pending')->whereBetween('expires_at', [now(), now()->addMinutes(15)])
            ->eachById(fn ($o) => NotificationCenter::send($o->user_id, 'Batas pembayaran pesanan '.$o->reference.' kurang dari 15 menit.', 'orders', '/pesanan/'.$o->id, $o->id, key: 'payment-due:'.$o->id));
        OrderItem::where('status', 'delivered')->where('login_proof_required', true)->whereDoesntHave('loginProof')
            ->whereBetween('delivered_at', [now()->subDays(2), now()->subHours(20)])->with('order')->eachById(function ($item) {
                $deadline = $item->loginProofDeadline();
                $expired = $deadline->isPast();
                $message = $expired
                    ? 'Batas unggah bukti login item #'.$item->id.' sudah berakhir dan bukti belum dikirim.'
                    : 'Segera unggah bukti login item #'.$item->id.'. Batas 24 jam akan berakhir.';
                $key = ($expired ? 'proof-expired:' : 'proof-due:').$item->id.':'.$deadline->timestamp;
                NotificationCenter::send($item->order->user_id, $message, 'support', '/pesanan/'.$item->order_id, $item->order_id, key: $key);
            });
        OrderItem::where('status', 'delivered')->whereBetween('ends_at', [now()->subDay(), now()->addDays(3)])->with('order')->eachById(function ($i) {
            $ended = $i->ends_at->isPast();
            $key = ($ended ? 'access-ended:' : 'access-due:').$i->id.':'.$i->ends_at->timestamp;
            NotificationCenter::send($i->order->user_id, 'Masa akses item #'.$i->id.($ended ? ' sudah berakhir.' : ' berakhir dalam 3 hari atau kurang.'), 'orders', '/pesanan/'.$i->order_id, $i->order_id, key: $key);
            if ($i->stock_slot_id) NotificationCenter::staff('Item #'.$i->id.($ended ? ': masa akses selesai, periksa stok sebelum dijual kembali.' : ': masa akses hampir berakhir.'), 'stock', '/toko?bagian=stok', key: $key);
        });
        Variant::where('active', true)->where('delivery', 'stock')->whereHas('product', fn ($q) => $q->where('active', true))
            ->withAvailableStock()->eachById(function ($v) {
                if ($v->available_stock <= 2) NotificationCenter::staff('Stok varian #'.$v->id.' tersisa '.$v->available_stock.' slot.', 'stock', '/toko?bagian=stok',
                    key: 'low-stock:'.$v->id.':'.$v->available_stock.':'.now()->toDateString());
            });
    }
}
