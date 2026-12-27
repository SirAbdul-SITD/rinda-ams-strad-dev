/* Service worker of one portal (printed by app-files.php, which adds PORTAL and V).
   Kept on the phone: the look and the "No internet" page. Never a page or file with school data. */
const MINE = 'rinda-' + PORTAL + '-', CACHE = MINE + V, OFFLINE = 'app.php?f=offline';
const LOOK = ['ui/rinda.css', 'ui/theme.js', 'ui/rinda.js', 'ui/app.js'].map(f => f + '?v=' + V);
self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => Promise.all([c.add(OFFLINE), ...LOOK.map(f => c.add(f).catch(() => {}))])));
});
self.addEventListener('activate', e => e.waitUntil(caches.keys()
  .then(k => Promise.all(k.filter(n => n.startsWith(MINE) && n !== CACHE).map(n => caches.delete(n)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  if (r.mode === 'navigate') { e.respondWith(fetch(r).catch(() => caches.match(OFFLINE, { cacheName: CACHE }).then(x => x || Response.error()))); return; }
  const at = r.url.startsWith(self.registration.scope) ? r.url.slice(self.registration.scope.length) : '';
  if (LOOK.includes(at)) e.respondWith(caches.match(r, { cacheName: CACHE }).then(x => x || fetch(r)));
});
self.addEventListener('push', e => {
  let d = {};
  try { d = e.data.json(); } catch (x) { /* the plain notice below is shown */ }
  e.waitUntil(self.registration.showNotification(String(d.title || 'News from school'), {
    body: String(d.body || 'Open the app to see it.'), icon: 'app.php?f=icon&s=192', badge: 'app.php?f=icon&s=96', tag: d.tag || undefined, data: { url: String(d.url || './') } }));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const scope = self.registration.scope;
  let to = new URL(e.notification.data && e.notification.data.url || './', scope).href;
  if (!to.startsWith(scope)) to = scope;
  e.waitUntil(self.clients.matchAll({ type: 'window' }).then(all => {
    const w = all.find(c => c.url.startsWith(scope));
    return w ? w.focus().then(() => w.navigate(to)) : self.clients.openWindow(to);
  }));
});
