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
    if (!items.length) { var none = make("div", "pal-none"); none.textContent = waiting ? "Searching…" : "Nothing matches that. Try a name, an admission number or a page."; list.appendChild(none); }
    at = 0; mark(0);
  }
  function mark(i, mouse) {
    if (!items.length) { input.removeAttribute("aria-activedescendant"); return; }
    at = (i + items.length) % items.length;
    items.forEach(function (a, k) { a.classList.toggle("on", k === at); a.setAttribute("aria-selected", k === at ? "true" : "false"); });
    input.setAttribute("aria-activedescendant", items[at].id);
    if (!mouse) items[at].scrollIntoView({ block: "nearest" });
  }
  doc.addEventListener("click", function (e) { if (e.target.closest && e.target.closest("[data-palette]")) { e.preventDefault(); openPalette(); } });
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
    // a "Students" column that only counts them is not a name
    var counts = function (i) { var r = body0, n = 0; for (var k = 0; k < r.length && k < 5; k++) { var c = r[k].cells; if (c.length === h.length && !/^\s*\d*\s*$/.test(c[i].textContent)) n++; } return !n; };
    h.forEach(function (t, i) { if (title < 0 && WHO.test(t) && !INDEX.test(t) && !counts(i)) title = i; });
    h.forEach(function (t, i) { if (title < 0 && TITLE.test(t) && !INDEX.test(t)) title = i; });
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
  function openRow(tr, open) {
    var from = tr.offsetHeight;
    tr.classList.toggle("is-open", open); tr.setAttribute("aria-expanded", open ? "true" : "false");
    if (!tr.animate || window.matchMedia("(prefers-reduced-motion:reduce)").matches) return;
    var to = tr.offsetHeight; tr.style.overflow = "hidden";
    var a = tr.animate([{ height: from + "px" }, { height: to + "px" }], { duration: 200, easing: "ease-out" });
    a.onfinish = a.oncancel = function () { tr.style.overflow = ""; };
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
  function dressFilters() { all(".dataTables_filter input").forEach(function (i) { if (!i.placeholder) { i.placeholder = "Search this list"; i.setAttribute("aria-label", "Search this list"); } }); }
  dressFilters();
  if ($) {
    $(doc).on("init.dt", function () { dressFilters(); stackAll(doc); });
    $(doc).on("ajaxComplete", function () { setTimeout(function () { stackAll(doc); }, 0); });
    $(doc).on("shown.bs.modal", function (e) { stackAll(e.target); });
  }
  all(".more-horizontal").forEach(function (b) { if (!b.getAttribute("aria-label")) b.setAttribute("aria-label", "Actions"); });

  /* A list that is wider than its card scrolls sideways inside it. Menus in such a list are placed
     on the screen itself (position: fixed), so the scrolling box cannot cut them off. */
  function widen() {
    all(".main-content table").forEach(function (t) {
      var box = t.parentElement;
      if (!box || t.closest(".modal, .fc") || box.classList.contains("table-responsive")) return;
      box.classList.remove("is-wide");
      if (t.offsetWidth && t.scrollWidth > box.clientWidth + 1) { box.style.setProperty("--wide-pad", getComputedStyle(box).paddingRight); box.classList.add("is-wide"); }
      more(box);
    });
  }
  function more(box) { box.classList.toggle("has-more", box.classList.contains("is-wide") && box.scrollLeft + box.clientWidth < box.scrollWidth - 8); }
  doc.addEventListener("scroll", function (e) { if (e.target.classList && e.target.classList.contains("is-wide")) more(e.target); }, { capture: true, passive: true });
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
    function end() { clearTimeout(id); if (t.parentNode) t.parentNode.removeChild(t); }
    t.querySelector("button").addEventListener("click", end);
    t.addEventListener("mouseenter", function () { clearTimeout(id); }); t.addEventListener("mouseleave", function () { id = setTimeout(end, 2500); });
    last = { msg: msg, bad: bad, at: Date.now() };
    return t;
  }
  window.rindaToast = toast;
  window.alert = function (m) { toast(m); };
  window.addEventListener("pagehide", function () { if (last && Date.now() - last.at < 1500) try { sessionStorage.setItem("rinda-toast", JSON.stringify(last)); } catch (e) { /* not kept */ } });
  try { var kept = JSON.parse(sessionStorage.getItem("rinda-toast") || "null"); sessionStorage.removeItem("rinda-toast"); if (kept && Date.now() - kept.at < 20000) toast(kept.msg, kept.bad ? "bad" : "ok"); } catch (e) { /* nothing kept */ }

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
    var i = tab.querySelector(".tabbar-ico").getBoundingClientRect(), b = tabbar.getBoundingClientRect();
    if (!i.width) return;   /* no tab bar on a computer */
    if (!pill) { pill = make("span", "tabbar-pill"); pill.setAttribute("aria-hidden", "true"); tabbar.insertBefore(pill, tabbar.firstChild); tabbar.classList.add("has-pill"); glide = false; }
    pill.classList.toggle("is-still", !glide);
    /* measured from the bar's corner; the icon may be a little smaller while the finger is on it */
    pill.style.transform = "translate(" + Math.round(i.left + i.width / 2 - b.left - 28) + "px," + Math.round(i.top + i.height / 2 - b.top - 15) + "px)";
    if (!glide) { void pill.offsetWidth; pill.classList.remove("is-still"); }
  }
  placePill(tabOn);
  window.addEventListener("resize", function () { placePill(tabs.filter(function (t) { return t.classList.contains("active"); })[0]); });

  function lightTab(tab) {
    tabs.forEach(function (t) { t.classList.toggle("active", t === tab); });
    placePill(tab, true);
  }
  function tabFor(a) { return tabs.filter(function (t) { return t.href && t.pathname === a.pathname; })[0]; }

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
    root.classList.toggle("on-hero", !!skel.querySelector(".hero")); root.classList.remove("is-scrolled");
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
    if (t) lightTab(t);
    if (m) { going.menu = all(".rnav-link.active", nav); going.menu.forEach(function (x) { x.classList.remove("active"); }); m.classList.add("active"); }
    window.addEventListener("beforeunload", asked);
    going.show = setTimeout(showSkeleton, 200);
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
      root.classList.toggle("on-hero", hero.getBoundingClientRect().bottom > 72);
    }
    addEventListener("scroll", function () { if (!wait) { wait = true; requestAnimationFrame(look); } }, { passive: true });
    addEventListener("resize", look);
    look();
  })();
})();
