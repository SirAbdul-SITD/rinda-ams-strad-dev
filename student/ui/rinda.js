/* Rinda AMS: menu, "Search or jump to", lists on phones, small messages, loading line.
   Loaded with "defer", so it runs after the page's own scripts. Nothing here saves or changes data.
   This is the original; the copies in the other portals are made by "php includes/ui-sync.php". */
(function () {
  "use strict";
  var doc = document, root = doc.documentElement, body = doc.body, $ = window.jQuery;
  function all(sel, el) { return Array.prototype.slice.call((el || doc).querySelectorAll(sel)); }
  function make(tag, cls, html) { var x = doc.createElement(tag); if (cls) x.className = cls; if (html) x.innerHTML = html; return x; }
  function phone() { return window.matchMedia("(max-width:767.98px)").matches; }
  function drawerSize() { return window.matchMedia("(max-width:991.98px)").matches; }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  /* ---------- menu ---------- */
  var nav = doc.getElementById("leftSidebar"), scrim = null, opener = null;
  var main = doc.querySelector("main, .main-content");
  if (main && !doc.getElementById("rinda-main")) { if (!main.id) main.id = "rinda-main"; else { var skip = doc.querySelector(".rtop-skip"); if (skip) skip.href = "#" + main.id; } main.tabIndex = -1; }
  function setMenu(open) {
    if (!nav) return;
    if (!scrim) { scrim = make("div", "rnav-scrim"); scrim.addEventListener("click", function () { setMenu(false); }); body.appendChild(scrim); void scrim.offsetWidth; }
    body.classList.toggle("menu-open", open);
    all(".main-content, .rtop, .tabbar").forEach(function (x) { x.inert = open || x === main && body.classList.contains("is-leaving"); });
    all("[data-menu-toggle]").forEach(function (b) { b.setAttribute("aria-expanded", open ? "true" : "false"); });
    if (open) { var first = nav.querySelector(".rnav-link.active, .rnav-link"); if (first) first.focus({ preventScroll: true }); showActive(); }
    else if (opener) { opener.focus({ preventScroll: true }); opener = null; }
  }
  /* a tablet turned on its side has no drawer: close it, or the page behind stays locked */
  window.addEventListener("resize", function () { if (body.classList.contains("menu-open") && !drawerSize()) setMenu(false); });
  doc.addEventListener("click", function (e) {
    var b = e.target.closest && e.target.closest("[data-menu-toggle]");
    if (!b) return;
    e.preventDefault();
    if (drawerSize()) { opener = b; setMenu(!body.classList.contains("menu-open")); return; }
    var mini = root.getAttribute("data-menu") !== "mini";
    if (mini) root.setAttribute("data-menu", "mini"); else root.removeAttribute("data-menu");
    store("rinda-menu", mini ? "mini" : "full");
    setTimeout(function () { window.dispatchEvent(new Event("resize")); }, 230);   /* charts and lists re-measure */
  });
  function showActive() {   /* bring the current page into view in a long menu, without moving the page */
    if (!nav) return;
    all(".rpanel", nav).forEach(function (box) {
      var a = box.querySelector(".active");
      if (a && a.offsetTop + a.offsetHeight > box.clientHeight - 40) box.scrollTop = a.offsetTop - box.clientHeight / 2;
    });
  }
  showActive();

  /* the bell of staff and admins: opening it marks the messages as read */
  if ($) $(doc).on("shown.bs.modal", ".modal-notif[data-read-url]", function () {
    var m = this;
    if (!Number(m.getAttribute("data-unread"))) return;
    m.setAttribute("data-unread", "0");
    $.post(m.getAttribute("data-read-url"), { csrf_token: m.getAttribute("data-token") }, function () { all(".nav-notif .dot, .rnav .nav-count, .tabbar .nav-count").forEach(function (x) { x.style.display = "none"; }); });
  });

  /* ---------- search or jump to ---------- */
  var pal = null, input, list, items = [], at = 0, pages = null, timer = 0, seq = 0, palBack = null;
  var toRoot = (function () { var s = doc.querySelector('script[src*="ui/rinda.js"]'); return s ? s.getAttribute("src").replace(/ui\/rinda\.js.*$/, "") : ""; })();
  function get(url) { return fetch(toRoot + url, { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" } }).then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.json(); }); }
  function openPalette() {
    if (!doc.querySelector("[data-palette]") || body.classList.contains("modal-open")) return; /* an open pop-up keeps the typing to itself */
    if (!pal) {
      pal = make("div", "pal", '<div class="pal-box" role="dialog" aria-modal="true" aria-label="Search or jump to a page"><div class="pal-top"><i class="fe fe-search" aria-hidden="true"></i>'
        + '<input type="text" role="combobox" aria-expanded="true" aria-controls="palList" aria-autocomplete="list" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="go">'
        + '<button type="button" class="rtop-btn" data-pal-close aria-label="Close"><i class="fe fe-x" aria-hidden="true"></i></button></div><div class="pal-list" id="palList" role="listbox"></div></div>');
      body.appendChild(pal);
      input = pal.querySelector("input"); list = pal.querySelector(".pal-list");
      input.placeholder = (doc.querySelector("[data-palette]").getAttribute("data-hint") || "Search or jump to…");
      input.setAttribute("aria-label", "Search");
      pal.addEventListener("mousedown", function (e) { if (e.target === pal) closePalette(); });
      pal.querySelector("[data-pal-close]").addEventListener("click", closePalette);
      input.addEventListener("input", function () { clearTimeout(timer); show(match(input.value), input.value.trim().length > 1); timer = setTimeout(find, 220); });
      input.addEventListener("keydown", function (e) {
        if (e.key === "ArrowDown" || e.key === "ArrowUp") { e.preventDefault(); mark(at + (e.key === "ArrowDown" ? 1 : -1)); }
        else if (e.key === "Enter") { e.preventDefault(); if (items[at]) { go(items[at]); location.href = items[at].href; } }
        else if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); closePalette(); }
        else if (e.key === "Tab") e.preventDefault();
      });
      list.addEventListener("mousemove", function (e) { var a = e.target.closest(".pal-item"); if (a) mark(items.indexOf(a), true); });
    }
    palBack = doc.activeElement;
    pal.classList.add("on"); body.style.overflow = "hidden"; input.value = "";
    input.focus();
    if (pages) show(match(""), false);
    else { list.innerHTML = '<div class="pal-none">Loading…</div>'; get("ui-search.php?pages=1").then(function (d) { pages = d.pages || []; if (pal.classList.contains("on")) show(match(input.value), false); }).catch(function () { list.innerHTML = '<div class="pal-none">The list could not be loaded. Check your connection and try again.</div>'; }); }
  }
  function closePalette() { if (!pal) return; pal.classList.remove("on"); body.style.overflow = ""; if (palBack && palBack.focus) palBack.focus({ preventScroll: true }); }
  function match(q) {
    q = q.trim().toLowerCase();
    var words = q.split(/\s+/), hit = (pages || []).filter(function (p) { var t = (p.title + " " + p.sub).toLowerCase(); return words.every(function (w) { return t.indexOf(w) >= 0; }); });
    if (q) hit.sort(function (a, b) { return (b.title.toLowerCase().indexOf(q) === 0) - (a.title.toLowerCase().indexOf(q) === 0); });
    return hit.length ? [{ label: "Pages", items: hit.slice(0, q ? 8 : 60) }] : [];
  }
  function find() {
    var q = input.value.trim(), n = ++seq;
    if (q.length < 2) return;
    get("ui-search.php?q=" + encodeURIComponent(q)).then(function (d) { if (n === seq) show((d.groups || []).concat(match(q)), false); }).catch(function () { if (n === seq) show(match(q), false); });
  }
  function show(groups, waiting) {
    list.textContent = ""; items = [];
    groups.forEach(function (g) {
      if (!g.items.length) return;
      var h = make("p"); h.textContent = g.label; list.appendChild(h);
      g.items.forEach(function (it) {
        var a = make("a", "pal-item"); a.href = toRoot + it.href; a.setAttribute("role", "option"); a.id = "pal-" + items.length; a.tabIndex = -1;
        a.appendChild(make("i", "fe fe-" + (/^[a-z0-9-]+$/.test(it.icon || "") ? it.icon : "file")));
        var s = make("span"); s.textContent = it.title; if (it.sub) { var m = make("small"); m.textContent = it.sub; s.appendChild(m); } a.appendChild(s);
        a.addEventListener("click", loading);
        items.push(a); list.appendChild(a);
      });
    });
    if (!items.length) { var none = make("div", "pal-none"); none.textContent = waiting ? "Searching…" : "Nothing matches that. " + (doc.querySelector("[data-palette]").getAttribute("data-none") || "Try a name, an admission number or a page."); list.appendChild(none); }
    at = 0; mark(0);
  }
  function mark(i, mouse) {
    if (!items.length) { input.removeAttribute("aria-activedescendant"); return; }
    at = (i + items.length) % items.length;
    items.forEach(function (a, k) { a.classList.toggle("on", k === at); a.setAttribute("aria-selected", k === at ? "true" : "false"); });
    input.setAttribute("aria-activedescendant", items[at].id);
    if (!mouse) items[at].scrollIntoView({ block: "nearest" });
  }
  doc.addEventListener("click", function (e) { var b = e.target.closest && e.target.closest("[data-palette]"); if (b) { e.preventDefault(); openPalette(); } });
  /* Search and All sections in the phone's menu: the menu goes first */
  doc.addEventListener("click", function (e) { if (e.target.closest && e.target.closest("[data-from-menu]") && body.classList.contains("menu-open")) { opener = null; setMenu(false); } }, true);
  doc.addEventListener("keydown", function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === "k") { e.preventDefault(); if (pal && pal.classList.contains("on")) closePalette(); else openPalette(); }
    else if (e.key === "Escape" && body.classList.contains("menu-open")) setMenu(false);
  });
  if (/Mac|iPhone|iPad/.test(navigator.platform || "")) all(".rtop-search kbd").forEach(function (k) { k.textContent = "⌘ K"; });

  /* ---------- lists on phones: one slim row for each entry; a tap slides the rest open ----------
     A list with typing boxes in it (marks, attendance) stays a grid and scrolls sideways instead.
     A page can decide for itself with class "no-stack" or "table-stack" on the table. */
  var WHO = /^(full |student.?s? |pupil.?s? |staff |employee |parent.?s? |teacher |applicant )?name$|^(employee|staff( member)?|student|pupil|parent|teacher|applicant|question)s?$/i, ACTION = /^(actions?|options?|manage|more|save|update|edit|delete|remove|view|open|print|receipt|download|link|)$/i, INDEX = /^(#|s\/?n|s\.n\.?|sn|no\.?|id|serial)$/i, TITLE = /name|title|student|parent|staff|subject|class|course|item|product|plan|category|type|date|session|vehicle|route|hostel|room/i;
  /* a heading's own words; a second, smaller line in it ("30 a year") is left out */
  function label(th) {
    var c = th.cloneNode(true); all("small, .small", c).forEach(function (x) { x.remove(); });
    if (!c.textContent.trim()) c = th.cloneNode(true);
    all("br", c).forEach(function (x) { x.replaceWith(" "); }); all("*", c).forEach(function (x) { x.insertAdjacentText("afterend", " "); });
    return c.textContent.replace(/\s+/g, " ").trim();
  }
  function heads(table) {
    var rows = all("thead tr", table), last = rows[rows.length - 1];
    return last && rows.length === 1 ? Array.prototype.map.call(last.children, function (th) { return label(th); }) : null;
  }
  function stackable(table) {
    if (table.classList.contains("table-stack")) return true;
    if (table.closest(".no-stack, .table-sticky, .daterangepicker, .datepicker, .fc, .ql-editor, .marks-wrap, [contenteditable], .ui-timepicker") || table.classList.contains("no-stack")) return false;
    var h = heads(table);
    if (!h || h.length < 3 || h.length > 14) return false;
    /* boxes nobody types in (hidden ones, those in a row's menu or pop-up) do not count */
    if (all("tbody input:not([type=checkbox]):not([type=hidden]):not([type=radio]), tbody select, tbody textarea, tbody [rowspan]", table).some(function (e) { return !e.hidden && e.style.display !== "none" && !e.closest('.modal, .dropdown-menu, [hidden], [style*="display: none"], [style*="display:none"]'); })) return false;
    var r = table.querySelector("tbody tr");
    return !(r && r.querySelector("td[colspan]") && all("tbody tr", table).length > 1 && all("tbody tr td[colspan]", table).length > all("tbody tr", table).length / 3);
  }
  function dress(table) {
    var h = heads(table);
    if (!h) return;
    var brief = all("thead th", table).map(function (th) { return th.getAttribute("data-short"); });   /* a heading's name in the closed row: <th data-short="marks"> */
    var body0 = all("tbody tr", table), title = -1;
    // a "Students" column that only counts them ("4", "Empty") is not a name
    var counts = function (i) { return body0.slice(0, 12).every(function (tr) { return tr.cells.length !== h.length || /^\W*(\d[\d,]*|empty|none|nobody|no \w+)?\W*$/i.test(tr.cells[i].textContent); }); };
    h.forEach(function (t, i) { if (title < 0 && WHO.test(t) && !INDEX.test(t) && !counts(i)) title = i; });
    h.forEach(function (t, i) { if (title < 0 && TITLE.test(t) && !INDEX.test(t) && !(WHO.test(t) && counts(i))) title = i; });
    if (title < 0) h.forEach(function (t, i) { if (title < 0 && t && !INDEX.test(t) && !ACTION.test(t)) title = i; });
    if (table.dataset.title && h.indexOf(table.dataset.title) >= 0) title = h.indexOf(table.dataset.title); /* the page says which column names a row */
    if (body0[0] && body0[0].children[0] && body0[0].children[0].tagName === "TH") title = 0; /* the row says itself what it is about: a day in a timetable */
    table.setAttribute("role", "table");
    all("thead, tbody, tfoot", table).forEach(function (x) { x.setAttribute("role", "rowgroup"); });
    all("thead th", table).forEach(function (x) { x.setAttribute("role", "columnheader"); });
    body0.forEach(function (tr) {
      tr.setAttribute("role", "row");
      if (tr.classList.contains("table-danger") && !tr.hasAttribute("data-label-seen")) { tr.setAttribute("data-label-seen", ""); tr.classList.add("is-open"); }
      if (tr.cells.length !== h.length) { tr.classList.toggle("is-group", tr.cells.length === 1 && !tr.querySelector(".dataTables_empty")); return; }
      Array.prototype.forEach.call(tr.cells, function (td, i) {
        td.setAttribute("role", "cell");
        if (brief[i] !== null) td.setAttribute("data-short", brief[i]);
        if (td.hasAttribute("data-label") || td.classList.contains("cell-title")) return;
        if (i === title) { td.classList.add("cell-title"); return; }
        if (INDEX.test(h[i])) { td.classList.add("cell-hide"); return; }
        var box = td.querySelector("input[type=checkbox]"), text = td.textContent.trim();
        /* only a box that picks the row sits beside the name; a switch with its own heading ("Admin portal") keeps that heading */
        if (box && !text && !td.querySelector(".btn") && !tr.classList.contains("has-check") && (!i || !h[i] || /^(select|choose|tick|pick|replace|all)\b/i.test(h[i]))) { td.classList.add("cell-check"); tr.classList.add("has-check"); return; }
        if (ACTION.test(h[i]) && td.querySelector("a, button")) {
          var menu = td.querySelector(".dropdown-menu");
          td.classList.add(menu ? "cell-menu" : "cell-buttons"); if (menu) tr.classList.add("has-menu");
          return;
        }
        if (!text && !td.children.length) { td.classList.add("cell-hide"); return; }
        td.setAttribute("data-label", h[i]);
        /* loose words beside an element (a dot and "Delivered") stay together */
        if (phone() && td.children.length && Array.prototype.some.call(td.childNodes, function (n) { return n.nodeType === 3 && n.textContent.trim(); })) { var v = doc.createElement("span"); while (td.firstChild) v.appendChild(td.firstChild); td.appendChild(v); }
      });
      pair(tr);
      fold(tr);
    });
  }
  /* a choice followed by a cell with only its Save button: side by side */
  function pair(tr) {
    all(".cell-buttons", tr).forEach(function (td) {
      var before = td.previousElementSibling;
      if (before && before.querySelector("select:not([hidden]), input.form-control:not([type=hidden])") && td.querySelectorAll(".btn, button").length === 1) { before.classList.add("cell-with"); td.classList.add("cell-beside"); }
    });
  }
  /* what a cell says, without its buttons, boxes and hidden parts */
  function says(td) {
    if (td.hasAttribute("data-says")) return td.getAttribute("data-says"); /* the page gives the words of the closed row itself: <td data-says="₦5,000 paid"> */
    var pick = td.querySelector("select");
    if (pick) { var o = pick.options[pick.selectedIndex]; return o && !/^\W*(please )?(select|choose)\b/i.test(o.text) ? o.text.replace(/\s+/g, " ").replace(/^[\s\u2013\u2014-]+|[\s\u2013\u2014-]+$/g, "") : ""; }
    var lesson = td.querySelector(".tt-subject"); if (lesson) return lesson.textContent.trim();
    var c = td.cloneNode(true);
    all("button, .btn, input, textarea, .modal, .dropdown-menu, .select2, script, style, .d-none, [hidden], .sr-only", c).forEach(function (x) { x.remove(); });
    all("s, del", c).forEach(function (x) { x.textContent = "Cancelled " + x.textContent; });
    all("*", c).forEach(function (x) { if (x.style.display === "none") x.remove(); else { x.insertAdjacentText("beforebegin", " "); x.insertAdjacentText("afterend", " "); } });
    return c.textContent.replace(/\s+/g, " ").trim();
  }
  function weight(label) { return /address|email|gender|sex|religion|blood|remark|note|descr/i.test(label) ? 0 : /admission|adm\b|reg\.? ?no|status/i.test(label) ? 6 : /class|amount|balance|total|price|net/i.test(label) ? 5 : /date|due|day|time/i.test(label) ? 4 : /type|department|designation|role|subject|phone/i.test(label) ? 3 : 1; }
  /* A row opens when it holds more than fits on two lines. Rows made for quick ticking
     (attendance, permissions) stay open, so that nothing to fill in is ever out of sight. */
  function fold(tr) {
    var title = tr.querySelector(":scope > .cell-title"), cells = all(":scope > td[data-label], :scope > th[data-label]", tr), table = tr.closest("table");
    if (!title) return;
    var acts = all(":scope > .cell-buttons, :scope > .cell-menu", tr), said = [];
    /* a value with the short name of its column, when the page gives one: "marks 0 of 7", "Basic \u20a660,000" */
    function named(td, t) { var s = td.getAttribute("data-short"); return s === null ? null : (s ? s + " " : "") + t.replace(/(\d)\.00\b/g, "$1"); }
    cells.forEach(function (td, i) { var t = says(td), k = named(td, t); if (t && k !== null && t.length < 48 && !/^[-\u2013\u2014]+$/.test(t)) said.push({ i: i, w: Math.max(2, weight(td.getAttribute("data-label"))), t: k }); else if (t && t.length < 48 && weight(td.getAttribute("data-label")) && !/^[-\u2013\u2014]+$/.test(t)) said.push({ i: i, w: weight(td.getAttribute("data-label")), t: /^[\d.,%]+$/.test(t) && !/admission|adm\b|no\b|phone/i.test(td.getAttribute("data-label")) ? td.getAttribute("data-label") + " " + t : t }); });
    var pick = table.dataset.sum ? table.dataset.sum.split(",") : null; /* the page says what the closed row shows */
    if (pick) said = cells.map(function (td, i) { var k = td.getAttribute("data-label"), t = says(td); return { i: i, w: pick.indexOf(k) >= 0 && t && !/^[-\u2013\u2014]+$/.test(t) ? 1 : 0, t: named(td, t) !== null ? named(td, t) : /^[\d.,%]+$/.test(t) ? k.charAt(0) + k.slice(1).toLowerCase() + " " + t : t.replace(/(\d)\.00\b/g, "$1") }; }).filter(function (x) { return x.w; });
    if (pick && !said.length && table.dataset.sumNone) said = [{ i: 0, w: 1, t: table.dataset.sumNone }];
    said = said.sort(function (a, b) { return b.w - a.w || a.i - b.i; }).slice(0, 3).sort(function (a, b) { return a.i - b.i; });
    var quick = !!tr.querySelector("input[type=radio], td[data-label] input[type=checkbox]") || table.classList.contains("no-fold") || (!!table.closest("form") && !!tr.querySelector("input.form-control:not([type=hidden]), textarea"));
    var controls = !!tr.querySelector("td[data-label] select, td[data-label] input:not([type=hidden]), td[data-label] textarea");
    var opens = !quick && (controls || !!pick || acts.some(function (a) { return a.classList.contains("cell-menu"); }) || cells.length > 2 || cells.length - said.length + acts.length > 1 || (acts.length && acts[0].querySelectorAll(".btn, button").length > 1));
    var line = !quick && !opens && (acts.length === 1 || (!acts.length && cells.length > 0 && said.length === cells.length && !cells.some(function (td) { return td.querySelector("a, button"); })));
    /* a long button would squeeze the name: then the row opens instead */
    if (line && acts.length && acts[0].textContent.replace(/\s+/g, " ").trim().length > 14) { line = false; opens = true; }
    tr.classList.toggle("can-open", opens); tr.classList.toggle("is-line", line);
    if (opens || line) title.setAttribute("data-sum", said.map(function (x) { return x.t; }).join(" \u00b7 ")); else title.removeAttribute("data-sum");
    if (line) cells.forEach(function (td) { td.classList.add("cell-hide"); });
    if (title.getAttribute("data-sum") === "") title.removeAttribute("data-sum");
    if (opens && phone()) { tr.tabIndex = 0; tr.setAttribute("aria-expanded", tr.classList.contains("is-open") ? "true" : "false"); }
  }
  function still() { return !doc.body.animate || window.matchMedia("(prefers-reduced-motion:reduce)").matches; }
  function openRow(tr, open) {
    var from = tr.getBoundingClientRect().height;   /* tapped again while it moves: it goes on from where it is */
    if (tr.rindaMove) tr.rindaMove.cancel();
    tr.classList.toggle("is-open", open); tr.setAttribute("aria-expanded", open ? "true" : "false");
    if (still()) return;
    var to = tr.offsetHeight; tr.style.overflow = "hidden";
    var a = tr.animate([{ height: from + "px" }, { height: to + "px" }], { duration: 200, easing: "ease-out" });
    tr.rindaMove = a;
    a.onfinish = a.oncancel = function () { if (tr.rindaMove !== a) return; tr.rindaMove = null; tr.style.overflow = ""; };
    if (open) setTimeout(function () { var r = tr.getBoundingClientRect(), low = window.innerHeight - 76; if (r.bottom > low) window.scrollBy({ top: Math.min(r.bottom - low, r.top - 72), behavior: "smooth" }); }, 210);
  }
  /* A closed row opens wherever it is tapped, also on the name. In an open row the name's link and the buttons work as usual. */
  doc.addEventListener("click", function (e) {
    if (!phone() || !e.target.closest) return;
    var tr = e.target.closest(".table-stack tr.can-open");
    if (!tr || e.target.closest(".modal, .cell-check")) return;
    var open = tr.classList.contains("is-open");
    if (open && (!e.target.closest(".cell-title") && e.target !== tr || e.target.closest("a, button, input, select, textarea, label"))) return;
    if (!open && e.target.closest("button, input, select, textarea, label")) return;
    e.preventDefault(); e.stopPropagation();
    openRow(tr, !open);
  }, true);
  doc.addEventListener("keydown", function (e) {
    if ((e.key === "Enter" || e.key === " ") && phone() && e.target.matches && e.target.matches(".table-stack tr.can-open")) { e.preventDefault(); openRow(e.target, !e.target.classList.contains("is-open")); }
  });
  /* a box the browser asks to fill in must be in sight */
  doc.addEventListener("invalid", function (e) { var tr = e.target.closest && e.target.closest(".table-stack tr.can-open"); if (tr && phone() && !tr.classList.contains("is-open")) openRow(tr, true); }, true);
  doc.addEventListener("change", function (e) { var tr = e.target.closest && e.target.closest(".table-stack tr.can-open"); if (tr) fold(tr); });
  function stackAll(scope) {
    all("table.table, table.dataTable", scope).forEach(function (t) {
      if (t.hasAttribute("data-dressed")) return;
      if (!stackable(t)) { t.setAttribute("data-dressed", "no"); return; }
      t.setAttribute("data-dressed", "yes"); t.classList.add("table-stack"); dress(t);
      var card = t.closest(".card, .block");
      if (card && !card.closest(".modal") && all("table", card).length === 1 && !card.querySelector("form .form-group, .chart-box, canvas")) card.classList.add("is-stacked");
      var tb = t.tBodies[0];
      if (tb && window.MutationObserver) new MutationObserver(function () { dress(t); }).observe(tb, { childList: true });
    });
  }
  stackAll(doc);

  /* ---------- lists with "Search this list" ----------
     Letters with marks are found without them (Olatunji finds Ọlátúnjí), the row numbers and the buttons
     are not searched, "JSS 1" finds that class and not every JSS with a 1 somewhere in the row, and
     naira amounts and dates are put in order by their value. Lists that ask the server for each page
     (HR attendance) do their own searching and ordering. */
  var DT = $ && $.fn.dataTable, MONTHS = "janfebmaraprmayjunjulaugsepoctnovdec", HOOKED = { "\u0253": "b", "\u0257": "d", "\u0199": "k", "\u01b4": "y", "\u0181": "B", "\u018a": "D", "\u0198": "K", "\u01b3": "Y", "\u2019": "'", "\u2018": "'", "\u02bc": "'" };
  function plain(t) { t = String(t); return (t.normalize ? t.normalize("NFD").replace(/[\u0300-\u036f]/g, "") : t).replace(/[\u0253\u0257\u0199\u01b4\u0181\u018a\u0198\u01b3\u2019\u2018\u02bc]/g, function (c) { return HOOKED[c]; }); }
  function cellText(v) { return v === null || v === undefined ? "" : String(v).replace(/<(script|style)[\s\S]*?<\/\1>/gi, " ").replace(/<[^>]*>/g, " ").replace(/&nbsp;|\u00a0/g, " ").replace(/&#8358;/g, "\u20a6").replace(/&amp;/g, "&").replace(/\s+/g, " ").trim(); }
  function noValue(t) { return !t || /^([-\u2013\u2014.]+|n\/?a|nil|none|not set|not yet|free)$/i.test(t); }
  function naira(t) {   /* "₦160,000.00 per term" to 160000 */
    var m = /^(\()?([-\u2212])? ?(?:\u20a6|NGN|N(?= ?\d)) ?([-\u2212])? ?(\d[\d,]*(?:\.\d+)?)(?![\w\/])/.exec(t);
    return m ? (m[1] || m[2] || m[3] ? -1 : 1) * parseFloat(m[4].replace(/,/g, "")) : null;
  }
  function dayValue(t) {   /* "25 Nov 2026, 5:54pm", "Nov 25, 2026", "2026-11-25", "25/11/2026", "7 Dec – 11 Dec 2026" to one number */
    var m, y, mo, d, rest;
    t = t.replace(/^(mon|tue|wed|thu|fri|sat|sun)[a-z]*,? /i, "");
    if ((m = /^(\d{4})-(\d\d?)-(\d\d?)(?!\d)(.*)$/.exec(t))) { y = +m[1]; mo = +m[2]; d = +m[3]; rest = m[4]; }
    else if ((m = /^(\d\d?)\/(\d\d?)\/(\d{4})(?!\d)(.*)$/.exec(t))) { y = +m[3]; mo = +m[2]; d = +m[1]; rest = m[4]; }
    else {
      var word = function (w) { var i = MONTHS.indexOf(w.slice(0, 3).toLowerCase()); return i >= 0 && i % 3 === 0 ? i / 3 + 1 : 0; };
      if ((m = /^(\d\d?)(?:st|nd|rd|th)? ([a-z]{3,9})\.?,? (\d{4})(?!\d)(.*)$/i.exec(t))) { d = +m[1]; mo = word(m[2]); y = +m[3]; rest = m[4]; }
      else if ((m = /^([a-z]{3,9})\.? (\d\d?)(?:st|nd|rd|th)?,? (\d{4})(?!\d)(.*)$/i.exec(t))) { d = +m[2]; mo = word(m[1]); y = +m[3]; rest = m[4]; }
      else if ((m = /^([a-z]{3,9}) (\d{4})$/i.exec(t))) { d = 1; mo = word(m[1]); y = +m[2]; rest = ""; }
      else if ((m = /^(\d\d?) ([a-z]{3,9}) ?(?:-|\u2013|to) ?\d\d? ([a-z]{3,9}) (\d{4})$/i.exec(t))) { d = +m[1]; mo = word(m[2]); y = +m[4] - (word(m[3]) < mo ? 1 : 0); rest = ""; }
      else return null;
    }
    if (mo < 1 || mo > 12 || d < 1 || d > 31) return null;
    var c = /^\W*(?:at )?(\d\d?):(\d\d) ?(am|pm)?/i.exec(rest), min = c ? (c[3] ? +c[1] % 12 + (/pm/i.test(c[3]) ? 12 : 0) : +c[1]) * 60 + +c[2] : 0;
    return ((y * 12 + mo) * 31 + d) * 1440 + min;
  }
  function tuneList(s) {
    var all0 = s.oLanguage, old = s.aaSorting.map(function (o) { var c = s.aoColumns[o[0]]; return c && c.sType; });
    if (all0.sEmptyTable === "No data available in table") all0.sEmptyTable = "Nothing here yet";
    if (all0.sZeroRecords === "No matching records found") all0.sZeroRecords = "Nothing matches your search";
    if (!s.aoData.length) all(".dataTables_empty", s.nTable).forEach(function (x) { if (x.textContent === "No data available in table") x.textContent = "Nothing here yet"; });
    if (s.rindaTuned) return;
    if (s.oFeatures.bServerSide) { if (s.nTable.hasAttribute("data-list")) { s.rindaTuned = true; farList(s); } return; }
    s.rindaTuned = true;
    s.aoColumns.forEach(function (c) {
      if (c.nTh && /^(#|s\/?n|s\.n\.?|sn|actions?|options?)$/i.test(label(c.nTh))) c.bSearchable = false;
      c.sType = null;   /* looked at again, now with naira and dates */
    });
    s.aoData.forEach(function (r) { if (r) r._aSortData = r._aFilterData = null; });
    var api = new DT.Api(s);
    if (s.oPreviousSearch.sSearch) api.draw(false);
    else if (s.aoData.length) { s.oApi._fnColumnTypes(s); if (s.aaSorting.some(function (o, i) { var c = s.aoColumns[o[0]]; return c && c.sType !== old[i] && /^rinda-/.test(c.sType); })) api.draw(false); }
    classPick(s, api);
  }
  /* A list whose next rows come from the server (includes/list-page.php). The server searches as the other lists do.
     Page, search, order, class and ticks are kept with this visit of the page, so that Back comes to the same place. */
  function listKept(table, put) {
    var all = history.state && history.state.lists || {}, key = (table.id || "list") + location.search;
    if (!put) return all[key] || {};
    all[key] = Object.assign({}, all[key], put);
    try { history.replaceState(Object.assign({}, history.state, { lists: all }), ""); } catch (e) { }
  }
  function farAsk(s, more) {
    return $.ajax({ url: s.ajax, dataType: "json", cache: false, data: Object.assign({ search: { value: plain(s.oPreviousSearch.sSearch) }, list_class: s.rindaClass ? s.rindaClass.name : "" }, more) });
  }
  function farFailed(x) {
    if (x && x.status === 200) { location.reload(); return; }   /* signed out meanwhile: the sign-in page came */
    toast(navigator.onLine === false ? "No internet connection. The list was not changed." : "The list could not be loaded. Please try again.", "bad");
  }
  function farList(s) {
    var t = s.nTable, api = new DT.Api(s), info = JSON.parse(t.getAttribute("data-list")) || {}, own = s.oFeatures.bStateSave, was = own ? s.oLoadedState || {} : listKept(t);
    s.searchDelay = s.searchDelay || 350;
    $(t).on("preXhr.dt", function (e, x, d) {
      d.list_class = s.rindaClass ? s.rindaClass.name : "";
      d.search = { value: plain(s.oPreviousSearch.sSearch) };
      delete d.columns;   /* long, and not needed */
    }).on("xhr.dt", function (e, x, json, xhr) {
      if (!json || json.failed) { t.classList.remove("is-fetching"); if (!xhr || xhr.statusText !== "abort") farFailed(xhr); return true; }
      if (json.rows === undefined) return;
      var box = make("table");
      box.innerHTML = "<tbody>" + json.rows + "</tbody>";
      json.data = Array.prototype.map.call(box.rows, function (tr) { var d = Array.prototype.map.call(tr.cells, function (c) { return c.innerHTML; }); d.tr = tr; return d; });
    }).on("processing.dt", function (e, x, on) { t.classList.toggle("is-fetching", on); });   /* pale, and only after 300 ms, so that nothing blinks */
    s.aoRowCreatedCallback.push({ sName: "rinda", fn: function (tr, d) {
      if (!d.tr) return;
      var same = function (from, to) { Array.prototype.forEach.call(from.attributes, function (a) { to.setAttribute(a.name, a.value); }); };
      same(d.tr, tr);
      Array.prototype.forEach.call(d.tr.cells, function (c, i) { same(c, tr.cells[i]); });
    } });
    if (was.rindaClass) s.rindaClass = { at: 0, name: was.rindaClass };
    classPick(s, api, info.classes || []);
    if (s.rindaClass && !t.closest(".dataTables_wrapper").querySelector(".class-pick")) s.rindaClass = null;
    if (own) $(t).on("stateSaveParams.dt", function (e, x, d) { d.rindaClass = s.rindaClass ? s.rindaClass.name : ""; });
    else {
      if (was.search) { api.search(was.search); all(".dataTables_filter input", t.closest(".dataTables_wrapper")).forEach(function (i) { i.value = was.search; }); }
      if (was.order) api.order(was.order);
      if (was.length) api.page.len(was.length);
      $(t).on("draw.dt", function () {
        listKept(t, { start: s._iDisplayStart, length: s._iDisplayLength, search: s.oPreviousSearch.sSearch, order: api.order().map(function (o) { return [o[0], o[1]]; }), rindaClass: s.rindaClass ? s.rindaClass.name : "" });
      });
    }
    /* the rows in the page are the first ones in the usual order; anything else is fetched */
    var start = was.start, per = +t.getAttribute("data-page-length"), num = s.aoColumns.findIndex(function (c) { return c.nTh && INDEX.test(label(c.nTh)); }), o = api.order();
    if (start || s.oPreviousSearch.sSearch || s.rindaClass || s._iDisplayLength !== per || o.length && !(o.length === 1 && o[0][0] === num && o[0][1] === "asc")) {
      s._iDisplayStart = start || 0;
      api.draw(false);
    }
  }
  /* The ids of all rows that the search finds, on every page of the list. of(tr) gives the id of a row that is here. */
  window.rindaFound = function (table, of, then, sorry) {
    var s = $(table).DataTable().settings()[0];
    if (!s.oFeatures.bServerSide) { then(new DT.Api(s).rows({ search: "applied" }).nodes().toArray().map(of).filter(Boolean)); return; }
    farAsk(s, { list_ids: 1 }).done(function (r) { then(r.ids.map(String)); }).fail(function (x) { farFailed(x); if (sorry) sorry(); });
  };
  /* Ticks in a list that count on every page of it: var t = rindaTicks(table, ".pick", function (ids) {..}); t.ids(), t.clear(), t.all(on) for all that the search finds. */
  window.rindaTicks = function (table, what, tell) {
    var on = listKept(table).ticks || {}, s = $(table).DataTable().settings()[0], api = new DT.Api(s), far = s.oFeatures.bServerSide;
    function ids() { return Object.keys(on); }
    function show(quiet) {
      $(far ? table : api.rows().nodes()).find(what).each(function () { if (this.value !== "0") this.checked = !!on[this.value]; });
      listKept(table, { ticks: on });
      if (quiet !== true) tell(ids());
    }
    function put(list, yes) { list.forEach(function (id) { if (yes) on[id] = 1; else delete on[id]; }); show(); }
    $(table).on("change", "tbody " + what, function () { put([this.value], this.checked); }).on("draw.dt", function () { show(true); });
    window.addEventListener("pageshow", function () { show(); });
    show();
    return {
      ids: ids,
      clear: function () { on = {}; show(); },
      all: function (yes) {
        rindaFound(table, function (tr) { var b = tr.querySelector(what); return b && b.value; }, function (list) { put(list, yes); }, show);
      }
    };
  };
  /* "All classes" beside the search box, when a long list has a column "Class" and the page offers no choice
     of class itself. A page can leave it out with data-class-pick="no" on the table. */
  function classRank(t) {
    var k = [/creche|cr\u00e8che|toddler|play/i, /pre.?nur|kg|kinder/i, /nursery/i, /reception/i, /primary|basic|grade|year/i, /^j|junior/i, /^s|senior/i], i = 0;
    while (i < k.length && !k[i].test(t)) i++;
    return i;
  }
  function classPick(s, api, given) {
    var at = -1, table = s.nTable, box = table.closest(".dataTables_wrapper"), found = {}, n = 0;
    s.aoColumns.forEach(function (c, i) { if (at < 0 && c.nTh && c.bVisible && /^class$/i.test(label(c.nTh))) at = i; });
    box = box && box.querySelector(".dataTables_filter");
    if (at < 0 || !box || box.querySelector("select") || (given ? s.fnRecordsTotal() : s.aoData.length) < 20 || table.getAttribute("data-class-pick") === "no") return;
    if (all(".main-content select").some(function (x) { return !x.closest("table, .modal") && (!x.form || /^get$/i.test(x.form.getAttribute("method") || "") || !x.required && x.form.method !== "post") && /class/i.test(x.name + " " + x.id); })) return;
    if (given) given.forEach(function (t) { t = cellText(t); if (t && !found[t]) { found[t] = 1; n++; } });
    else s.aoData.forEach(function (r, i) { var t = r ? cellText(api.cell(i, at).data()) : ""; if (t && !noValue(t) && !Object.prototype.hasOwnProperty.call(found, t)) { found[t] = 1; n++; } });
    var names = Object.keys(found);
    if (n < 2 || n > 60 || names.some(function (t) { return t.length > 40; })) return;
    names.sort(function (a, b) { return classRank(a) - classRank(b) || a.localeCompare(b, undefined, { numeric: true, sensitivity: "base" }); });
    var pick = make("select", "custom-select class-pick");
    pick.setAttribute("aria-label", "Show one class");
    pick.add(new Option("All classes", ""));
    names.forEach(function (t) { pick.add(new Option(t, t)); });
    pick.addEventListener("change", function () { s.rindaClass = pick.value === "" ? null : { at: at, name: pick.value }; api.draw(); });
    if (s.rindaClass && found[s.rindaClass.name]) pick.value = s.rindaClass.name;
    box.classList.add("has-pick"); box.insertBefore(pick, box.firstChild);
  }
  if (DT) {
    DT.ext.type.detect.unshift(function (v) {   /* one answer for every cell of a column, or nothing */
      var t = cellText(v);
      return noValue(t) || naira(t) !== null ? "rinda-naira" : null;
    }, function (v) {
      var t = cellText(v);
      return noValue(t) || dayValue(t) !== null ? "rinda-date" : null;
    });
    DT.ext.type.order["rinda-naira-pre"] = function (v) { var n = naira(cellText(v)); return n === null ? /^free$/i.test(cellText(v)) ? 0 : -1e15 : n; };
    DT.ext.type.order["rinda-date-pre"] = function (v) { var n = dayValue(cellText(v)); return n === null ? 0 : n; };
    ["string", "html", "num", "num-fmt", "html-num", "html-num-fmt", "date", "rinda-naira", "rinda-date"].forEach(function (k) {
      DT.ext.type.search[k] = function (v) { if (v === null || v === undefined) return ""; var t = cellText(v), p = plain(t); return p === t ? t : t + " " + p; };
    });
    DT.ext.search.push(function (s, cells, row) {
      if (s.rindaClass) { var r = s.aoData[row], now = r.anCells ? r.anCells[s.rindaClass.at].innerHTML : s.oApi._fnGetCellData(s, row, s.rindaClass.at); if (cellText(now).toLowerCase() !== s.rindaClass.name.toLowerCase()) return false; }
      var q = s.oPreviousSearch.sSearch;
      if (!s.rindaNear || s.rindaNear.q !== q) {
        /* a word with a number after it belongs together, if any row has the two side by side */
        var near = [];
        plain(q).replace(/"[^"]*"?/g, " ").replace(/([^\s\d]{2,})\s+(\d{1,2}[a-z]?)(?=\s|$)/gi, function (m, w, n) { near.push(new RegExp("(^|[^a-z0-9])" + w.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + "\\s*0*" + n + "(?![0-9])", "i")); return m; });
        s.rindaNear = { q: q, list: near.filter(function (re) { return s.aoData.some(function (d) { return d && d._aFilterData && d._aFilterData.some(function (t) { return re.test(t); }); }); }) };
      }
      return s.rindaNear.list.every(function (re) { return cells.some(function (t) { return re.test(t); }); });
    });
    /* marks typed in the search box are taken off as well: "Ọlatunji" */
    ["input", "keyup", "search"].forEach(function (k) {
      doc.addEventListener(k, function (e) {
        var i = e.target, id = i.closest && i.closest(".dataTables_filter") && i.getAttribute("aria-controls"), t = id && doc.getElementById(id);
        if (!t || i.tagName !== "INPUT" || plain(i.value) === i.value || !DT.isDataTable(t)) return;
        var api = $(t).DataTable();
        if (api.settings()[0].oFeatures.bServerSide) return;
        e.stopPropagation();
        if (api.search() !== plain(i.value)) api.search(plain(i.value)).draw();
      }, true);
    });
    /* A list put in another order: each row glides to its new place. Next and Previous: the rows come from that side. */
    var turn = null;
    function rowKey(tr) { return Array.prototype.map.call(tr.cells, function (c, i) { return i && !INDEX.test(c.getAttribute("data-label") || "") ? c.textContent.replace(/\s+/g, " ").trim() : ""; }).join("|"); }
    doc.addEventListener("click", function (e) { var h = e.target.closest && e.target.closest("th.sorting, th.sorting_asc, th.sorting_desc"); if (h) turn = { how: "sort", at: Date.now() }; }, true);
    $(doc).on("page.dt", function (e, s) { var start = s._iDisplayStart; turn = { how: "page", at: Date.now(), table: s.nTable, way: start >= (s.rindaStart || 0) ? 1 : -1 }; });
    $(doc).on("preDraw.dt", function (e, s) {
      if (!turn || turn.how !== "sort" || still() || s.nTBody.rows.length > 80) return;
      turn.table = s.nTable; turn.rows = new Map(); turn.keys = {};
      Array.prototype.forEach.call(s.nTBody.rows, function (tr) { var y = tr.getBoundingClientRect().top; turn.rows.set(tr, y); turn.keys[rowKey(tr)] = y; });
    });
    $(doc).on("draw.dt", function (e, s) {
      var t = turn;
      s.rindaStart = s._iDisplayStart;
      if (!t || t.table !== s.nTable) return;
      turn = null;
      if (still() || Date.now() - t.at > 8000) return;
      if (t.how === "page") { s.nTBody.animate([{ opacity: 0, transform: "translateX(" + 20 * t.way + "px)" }, { opacity: 1, transform: "none" }], { duration: 180, easing: "ease-out" }); return; }
      var rows = s.nTBody.rows, list = [];
      if (!t.rows || rows.length > 80) return;
      Array.prototype.forEach.call(rows, function (tr) { var was = t.rows.has(tr) ? t.rows.get(tr) : t.keys[rowKey(tr)]; list.push([tr, was === undefined ? null : was - tr.getBoundingClientRect().top]); });
      list.forEach(function (x) {
        if (x[1] === null) x[0].animate([{ opacity: 0 }, { opacity: 1 }], { duration: 220, easing: "ease-out" });
        else if (x[1]) x[0].animate([{ transform: "translateY(" + x[1] + "px)" }, { transform: "none" }], { duration: 260, easing: "cubic-bezier(.2,.8,.3,1)" });
      });
    });
    DT.tables().forEach(function (t) { $(t).DataTable().settings()[0].rindaStart = $(t).DataTable().settings()[0]._iDisplayStart; });
    DT.tables().forEach(function (t) { tuneList($(t).DataTable().settings()[0]); });
    $(doc).on("init.dt", function (e, s) { if (s) tuneList(s); });
  }

  /* ---------- names for buttons and boxes that show none ----------
     Screen readers say "button" for a picture alone. The picture's meaning is used, and in a list also
     the name of the row: "Delete Annual Leave". Names a page gives itself are never changed. */
  var ICONS = { edit: "Edit", "edit-2": "Edit", "edit-3": "Edit", trash: "Delete", "trash-2": "Delete", eye: "View", x: "Close", plus: "Add", minus: "Less", download: "Download", printer: "Print", search: "Search", copy: "Copy", mail: "Send an email", upload: "Upload", settings: "Settings", filter: "Filter", "refresh-cw": "Refresh", "chevron-left": "Previous", "arrow-left": "Back", "chevron-right": "Next", "arrow-right": "Next", "chevron-up": "Up", "arrow-up": "Up", "chevron-down": "Down", "arrow-down": "Down", "more-horizontal": "Actions", "more-vertical": "Actions" };
  function words1(x) { return (x.textContent || "").replace(/\s+/g, " ").trim(); }
  function hasName(x) { return !!((x.getAttribute("aria-label") || "").trim() || x.getAttribute("aria-labelledby") || (x.title || "").trim() || x.labels && Array.prototype.some.call(x.labels, words1)); }
  function rowName(x) {   /* what the row is about, without its buttons */
    var tr = x.closest("tbody tr"), t = tr && tr.closest("table"), h = t && heads(t), c;
    if (!h) return "";
    c = tr.querySelector(".cell-title");
    if (!c) { var i = -1; h.forEach(function (w, k) { if (i < 0 && WHO.test(w)) i = k; }); if (i < 0) h.forEach(function (w, k) { if (i < 0 && TITLE.test(w)) i = k; }); c = tr.cells.length === h.length ? tr.cells[i] : null; }
    if (!c || c.contains(x) && !words1(c)) return "";
    return says(c).slice(0, 60);
  }
  var named0 = 0;
  function giveNames() {
    all("button, a[href], [role=button]", main || body).forEach(function (b) {
      if (words1(b) || hasName(b) || b.querySelector("[aria-label], [title]") || all("img", b).some(function (i) { return i.alt; })) return;
      var i = b.querySelector("[class*='fe-']"), k = i && (/(?:^|\s)fe-([a-z][a-z0-9-]*)/.exec(i.className) || [])[1], say = ICONS[k] || (/\bmore-horizontal\b/.test(b.className) ? "Actions" : "");
      if (k === "arrow-left" && b.closest(".btn-group, .calendar-nav, [class*=calendar]")) say = "Previous";
      if (!say && b.tagName === "A" && b.querySelector("img")) { say = "Open"; }
      if (!say) return;
      var of = (b.dataset.name || rowName(b)).trim();
      b.setAttribute("aria-label", of && !/^(Close|Previous|Next|Search|Filter|Add)$/.test(say) ? say + " " + of : say);
    });
    var cols = [];   /* the headings of each table, read once */
    all("input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]), select, textarea", body).forEach(function (f) {
      if (hasName(f)) return;
      var td = f.closest("tbody td"), say = "", near;
      if (td) {
        var t = td.closest("table"), mine = cols.filter(function (c) { return c[0] === t; })[0];
        if (!mine) cols.push(mine = [t, heads(t)]);
        if (mine[1] && td.parentNode.cells.length === mine[1].length) { say = mine[1][td.cellIndex] || ""; var of = say && rowName(f); if (of) say += ", " + of; }
      }
      /* the only label in the same small group, and the only box in it */
      for (var up = f.parentElement, n = 0; !say && !td && up && up !== body && n < 3; up = up.parentElement, n++) {
        if (all("input:not([type=hidden]), select, textarea", up).filter(function (x) { return !x.closest(".select2-container"); }).length > 1) break;
        near = all("label", up).filter(function (l) { return words1(l) && (!l.control || l.control === f); });
        if (near.length !== 1) continue;
        if (!near[0].id) near[0].id = "rinda-name-" + (++named0);
        f.setAttribute("aria-labelledby", near[0].id);
        return;
      }
      if (!say) say = f.placeholder && !/^[\d\s.,_-]*$/.test(f.placeholder) ? f.placeholder : f.tagName === "SELECT" && f.options[0] && !f.options[0].value ? words1(f.options[0]) : "";
      if (say) f.setAttribute("aria-label", say.replace(/\s*[:*]\s*$/, ""));
    });
  }
  giveNames();

  function dressFilters() { all(".dataTables_filter input").forEach(function (i) { if (!i.placeholder) { i.placeholder = "Search this list"; i.setAttribute("aria-label", "Search this list"); } }); }
  dressFilters();
  if ($) {
    var namesLater = 0, namesSoon = function () { clearTimeout(namesLater); namesLater = setTimeout(giveNames, 120); };
    $(doc).on("init.dt", function () { dressFilters(); stackAll(doc); });
    $(doc).on("ajaxComplete", function () { setTimeout(function () { stackAll(doc); }, 0); });
    $(doc).on("shown.bs.modal", function (e) { stackAll(e.target); });
    $(doc).on("init.dt draw.dt ajaxComplete shown.bs.modal select2:open", namesSoon); namesSoon();
  }
  all(".more-horizontal").forEach(function (b) { if (!b.getAttribute("aria-label")) b.setAttribute("aria-label", "Actions"); });

  /* A list that is wider than its card scrolls sideways inside it. Menus in such a list are placed
     on the screen itself (position: fixed), so the scrolling box cannot cut them off. */
  function widen() {
    all(".main-content table").forEach(function (t) {
      var box = t.parentElement;
      if (!box || t.closest(".modal, .fc")) return;
      if (box.classList.contains("table-responsive")) { more(box); return; }
      box.classList.remove("is-wide");
      var end = t.tHead && t.tHead.rows.length === 1 && t.tHead.rows[0].lastElementChild;   /* a last column with the row's buttons stays in sight */
      if (end && !t.classList.contains("dataTable")) t.classList.toggle("keep-last", ACTION.test(label(end)) && !!t.querySelector("tbody td:last-child .btn, tbody td:last-child button"));
      if (t.offsetWidth && t.scrollWidth > box.clientWidth + 1) { box.style.setProperty("--wide-pad", getComputedStyle(box).paddingRight); box.classList.add("is-wide"); }
      more(box);
    });
  }
  function more(box) { box.classList.toggle("has-more", box.scrollLeft + box.clientWidth < box.scrollWidth - 8); }
  doc.addEventListener("scroll", function (e) { if (e.target.classList && /(^|\s)(is-wide|table-responsive)(\s|$)/.test(e.target.className)) more(e.target); }, { capture: true, passive: true });
  var widenLater; function widenSoon() { clearTimeout(widenLater); widenLater = setTimeout(widen, 60); }
  /* the open tab must be in sight when the tabs scroll sideways */
  all(".nav-tabs .active, .nav-pills .active, .chips .active").forEach(function (x) { var b = x.closest(".nav-tabs, .nav-pills, .chips"); if (b && b.scrollWidth > b.clientWidth + 1) b.scrollLeft += x.getBoundingClientRect().left - b.getBoundingClientRect().left - (b.clientWidth - x.offsetWidth) / 2; });
  widen(); window.addEventListener("load", widen); window.addEventListener("resize", widenSoon);
  if ($) {
    $(doc).on("init.dt draw.dt ajaxComplete shown.bs.tab shown.bs.collapse", widenSoon);
    if ($.fn.dropdown) { var dd = $.fn.dropdown.Constructor.Default; if (!dd.popperConfig) dd.popperConfig = { positionFixed: true }; }
  }

  /* ---------- small messages ----------
     alert("Saved") becomes a message at the bottom of the screen. If the page moves on straight
     after it, the message is shown again on the next page. */
  var toasts = null, last = null, BAD = /error|fail|could ?n.t|could not|cannot|can.t|invalid|wrong|unable|denied|expired|not |please|must|at least|at most|too (large|big|many)|already|required|exceed/i;
  function toast(msg, kind) {
    msg = String(msg == null ? "" : msg).trim();
    if (!msg) return;
    if (!toasts) { toasts = make("div", "toasts"); toasts.setAttribute("aria-live", "polite"); body.appendChild(toasts); }
    var bad = kind ? kind === "bad" : BAD.test(msg), t = make("div", "rtoast" + (bad ? " is-bad" : ""), '<i class="fe fe-' + (bad ? "alert-circle" : "check-circle") + '" aria-hidden="true"></i><span></span><button type="button" aria-label="Close"><i class="fe fe-x" aria-hidden="true"></i></button>');
    t.setAttribute("role", bad ? "alert" : "status");
    t.querySelector("span").textContent = msg;
    toasts.appendChild(t);
    while (toasts.children.length > 3) toasts.removeChild(toasts.firstChild);
    var wait = Math.min(12000, (bad ? 6000 : 3500) + msg.length * 45), id = setTimeout(end, wait);
    t.style.setProperty("--wait", wait + "ms");
    function end() { clearTimeout(id); t.classList.add("is-out"); setTimeout(function () { if (t.parentNode) t.parentNode.removeChild(t); }, still() ? 0 : 160); }
    t.querySelector("button").addEventListener("click", end);
    t.addEventListener("mouseenter", function () { clearTimeout(id); }); t.addEventListener("mouseleave", function () { clearTimeout(id); t.style.setProperty("--wait", "2500ms"); id = setTimeout(end, 2500); });
    last = { msg: msg, bad: bad, at: Date.now() };
    return t;
  }
  window.rindaToast = toast;
  window.alert = function (m) { toast(m); };
  window.addEventListener("pagehide", function () { if (last && Date.now() - last.at < 1500) try { sessionStorage.setItem("rinda-toast", JSON.stringify(last)); } catch (e) { /* not kept */ } });
  try { var kept = JSON.parse(sessionStorage.getItem("rinda-toast") || "null"); sessionStorage.removeItem("rinda-toast"); if (kept && Date.now() - kept.at < 20000) toast(kept.msg, kept.bad ? "bad" : "ok"); } catch (e) { /* nothing kept */ }

  /* ---------- the figures of a home page count up ----------
     Once per visit, for half a second, and they always end as the page wrote them. */
  (function () {
    var key = "rinda-counted " + location.pathname, list = [];
    if (still() || doc.hidden || !doc.querySelector(".main-content .hero")) return;
    try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, "1"); } catch (e) { return; }
    all(".hero ~ .stats .stat-value, .phone-home .deck-card > strong").forEach(function (x) {
      var m = !x.children.length && /^(\D*)(\d[\d,]*)(\D*|\.\d+\D*)$/.exec(x.textContent), n = m && +m[2].replace(/,/g, "");
      if (n > 4) list.push({ x: x, m: m, n: n, end: x.textContent });
    });
    if (!list.length) return;
    var t0 = 0, over = false;
    function finish() { if (over) return; over = true; list.forEach(function (o) { o.x.textContent = o.end; }); }
    function step(t) {
      if (over) return;
      t0 = t0 || t;
      var k = Math.min(1, (t - t0) / 550), e = 1 - Math.pow(1 - k, 3);
      if (k === 1) { finish(); return; }
      list.forEach(function (o) { var v = Math.round(o.n * e); o.x.textContent = o.m[1] + (o.m[2].indexOf(",") > 0 ? v.toLocaleString("en-NG") : v) + o.m[3]; });
      requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
    setTimeout(finish, 900);   /* whatever happens */
    ["pagehide", "beforeprint", "visibilitychange"].forEach(function (k) { window.addEventListener(k, finish); });
  })();

  /* ---------- going to another page ----------
     A tap is answered at once: the pill glides to the tapped tab and the link stays pressed. If the page is
     not there after a moment, grey shapes stand where it will appear; after 8 seconds a card says that the
     connection is slow. All of it is on top of the page: if the page stays after all, it is as it was. */
  var line = make("div", "rload"); line.setAttribute("aria-hidden", "true"); body.appendChild(line);
  function loading() { void line.offsetWidth; line.classList.add("on"); }
  var FILES = /export|download|attachment|template=|report-csv|generate-|(^|[\/-])files?\.php|\.(pdf|csv|xlsx?|docx?|pptx?|zip|jpe?g|png|webp|gif|mp[34])$/i;
  var tabbar = doc.querySelector(".tabbar"), tabs = all(".tabbar-item"), pill = null, going = null, skel = null, moved = 0, left = null, loose = false;
  var say = make("div", "sr-only"); say.setAttribute("role", "status"); body.appendChild(say);   /* there from the start: screen readers only read out changes */
  var tabOn = tabs.filter(function (t) { return t.classList.contains("active"); })[0] || null;

  function placePill(tab, glide) {
    if (!tabbar) return;
    if (!tab) { if (pill) { pill.remove(); pill = null; tabbar.classList.remove("has-pill"); } return; }   /* a page outside the tabs */
    var i = tab.getBoundingClientRect(), b = tabbar.getBoundingClientRect();
    if (!i.width) return;   /* no tab bar on a computer */
    if (!pill) { pill = make("span", "tabbar-pill"); pill.setAttribute("aria-hidden", "true"); tabbar.insertBefore(pill, tabbar.firstChild); tabbar.classList.add("has-pill"); glide = false; }
    pill.classList.toggle("is-still", !glide);
    pill.style.width = Math.round(i.width) + "px"; pill.style.height = Math.round(i.height) + "px";
    pill.style.transform = "translate(" + Math.round(i.left - b.left) + "px," + Math.round(i.top - b.top) + "px)";
    if (!glide) { void pill.offsetWidth; pill.classList.remove("is-still"); }
  }
  placePill(tabOn);
  window.addEventListener("resize", function () { placePill(tabs.filter(function (t) { return t.classList.contains("active"); })[0]); });

  function lightTab(tab) {
    tabs.forEach(function (t) { t.classList.toggle("active", t === tab); });
    placePill(tab, true);
  }
  function tabFor(a) { return tabs.filter(function (t) { return t.href && t.pathname === a.pathname; })[0]; }

  /* ---------- pull down to refresh ----------
     Only in the app on an iPhone's home screen: Safari and Android have their own. Never while something typed or
     chosen on the page may not be saved, nor with a window or the menu open. */
  if (navigator.standalone === true) (function () {
    var FAR = 72, ring = null, y0 = 0, x0 = 0, on = false, far = 0, typed = false, busyNow = false;
    ["input", "change"].forEach(function (k) { doc.addEventListener(k, function (e) { if (e.isTrusted && !e.target.closest(".dataTables_filter, .dataTables_length, [type=search]")) typed = true; }, true); });
    function inner(x) {   /* inside a box that scrolls by itself, or something that is dragged */
      for (; x && x !== body && x.nodeType === 1; x = x.parentElement) {
        if (x.matches(".modal, .rnav, .tabbar, .pal, .toasts, canvas, iframe, textarea, input[type=range], [draggable=true], [contenteditable=true]") || (x === doc.activeElement && x.matches("input"))) return true;
        if (x.scrollTop > 0 || getComputedStyle(x).touchAction === "none") return true;
      }
      return false;
    }
    function unsaved() {   /* typed here, or the page itself would ask "Leave this page?" (an iPhone does not show that question) */
      if (typed) return true;
      try { var q = doc.createEvent("BeforeUnloadEvent"); q.initEvent("beforeunload", false, true); window.dispatchEvent(q); return q.defaultPrevented || !!q.returnValue; } catch (x) { return false; }
    }
    function put(d, glide) {
      if (!ring) { ring = make("div", "pull", '<i class="fe fe-refresh-cw" aria-hidden="true"></i>'); body.appendChild(ring); }
      ring.classList.toggle("is-back", !!glide); ring.classList.toggle("is-far", d >= FAR);
      ring.style.opacity = Math.min(1, d / 40); ring.style.transform = "translate(-50%," + Math.min(d, FAR + 16) + "px)";
      ring.firstChild.style.transform = "rotate(" + d * 3 + "deg)";
    }
    function end() { if (on && ring && !busyNow) put(0, true); on = false; far = 0; }
    doc.addEventListener("touchstart", function (e) {
      on = !busyNow && !going && e.touches.length === 1 && window.scrollY <= 0 && !body.classList.contains("menu-open") && !doc.querySelector(".modal.show, .pal") && !inner(e.target);
      y0 = e.touches[0].clientY; x0 = e.touches[0].clientX; far = 0;
    }, { passive: true });
    doc.addEventListener("touchmove", function (e) {
      if (!on) return;
      var d = e.touches[0].clientY - y0, side = Math.abs(e.touches[0].clientX - x0);
      if (e.touches.length > 1 || (far < 12 && (d < -6 || side > Math.max(10, d)))) { end(); return; }   /* a swipe to the side, or up */
      far = Math.max(0, (d - 12) * 0.5); put(far);
    }, { passive: true });
    doc.addEventListener("touchcancel", end);
    doc.addEventListener("touchend", function () {
      if (!on || far < FAR) { end(); return; }
      if (navigator.onLine === false) { end(); toast("No internet connection. Check your data or Wi-Fi, then try again.", "bad"); return; }
      if (unsaved()) { end(); toast("Not refreshed: something you changed on this page may not be saved yet.", "bad"); return; }
      busyNow = true; put(FAR); ring.classList.add("is-on"); loading(); tell("Refreshing");
      var sw = navigator.serviceWorker && navigator.serviceWorker.controller;
      if (sw) sw.postMessage({ drop: true });   /* the newest page, not one loaded early */
      /* opened again by its address: a page that came from a form must not send the form a second time */
      setTimeout(function () { location.replace(location.href.split("#")[0]); }, 60);
      setTimeout(function () { busyNow = false; ring.classList.remove("is-on"); put(0, true); line.classList.remove("on"); }, 15000);
    });
    window.addEventListener("pageshow", function () { typed = false; if (ring) { busyNow = false; ring.classList.remove("is-on"); put(0); } });
  })();

  /* ---------- the pages of the bottom bar are loaded just before they are tapped ----------
     After the page has settled, one after the other, and again when a finger touches a tab. The service worker
     (includes/app-worker.js) keeps them in memory for a minute at most and drops them when anything is saved.
     Only tabs marked data-early: opening them changes nothing. Not with "data saver"; on a slow line only the touched one. */
  (function () {
    var app = doc.querySelector('meta[name="rinda-app"]'), since = Date.now();
    if (app && window.BroadcastChannel) { var tell1 = new BroadcastChannel("rinda-early"); tell1.postMessage(new URL(app.getAttribute("data-root") || "./", location.href).href); }
    var sw = navigator.serviceWorker, net = navigator.connection || {}, mine = tabs.filter(function (t) { return t.href && t.hasAttribute("data-early"); }).map(function (t) { return t.href; });
    if (!sw || !mine.length || net.saveData) return;
    var here = location.href.split(/[?#]/)[0].replace(/\/$/, "/index.php");
    function ask(what) { if (sw.controller && phone()) sw.controller.postMessage(what); }
    tabbar.addEventListener("touchstart", function (e) {
      var t = e.target.closest("a[data-early]");
      if (t) ask({ early: [t.href], tap: true });
    }, { passive: true });
    function settle() {
      setTimeout(function () {
        if (doc.hidden || going) return;
        ask({ since: since, bar: mine, early: /2g|3g/.test(net.effectiveType || "") ? [] : mine.filter(function (u) { return u !== here; }) });
      }, 800);
    }
    if (doc.readyState === "complete") settle(); else window.addEventListener("load", settle);
  })();

  function shapes(a, name) {
    function b(w, h, more) { return '<i class="sk"' + ' style="width:' + w + ';height:' + h + (more || "") + '"></i>'; }
    function many(n, f) { for (var s = "", i = 0; i < n; i++) s += f(i); return s; }
    var path = a.pathname.replace(/^.*\/([^\/]*\/[^\/]*)$/, "$1"), ws = ["62%", "48%", "70%", "55%", "44%", "66%", "52%", "60%"];
    var home = /(^|\/)(super-admin\/administration|admin\/academics|staffs\/academics|parent\/dashboard)\/(index\.php)?$/.test(a.pathname);
    var start = !home && /\/(index\.php)?$/.test(a.pathname) && !/staffs\/assessments|settings|profile|curriculum/.test(a.pathname);
    var form = /settings|profile|admit|compose|apply|(^|[\/_-])(add|create|edit|new|request)([_-]|\.)/.test(path);
    function figures() { return '<div class="stats">' + many(4, function () { return '<div class="stat">' + b("60%", ".875rem") + b("45%", "1.75rem", ";margin-top:.75rem") + b("75%", ".75rem", ";margin-top:.75rem") + "</div>"; }) + "</div>"; }
    function rows() { return '<div class="block">' + many(4, function (i) { return '<div class="sk-row">' + b("2.25rem", "2.25rem") + "<div>" + b(ws[i], ".875rem") + b(ws[i + 3], ".75rem") + "</div></div>"; }) + "</div>"; }
    var head = '<div class="sk-head">' + (name ? "<strong></strong>" : b("11rem", "1.75rem")) + b("16rem", ".875rem") + "</div>";
    if (/(^|\/)student\/dashboard\/(index\.php)?$/.test(a.pathname)) home = true;
    if (home && phone()) return '<div class="hero"><div class="sk-hero">' + b("11rem", "1rem") + b("15rem", "2rem") + '</div></div><div class="deck">' + many(2, function () { return '<i class="sk deck-card"></i>'; }) + '</div><div class="deck-dots"></div><div class="acts">' + many(4, function () { return b("62px", "62px", ";border-radius:50%;margin:0 auto"); }) + "</div>" + rows();
    if (home) return '<div class="hero"><div class="sk-hero">' + b("8rem", "1.25rem") + b("13rem", "2rem") + b("10rem", "1rem") + "</div></div>" + figures() + rows();
    if (start) return head + figures() + rows();
    if (form) return head + '<div class="block sk-form">' + many(6, function () { return "<div>" + b("7rem", ".75rem") + b("100%", "2.75rem") + "</div>"; }) + "</div>";
    return head + b("100%", "2.75rem", ";margin-bottom:1rem;border-radius:var(--r-md)") + '<div class="block sk-list">'
      + many(8, function (i) { return '<div class="sk-row">' + b("2.25rem", "2.25rem", ";border-radius:50%") + "<div>" + b(ws[i], ".875rem") + b(ws[7 - i], ".75rem") + "</div></div>"; }) + "</div>";
  }
  function showSkeleton() {
    if (!going || skel || !main) return;
    var focus = doc.activeElement;
    if (body.classList.contains("menu-open")) { if (nav.contains(focus)) focus = opener; opener = null; setMenu(false); }
    going.focus = focus && focus !== body ? focus : null;
    skel = make("div", "skel", '<div class="skel-in" aria-hidden="true">' + shapes(going.a, going.name) + "</div>");
    fitSkeleton();
    skel.addEventListener("wheel", function (e) { e.preventDefault(); }, { passive: false });   /* the page behind stays where it is */
    skel.addEventListener("click", function (e) { if (e.target.closest(".skel-slow")) return; slow(); });   /* a way back before the 8 seconds are over */
    if (going.name && skel.querySelector(".sk-head strong")) skel.querySelector(".sk-head strong").textContent = going.name;
    going.look = [root.classList.contains("on-hero"), root.classList.contains("is-scrolled")];
    root.classList.toggle("on-hero", !!skel.querySelector(".hero") && !phone()); root.classList.remove("is-scrolled");
    /* what is open now goes with the page; what is opened from here on is seen as usual */
    going.hid = all(".modal.show, .modal-backdrop, .pal, .dropdown-menu.show, .popup").filter(function (x) { return getComputedStyle(x).display !== "none"; });
    going.hid.forEach(function (x) { x.classList.add("sk-hid"); });
    main.inert = true; main.setAttribute("aria-hidden", "true");
    body.classList.add("is-leaving"); body.appendChild(skel);
    tell("Loading" + (going.name ? " " + going.name : ""));
  }
  function fitSkeleton() {   /* exactly over the page, also after turning the phone or folding the menu */
    if (!skel) return;
    var at = main.getBoundingClientRect(), css = getComputedStyle(main);
    skel.style.left = at.left + "px"; skel.style.width = at.width + "px";
    skel.firstChild.style.padding = css.paddingTop + " " + css.paddingRight + " 0 " + css.paddingLeft;
  }
  window.addEventListener("resize", fitSkeleton);
  if (main && window.ResizeObserver) new ResizeObserver(fitSkeleton).observe(main);
  function tell(t) { say.textContent = t; }
  function slow() {
    if (!going) return;
    showSkeleton();
    if (!skel || skel.querySelector(".skel-slow")) return;
    clearTimeout(going.slow);
    var c = make("div", "skel-slow", '<p><strong></strong><span></span></p><div><button type="button" class="btn btn-outline-secondary">Stay here</button><button type="button" class="btn btn-primary">Try again</button></div>');
    var off = navigator.onLine === false, late = Date.now() - going.at > 7500;
    c.querySelector("strong").textContent = off ? "No internet connection" : late ? "Slow connection, still loading…" : "Still loading…";
    c.querySelector("span").textContent = off ? "Check your data or Wi-Fi, then try again." : "You can wait, or try again.";
    var b = c.querySelectorAll("button"), url = going.a.href;
    b[0].addEventListener("click", stay);
    b[1].addEventListener("click", function () { c.remove(); body.classList.remove("is-slow"); going.at = Date.now(); going.slow = setTimeout(slow, 8000); skel.tabIndex = -1; skel.focus({ preventScroll: true }); window.stop(); location.href = url; });
    skel.appendChild(c);
    body.classList.add("is-slow");
    tell(c.querySelector("strong").textContent + " " + c.querySelector("span").textContent);
  }
  function stay() { window.stop(); reset(); }
  function reset() {
    line.classList.remove("on");
    if (!going) return;
    var g = going;
    going = null;
    clearTimeout(g.show); clearTimeout(g.slow);
    window.removeEventListener("beforeunload", asked);
    g.a.classList.remove("is-going");
    if (g.menu) { all(".rnav-link.active", nav).forEach(function (x) { x.classList.remove("active"); }); g.menu.forEach(function (x) { x.classList.add("active"); }); }
    if (skel) { skel.remove(); skel = null; root.classList.toggle("on-hero", g.look[0]); root.classList.toggle("is-scrolled", g.look[1]); tell(""); main.inert = body.classList.contains("menu-open"); main.removeAttribute("aria-hidden"); }
    (g.hid || []).forEach(function (x) { x.classList.remove("sk-hid"); });
    body.classList.remove("is-leaving", "is-slow");
    window.dispatchEvent(new Event("scroll"));   /* the top bar looks again where the page is */
    if (g.focus && g.focus.getClientRects().length && (!doc.activeElement || doc.activeElement === body)) g.focus.focus({ preventScroll: true });
    lightTab(tabOn);
  }
  function go(a) {
    /* a load that is still running is ended first: else it goes on after "Stay" and takes the page away */
    if (going || left || loose) { window.stop(); left = null; loose = false; }
    if (going) reset();
    var t = a.closest(".tabbar-item"), m = a.closest(".rnav-link"), c = a.closest(".cpanel-item"), label = (t || m || c) && (m ? a.querySelector("span:not(.nav-count)") : (t || c).lastElementChild);
    going = { a: a, at: Date.now(), name: label ? label.textContent.trim() : "" };
    a.classList.add("is-going");
    t = t || tabFor(a);
    /* which way the next page comes: the tab to the right from the right; a page opened from this one too */
    var way = "", from = tabs.indexOf(tabOn), to = tabs.indexOf(t);
    if (a.pathname !== location.pathname) way = to >= 0 && from >= 0 && to !== from ? (to > from ? "next" : "back") : a.closest(".main-content") ? "next" : "";
    try { if (way) sessionStorage.setItem("rinda-slide", JSON.stringify({ way: way, at: Date.now() })); else sessionStorage.removeItem("rinda-slide"); } catch (e) { /* it only fades */ }
    if (t) lightTab(t);
    if (m) { going.menu = all(".rnav-link.active", nav); going.menu.forEach(function (x) { x.classList.remove("active"); }); m.classList.add("active"); }
    window.addEventListener("beforeunload", asked);
    going.show = setTimeout(showSkeleton, 300);
    going.slow = setTimeout(slow, 8000);
    loading();
  }
  window.addEventListener("pageshow", function () { left = null; loose = false; reset(); });
  window.addEventListener("pagehide", function () { left = null; });
  doc.addEventListener("keydown", function (e) { if (e.key === "Escape" && going) stay(); });   /* Esc stops loading in every browser */
  /* "Leave this page?" (marks or settings not saved yet): the page is shown while the person decides.
     Listened for from the tap on, so that it comes after the page's own question. */
  function asked(e) {
    if (!going || !(e.defaultPrevented || typeof e.returnValue === "string" && e.returnValue)) return;
    var a = going.a;
    reset();
    left = a;
    /* runs when the question is answered: "Leave" shows the loading again; "Stay" has told us so by then */
    setTimeout(function () {
      if (left !== a || going) return;
      left = null;
      if (window.navigation) go(a);
      else { loose = true; loading(); setTimeout(function () { if (!going) line.classList.remove("on"); }, 4000); }
    }, 150);
  }
  /* the loading was stopped (the browser's own X, or "Stay"), and not by going somewhere else */
  if (window.navigation && navigation.addEventListener) {
    navigation.addEventListener("navigate", function () { moved++; });
    navigation.addEventListener("navigateerror", function () {
      left = null;
      var g = going, at = moved;
      setTimeout(function () { if (g && going === g && moved === at) reset(); }, 60);
    });
  }
  function pageLink(e) {   /* the link that opens another page of this site in this window, or nothing */
    if (e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return null;
    var a = e.target.closest && e.target.closest("a[href]");
    if (!a || a.target && a.target !== "_self" || a.hasAttribute("download") || a.getAttribute("href").charAt(0) === "#" || a.protocol.indexOf("http") !== 0 || a.origin !== location.origin) return null;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return null;
    return FILES.test(a.pathname + a.search) ? null : a;
  }
  window.addEventListener("click", function (e) {
    var a = pageLink(e);
    if (!a) return;
    /* a second tap on the same link would only start the loading over */
    if (going && going.a.href === a.href && Date.now() - going.at < (window.navigation ? 8000 : 2000)) { e.preventDefault(); return; }
    go(a);
  });
  doc.addEventListener("touchstart", function () { }, { passive: true });   /* iPhones show the pressed look only with this */

  /* ---------- saving ----------
     While something is being saved, the button that was pressed says "Saving…" and a second press or
     Enter does nothing, so that nothing is sent twice. The button is never disabled and its own words
     are not touched: the page may still read or change it. A page that disables its button itself
     keeps its own way. Left out: marks pages (own messages) and anything inside [data-no-busy]. */
  var press = null, busy = null, held = null, OWN = ".add_marks_form, [data-no-busy]";
  var READS = /^(get|fetch|load|search|check|list|preview)[-_]|messages-read|^save-(student-)?marks/i;
  function saving(el) { return !!el && el.classList.contains("is-saving"); }
  function words(b) {
    var t = (b.textContent || "").replace(/\s+/g, " ").trim();
    if (!t || !b.matches('.btn, [href="#finish"]')) return "";
    if (!/^save/i.test(t)) {
      if (/\b(delete|remove|unlink|discard|void)\b/i.test(t)) return "Removing…";
      if (/\b(send|resend|reply|remind)\b/i.test(t)) return "Sending…";
      if (/\b(upload|import)\b/i.test(t)) return "Uploading…";
    }
    return /\b(save|add|apply|finish|set|create|update|change|edit|assign|submit|record|enrol|enroll|admit|approve|link|mark|publish|post)\b/i.test(t) ? "Saving…" : "Please wait…";
  }
  function begin() {   /* the press that led to this request; a request sent on from a running one belongs to it */
    var p = press;
    press = null;
    if (!p) { if (busy && busy.n) { busy.n++; return busy; } return null; }
    var b = p.btn, own = !b || b.disabled || b.classList.contains("disabled") || b.innerHTML !== p.html;
    busy = { btn: b, form: p.form, html: p.html, n: 1, own: own };
    if (p.form) p.form.setAttribute("aria-busy", "true");
    if (!own) {
      var w = words(b);
      busy.width = b.style.minWidth;
      if (w) { b.style.minWidth = b.offsetWidth + "px"; b.setAttribute("data-busy", w); }
      b.setAttribute("aria-busy", "true"); b.setAttribute("aria-disabled", "true"); b.classList.add("is-saving");
    }
    loading();
    return busy;
  }
  function free(it) {
    if (it.form) it.form.removeAttribute("aria-busy");
    if (!it.own) { it.btn.classList.remove("is-saving"); ["data-busy", "aria-busy", "aria-disabled"].forEach(function (a) { it.btn.removeAttribute(a); }); it.btn.style.minWidth = it.width; }
    if (busy === it) { busy = null; line.classList.remove("on"); }
  }
  function finish(it, saved) {
    if (!it || --it.n > 0) return;
    free(it);
    /* many pages load again a moment after "Saved": until then the same press would save it once more */
    if (saved && it.btn) held = { btn: it.btn, html: it.btn.innerHTML, until: Date.now() + 2200 };
  }
  window.addEventListener("click", function (e) {
    var b = e.target.closest && e.target.closest("button, input[type=submit], input[type=button], a");
    var again = b && held && held.btn === b && Date.now() < held.until && held.html === b.innerHTML;
    if (saving(b) || again) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    held = null; press = null;
    if (!b || b.closest(OWN) || b.form && b.form.closest(OWN)) return;
    var p = press = { btn: b, form: b.form || b.closest("form"), html: b.innerHTML };
    setTimeout(function () { if (press === p) press = null; }, 500);   /* a later request is not this button's */
  }, true);
  window.addEventListener("input", function () { held = null; }, true);
  window.addEventListener("submit", function (e) {
    var f = e.target;
    if (busy && busy.form === f) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    if (f.closest(OWN) || press && press.form === f) return;
    var p = press = { btn: e.submitter || null, form: f, html: e.submitter ? e.submitter.innerHTML : "" };
    setTimeout(function () { if (press === p) press = null; }, 500);
  }, true);
  window.addEventListener("submit", function (e) {   /* a form that leaves the page */
    var f = e.target, to = e.submitter && e.submitter.getAttribute("formtarget") || f.target, it;
    if (e.defaultPrevented || to && to !== "_self" || /export|download|backup/i.test(e.submitter && e.submitter.hasAttribute("formaction") ? e.submitter.formAction : f.getAttribute("action") || location.pathname)) return;
    if (String(f.method).toLowerCase() === "post" && navigator.onLine === false && !/^(localhost|127\.|\[::1\])/.test(location.hostname)) { e.preventDefault(); toast(OFFLINE, "bad"); return; } // the browser's error page would lose what was typed
    if (String(f.method).toLowerCase() === "post" && (it = begin())) { setTimeout(function () { if (it.n) { it.n = 1; finish(it); } }, 20000); return; }
    loading(); setTimeout(function () { if (!busy) line.classList.remove("on"); }, 15000);
  });
  window.addEventListener("pageshow", function () { if (busy) free(busy); });
  var leaving = false;
  window.addEventListener("pagehide", function () { leaving = true; }); window.addEventListener("pageshow", function () { leaving = false; });
  var OFFLINE = "No internet connection. What you typed is still here. Check your connection and try again.";
  function offline() {   /* in place of the page's own message ("Server error"), when it has just shown one */
    var x = body.lastElementChild, fresh = toasts && toasts.lastElementChild;
    if (x && x.matches(".popup.error, .popup.danger, .alert-danger")) { var s = x.querySelector("span"); (s || x).textContent = OFFLINE; }
    else { if (fresh && last && Date.now() - last.at < 100) toasts.removeChild(fresh); toast(OFFLINE, "bad"); }
  }
  function writes(method, url) { return String(method || "").toUpperCase() === "POST" && !READS.test(String(url || "").split(/[?#]/)[0].split("/").pop()); }
  if ($ && $.ajax) {
    $(doc).on("ajaxSend", function (e, xhr, o) {
      var it = writes(o.type, o.url) ? begin() : null, make = o.xhr;
      if (!it) return;
      xhr.rindaBusy = it;
      /* ajaxComplete never comes when the page's own handler stops on an error */
      o.xhr = function () {
        var raw = make.apply(this, arguments);
        if (raw && raw.addEventListener) raw.addEventListener("loadend", function () { setTimeout(function () { if (xhr.rindaBusy) { xhr.rindaBusy = null; finish(it); } }, 50); });
        return raw;
      };
    });
    $(doc).on("ajaxError", function (e, xhr, o, why) { if (xhr.rindaBusy && !xhr.status && why !== "abort" && why !== "timeout" && !leaving) offline(); });
    $(doc).on("ajaxComplete", function (e, xhr) { var r = xhr.responseJSON, it = xhr.rindaBusy; xhr.rindaBusy = null; finish(it, xhr.status >= 200 && xhr.status < 300 && !(r && (r.success === false || r.ok === false || r.status === "error"))); });
  }
  if (window.fetch && window.Promise) {
    var plainFetch = window.fetch;
    window.fetch = function (to, o) {
      var it = o && writes(o.method, to && to.url || to) ? begin() : null, went = plainFetch.apply(this, arguments);
      if (it) went.then(function () { finish(it); }, function () { finish(it); });
      return went;
    };
  }
  /* The top bar lies on the welcome band (clear, white) until the band has gone by. */
  (function () {
    var hero = document.querySelector(".main-content .hero"), root = document.documentElement, wait = false;
    if (!hero) return;
    function look() {
      wait = false;
      if (document.body.classList.contains("is-leaving")) return;
      root.classList.toggle("is-scrolled", window.scrollY > 8);
      root.classList.toggle("on-hero", hero.getBoundingClientRect().bottom > 72 && !phone());
    }
    addEventListener("scroll", function () { if (!wait) { wait = true; requestAnimationFrame(look); } }, { passive: true });
    addEventListener("resize", look);
    look();
  })();
  /* The phone's first screen: the dots follow the cards; long lists and notices show their start, the rest is one tap away. */
  (function () {
    var deck = doc.querySelector(".phone-home .deck");
    if (!deck) return;
    var cards = all(".deck-card", deck), dots = all(".phone-home .deck-dots i"), wait = false;
    deck.addEventListener("scroll", function () {
      if (wait) return;
      wait = true;
      requestAnimationFrame(function () {
        wait = false;
        var end = deck.scrollLeft + deck.clientWidth >= deck.scrollWidth - 4, at = end ? cards.length - 1 : 0, best = 1e9;
        if (!end) cards.forEach(function (c, n) { var d = Math.abs(c.offsetLeft - cards[0].offsetLeft - deck.scrollLeft); if (d < best) { best = d; at = n; } });
        dots.forEach(function (d, n) { d.classList.toggle("on", n === at); });
      });
    }, { passive: true });
    function shorten() {
      if (!phone()) return;
      all(".hero ~ .block .rows, .hero ~ .row .block .rows, .hero ~ .row .block > .list-group, .hero ~ .row .block tbody").forEach(function (list) {
        var rows = Array.prototype.slice.call(list.children);
        var table = list.matches("tbody"), keep = table ? 5 : 3;
        if (list.hasAttribute("data-short") || rows.length < keep + 2) return;
        list.setAttribute("data-short", "");
        rows.forEach(function (r, n) { if (n >= keep && !r.classList.contains("is-now") && !/^Now$/m.test((r.querySelector(".badge-success") || r).textContent.trim())) r.classList.add("is-rest"); });
        var left = list.querySelectorAll(".is-rest").length;
        if (!left) return;
        var b = make("button", "rows-more"); b.type = "button"; b.textContent = "Show " + left + " more";
        b.addEventListener("click", function () { var first = list.querySelector(".is-rest"); all(".is-rest", list).forEach(function (r) { r.classList.remove("is-rest"); }); b.remove(); if (first) { if (!first.matches("a,button")) first.tabIndex = -1; first.focus({ preventScroll: true }); } });
        if (table) { var box = list.closest(".table-responsive") || list.closest("table"); box.appendChild(b); if (!box.matches(".table-responsive")) box.insertAdjacentElement("afterend", b); }
        else if (list.matches("ul,ol")) { var li = make("li", "rows-more-in"); li.appendChild(b); list.appendChild(li); } else list.appendChild(b);
      });
      all("#schoolNotices .small").forEach(function (t) {
        if (t.hasAttribute("data-short") || t.scrollHeight <= t.clientHeight + 2) return;
        t.setAttribute("data-short", "");
        var b = make("button", "notice-more"); b.type = "button"; b.textContent = "Read more";
        b.addEventListener("click", function () { t.classList.add("is-open"); b.remove(); });
        t.insertAdjacentElement("afterend", b);
      });
    }
    shorten();
    addEventListener("resize", shorten);
  })();
})();
