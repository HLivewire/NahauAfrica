const CACHE_NAME = 'nahau-pwa-v6';
const PRECACHE_ASSETS = [
  '/offline.html',
  '/manifest.json',
  '/frontend/img/pwa/icon-192.png?v=6',
  '/frontend/img/pwa/icon-512.png?v=6',
  '/frontend/img/pwa/icon-maskable-192.png?v=6',
  '/frontend/img/pwa/icon-maskable-512.png?v=6',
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

  // Navigation requests: ALWAYS live network first. If offline, display the offline fallback page.
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => {
        return caches.match('/offline.html');
      })
    );
    return;
  }

  // Precached static assets & PWA icons fallback
  event.respondWith(
    caches.match(event.request).then((cached) => {
      if (cached) return cached;
      return fetch(event.request).catch(() => {
        return cached;
      });
    })
  );
});
