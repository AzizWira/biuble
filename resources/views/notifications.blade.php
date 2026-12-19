@extends('layout')
@section('title', 'Notifikasi')
@section('content')
<section class="panel stack notification-intro">
    <div class="toolbar notification-heading"><div><h1>Notifikasi</h1><p>Pembaruan untuk akun Biuble kamu.</p></div><span class="notification-art" aria-hidden="true">♡</span></div>
    <p>Menandai dibaca hanya menghapus tanda kabar baru. Pesanan atau pengajuan yang masih perlu ditangani tetap ada di menu tugas.</p>
    <div class="notification-controls">
        <button type="button" class="button" data-pwa-install>@include('partials.install-icon') Pasang Aplikasi</button>
        <label class="push-switch"><span>Notifikasi</span><input type="checkbox" role="switch" data-push-switch aria-label="Notifikasi perangkat" disabled><span class="switch-track" aria-hidden="true"></span></label>
    </div>
    <p data-push-status role="status" aria-live="polite">Notifikasi perangkat bersifat opsional. Riwayat di bawah tetap tersedia.</p>
    <details><summary>Atur kabar yang masuk ke perangkat</summary>
        <form method="post" action="{{ route('notifications.preferences') }}" class="stack">@csrf
            @foreach($categories as $key => $label)
                <label class="check"><input type="checkbox" name="push[]" value="{{ $key }}" @checked($preferences[$key] ?? true)> {{ $label }}</label>
            @endforeach
            <button class="button secondary">Simpan pilihan</button>
        </form>
    </details>
</section>
<section class="panel stack">
    <form method="get" class="toolbar">
        <label class="field">Kategori <select name="category"><option value="">Semua kabar</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label class="check"><input type="checkbox" name="unread" value="1" @checked(request()->boolean('unread'))> Belum dibaca saja</label>
        <button class="button secondary">Tampilkan</button>
    </form>
    @if($notifications->count())
        <form method="post" action="{{ route('notifications.read') }}">@csrf
            <input type="hidden" name="through" value="{{ $readThrough }}">
            <button class="button secondary">Tandai semua dibaca</button>
        </form>
    @endif
    <div class="stack notification-list">
        @forelse($notifications as $n)
        <article class="notification-card {{ $n->read_at ? 'is-read' : 'is-unread' }}" data-category="{{ $n->category }}">
            <span class="notification-dot" aria-hidden="true">{{ $n->read_at ? '✓' : '!' }}</span>
            <div class="stack notification-copy">
                <span class="muted">{{ $categories[$n->category] ?? 'Kabar Biuble' }} · {{ \App\Support\StoreLabels::date($n->created_at) }}</span>
                <strong>{{ $n->message }}</strong>
                <div class="toolbar">
                    <a class="button secondary" href="{{ $n->url ?: ($n->support_case_id ? '/bantuan/tiket/'.$n->support_case_id : ($n->order_id ? '/pesanan/'.$n->order_id : '/akun')) }}">Lihat detail</a>
                    @if(!$n->read_at)<form method="post" action="{{ route('notifications.read') }}">@csrf<input type="hidden" name="id" value="{{ $n->id }}"><button class="button secondary">Tandai dibaca</button></form>@else<span class="muted">Sudah dibaca</span>@endif
                </div>
            </div>
        </article>
        @empty
        <div class="notification-empty"><span aria-hidden="true">♡</span><h2>Belum ada kabar di sini</h2><p>Pembaruan yang sesuai dengan akunmu akan muncul di sini.</p></div>
        @endforelse
    </div>
    {{ $notifications->links() }}
</section>
@endsection
