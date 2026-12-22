/*
 * sw.js - DPR PWA Service Worker (dpr-pwa-v6 for Laravel 13 + React/Inertia)
 *
 * Strategy:
 *   - Install:  precache static PWA shell (manifest, offline fallback, icons).
 *   - Activate: delete old cache versions and claim open clients.
 *   - Fetch:    network-first for navigations & API reads (caching successful
 *               responses for offline fallback), cache-first for same-origin
 *               built Vite assets (/build/*) and static icons.
 *
 * iOS Safari has no Background Sync API; sync triggers live on pageshow/online
 * inside resources/js/pwa/sync.ts.
 */

const CACHE_VERSION = 'dpr-pwa-v6';

const APP_SHELL = [
    './manifest.json',
    './offline.html',
    './assets/images/icons/icon-192.png',
    './assets/images/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_VERSION)
            .then(async (cache) => {
                await Promise.allSettled(APP_SHELL.map((url) => cache.add(url)));
            })
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;

    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (url.pathname.includes('/api/') || url.pathname.includes('/pwa_')) {
        event.respondWith(
            fetch(req).catch(async () => (await caches.match(req)) || Response.error()),
        );
        return;
    }

    if (req.mode === 'navigate') {
        event.respondWith(
            (async () => {
                try {
                    const resp = await fetch(req);
                    if (resp && resp.ok) {
                        const copy = resp.clone();
                        const cache = await caches.open(CACHE_VERSION);
                        await cache.put(req, copy);
                    }
                    return resp;
                } catch {
                    const cached = await caches.match(req);
                    if (cached) {
                        return cached;
                    }
                    const fallback = await caches.match('./offline.html');
                    if (fallback) {
                        return fallback;
                    }
                    return new Response(
                        '<h1>Offline</h1><p>DPR PWA is offline. Reconnect to load the app.</p>',
                        {
                            status: 503,
                            statusText: 'Offline',
                            headers: { 'Content-Type': 'text/html; charset=utf-8' },
                        },
                    );
                }
            })(),
        );
        return;
    }

    event.respondWith(
        caches.match(req).then((cached) => {
            if (cached) {
                return cached;
            }
            return fetch(req).then((resp) => {
                if (resp && resp.ok) {
                    const copy = resp.clone();
                    caches.open(CACHE_VERSION).then((c) => c.put(req, copy));
                }
                return resp;
            });
        }),
    );
});
