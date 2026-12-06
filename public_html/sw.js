/*
 * sw.js — Service worker (PWA) volontairement simple :
 *  - fichiers statiques (CSS, JS, icônes, images) : cache d'abord ;
 *  - pages PHP : réseau d'abord (données toujours à jour), page offline.html si pas de connexion ;
 *  - les formulaires (POST) ne passent jamais par le cache.
 * Changer CACHE_VERSION pour forcer la mise à jour après une modification.
 */
const CACHE_VERSION = 'adz-v3';
const STATIC_FILES = [
  'offline.html',
  'assets/css/app.css',
  'assets/js/app.js',
  'assets/icons/icon-192.png',
  'assets/icons/icon-512.png',
  'assets/img/tenues.svg',
  'assets/img/tapis.svg',
  'assets/img/cuivre.svg',
  'assets/img/terroir.svg',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css'
];

// Installation : mise en cache des fichiers statiques
self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE_VERSION).then((cache) => cache.addAll(STATIC_FILES)));
  self.skipWaiting();
});

// Activation : suppression des anciens caches
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k))))
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return; // POST : comportement normal du navigateur

  // Pages HTML : réseau d'abord, sinon page hors ligne
  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }

  // Fichiers statiques : cache d'abord, puis réseau (et on garde une copie)
  if (/\.(css|js|png|jpe?g|webp|svg|woff2?)(\?.*)?$/.test(new URL(req.url).pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req).then((res) => {
        if (res.ok) {
          const copy = res.clone();
          caches.open(CACHE_VERSION).then((c) => c.put(req, copy));
        }
        return res;
      }))
    );
  }
});
