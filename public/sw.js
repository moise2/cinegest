/* CinéGest — Service Worker : chargement instantané + mode hors ligne du site public */
const VERSION = 'cinegest-v4';
const STATIC_CACHE = VERSION + '-static';
const PAGES_CACHE = VERSION + '-pages';
const SCOPE = self.registration.scope;
const OFFLINE_URL = SCOPE + 'hors-ligne';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll([OFFLINE_URL, SCOPE + 'assets/img/icons.svg', SCOPE + 'assets/img/icon.svg']))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);

    // Uniquement GET, même origine, et jamais le back-office ni l'authentification
    if (req.method !== 'GET' || url.origin !== location.origin) return;
    if (/\/(admin|connexion|deconnexion)(\/|$)/.test(url.pathname)) return;

    // Ressources statiques : cache d'abord (versionnées par ?v=)
    if (/\/(assets|uploads)\//.test(url.pathname)) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                if (res.ok) {
                    const copy = res.clone();
                    caches.open(STATIC_CACHE).then((c) => c.put(req, copy));
                }
                return res;
            }))
        );
        return;
    }

    // Pages HTML : réseau d'abord, cache en secours, puis page hors ligne
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).then((res) => {
                if (res.ok) {
                    const copy = res.clone();
                    caches.open(PAGES_CACHE).then((c) => c.put(req, copy));
                }
                return res;
            }).catch(() => caches.match(req).then((hit) => hit || caches.match(OFFLINE_URL)))
        );
    }
});
