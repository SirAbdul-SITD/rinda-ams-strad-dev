/* Handing in homework (includes/homework-work.php), in the student and the parent portal. Loaded with "defer" after ui/form-guard.js and ui/file-check.js.
   .hwp               the photo boxes: up to 6 photos, made smaller here, moved up and down or taken away before they are sent
   form[data-draft]   a typed answer is saved as a draft while the pupil types. What the server does not have yet is kept in this browser
                      under the pupil's own number, so another person who signs in here never sees it; it is forgotten once it is saved. */
(function () {
  "use strict";
  var doc = document, all = function (s, el) { return Array.prototype.slice.call((el || doc).querySelectorAll(s)); };
  function make(tag, cls, text) { var e = doc.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function icon(name) { var i = make("i", "fe fe-" + name); i.setAttribute("aria-hidden", "true"); return i; }

  /* ---------- photos ---------- */
  function photos(box) {
    var form = box.closest("form"), list = box.querySelector(".hwp-list"), said = box.querySelector(".hwp-said"), none = said.textContent, order = box.querySelector("[name=order]"),
      main = box.querySelector("[name='photos[]']"), camera = box.querySelector(".hwp-camera"), most = +box.dataset.photos, max = +box.dataset.max, allMax = +box.dataset.all,
      items = [], busy = 0, queue = Promise.resolve(), can = false;
    try { var t = new DataTransfer(); t.items.add(new File(["x"], "x.txt")); can = t.files.length === 1; } catch (e) { /* an old browser: the plain box for several files still works */ }
    function say(text, bad) { said.textContent = text || none; said.classList.toggle("is-bad", !!bad); }
    if (!can) {
      list.textContent = "";
      main.classList.remove("sr-only");
      return { ok: function () { if (main.files && main.files.length) return true; say("Choose a photo or a file first.", true); return false; }, busy: function () { return false; }, changed: function () { return !!main.value; } };
    }
    var pick = main.cloneNode(); /* people use this one; the box with the name only holds what is sent */
    pick.removeAttribute("name");
    main.parentNode.insertBefore(pick, main);
    main.hidden = true; main.tabIndex = -1; main.value = "";
    box.appendChild(main);
    if (window.matchMedia("(pointer:coarse)").matches) camera.hidden = false;

    all("li", list).forEach(function (li) { items.push({ key: li.dataset.key, src: li.dataset.src, name: li.dataset.name, photo: true, size: 0 }); });
    var was = items.map(function (i) { return i.key; }).join();

    function put() {
      var t = new DataTransfer(), n = 0;
      order.value = items.map(function (i) { if (i.key) return i.key; t.items.add(i.file); return "n" + n++; }).join();
      main.files = t.files;
      form.dispatchEvent(new CustomEvent("hwp", { bubbles: true }));
    }
    function total() { return items.reduce(function (n, i) { return n + (i.file ? i.file.size : 0); }, 0); }
    function button(name, label, i, off) {
      var b = make("button"); b.type = "button"; b.appendChild(icon(name)); b.setAttribute("aria-label", label); b.disabled = off;
      b.addEventListener("click", function () {
        if (name === "x") {
          if (items[i].file) URL.revokeObjectURL(items[i].src);
          items.splice(i, 1);
          draw(); say(items.length ? (items.length > 1 ? items.length + " photos." : "1 photo.") : ""); pick.focus({ preventScroll: true });
          return;
        }
        var to = i + (name === "arrow-up" ? -1 : 1), x = items.splice(i, 1)[0];
        items.splice(to, 0, x);
        draw(); say("Photo " + (i + 1) + " is now photo " + (to + 1) + ".");
        var again = list.children[to].querySelectorAll("button"), same = again[name === "arrow-up" ? 0 : 1];
        (same.disabled ? again[name === "arrow-up" ? 1 : 0] : same).focus({ preventScroll: true });
      });
      return b;
    }
    function draw() {
      list.textContent = "";
      items.forEach(function (it, i) {
        var li = make("li"), n = "photo " + (i + 1), name = make("span", "hwp-name", it.photo ? "Photo " + (i + 1) : it.name), pic;
        if (it.photo) {
          pic = make("a"); pic.href = it.src; pic.target = "_blank"; pic.rel = "noopener"; pic.setAttribute("aria-label", "Look at " + n);
          var img = new Image(); img.alt = ""; img.onerror = function () { pic.textContent = ""; pic.appendChild(icon("image")); }; img.src = it.src; pic.appendChild(img);
        } else { pic = make("span", "hwp-doc"); pic.appendChild(icon("file-text")); }
        name.appendChild(make("small", "", it.file ? rindaFile.words(it.file.size) : "Handed in"));
        li.appendChild(pic); li.appendChild(name);
        if (items.length > 1) { li.appendChild(button("arrow-up", "Move " + n + " up", i, i === 0)); li.appendChild(button("arrow-down", "Move " + n + " down", i, i === items.length - 1)); }
        li.appendChild(button("x", "Take away " + (it.photo ? n : it.name), i, false));
        list.appendChild(li);
      });
      camera.querySelector("span").textContent = items.length ? "Take another" : "Take a photo";
      camera.classList.toggle("disabled", items.length >= most);
      put();
    }
    function add(file) {
      var photo = /^image\//.test(file.type) || /\.(hei[cf]|avif)$/i.test(file.name);
      if (!photo && items.length) return say("A document is handed in alone. Take the " + (items[0].photo ? "photos" : "other file") + " away first.", true);
      if (photo && items.length && !items[0].photo) return say("Photos and a document cannot go together. Take the document away first.", true);
      if (items.length >= most) return say("Up to " + most + " photos. The others were left out.", true);
      say("Getting it ready…");
      return (photo ? rindaFile.shrink(file, allMax ? Math.min(max, Math.floor(allMax / most)) : max) : Promise.resolve(file)).then(function (f) {
        var why = rindaFile.problem(f, max, box.dataset.most);
        if (!why && allMax && total() + f.size > allMax) why = "Together this is too much to send at once (the limit is " + rindaFile.words(allMax) + "). Take a photo away, or send fewer.";
        if (why) return say(why, true);
        items.push({ file: f, src: photo ? URL.createObjectURL(f) : "", name: f.name, photo: photo });
        draw(); say(photo ? items.length + (items.length > 1 ? " photos" : " photo") + " ready." + (items.length < most ? " You can add " + (most - items.length) + " more." : "") : "Ready: " + f.name + " (" + rindaFile.words(f.size) + ").");
      });
    }
    [pick, camera.querySelector("input")].forEach(function (input) {
      input.addEventListener("change", function () {
        var files = Array.prototype.slice.call(input.files);
        input.value = "";
        if (!files.length) return;
        busy++; form.dispatchEvent(new CustomEvent("hwp", { bubbles: true }));
        files.forEach(function (f) { queue = queue.then(function () { return add(f); }); });
        queue = queue.catch(function () { say("This photo could not be read. Please choose another one.", true); }).then(function () { busy--; form.dispatchEvent(new CustomEvent("hwp", { bubbles: true })); });
      });
    });
    draw();
    return {
      ok: function () { if (items.length) { put(); return true; } say("Take a photo or choose a file first.", true); return false; },
      busy: function () { return busy > 0; },
      changed: function () { return items.some(function (i) { return i.file; }) || items.map(function (i) { return i.key; }).join() !== was; }
    };
  }

  /* ---------- typed answer: the draft ---------- */
  var OLD = 14 * 86400000;
  function draft(form, box, ready) {
    var c = JSON.parse(form.getAttribute("data-draft")), key = "rinda-hw-" + c.who + "-" + c.id, line = form.querySelector(".hw-draft"), token = form.elements.csrf_token,
      server = box.value, dirty = false, sending = false, over = false, timer = 0, wait = 0, good = line.textContent.trim(), tab = doc.querySelector("#hw" + c.id + " .hw-has-draft");
    function keep() { try { localStorage.setItem(key, JSON.stringify({ t: box.value, s: c.stamp, n: c.seen, at: Date.now() })); return true; } catch (e) { return false; } }
    function drop() { try { localStorage.removeItem(key); } catch (e) { /* nothing kept */ } }
    function state(text, tone, buttons) {
      line.textContent = "";
      line.className = "hw-draft" + (tone ? " is-" + tone : "");
      if (tone) line.appendChild(icon({ ok: "check", wait: "refresh-cw", bad: "alert-triangle" }[tone]));
      line.appendChild(make("span", "", text));
      (buttons || []).forEach(function (b) { var x = make("button", "btn btn-secondary", b[0]); x.type = "button"; x.addEventListener("click", b[1]); line.appendChild(x); });
      line.hidden = !text;
    }
    function mark(has) { if (tab) tab.hidden = !has; }
    function send(force, leaving) {
      clearTimeout(timer);
      if (over || (sending && !leaving) || !dirty) return;
      var text = box.value, body = new URLSearchParams();
      body.set("csrf_token", token.value); body.set("who", c.who); body.set("id", c.id); body.set("answer", text); body.set("stamp", c.stamp); body.set("seen", c.seen);
      if (force) body.set("force", "1");
      sending = true;
      if (!leaving) state("Saving…", "wait");
      fetch("homework-draft.php", { method: "POST", body: body, credentials: "same-origin", keepalive: leaving && text.length < 15000, headers: { "X-Requested-With": "XMLHttpRequest" } })
        .then(function (r) { if (r.redirected) return [401, {}]; /* the sign-in page */ return r.json().then(function (d) { return [r.status, d]; }); })
        .then(function (a) {
          var d = a[1]; sending = false;
          if (over) return;
          if (a[0] === 419 && d.token && token.value !== d.token) { token.value = d.token; return send(force); }
          if (d.state === "saved") {
            wait = 0; c.stamp = d.stamp; server = text; dirty = box.value !== text;
            if (dirty) { keep(); return later(400); }
            drop(); ready(); mark(d.stamp !== "");
            good = d.stamp ? "Draft saved at " + d.at + ". It is not handed in yet." : (text.trim() ? "This is what you handed in." : "");
            state(good, good ? "ok" : "");
          } else if (d.state === "newer") {
            state("This answer was also changed on another page or phone (" + d.at + ").", "bad", [
              ["Use that one", function () { c.stamp = d.stamp; box.value = server = d.answer; dirty = false; drop(); ready(); good = "Draft saved at " + d.at + ". It is not handed in yet."; state(good, "ok"); }],
              ["Keep what is here", function () { c.stamp = d.stamp; dirty = true; send(true); }]]);
          } else if (d.state === "handed" || d.state === "marked") {
            over = true;
            state(d.state === "marked" ? "Your teacher has marked this homework, so it can no longer be changed." : "This homework was handed in or changed on another page or phone. What you type here is not saved.", "bad", [["Open it again", function () { location.reload(); }]]);
          } else { fail(d.message, a[0] === 401); }
        }).catch(function () { sending = false; fail(""); });
    }
    function fail(why, out) {
      var kept = keep();
      state((out ? "You are signed out." : why || "It could not be saved now.") + (kept ? " Your answer is kept on this device" + (out ? ": sign in again and it is here." : " and saved as soon as it works again.") : ""), "bad", out ? [["Sign in", function () { location.href = "../login.php"; }]] : null);
      if (out) return;
      wait = Math.min(60000, (wait || 4000) * 2);
      later(wait);
    }
    function later(ms) { clearTimeout(timer); timer = setTimeout(function () { send(); }, ms); }
    box.addEventListener("input", function () {
      if (over) return;
      dirty = box.value !== server;
      if (dirty) { keep(); if (!wait) state("Saving…", "wait"); } else { drop(); if (!wait) state(good, good ? "ok" : ""); }
      ready();
      if (!wait) later(1200);
    });
    window.addEventListener("online", function () { if (dirty) { wait = 0; send(); } });
    doc.addEventListener("visibilitychange", function () { if (doc.hidden && dirty) send(false, true); });
    window.addEventListener("pagehide", function () { if (dirty) send(false, true); });

    if (c.unsaved) { dirty = true; server = null; send(); } /* came back after a refused hand-in */

    /* What this browser still had: put back when nothing changed since, otherwise the pupil chooses. */
    var left = null;
    try { left = JSON.parse(localStorage.getItem(key)); } catch (e) { drop(); }
    if (left && typeof left.t === "string" && left.t.trim() && left.t.trim() !== box.value.trim() && Date.now() - left.at < OLD) {
      var use = function () { form.querySelector("[name=how][value=type]").checked = true; box.value = left.t; dirty = true; form.dispatchEvent(new CustomEvent("hwp")); send(); };
      if (left.s === c.stamp && left.n === c.seen) use();
      else state("On this device there are words for this answer that were not saved (" + new Date(left.at).toLocaleString([], { day: "numeric", month: "short", hour: "numeric", minute: "2-digit" }) + ").", "bad",
        [["Put them in the box", use], ["Remove them", function () { drop(); state(good, good ? "ok" : ""); }]]);
    } else if (left) { drop(); }
    return { dirty: function () { return dirty; }, stop: function () { over = true; clearTimeout(timer); }, go: function () { over = false; } };
  }
  function tidy(who) { /* words of homework that is no longer open, and anything old */
    try {
      for (var i = localStorage.length - 1; i >= 0; i--) {
        var k = localStorage.key(i), m = k.match(/^rinda-hw-(\d+)-(\d+)$/);
        if (!m) continue;
        var at = 0; try { at = JSON.parse(localStorage.getItem(k)).at; } catch (e) { /* not readable */ }
        if (!(Date.now() - at < OLD) || (m[1] === who && !doc.querySelector("#hw" + m[2] + " form[data-draft]"))) localStorage.removeItem(k);
      }
    } catch (e) { /* nothing kept */ }
  }

  /* ---------- the form ---------- */
  all("form").forEach(function (form) {
    var tray = form.querySelector(".hwp");
    if (!tray) return;
    var p = photos(tray), hows = all("[name=how]", form), box = form.querySelector("textarea[name=answer]"), note = form.querySelector("[name=note]"), first = note ? note.value : "",
      button = form.querySelector("button:not([type=button])"), d = null;
    function how() { var h = form.querySelector("[name=how]:checked"); return h ? h.value : "file"; }
    function look() {
      if (hows.length) all("[data-how]", form).forEach(function (el) {
        el.hidden = el.getAttribute("data-how") !== how();
        all("input,textarea", el).forEach(function (i) { i.disabled = el.hidden; });
      });
      if (box) box.required = how() === "type";
      button.disabled = how() === "file" && p.busy();
      if (form.hasAttribute("data-draft")) form.toggleAttribute("data-guard", p.changed() || (note && note.value !== first) || !!(d && d.dirty())); /* a saved draft may be left without a question */
      if (form.hasAttribute("data-guard")) form.setAttribute("data-guard", "links");
    }
    hows.forEach(function (r) { r.addEventListener("change", look); });
    form.addEventListener("hwp", look);
    if (note) note.addEventListener("input", look);
    if (form.hasAttribute("data-draft")) { d = draft(form, box, look); }
    form.addEventListener("submit", function (e) {
      if (how() === "file" && !p.ok()) { e.preventDefault(); e.stopImmediatePropagation(); return; }
      if (e.defaultPrevented) return;
      if (d) d.stop();
      setTimeout(function () { if (e.defaultPrevented) { if (d) d.go(); return; } button.disabled = true; }, 0);
    });
    window.addEventListener("pageshow", function (e) { if (e.persisted && d) d.go(); look(); });
    look();
  });
  var any = doc.querySelector("form[data-draft]");
  if (any) tidy(String(JSON.parse(any.getAttribute("data-draft")).who));
})();
