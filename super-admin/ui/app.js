/* The installable app: registers the service worker, offers "Install the app" and
   turns phone notifications on or off. Loaded by every page of a portal and its sign-in page. */
(function () {
  'use strict';
  var me = document.querySelector('meta[name="rinda-app"]');
  if (!me || !('serviceWorker' in navigator) || !window.isSecureContext) return;
  var root = new URL(me.getAttribute('data-root') || './', location.href).href, who = me.getAttribute('content') || '';
  var ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  var offer = null, reg = null, KEY = 'rinda-push:' + root; /* each portal is an app of its own */
  function mem(k, v) { try { if (v === undefined) return localStorage.getItem(k); if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) { } return null; }
  function all(what) { return document.querySelectorAll('[data-app="' + what + '"]'); }
  function show(what, on) { all(what).forEach(function (x) { x.hidden = !on; }); }
  var canPush = 'PushManager' in window && 'Notification' in window;

  navigator.serviceWorker.register(root + 'app.php?f=sw', { scope: root }).then(function (r) { reg = r; if (who) ready(); }).catch(function () { });
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); offer = e; if (who) ready(); });
  window.addEventListener('appinstalled', function () { offer = null; installed = true; ready(); });

  function send(data) {
    var f = new URLSearchParams(data);
    f.set('csrf_token', me.getAttribute('data-token') || '');
    return fetch(root + 'push.php', { method: 'POST', body: f, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); });
  }
  function bytes(s) {
    var b = atob(s.replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(b.length);
    for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i);
    return a;
  }
  function same(sub, key) {
    var k = sub.options && sub.options.applicationServerKey;
    if (!k) return true;
    k = new Uint8Array(k);
    return k.length === key.length && k.every(function (x, i) { return x === key[i]; });
  }
  function save(sub) {
    var j = sub.toJSON();
    return send({ what: 'on', endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth });
  }
  function isOn() { return canPush && Notification.permission === 'granted' && mem(KEY) === who; }

  function turnOn() {
    // The question must come straight from the tap, or iPhones refuse to ask it.
    return Promise.resolve(Notification.requestPermission()).then(function (p) {
      if (p !== 'granted') throw new Error('Notifications are blocked for this site. Allow them in your phone or browser settings, then try again.');
      return send({ what: 'key' });
    }).then(function (r) {
      if (!r.success) throw new Error(r.message);
      var key = bytes(r.key);
      return reg.pushManager.getSubscription().then(function (s) {
        if (s && !same(s, key)) return s.unsubscribe().then(function () { return null; });
        return s;
      }).then(function (s) { return s || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key }); });
    }).then(save).then(function (r) {
      if (!r.success) throw new Error(r.message);
      mem(KEY, who);
      say('Notifications are on. This phone will tell you when there is news.');
    });
  }
  function turnOff(quiet) {
    return reg.pushManager.getSubscription().then(function (s) {
      if (!s) return;
      return send({ what: 'off', endpoint: s.endpoint }).then(function (r) { if (!r.success) throw new Error(r.message); return s.unsubscribe(); });
    }).then(function () { mem(KEY, null); if (!quiet) say('Notifications are off on this phone.'); });
  }

  function box(title, html) {
    var d = document.createElement('dialog');
    d.className = 'rapp-dialog';
    d.innerHTML = '<h2></h2><div>' + html + '</div><button type="button" class="btn btn-primary btn-block">OK</button>';
    d.querySelector('h2').textContent = title;
    d.querySelector('button').onclick = function () { d.close(); };
    d.addEventListener('close', function () { d.remove(); });
    document.body.appendChild(d);
    d.showModal ? d.showModal() : d.setAttribute('open', '');
    return d;
  }
  function say(text) { box('Notifications', '<p></p>').querySelector('p').textContent = text; }
  function install() {
    if (offer) { var o = offer; offer = null; o.prompt(); o.userChoice.then(ready, ready); return; }
    box('Install the app', ios
      ? '<ol><li>Open this page in <strong>Safari</strong>.</li><li>Tap the <strong>Share</strong> button.</li><li>Choose <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li></ol><p>Open the app from your home screen and sign in once.</p>'
      : '<p>Open your browser\'s menu and choose <strong>Install app</strong> or <strong>Add to Home screen</strong>.</p>');
  }

  function ready() {
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', ready, { once: true }); return; }
    if (!who) return;
    var phone = matchMedia('(max-width: 991px)').matches;
    var canInstall = !installed && (!!offer || ios), pushOk = canPush && !!reg && me.getAttribute('data-push') === '1';
    show('install', canInstall);
    show('push-on', pushOk && !isOn());
    show('push-off', pushOk && isOn());
    var later = Number(mem('rinda-app-later') || 0) > Date.now();
    var card = all('card')[0], main = document.querySelector('main, .main-content');
    if (!card && main && me.getAttribute('data-home') === '1') {
      card = document.createElement('div');
      card.className = 'rapp-card';
      card.setAttribute('data-app', 'card');
      card.hidden = true;
      card.innerHTML = '<div><strong></strong><span></span></div><button type="button" class="btn btn-primary" data-app-go></button>'
        + '<button type="button" class="rapp-x" data-app="later" aria-label="Not now"><i class="fe fe-x" aria-hidden="true"></i></button>';
      var inner = main.querySelector('.container-fluid') || main;
      var after = matchMedia('(max-width: 767.98px)').matches && document.querySelector('.main-content .phone-home') || document.querySelector('.main-content .hero + .stats') || document.querySelector('.main-content .hero');
      if (after) after.insertAdjacentElement('afterend', card); // the welcome band stays at the very top
      else inner.insertBefore(card, inner.firstChild);
    }
    if (!card) return;
    var ask = !phone || later ? '' : canInstall ? 'install' : installed && pushOk && !isOn() && Notification.permission === 'default' ? 'push' : '';
    card.hidden = !ask;
    if (!ask) return;
    card.querySelector('strong').textContent = ask === 'install' ? 'Put this on your home screen' : 'Get news from school on this phone';
    card.querySelector('span').textContent = ask === 'install' ? 'Open it like any other app.' : 'Messages and fee updates, even when the app is closed.';
    var b = card.querySelector('[data-app-go]');
    b.textContent = ask === 'install' ? 'Install' : 'Turn on';
    b.setAttribute('data-app', ask === 'install' ? 'install' : 'push-on');
  }

  var busy = false;
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-app]'), what = a && a.getAttribute('data-app');
    if (!what || what === 'card') return;
    e.preventDefault();
    if (what === 'install') { install(); return; }
    if (what === 'later') { mem('rinda-app-later', String(Date.now() + 30 * 864e5)); ready(); return; }
    if (busy || !reg) return;
    busy = true;
    (what === 'push-on' ? turnOn() : turnOff())
      .catch(function (x) { say(x && x.message ? x.message : 'That did not work. Please try again.'); })
      .then(function () { busy = false; ready(); });
  });

  // Whose notices does this phone get? After a new sign-in it is told again (logging out had stopped
  // them); when another person signed in, the notices of the one before are switched off.
  if (who && canPush && mem(KEY)) {
    navigator.serviceWorker.ready.then(function (r) {
      reg = r;
      var other = mem(KEY) !== who, k = 'rinda-push-told:' + root, now = who + '|' + (me.getAttribute('data-sign') || '');
      if (!other && !isOn()) return;
      if (!other) try { if (sessionStorage.getItem(k) === now) return; } catch (e) { return; }
      return r.pushManager.getSubscription().then(function (s) {
        if (!s) { mem(KEY, null); ready(); return; }
        if (other) return turnOff(true).then(ready);
        return save(s).then(function (x) { if (x.success) sessionStorage.setItem(k, now); });
      });
    }).catch(function () { });
  }
})();
