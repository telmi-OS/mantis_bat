'use strict';
// Separate caches for Hades instances, which can share the same origin.
const CACHE_PREFIX = 'mantis-kids-shell-' + encodeURIComponent(new URL(self.registration.scope).pathname) + '-v';
const CACHE = CACHE_PREFIX + '15';
const STATIC = [
  './chat.php', './manifest.webmanifest', './assets/js/preferences.js?v=7', './assets/js/app.js?v=14',
  './assets/css/tokens.css?v=5', './assets/css/app.css?v=10', './assets/css/welcome.css?v=1', './assets/css/enroll.css?v=1', './assets/themes/mantis.css?v=5', './assets/themes/ocean.css?v=5',
  './assets/vendor/sodium.js?v=5', './assets/vendor/qrcode.js?v=5', './assets/icons/icon-192.png', './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png', './assets/icons/favicon.png', './assets/icons/maskable-512.png', './assets/icons/mascot.png'
];
const STATIC_URLS = new Set(STATIC.map(asset => new URL(asset, self.location).href));
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(STATIC)).then(() => self.skipWaiting()));
});
self.addEventListener('push', event => {
  let payload={};
  try { payload=event.data?.json()||{}; } catch (_) {}
  const name=typeof payload.sender==='string'?payload.sender.trim().slice(0,40):'';
  const de=payload.lang==='de';
  const body=name?(de?`Nachrichten von ${name} warten auf dich.`:`There are messages from ${name} waiting for you.`):(de?'Neue Nachrichten warten auf dich.':'New messages are waiting for you.');
  event.waitUntil(self.registration.showNotification('Mantis Kids Chat',{body,icon:new URL('./assets/icons/icon-192.png',self.registration.scope).href,tag:'mantis-messages-'+(name||'new')}));
});
self.addEventListener('notificationclick', event => {
  event.notification.close();
  const target=new URL('chat.php',self.registration.scope).href;
  const scope=new URL(self.registration.scope);
  event.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(list=>{
    const existing=list.find(client=>{const url=new URL(client.url);return url.origin===scope.origin&&url.pathname.startsWith(scope.pathname)&&url.pathname.endsWith('/chat.php');});
    return existing?existing.focus():clients.openWindow(target);
  }));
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
