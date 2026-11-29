/* Participant app service worker (generated; version {{ $version }}). */
const BASE = @json($base);
const VERSION = @json($version);
const OFFLINE_URL = @json($offlineUrl);
const STATIC_CACHE = `static-${VERSION}`;
const IMAGE_CACHE = `images-${VERSION}`;
const PAGE_CACHE = `pages-${VERSION}`;

// Never cached: the admin panel, Livewire, sign-in/out and account flows, payments and server endpoints.
const NEVER_CACHE = ['/admin', '/livewire', '/login', '/logout', '/register', '/forgot-password', '/reset-password',
    '/two-factor-challenge', '/verify-email', '/payments', '/registrations/', '/webhooks', '/health', '/sw.js',
    '/manifest.webmanifest', '/_boost', '/on-spot', '/contact', '/certificates/', '/papers/', '/pass'];

// Pages kept for offline use (the latest copy, refreshed on every visit while online).
const OFFLINE_PAGES = ['/pass/card', '/dashboard', '/my-events', '/events', '/'];

const appPath = (url) => (url.pathname.startsWith(BASE) ? url.pathname.slice(BASE.length) : null) || '/';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(PAGE_CACHE).then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' }))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    const keep = [STATIC_CACHE, IMAGE_CACHE, PAGE_CACHE];
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => !keep.includes(key)).map((key) => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin || !url.pathname.startsWith(BASE + '/') && url.pathname !== BASE) {
        return;
    }

    const path = appPath(url);

    // Signing out removes the copies of personal pages.
    if (request.method === 'POST' && path === '/logout') {
        event.waitUntil(caches.delete(PAGE_CACHE));
        return;
    }

    if (request.method !== 'GET') {
        return;
    }

    if (path.startsWith('/build/')) {
        event.respondWith(cacheFirst(request, STATIC_CACHE));
        return;
    }

    if (path.startsWith('/storage/')) {
        event.respondWith(staleWhileRevalidate(request, IMAGE_CACHE));
        return;
    }

    const isPage = request.mode === 'navigate' || (request.headers.get('accept') || '').includes('text/html');

    if (!isPage) {
        return;
    }

    const keep = OFFLINE_PAGES.includes(path);

    // Excluded pages go straight to the network (no copy, no offline page).
    if (!keep && NEVER_CACHE.some((prefix) => path.startsWith(prefix))) {
        return;
    }

    event.respondWith(networkFirst(request, keep));
});

async function cacheFirst(request, cacheName) {
    const cached = await caches.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        (await caches.open(cacheName)).put(request, response.clone());
    }

    return response;
}

async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    const network = fetch(request).then((response) => {
        if (response.ok) {
            cache.put(request, response.clone());
        }

        return response;
    }).catch(() => cached);

    return cached || network;
}

async function networkFirst(request, keep) {
    const cache = await caches.open(PAGE_CACHE);
    // Pages are stored without the query string (e.g. /dashboard?source=pwa).
    const key = new URL(request.url);
    key.search = '';

    try {
        const response = await fetch(request);
        const storable = keep && response.ok && !response.redirected && !(response.headers.get('cache-control') || '').includes('no-store');

        if (storable) {
            cache.put(key.href, response.clone());
        }

        return response;
    } catch (error) {
        return (keep && (await cache.match(key.href))) || (await cache.match(OFFLINE_URL)) || Response.error();
    }
}
