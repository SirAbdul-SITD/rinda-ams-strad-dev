(function () {
  'use strict';
  var root = document.documentElement;
  root.classList.remove('no-js');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Sticky header shadow
  var header = document.querySelector('.site-header');
  function onScroll() { if (header) header.classList.toggle('scrolled', window.scrollY > 8); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Mobile menu
  var toggle = document.querySelector('.nav-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = document.body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('nav-open')) { toggle.click(); toggle.focus(); }
    });
    document.querySelectorAll('.site-nav a').forEach(function (a) {
      a.addEventListener('click', function () { document.body.classList.remove('nav-open'); toggle.setAttribute('aria-expanded', 'false'); });
    });
  }

  // Scroll reveal
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('in'); });
  }

  // Parallax doodles follow the pointer (desktop only)
  if (!reduce && window.matchMedia('(pointer: fine)').matches) {
    var layers = document.querySelectorAll('.doodles .layer');
    if (layers.length) {
      var raf = 0, mx = 0, my = 0;
      window.addEventListener('pointermove', function (e) {
        mx = e.clientX / window.innerWidth - 0.5; my = e.clientY / window.innerHeight - 0.5;
        if (!raf) raf = requestAnimationFrame(function () {
          raf = 0;
          layers.forEach(function (l) {
            var d = parseFloat(l.getAttribute('data-depth') || '1');
            l.style.transform = 'translate3d(' + (mx * d * -18) + 'px,' + (my * d * -14) + 'px,0)';
          });
        });
      }, { passive: true });
    }
  }

  // Confetti
  function confetti() {
    if (reduce) return;
    var colors = ['#4F46E5', '#1A66E0', '#06B6D4', '#FFC83D', '#FF7AB6', '#34D399'];
    for (var i = 0; i < 90; i++) {
      var c = document.createElement('i');
      c.className = 'confetti';
      c.style.left = Math.random() * 100 + 'vw';
      c.style.background = colors[i % colors.length];
      c.style.setProperty('--dx', (Math.random() * 200 - 100) + 'px');
      c.style.setProperty('--rot', (Math.random() * 900 - 450) + 'deg');
      c.style.animationDuration = (2.2 + Math.random() * 1.8) + 's';
      c.style.animationDelay = (Math.random() * 0.4) + 's';
      document.body.appendChild(c);
      setTimeout(function (el) { el.remove(); }, 4800, c);
    }
  }

  // Contact form: validate, then send with fetch (falls back to a normal post)
  document.querySelectorAll('.lead-form').forEach(function (form) {
    var msg = form.querySelector('[data-msg]');
    var btn = form.querySelector('button[type="submit"]');
    var lbl = btn.querySelector('.lbl');
    function show(text, ok) {
      form.querySelectorAll('.form-alert:not([data-msg])').forEach(function (a) { a.remove(); });
      msg.hidden = false; msg.className = 'form-alert ' + (ok ? 'ok' : 'err'); msg.textContent = text;
      msg.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
    }
    form.addEventListener('input', function (e) { e.target.classList.remove('bad'); });
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) return;
      e.preventDefault();
      var bad = [];
      form.querySelectorAll('[required]').forEach(function (f) {
        var v = f.value.trim();
        var invalid = !v || (f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
        f.classList.toggle('bad', invalid);
        if (invalid) bad.push(f);
      });
      if (bad.length) { show('Please fill in the highlighted fields.', false); bad[0].focus(); return; }
      btn.disabled = true; lbl.textContent = 'Sending…';
      var spin = document.createElement('span'); spin.className = 'spin-dot'; btn.appendChild(spin);
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (res) {
          if (res.ok) {
            show(res.message || 'Thank you! We will be in touch soon.', true);
            form.reset(); confetti(); lbl.textContent = 'Sent!';
            setTimeout(function () { lbl.textContent = 'Send another message'; btn.disabled = false; }, 2500);
          } else {
            show(res.message || 'Sorry, something went wrong. Please try again.', false);
            (res.fields || []).forEach(function (n) { var f = form.elements[n]; if (f) f.classList.add('bad'); });
            btn.disabled = false; lbl.textContent = 'Send message';
          }
        })
        .catch(function () { show('We could not reach the server. Please check your connection and try again.', false); btn.disabled = false; lbl.textContent = 'Send message'; })
        .finally(function () { spin.remove(); });
    });
  });

  // Year-round greeting in the hero, matching the login pages
  var greet = document.querySelector('[data-greet]');
  if (greet) {
    var h = new Date().getHours();
    greet.textContent = h < 12 ? 'Good morning!' : h < 17 ? 'Good afternoon!' : 'Good evening!';
  }
})();
