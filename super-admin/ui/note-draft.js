/* A lesson note is saved by itself while the teacher types (form #lnForm, server: includes/lesson-note-draft.php).
   What is typed is first kept on this device, then sent; once the server has it the copy on the device goes away.
   Without a connection it stays here and is sent later, also from the other lesson-note pages. Copies carry the mark of the
   account (data-who): somebody else who signs in on this device never gets them. */
(function () {
  "use strict";
  var box = document.getElementById("lnKeep");
  if (!box || window.rindaNote) return;
  window.rindaNote = true;
  var PRE = "rinda-note|", MINE = PRE + box.dataset.who + "|", MONTH = 2592e6, form = document.getElementById("lnForm"), token = box.dataset.token;
  var NAMES = ["subject_id", "term", "week", "topic", "subtopic", "duration", "objectives", "materials", "previous_knowledge", "introduction", "presentation", "evaluation", "conclusion", "assignment"];

  function put(d) { try { localStorage.setItem(MINE + d.key, JSON.stringify(d)); return true; } catch (e) { return false; } }
  function drop(key) { try { localStorage.removeItem(MINE + key); } catch (e) { /* nothing was kept */ } }
  function held() {
    var out = [], i, k, d;
    try {
      for (i = localStorage.length - 1; i >= 0; i--) {
        k = localStorage.key(i);
        if (!k || k.indexOf(PRE) !== 0) continue;
        try { d = JSON.parse(localStorage.getItem(k)); } catch (e) { d = null; }
        if (!d || !(d.at > Date.now() - MONTH)) localStorage.removeItem(k);
        else if (k.indexOf(MINE) === 0) out.push(d);
      }
    } catch (e) { /* not allowed here: the page still works */ }
    return out;
  }
  function body(d) {
    var b = new FormData();
    b.append("csrf_token", token); b.append("me", box.dataset.who); b.append("draft_key", d.key);
    ["tab", "seq", "ver", "was", "id"].forEach(function (k) { b.append(k, d[k]); });
    NAMES.forEach(function (k) { b.append(k, d.f[k] || ""); });
    if (d.lib) b.append("library_id", d.lib);   /* the ready-made note it began with */
    return b;
  }
  /* done(answer): {ok: true, ..}, {ok: false, error}, {out: true} signed out, {lost: true} no connection (heard: the server is there, but could not keep it) */
  function send(d, done, again) {
    var stop = window.AbortController ? new AbortController() : null, t = setTimeout(function () { if (stop) stop.abort(); }, 20000);
    fetch(box.dataset.url, { method: "POST", body: body(d), credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" }, signal: stop ? stop.signal : undefined })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (a) {
          if (r.status === 401) return { out: true };
          return a && ("ok" in a) ? a : { lost: true, heard: true };
        });
      })
      .catch(function () { return { lost: true }; })
      .then(function (a) {
        clearTimeout(t);
        if (a.token && !again) {
          token = a.token;
          Array.prototype.forEach.call(document.querySelectorAll('input[name="csrf_token"]'), function (i) { i.value = token; });
          return send(d, done, true);
        }
        if (a.wait || a.token) a = { lost: true, heard: true };
        done(a);
      });
    return stop;
  }

  /* ---- text of other pages that never reached the server ---- */
  function flush() {
    var now = Date.now(), list = held().filter(function (d) { return d.key !== (cur && cur.key) && (d.left || now - d.at > 9e4); }), n = 0;
    (function next() {
      var d = list.shift();
      if (!d) {
        if (!n) return;
        if (!form && document.getElementById("lnList") && !document.querySelector(".main-content .alert")) return location.reload();   /* it stands under "Not finished" now */
        if (window.rindaToast) rindaToast("What you typed before is saved now. Find it under My lesson notes, Not finished.", "ok");
        return;
      }
      send(d, function (a) {
        if (a.ok) { drop(d.key); if (a.how !== "gone") n++; }
        if (!a.lost && !a.out) next();
      });
    })();
  }
  window.addEventListener("online", function () { if (cur) go(); setTimeout(flush, 1500); });
  setInterval(flush, 1e5);

  /* ---- the open form ---- */
  var cur = null, tab = "", seq = 0, last = "", busy = null, timer = 0, first = 0, wait = 5000, bad = "", sign = document.getElementById("lnSign"), leaving = false;
  function box1(n) { return form.elements[n]; }
  function read() { var f = {}; NAMES.forEach(function (k) { f[k] = box1(k).value.replace(/\r\n?/g, "\n"); }); return f; }
  function any(f) { return NAMES.slice(3).some(function (k) { return f[k].trim() !== ""; }); }
  function pack(left) { return { at: Date.now(), left: left ? 1 : 0, key: cur.key, tab: tab, seq: seq + 1, ver: cur.ver, was: cur.was, id: cur.id, lib: (box1("library_id") || {}).value || "", f: read() }; }
  function say(cls, big, small) {
    var c = "ln-sign" + (cls ? " is-" + cls : "");
    if (sign.className !== c) sign.className = c;
    if (sign.children[0].textContent !== big) sign.children[0].textContent = big;
    if (small !== undefined && sign.children[1].textContent !== small) sign.children[1].textContent = small;
  }
  function guard(on) { if (on) form.setAttribute("data-guard", "unsaved"); else form.removeAttribute("data-guard"); }
  function dirty() { return JSON.stringify(read()) !== last; }
  function changed() {
    if (!dirty()) return;
    var kept = put(pack());
    guard(!kept || bad);
    if (!bad) say("", "Saving…");
    if (busy) return;
    first = first || Date.now();
    clearTimeout(timer);
    timer = setTimeout(go, bad === "lost" || bad === "wait" ? wait : Math.max(200, Math.min(1500, 7000 - (Date.now() - first))));
  }
  var OWN = "As your own draft. The school sees it only when you submit it.";
  function go() {
    clearTimeout(timer); first = 0;
    if (busy || leaving) return;
    if (!dirty()) { if (bad) { bad = ""; guard(false); say("ok", cur.ver ? "Saved" : "Nothing to save", OWN); drop(cur.key); } return; }
    var d = pack(), text = JSON.stringify(d.f);
    if (!cur.id && !cur.ver && !any(d.f)) { say("", "What you type is saved by itself", OWN); drop(cur.key); guard(false); return; }
    var kept = put(d);
    seq = d.seq;
    if (!bad) say("", "Saving…");
    busy = send(d, function (a) {
      busy = null;
      if (leaving) return;
      if (a.ok) {
        bad = ""; wait = 5000; last = text;
        if (a.key !== cur.key) { drop(cur.key); cur.key = box1("draft_key").value = a.key; }
        cur.ver = a.ver; cur.was = a.was; box1("ver").value = a.ver; box1("was").value = a.was;
        if (a.note_id && /^(draft|returned)$/.test(a.status)) { cur.id = String(a.note_id); box1("id").value = cur.id; }
        if (window.history && history.replaceState) history.replaceState(history.state, "", location.pathname + (cur.id ? "?edit=" + cur.id : "?new=1") + "&draft=" + cur.key);
        if (dirty()) { put(pack()); changed(); } else { drop(cur.key); guard(false); }
        var shut = a.status === "approved" && cur.id ? "This note is approved by now and stays as it is. " : a.status === "submitted" && cur.id ? "This note is waiting for approval and stays as it is. " : "";
        if (a.how === "apart") apart = "This note is also open in another window. What you type here is kept by itself; nothing is replaced.";
        if (!dirty()) say(shut || apart ? "bad" : "ok", "Saved at " + a.at, shut || apart || OWN);
        return;
      }
      if (a.out) { bad = "out"; guard(!kept); say("bad", "You are signed out", kept ? "What you typed is kept on this device. Sign in again in a new window, then come back here." : "Copy your text before you leave this page."); later(15000); return; }
      if (a.error) { bad = "no"; guard(true); say("bad", "Not saved", a.error); return; }
      bad = a.heard ? "wait" : "lost"; guard(true);   /* "wait": the Save buttons still work */
      if (a.heard) say("bad", "Not saved by itself", kept ? "What you type is kept on this device for now. Press Save draft." : "Press Save draft before you leave this page.");
      else say("bad", "No connection", kept ? "What you type is kept on this device and sent when you are back online." : "This device cannot keep it. Leave this page open until you are back online.");
      later(wait); wait = Math.min(60000, wait * 2);
    });
  }
  var apart = "";
  function later(ms) { clearTimeout(timer); timer = setTimeout(go, ms); }

  if (form && sign) {
    var was = document.getElementById("lnOpened").dataset, mine;
    cur = { key: box1("draft_key").value, ver: +box1("ver").value, was: box1("was").value, id: box1("id").value };
    var a16 = new Uint8Array(8); (window.crypto || window.msCrypto).getRandomValues(a16);
    tab = Array.prototype.map.call(a16, function (n) { return ("0" + n.toString(16)).slice(-2); }).join("");
    box1("tab").value = tab;
    last = JSON.stringify(read());
    if (was.at) { say("ok", "Saved " + was.at, OWN); guard(false); }
    /* newer text of this very draft is still on the device (the phone went off, or there was no connection) */
    mine = held().filter(function (d) { return d.key === cur.key; })[0];
    if (mine) {
      if (JSON.stringify(mine.f) !== last && (mine.tab === was.tab ? mine.seq > +was.seq : mine.ver === cur.ver)) {
        NAMES.forEach(function (k) { box1(k).value = mine.f[k]; });
        if (mine.lib && box1("library_id")) box1("library_id").value = mine.lib;
        changed();
        if (window.rindaToast) rindaToast("What you typed before is back.", "ok");
      } else drop(cur.key);
    }
    form.addEventListener("input", changed);
    form.addEventListener("change", changed);
    form.addEventListener("submit", function (e) {
      if (bad === "lost" || navigator.onLine === false) {
        e.preventDefault();
        put(pack());
        if (window.rindaToast) rindaToast("No connection yet. What you typed is kept on this device. Press Save again when you are online.", "bad"); else alert("No connection yet. What you typed is kept on this device.");
        bad = "lost"; go();
        return;
      }
      leaving = true;
      clearTimeout(timer);
      if (busy) busy.abort();
      put(pack(true));
      box1("seq").value = seq + 1;
    });
    window.addEventListener("pageshow", function (e) { if (e.persisted) { leaving = false; seq++; } });
    window.addEventListener("pagehide", function () {
      if (leaving || !dirty()) return;
      var d = pack(true);
      if (!cur.id && !cur.ver && !any(d.f)) return;
      put(d);
      try { fetch(box.dataset.url, { method: "POST", body: body(d), credentials: "same-origin", keepalive: true, headers: { "X-Requested-With": "XMLHttpRequest" } }).catch(function () { }); } catch (e) { /* too long for this: it is on the device */ }
    });
  }
  flush();
})();
