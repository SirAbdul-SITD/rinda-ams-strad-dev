/* The drag and drop report card builder (Assessments > Result format > Edit). The page itself is drawn by
   ui/report-card.js, exactly as it prints; this file adds moving, sizing, the options and saving. */
(function () {
  'use strict';
  var B = window.RFB, root = document.getElementById('rfb');
  if (!B || !root || !window.RC) return;
  var PX = 96 / 25.4, D = B.design, C = B.sample, M = B.meta, sel = [], zoom = 1, page = 0, tight = {}, clip = [], fitted = true;
  var past = [], future = [], lastKey = '', lastAt = 0, rev = B.rev, name = B.name, dirty = 0, saved = 0, busy = false, stopped = false, timer = 0, published = B.live, changedSince = false, lost = null;
  var fieldLabel = {}; B.fields.forEach(function (f) { fieldLabel[f[0]] = f[1]; });

  // ---------------------------------------------------------------- small helpers
  function h(tag, a) {
    var e = document.createElement(tag), i, k;
    for (k in a || {}) { if (k === 'on') for (i in a.on) e.addEventListener(i, a.on[i]); else if (k === 'text') e.textContent = a.text; else if (k in e && k !== 'list' && k !== 'style') e[k] = a[k]; else e.setAttribute(k, a[k]); }
    for (i = 2; i < arguments.length; i++) if (arguments[i]) e.append(arguments[i]);
    return e;
  }
  function icon(n) { return h('span', { className: 'fe fe-' + n, 'aria-hidden': 'true' }); }
  function btn(ic, label, fn, cls, text) { var b = h('button', { type: 'button', className: 'rb-btn ' + (cls || ''), title: label, on: { click: fn } }, ic && icon(ic), text && h('span', { text: text })); if (!text) b.setAttribute('aria-label', label); return b; }
  function copy(o) { return JSON.parse(JSON.stringify(o)); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function r2(v) { return Math.round(v * 100) / 100; }
  function uid() { var s; do { s = 'n' + Math.random().toString(36).slice(2, 9); } while (find(s)); return s; }
  function find(id) { for (var i = 0; i < D.blocks.length; i++) if (D.blocks[i].id === id) return D.blocks[i]; return null; }
  function picked() { return sel.map(find).filter(Boolean); }

  // ---------------------------------------------------------------- what can be added
  function S(o) { var s = { font: '', size: 10, b: false, i: false, u: false, up: false, al: 'left', va: 'top', c: '#111111', bg: '', bc: '#333333', bw: 0, r: 0, pad: 0, lh: 1.25 }; for (var k in o || {}) s[k] = o[k]; return s; }
  function fields(list) { return list.map(function (k) { return { k: k, label: fieldLabel[k] }; }); }
  function cols(list) { return list.map(function (k) { return { k: k, label: k === 'ca' ? 'CA #' : B.columns[k], w: k === 'subject' ? 24 : k === 'remark' ? 15 : 0 }; }); }
  var KINDS = {
    text: ['type', 'Text', 80, 10, function () { return { text: 'Type here' }; }, { size: 11 }],
    details: ['user', 'Pupil details', 120, 24, function () { return { fields: fields(['student_name', 'admission_no', 'class', 'gender', 'age', 'position']), cols: 2, lay: 'line', empty: 'blank', lc: '#444444', bold: true }; }],
    marks: ['grid', 'Marks table', 180, 95, function () { return { src: 'main', cols: cols(['subject', 'ca', 'exam', 'total', 'grade', 'remark']), hb: '#1f3a5f', hc: '#ffffff', grid: 'all', gc: '#9aa3af', stripe: false, sc: '#f3f5f8', skip: false, sum: false, fill: false, up: false }; }, { size: 9 }],
    ratings: ['star', 'Behaviour and skills', 60, 45, function () { return { grp: B.groups[0] || '', title: B.groups[0] || '', show: 'value', hb: '#1f3a5f', hc: '#ffffff', gc: '#9aa3af', fill: false }; }, { size: 8.5 }],
    comment: ['message-square', 'Comment', 180, 13, function () { return { k: 'class_teacher', label: B.remarks.class_teacher, lines: false }; }],
    sign: ['edit-2', 'Signature or stamp', 50, 22, function () { return { who: 'head', label: "Head's signature", line: true, date: false }; }, { size: 9 }],
    gradekey: ['list', 'Grade key', 60, 40, function () { return { lay: 'table', title: '', hb: '#1f3a5f', hc: '#ffffff', gc: '#9aa3af' }; }, { size: 8.5 }],
    ratingkey: ['help-circle', 'Rating key', 150, 6, function () { return { title: 'Ratings:' }; }, { size: 8 }],
    logo: ['shield', 'School logo', 26, 26, function () { return { shape: 'square', o: 1 }; }],
    photo: ['camera', 'Pupil photo', 26, 30, function () { return { shape: 'square', o: 1 }; }, { bw: .3 }],
    image: ['image', 'Picture', 40, 30, function () { return { src: '', fit: 'contain', o: 1 }; }],
    line: ['minus', 'Line', 180, 2, function () { return { dash: false }; }, { bw: .3 }],
    box: ['square', 'Box or frame', 80, 40, function () { return { dash: false }; }, { bw: .4 }]
  };
  var READY = [['School name', 'text', { text: '{school_name}' }, { size: 20, b: true, al: 'center' }, 140, 12], ['School address', 'text', { text: '{school_address}' }, { size: 10, al: 'center' }, 140, 7],
    ['Term and session', 'text', { text: '{term} report, {session}' }, { size: 12, b: true, al: 'center' }, 140, 8], ['Next term date', 'text', { text: 'Next term begins: {next_term}' }, { size: 10, b: true }, 90, 6],
    ['Attendance', 'details', { fields: fields(['days_opened', 'days_present', 'days_absent']), cols: 1, lay: 'table', empty: 'blank', lc: '#444444', bold: true }, { size: 9.5 }, 60, 18],
    ['Position and average', 'details', { fields: fields(['position', 'class_size', 'average', 'total']), cols: 4, lay: 'stack', empty: 'blank', lc: '#444444', bold: true }, { size: 12, al: 'center' }, 150, 13]];
  function label(b) {
    if (b.t === 'text') return (b.p.text || 'Empty text').replace(/\s+/g, ' ').replace(/\{([a-z0-9_]+)\}/g, function (m, k) { return fieldLabel[k] || m; }).slice(0, 34);
    if (b.t === 'comment') return b.p.label || B.remarks[b.p.k];
    if (b.t === 'sign') return b.p.label || (b.p.who === 'stamp' ? 'School stamp' : 'Signature');
    if (b.t === 'ratings') return b.p.title || b.p.grp || KINDS.ratings[1];
    return KINDS[b.t][1];
  }

  // ---------------------------------------------------------------- the frame of the page
  var status = h('span', { className: 'rb-status', role: 'status' }), stage = h('div', { className: 'rb-stage', tabIndex: -1 }), panel = h('div', { className: 'rb-panel' }), palette = h('div', { className: 'rb-palette' }), zoomText = h('button', { type: 'button', className: 'rb-btn rb-zoom', title: 'Fit the page', on: { click: function () { fitted = true; setZoom(); } } });
  var undoB = btn('corner-up-left', 'Undo (Ctrl+Z)', undo), redoB = btn('corner-up-right', 'Redo (Ctrl+Y)', redo), pubB = h('button', { type: 'button', className: 'btn btn-primary', text: 'Publish', on: { click: publish } });
  var nameI = h('input', { className: 'form-control rb-name', value: name, maxLength: 120, 'aria-label': 'Name of this format', on: { input: function () { name = nameI.value; touch(); } } });
  var who = h('select', { className: 'custom-select rb-who', 'aria-label': 'Show with', on: { change: pupil } }, h('option', { value: '', text: 'Sample pupil' }));
  var groups = {};
  B.pupils.list.forEach(function (p) { var k = p.class || 'No class'; if (!groups[k]) who.append(groups[k] = h('optgroup', { label: k })); groups[k].append(h('option', { value: p.id, text: p.name + ' (' + p.n + ')' })); });
  root.replaceChildren(
    h('div', { className: 'rb-bar' }, h('a', { className: 'rb-btn', href: 'result-format.php', title: 'All formats', 'aria-label': 'All formats' }, icon('arrow-left')), nameI, undoB, redoB,
      h('span', { className: 'rb-group' }, btn('zoom-out', 'Smaller', function () { fitted = false; setZoom(zoom / 1.2); }), zoomText, btn('zoom-in', 'Larger', function () { fitted = false; setZoom(zoom * 1.2); })),
      who, btn('settings', 'Page settings', function () { pick([]); }, '', 'Page'), h('span', { className: 'rb-gap' }), status, btn('printer', 'Print a test copy', testPrint, '', 'Test print'), pubB),
    h('p', { className: 'rb-small' , text: 'On a phone you can make small changes. Designing is much easier on a computer.' }),
    h('div', { className: 'rb-main' }, palette, stage, panel));

  function tool(ic, text, make) {
    var b = h('button', { type: 'button', className: 'rb-tool' }, icon(ic), h('span', { text: text })), dragged = false;
    b.addEventListener('pointerdown', function (e) {
      dragged = false;
      if (e.button || e.pointerType === 'touch') return; // on a touch screen: tap to add, so the list can be scrolled
      var x0 = e.clientX, y0 = e.clientY, ghost = null;
      function mv(ev) {
        if (!ghost && Math.abs(ev.clientX - x0) + Math.abs(ev.clientY - y0) < 5) return;
        if (!ghost) { var n = make(); ghost = h('div', { className: 'rb-ghost', text: text }); ghost.style.width = n.w * PX * zoom + 'px'; ghost.style.height = n.h * PX * zoom + 'px'; ghost.n = n; document.body.append(ghost); dragged = true; }
        ghost.style.left = ev.clientX - ghost.offsetWidth / 2 + 'px'; ghost.style.top = ev.clientY - ghost.offsetHeight / 2 + 'px';
      }
      function up(ev) {
        removeEventListener('pointermove', mv); removeEventListener('pointerup', up); removeEventListener('pointercancel', up);
        if (!ghost) return;
        ghost.remove();
        var p = pageAt(ev.clientX, ev.clientY);
        if (p && ev.type === 'pointerup') { var n = ghost.n; n.pg = p.i; n.x = p.x - n.w / 2; n.y = p.y - n.h / 2; place(n); }
      }
      addEventListener('pointermove', mv); addEventListener('pointerup', up); addEventListener('pointercancel', up);
      e.preventDefault(); b.focus({ preventScroll: true });
    });
    b.addEventListener('click', function () {
      if (dragged) { dragged = false; return; }
      var n = make(), s = RC.paper(D), k = D.blocks.filter(function (b) { return b.pg === page; }).length % 6; n.pg = page; n.x = (s[0] - n.w) / 2 + k * 3; n.y = s[1] / 3 + k * 4; place(n);
    });
    return b;
  }
  function make(t, p, s, w, hh) { var k = KINDS[t], n = { id: uid(), t: t, pg: 0, x: 0, y: 0, w: w || k[2], h: hh || k[3], lock: false, p: p ? copy(p) : k[4](), s: S(s || k[5]) }, z = RC.paper(D); n.w = Math.min(n.w, z[0] - 10); return n; }
  function place(n) { var s = RC.paper(D); n.x = r2(clamp(Math.round(n.x * 2) / 2, 0, Math.max(0, s[0] - n.w))); n.y = r2(clamp(Math.round(n.y * 2) / 2, 0, Math.max(0, s[1] - n.h))); keep(); D.blocks.push(n); sel = [n.id]; page = n.pg; changed(); }
  palette.append(h('h2', { text: 'Add to the page' }), h('p', { className: 'rb-hint', text: 'Drag onto the page, or click.' }));
  var t1 = h('div', { className: 'rb-tools' }), t2 = h('div', { className: 'rb-tools' });
  Object.keys(KINDS).forEach(function (t) { t1.append(tool(KINDS[t][0], KINDS[t][1], function () { return make(t); })); });
  READY.forEach(function (x) { t2.append(tool('plus', x[0], function () { return make(x[1], x[2], x[3], x[4], x[5]); })); });
  palette.append(t1, h('h2', { text: 'Ready made' }), t2);

  // ---------------------------------------------------------------- drawing
  var sheets = [];
  function build() {
    var s = RC.paper(D), i; sheets = []; stage.replaceChildren();
    for (i = 0; i < D.pages; i++) (function (i) {
      var sheet = h('div', { className: 'rb-sheet' }), over = h('div', { className: 'rb-over' }), hold = h('div', { className: 'rb-hold' }, sheet, over);
      sheet.style.width = s[0] + 'mm'; sheet.style.height = s[1] + 'mm';
      over.addEventListener('pointerdown', function (e) { if (e.target === over) marquee(e, i); });
      stage.append(D.pages > 1 ? h('p', { className: 'rb-pageno', text: 'Page ' + (i + 1) }) : '', hold);
      sheets.push({ hold: hold, sheet: sheet, over: over });
    })(i);
    page = Math.min(page, D.pages - 1);
    setZoom(fitted ? 0 : zoom);
  }
  function setZoom(z) {
    var s = RC.paper(D), room = stage.clientWidth - 48;
    zoom = z ? clamp(z, .25, 4) : clamp(room / (s[0] * PX), .25, 1.6);
    zoomText.textContent = Math.round(zoom * 100) + '%';
    sheets.forEach(function (x) { x.hold.style.width = s[0] * PX * zoom + 'px'; x.hold.style.height = s[1] * PX * zoom + 'px'; x.sheet.style.transform = 'scale(' + zoom + ')'; });
    frames();
  }
  function draw() {
    tight = {};
    sheets.forEach(function (x, i) { var t = RC.mount(x.sheet, D, C, M, i, { image: B.image, edit: true, trace: true }); for (var k in t) tight[k] = t[k]; });
    frames();
  }
  function box(e, b) { e.style.left = b.x * PX * zoom + 'px'; e.style.top = b.y * PX * zoom + 'px'; e.style.width = b.w * PX * zoom + 'px'; e.style.height = b.h * PX * zoom + 'px'; }
  function frames() {
    var act = document.activeElement, focus = act && act.classList.contains('rb-b') ? act.dataset.id : null;
    sheets.forEach(function (x) { x.over.replaceChildren(); });
    D.blocks.forEach(function (b) {
      if (!sheets[b.pg]) return;
      var on = sel.indexOf(b.id) >= 0, e = h('div', { className: 'rb-b' + (on ? ' on' : '') + (b.lock ? ' lock' : '') + (tight[b.id] && tight[b.id].cut ? ' cut' : ''), tabIndex: 0, role: 'button', 'aria-pressed': on ? 'true' : 'false', 'aria-label': label(b) + (b.lock ? ', locked' : '') });
      e.dataset.id = b.id; box(e, b);
      e.addEventListener('pointerdown', function (ev) { grab(ev, b); });
      e.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); pick([b.id]); } });
      e.addEventListener('dblclick', function () { var i = panel.querySelector('textarea,input[type=text]'); if (i) { i.focus(); i.select(); } });
      if (on && sel.length === 1 && !b.lock) ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].forEach(function (d) { var g = h('i', { className: 'rb-h ' + d }); g.addEventListener('pointerdown', function (ev) { stretch(ev, b, d); }); e.append(g); });
      sheets[b.pg].over.append(e);
      if (focus === b.id) e.focus({ preventScroll: true });
    });
  }
  function live(b) { // while dragging: only move what is there
    var s = sheets[b.pg], e = s.sheet.shadowRoot.querySelector('.b[data-id="' + b.id + '"]'), f = s.over.querySelector('[data-id="' + b.id + '"]');
    if (e) { e.style.left = b.x + 'mm'; e.style.top = b.y + 'mm'; e.style.width = b.w + 'mm'; e.style.height = b.h + 'mm'; }
    if (f) box(f, b);
    return e;
  }

  // ---------------------------------------------------------------- changes, undo, saving
  function keep(key) {
    var now = Date.now();
    if (key && key === lastKey && now - lastAt < 1200) { lastAt = now; return; }
    lastKey = key || ''; lastAt = now; past.push(JSON.stringify(D)); if (past.length > 120) past.shift(); future = [];
  }
  function changed(soft) { touch(); draw(); if (!soft) side(); tools(); }
  function tools() { undoB.disabled = !past.length; redoB.disabled = !future.length; }
  function back(from, to) {
    if (!from.length) return;
    to.push(JSON.stringify(D)); var p = D.pages, o = D.orient, q = D.paper; D = JSON.parse(from.pop()); lastKey = '';
    sel = sel.filter(find); if (p !== D.pages || o !== D.orient || q !== D.paper) build(); changed();
  }
  function undo() { back(past, future); }
  function redo() { back(future, past); }
  function say(t, cls) { status.textContent = t; status.className = 'rb-status ' + (cls || ''); }
  function touch() { dirty++; changedSince = true; if (stopped) return; say('Not saved yet'); clearTimeout(timer); timer = setTimeout(save, 1200); }
  function post(a, extra) {
    var f = new FormData(); f.append('action', a); f.append('id', B.id); f.append('csrf_token', B.csrf); for (var k in extra || {}) f.append(k, extra[k]);
    return fetch('draft-result-format.php', { method: 'POST', body: f, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } }).then(function (r) { return r.json().then(function (j) { j.status = r.status; return j; }); });
  }
  function save(pub) {
    if (busy || stopped || (pub !== true && saved === dirty && !lost)) return Promise.resolve(null);
    busy = true; clearTimeout(timer); var again = !!lost, q = lost || { act: pub === true ? 'publish' : 'save', design: JSON.stringify(D), rev: rev, name: name, at: dirty }; lost = null; say(q.act === 'publish' ? 'Publishing…' : 'Saving…');
    return post(q.act, { design: q.design, rev: q.rev, name: q.name }).then(function (j) {
      busy = false; if (j.rev) rev = j.rev;
      if (!j.success) {
        if (j.conflict || j.status === 409 || j.status === 419 || j.status === 401) { stopped = true; }
        say(j.message || 'Not saved', 'bad'); if (!stopped && pub !== true) timer = setTimeout(save, 8000); return j;
      }
      if (q.act === 'publish') published = true;
      saved = q.at; if (pub === true && again && (q.act !== 'publish' || saved !== dirty)) return save(true); if (saved !== dirty) timer = setTimeout(save, 600);
      say(q.act === 'publish' ? 'Published' : (published && changedSince ? 'Saved, not published yet' : 'Saved'), 'ok'); return j;
    }, function () { busy = false; lost = q; /* it may have arrived: send exactly the same again first */ say('No connection. Your work is still here and will be saved when you are back online.', 'bad'); timer = setTimeout(save, 8000); return null; });
  }
  function publish(sure) {
    sure = sure === true;
    if (busy) { setTimeout(function () { publish(sure); }, 300); return; }
    var cut = Object.keys(tight).filter(function (k) { return tight[k].cut; }).map(find).filter(Boolean).map(label);
    var out = D.blocks.filter(off).map(label), ask = (cut.length ? 'Some text does not fit and will be cut off: ' + cut.join(', ') + '.\n\n' : '') + (out.length ? 'Partly or fully off the page: ' + out.join(', ') + '.\n\n' : '');
    if (ask && !sure) { rindaAsk(ask + 'Publish anyway?').then(function (yes) { if (yes) publish(true); }); return; }
    pubB.disabled = true;
    save(true).then(function (j) {
      pubB.disabled = false;
      if (!j || !j.success) return;
      published = true; changedSince = saved !== dirty;
      say(''); status.append(j.used ? 'Published. Results print with it from now on.' : 'Published. ', j.used ? '' : h('a', { href: 'result-format.php#use', text: 'Choose which classes use it' })); status.className = 'rb-status ok';
    });
  }
  addEventListener('beforeunload', function (e) { if (saved !== dirty) { e.preventDefault(); e.returnValue = ''; } });
  addEventListener('online', function () { if (saved !== dirty) save(); });

  // ---------------------------------------------------------------- choosing and moving
  function pick(ids) { sel = ids; lastKey = ''; var b = picked()[0]; if (b) page = b.pg; frames(); side(); }
  function pageAt(x, y) { for (var i = 0; i < sheets.length; i++) { var r = sheets[i].hold.getBoundingClientRect(); if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) return { i: i, x: (x - r.left) / PX / zoom, y: (y - r.top) / PX / zoom }; } return null; }
  function follow(e, mv, up) {
    function done(ev) { removeEventListener('pointermove', mv); removeEventListener('pointerup', done); removeEventListener('pointercancel', done); lines(); up(ev); }
    addEventListener('pointermove', mv); addEventListener('pointerup', done); addEventListener('pointercancel', done); e.preventDefault(); e.stopPropagation();
  }
  function marquee(e, i) {
    if (e.button) return;
    page = i;
    if (e.pointerType === 'touch') { pick([]); return; }
    var o = sheets[i].over, r = o.getBoundingClientRect(), x0 = e.clientX - r.left, y0 = e.clientY - r.top, m = h('div', { className: 'rb-marq' }), a = null, was = e.shiftKey ? sel.slice() : [];
    o.append(m);
    follow(e, function (ev) { var x = ev.clientX - r.left, y = ev.clientY - r.top; a = [Math.min(x, x0), Math.min(y, y0), Math.abs(x - x0), Math.abs(y - y0)]; m.style.cssText = 'left:' + a[0] + 'px;top:' + a[1] + 'px;width:' + a[2] + 'px;height:' + a[3] + 'px'; }, function () {
      m.remove(); var k = PX * zoom, ids = was;
      if (a && a[2] + a[3] > 6) D.blocks.forEach(function (b) { if (b.pg === i && !b.lock && ids.indexOf(b.id) < 0 && b.x * k < a[0] + a[2] && (b.x + b.w) * k > a[0] && b.y * k < a[1] + a[3] && (b.y + b.h) * k > a[1]) ids.push(b.id); });
      pick(ids);
    });
    stage.focus({ preventScroll: true });
  }
  function edges(pg, not) { // places to line up with
    var s = RC.paper(D), x = [0, s[0] / 2, s[0]], y = [0, s[1] / 2, s[1]];
    D.blocks.forEach(function (b) { if (b.pg === pg && not.indexOf(b.id) < 0) { x.push(b.x, b.x + b.w / 2, b.x + b.w); y.push(b.y, b.y + b.h / 2, b.y + b.h); } });
    return [x, y];
  }
  function near(list, pts) { var best = null, lim = 5 / PX / zoom; list.forEach(function (l) { pts.forEach(function (p) { var d = l - p; if (Math.abs(d) < lim && (!best || Math.abs(d) < Math.abs(best.d))) best = { d: d, at: l }; }); }); return best; }
  function lines(pg, x, y) {
    document.querySelectorAll('.rb-line').forEach(function (e) { e.remove(); });
    if (pg == null) return;
    [[x, 'v', 'left'], [y, 'o', 'top']].forEach(function (l) { if (l[0] == null) return; var e = h('i', { className: 'rb-line ' + l[1] }); e.style[l[2]] = l[0] * PX * zoom + 'px'; sheets[pg].over.append(e); });
  }
  function grab(e, b) {
    if (e.button) return;
    if (e.shiftKey || e.ctrlKey || e.metaKey) { e.preventDefault(); var i = sel.indexOf(b.id), s = sel.slice(); if (i < 0) s.push(b.id); else s.splice(i, 1); pick(s.filter(function (k) { return find(k).pg === b.pg; })); return; }
    var fresh = sel.indexOf(b.id) < 0;
    if (fresh) pick([b.id]);
    if (e.pointerType === 'touch' && fresh) { return; } // first touch chooses, the next one moves: the page can still be scrolled
    var list = picked().filter(function (k) { return !k.lock; }), x0 = e.clientX, y0 = e.clientY, start = list.map(function (k) { return [k.x, k.y]; }), moved = false, ed = edges(b.pg, sel);
    if (!list.length) { e.preventDefault(); return; }
    var bx = [Infinity, Infinity, -Infinity, -Infinity]; list.forEach(function (k) { bx = [Math.min(bx[0], k.x), Math.min(bx[1], k.y), Math.max(bx[2], k.x + k.w), Math.max(bx[3], k.y + k.h)]; });
    follow(e, function (ev) {
      var dx = (ev.clientX - x0) / PX / zoom, dy = (ev.clientY - y0) / PX / zoom, gx = null, gy = null;
      if (!moved) { if (Math.abs(ev.clientX - x0) + Math.abs(ev.clientY - y0) < 4) return; moved = true; keep(); }
      if (ev.shiftKey) { if (Math.abs(dx) > Math.abs(dy)) dy = 0; else dx = 0; }
      if (!ev.altKey) {
        gx = near(ed[0], [bx[0] + dx, (bx[0] + bx[2]) / 2 + dx, bx[2] + dx]); gy = near(ed[1], [bx[1] + dy, (bx[1] + bx[3]) / 2 + dy, bx[3] + dy]);
        dx = gx ? dx + gx.d : Math.round((bx[0] + dx) * 2) / 2 - bx[0]; dy = gy ? dy + gy.d : Math.round((bx[1] + dy) * 2) / 2 - bx[1];
      }
      list.forEach(function (k, i) { k.x = r2(start[i][0] + dx); k.y = r2(start[i][1] + dy); live(k); });
      lines(b.pg, gx && gx.at, gy && gy.at);
    }, function (ev) {
      if (!moved) { if (!fresh && sel.length > 1) pick([b.id]); return; }
      var p = pageAt(ev.clientX, ev.clientY); // dropped on the other page
      if (p && p.i !== b.pg) { var d = (sheets[b.pg].hold.getBoundingClientRect().top - sheets[p.i].hold.getBoundingClientRect().top) / PX / zoom; list.forEach(function (k) { k.pg = p.i; k.y = r2(k.y + d); }); page = p.i; }
      inside(list); changed();
    });
    var f = sheets[b.pg].over.querySelector('[data-id="' + b.id + '"]'); if (f) f.focus({ preventScroll: true });
  }
  function off(b) { var s = RC.paper(D); return b.t !== 'box' && b.t !== 'line' && b.t !== 'image' && (b.x < -2 || b.y < -2 || b.x + b.w > s[0] + 2 || b.y + b.h > s[1] + 2); }
  function inside(list) { var s = RC.paper(D); list.forEach(function (k) { k.x = r2(clamp(k.x, Math.min(0, Math.max(-100, 3 - k.w)), Math.max(s[0] - 3, s[0] - k.w))); k.y = r2(clamp(k.y, Math.min(0, Math.max(-100, 3 - k.h)), Math.max(s[1] - 3, s[1] - k.h))); }); } // never lost off the page
  function stretch(e, b, d) {
    if (e.button) return;
    var x0 = e.clientX, y0 = e.clientY, o = { x: b.x, y: b.y, w: b.w, h: b.h }, ed = edges(b.pg, [b.id]), moved = false, ratio = o.w / o.h, square = b.t === 'logo' || b.t === 'photo' || b.t === 'image', raf = 0;
    follow(e, function (ev) {
      if (!moved) { moved = true; keep(); }
      var dx = (ev.clientX - x0) / PX / zoom, dy = (ev.clientY - y0) / PX / zoom, l = o.x, t = o.y, r = o.x + o.w, q = o.y + o.h, gx = null, gy = null, min = b.t === 'line' ? .5 : 3;
      if (d.indexOf('w') >= 0) { l += dx; gx = near(ed[0], [l]); l = gx ? gx.at : ev.altKey ? l : Math.round(l * 2) / 2; l = Math.min(l, r - min); }
      if (d.indexOf('e') >= 0) { r += dx; gx = near(ed[0], [r]); r = gx ? gx.at : ev.altKey ? r : Math.round(r * 2) / 2; r = Math.max(r, l + min); }
      if (d.indexOf('n') >= 0) { t += dy; gy = near(ed[1], [t]); t = gy ? gy.at : ev.altKey ? t : Math.round(t * 2) / 2; t = Math.min(t, q - min); }
      if (d.indexOf('s') >= 0) { q += dy; gy = near(ed[1], [q]); q = gy ? gy.at : ev.altKey ? q : Math.round(q * 2) / 2; q = Math.max(q, t + min); }
      if (square && d.length === 2 && !ev.shiftKey) { var hh = (r - l) / ratio; if (d.indexOf('n') >= 0) t = q - hh; else q = t + hh; gy = null; }
      b.x = r2(l); b.y = r2(t); b.w = r2(r - l); b.h = r2(q - t);
      var el = live(b); lines(b.pg, gx && gx.at, gy && gy.at);
      if (el && !raf) raf = requestAnimationFrame(function () { raf = 0; RC.fit(el); });
    }, function () { if (moved) changed(); });
  }
  function remove() { var l = picked().filter(function (b) { return !b.lock; }); if (!l.length) return; keep(); D.blocks = D.blocks.filter(function (b) { return l.indexOf(b) < 0; }); sel = []; changed(); }
  function add(list, dx) { if (!list.length) return; keep(); sel = list.map(function (b) { var n = copy(b); n.id = uid(); n.lock = false; n.pg = Math.min(n.pg, D.pages - 1); n.x = r2(n.x + dx); n.y = r2(n.y + dx); D.blocks.push(n); return n.id; }); inside(picked()); changed(); }
  document.addEventListener('keydown', function (e) {
    var t = e.target, typing = /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName), k = e.key.toLowerCase(), c = e.ctrlKey || e.metaKey;
    if (c && k === 's') { e.preventDefault(); save(); return; }
    if (typing && !/^(checkbox|color|range)$/.test(t.type)) return;
    if (/^(delete|backspace|arrow.*)$/.test(k) && t.classList.contains('rb-b') && sel.indexOf(t.dataset.id) < 0) pick([t.dataset.id]);
    if (c && k === 'z') { e.preventDefault(); if (e.shiftKey) redo(); else undo(); }
    else if (c && k === 'y') { e.preventDefault(); redo(); }
    else if (c && k === 'a' && root.contains(t)) { e.preventDefault(); pick(D.blocks.filter(function (b) { return b.pg === page && !b.lock; }).map(function (b) { return b.id; })); }
    else if (c && k === 'd' && sel.length) { e.preventDefault(); add(picked(), 4); }
    else if (c && k === 'c' && sel.length && !String(getSelection())) clip = copy(picked());
    else if (c && k === 'v' && clip.length) { e.preventDefault(); clip.forEach(function (b) { b.pg = page; }); add(clip, 4); clip = copy(picked()); }
    else if ((k === 'delete' || k === 'backspace') && sel.length && !typing) { e.preventDefault(); remove(); }
    else if (k === 'escape' && sel.length) pick([]);
    else if (/^arrow/.test(k) && sel.length && (t.classList.contains('rb-b') || t === stage || t === document.body)) {
      var l = picked().filter(function (b) { return !b.lock; }), s = e.shiftKey ? 5 : e.altKey ? .1 : .5; if (!l.length) return; e.preventDefault(); keep('arrow' + sel.join());
      l.forEach(function (b) { if (k === 'arrowleft') b.x = r2(b.x - s); if (k === 'arrowright') b.x = r2(b.x + s); if (k === 'arrowup') b.y = r2(b.y - s); if (k === 'arrowdown') b.y = r2(b.y + s); }); inside(l); changed();
    }
  });
  function align(how) {
    var l = picked().filter(function (b) { return !b.lock; }), s = RC.paper(D), one = l.length === 1; if (!l.length) return; keep();
    var x1 = one ? 0 : Math.min.apply(0, l.map(function (b) { return b.x; })), x2 = one ? s[0] : Math.max.apply(0, l.map(function (b) { return b.x + b.w; })), y1 = one ? 0 : Math.min.apply(0, l.map(function (b) { return b.y; })), y2 = one ? s[1] : Math.max.apply(0, l.map(function (b) { return b.y + b.h; }));
    if (how === 'dx' || how === 'dy') {
      var p = how === 'dx' ? 'x' : 'y', z = how === 'dx' ? 'w' : 'h', sum = 0; l.sort(function (a, b) { return a[p] - b[p]; }); l.forEach(function (b) { sum += b[z]; });
      var gap = ((how === 'dx' ? x2 - x1 : y2 - y1) - sum) / (l.length - 1), at = how === 'dx' ? x1 : y1; l.forEach(function (b) { b[p] = r2(at); at += b[z] + gap; });
    } else if (how === 'w' || how === 'h') { var m = picked()[0][how]; l.forEach(function (b) { b[how] = m; }); }
    else l.forEach(function (b) { if (how === 'l') b.x = r2(x1); if (how === 'c') b.x = r2((x1 + x2 - b.w) / 2); if (how === 'r') b.x = r2(x2 - b.w); if (how === 't') b.y = r2(y1); if (how === 'm') b.y = r2((y1 + y2 - b.h) / 2); if (how === 'b') b.y = r2(y2 - b.h); });
    changed();
  }

  // ---------------------------------------------------------------- the options on the right
  function row(text, el, cls) { var id = 'o' + Math.random().toString(36).slice(2, 8); if (el.id === '') el.id = id; return h('div', { className: 'rb-row ' + (cls || '') }, h('label', { htmlFor: el.id, text: text }), el); }
  function put(o, k, v, redo) { keep(k + sel.join()); o[k] = v; changed(!redo); }
  function txt(text, o, k, max, ph) { return row(text, h('input', { type: 'text', className: 'form-control', value: o[k], maxLength: max || 120, placeholder: ph || '', on: { input: function () { put(o, k, this.value); } } })); }
  function num(text, o, k, min, max, step, unit, after) { return row(text + (unit ? ' (' + unit + ')' : ''), h('input', { type: 'number', className: 'form-control', value: o[k], min: min, max: max, step: step, on: { input: function () { var v = parseFloat(this.value); if (isFinite(v) && v >= min && v <= max) { put(o, k, v); if (after) after(); } }, change: function () { this.value = o[k]; } } }), 'half'); }
  function choice(text, o, k, list, cls, after) { return row(text, h('select', { className: 'custom-select', on: { change: function () { var v = list[this.selectedIndex][0]; put(o, k, v, !after); if (after) after(v); } } }, ...list.map(function (x) { return h('option', { value: x[0], text: x[1], selected: x[0] === o[k] }); })), cls); }
  function check(text, o, k, redo) { var id = 'c' + Math.random().toString(36).slice(2, 8); return h('div', { className: 'custom-control custom-checkbox rb-check' }, h('input', { type: 'checkbox', className: 'custom-control-input', id: id, checked: !!o[k], on: { change: function () { put(o, k, this.checked, redo); } } }), h('label', { className: 'custom-control-label', htmlFor: id, text: text })); }
  function colour(text, o, k, none) {
    var i = h('input', { type: 'color', className: 'rb-colour', value: o[k] || '#ffffff', on: { input: function () { put(o, k, this.value); if (c) c.checked = true; } } }), c = null, r = row(text, i, 'half rb-crow');
    if (none) { c = h('input', { type: 'checkbox', checked: !!o[k], 'aria-label': text + ' on', on: { change: function () { put(o, k, this.checked ? i.value : ''); } } }); r.insertBefore(c, i); }
    return r;
  }
  function group(title) { var d = h('section', { className: 'rb-sec' }, h('h3', { text: title })); for (var i = 1; i < arguments.length; i++) if (arguments[i]) d.append(arguments[i]); return d; }
  function pair() { var d = h('div', { className: 'rb-pair' }); for (var i = 0; i < arguments.length; i++) if (arguments[i]) d.append(arguments[i]); return d; }
  function chooser(list, o, title, options, extra) { // ordered list of details or columns
    var d = h('div', { className: 'rb-list' });
    function swap(i, j) { if (j < 0 || j >= list.length) return; keep(); var x = list[i]; list[i] = list[j]; list[j] = x; changed(); }
    list.forEach(function (x, i) {
      var full = options.filter(function (q) { return q[0] === x.k; })[0];
      d.append(h('div', { className: 'rb-item' }, h('input', { type: 'text', className: 'form-control', value: x.label, maxLength: 60, title: full ? full[1] : x.k, 'aria-label': 'Heading for ' + (full ? full[1] : x.k), placeholder: full ? full[1] : '', on: { input: function () { put(x, 'label', this.value); } } }),
        extra && h('input', { type: 'number', className: 'form-control rb-w', value: x.w || '', min: 0, max: 100, step: 1, placeholder: 'auto', title: 'Width in % (empty = automatic)', 'aria-label': 'Width in %', on: { input: function () { put(x, 'w', clamp(parseFloat(this.value) || 0, 0, 100)); } } }),
        btn('arrow-up', 'Move up', function () { swap(i, i - 1); }), btn('arrow-down', 'Move down', function () { swap(i, i + 1); }), btn('x', 'Remove', function () { keep(); list.splice(i, 1); changed(); })));
    });
    var s = h('select', { className: 'custom-select', 'aria-label': title, on: { change: function () { if (!this.value) return; keep(); list.push(extra ? { k: this.value, label: this.value === 'ca' ? 'CA #' : B.columns[this.value] || this.value.slice(5), w: 0 } : { k: this.value, label: fieldLabel[this.value] }); changed(); } } }, h('option', { value: '', text: title })), g = {};
    options.forEach(function (q) { if (list.some(function (x) { return x.k === q[0]; })) return; var to = s; if (q[2]) { if (!g[q[2]]) s.append(g[q[2]] = h('optgroup', { label: q[2] })); to = g[q[2]]; } to.append(h('option', { value: q[0], text: q[1] })); });
    d.append(s); return d;
  }
  function upload(text, what, done) {
    var i = h('input', { type: 'file', accept: 'image/png,image/jpeg,image/webp', hidden: true, on: { change: function () {
      if (!i.files[0]) return; b.disabled = true; b.lastChild.textContent = 'Uploading…';
      post('upload', { file: i.files[0], 'for': what }).then(function (j) { if (j.success) done(j.file); else { alert(j.message); side(); } }, function () { alert('That could not be sent. Check your connection and try again.'); side(); });
    } } }), b = btn('upload', text, function () { i.click(); }, 'wide', text); return h('div', {}, i, b);
  }
  var OPT = {
    text: function (b) {
      var a = h('textarea', { className: 'form-control', rows: 4, value: b.p.text, maxLength: 3000, on: { input: function () { put(b.p, 'text', a.value); } } }), g = {}, s = h('select', { className: 'custom-select', on: { change: function () { if (!s.value) return; a.setRangeText('{' + s.value + '}', a.selectionStart, a.selectionEnd, 'end'); s.value = ''; put(b.p, 'text', a.value); a.focus(); } } }, h('option', { value: '', text: 'Choose…' }));
      B.fields.forEach(function (f) { if (!g[f[2]]) s.append(g[f[2]] = h('optgroup', { label: f[2] })); g[f[2]].append(h('option', { value: f[0], text: f[1] })); });
      return [group('Text', row('Words', a), row('Insert something that changes per pupil', s))];
    },
    details: function (b) {
      return [group('Details', chooser(b.p.fields, b, 'Add a detail…', B.fields)), group('Layout', choice('Style', b.p, 'lay', [['line', 'Label: answer'], ['table', 'Table with lines'], ['stack', 'Label above answer']]), pair(num('Columns', b.p, 'cols', 1, 6, 1), colour('Label colour', b.p, 'lc')),
        choice('When there is no answer', b.p, 'empty', [['blank', 'Leave it blank'], ['dash', 'Show a dash'], ['hide', 'Hide the detail']]), check('Bold answers', b.p, 'bold'))];
    },
    marks: function (b) {
      var o = Object.keys(B.columns).map(function (k) { return [k, B.columns[k], 'Columns']; }).concat(B.types.map(function (t) { return ['type:' + t, t, 'One assessment by name']; }));
      return [group('Marks', choice('Subjects of', b.p, 'src', [['main', 'The class on this card'], ['second', 'The second class (Islamiyyah)']])), group('Columns', h('p', { className: 'rb-hint', text: 'Heading and width in %. Leave the width empty for automatic. In "CA #" the # becomes 1, 2, 3.' }), chooser(b.p.cols, b, 'Add a column…', o, true)),
        group('Look', pair(colour('Header', b.p, 'hb'), colour('Header text', b.p, 'hc')), choice('Lines', b.p, 'grid', [['all', 'All cells'], ['rows', 'Between rows'], ['none', 'None']]), pair(colour('Line colour', b.p, 'gc'), colour('Stripe colour', b.p, 'sc')),
          check('Striped rows', b.p, 'stripe'), check('Headings in capitals', b.p, 'up'), check('Stretch rows to fill the box', b.p, 'fill'), check('Leave out subjects without marks', b.p, 'skip'), check('Add a total row', b.p, 'sum'))];
    },
    ratings: function (b) {
      return [group('Behaviour and skills', choice('Show', b.p, 'grp', [['', 'Every heading']].concat(B.groups.map(function (g) { return [g, g]; }))), txt('Title', b.p, 'title', 80), choice('Rating as', b.p, 'show', [['value', 'The rating (5)'], ['word', 'In words (Excellent)'], ['ticks', 'Tick boxes']]), check('Stretch rows to fill the box', b.p, 'fill'),
        h('a', { href: 'result-format.php?tab=ratings', text: 'Change what is rated' })), group('Look', pair(colour('Header', b.p, 'hb'), colour('Header text', b.p, 'hc')), pair(colour('Line colour', b.p, 'gc')))];
    },
    ratingkey: function (b) { return [group('Rating key', txt('Title', b.p, 'title', 80))]; },
    gradekey: function (b) { return [group('Grade key', choice('Style', b.p, 'lay', [['table', 'Table'], ['row', 'One line']]), txt('Title', b.p, 'title', 80), pair(colour('Header', b.p, 'hb'), colour('Header text', b.p, 'hc')), pair(colour('Line colour', b.p, 'gc')))]; },
    comment: function (b) { return [group('Comment', choice('Whose', b.p, 'k', Object.keys(B.remarks).map(function (k) { return [k, B.remarks[k]]; }), '', function () { b.p.label = B.remarks[b.p.k]; changed(); }), txt('Label', b.p, 'label'), check('Ruled lines to write on', b.p, 'lines'))]; },
    sign: function (b) { return [group('Signature or stamp', choice('Picture', b.p, 'who', [['head', 'Head of school'], ['teacher', 'Class teacher'], ['second', 'Head of Islamiyyah'], ['stamp', 'School stamp'], ['none', 'None: sign by hand']]), txt('Label', b.p, 'label'), check('Line above the label', b.p, 'line'), check('Add the date', b.p, 'date'), h('a', { href: 'result-format.php?tab=signatures', text: 'Add or change signatures' }))]; },
    image: function (b) { return [group('Picture', upload(b.p.src ? 'Change the picture' : 'Choose a picture', 'image', function (f) { keep(); b.p.src = f; changed(); }), choice('Fit', b.p, 'fit', [['contain', 'Show all of it'], ['cover', 'Fill the box, crop the edges'], ['fill', 'Stretch']]), num('Strength', b.p, 'o', .03, 1, .01, '1 = full, 0.1 = watermark'))]; },
    logo: function (b) { return [group('Logo', choice('Shape', b.p, 'shape', [['square', 'As it is'], ['round', 'Round']]), num('Strength', b.p, 'o', .03, 1, .01, '1 = full, 0.1 = watermark'))]; },
    photo: function (b) { return [group('Photo', choice('Shape', b.p, 'shape', [['square', 'Rectangle'], ['round', 'Round']]))]; },
    line: function (b) { return [group('Line', h('p', { className: 'rb-hint', text: 'Make it taller than it is wide for an upright line.' }), pair(num('Thickness', b.s, 'bw', .1, 6, .1, 'mm', function () { var k = b.h <= b.w ? 'h' : 'w'; if (b[k] < b.s.bw) { b[k] = b.s.bw; changed(true); } }), colour('Colour', b.s, 'bc')), check('Dashed', b.p, 'dash'))]; },
    box: function (b) { return [group('Box', check('Dashed border', b.p, 'dash'))]; }
  };
  function seg(o, k, list) { var d = h('div', { className: 'rb-seg', role: 'group' }); list.forEach(function (x) { var b = btn(x[2], x[1], function () { keep(); o[k] = typeof x[0] === 'boolean' ? !o[k] : x[0]; changed(); }, (typeof x[0] === 'boolean' ? o[k] : o[k] === x[0]) ? 'on' : ''); b.setAttribute('aria-pressed', b.classList.contains('on')); d.append(b); }); return d; }
  function order(b, up) { keep(); var i = D.blocks.indexOf(b); D.blocks.splice(i, 1); if (up) D.blocks.push(b); else D.blocks.unshift(b); changed(); }
  function arrange(many) {
    var d = h('div', { className: 'rb-seg' }); [['l', 'Left', 'align-left'], ['c', 'Centre across', 'align-center'], ['r', 'Right', 'align-right'], ['t', 'Top', 'arrow-up'], ['m', 'Middle', 'minus'], ['b', 'Bottom', 'arrow-down']].forEach(function (x) { d.append(btn(x[2], x[1], function () { align(x[0]); })); });
    return group(many ? 'Line up with each other' : 'Place on the page', d, many && h('div', { className: 'rb-acts' }, btn('', 'Same width', function () { align('w'); }, '', 'Same width'), btn('', 'Same height', function () { align('h'); }, '', 'Same height'), sel.length > 2 && btn('', 'Even gaps across', function () { align('dx'); }, '', 'Even gaps across'), sel.length > 2 && btn('', 'Even gaps down', function () { align('dy'); }, '', 'Even gaps down')));
  }
  function side() {
    var l = picked(), top = panel.scrollTop, out = [];
    if (!l.length) out = pageSide();
    else if (l.length > 1) out = [h('h2', { text: l.length + ' chosen' }), arrange(true), h('div', { className: 'rb-acts' }, btn('copy', 'Duplicate', function () { add(picked(), 4); }, '', 'Duplicate'), btn('trash-2', 'Delete', remove, 'bad', 'Delete'))];
    else {
      var b = l[0], t = tight[b.id], words = ['image', 'logo', 'photo', 'line', 'box'].indexOf(b.t) < 0;
      out.push(h('h2', { text: KINDS[b.t][1] }));
      if (t) out.push(h('p', { className: 'rb-warn' + (t.cut ? ' cut' : ''), text: t.cut ? 'This does not fit, so some of it is cut off. Make the box bigger.' : 'Made smaller to fit (' + t.pt + ' pt). Make the box bigger or choose a smaller size.' }));
      out.push(h('div', { className: 'rb-acts' }, btn('copy', 'Duplicate (Ctrl+D)', function () { add([b], 4); }, '', 'Duplicate'), btn(b.lock ? 'unlock' : 'lock', b.lock ? 'Unlock' : 'Lock in place', function () { put(b, 'lock', !b.lock, true); }, '', b.lock ? 'Unlock' : 'Lock'), !b.lock && btn('trash-2', 'Delete', remove, 'bad', 'Delete')));
      out = out.concat(OPT[b.t](b));
      if (words) out.push(group('Lettering', choice('Font', b.s, 'font', [['', 'Same as page']].concat(B.fonts.map(function (f) { return [f, f]; }))), pair(num('Size', b.s, 'size', 4, 96, .5, 'pt'), colour('Colour', b.s, 'c')),
        seg(b.s, 'b', [[true, 'Bold', 'bold']]), seg(b.s, 'i', [[true, 'Italic', 'italic']]), seg(b.s, 'u', [[true, 'Underline', 'underline']]), b.t === 'marks' || b.t === 'gradekey' || b.t === 'ratings' ? null : seg(b.s, 'al', [['left', 'Left', 'align-left'], ['center', 'Centre', 'align-center'], ['right', 'Right', 'align-right'], ['justify', 'Even edges', 'align-justify']]),
        choice('In the box', b.s, 'va', [['top', 'At the top'], ['middle', 'In the middle'], ['bottom', 'At the bottom']]), pair(num('Line height', b.s, 'lh', .8, 3, .05)), check('Capitals', b.s, 'up')));
      if (b.t !== 'line') out.push(group('Box', pair(colour('Background', b.s, 'bg', true), num('Border', b.s, 'bw', 0, 6, .1, 'mm')), pair(colour('Border colour', b.s, 'bc'), num('Round corners', b.s, 'r', 0, 40, .5, 'mm')), pair(num('Space inside', b.s, 'pad', 0, 20, .5, 'mm'))));
      out.push(arrange(false), group('Size and place', pair(num('From left', b, 'x', -100, 450, .5, 'mm'), num('From top', b, 'y', -100, 450, .5, 'mm')), pair(num('Width', b, 'w', .5, 450, .5, 'mm'), num('Height', b, 'h', .5, 450, .5, 'mm')),
        D.pages > 1 && choice('Page', b, 'pg', [[0, 'Page 1'], [1, 'Page 2']]), h('div', { className: 'rb-acts' }, btn('chevrons-up', 'Bring to front', function () { order(b, true); }, '', 'To front'), btn('chevrons-down', 'Send to back', function () { order(b, false); }, '', 'To back'))));
    }
    panel.replaceChildren.apply(panel, out.filter(Boolean)); panel.scrollTop = panel.dataset.for === sel.join() ? top : 0; panel.dataset.for = sel.join();
  }
  function pageSide() {
    var t = D.trace, z = function () { fitted = true; build(); draw(); side(); tools(); }, was = RC.paper(D), size = function () { // a smaller page: everything shrinks with it, so nothing ends up on top of something else
      var s = RC.paper(D), kx = Math.min(1, s[0] / was[0]), ky = Math.min(1, s[1] / was[1]);
      D.blocks.forEach(function (b) { b.x = r2(b.x * kx); b.w = r2(b.w * kx); b.y = r2(b.y * ky); b.h = r2(b.h * ky); b.w = Math.min(b.w, s[0]); b.h = Math.min(b.h, s[1]); b.x = r2(clamp(b.x, 0, s[0] - b.w)); b.y = r2(clamp(b.y, 0, s[1] - b.h)); }); z(); };
    var tr = group('Copy your present report card', h('p', { className: 'rb-hint', text: 'Add a photo or scan of it. It shows faintly behind the page so you can put things in the same places. It is never printed.' }), upload(t ? 'Change the photo' : 'Add a photo to trace', 'trace', function (f) { keep(); D.trace = { src: f, pg: page, x: 0, y: 0, w: RC.paper(D)[0], r: 0, o: .35 }; changed(); }));
    if (t) tr.append(row('How strong', h('input', { type: 'range', className: 'custom-range', min: .05, max: 1, step: .05, value: t.o, on: { input: function () { put(t, 'o', parseFloat(this.value)); } } })), pair(num('From left', t, 'x', -400, 400, 1, 'mm'), num('From top', t, 'y', -400, 400, 1, 'mm')), pair(num('Width', t, 'w', 20, 900, 1, 'mm'), num('Turn', t, 'r', -180, 180, .5, 'degrees')),
      D.pages > 1 && choice('Behind', t, 'pg', [[0, 'Page 1'], [1, 'Page 2']]), h('div', { className: 'rb-acts' }, btn('trash-2', 'Remove the photo', function () { keep(); delete D.trace; changed(); }, 'bad', 'Remove the photo')));
    var layers = h('div', { className: 'rb-layers' });
    D.blocks.slice().reverse().forEach(function (b) { layers.append(h('button', { type: 'button', on: { click: function () { pick([b.id]); } } }, icon(KINDS[b.t][0]), h('span', { text: label(b) }), off(b) ? h('em', { text: 'off the page' }) : tight[b.id] && h('em', { text: tight[b.id].cut ? 'cut off' : 'tight' }), b.lock && icon('lock'))); });
    return [h('h2', { text: 'Page' }), group('Paper', pair(choice('Size', D, 'paper', Object.keys(B.papers).map(function (k) { return [k, k]; }), 'half', size), choice('Direction', D, 'orient', [['portrait', 'Upright'], ['landscape', 'Sideways']], 'half', size)),
      pair(choice('Pages', D, 'pages', [[1, 'One'], [2, 'Two']], 'half', function () { if (D.pages < 2) D.blocks.forEach(function (b) { b.pg = 0; }); if (D.pages < 2 && D.trace) D.trace.pg = 0; z(); }), choice('Font', D, 'font', B.fonts.map(function (f) { return [f, f]; }), 'half'))), tr,
      group('On the page (' + D.blocks.length + ')', D.blocks.length ? layers : h('p', { className: 'rb-hint', text: 'Nothing yet. Drag something in from the left.' }))];
  }

  // ---------------------------------------------------------------- trying it out
  function pupil() {
    if (!who.value) { C = B.sample; draw(); side(); return; }
    who.disabled = true;
    post('card', { id: who.value }).then(function (j) { who.disabled = false; if (j.success) { C = j.card; draw(); side(); } else { alert(j.message); who.value = ''; pupil(); } }, function () { who.disabled = false; alert('Could not load that pupil. Check your connection.'); });
  }
  function testPrint() {
    var f = h('iframe', { className: 'rb-frame', 'aria-hidden': 'true', tabIndex: -1 }), s = RC.paper(D); document.querySelectorAll('.rb-frame').forEach(function (x) { x.remove(); }); document.body.append(f);
    var d = f.contentDocument, st = d.createElement('style'), wait = [];
    st.textContent = '@page{size:' + s[0] + 'mm ' + s[1] + 'mm;margin:0}body{margin:0}.s{width:' + s[0] + 'mm;height:' + s[1] + 'mm;overflow:hidden;break-after:page}.s:last-child{break-after:auto}'; d.head.append(st);
    for (var i = 0; i < D.pages; i++) { var p = d.createElement('div'); p.className = 's'; d.body.append(p); RC.mount(p, D, C, M, i, { image: B.image }); p.shadowRoot.querySelectorAll('img').forEach(function (g) { if (!g.complete) wait.push(new Promise(function (ok) { g.onload = g.onerror = ok; })); }); }
    Promise.all(wait).then(function () { f.contentWindow.focus(); f.contentWindow.print(); });
  }

  var rz = 0; addEventListener('resize', function () { clearTimeout(rz); rz = setTimeout(function () { if (fitted) setZoom(0); }, 120); });
  build(); draw(); side(); tools(); say(published ? 'Published' : 'Draft', '');
  root.dataset.ready = 1;
})();
