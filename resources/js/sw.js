/* Service worker KasKu AI (dibangun oleh vite-plugin-pwa, strategi injectManifest).
 *
 * Prinsip:
 * - Aset build (CSS/JS/ikon) + halaman /offline di-precache.
 * - Halaman HTML aplikasi TIDAK pernah di-cache (data keuangan per user, CSRF, logout di perangkat bersama):
 *   navigasi selalu ke jaringan; jika gagal, tampilkan /offline.
 * - Permintaan non-GET, /api/*, dan webhook tidak disentuh.
 */
import { precacheAndRoute, cleanupOutdatedCaches, matchPrecache } from 'workbox-precaching';
import { registerRoute, setCatchHandler } from 'workbox-routing';
import { NetworkOnly, CacheFirst, StaleWhileRevalidate } from 'workbox-strategies';
import { ExpirationPlugin } from 'workbox-expiration';
import { CacheableResponsePlugin } from 'workbox-cacheable-response';

self.skipWaiting();
self.addEventListener('activate', () => self.clients.claim());

cleanupOutdatedCaches();
precacheAndRoute(self.__WB_MANIFEST, { ignoreURLParametersMatching: [/.*/] });

// Navigasi halaman: selalu jaringan, fallback offline.
registerRoute(({ request }) => request.mode === 'navigate', new NetworkOnly());

// Font Google: cache lama, aman karena publik & berversi.
registerRoute(
    ({ url }) => url.origin === 'https://fonts.googleapis.com',
    new StaleWhileRevalidate({ cacheName: 'google-fonts-css' }),
);
registerRoute(
    ({ url }) => url.origin === 'https://fonts.gstatic.com',
    new CacheFirst({
        cacheName: 'google-fonts-files',
        plugins: [new CacheableResponsePlugin({ statuses: [0, 200] }), new ExpirationPlugin({ maxEntries: 20, maxAgeSeconds: 60 * 60 * 24 * 365 })],
    }),
);

setCatchHandler(async ({ request }) => {
    if (request.mode === 'navigate') {
        return (await matchPrecache('/offline')) || Response.error();
    }
    return Response.error();
});

// Pengingat harian. Server mengirim push TANPA payload (tidak ada data keuangan lewat layanan push);
// teks notifikasi ditulis di sini.
self.addEventListener('push', (event) => {
    event.waitUntil(
        self.registration.showNotification('KasKu AI', {
            body: 'Sudah catat pengeluaran hari ini? Yuk catat sekarang, cuma butuh 10 detik.',
            icon: '/icons/icon-192.png',
            badge: '/icons/icon-192.png',
            tag: 'kasku-reminder',
            data: { url: '/transactions/create' },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/dashboard', self.location.origin).href;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            for (const client of list) {
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    client.navigate(target);
                    return client.focus();
                }
            }
            return self.clients.openWindow(target);
        }),
    );
});
