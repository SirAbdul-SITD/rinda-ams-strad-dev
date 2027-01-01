/* Print in the app on an iPhone or iPad (see includes/paper-script.php). window.print() does nothing there,
   so the page is drawn as it would be on paper, put in a PDF, and given to the phone's share window.
   Everything happens on the phone; nothing is sent anywhere. */
(function () {
  var d = document, me = d.currentScript.src, MM = 96 / 25.4, SCALE = 2, AREA = 15e6, busy = false, box, lib;

  function library() {
    return lib || (lib = new Promise(function (ok, no) {
      var s = d.createElement('script');
      s.src = me.replace('paper.js', 'html2canvas.min.js');
      s.onload = ok; s.onerror = function () { lib = null; s.remove(); no(new Error('offline')); };
      d.head.appendChild(s);
    }));
  }

  /* ---- the small window ---- */
  function el(tag, css, text) { var e = d.createElement(tag); e.style.cssText = css; if (text) e.textContent = text; return e; }
  function open() {
    var was = d.activeElement;
    box = el('dialog', 'position:fixed;inset:0;z-index:2147483000;width:100%;height:100%;max-width:none;max-height:none;margin:0;border:0;box-sizing:border-box;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,.45);padding:16px 16px calc(16px + env(safe-area-inset-bottom));font:16px/1.4 -apple-system,system-ui,sans-serif');
    box.setAttribute('data-html2canvas-ignore', '');
    var card = el('div', 'width:100%;max-width:420px;background:#fff;color:#16181e;border-radius:20px;padding:20px;text-align:center;box-sizing:border-box');
    box.setAttribute('aria-label', 'Print or save'); card.tabIndex = -1; card.style.outline = 'none';
    var B = 'display:block;width:100%;min-height:50px;margin:12px 0 0;border:0;border-radius:12px;font:600 17px -apple-system,system-ui,sans-serif;cursor:pointer;box-sizing:border-box;';
    box.say = el('p', 'margin:0;font-weight:600', 'Making the PDF…'); box.say.setAttribute('role', 'status');
    box.go = el('button', B + 'background:#16181e;color:#fff', 'Print, save or share'); box.go.type = 'button'; box.go.hidden = true; box.go.style.display = 'none';
    box.no = el('button', B + 'background:#eceef1;color:#16181e', 'Close'); box.no.type = 'button';
    box.shut = function () { if (!box) return; box.remove(); box = null; busy = false; if (was && was.focus) was.focus({ preventScroll: true }); };
    box.no.onclick = box.shut;
    box.addEventListener('cancel', function (e) { e.preventDefault(); box.shut(); });
    card.appendChild(box.say); card.appendChild(box.go); card.appendChild(box.no); box.appendChild(card); d.body.appendChild(box);
    if (box.showModal) box.showModal();   /* above any other window of the page, such as an enlarged figure */
    card.focus({ preventScroll: true });
    return box;
  }

  /* ---- the paper: size and margins from the page's own @page rule ---- */
  function paper() {
    var css = [].map.call(d.querySelectorAll('style'), function (s) { return s.textContent; }).join('\n').replace(/\/\*[\s\S]*?\*\//g, '');
    var p = { w: 210, h: 297, m: [12, 12, 12, 12] }, r, re = /@page\s*\{([^}]*)\}/g;
    function mm(v) { var n = parseFloat(v) || 0; return /cm$/.test(v) ? n * 10 : /in$/.test(v) ? n * 25.4 : /pt$/.test(v) ? n * 25.4 / 72 : /px$/.test(v) ? n / MM : n; }
    while ((r = re.exec(css))) {
      var size = /size\s*:\s*([^;]+)/i.exec(r[1]), mar = /margin\s*:\s*([^;]+)/i.exec(r[1]);
      if (size) {
        var t = size[1].trim().toLowerCase(), n = t.match(/[\d.]+(mm|cm|in|pt|px)/g);
        if (n) { p.w = mm(n[0]); p.h = mm(n[1] || n[0]); }
        else { p.w = /a5/.test(t) ? 148 : 210; p.h = /a5/.test(t) ? 210 : 297; if (/a3/.test(t)) { p.w = 297; p.h = 420; } if (/landscape/.test(t)) { var x = p.w; p.w = p.h; p.h = x; } }
      }
      if (mar) { var m = mar[1].trim().split(/\s+/).map(mm); p.m = [m[0], m.length > 1 ? m[1] : m[0], m.length > 2 ? m[2] : m[0], m.length > 3 ? m[3] : m.length > 1 ? m[1] : m[0]]; }
    }
    return p;
  }
  /* the copy that is drawn follows the rules for paper, not those for the screen */
  function onPaper(c) {
    function walk(rules) {
      [].forEach.call(rules || [], function (r) {
        if (!r.media || !r.cssRules) { if (r.cssRules && r.cssRules.length) walk(r.cssRules); return; }
        var t = r.media.mediaText.split(',').map(function (q) {
          q = q.trim();
          if (/^not\s+print/i.test(q)) return 'not all';
          if (/^not\s+screen/i.test(q)) return 'all';
          return /\bprint\b/i.test(q) ? q.replace(/(only\s+)?print/i, 'all') : /\bscreen\b/i.test(q) ? 'not all' : q;
        }).join(', ');
        if (t !== r.media.mediaText) try { r.media.mediaText = t; } catch (e) { /* stays as it is */ }
        walk(r.cssRules);
      });
    }
    function sheets(root) { [].forEach.call(root.styleSheets || [], function (s) { try { if (/print/.test(s.media.mediaText)) s.media.mediaText = 'all'; walk(s.cssRules); } catch (e) { /* of another site */ } }); }
    sheets(c);
    [].forEach.call(c.querySelectorAll('*'), function (e) { if (e.shadowRoot) sheets(e.shadowRoot); });
    c.documentElement.style.background = '#fff';
    var s = c.createElement('style'); s.textContent = '*,*::before,*::after{animation:none!important;transition:none!important}'; c.head.appendChild(s);
    /* the library has already made the ::before and ::after of the phone's view into real elements: keep only those that paper has too, as paper has them */
    [].map.call(c.querySelectorAll('html2canvaspseudoelement'), function (x) {
      var p = x.parentElement, side = x === p.firstChild ? 'before' : 'after', mark = '___html2canvas___pseudoelement_' + side, had = p.classList.contains(mark);
      p.classList.remove(mark);
      var now = c.defaultView.getComputedStyle(p, '::' + side), css = '';
      if (now.display !== 'none' && now.content !== 'none' && now.content !== 'normal') for (var i = 0; i < now.length; i++) if (now[i] !== 'content') css += now[i] + ':' + now.getPropertyValue(now[i]) + ';';
      return [x, css, had ? p : null, mark];
    }).forEach(function (m) {
      if (m[1]) m[0].style.cssText = m[1]; else m[0].remove();
      if (m[2]) m[2].classList.add(m[3]);
    });
  }

  /* ---- where a page may end: never through a line of text, a row, a picture or a block that must stay whole ---- */
  function measure(c, H) {
    var w = c.defaultView, whole = [], cut = [], r = c.createRange(), bottom = 0;
    function add(a, b) { if (b - a > 1 && b - a < H) whole.push([a, b]); if (b > bottom) bottom = b; }
    [].forEach.call(c.body.querySelectorAll('*'), function (e) {
      var b = e.getBoundingClientRect();
      if (!b.height || !b.width) return;
      var s = w.getComputedStyle(e), t = e.localName;
      if (s.visibility === 'hidden' || s.position === 'fixed') return;
      if (/^(page|always|left|right)$/.test(s.breakBefore || s.pageBreakBefore)) cut.push(b.top);
      if (/^(page|always|left|right)$/.test(s.breakAfter || s.pageBreakAfter)) cut.push(b.bottom);
      if (/^(tr|img|svg|canvas|input|textarea|select)$/.test(t) || /avoid/.test(s.breakInside || s.pageBreakInside)) add(b.top, b.bottom);
      else if (/^h[1-5]$/.test(t)) add(b.top, b.bottom + 36);
      if (s.borderBottomWidth !== '0px' || s.backgroundImage !== 'none') bottom = Math.max(bottom, b.bottom);
      for (var n = e.firstChild; n; n = n.nextSibling) if (n.nodeType === 3 && /\S/.test(n.data)) { r.selectNodeContents(n); [].forEach.call(r.getClientRects(), function (q) { add(q.top, q.bottom); }); }
    });
    bottom = Math.min(Math.ceil(bottom + 2), Math.max(c.documentElement.scrollHeight, c.body.scrollHeight));
    cut.sort(function (a, b) { return a - b; });
    var pages = [], at = 0;
    while (at < bottom - 2 && pages.length < 400) {
      var end = Math.min(at + H, bottom), forced = cut.filter(function (y) { return y > at + 2 && y <= end; })[0];
      if (forced) end = forced;
      else if (end < bottom) {
        var y = end, again = true;
        while (again) { again = false; whole.forEach(function (x) { if (x[0] < y - 0.5 && x[1] > y + 0.5) { y = x[0]; again = true; } }); }
        if (y > at + H * 0.2) end = y;
      }
      pages.push([Math.floor(at), Math.floor(end)]);
      at = end;
    }
    return pages;
  }

  function jpeg(canvas) {
    return new Promise(function (ok, no) {
      canvas.toBlob(function (b) { if (!b) return no(new Error('memory')); b.arrayBuffer().then(function (a) { ok(new Uint8Array(a)); }, no); }, 'image/jpeg', 0.9);
    });
  }
  function free(canvas) { canvas.width = canvas.height = 0; }   /* iPhones give the memory back only so */

  /* pages: {w,h: paper in mm, x,y,iw,ih: the picture in mm, px,py: its dots, data} */
  function pdf(pages, title) {
    var parts = [], at = 0, where = [], enc = new TextEncoder(), K = 72 / 25.4;
    function put(x) { var b = typeof x === 'string' ? enc.encode(x) : x; parts.push(b); at += b.length; }
    function obj(n, head, data) { where[n] = at; put(n + ' 0 obj\n' + head); if (data) { put('\nstream\n'); put(data); put('\nendstream'); } put('\nendobj\n'); }
    function f(n) { return (n * K).toFixed(2); }
    put('%PDF-1.4\n%'); put(new Uint8Array([226, 227, 207, 211, 10]));
    obj(1, '<</Type/Catalog/Pages 2 0 R>>');
    obj(2, '<</Type/Pages/Count ' + pages.length + '/Kids[' + pages.map(function (p, i) { return 4 + i * 3 + ' 0 R'; }).join(' ') + ']>>');
    var hex = 'FEFF'; for (var i = 0; i < title.length; i++) hex += ('000' + title.charCodeAt(i).toString(16)).slice(-4);
    obj(3, '<</Title<' + hex + '>>>');
    pages.forEach(function (p, i) {
      var n = 4 + i * 3, draw = enc.encode('q ' + f(p.iw) + ' 0 0 ' + f(p.ih) + ' ' + f(p.x) + ' ' + f(p.h - p.y - p.ih) + ' cm /P Do Q');
      obj(n, '<</Type/Page/Parent 2 0 R/MediaBox[0 0 ' + f(p.w) + ' ' + f(p.h) + ']/Resources<</XObject<</P ' + (n + 2) + ' 0 R>>>>/Contents ' + (n + 1) + ' 0 R>>');
      obj(n + 1, '<</Length ' + draw.length + '>>', draw);
      obj(n + 2, '<</Type/XObject/Subtype/Image/Width ' + p.px + '/Height ' + p.py + '/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length ' + p.data.length + '>>', p.data);
    });
    var start = at, count = 4 + pages.length * 3;
    put('xref\n0 ' + count + '\n0000000000 65535 f \n');
    for (i = 1; i < count; i++) put(('0000000000' + where[i]).slice(-10) + ' 00000 n \n');
    put('trailer\n<</Size ' + count + '/Root 1 0 R/Info 3 0 R>>\nstartxref\n' + start + '\n%%EOF\n');
    return new Blob(parts, { type: 'application/pdf' });
  }

  function base(more) {
    var o = { scale: SCALE, logging: false, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0, windowHeight: 1000, imageTimeout: 8000 };
    for (var k in more) o[k] = more[k];
    return o;
  }

  /* report cards: every .sheet is one page of its own size */
  async function cards(list, tell) {
    var out = [];
    for (var i = 0; i < list.length; i++) {
      tell(i + 1, list.length);
      list[i].setAttribute('data-paper-now', '');
      var w, h, c;
      try {
        c = await html2canvas(list[i], base({ windowWidth: 1300, onclone: function (k) {
          onPaper(k);
          [].forEach.call(k.querySelectorAll('.sheet'), function (s) { if (!s.hasAttribute('data-paper-now')) (s.closest('.hold') || s).remove(); });
          var s = k.querySelector('.sheet'); w = s.offsetWidth / MM; h = s.offsetHeight / MM;
        } }));
      } finally { list[i].removeAttribute('data-paper-now'); }
      out.push({ w: w, h: h, x: 0, y: 0, iw: w, ih: h, px: c.width, py: c.height, data: await jpeg(c) });
      free(c);
      tell();
    }
    return out;
  }

  async function flow(tell) {
    var p = paper(), iw = p.w - p.m[1] - p.m[3], ih = p.h - p.m[0] - p.m[2], W = Math.round(iw * MM), plan, wide;
    for (var go = 0; go < 3; go++) {   /* a table wider than the paper is made smaller, as a browser does */
      free(await html2canvas(d.body, base({ windowWidth: W, windowHeight: Math.floor(W * ih / iw), width: 1, height: 1, onclone: function (c) {
        onPaper(c);
        wide = Math.max(c.documentElement.scrollWidth, c.body.scrollWidth);
        plan = measure(c, Math.floor(W * ih / iw));
      } })));
      var H = Math.floor(W * ih / iw), long = plan.length ? plan[plan.length - 1][1] : 0;
      if (wide > W + 1) W = Math.min(wide, 2600);
      else if (plan.length === 2 && long < H * 1.2 && plan[0][1] > H * 0.7) W = Math.ceil(W * Math.max(long / H, 1) * 1.03);   /* a few lines too long: one page, a little smaller */
      else break;
    }
    if (!plan.length) throw new Error('empty');
    var out = [], scale = Math.min(SCALE, 1700 / W), k = 0;
    while (k < plan.length) {
      var first = k, top = plan[k][0];
      do k++; while (k < plan.length && (plan[k][1] - top) * W * scale * scale < AREA);
      tell(k, plan.length);
      var c = await html2canvas(d.body, base({ scale: scale, windowWidth: W, windowHeight: Math.floor(W * ih / iw), x: 0, y: top, width: W, height: plan[k - 1][1] - top, onclone: onPaper }));
      tell();
      for (var i = first; i < k; i++) {
        var a = Math.round((plan[i][0] - top) * scale), h = Math.round((plan[i][1] - plan[i][0]) * scale), s = d.createElement('canvas');
        s.width = c.width; s.height = h;
        var g = s.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, s.width, h); g.drawImage(c, 0, -a);
        out.push({ w: p.w, h: p.h, x: p.m[3], y: p.m[0], iw: iw, ih: iw * h / c.width, px: s.width, py: h, data: await jpeg(s) });
        free(s);
      }
      free(c);
    }
    return out;
  }

  async function print() {
    if (busy) return;
    busy = true;
    var b = open(), file;
    function tell(n, of) {   /* also stops the work once the window was closed */
      if (box !== b) throw new Error('closed');
      if (of > 1) b.say.textContent = 'Making the PDF: page ' + n + ' of ' + of;
    }
    function share() {
      return navigator.share({ files: [file] }).then(function () { b.shut(); }, function (e) {
        if (e && e.name === 'AbortError') return;   /* closed without choosing: the button is still there */
        b.say.textContent = 'The PDF is ready.';
      });
    }
    dispatchEvent(new Event('beforeprint'));
    try {
      await library();
      var sheets = [].filter.call(d.querySelectorAll('.hold > .sheet'), function (s) { return s.shadowRoot; });
      var pages = sheets.length ? await cards(sheets, tell) : await flow(tell);
      var name = (d.title.split(' · ')[0].replace(/[\\/:*?"<>|\u0000-\u001f]+/g, ' ').replace(/\s+/g, ' ').trim() || 'Page').slice(0, 80);
      file = new File([pdf(pages, d.title)], name + '.pdf', { type: 'application/pdf' });
      tell();
      b.say.textContent = 'The PDF is ready' + (pages.length > 1 ? ': ' + pages.length + ' pages.' : '.');
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        b.go.onclick = share;
        b.go.style.display = 'block'; b.go.hidden = false; b.go.focus({ preventScroll: true });
        if (navigator.userActivation && navigator.userActivation.isActive) share();   /* quick enough: no second tap */
      } else {
        var a = el('a', b.go.style.cssText + ';display:flex;align-items:center;justify-content:center;text-decoration:none', 'Open the PDF');
        a.href = URL.createObjectURL(file); a.download = file.name; b.go.replaceWith(a);
      }
    } catch (e) {
      if (box === b) b.say.textContent = e && e.message === 'offline' ? 'No internet connection. Try again when you are online.' : 'The PDF could not be made. Open this page in Safari and print it there.';
    } finally { dispatchEvent(new Event('afterprint')); }
  }
  window.print = function () { print(); };
})();
