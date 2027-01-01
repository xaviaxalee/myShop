// Bump VERSION whenever offline.html or the icons change.
const VERSION = 'v2';
const SHELL = 'shell-' + VERSION, DATA = 'shop-data', IMAGES = 'shop-images';
const BASE = new URL('./', self.location).pathname;
const OFFLINE = BASE + 'offline.html';
const CATALOG = BASE + 'includes/ajax.php?action=get_products';

// Public catalogue and pictures only. Pages with personal data are never stored.
async function saveCatalog() {
    const res = await fetch(CATALOG);
    if (!res.ok) return;
    const copy = res.clone();
    const { products = [] } = await res.json();
    await (await caches.open(DATA)).put(CATALOG, copy);
    const images = await caches.open(IMAGES);
    await Promise.allSettled(products.map(p => images.add(BASE + 'assets/uploads/products/' + encodeURIComponent(p.image))));
}

self.addEventListener('install', e => {
    e.waitUntil((async () => {
        await (await caches.open(SHELL)).addAll([OFFLINE, BASE + 'assets/icons/icon-192.png']);
        await saveCatalog().catch(() => {});
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', e => {
    e.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key.startsWith('shell-') && key !== SHELL) await caches.delete(key);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('message', e => {
    if (e.data === 'refresh-catalog') e.waitUntil(saveCatalog().catch(() => {}));
});

async function trim(cache, max) {
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(keys.length - max, 0)).map(k => cache.delete(k)));
}

self.addEventListener('fetch', e => {
    const req = e.request, url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== location.origin || !url.pathname.startsWith(BASE)) return;

    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(async () => {
            const html = await (await caches.match(OFFLINE)).text();
            return new Response(html.replace('<head>', `<head><base href="${BASE}">`), { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
        }));
    } else if (url.pathname.includes('/assets/uploads/products/') || url.pathname.includes('/assets/icons/')) {
        e.respondWith((async () => {
            const hit = await caches.match(req);
            if (hit) return hit;
            const res = await fetch(req);
            if (res.ok) {
                const cache = await caches.open(IMAGES);
                await cache.put(req, res.clone());
                await trim(cache, 60);
            }
            return res;
        })());
    } else if (/\.(css|js)$/.test(url.pathname)) {
        e.respondWith(fetch(req).then(async res => {
            if (res.ok) await (await caches.open(SHELL)).put(req, res.clone());
            return res;
        }).catch(() => caches.match(req)));
    }
});
