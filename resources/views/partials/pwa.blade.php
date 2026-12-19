<dialog class="confirm-dialog" data-pwa-help aria-labelledby="pwa-help-title">
    <div class="stack"><h2 id="pwa-help-title">Biuble di layar utamamu ♡</h2>
        <p data-pwa-help-text>Di menu browser, pilih Pasang aplikasi atau Tambahkan ke layar utama. Pada iPhone: buka Safari → Bagikan → Tambahkan ke Layar Utama.</p>
        <p>Setelah terpasang, buka Biuble dari ikonnya lalu aktifkan notifikasi perangkat di halaman Notifikasi.</p>
        <button type="button" class="button" data-pwa-close>Mengerti</button>
    </div>
</dialog>
<aside class="pwa-install-offer" data-install-offer hidden aria-label="Pasang Biuble">
    <img src="{{ asset('design/assets/biuble-logo-transparent.png') }}" alt="">
    <div><strong>Biuble, satu ketukan saja.</strong><p>Pasang aplikasi di layar utama untuk akses pesanan dan kabar terbaru.</p>
        <div class="toolbar"><button type="button" class="button" data-pwa-install>@include('partials.install-icon') Pasang Aplikasi</button><button class="offer-later" type="button" data-install-later>Nanti saja</button></div>
    </div>
</aside>
<aside class="pwa-update" data-pwa-update hidden><span>Versi baru Biuble siap.</span><button class="button secondary" type="button" data-pwa-refresh>Muat ulang</button></aside>
<script src="{{ asset('pwa.js').'?v='.filemtime(public_path('pwa.js')) }}" defer
    data-user="{{ auth()->id() }}" data-push-bound="{{ session('push_endpoint_hash') ? '1' : '' }}" data-clear-push="{{ session('clear_device_notifications') ? '1' : '' }}"
    data-public-key="{{ config('webpush.private_key') ? config('webpush.public_key') : '' }}"
    data-subscribe="{{ route('notifications.subscribe') }}" data-unsubscribe="{{ route('notifications.unsubscribe') }}"></script>
