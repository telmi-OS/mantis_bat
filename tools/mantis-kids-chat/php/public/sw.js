'use strict';
// Separate caches for Hades instances, which can share the same origin.
const CACHE_PREFIX = 'mantis-kids-shell-' + encodeURIComponent(new URL(self.registration.scope).pathname) + '-v';
const CACHE = CACHE_PREFIX + '14';
const STATIC = [
  './chat.php', './manifest.webmanifest', './assets/js/preferences.js?v=7', './assets/js/app.js?v=13',
  './assets/css/tokens.css?v=5', './assets/css/app.css?v=9', './assets/css/welcome.css?v=1', './assets/css/enroll.css?v=1', './assets/themes/mantis.css?v=5', './assets/themes/ocean.css?v=5',
  './assets/vendor/sodium.js?v=5', './assets/vendor/qrcode.js?v=5', './assets/icons/icon-192.png', './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png', './assets/icons/favicon.png', './assets/icons/maskable-512.png', './assets/icons/mascot.png'
];
const STATIC_URLS = new Set(STATIC.map(asset => new URL(asset, self.location).href));
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(STATIC)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith(CACHE_PREFIX) && key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);
  if (event.request.method !== 'GET' || url.origin !== self.location.origin) return;
  const scope = new URL('./', self.location).pathname;
  const path = url.pathname.slice(scope.length);
  // Never cache parent/setup pages, bearer links, API responses, or user content.
  if (event.request.mode === 'navigate' && (path === 'chat.php' || (path === 'index.php' && url.searchParams.has('enroll')))) {
    event.respondWith(fetch(event.request).catch(() => caches.open(CACHE).then(cache => cache.match(new URL('./chat.php', self.location)))));
  } else if (STATIC_URLS.has(url.href)) {
    event.respondWith(caches.open(CACHE).then(cache => cache.match(event.request)).then(cached => cached || fetch(event.request)));
  }
});
