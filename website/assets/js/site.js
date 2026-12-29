(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Sticky header shadow
  var header = document.querySelector('.site-header');
  function onScroll() { if (header) header.classList.toggle('scrolled', window.scrollY > 8); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Mobile menu. While it is open, the page behind it can't be reached with the keyboard.
  var toggle = document.querySelector('.nav-toggle');
  if (toggle) {
    var setMenu = function (open) {
      document.body.classList.toggle('nav-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      document.querySelectorAll('#main, .site-footer').forEach(function (el) { el.inert = open; });
    };
    toggle.addEventListener('click', function () { setMenu(!document.body.classList.contains('nav-open')); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('nav-open')) { setMenu(false); toggle.focus(); }
    });
    document.querySelectorAll('.site-nav a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });
    // Turning a tablet sideways can hide the menu button, so close the menu then
    window.addEventListener('resize', function () {
      if (document.body.classList.contains('nav-open') && !toggle.offsetParent) setMenu(false);
    });
  }

  // "A school day": the phone on the right shows the step you are reading
  var steps = document.querySelectorAll('[data-step]');
  var shots = document.querySelectorAll('[data-shot]');
  if (steps.length) {
    var current = 0, waiting = false;
    var pick = function () {
      waiting = false;
      var n = 0;
      steps.forEach(function (s, i) { if (s.getBoundingClientRect().top < window.innerHeight * 0.5) n = i; });
      if (n === current) return;
      current = n;
      steps.forEach(function (s, i) { s.classList.toggle('on', i === n); });
      shots.forEach(function (s, i) { s.classList.toggle('on', i === n); });
    };
    window.addEventListener('scroll', function () {
      if (!waiting) { waiting = true; requestAnimationFrame(pick); }
    }, { passive: true });
    pick();
  }

  // Features page: mark the section you are in
  var links = document.querySelectorAll('.toc a');
  var feats = document.querySelectorAll('.feat');
  if (links.length) {
    var marked = null, queued = false;
    var mark = function () {
      queued = false;
      var n = 0;
      feats.forEach(function (f, i) { if (f.getBoundingClientRect().top < window.innerHeight * 0.3) n = i; });
      if (n === marked) return;
      marked = n;
      links.forEach(function (a, i) {
        if (i === n) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
      });
      var nav = links[n].parentNode;
      if (nav.scrollWidth > nav.clientWidth) nav.scrollTo({ left: links[n].offsetLeft - 20, behavior: 'auto' });
    };
    window.addEventListener('scroll', function () {
      if (!queued) { queued = true; requestAnimationFrame(mark); }
    }, { passive: true });
    mark();
  }

  // Contact form: validate, then send with fetch (falls back to a normal post)
  document.querySelectorAll('.lead-form').forEach(function (form) {
    var msg = form.querySelector('[data-msg]');
    var btn = form.querySelector('button[type="submit"]');
    var lbl = btn.querySelector('.lbl');
    function show(text, ok) {
      form.querySelectorAll('.form-alert:not([data-msg])').forEach(function (a) { a.remove(); });
      msg.className = 'form-alert ' + (ok ? 'ok' : 'err'); msg.textContent = text;
      msg.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
    }
    // Marks a field and says under it what is wrong ('' = it is right).
    function mark(f, text) {
      var line = form.querySelector('[data-wrong="' + f.name + '"]');
      f.classList.toggle('bad', !!text);
      if (text) f.setAttribute('aria-invalid', 'true'); else f.removeAttribute('aria-invalid');
      if (line) line.textContent = text;
    }
    // The same rules as includes/lead-check.php.
    var empty = { name: 'Please type your name.', email: 'Please type your email address, so that we can reply.', school: 'Please type the name of your school.', message: 'Please write your message.' };
    function problem(f) {
      var v = f.value.trim();
      if (!v) return empty[f.name] || '';
      if (f.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@.]{2,}$/.test(v)) return 'This email address is not complete. It looks like name@example.com.';
      if (f.name === 'phone') {
        var n = v.replace(/\D/g, '').length;
        if (!/^\+?[\d\s().\/-]+$/.test(v) || n < 7 || n > 15) return 'This does not look like a phone number. Use figures only, such as 0803 000 0000, or leave it empty.';
      }
      return '';
    }
    form.addEventListener('input', function (e) { mark(e.target, ''); });
    // Not while the button is being pressed: a new line above it would move it away under the finger. Sending checks every field.
    var pressed = 0;
    btn.addEventListener('pointerdown', function () { pressed = Date.now(); });
    form.addEventListener('change', function (e) { if (e.target.value.trim() && Date.now() - pressed > 1500) mark(e.target, problem(e.target)); });
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) return;
      e.preventDefault();
      var bad = [];
      ['name', 'email', 'phone', 'school', 'message'].forEach(function (n) {
        var f = form.elements[n], text = problem(f);
        mark(f, text);
        if (text) bad.push([f, text]);
      });
      if (bad.length) {
        show(bad.length === 1 ? bad[0][1] : 'Please check the ' + bad.length + ' marked fields. Your message was not sent yet.', false);
        bad[0][0].focus({ preventScroll: true }); bad[0][0].scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
        return;
      }
      btn.disabled = true; lbl.textContent = 'Sending…';
      var spin = document.createElement('span'); spin.className = 'spin-dot'; btn.appendChild(spin);
      function send() {
        return fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
      }
      send()
        // The page was open too long: the same message goes again, once, with the new key.
        .then(function (res) { if (res.ok || !res.csrf) return res; form.elements.csrf.value = res.csrf; return send(); })
        .then(function (res) {
          if (res.ok) {
            show(res.message || 'Thank you! We will be in touch soon.', true);
            form.reset(); lbl.textContent = 'Sent!';
            setTimeout(function () { lbl.textContent = 'Send another message'; btn.disabled = false; }, 2500);
          } else {
            show(res.message || 'Sorry, something went wrong. Please try again.', false);
            Object.keys(res.problems || {}).forEach(function (n) { var f = form.elements[n]; if (f) mark(f, res.problems[n]); });
            btn.disabled = false; lbl.textContent = 'Send message';
          }
        })
        .catch(function () { show('We could not reach the server. Please check your connection and try again.', false); btn.disabled = false; lbl.textContent = 'Send message'; })
        .finally(function () { spin.remove(); });
    });
  });
})();
