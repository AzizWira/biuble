/* Only the public offline page is cached. Never cache accounts, orders, credentials, or payment requests. */
const CACHE = 'biuble-offline-v1';
self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE).then(cache => cache.add('/offline.html')));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k.startsWith('biuble-offline-') && k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('message', event => {
    if (event.data === 'SKIP_WAITING') self.skipWaiting();
    if (event.data === 'CLEAR_NOTIFICATIONS') event.waitUntil(self.registration.getNotifications().then(items => items.forEach(n => n.close())));
});
self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate' || new URL(event.request.url).origin !== self.location.origin) return;
    event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
});
self.addEventListener('push', event => {
    let data = {};
    try { data = event.data?.json() || {}; } catch (_) { /* Generic fallback, no raw payload rendering. */ }
    event.waitUntil(self.registration.showNotification(data.title || 'Biuble', {
        body: data.body || 'Ada pembaruan untuk akunmu. Buka Biuble untuk melihat detail.',
        icon: '/pwa/icon-192.png', badge: '/pwa/icon-192.png',
        tag: data.tag || 'biuble-update', data: {url: '/notifikasi'},
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const target = new URL('/notifikasi', self.location.origin).href;
    event.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then(async clients => {
        for (const client of clients) {
            if (new URL(client.url).origin === self.location.origin) { await client.navigate(target); return client.focus(); }
        }
        return self.clients.openWindow(target);
    }));
});
