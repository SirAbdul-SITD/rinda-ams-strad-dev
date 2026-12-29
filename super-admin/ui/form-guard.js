/* Unsaved work: before a page with a changed form[data-guard] is left, the person is asked. Loaded by the pages that need it
   (form_script('form-guard') in includes/form-tools.php), with "defer", after ui/rinda.js.
   A form that is as it was when the page opened never asks; data-guard="unsaved" is a form that came back with an error.
   data-guard="links" asks only when a link is tapped: for pages that sign out by themselves (student portal). */
(function () {
  "use strict";
  if (window.rindaGuard) return;
  var doc = document, was = new Map(), off = false, timer = 0, sent = null, $ = window.jQuery;
  var ASK = "What you typed on this page is not saved yet. Leave without saving?";
  function state(f) {
    return Array.prototype.filter.call(f.elements, function (e) { /* how, kind: only which boxes to show. Left out, so a hidden field the page adds later is no change */
      return !/^(hidden|submit|button|reset|image|fieldset|output)$/.test(e.type) && !/^(how|kind)$/.test(e.name);
    }).map(function (e) {
      return e.type === "checkbox" || e.type === "radio" ? (e.checked ? "1" : "0") : e.value;
    }).join("\u0001");
  }
  function forms() { return Array.prototype.slice.call(doc.querySelectorAll("form[data-guard]")); }
  function saved(f, s) { was.set(f, s); f.setAttribute("data-guard", ""); }
  function look() { forms().forEach(function (f) { was.set(f, state(f)); }); }
  look();
  /* After Back the browser puts the typed words back once the page has loaded: that is how this page opened. */
  window.addEventListener("load", function () {
    var n = window.performance && performance.getEntriesByType && performance.getEntriesByType("navigation")[0];
    if (n && n.type === "back_forward") setTimeout(look, 0);
  });
  function open(but) {
    return forms().filter(function (f) { return f !== but && was.has(f) && (f.getAttribute("data-guard") === "unsaved" || was.get(f) !== state(f)); });
  }
  /* the answer was "leave", or the form is being saved: the browser need not ask again */
  function leave() { off = true; clearTimeout(timer); timer = setTimeout(function () { off = false; }, 60000); }
  function ok(but) {
    if (!open(but).length) return true;
    if (!window.confirm(ASK)) return false;
    leave();
    return true;
  }
  doc.addEventListener("input", function () { off = false; }, true);
  window.addEventListener("pageshow", function () { off = false; });

  /* Links, also in the phone's bottom bar. Asked here and not only below, because iPhones never ask in "beforeunload".
     On the document, so that a link the page handles itself is left alone and the loading of ui/rinda.js has not started yet. */
  doc.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest("a[href]");
    if (!a || a.target && a.target !== "_self" || a.hasAttribute("download") || a.getAttribute("href").charAt(0) === "#" || a.protocol.indexOf("http") !== 0) return;
    if (a.origin === location.origin && a.pathname === location.pathname && a.search === location.search && a.hash) return;
    if (!ok()) { e.preventDefault(); e.stopPropagation(); }
  });
  window.addEventListener("submit", function (e) {
    var f = e.target, s = sent = was.has(f) ? { form: f, state: state(f) } : null;
    if (s) setTimeout(function () { if (sent === s) sent = null; }, 0);
  }, true);
  doc.addEventListener("submit", function (e) {   /* a form that leaves the page; one the page sends itself is prevented by now */
    var f = e.target, to = e.submitter && e.submitter.getAttribute("formtarget") || f.getAttribute("target");
    if (e.defaultPrevented || to && to !== "_self") return;
    if (!ok(f)) { e.preventDefault(); e.stopPropagation(); return; }
    if (was.has(f)) leave();
  });
  /* A guarded form sent by the page itself: only when the server says it is saved. First in line, because pages load again at once. */
  if ($ && $.ajaxPrefilter) $.ajaxPrefilter(function (o, x, xhr) {
    var s = sent;
    if (!s || String(o.method || o.type).toUpperCase() !== "POST") return;
    sent = null;
    xhr.done(function (r) { if (!(r && (r.success === false || r.ok === false || r.status === "error"))) saved(s.form, s.state); });
  });
  window.addEventListener("beforeunload", function (e) {
    if (off || !open().some(function (f) { return f.getAttribute("data-guard") !== "links"; })) return;
    e.preventDefault(); e.returnValue = "";
  });
  /* for pages that go on by script: if (rindaGuard.ok()) ... */
  window.rindaGuard = { ok: ok };
})();
