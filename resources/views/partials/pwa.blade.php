<dialog class="confirm-dialog" data-pwa-help aria-labelledby="pwa-help-title">
    <div class="stack"><h2 id="pwa-help-title">Biuble di layar utamamu ♡</h2>
        <p data-pwa-help-text>Di menu browser, pilih Pasang aplikasi atau Tambahkan ke layar utama. Pada iPhone: buka Safari → Bagikan → Tambahkan ke Layar Utama.</p>
        <p>Setelah terpasang, buka Biuble dari ikonnya lalu aktifkan notifikasi perangkat di halaman Notifikasi.</p>
        <button type="button" class="button" data-pwa-close>Mengerti</button>
    </div>
</dialog>
<aside class="pwa-update" data-pwa-update hidden><span>Versi baru Biuble siap.</span><button class="button secondary" type="button" data-pwa-refresh>Muat ulang</button></aside>
<script src="{{ asset('pwa.js').'?v='.filemtime(public_path('pwa.js')) }}" defer
    data-push-bound="{{ session('push_endpoint_hash') ? '1' : '' }}" data-clear-push="{{ session('clear_device_notifications') ? '1' : '' }}"
    data-public-key="{{ config('webpush.private_key') ? config('webpush.public_key') : '' }}"
    data-subscribe="{{ route('notifications.subscribe') }}" data-unsubscribe="{{ route('notifications.unsubscribe') }}"></script>
