/* Draws a report card from a design (Assessments > Result format). The builder, the previews and the printed page all
   use this file, so what is designed is what is printed. Texts are only ever put in as text, never as HTML. */
(function () {
  'use strict';
  var CSS = ':host{display:block}' +
    '.pg,.pg *{box-sizing:border-box;margin:0;padding:0}' +
    '.pg{position:relative;overflow:hidden;background:#fff;color:#111;font-size:10pt;line-height:1.25;text-align:left;-webkit-print-color-adjust:exact;print-color-adjust:exact;-webkit-text-size-adjust:none;text-size-adjust:none}' +
    '.b{position:absolute;overflow:hidden}' +
    '.pg .in{width:100%;height:100%;padding:.15mm .15mm .3mm;display:flex;flex-direction:column;overflow:hidden}' +
    '.va-middle{justify-content:center}.va-bottom>:first-child{margin-top:auto}' +
    '.in>*{flex:none;width:100%}.in>.grow{flex:1 1 auto;min-height:0}' +
    '.txt{white-space:pre-wrap;overflow-wrap:break-word}' +
    'table{border-collapse:collapse;width:100%;font:inherit;color:inherit}' +
    '.pg th,.pg td{padding:.3em .45em;font-weight:inherit;text-align:center;vertical-align:middle;overflow-wrap:break-word}' +
    '.pg th{font-weight:700;line-height:1.15;overflow-wrap:normal}.pg td.l,.pg th.l{text-align:left}' +
    '.g-all th,.g-all td{border:.2mm solid var(--gc)}.g-rows tr>*{border-bottom:.2mm solid var(--gc)}' +
    '.fill{height:100%}' +
    '.dg{display:grid;gap:.28em 1.2em;align-content:start}.dg>div{min-width:0;overflow-wrap:break-word}' +
    '.dl .k{color:var(--lc)}.dl .v{font-weight:700}.ds .k{color:var(--lc);font-size:.8em;display:block}' +
    '.pg .dt td{text-align:left;border:.2mm solid var(--gc,#9aa3af)}.dt td.k{color:var(--lc);width:1%;white-space:nowrap}' +
    'img{display:block;width:100%;height:100%}.round{border-radius:50%}' +
    '.sg{display:flex;flex-direction:column;height:100%;align-items:stretch;text-align:center}.sg .p{flex:1 1 auto;min-height:0}.sg .p img{object-fit:contain}.sg .ln{border-top:.25mm solid currentColor;padding-top:.15em}' +
    '.ruled{flex:1 1 auto;min-height:0;background:repeating-linear-gradient(to bottom,transparent 0,transparent calc(1.7em - .2mm),#9aa3af calc(1.7em - .2mm),#9aa3af 1.7em);line-height:1.7em;white-space:pre-wrap;overflow-wrap:break-word}' +
    '.gap{color:#9aa3af;font-style:italic}.trace{position:absolute;pointer-events:none}.trace img{height:auto}';
  var COL = { subject: 'Subject', n: 'S/N', ca: 'CA #', ca_total: 'C.A. total', exam: 'Exam', total: 'Total', grade: 'Grade', remark: 'Remark', high: 'Highest', low: 'Lowest', avg: 'Class avg.', pos: 'Position',
    t1: '1st term', t2: '2nd term', t3: '3rd term', cum: 'Cum. average', cum_grade: 'Cum. grade' };
  var PAPER = { A4: [210, 297], A5: [148, 210], Letter: [216, 279], Legal: [216, 356] };

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) { e.textContent = text; e.dir = 'auto'; } return e; }
  function paper(d) { var p = PAPER[d.paper] || PAPER.A4; return d.orient === 'landscape' ? [p[1], p[0]] : p.slice(); }
  function fill(text, f) { return String(text).replace(/\{([a-z0-9_]+)\}/g, function (m, k) { return f[k] != null ? f[k] : m; }); }
  function pic(url, fit, hint, edit) {
    if (!url) return edit ? el('div', 'gap', hint) : el('div');
    var i = new Image(); i.alt = ''; i.decoding = 'sync'; i.style.objectFit = fit || 'contain'; i.src = url; return i;
  }
  function head(cells, p) { var tr = el('tr'); cells.forEach(function (c) { var th = el('th', c[1] ? 'l' : '', c[0]); th.style.background = p.hb; th.style.color = p.hc; if (c[2]) th.colSpan = c[2]; tr.appendChild(th); }); var h = el('thead'); h.appendChild(tr); return h; }

  var draw = {
    text: function (b, c) { return [el('div', 'txt', fill(b.p.text, c.f))]; },
    details: function (b, c) {
      var p = b.p, list = p.fields.map(function (x) { var v = c.f[x.k]; return [x.label, v == null ? '' : String(v)]; });
      if (p.empty === 'hide') list = list.filter(function (x) { return x[1] !== ''; });
      list.forEach(function (x) { if (x[1] === '' && p.empty === 'dash') x[1] = '\u2014'; });
      var box;
      if (p.lay === 'table') {
        box = el('table', 'dt');
        var tb = el('tbody'), rows = Math.ceil(list.length / p.cols), i, j;
        for (i = 0; i < rows; i++) {
          var tr = el('tr');
          for (j = 0; j < p.cols; j++) { var x = list[i * p.cols + j] || ['', '']; tr.appendChild(el('td', 'k', x[0])); var v = el('td', 'v', x[1]); if (p.bold) v.style.fontWeight = 700; tr.appendChild(v); }
          tb.appendChild(tr);
        }
        box.appendChild(tb);
        if (b.s.bc) box.style.setProperty('--gc', b.s.bc);
      } else {
        box = el('div', 'dg ' + (p.lay === 'stack' ? 'ds' : 'dl'));
        box.style.gridTemplateColumns = 'repeat(' + p.cols + ',minmax(0,1fr))';
        list.forEach(function (x) {
          var d = el('div');
          if (x[0]) { d.appendChild(el('span', 'k', x[0] + (p.lay === 'stack' ? '' : ':'))); d.appendChild(document.createTextNode(' ')); }
          var v = el('span', 'v', x[1] || '\u00a0'); v.style.fontWeight = p.bold ? 700 : 400; d.appendChild(v); box.appendChild(d);
        });
      }
      box.style.setProperty('--lc', p.lc);
      return [box];
    },
    marks: function (b, c, m, o) {
      var p = b.p, rows = p.src === 'second' ? c.second : c.main, cols = [];
      if (!rows) return o.edit ? [el('div', 'gap', 'This pupil has no second class, so nothing is printed here.')] : null;
      if (p.skip) rows = rows.filter(function (r) { return r.has; });
      p.cols.forEach(function (k) {
        // The C.A.s have their own names; a heading the school typed itself stays.
        if (k.k === 'ca') for (var i = 0, h = c.heads && c.heads[p.src], n = h ? h.length : m.ca; i < n; i++) { var l = k.label || COL.ca; cols.push({ k: 'ca', i: i, label: h && l === COL.ca ? h[i] : l.indexOf('#') < 0 ? l + ' ' + (i + 1) : l.replace('#', i + 1), w: k.w ? k.w / n : 0 }); }
        else cols.push({ k: k.k, label: k.label || COL[k.k] || k.k.slice(5), w: k.w });
      });
      var t = el('table', 'g-' + p.grid + (p.fill ? ' fill' : '')), cg = el('colgroup');
      t.style.setProperty('--gc', p.gc);
      cols.forEach(function (k) { var e = el('col'); if (k.w) e.style.width = k.w + '%'; else if (k.k !== 'subject' && k.k !== 'remark') e.style.width = '1%'; cg.appendChild(e); });
      t.appendChild(cg);
      t.appendChild(head(cols.map(function (k) { return [p.up ? k.label.toUpperCase() : k.label, k.k === 'subject']; }), p));
      var tb = el('tbody');
      rows.forEach(function (r, n) {
        var tr = el('tr');
        if (p.stripe && n % 2) tr.style.background = p.sc;
        cols.forEach(function (k) {
          var v = k.k === 'n' ? n + 1 : k.k === 'ca' ? r.ca[k.i] : k.k.indexOf('type:') === 0 ? r.types[k.k.slice(5).trim().toLowerCase()] : r[k.k];
          if (!r.has && k.k === 'high') v = '';
          tr.appendChild(el('td', k.k === 'subject' || k.k === 'remark' ? 'l' : '', v == null ? '' : v));
        });
        tb.appendChild(tr);
      });
      if (p.sum && rows.length) {
        var tr = el('tr'), sums = { ca_total: 1, exam: 1, total: 1, t1: 1, t2: 1, t3: 1, cum: 1 }, first = true;
        tr.style.fontWeight = 700;
        cols.forEach(function (k) {
          var v = '';
          if (sums[k.k]) { var s = 0, any = false; rows.forEach(function (r) { if (!isNaN(parseFloat(r[k.k]))) { s += parseFloat(r[k.k]); any = true; } }); v = any ? String(Math.round(s * 100) / 100) : ''; }
          else if (k.k === 'subject' && first) { v = 'Total'; first = false; }
          tr.appendChild(el('td', k.k === 'subject' ? 'l' : '', v));
        });
        tb.appendChild(tr);
      }
      t.appendChild(tb);
      return [t];
    },
    gradekey: function (b, c, m) {
      var p = b.p, out = [];
      if (p.title) { var h = el('div', '', p.title); h.style.fontWeight = 700; out.push(h); }
      if (p.lay === 'row') { out.push(el('div', 'txt', m.key.map(function (k) { return k[1] + ' = ' + k[0] + (k[2] ? ' (' + k[2] + ')' : ''); }).join('   '))); return out; }
      var t = el('table', 'g-all'); t.style.setProperty('--gc', p.gc); t.appendChild(head([['Marks'], ['Grade'], ['Remark', 1]], p));
      var tb = el('tbody'); m.key.forEach(function (k) { var tr = el('tr'); tr.appendChild(el('td', '', k[0])); tr.appendChild(el('td', '', k[1])); tr.appendChild(el('td', 'l', k[2])); tb.appendChild(tr); });
      t.appendChild(tb); out.push(t); return out;
    },
    ratings: function (b, c, m, o) {
      var p = b.p, list = c.ratings.filter(function (r) { return !p.grp || r[0] === p.grp; }), ticks = p.show === 'ticks';
      if (!list.length) return o.edit ? [el('div', 'gap', 'Nothing to rate for this pupil\u2019s class yet.')] : null;
      var t = el('table', 'g-all' + (p.fill ? ' fill' : '')); t.style.setProperty('--gc', p.gc);
      t.appendChild(head([[p.title || p.grp || 'Behaviour and skills', 1]].concat(ticks ? m.scale.map(function (s) { return [s[0]]; }) : [['Rating']]), p));
      var tb = el('tbody'), last = null;
      list.forEach(function (r) {
        if (!p.grp && r[0] !== last) { last = r[0]; var g = el('tr'), td = el('td', 'l', r[0]); td.colSpan = ticks ? m.scale.length + 1 : 2; td.style.fontWeight = 700; g.appendChild(td); tb.appendChild(g); }
        var tr = el('tr'); tr.appendChild(el('td', 'l', r[1]));
        if (ticks) m.scale.forEach(function (s) { tr.appendChild(el('td', '', s[0] === r[2] ? '\u2713' : '')); });
        else { var v = r[2]; if (p.show === 'word') m.scale.forEach(function (s) { if (s[0] === r[2] && s[1]) v = s[1]; }); tr.appendChild(el('td', '', v)); }
        tb.appendChild(tr);
      });
      t.appendChild(tb); return [t];
    },
    ratingkey: function (b, c, m) { return [el('div', 'txt', (b.p.title ? b.p.title + ' ' : '') + m.scale.map(function (s) { return s[0] + (s[1] ? ' = ' + s[1] : ''); }).join('   '))]; },
    comment: function (b, c) {
      var p = b.p, v = c.notes[p.k] || '', out = [];
      if (p.lines) { if (p.label) { var l = el('div', '', p.label); l.style.fontWeight = 700; out.push(l); } out.push(el('div', 'ruled', v)); return out; }
      var d = el('div', 'txt'); d.dir = 'auto';
      if (p.label) { var s = el('strong', '', p.label + (/[:?.]$/.test(p.label) ? '' : ':')); d.appendChild(s); d.appendChild(document.createTextNode(' ')); }
      d.appendChild(document.createTextNode(v)); return [d];
    },
    sign: function (b, c, m, o) {
      var p = b.p, d = el('div', 'sg'), u = p.who === 'none' ? '' : c.img[p.who], q = el('div', 'p');
      if (u) q.appendChild(pic(u, 'contain')); else if (o.edit && p.who !== 'none') q.appendChild(el('div', 'gap', p.who === 'stamp' ? 'No stamp uploaded yet' : 'No signature uploaded yet'));
      d.appendChild(q);
      if (p.label || p.line) { var l = el('div', p.line ? 'ln' : '', p.label || '\u00a0'); if (b.s.bc) l.style.borderTopColor = b.s.bc; d.appendChild(l); }
      if (p.date) d.appendChild(el('div', '', 'Date: ' + (u ? c.f.today : '..................')));
      return [d];
    },
    image: function (b, c, m, o) { var i = pic(b.p.src ? o.image + b.p.src : '', b.p.fit, 'Choose a picture', o.edit); i.style.opacity = b.p.o; return [i]; },
    logo: function (b, c, m, o) { var i = pic(c.img.logo, 'contain', 'Logo', o.edit); i.style.opacity = b.p.o; if (b.p.shape === 'round') i.classList.add('round'); return [i]; },
    photo: function (b, c, m, o) { var i = pic(c.img.photo, 'cover', 'Photo', o.edit); i.style.opacity = b.p.o; if (b.p.shape === 'round') i.classList.add('round'); return [i]; },
    line: function (b) { var d = el('div'), v = b.h > b.w, w = Math.max(.1, b.s.bw || .3); d.style.cssText = v ? 'height:100%;width:0;margin:0 auto' : 'width:100%;height:0;margin:auto 0'; d.style[v ? 'borderLeft' : 'borderTop'] = w + 'mm ' + (b.p.dash ? 'dashed ' : 'solid ') + b.s.bc; return [d]; },
    box: function () { return []; }
  };

  function block(b, d, c, m, o) {
    var kids = draw[b.t] ? draw[b.t](b, c, m, o) : null;
    if (!kids) return null;
    var e = el('div', 'b'), s = b.s, i = el('div', 'in va-' + s.va), st = e.style;
    e.dataset.id = b.id;
    st.left = b.x + 'mm'; st.top = b.y + 'mm'; st.width = b.w + 'mm'; st.height = b.h + 'mm';
    st.fontFamily = '"' + (s.font || d.font) + '",Arial,sans-serif'; st.color = s.c; st.textAlign = s.al; st.lineHeight = s.lh;
    if (s.bg) st.background = s.bg;
    if (s.bw && b.t !== 'line') st.border = s.bw + 'mm ' + (b.p.dash ? 'dashed ' : 'solid ') + s.bc;
    if (s.r) st.borderRadius = s.r + 'mm';
    if (s.pad) st.padding = s.pad + 'mm';
    i.style.fontSize = s.size + 'pt'; i.dataset.size = s.size;
    if (s.b) i.style.fontWeight = 700;
    if (s.i) i.style.fontStyle = 'italic';
    if (s.u) i.style.textDecoration = 'underline';
    if (s.up) i.style.textTransform = 'uppercase';
    if (/^(logo|photo|image|box|line)$/.test(b.t)) { i.dataset.nofit = '1'; st.padding = s.pad ? st.padding : 0; i.style.padding = 0; }
    kids.forEach(function (k) { i.appendChild(k); });
    e.appendChild(i);
    return e;
  }

  // Text that does not fit its box is made smaller until it does (to a third at most), so nothing covers the next block.
  function over(i) { return i.scrollHeight > i.clientHeight + 1 || i.scrollWidth > i.clientWidth + 1; }
  function fit(root) {
    var tight = {};
    root.querySelectorAll('.in').forEach(function (i) {
      if (i.dataset.nofit === '1') return;
      var size = parseFloat(i.dataset.size), k = 1;
      i.style.fontSize = size + 'pt';
      if (over(i)) {
        var lo = .33, hi = 1;
        for (var n = 0; n < 7; n++) { var mid = (lo + hi) / 2; i.style.fontSize = size * mid + 'pt'; if (over(i)) hi = mid; else lo = mid; }
        k = lo; i.style.fontSize = size * k + 'pt';
      }
      if (k < 1) tight[i.parentNode.dataset.id] = { pt: Math.round(size * k * 10) / 10, cut: over(i) };
    });
    return tight;
  }

  // Puts page pg of the design into host. o: image (address of result-image.php?f=), edit, trace. Returns blocks whose text was made smaller.
  function mount(host, d, c, m, pg, o) {
    o = o || {};
    var root = host.shadowRoot || host.attachShadow({ mode: 'open' }), size = paper(d), p = el('div', 'pg'), st = document.createElement('style');
    st.textContent = CSS;
    p.style.width = size[0] + 'mm'; p.style.height = size[1] + 'mm';
    if (o.trace && d.trace && d.trace.pg === pg) {
      var t = d.trace, w = el('div', 'trace'); w.style.cssText = 'left:' + t.x + 'mm;top:' + t.y + 'mm;width:' + t.w + 'mm;opacity:' + t.o + ';transform:rotate(' + t.r + 'deg)';
      w.appendChild(pic(o.image + t.src)); p.appendChild(w);
    }
    d.blocks.forEach(function (b) { if (b.pg === pg) { var e = block(b, d, c, m, o); if (e) p.appendChild(e); } });
    root.replaceChildren(st, p);
    return fit(root);
  }

  window.RC = { mount: mount, fit: fit, paper: paper, columns: COL };
})();
