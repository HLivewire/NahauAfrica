const CACHE_NAME = 'nahau-pwa-v7';
const PRECACHE_ASSETS = [
  '/offline.html',
  '/manifest.json',
  '/frontend/img/pwa/apple-touch-icon-180.png?v=7',
  '/frontend/img/pwa/icon-192.png?v=7',
  '/frontend/img/pwa/icon-512.png?v=7',
  '/frontend/img/pwa/icon-maskable-192.png?v=7',
  '/frontend/img/pwa/icon-maskable-512.png?v=7',
  '/uploads/images/logo/broadcast_favicon.png',
  '/frontend/img/pwa/anthem-logo.png',
  '/frontend/img/pwa/nahau-emblem.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(PRECACHE_ASSETS).catch(() => {});
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  // Navigation requests: live network first; offline fallback page when disconnected.
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => {
        return caches.match('/offline.html').then((offline) => {
          return offline || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain' } });
        });
      })
    );
    return;
  }

  // Precached static assets & PWA icons fallback (never resolve undefined on iOS Safari)
  event.respondWith(
    caches.match(event.request).then((cached) => {
      if (cached) return cached;
      return fetch(event.request).catch(() => {
        return new Response('', { status: 504 });
      });
    })
  );
});
