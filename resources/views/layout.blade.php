<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#def3f3">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/icon-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>@yield('title') · Biuble</title>
    <link rel="icon" href="{{ asset('design/assets/ikon-tab.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('design/biuble.css') }}">
    <link rel="stylesheet" href="{{ asset('design/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('store.css').'?v='.filemtime(public_path('store.css')) }}">
    <link rel="stylesheet" href="{{ asset('pwa.css').'?v='.filemtime(public_path('pwa.css')) }}">
</head>
<body class="@yield('body')" @if(auth()->check() && auth()->user()->isReadOnly()) data-account-readonly="true" @endif>
<main class="store" data-badges-url="{{ auth()->check() ? route('updates') : '' }}" @if(auth()->check() && request()->routeIs('wallet', 'orders', 'orders.show', 'staff', 'notifications')) data-updates-url="{{ route('updates') }}" data-updates-version="{{ \App\Services\Store::updates(auth()->id()) }}" @unless(request()->routeIs('notifications')) data-payment-sync="{{ route('payments.sync') }}" @endunless @endif>
    <p class="notice" id="updates-notice" role="status" hidden>Ada perubahan status. <a href="{{ url()->full() }}">Muat ulang untuk melihatnya.</a></p>
    @if (!request()->routeIs('login', 'otp.*'))
    <header class="top">
        <a href="{{ route('catalog') }}"><img class="logo" src="{{ asset('design/assets/biuble-logo-transparent.png') }}" alt="Biuble"></a>
        <div class="toolbar header-controls">
            <button class="button secondary header-icon" type="button" data-pwa-install aria-label="Pasang aplikasi Biuble" title="Pasang aplikasi Biuble">@include('partials.install-icon')</button>
            <button class="button secondary header-menu-toggle header-icon" type="button" data-header-menu-toggle aria-controls="header-menu" aria-expanded="false" aria-label="Buka menu"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <div class="header-menu toolbar" id="header-menu">
            @auth
                <a class="button secondary notification-nav" href="{{ route('notifications') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg> Notifikasi <span class="nav-badge" data-badge="notifications" @if(empty($navBadges['notifications'])) hidden @endif>{{ ($navBadges['notifications'] ?? 0) > 99 ? '99+' : ($navBadges['notifications'] ?? 0) }}</span></a>
                @if (in_array(auth()->user()->role, ['owner', 'admin']))
                    <a class="button secondary" href="{{ route('staff') }}"><svg class="icon header-mobile-icon" aria-hidden="true"><use href="{{ asset('design/assets/ikon.svg') }}#pesanan"></use></svg>Kelola toko</a>
                @endif
                @if(auth()->user()->role === 'reseller')
                <button class="button secondary information-open" type="button" data-information-open><svg class="icon header-mobile-icon" aria-hidden="true"><use href="{{ asset('design/assets/ikon.svg') }}#bantuan"></use></svg>Pusat informasi <span class="nav-badge" data-badge="informasi" @if(empty($navBadges['informasi'])) hidden @endif>{{ min(99, $navBadges['informasi'] ?? 0) }}{{ ($navBadges['informasi'] ?? 0) > 99 ? '+' : '' }}</span></button>
                @endif
                @php
                    $profileColors = ['#f7c9b9','#d9f0e6','#eee4fb','#ffedb7','#def3f3','#fbe4ef','#eaf4ff'];
                @endphp
                <a class="button secondary header-profile" style="--profile-color:{{ $profileColors[crc32((string) auth()->id()) % count($profileColors)] }}" href="{{ route('account') }}" aria-label="Akun" title="Akun"><svg class="icon" aria-hidden="true"><use href="{{ asset('design/assets/ikon.svg') }}#akun"></use></svg><span>Akun</span></a>
            @else
                <a class="button secondary" href="{{ route('login') }}"><svg class="icon header-mobile-icon" aria-hidden="true"><use href="{{ asset('design/assets/ikon.svg') }}#akun"></use></svg>Masuk</a>
            @endauth
            </div>
        </div>
    </header>
    @endif
    @if (!request()->routeIs('login', 'otp.*'))
    <nav class="dock" aria-label="Navigasi utama">
        @php
            $staffNavigation = auth()->check() && in_array(auth()->user()->role, ['owner', 'admin'], true);
            $navigation = $staffNavigation
                ? ['staff' => ['Kelola toko', 'pesanan'], 'catalog' => ['Katalog', 'katalog'], 'account' => ['Akun', 'akun']]
                : ['catalog' => ['Katalog', 'katalog'], 'cart' => ['Keranjang', 'keranjang'], 'wallet' => ['Saldo', 'saldo'], 'orders' => ['Pesanan', 'pesanan'], 'account' => ['Akun', 'akun']];
        @endphp
        @foreach ($navigation as $route => [$label, $icon])
            <a href="{{ route($route) }}" @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif>
                <svg class="icon" aria-hidden="true"><use href="{{ asset('design/assets/ikon.svg') }}#{{ $icon }}"></use></svg><span>{{ $label }}</span>@auth<span class="nav-badge" data-badge="{{ $route }}" @if(empty($navBadges[$route])) hidden @endif>{{ ($navBadges[$route] ?? 0) > 99 ? '99+' : ($navBadges[$route] ?? 0) }}</span>@endauth
            </a>
        @endforeach
    </nav>
    @endif
    @if(auth()->check() && auth()->user()->isReadOnly())
    <aside class="notice readonly-notice" role="status"><strong>Status akun: {{ \App\Support\StoreLabels::accountStatus(auth()->user()->account_status) }} · Hanya lihat</strong><p>Kamu tetap bisa melihat data yang tersedia untuk akunmu. Perubahan data dan transaksi baru dibatasi; hubungi owner untuk mengaktifkan kembali akses.</p>@if(auth()->user()->account_status_reason)<p>Alasan: {{ auth()->user()->account_status_reason }}</p>@endif</aside>
    @endif
    @if (session('status') && !session('stock_feedback_target'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any() && !session('stock_feedback_target'))
        <div class="notice form-error" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    @yield('content')

</main>
@unless(request()->routeIs('login', 'otp.*') || request()->boolean('invoice'))
    @include('partials.whatsapp')
@endunless
@include('partials.information-dialog')
<dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title" aria-describedby="confirm-copy">
    <form method="dialog" class="stack">
        <h2 id="confirm-title">Konfirmasi tindakan</h2>
        <p id="confirm-copy"></p>
        <div class="confirm-actions">
            <button class="button secondary" value="cancel" autofocus>Batal</button>
            <button class="button" value="accept" data-confirm-accept>Lanjutkan</button>
        </div>
    </form>
</dialog>
<script src="{{ asset('shop.js').'?v='.filemtime(public_path('shop.js')) }}" defer></script>
@include('partials.pwa')
</body></html>


