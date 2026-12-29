<?php
/**
 * A message that is being written is kept on this device until it is sent, so being signed out (or losing the network) does not lose it.
 *   - on the text box: data-keep="reply-12"   (what the message belongs to; the same words bring it back)
 *   - on a hidden field that must come back too: data-keep-too   (its page listens to "change" on it)
 *   - after the form:  echo keep_message();
 *   - when it was sent: keep_message_sent();
 *   - before the page reads a sent form: keep_message_guard();
 * It belongs to one account: another person who signs in on the same device does not get it. After 7 days it is thrown away.
 */
declare(strict_types=1);

/** A mark for the signed-in account of this portal, or ''. */
function keep_message_who(): string
{
    $id = (int) ($_SESSION['user_id'] ?? 0);
    return $id > 0 ? substr(hash('sha256', 'keep|' . dirname(__DIR__) . '|' . ($_SESSION['portal'] ?? '') . '|' . $id), 0, 20) : '';
}

/** The page was opened by one account and sent after somebody else signed in: nothing of it is used, shown or kept for this account. */
function keep_message_guard(): void
{
    $who = $_POST['keep_who'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($who) && $who !== '' && $who !== keep_message_who()) {
        header('Location: ' . strtok((string) $_SERVER['REQUEST_URI'], "\r\n"), true, 303);
        exit;
    }
}

/** The message in this form was sent: the next page takes it off the device. */
function keep_message_sent(): void
{
    $id = $_POST['keep_id'] ?? '';
    if (is_string($id) && preg_match('/^[a-z0-9]{6,40}$/', $id)) {
        $_SESSION['keep_sent'] = array_slice(array_merge((array) ($_SESSION['keep_sent'] ?? []), [$id]), -20);
    }
}

