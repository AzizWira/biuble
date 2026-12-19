(() => {
    'use strict';
    const config = document.currentScript.dataset;
    const status = document.querySelector('[data-push-status]');
    const toggle = document.querySelector('[data-push-switch]');
    const installButtons = [...document.querySelectorAll('[data-pwa-install]')];
    const offer = document.querySelector('[data-install-offer]');
    const help = document.querySelector('[data-pwa-help]');
    const readonly = document.body.dataset.accountReadonly === 'true';
    const tell = message => { if (status) status.textContent = message; };
    const read = (key, storage = localStorage) => { try { return storage.getItem(key); } catch { return null; } };
    const save = (key, value, storage = localStorage) => { try { value === null ? storage.removeItem(key) : storage.setItem(key, value); } catch {} };
    const standalone = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    let deferredInstall;
    const installed = () => standalone() || read('biuble-installed') === '1';
    const refreshInstall = () => {
        const hide = installed();
        installButtons.forEach(button => button.hidden = hide);
        if (offer) offer.hidden = hide || read('biuble-install-dismissed', sessionStorage) === '1' || !window.isSecureContext;
    };
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        deferredInstall = event;
        save('biuble-installed', null);
        refreshInstall();
    });
    if (standalone()) save('biuble-installed', '1');
    refreshInstall();
    window.addEventListener('appinstalled', () => {
        save('biuble-installed', '1');
        deferredInstall = null;
        refreshInstall();
    });
    const dismissOffer = () => { save('biuble-install-dismissed', '1', sessionStorage); if (offer) offer.hidden = true; };
    document.querySelector('[data-install-later]')?.addEventListener('click', dismissOffer);
    installButtons.forEach(button => button.addEventListener('click', async () => {
        dismissOffer();
        if (deferredInstall) {
            const prompt = deferredInstall;
            deferredInstall = null;
            await prompt.prompt();
            if ((await prompt.userChoice).outcome === 'accepted') { save('biuble-installed', '1'); refreshInstall(); }
        } else help?.showModal();
    }));
    document.querySelector('[data-pwa-close]')?.addEventListener('click', () => help.close());
    const menuButton = document.querySelector('[data-header-menu-toggle]');
    const menu = document.querySelector('#header-menu');
    const setMenu = open => { menuButton?.setAttribute('aria-expanded', String(open)); menu?.classList.toggle('is-open', open); };
    menuButton?.addEventListener('click', () => setMenu(menuButton.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('click', event => {
        if (!menu?.contains(event.target) && !menuButton?.contains(event.target)) setMenu(false);
    });
    menu?.addEventListener('click', event => { if (event.target.closest('a,button')) setMenu(false); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && menu?.classList.contains('is-open')) { setMenu(false); menuButton.focus(); } });
    if (!window.isSecureContext || !('serviceWorker' in navigator)) {
        tell('Pemasangan dan push memerlukan HTTPS atau localhost.');
        return;
    }
    const ready = navigator.serviceWorker.register('/sw.js', {updateViaCache: 'none'}).then(registration => {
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
    const preferenceKey = 'biuble-push-opt-in:' + config.user;
    const canEnable = Boolean(config.user && config.publicKey && supported && !readonly);
    function showActive(active) {
        if (toggle) toggle.checked = active;
        tell(active ? 'Notifikasi perangkat aktif.' : 'Notifikasi perangkat nonaktif. Riwayat kabar tetap tersedia.');
    }
    async function bind(registration, subscription) {
        const expected = base64(config.publicKey);
        if (subscription?.options.applicationServerKey && new Uint8Array(subscription.options.applicationServerKey).toString() !== expected.toString()) {
            await api(config.unsubscribe, 'DELETE', {endpoint: subscription.endpoint});
            await subscription.unsubscribe();
            subscription = null;
        }
        subscription ??= await registration.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: expected});
        await api(config.subscribe, 'POST', subscription.toJSON());
        save(preferenceKey, '1');
        showActive(true);
    }
    const initialization = ready.then(async registration => {
        if (config.clearPush) registration.active?.postMessage('CLEAR_NOTIFICATIONS');
        if (!canEnable) {
            if (readonly) tell('Akun ini hanya bisa membaca riwayat notifikasi.');
            else if (!supported) tell('Push belum tersedia di browser ini. Untuk iPhone, pasang dari Safari ke Layar Utama.');
            else if (!config.publicKey) tell('Notifikasi perangkat belum dikonfigurasi.');
            return;
        }
        if (Notification.permission === 'denied') {
            tell('Izin notifikasi diblokir. Ubah izin situs di pengaturan browser.');
            return;
        }
        const subscription = await registration.pushManager.getSubscription();
        const optedIn = config.pushBound || read(preferenceKey) === '1';
        if (optedIn && Notification.permission === 'granted' && subscription) {
            if (!config.pushBound || toggle) await bind(registration, subscription);
            else { save(preferenceKey, '1'); showActive(true); }
        } else showActive(false);
        if (toggle) toggle.disabled = false;
    }).catch(() => {
        tell('Koneksi notifikasi belum siap. Coba lagi saat koneksi tersedia.');
        if (toggle && canEnable) toggle.disabled = false;
    });
    toggle?.addEventListener('change', async () => {
        const desired = toggle.checked;
        toggle.disabled = true;
        try {
            if (desired) {
                if (await Notification.requestPermission() !== 'granted') { showActive(false); tell('Izin notifikasi belum diberikan.'); return; }
                await initialization;
                const registration = await ready;
                await bind(registration, await registration.pushManager.getSubscription());
            } else {
                const subscription = await (await ready).pushManager.getSubscription();
                if (subscription) await api(config.unsubscribe, 'DELETE', {endpoint: subscription.endpoint});
                save(preferenceKey, null);
                showActive(false);
            }
        } catch (error) { toggle.checked = !desired; tell(error.message || 'Pengaturan belum tersimpan.'); }
        finally { toggle.disabled = false; }
    });
})();
