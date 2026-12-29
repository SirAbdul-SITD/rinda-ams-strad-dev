/* One window for every "Are you sure?". Loaded by every page, with "defer" (includes/ui.php).

   rindaAsk("Delete the notice \"Sports day\"? Parents no longer see it.").then(function (yes) { if (yes) ... });
   rindaAsk({ title: "Delete \"Sports day\"?", text: "Parents no longer see it.", yes: "Delete", bad: true })
   rindaAsk({ title: "New name", input: "Junior", yes: "Save" }).then(function (typed) { if (typed !== null) ... });

   confirm() needs no change: onsubmit="return confirm(...)", if (!confirm(...)) return; and the like. The browser's confirm()
   stops the page until it is answered and a window of our own cannot, so the first press ends at the question, and after "yes"
   the same press is done once more, now with the answer. After "no" nothing at all happens
   (a page that has something to put back then: confirm(text, { tellNo: true })). Two questions in a row work too.
   What cannot be done again (an answer of the server, a timer) still gets the browser's own box: use rindaAsk there.
   A form, link or button with data-confirm="question" asks without any script of the page.
   data-ask-yes, data-ask-title and data-ask-no on the form, link or button choose other words than those read from the question. */
(function () {
  "use strict";
  var doc = document, plain = window.confirm, D = window.HTMLDialogElement;
  if (window.rindaAsk && window.rindaAsk.own || !D || !D.prototype.showModal || !window.Promise || !Element.prototype.closest) return;
  var HOLD = { name: "RindaHold", message: "waiting for the answer", rindaHold: true };
  var told = null, open = null, last = Promise.resolve();

  /* ---------- the words ---------- */
  var VERBS = [ /* how the question starts, the words on the button, 1 = red */
    [/^(permanently )?delete\b/i, "Delete", 1], [/^remove\b/i, "Remove", 1], [/^clear\b/i, "Clear", 1], [/^(discard|throw away)\b/i, "Throw away", 1],
    [/^cancel\b/i, "Yes, cancel", 1], [/^undo\b/i, "Undo", 1], [/^retire\b/i, "Retire", 1], [/^disable\b/i, "Disable", 1], [/^turn\b.* off\b/i, "Turn off", 1], [/^turn\b.* on\b/i, "Turn on", 0],
    [/^take\b.* back\?/i, "Take back", 1], [/^take\b.* off\b/i, "Take off", 1], [/^take\b.* away\b/i, "Take away", 1], [/^take\b.* out\b/i, "Take out", 1],
    [/^put\b.* back\b/i, "Put back", 0], [/^replace\b/i, "Replace", 1], [/^reset\b/i, "Reset", 1], [/^withdraw\b/i, "Withdraw", 1], [/^(decline|reject|unlink|void|stop|hide|leave|close|archive)\b/i, "", 1],
    [/^overwrite\b/i, "Overwrite", 1], [/^log ?out|^sign out/i, "Sign out", 1], [/^give a new pin\b/i, "Give a new PIN", 0], [/^check\b.* out\b/i, "Check out", 0], [/^go back to\b/i, "Yes, go back", 1],
    [/^mark\b.* settled\b/i, "Mark settled", 0], [/^hand in\b/i, "Hand in", 0], [/^send\b.* again\b/i, "Send again", 0],
    [/^(send|schedule|email|move|copy|publish|release|record|enroll?|approve|accept|grant|admit|add|save|restore|reopen|run|start|finish|submit|change|create|pay|tell|join|end|use|give|bring|make|open|share|set)\b/i, "", 0]
  ];
  var NAMES = /(^|\s)(Mr|Mrs|Ms|Dr|Prof|No|St|Alh|Mal|Engr|Rev|C\.A|vs)\.$/;
  function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
  /* "Some text. Delete "Sports day"? More text." becomes the question as the heading and the rest below it */
  function read(msg) {
    var s = String(msg == null ? "" : msg).trim(), end = -1, from = 0, m, i, inside = 0;
    for (i = 0; i < s.length; i++) {
      var c = s.charAt(i), next = s.charAt(i + 1);
      if (c === '"') inside = !inside; else if (c === "\u201c") inside = 1; else if (c === "\u201d") inside = 0;
      if (c === "?" && !inside && (!next || /\s/.test(next))) { end = i; break; }
    }
    if (end < 0) return { title: s.length <= 60 && s.indexOf("\n") < 0 ? s : "Please check", text: s.length <= 60 && s.indexOf("\n") < 0 ? "" : s, yes: "Yes, go on", bad: false };
    var re = /[.!?]["\u201d')]*\s+|\n+/g;
    while ((m = re.exec(s)) && m.index + m[0].length <= end) if (/\n/.test(m[0]) || !NAMES.test(s.slice(0, m.index + 1)) && !/^[a-z]/.test(s.slice(m.index + m[0].length))) from = m.index + m[0].length;
    var q = s.slice(from, end + 1), rest = (s.slice(0, from).trim() + "\n" + s.slice(end + 1).trim()).trim();
    q = cap(q.replace(/^are you sure (that )?you want to /i, ""));
    var v = VERBS.filter(function (x) { return x[0].test(q); })[0];
    var out = { title: q, text: rest, yes: v ? v[1] || cap(q.split(/[\s?]/)[0].toLowerCase()) : /anyway/i.test(q) ? "Yes, go on" : "Yes", bad: !!(v && v[2]) };
    if (/^cancel\b/i.test(q)) out.no = "Go back";
    /* a long question reads better as text */
    if (q.length > 140) { out.text = s; out.title = v ? out.yes.replace(/^Yes, /, "").replace(/^./, function (c) { return c.toUpperCase(); }) + "?" : "Please check"; }
    return out;
  }

  /* ---------- the window ---------- */
  function style() {
    if (doc.getElementById("rask-css")) return;
    var s = doc.createElement("style");
    s.id = "rask-css";
    s.textContent = ".rask{position:fixed;inset:0;margin:auto;width:min(27rem,calc(100vw - 2rem));max-width:none;max-height:calc(100dvh - 2rem);padding:0;border:1px solid var(--border,#e4e5e9);border-radius:var(--r-lg,16px);background:var(--surface,#fff);color:var(--text,#16181e);box-shadow:0 24px 48px -16px rgba(0,0,0,.4);font-size:1rem;line-height:1.5;text-align:left;overflow:hidden}"
      + ".rask[open]{display:flex;flex-direction:column}.rask::backdrop{background:var(--scrim,rgba(10,12,16,.45))}"
      + ".rask-in{padding:1.5rem 1.5rem .5rem;overflow:auto;overscroll-behavior:contain}"
      + ".rask h2{margin:0;font-size:1.1875rem;line-height:1.35;font-weight:600;color:inherit;overflow-wrap:anywhere}"
      + ".rask p{margin:.625rem 0 0;color:var(--text-2,#4f535b);white-space:pre-line;overflow-wrap:anywhere}"
      + ".rask input{display:block;width:100%;min-height:44px;margin:1rem 0 .25rem;padding:.5rem .75rem;border:1px solid var(--control,#8a8e95);border-radius:var(--r-md,8px);background:var(--surface,#fff);color:inherit;font:inherit}"
      + ".rask-do{display:flex;justify-content:flex-end;gap:.75rem;padding:1rem 1.5rem 1.5rem}"
      + ".rask-do button{min-height:44px;min-width:6rem;margin:0;padding:.5rem 1.125rem;border:1px solid var(--border-2,#d3d5da);border-radius:var(--r-md,8px);background:var(--surface,#fff);color:var(--text,#16181e);font:inherit;font-weight:600;cursor:pointer;overflow-wrap:anywhere}"
      + ".rask-do button:hover{background:var(--surface-2,#f5f6f8)}"
      + ".rask-do .rask-yes{border-color:transparent;background:var(--accent,#2456d3);color:var(--on-accent,#fff)}.rask-do .rask-yes:hover{background:var(--accent,#2456d3);filter:brightness(.92)}"
      + ".rask-do .is-bad,.rask-do .is-bad:hover{background:#c92f33;color:#fff}"
      + ".rask button:focus-visible,.rask input:focus-visible{outline:3px solid var(--accent-text,var(--accent,#2456d3));outline-offset:2px}"
      + ".rask-hold{position:fixed;inset:0;z-index:2147483647}"
      + "@media (max-width:480px){.rask-do{gap:.625rem}.rask-do button{flex:1 1 0;min-width:0;padding-left:.5rem;padding-right:.5rem}}"
      + "@media (prefers-reduced-motion:no-preference){.rask[open]{animation:rask .14s ease-out}@keyframes rask{from{opacity:0;transform:translateY(8px)}}}"
      + "@media print{.rask{display:none!important}}";
    doc.head.appendChild(s);
  }
  function el(tag, cls, text) { var x = doc.createElement(tag); if (cls) x.className = cls; if (text) x.textContent = text; return x; }
  function show(o) {
    return new Promise(function (done) {
      style();
      if (window.jQuery) window.jQuery(doc).trigger("click.bs.dropdown.data-api"); /* the menu that was pressed closes, as usual */
      var d = el("dialog", "rask"), body = el("div", "rask-in"), h = el("h2", "", o.title), row = el("div", "rask-do"), box = null, at = Date.now(), given = false;
      var no = el("button", "rask-no", o.no || "Cancel"), yes = el("button", "rask-yes" + (o.bad ? " is-bad" : ""), o.yes || "Yes");
      no.type = yes.type = "button";
      h.id = "raskTitle"; body.appendChild(h);
      d.setAttribute("role", "alertdialog"); d.setAttribute("aria-modal", "true"); d.setAttribute("aria-labelledby", "raskTitle");
      if (o.text) { var p = el("p", "", o.text); p.id = "raskText"; body.appendChild(p); d.setAttribute("aria-describedby", "raskText"); }
      if (o.input != null) { box = el("input"); box.type = "text"; box.value = o.input; box.maxLength = o.max || 255; box.setAttribute("aria-labelledby", "raskTitle"); box.setAttribute("autocomplete", "off"); body.appendChild(box); }
      row.appendChild(no); row.appendChild(yes); d.appendChild(body); d.appendChild(row);
      /* only the first answer counts; for a moment nothing below can be pressed, so the second press of a double click hits nothing */
      function answer(v) {
        if (given) return;
        given = true; open = null;
        var hold = el("div", "rask-hold");
        doc.body.appendChild(hold); setTimeout(function () { hold.remove(); }, 400);
        d.close(); d.remove();
        done(o.input != null ? (v ? box.value : null) : v);
      }
      no.addEventListener("click", function () { answer(false); });
      /* the second press of the double click that opened this window is not an answer */
      yes.addEventListener("click", function () { if (Date.now() - at > 350) answer(true); });
      if (box) box.addEventListener("keydown", function (e) { if (e.key === "Enter" && !e.isComposing) { e.preventDefault(); if (Date.now() - at > 350) answer(true); } });
      d.addEventListener("cancel", function (e) { e.preventDefault(); answer(false); });
      d.addEventListener("close", function () { answer(false); });
      d.addEventListener("click", function (e) { if (e.target === d && Date.now() - at > 350) answer(false); }); /* beside the window */
      /* what is pressed in here is nobody else's: a pop-up or menu behind it stays as it is */
      ["click", "mousedown", "keydown", "keyup", "focusin", "touchstart"].forEach(function (t) { d.addEventListener(t, function (e) { e.stopPropagation(); }, { passive: true }); });
      doc.body.appendChild(d);
      open = d;
      d.showModal();
      if (body.scrollHeight > body.clientHeight + 1) body.tabIndex = 0; /* a long text can be read with the keyboard too */
      if (box) { box.focus(); box.select(); } else no.focus();
    });
  }
  function ask(what, more) {
    var o = {}, k, w = typeof what === "string" ? read(what) : what || {}, r = typeof what !== "string" && what && !what.title ? read(what.text) : null;
    for (k in r) o[k] = r[k];
    for (k in w) if (!r || k !== "text") o[k] = w[k];
    for (k in more) if (more[k] != null) o[k] = more[k];
    if (!o.yes) { r = read(o.title); o.yes = r.yes; if (o.bad == null) o.bad = r.bad; }
    var mine = last.then(function () { return show(o); });
    last = mine.then(function () { }, function () { });
    return mine;
  }
  ask.own = true;
  window.rindaAsk = ask;

  /* ---------- confirm() in a press or a sending form ---------- */
  function words(e) {
    var b = e.type === "submit" ? e.submitter : e.target.closest("a, button, input"), f = e.type === "submit" ? e.target : null, o = {};
    ["title", "yes", "no"].forEach(function (k) { var a = "data-ask-" + k; o[k] = b && b.getAttribute(a) || f && f.getAttribute(a) || null; });
    return o;
  }
  function again(e, said) {
    var t = e.target, b = e.submitter || null;
    if (!t.isConnected) return;
    told = said;
    try {
      if (e.type === "submit") {
        if (b && (!b.isConnected || b.form !== t || b.disabled)) b = null;
        if (t.requestSubmit) { if (b) t.requestSubmit(b); else t.requestSubmit(); }
        else if (b) b.click();
        else { b = el("button"); b.type = "submit"; b.hidden = true; t.appendChild(b); b.click(); b.remove(); }
      } else if (e.type === "click") {
        t.dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true, composed: true, view: window, detail: 1, ctrlKey: e.ctrlKey, metaKey: e.metaKey, shiftKey: e.shiftKey, altKey: e.altKey }));
      } else t.dispatchEvent(new Event(e.type, { bubbles: true }));
    } finally { told = null; }
  }
  window.confirm = function (text, more) {
    text = String(text === undefined ? "" : text);
    if (told && Object.prototype.hasOwnProperty.call(told, text)) return told[text];
    var e = window.event;
    if (!e || !/^(click|submit|change)$/.test(e.type) || !e.eventPhase || !e.target || e.target.nodeType !== 1 || !doc.body) return plain.call(window, text);
    var said = {}, k;
    for (k in told) said[k] = told[k];
    e.preventDefault(); e.stopImmediatePropagation();
    if (!open) {
      ask(text, words(e)).then(function (yes) {
        said[text] = yes;
        /* "no" to a changed box or list is told to the page, which puts the old choice back; "no" to a press ends there,
           except with confirm(text, { tellNo: true }) */
        if (yes || e.type === "change" || more && more.tellNo) again(e, said);
      });
    }
    throw HOLD;
  };
  /* the press that stopped at its question is no mistake of the page */
  window.addEventListener("error", function (e) { if (e.error === HOLD) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
  window.addEventListener("unhandledrejection", function (e) { if (e.reason === HOLD) { e.preventDefault(); e.stopImmediatePropagation(); } });

  /* ---------- data-confirm ---------- */
  function gate(e) {
    var x = e.type === "submit" ? e.target : e.target.closest && e.target.closest("[data-confirm]"), q = x && x.getAttribute && x.getAttribute("data-confirm");
    if (!q || e.type === "click" && x.tagName === "FORM" || x.disabled) return;
    if (!window.confirm(q)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }
  doc.addEventListener("click", gate, true);
  doc.addEventListener("submit", gate, true);

  /* ---------- the older pop-ups that only ask ----------
     A Bootstrap pop-up without anything to fill in, with a button .confirm-remove (or #force_assign, #link_button, or the one named in
     data-ask-modal="..."), shows as this window; "yes" presses that button. */
  var $ = window.jQuery;
  if ($) $(doc).on("show.bs.modal", ".modal", function (e) {
    var m = this, find = m.getAttribute("data-ask-modal") || ".confirm-remove, #force_assign, #link_button", b = m.querySelector(find);
    if (e.target !== m || !b || m.querySelector("input:not([type=hidden]), select, textarea")) return;
    e.preventDefault();
    var bs = $(m).data("bs.modal"); if (bs) bs._isTransitioning = false; /* else Bootstrap ignores the next press */
    var t = m.querySelector(".modal-title"), title = t ? t.textContent.trim() : "", text = m.querySelector(".modal-body").textContent.replace(/[ \t\r\n]+/g, " ").trim();
    var o = read(text);
    if (title && !/^(confirm|confirmation|warning)\b/i.test(title)) o = { title: title, text: text, bad: o.bad };
    o.yes = b.textContent.trim() || o.yes;
    if (b.classList.contains("btn-danger")) o.bad = true;
    ask(o).then(function (yes) { if (yes && b.isConnected) b.click(); });
  });
})();
