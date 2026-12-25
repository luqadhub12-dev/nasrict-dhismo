const CACHE_NAME = 'nasrict-shell-v2';

const APP_FILES = [
  './nasrict-home.html',
  './nasrict-interface.html',
  './manifest.webmanifest',
  './favicon.ico',
  './icons/apple-touch-icon.png',
  './icons/favicon-16.png',
  './icons/favicon-32.png',
  './icons/icon-192.png',
  './icons/icon-512.png',
  './images/nasrict-desktop-cover.webp',
  './images/nasrict-desktop-cover.png',
  './images/nasrict-tablet-phone-cover.webp',
  './images/nasrict-tablet-phone-cover.png'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(APP_FILES))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(
        keys
          .filter(key => key.startsWith('nasrict-shell-') && key !== CACHE_NAME)
          .map(key => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  event.respondWith(
    fetch(request)
      .then(response => {
        if (response.ok && (
          request.mode === 'navigate' ||
          APP_FILES.some(file => url.pathname === new URL(file, self.location.href).pathname)
        )) {
          const copy = response.clone();
          caches.open(CACHE_NAME).then(cache => cache.put(request, copy));
        }
        return response;
      })
      .catch(async () => {
        const cached = await caches.match(request, { ignoreSearch: true });
        if (cached) return cached;

        if (request.mode === 'navigate') {
          return (await caches.match('./nasrict-home.html')) || Response.error();
        }

        return Response.error();
      })
  );
});
