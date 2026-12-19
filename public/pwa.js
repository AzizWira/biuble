(() => {
    'use strict';
    const script = document.currentScript;
    const config = script.dataset;
    const status = document.querySelector('[data-push-status]');
    const enable = document.querySelector('[data-push-enable]');
    const disable = document.querySelector('[data-push-disable]');
    const install = document.querySelector('[data-pwa-install]');
    const help = document.querySelector('[data-pwa-help]');
    const readonly = document.body.dataset.accountReadonly === 'true';
    const tell = message => { if (status) status.textContent = message; };
    const installed = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    let deferredInstall;
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault(); deferredInstall = event;
        if (install && !installed()) install.hidden = false;
    });
    if (install) install.hidden = installed();
    window.addEventListener('appinstalled', () => { if (install) install.hidden = true; deferredInstall = null; });
    install?.addEventListener('click', async () => {
        if (deferredInstall) {
            await deferredInstall.prompt(); await deferredInstall.userChoice; deferredInstall = null;
        } else help?.showModal();
    });
    document.querySelector('[data-pwa-close]')?.addEventListener('click', () => help.close());
    if (!window.isSecureContext || !('serviceWorker' in navigator)) {
        tell('Pemasangan dan push memerlukan HTTPS atau localhost. Riwayat notifikasi tetap bisa dibaca.');
        if (enable) enable.disabled = true;
        return;
    }
    const ready = navigator.serviceWorker.register('/sw.js', {updateViaCache: 'none'}).then(async registration => {
        const showUpdate = () => { document.querySelector('[data-pwa-update]').hidden = false; };
        if (registration.waiting) showUpdate();
        registration.addEventListener('updatefound', () => {
            const worker = registration.installing;
            worker?.addEventListener('statechange', () => { if (worker.state === 'installed' && navigator.serviceWorker.controller) showUpdate(); });
        });
        document.querySelector('[data-pwa-refresh]')?.addEventListener('click', () => {
            navigator.serviceWorker.addEventListener('controllerchange', () => location.reload(), {once: true});
            registration.waiting?.postMessage('SKIP_WAITING');
        });
        return navigator.serviceWorker.ready;
    });
    async function api(url, method, data) {
        const response = await fetch(url, {method, credentials: 'same-origin', headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
        }, body: JSON.stringify(data)});
        if (!response.ok) throw new Error(response.status === 419 ? 'Sesi berakhir. Muat ulang lalu coba lagi.' : 'Pengaturan belum tersimpan. Periksa koneksi dan coba lagi.');
    }
    const base64 = value => {
        const raw = atob(value.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - value.length % 4) % 4));
        return Uint8Array.from(raw, c => c.charCodeAt(0));
    };
    const supported = 'PushManager' in window && 'Notification' in window;
    if (readonly) {
        tell('Akun ini hanya bisa membaca riwayat notifikasi.');
        if (enable) enable.disabled = true;
    } else if (!supported) {
        tell('Push belum tersedia di browser ini. Untuk iPhone, pasang melalui Safari ke Layar Utama lalu buka dari ikon Biuble.');
        if (enable) enable.disabled = true;
    } else if (!config.publicKey) {
        tell('Notifikasi perangkat belum dikonfigurasi. Riwayat notifikasi tetap aktif.');
        if (enable) enable.disabled = true;
    }
    function showActive() {
        if (enable) enable.hidden = true;
        if (disable) disable.hidden = false;
        tell('Notifikasi perangkat aktif. Kamu tetap bisa menerima kabar saat Biuble ditutup, sesuai dukungan perangkat.');
    }
    const initialization = ready.then(async registration => {
        if (!supported) return;
        if (config.clearPush) {
            await (await registration.pushManager.getSubscription())?.unsubscribe();
            registration.active?.postMessage('CLEAR_NOTIFICATIONS');
        } else if (enable && config.pushBound && config.publicKey && !readonly && Notification.permission === 'granted'
            && await registration.pushManager.getSubscription()) {
            showActive();
        } else if (Notification.permission === 'denied') {
            tell('Izin notifikasi diblokir. Ubah izin situs di pengaturan browser jika ingin mengaktifkannya.');
        }
    }).catch(() => tell('Koneksi notifikasi belum siap. Coba lagi saat koneksi tersedia.'));
    enable?.addEventListener('click', async () => {
        if (!supported || !config.publicKey || readonly) return;
        // Request permission directly from this user gesture (required on Safari).
        const permissionPromise = Notification.requestPermission();
        enable.disabled = true;
        try {
            if (await permissionPromise !== 'granted') { tell('Izin belum diberikan. Kamu tetap dapat membaca kabar di halaman ini.'); return; }
            await initialization;
            const registration = await ready;
            let subscription = await registration.pushManager.getSubscription();
            const expectedKey = base64(config.publicKey);
            const currentKey = subscription?.options.applicationServerKey;
            if (currentKey && new Uint8Array(currentKey).toString() !== expectedKey.toString()) {
                await api(config.unsubscribe, 'DELETE', {endpoint: subscription.endpoint});
                await subscription.unsubscribe();
                subscription = null;
            }
            subscription ??= await registration.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: expectedKey});
            await api(config.subscribe, 'POST', subscription.toJSON());
            showActive();
        } catch (error) { tell(error.message || 'Gagal mengaktifkan notifikasi. Coba lagi.'); }
        finally { enable.disabled = false; }
    });
    disable?.addEventListener('click', async () => {
        disable.disabled = true;
        try {
            const subscription = await (await ready).pushManager.getSubscription();
            if (subscription) { await api(config.unsubscribe, 'DELETE', {endpoint: subscription.endpoint}); await subscription.unsubscribe(); }
            disable.hidden = true; if (enable) enable.hidden = false;
            tell('Notifikasi perangkat ini nonaktif. Riwayat kabar tetap tersedia.');
        } catch (error) { tell(error.message); }
        finally { disable.disabled = false; }
    });
})();
