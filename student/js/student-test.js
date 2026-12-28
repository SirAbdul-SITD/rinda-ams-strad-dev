/* Answering questions one at a time: the online tests and the practice rounds (quiz_page() in includes/practice.php prints the page).
   Written for old browsers too: no fetch, no promises, no arrow functions.
   - An answer is kept in this browser at once and sent a moment later. It is forgotten here only when the school's server has it.
   - The time left always comes from the server; the clock of the phone or computer is never trusted. */
(function () {
  'use strict';
  var box = document.getElementById('quiz');
  if (!box) { return; }
  var C = JSON.parse(box.getAttribute('data-config'));
  function el(id) { return document.getElementById(id); }
  function each(list, f) { for (var i = 0; i < list.length; i++) { f(list[i], i); } }
  function has(o, k) { return Object.prototype.hasOwnProperty.call(o, k); }
  function size(o) { var n = 0, k; for (k in o) { if (has(o, k)) { n++; } } return n; }
  function plural(n, one) { return n + ' ' + one + (n === 1 ? '' : 's'); }

  // ---------- What this browser keeps: one entry for each answer, so that two tabs do not overwrite each other ----------
  var ROOT = 'rinda-quiz-', PRE = ROOT + C.key + '-', keeps = true;
  function put(k, v) { try { localStorage.setItem(PRE + k, v); } catch (e) { keeps = false; } }
  function get(k) { try { return localStorage.getItem(PRE + k); } catch (e) { return null; } }
  function drop(k) { try { localStorage.removeItem(PRE + k); } catch (e) { /* nothing kept */ } }
  function clean(mine) { // this attempt when it is over, and what is left of attempts of more than a week ago (the key ends in the time of the start)
    try {
      for (var i = localStorage.length - 1; i >= 0; i--) {
        var k = localStorage.key(i), m = k.indexOf(ROOT) === 0 ? k.match(/^rinda-quiz-[a-z]\d+-\d+-(\d+)-/) : null;
        if (m && (mine ? k.indexOf(PRE) === 0 : +m[1] < C.now - 604800)) { localStorage.removeItem(k); }
      }
    } catch (e) { /* nothing kept */ }
  }
  put('here', '1');
  clean(false);

  // ---------- Questions ----------
  var qs = [], byId = {}, saved = {}, dirty = {}, when = {}, flags = {}, at = 0, over = false, gone = false;
  each(box.querySelectorAll('[data-q]'), function (sec, i) {
    var q = { id: sec.getAttribute('data-q'), type: sec.getAttribute('data-type'), el: sec, i: i, fields: sec.querySelectorAll('.qz-opt input, input.form-control, textarea') };
    qs.push(q); byId[q.id] = q;
    saved[q.id] = JSON.stringify(read(q));
    each(q.fields, function (f) {
      f.addEventListener('change', function () { changed(q, 300); });
      f.addEventListener('input', function () { changed(q, f.type === 'radio' || f.type === 'checkbox' ? 300 : 1500); });
      f.addEventListener('focus', function () { if (f.parentNode.className.indexOf('qz-opt') >= 0) { f.parentNode.classList.toggle('is-focus', keys); } });
      f.addEventListener('blur', function () { f.parentNode.classList.remove('is-focus'); });
    });
    sec.querySelector('.qz-flag').addEventListener('click', function () { flags[q.id] = !flags[q.id]; put('f' + q.id, flags[q.id] ? '1' : ''); paint(q); });
    var clear = sec.querySelector('.qz-clear');
    if (clear) { clear.addEventListener('click', function () { write(q, null); changed(q, 300); q.fields[0].focus(); }); }
    flags[q.id] = get('f' + q.id) === '1';
  });
  var cells = el('qzGrid').getElementsByTagName('button'), keys = false;
  document.addEventListener('keydown', function () { keys = true; }, true);
  document.addEventListener('mousedown', function () { keys = false; }, true);

  function read(q) {
    if (q.type === 'multi') { var a = []; each(q.fields, function (f) { if (f.checked) { a.push(f.value); } }); return a.length ? a : null; }
    if (q.type === 'single' || q.type === 'truefalse') { var v = null; each(q.fields, function (f) { if (f.checked) { v = f.value; } }); return v; }
    var s = q.fields[0].value.replace(/[\uD800-\uDBFF][\uDC00-\uDFFF]|[\uD800-\uDFFF]/g, function (m) { return m.length > 1 ? m : ''; }); // half an emoji would make the whole message unreadable
    return /\S/.test(s) ? s : null;
  }
  function write(q, v) {
    if (q.type === 'blank' || q.type === 'written') { if (read(q) !== v) { q.fields[0].value = v === null ? '' : v; } return; }
    each(q.fields, function (f) { f.checked = q.type === 'multi' ? !!v && v.indexOf(f.value) >= 0 : f.value === v; });
  }
  function changed(q, wait) {
    var v = JSON.stringify(read(q));
    if (v === saved[q.id] && !has(dirty, q.id)) { return; }
    if (!size(dirty)) { since = Date.now(); }
    if (dirty[q.id] !== v) { dirty[q.id] = v; put('a' + q.id, v); when[q.id] = [Date.now(), steady()]; put('t' + q.id, String(Date.now())); }
    paint(q);
    if (!failing) { state(''); }
    later(wait);
  }
  function paint(q) {
    var done = read(q) !== null, flag = !!flags[q.id], b = q.el.querySelector('.qz-flag'), clear = q.el.querySelector('.qz-clear'), cell = cells[q.i], n = 0;
    b.setAttribute('aria-pressed', flag ? 'true' : 'false');
    if (clear) { clear.hidden = !done; }
    each(q.fields, function (f) { if (f.parentNode.className.indexOf('qz-opt') >= 0) { f.parentNode.classList.toggle('is-on', f.checked); } });
    cell.className = (done ? 'is-done' : '') + (flag ? ' is-flag' : '') + (q.i === at ? ' is-now' : '');
    cell.setAttribute('aria-label', 'Question ' + (q.i + 1) + (done ? ', answered' : ', not answered') + (flag ? ', to check later' : ''));
    if (q.i === at) { cell.setAttribute('aria-current', 'true'); } else { cell.removeAttribute('aria-current'); }
    each(qs, function (x) { n += read(x) !== null ? 1 : 0; });
    el('qzGridOpen').textContent = n + ' of ' + qs.length + ' done';
    el('qzGridOpen').setAttribute('aria-label', 'All questions: ' + n + ' of ' + qs.length + ' answered');
  }
  function show(i, focus) {
    var was = qs[at];
    at = Math.max(0, Math.min(qs.length - 1, i));
    each(qs, function (q) { q.el.hidden = q.i !== at; });
    paint(was); paint(qs[at]);
    put('at', String(at));
    el('qzBack').disabled = at === 0;
    el('qzNext').innerHTML = at === qs.length - 1 ? 'Finish' : 'Next <i class="fe fe-chevron-right" aria-hidden="true"></i>';
    view('q', focus);
  }
  function view(name, focus) {
    if (gone && name !== 'end') { return; }
    box.setAttribute('data-view', name);
    var h = (name === 'q' ? qs[at].el : box.querySelector({ grid: '.qz-side', check: '.qz-check', end: '.qz-end' }[name])).querySelector('h2');
    if (focus) { window.scrollTo(0, 0); try { h.focus({ preventScroll: true }); } catch (e) { h.focus(); } }
  }
  el('qzBack').addEventListener('click', function () { flush(); show(at - 1, true); });
  el('qzNext').addEventListener('click', function () { flush(); if (at === qs.length - 1) { check(); } else { show(at + 1, true); } });
  el('qzGridOpen').addEventListener('click', function () { view('grid', true); });
  el('qzGridClose').addEventListener('click', function () { view('q', true); });
  el('qzReturn').addEventListener('click', function () { view('q', true); });
  el('qzCheckOpen').addEventListener('click', check);
  each(cells, function (b, i) { b.addEventListener('click', function () { flush(); show(i, true); }); });

  // ---------- Handing in ----------
  function links(list) {
    var d = document.createElement('div');
    d.className = 'qz-links';
    each(list, function (q) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'btn btn-secondary'; b.textContent = String(q.i + 1);
      b.setAttribute('aria-label', 'Go to question ' + (q.i + 1));
      b.addEventListener('click', function () { show(q.i, true); });
      d.appendChild(b);
    });
    return d;
  }
  function line(text) { var p = document.createElement('p'); p.textContent = text; return p; }
  function check() {
    var open = [], look = [], sum = el('qzSum');
    each(qs, function (q) { if (read(q) === null) { open.push(q); } if (flags[q.id]) { look.push(q); } });
    sum.innerHTML = '';
    sum.appendChild(line(open.length ? 'You answered ' + (qs.length - open.length) + ' of ' + qs.length + ' questions. Not answered yet:' : 'You answered all ' + qs.length + ' questions.'));
    if (open.length) { sum.appendChild(links(open)); }
    if (look.length) { sum.appendChild(line('You marked these to check later:')); sum.appendChild(links(look)); }
    flush();
    view('check', true);
  }
  el('qzHand').addEventListener('click', function () { handing = true; ending('Handing in…', 'Keep this page open.'); send(); });

  function ending(title, text) {
    if (el('qzEndTitle').textContent !== title) { el('qzEndTitle').textContent = title; }
    if (el('qzEndText').textContent !== text) { el('qzEndText').textContent = text; }
    if (box.getAttribute('data-view') !== 'end') { view('end', true); }
  }
  function button(text, f) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn-primary'; b.textContent = text;
    b.addEventListener('click', f);
    el('qzEndButton').innerHTML = '';
    if (text) { el('qzEndButton').appendChild(b); }
  }
  function finished(d, lost) {
    gone = true;
    clearTimeout(timer);
    clean(true);
    var go = function () { location.replace(d.to); };
    if (!lost) { go(); return; }
    state('');
    ending(d.message || 'This is handed in', (lost === 1 ? '1 answer' : lost + ' answers') + ' did not reach the school in time and could not be counted. What was saved before is handed in. Tell your teacher if this happened because of the network.');
    button('Go on', go);
  }

  // ---------- Sending ----------
  var token = C.token, xhr = null, timer = 0, due = 0, since = 0, tries = 0, failing = false, handing = false, left = 0, full = false, out = '', page = 'p' + Math.random().toString(36).slice(2, 12), number = 0;
  function later(ms) {
    var t = Date.now() + ms;
    if (timer && due <= t && !(ms > 300 && ms < 2000 && !failing && Date.now() - since < 8000)) { return; } // while typing: a moment after the last letter, but at least every 8 seconds
    clearTimeout(timer);
    due = t;
    timer = setTimeout(function () { timer = 0; send(); }, ms);
  }
  function flush() { if (size(dirty) && !failing) { send(); } }
  function state(text, bad) {
    var s = el('qzState'), t = text || (size(dirty) ? 'Saving…' : 'Saved');
    if (s.textContent !== t) { s.textContent = t; }
    s.className = 'qz-state' + (bad ? ' is-bad' : '');
  }
  function age(k) { // seconds since this answer was given; the smaller of two clocks, because the clock of a phone can jump
    var w = when[k], t = Date.now() - (w ? w[0] : +get('t' + k) || Date.now());
    return Math.max(0, Math.round((w ? Math.min(t, steady() - w[1]) : t) / 1000));
  }
  function send() {
    if (xhr || gone) { return; }
    clearTimeout(timer); timer = 0;
    var batch = {}, answers = {}, ages = {}, k, leaving = left, body, x = new XMLHttpRequest(), ended = false, wantFull = full;
    if (handing || over) { each(qs, function (q) { var v = get('a' + q.id); if (v !== null && !has(dirty, q.id)) { dirty[q.id] = v; } }); } // what another tab could not send
    for (k in dirty) { if (has(dirty, k)) { batch[k] = dirty[k]; answers[k] = JSON.parse(dirty[k]); ages[k] = age(k); } }
    body = 'id=' + C.id + '&do=' + (handing ? 'submit' : over ? 'time' : 'save') + '&csrf_token=' + encodeURIComponent(token)
      + '&answers=' + encodeURIComponent(JSON.stringify(answers)) + '&ages=' + encodeURIComponent(JSON.stringify(ages)) + (leaving ? '&left=' + leaving : '') + (wantFull ? '&full=1' : '')
      + '&page=' + page + '&n=' + (++number); // the server passes over a message that comes after a later one
    xhr = x;
    function end(d) { // d: the server's answer, or null when there was none
      if (ended) { return; }
      ended = true; xhr = null;
      if (gone) { return; }
      if (d && x.status === 419 && d.token && token !== d.token) { token = d.token; send(); return; }
      if (!d || !d.ok) { failed(x.status, d); return; }
      tries = 0; failing = false; out = '';
      left -= leaving;
      for (k in batch) {
        if (!has(batch, k)) { continue; }
        saved[k] = batch[k];
        if (dirty[k] === batch[k]) { delete dirty[k]; if (get('a' + k) === batch[k]) { drop('a' + k); } }
      }
      if (d.done) { finished(d, size(dirty) + (d.lost || 0)); return; }
      each(d.refused || [], function (id) { if (byId[id]) { note('Your answer to question ' + (byId[id].i + 1) + ' could not be saved. Please answer it again.'); write(byId[id], null); saved[id] = 'null'; paint(byId[id]); } });
      if (d.left !== undefined && d.left !== null) { clock(d.left); }
      if (d.values) { if (wantFull) { full = false; } take(d.values); } // also when a newer answer came from another device
      state('');
      if (over || handing) { later(1000); } else if (size(dirty)) { later(300); } else if (C.left !== null) { later(30000); } // the time may have been changed by the teacher
    }
    x.open('POST', C.url, true);
    x.timeout = 15000;
    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    x.setRequestHeader('Accept', 'application/json');
    x.onload = function () { var d = null; try { d = JSON.parse(x.responseText); } catch (e) { /* not an answer of ours */ } end(d && typeof d === 'object' ? d : null); };
    x.onerror = x.ontimeout = x.onabort = function () { end(null); };
    if (size(batch) && !failing) { state('Saving…'); }
    x.send(body);
  }
  function failed(status, d) {
    var n = size(dirty), text;
    failing = true;
    if (status === 401 || status === 404) {
      text = status === 401 ? 'You were signed out.' : 'Someone else has signed in on this browser.';
      out = text + (keeps ? ' Your answers are kept on this device. ' : ' Keep this page open. ') + 'Sign in again to go on.';
      text = out;
    } else if (status === 403 && d && d.message) { text = d.message;
    } else if (n) { text = 'Not saved yet, keep this page open. ' + (keeps ? 'Your answers are kept on this device and sent when the network is back.' : 'We keep trying.');
    } else { text = 'No connection at the moment. What you answered so far is saved.'; }
    state(text, true);
    if (out) { signIn(); }
    if (over || handing) {
      ending(over ? 'The time is over' : 'Not handed in yet', out || 'There is no connection. Keep this page open: your answers are handed in as soon as the network is back.');
      if (!over) { button('Go back to the questions', function () { handing = false; button(''); view('q', true); }); }
    }
    later([2000, 3000, 5000, 8000, over ? 8000 : 15000][Math.min(tries++, 4)]);
  }
  function signIn() {
    var a = document.createElement('a');
    a.className = 'btn btn-secondary'; a.textContent = 'Sign in'; a.href = C.page;
    if (keeps) { a.addEventListener('click', function () { gone = true; }); } else { a.target = '_blank'; } // without storage this page must stay open: it goes on by itself
    el('qzState').appendChild(a);
  }
  window.addEventListener('online', function () { tries = 0; send(); });

  /** Answers given on another device or in another tab, where nothing newer waits here. */
  function take(values) {
    for (var id in values) {
      if (!has(values, id) || !byId[id] || has(dirty, id)) { continue; }
      var v = JSON.stringify(values[id]);
      if (v !== saved[id]) { write(byId[id], values[id]); saved[id] = v; paint(byId[id]); }
    }
  }
  window.addEventListener('storage', function (e) {
    if (gone || !e.key || e.key.indexOf(PRE) !== 0) { return; }
    var k = e.key.slice(PRE.length), q = byId[k.slice(1)];
    if (k === 'here' && e.newValue === null) { full = true; send(); return; } // handed in from the other tab
    if (k.charAt(0) !== 'a' || !q || has(dirty, q.id) || !e.newValue) { return; }
    try { write(q, JSON.parse(e.newValue)); } catch (x) { return; }
    saved[q.id] = e.newValue; // the other tab sends it
    paint(q);
  });

  // ---------- Time ----------
  var base = null, told = null, clockText = el('qzTime');
  function steady() { return window.performance && performance.now ? performance.now() : Date.now(); }
  /** Seconds left. A sleeping phone may stop the steady clock but not the other one, so the larger distance counts until the server has said more. */
  function remaining() { return base === null ? null : base.left - Math.max(0, steady() - base.p, Date.now() - base.d) / 1000; }
  function clock(seconds) {
    var before = remaining();
    base = { left: seconds, p: steady(), d: Date.now() };
    if (before !== null && told !== null && before > 0 && Math.abs(seconds - before) > 20 && !base.odd) { note('The time was corrected: ' + words(seconds) + ' left.'); }
    if (seconds > 0 && over) { over = false; if (!handing) { button(''); view('q', true); } }
    tick();
  }
  function words(s) { return s >= 120 ? plural(Math.round(s / 60), 'minute') : plural(Math.max(0, Math.round(s)), 'second'); }
  function two(n) { return (n < 10 ? '0' : '') + n; }
  function tick() {
    if (base === null || gone) { return; }
    var r = remaining(), s = Math.max(0, Math.ceil(r)), h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60);
    if (Math.abs((Date.now() - base.d) - (steady() - base.p)) > 3000 && !base.odd) { base.odd = true; send(); } // it slept, or its clock was changed: ask the server
    clockText.textContent = (h ? h + ':' + two(m) : m) + ':' + two(s % 60);
    clockText.className = 'qz-time' + (s <= 60 ? ' is-last' : s <= 300 ? ' is-low' : '');
    var step = s <= 60 ? 60 : s <= 300 ? 300 : 0;
    if (told !== null && step && told !== step) { el('qzSay').textContent = words(s) + ' left.'; }
    told = step;
    if (r <= 0 && !over) {
      over = true;
      ending('The time is over', 'Handing in your answers. Keep this page open.');
      button('');
      if (!xhr) { send(); }
    }
  }
  function note(text) { var n = el('qzNote'); n.textContent = text; n.hidden = false; el('qzSay').textContent = text; }

  // ---------- Leaving the page ----------
  var away = 0, isAway = false;
  document.addEventListener('visibilitychange', function () {
    if (gone) { return; }
    if (document.hidden) {
      flush();
      if (C.leaving) { away = setTimeout(function () { isAway = true; left++; send(); }, 1500); } // not when the page is only loaded again
      return;
    }
    clearTimeout(away);
    if (isAway && !get('told')) { put('told', '1'); note('You left the test page. Your teacher can see how often this happens. The time keeps running.'); }
    isAway = false; full = true;
    send();
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) { full = true; send(); } });
  window.addEventListener('beforeunload', function (e) { if (!gone) { e.preventDefault(); e.returnValue = 'Your answers are not handed in yet.'; return e.returnValue; } });

  // ---------- Start ----------
  each(qs, function (q) { // answers this browser could not send before
    var v = get('a' + q.id);
    if (v === null) { return; }
    try { write(q, JSON.parse(v)); } catch (e) { drop('a' + q.id); return; }
    v = JSON.stringify(read(q));
    if (v !== saved[q.id]) { dirty[q.id] = v; } else { drop('a' + q.id); }
  });
  each(qs, paint);
  each(box.querySelectorAll('.qz-card img'), function (img) { // a picture that did not arrive is fetched again
    var n = 0;
    img.addEventListener('error', function () { if (n++ < 20) { setTimeout(function () { img.src = img.src.replace(/&try=\d+$/, '') + '&try=' + n; }, 4000); } });
    if (img.complete && !img.naturalWidth) { img.src = img.src + '&try=0'; }
  });
  state('');
  box.classList.remove('is-loading');
  show(+get('at') || 0, false);
  if (C.left !== null) { clock(C.left); setInterval(tick, 500); }
  send();
})();
