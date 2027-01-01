/* Service worker of one portal (printed by app-files.php, which adds PORTAL and V).
   Kept on the phone: the look and the "No internet" page. Never a page or file with school data:
   the pages of the bottom bar that are loaded early (below) are in memory only, for a minute at most. */
const MINE = 'rinda-' + PORTAL + '-', CACHE = MINE + V, OFFLINE = 'app.php?f=offline';
const LOOK = ['ui/rinda.css', 'ui/theme.js', 'ui/rinda.js', 'ui/app.js'].map(f => f + '?v=' + V);
self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => Promise.all([c.add(OFFLINE), ...LOOK.map(f => c.add(f).catch(() => {}))])));
});
self.addEventListener('activate', e => e.waitUntil(caches.keys()
  .then(k => Promise.all(k.filter(n => n.startsWith(MINE) && n !== CACHE).map(n => caches.delete(n)))).then(() => self.clients.claim())));
/* Pages of the bottom bar, loaded just before they are tapped (asked for by ui/rinda.js).
   Each is used once. All are dropped when anything is sent or saved, and when any page outside the bar is opened
   (another child, another class, Log out), so what opens is never older than that. */
const early = new Map(), KEEP = 60000;
let quiet = false, bar = [], sentAt = 0;
function drop() { early.forEach(x => x.stop.abort()); early.clear(); }
function load(url) {
  const had = early.get(url);
  if (had && Date.now() - had.at < KEEP) return had.page;
  const stop = new AbortController(), x = { at: Date.now(), stop }, late = setTimeout(() => stop.abort(), 20000);
  x.page = fetch(url, { headers: { 'X-Rinda-Early': '1', Accept: 'text/html' }, credentials: 'same-origin', redirect: 'manual', cache: 'no-store', signal: stop.signal }).then(async a => {
    if (a.status !== 200 || !/^text\/html/.test(a.headers.get('Content-Type') || '')) return null;
    const h = new Headers(a.headers), body = await a.arrayBuffer();
    h.delete('Content-Encoding'); h.delete('Content-Length');
    return new Response(body, { status: 200, headers: h });
  }).catch(() => null).then(a => { clearTimeout(late); if (!a && early.get(url) === x) early.delete(url); return a; });
  early.set(url, x);
  setTimeout(() => { if (early.get(url) === x) early.delete(url); }, KEEP);
  return x.page;
}
/* A page of another portal is open in this browser: there is one sign-in for all of them, so it may be somebody else's now. */
if (self.BroadcastChannel) new BroadcastChannel('rinda-early').onmessage = e => { if (e.data !== self.registration.scope) drop(); };
self.addEventListener('message', e => {
  const d = e.data || {};
  if (d.drop) { drop(); return; }
  if (!Array.isArray(d.early)) return;
  const urls = d.early.filter(u => typeof u === 'string' && u.startsWith(self.registration.scope) && !/[?#]/.test(u));
  if (d.tap) { if (!quiet) e.waitUntil(Promise.all(urls.map(load))); return; }
  bar = d.bar || urls;
  if (sentAt > (d.since || 0)) return;   /* this page was already open when something was sent: that may still be on its way */
  quiet = false;
  e.waitUntil((async () => { for (const u of urls) { if (quiet) return; await load(u); } })());   /* one after the other */
});
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') { quiet = true; sentAt = Date.now(); drop(); return; }
  if (r.mode === 'navigate') {
    const url = r.url.split('#')[0], x = early.get(url), again = r.cache === 'reload' || r.cache === 'no-cache';
    early.delete(url);
    if (again || !bar.includes(url)) drop();
    const usual = () => fetch(r).catch(() => caches.match(OFFLINE, { cacheName: CACHE }).then(y => y || Response.error()));
    e.respondWith(x && !again && Date.now() - x.at < KEEP ? x.page.then(y => y || usual()) : usual());
    return;
  }
  if (r.destination === '' && !/[?&]list_(rows|ids)=/.test(r.url)) drop();   /* a script asks for something: it may change something */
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
