'use strict';
const CACHE = 'mantis-kids-shell-v4';
const STATIC = [
  './chat.php', './manifest.webmanifest', './assets/js/preferences.js', './assets/js/app.js',
  './assets/css/tokens.css', './assets/css/app.css', './assets/themes/mantis.css', './assets/themes/ocean.css',
  './assets/vendor/sodium.js', './assets/vendor/qrcode.js', './assets/icons/icon-192.png', './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png', './assets/icons/favicon.png', './assets/icons/maskable-512.png', './assets/icons/mascot.png'
];
self.addEventListener('install', event => { event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(STATIC))); });
self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('mantis-kids-shell-') && key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);
  if (event.request.method !== 'GET' || url.origin !== self.location.origin) return;
  const scope = new URL('./', self.location).pathname;
  const path = url.pathname.slice(scope.length);
  // Never cache parent/setup pages, bearer links, API responses, or user content.
  // An offline enrollment navigation may use the static shell; its URL is never cached.
  if (event.request.mode === 'navigate' && (path === 'chat.php' || (path === 'index.php' && url.searchParams.has('enroll')))) {
    event.respondWith(fetch(event.request).catch(() => caches.match(new URL('./chat.php', self.location))));
  } else if (!url.search && STATIC.some(asset => new URL(asset, self.location).pathname === url.pathname)) {
    event.respondWith(caches.match(event.request).then(cached => cached || fetch(event.request)));
  }
});