/** The script, once on a page. */
function keep_message(): string
{
    static $done = false;
    if ($done || ($who = keep_message_who()) === '') {
        return '';
    }
    $done = true;
    $set = json_encode(['who' => $who, 'page' => basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), 'sent' => array_values((array) ($_SESSION['keep_sent'] ?? []))], JSON_HEX_TAG | JSON_HEX_AMP);
    return "<script>\n(function (SET) {" . <<<'JS'

  var PRE = 'rinda-message|', OLD = 7 * 864e5, MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function read(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }
  function drop(k) { try { localStorage.removeItem(k); } catch (e) { /* not allowed here */ } }
  function newId() { return 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10); }
  function norm(t) { return String(t).replace(/\r\n?/g, '\n'); }

  // Sent ones and old ones go.
  try {
    for (var i = localStorage.length - 1; i >= 0; i--) {
      var k = localStorage.key(i), d = k && k.indexOf(PRE) === 0 ? read(k) : false;
      if (d !== false && (!d || !(d.at > Date.now() - OLD) || SET.sent.indexOf(d.id) >= 0)) drop(k);
    }
  } catch (e) { /* the page works without it */ }

  function fields(form) {
    return [].filter.call(form.elements, function (e) {
      return e.name && (e.hasAttribute('data-keep-too') || !/^(hidden|file|password|submit|button|reset|fieldset)$/.test(e.type || 'fieldset')) && !/^keep_attachments/.test(e.name);
    });
  }
  function take(form) {
    var out = {};
    fields(form).forEach(function (e) {
      var v = out[e.name] = out[e.name] || [];
      if (e.type === 'checkbox' || e.type === 'radio') { if (e.checked) v.push(e.value); }
      else if (e.type === 'select-multiple') [].forEach.call(e.selectedOptions, function (o) { v.push(o.value); });
      else v.push(e.value);
    });
    return out;
  }
  function put(form, all) {
    var at = {};
    fields(form).forEach(function (e) {
      var v = all[e.name], was;
      if (!v || e.disabled) return;
      if (e.type === 'checkbox' || e.type === 'radio') { was = e.checked; e.checked = v.indexOf(e.value) >= 0; if (was === e.checked || (e.type === 'radio' && !e.checked)) return; }
      else if (e.type === 'select-multiple') { was = 0; [].forEach.call(e.options, function (o) { var on = v.indexOf(o.value) >= 0; if (o.selected !== on) { o.selected = on; was = 1; } }); if (!was) return; }
      else {
        at[e.name] = at[e.name] || 0; var one = v[at[e.name]++];
        if (one === undefined || e.value === one) return;
        if (e.type === 'select-one' && ![].some.call(e.options, function (o) { return o.value === one && !o.disabled; })) return;
        e.value = one;
      }
      e.dispatchEvent(new Event('input', { bubbles: true }));
      e.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  function start(box) {
    var form = box.form;
    if (!form || form.rindaKeep) return;
    var key = PRE + SET.who + '|' + SET.page + '|' + box.getAttribute('data-keep'), first = take(form), was = norm(box.value), id = newId(), timer = 0, note = null, busy = true;
    var hid = document.createElement('input'), who = document.createElement('input');
    hid.type = who.type = 'hidden'; hid.name = 'keep_id'; who.name = 'keep_who'; who.value = SET.who;
    form.appendChild(hid); form.appendChild(who);

    function save() {
      clearTimeout(timer); timer = 0;
      var t = norm(box.value);
      if (t.trim() === '' || t === was) { var d = read(key); if (d && d.id === id) drop(key); return; }
      try { localStorage.setItem(key, JSON.stringify({ id: id, at: Date.now(), was: was, body: t, f: take(form) })); } catch (e) { /* no room: the page still works */ }
    }
    function forget() { // sent, or cleared by hand
      clearTimeout(timer); timer = 0;
      drop(key); id = hid.value = newId(); was = norm(box.value);
      if (note) { note.remove(); note = null; }
    }
    function changed() { if (!busy) { clearTimeout(timer); timer = setTimeout(save, 300); } }

    var d = read(key);
    if (d && typeof d.body === 'string' && typeof d.id === 'string') {
      if (norm(d.body) === was) { id = d.id; was = typeof d.was === 'string' ? d.was : ''; }
      else if (norm(d.was) === was && d.f) {
        id = d.id;
        put(form, d.f); put(form, d.f); // twice: a choice can open or empty another field
        if (norm(box.value) !== norm(d.body)) { box.value = d.body; box.dispatchEvent(new Event('input', { bubbles: true })); }
        var w = new Date(d.at), h = w.getHours();
        note = document.createElement('div');
        note.className = 'alert alert-info'; note.setAttribute('role', 'status'); note.setAttribute('data-kept', '');
        note.textContent = 'We kept what you wrote on ' + w.getDate() + ' ' + MON[w.getMonth()] + ', ' + (h % 12 || 12) + ':' + ('0' + w.getMinutes()).slice(-2) + (h < 12 ? 'am' : 'pm') + '. It has not been sent yet. Check it, then send it. ';
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'btn btn-sm btn-secondary mt-2'; b.textContent = 'Clear it';
        b.addEventListener('click', function () {
          if (!confirm('Clear what you wrote?')) return;
          busy = true; box.value = was; put(form, first); put(form, first); busy = false; forget(); box.focus();
        });
        note.appendChild(document.createElement('br')); note.appendChild(b);
        var spot = box.closest('.form-group'); spot = spot && spot.parentNode === form ? spot : null;
        form.insertBefore(note, form.classList.contains('card-body') || !spot ? form.firstChild : spot);
      }
    }
    hid.value = id; busy = false;
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    form.addEventListener('submit', function () { save(); });
    window.addEventListener('pagehide', function () { if (timer) save(); });
    document.addEventListener('visibilitychange', function () { if (document.hidden && timer) save(); });
    form.rindaKeep = { sent: forget };
  }
  function go() { setTimeout(function () { [].forEach.call(document.querySelectorAll('textarea[data-keep]'), start); }, 0); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
JS
        . "\n})(" . $set . ");\n</script>\n";
}
