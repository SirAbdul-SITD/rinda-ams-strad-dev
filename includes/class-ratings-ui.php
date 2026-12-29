<?php
/**
 * Behaviour and skills on a phone: one skill for the whole class, or one pupil with every skill, with big buttons.
 * What is tapped is saved by itself (class-ratings.php). On a wider screen the table of rr_html() shows instead.
 *   echo class_ratings_phone_html($p);   // $p from rr_page(), with a class, pupils and items; before the table (#rr)
 */
require_once __DIR__ . '/class-ratings.php';

if (!function_exists('class_ratings_phone_html')) {
    function class_ratings_phone_html(array $p): string
    {
        $h = 'rf_e';
        $scale = [];
        foreach ($p['scale'] as $k => $v) {
            $scale[] = [(string) $k, (string) $v];
        }
        if (count(array_filter($scale, static fn($r) => is_numeric($r[0]))) === count($scale)) { // 1 to 5; letters stay in the school's order
            usort($scale, static fn($a, $b) => (float) $a[0] <=> (float) $b[0]);
        }
        $past = $p['teacher'] === null && ($p['ask'] ?? '') !== '';
        $data = ['class' => $p['class'], 'when' => $p['session'] . '|' . $p['term'], 'me' => (int) ($_SESSION['user_id'] ?? 0), 'read' => !empty($p['closed']),
            'ask' => $past ? result_past_question($p['session'], $p['term']) : '',
            'url' => 'ratings.php?' . http_build_query(['class_id' => $p['class'], 'session' => $p['session'], 'term' => $p['term']]),
            'scale' => $scale, 'items' => array_map(static fn($i) => [(int) $i['id'], (string) $i['name'], (string) $i['grp']], $p['items']),
            'pupils' => array_map(static fn($s) => [(int) $s['id'], trim(preg_replace('/\s+/', ' ', (string) $s['name']))], $p['pupils']),
            'got' => (object) array_map(static fn($r) => (object) $r, $p['got'])];
        ob_start(); ?>
<section class="rrp" id="rrp" data-token="<?= $h($_SESSION['csrf_token'] ?? '') ?>" aria-label="Ratings">
  <div class="rrp-how" role="group" aria-label="How to go through the class">
    <button type="button" data-how="item" aria-pressed="true">Skill by skill</button>
    <button type="button" data-how="pupil" aria-pressed="false">Pupil by pupil</button>
  </div>
  <div id="rrpKept" class="alert alert-info" hidden></div>
  <div class="rrp-top">
    <label class="sr-only" for="rrpAt">Go to</label><select class="custom-select" id="rrpAt"></select>
    <p><strong id="rrpDone" role="status"></strong><span id="rrpAll"></span></p>
    <div class="meter" aria-hidden="true"><span id="rrpMeter" style="width:0"></span></div>
  </div>
  <div class="block rrp-block">
    <p class="rrp-key"><?= $h(implode(', ', array_map(static fn($r) => $r[0] . ($r[1] !== '' ? ' ' . $r[1] : ''), $scale))) ?>.</p>
    <?php if (!$data['read']): ?><details class="fold" id="rrpRest"><summary>Give the rest the same</summary><p id="rrpRestSay"></p><div class="rrp-pick" id="rrpRestPick"></div></details><?php endif; ?>
    <div id="rrpList"></div>
  </div>
  <div class="mark-bar rrp-bar no-print" id="rrpBar" data-no-busy>
    <button type="button" class="btn btn-secondary" id="rrpPrev"><i class="fe fe-chevron-left" aria-hidden="true"></i><span class="sr-only">Previous</span></button>
    <p id="rrpSay" role="status"></p>
    <button type="button" class="btn btn-secondary" id="rrpAgain" hidden>Try again</button>
    <button type="button" class="btn btn-primary" id="rrpNext">Next<i class="fe fe-chevron-right ml-1" aria-hidden="true"></i></button>
  </div>
</section>
<noscript><style>.rrp{display:none!important}#rr.card{display:block!important}</style></noscript>
<script type="application/json" id="rrpData"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
        <?php
        return ob_get_clean() . class_ratings_phone_style() . class_ratings_phone_script();
    }

    function class_ratings_phone_style(): string
    {
        return <<<'HTML'
<style>
.rrp{display:none}
@media screen and (max-width:767.98px){
  .rrp{display:block}#rr.card{display:none}
  .rrp p{margin:0}
  .rrp-how{display:flex;margin:0 0 .75rem;border:1px solid var(--control);border-radius:var(--r-md);background:var(--surface);overflow:hidden}
  .rrp-how button{flex:1 1 0;min-height:44px;padding:.25rem .5rem;border:0;background:transparent;color:var(--text-2);font:inherit;font-size:.9375rem;font-weight:500}
  .rrp-how button+button{border-left:1px solid var(--control)}
  .rrp-how button[aria-pressed=true]{background:var(--accent-subtle-2);color:var(--accent-text);font-weight:600}
  .rrp-how button:focus-visible{outline-offset:-3px}
  .rrp-top{position:sticky;top:var(--top-h);z-index:6;margin:0 -1rem .75rem;padding:.5rem 1rem .75rem;background:var(--bg);border-bottom:1px solid var(--border)}
  .rrp-top .custom-select{height:3rem;font-size:1.0625rem;font-weight:600}
  .rrp-top p{display:flex;flex-wrap:wrap;justify-content:space-between;gap:0 1rem;margin:.375rem 0;font-size:.875rem;color:var(--text-2)}.rrp-top strong{color:var(--text)}
  .rrp-block{padding:.75rem 1rem .25rem}
  .rrp-key{padding-bottom:.75rem;font-size:.875rem;color:var(--text-2)}
  .rrp-block>.fold p{padding-bottom:.5rem;font-size:.875rem;color:var(--text-2)}.rrp-block>.fold>summary{font-size:.9375rem}
  .rrp-row{padding:.75rem 0;border-top:1px solid var(--border)}
  .rrp-who{display:flex;align-items:baseline;justify-content:space-between;gap:1rem;margin-bottom:.5rem}
  .rrp-who strong{min-width:0;font-weight:600;overflow-wrap:anywhere}.rrp-who span{flex:none;max-width:50%;font-size:.875rem;color:var(--text-2);text-align:right}
  .rrp-grp{padding:.75rem 0 .25rem;border-top:1px solid var(--border);font-size:.875rem;font-weight:600;color:var(--text-2)}
  .rrp-grp+.rrp-row{border-top:0;padding-top:.25rem}
  .rrp-pick{display:flex;flex-wrap:wrap;gap:.5rem}
  .rrp-pick button{flex:1 1 2.75rem;min-width:2.75rem;min-height:3rem;padding:0 .375rem;border:1px solid var(--control);border-radius:var(--r-md);background:var(--surface);color:var(--text);font:inherit;font-size:1.0625rem;font-weight:600;touch-action:manipulation}
  .rrp-pick button[aria-pressed=true]{background:var(--accent);border-color:var(--accent);color:var(--on-accent,#fff)}
  .rrp-other{margin-top:.5rem;font-size:.875rem;color:var(--bad-text)}.rrp-other .link-btn{min-height:44px;margin-right:1.25rem}
  .mark-bar.rrp-bar{padding:.5rem;gap:.5rem;border-color:var(--border-2);background:var(--surface);color:var(--text)}
  .rrp-bar p{text-align:center}.rrp-bar .btn{min-height:44px;min-width:44px}
  .rrp-bar.is-ok p{color:var(--ok-text)}.mark-bar.rrp-bar.is-bad{border-color:var(--bad-line);background:var(--bad-bg);color:var(--bad-text)}
  #rrpPrev:disabled{background:transparent;border-color:var(--border);color:var(--text-3);opacity:1}
  .main-content:has(.rrp){padding-bottom:calc(var(--tabbar-h) + var(--safe-b) + 6.5rem)!important}
}
</style>
HTML;
    }

    /**
     * A tap is saved a moment later, several together. What is tapped is also kept on this device until the server has it,
     * so a lost connection or a closed page loses nothing. The key holds the person's number: nobody else sees it.
     */
    function class_ratings_phone_script(): string
    {
        return <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var D = JSON.parse(document.getElementById('rrpData').textContent), $ = function (id) { return document.getElementById(id); }, box = $('rrp'), list = $('rrpList'), at = $('rrpAt'), bar = $('rrpBar'), kept = $('rrpKept'), table = $('rr');
  var KEY = 'rinda-ratings|' + location.pathname + '|' + D.me + '|' + D['class'] + '|' + D.when, OLD = 5 * 24 * 3600 * 1000, small = window.matchMedia('(max-width:767.98px)');
  var token = box.getAttribute('data-token'), cells = {}, how = 'item', place = { item: 0, pupil: 0 }, sending = false, bad = '', ok = false, yes = !D.ask, auto = 0, retry = 0, leaving = false, back = [];
  var MEANS = {}; D.scale.forEach(function (r) { MEANS[r[0]] = r[1]; });

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function count(n, one, more) { return n + ' ' + (n === 1 ? one : more); }
  // was: the rating on the server as far as this page knows; val: what the person wants; now: somebody else's, waiting for a choice; hold: kept from an earlier visit.
  D.pupils.forEach(function (p) { D.items.forEach(function (i) { var v = (D.got[p[0]] || {})[i[0]] || ''; cells[p[0] + '|' + i[0]] = { s: p[0], i: i[0], was: v, val: v, tried: [] }; }); });
  function cell(p, i) { return cells[p[0] + '|' + i[0]]; }
  function all() { return Object.keys(cells).map(function (k) { return cells[k]; }); }
  function open(c) { return c.val !== c.was; }
  function ready(c) { return open(c) && c.now == null && !c.hold && !c.no; }

  /* ---- what is on the screen: one skill with every pupil, or one pupil with every skill ---- */
  function steps() { return how === 'item' ? D.items : D.pupils; }
  function rows() { var x = steps()[place[how]]; return how === 'item' ? D.pupils.map(function (p) { return [p[1], cell(p, x), '']; }) : D.items.map(function (i) { return [i[1], cell(x, i), i[2]]; }); }
  function left(k) { var x = steps()[k]; return (how === 'item' ? D.pupils : D.items).filter(function (y) { return (how === 'item' ? cell(y, x) : cell(x, y)).val === ''; }).length; }
  function name(c) { return D.pupils.filter(function (p) { return p[0] === c.s; })[0][1] + ', ' + D.items.filter(function (i) { return i[0] === c.i; })[0][1]; }
  function pick(who, on) {
    var g = el('div', 'rrp-pick'); g.setAttribute('role', 'group'); g.setAttribute('aria-label', who);
    var known = D.scale.map(function (r) { return r[0]; }), l = on && known.indexOf(on) < 0 ? [[on, '']].concat(D.scale) : D.scale; // a rating of an older scale stays in view
    l.forEach(function (r) { var b = el('button', '', r[0]); b.type = 'button'; b.value = r[0]; b.setAttribute('aria-label', r[0] + (r[1] ? ', ' + r[1] : '')); b.setAttribute('aria-pressed', r[0] === on ? 'true' : 'false'); g.appendChild(b); });
    return g;
  }
  function word(c) { return D.read ? (c.val === '' ? 'No rating' : c.val + (MEANS[c.val] ? ', ' + MEANS[c.val] : '')) : c.val === '' ? '' : MEANS[c.val] || ''; }
  function draw() {
    var grp = '';
    list.textContent = '';
    rows().forEach(function (r) {
      if (r[2] && r[2] !== grp) { list.appendChild(el('p', 'rrp-grp', r[2])); grp = r[2]; }
      var d = el('div', 'rrp-row'), w = el('div', 'rrp-who');
      w.appendChild(el('strong', '', r[0])); w.appendChild(el('span', '', word(r[1]))); d.appendChild(w); d._c = r[1]; r[1].row = d;
      if (!D.read) d.appendChild(pick(r[0], r[1].val));
      list.appendChild(d); other(r[1]);
    });
    totals(true); status();
  }
  function paint(c) {
    var d = c.row;
    if (!d || !d.isConnected) return;
    [].forEach.call(d.querySelectorAll('.rrp-pick button'), function (b) { b.setAttribute('aria-pressed', b.value === c.val ? 'true' : 'false'); });
    d.querySelector('.rrp-who span').textContent = word(c);
    other(c);
  }
  // Somebody else has rated this meanwhile: the person chooses.
  function other(c) {
    var d = c.row, old = d && d.querySelector('.rrp-other'), o;
    if (old) old.remove();
    if (!d || (c.now == null && !c.no)) return;
    o = el('div', 'rrp-other', c.no || (c.by ? c.by : 'Somebody else') + (c.now === '' ? ' took this rating away meanwhile. ' : ' gave ' + c.now + ' meanwhile. ')); o.setAttribute('role', 'alert');
    if (!c.no) {
      o.appendChild(document.createElement('br'));
      o.appendChild(link(c.val === '' ? 'Take it away' : 'Keep my ' + c.val, function () { c.was = c.now; c.now = null; paint(c); keep(); soon(50); status(); totals(); }));
      o.appendChild(link(c.now === '' ? 'Leave it empty' : 'Use ' + c.now, function () { c.val = c.was = c.now; c.now = null; paint(c); keep(); status(); totals(); }));
    }
    d.appendChild(o);
  }
  function link(text, fn) { var b = el('button', 'link-btn', text); b.type = 'button'; b.addEventListener('click', fn); return b; }
  function totals(fresh) {
    var s = steps(), n = place[how], size = (how === 'item' ? D.pupils : D.items).length, l = left(n), done = s.filter(function (_, k) { return !left(k); }).length;
    if (fresh || at.options.length !== s.length) {
      at.textContent = '';
      s.forEach(function (x, k) { at.add(new Option('', k)); });
    }
    s.forEach(function (x, k) { var t = (k + 1) + '. ' + x[1] + (left(k) ? '' : ' \u2713'); if (at.options[k].text !== t) at.options[k].text = t; });
    at.value = n;
    $('rrpDone').textContent = (size - l) + ' of ' + size + ' done';
    $('rrpAll').textContent = how === 'item' ? done + ' of ' + count(s.length, 'skill', 'skills') + ' finished' : done + ' of ' + count(s.length, 'pupil', 'pupils') + ' finished';
    $('rrpMeter').style.width = Math.round((size - l) / size * 100) + '%';
    $('rrpPrev').disabled = n === 0; $('rrpNext').disabled = n === s.length - 1;
    var rest = $('rrpRest');
    if (rest) {
      rest.hidden = how !== 'item' || l < 2;
      $('rrpRestSay').textContent = l + ' pupils have no rating for ' + s[n][1] + ' yet. Give them all:';
      if (!$('rrpRestPick').firstChild) $('rrpRestPick').appendChild(pick('Give the rest the same', '')).className = 'rrp-pick w-100';
    }
  }
  function status() {
    var n = all().filter(open).length, wait = all().filter(function (c) { return c.now != null || c.no; }).length, t, cls = '';
    if (D.read) t = 'Read only';
    else if (bad) { t = bad; cls = 'is-bad'; }
    else if (sending || all().some(ready)) t = 'Saving\u2026';
    else if (wait) { t = count(wait, 'rating', 'ratings') + ' to check'; cls = 'is-bad'; }
    else if (n) t = n + ' not saved yet';
    else if (ok) { t = '\u2713 All saved'; cls = 'is-ok'; }
    else t = 'Saves by itself';
    if ($('rrpSay').textContent !== t) $('rrpSay').textContent = t;
    bar.className = 'mark-bar rrp-bar no-print ' + cls;
    $('rrpAgain').hidden = !bad && !wait; $('rrpAgain').textContent = bad ? 'Try again' : 'Show';
    $('rrpPrev').hidden = $('rrpNext').hidden = !!bad; // room for the words
  }
  function go(k) {
    if (k < 0 || k >= steps().length) return;
    place[how] = k; remember(); draw();
    var y = box.querySelector('.rrp-block').getBoundingClientRect().top + window.scrollY - box.querySelector('.rrp-top').offsetHeight - parseFloat(getComputedStyle(box.querySelector('.rrp-top')).top || 0) - 12;
    if (window.scrollY > y) window.scrollTo(0, y);
  }
  function remember() { try { sessionStorage.setItem(KEY + '|at', JSON.stringify(place)); localStorage.setItem('rinda-ratings-how', how); } catch (e) { /* not remembered */ } }

  /* ---- tapping ---- */
  function may() { // a past term, for the office: asked once
    if (!yes && confirm(D.ask)) yes = true;
    return yes;
  }
  function rate(c, v) { c.val = v; c.hold = false; c.no = ''; if (c.now != null && v === c.now) { c.was = c.now; c.now = null; } paint(c); }
  list.addEventListener('click', function (e) {
    var b = e.target.closest('.rrp-pick button');
    if (!b || !may()) return;
    var c = b.closest('.rrp-row')._c;
    if (c.val === b.value && Date.now() - (c.at || 0) < 700) return; // a double tap is one tap
    c.at = Date.now();
    rate(c, c.val === b.value ? '' : b.value); // a second tap takes it away again
    keep(); totals(); soon(600); status();
  });
  if ($('rrpRest')) $('rrpRestPick').addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b || !may()) return;
    var l = rows().filter(function (r) { return r[1].val === ''; });
    if (!confirm('Give ' + b.value + ' for ' + steps()[place.item][1] + ' to the ' + count(l.length, 'pupil', 'pupils') + ' without a rating?')) return;
    l.forEach(function (r) { rate(r[1], b.value); });
    $('rrpRest').open = false; keep(); totals(); soon(50); status();
  });
  $('rrpPrev').addEventListener('click', function () { go(place[how] - 1); });
  $('rrpNext').addEventListener('click', function () { go(place[how] + 1); });
  at.addEventListener('change', function () { go(+at.value); });
  box.querySelector('.rrp-how').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) mode(b.getAttribute('data-how')); });
  function mode(m) { how = m; [].forEach.call(box.querySelectorAll('[data-how]'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-how') === m ? 'true' : 'false'); }); remember(); draw(); }
  $('rrpAgain').addEventListener('click', function () {
    if (bad) { bad = ''; send(); return status(); }
    var c = all().filter(function (c) { return c.now != null || c.no; })[0], k = -1;
    if (!c) return;
    steps().forEach(function (x, n) { if (x[0] === (how === 'item' ? c.i : c.s)) k = n; });
    go(k); c.row.scrollIntoView({ block: 'center' });
  });

  /* ---- kept on this device until it is saved ---- */
  function keep() {
    var l = all().filter(open).map(function (c) { c.kept = true; return [c.s, c.i, c.val, c.was, c.tried]; });
    try {
      // What this page has not touched stays: offered above and not answered yet, or tapped in another tab.
      ((JSON.parse(localStorage.getItem(KEY) || 'null') || {}).l || []).forEach(function (r) { var c = cells[r[0] + '|' + r[1]]; if (c && !c.kept) l.push(r); });
      if (l.length) localStorage.setItem(KEY, JSON.stringify({ at: Date.now(), l: l })); else localStorage.removeItem(KEY);
    } catch (e) { /* no room or not allowed: the page still works */ }
  }
  function restore() {
    var d = null, k, x, i;
    try {
      for (i = localStorage.length - 1; i >= 0; i--) { // old ones are thrown away
        k = localStorage.key(i);
        if (k && k.indexOf('rinda-ratings|') === 0) { x = JSON.parse(localStorage.getItem(k) || '{}'); if (!(x.at > Date.now() - OLD)) localStorage.removeItem(k); }
      }
      d = JSON.parse(localStorage.getItem(KEY) || 'null');
    } catch (e) { d = null; }
    if (!d || !d.l || D.read) return;
    d.l.forEach(function (r) { var c = cells[r[0] + '|' + r[1]]; if (!c) return; if (c.was === r[2]) c.kept = true; else { back.push(c); c.old = [r[2], r[3], r[4] || []]; } }); // a rating the server has already needs no keeping
    if (!back.length) return keep();
    var w = new Date(d.at), t = w.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][w.getMonth()] + ', ' + w.getHours() + ':' + ('0' + w.getMinutes()).slice(-2);
    kept.textContent = count(back.length, 'rating', 'ratings') + ' you gave on ' + t + ' could not be saved then. ';
    kept.appendChild(el('br'));
    kept.appendChild(link('Save now', function () {
      if (!may()) return;
      back.forEach(function (c) { if (c.kept) return; c.val = c.old[0]; c.tried = c.old[2]; if (c.was !== c.old[1] && c.tried.indexOf(c.was) < 0) { c.now = c.was; c.was = c.old[1]; c.by = ''; } }); // somebody else's rating is not written over
      kept.hidden = true; keep(); draw(); soon(50);
    }));
    kept.appendChild(el('span', '', ' \u00a0 '));
    kept.appendChild(link('Throw them away', function () { if (!confirm('Throw away ' + count(back.length, 'rating', 'ratings') + ' that could not be saved?')) return; kept.hidden = true; back.forEach(function (c) { c.kept = true; }); keep(); }));
    kept.hidden = false;
  }

  /* ---- saving ---- */
  function soon(ms) { clearTimeout(auto); auto = setTimeout(send, ms); }
  function send(renewed) {
    clearTimeout(auto); clearTimeout(retry); auto = 0;
    if (sending) return;
    var l = all().filter(ready).slice(0, 300);
    if (!l.length) return status();
    sending = true; status();
    var part = l.map(function (c) { return [c.s, c.i, c.val, c.was, c.tried.slice()]; });
    l.forEach(function (c) { c.tried = c.tried.filter(function (t) { return t !== c.val; }).concat(c.val).slice(-20); }); // without an answer nobody knows whether it was saved: finding it there is no conflict
    keep();
    var stop = window.AbortController ? new AbortController() : null, late = setTimeout(function () { if (stop) stop.abort(); }, 40000);
    fetch(D.url, { method: 'POST', credentials: 'same-origin', signal: stop ? stop.signal : undefined, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' }, body: body(part) }).then(function (r) {
      return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) { /* a sign-in page */ } return { status: r.status, j: j }; });
    }).then(function (r) {
      clearTimeout(late); sending = false;
      if (r.status === 419 && renewed !== true) return renew();
      if (r.status === 401 || !r.j) return failed(r.status >= 500 ? 'Not saved. Something went wrong.' : 'Not saved. You are signed out. Sign in again in another tab.');
      if (!r.j.success) return failed(r.j.message || 'Not saved.');
      answer(part, r.j);
    }, function () { clearTimeout(late); sending = false; failed('Not saved. No connection. Your ratings are kept on this phone.', true); });
  }
  function body(part) { return new URLSearchParams({ me: D.me, cells: JSON.stringify(part), csrf_token: token, past_ok: D.ask && yes ? '1' : '' }); }
  // Signed in again since this page was opened: take the new key and go on.
  function renew() {
    sending = true;
    fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).catch(function () { return ''; }).then(function (html) {
      var m = /id="rrp"[^>]*data-token="([0-9a-f]{16,})"/.exec(html);
      sending = false;
      if (!m) return failed('Not saved. You are signed out. Sign in again in another tab.');
      token = m[1]; send(true);
    });
  }
  function answer(part, r) {
    bad = ''; ok = true;
    r.saved.forEach(function (x) { var c = cells[x[0] + '|' + x[1]]; c.was = x[2]; c.tried = []; });
    r.changed.forEach(function (x) { var c = cells[x[0] + '|' + x[1]]; c.tried = []; if (c.val === x[2]) { c.was = x[2]; } else { c.now = x[2]; c.by = x[3]; } paint(c); });
    r.wrong.forEach(function (x) { var c = cells[x[0] + '|' + x[1]]; c.no = x[2]; paint(c); });
    keep(); totals(); status();
    if (all().some(ready)) soon(100); // tapped while it was being saved
  }
  function failed(text, again) { bad = text; keep(); status(); if (again) retry = setTimeout(function () { bad = ''; send(); }, 15000); }
  window.addEventListener('online', function () { if (bad) { bad = ''; send(); } });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden' && auto) send(); });
  // Leaving right after a tap: the last ones go along without waiting for an answer. They stay on this device too, in case they do not arrive.
  window.addEventListener('beforeunload', function (e) {
    if (leaving) return;
    var l = all().filter(ready), wait = all().some(open);
    if (wait && !sending && !bad && l.length === all().filter(open).length && navigator.sendBeacon && navigator.sendBeacon(D.url, body(l.map(function (c) { var t = [c.s, c.i, c.val, c.was, c.tried.slice()]; c.tried.push(c.val); return t; })))) { keep(); return; }
    if (wait || (used && fromTable().length)) { e.preventDefault(); e.returnValue = ''; }
  });

  /* ---- the phone is turned, or the window made wider: the table takes over ---- */
  var used = false;
  function boxes() { return table ? [].slice.call(table.querySelectorAll('select[data-s]')) : []; }
  function fromTable() { return boxes().filter(function (s) { return s.value !== s.dataset.was; }); }
  function turn() {
    if (small.matches) {
      fromTable().forEach(function (s) { var c = cells[s.dataset.s + '|' + s.dataset.i]; if (c && s.value !== c.val) { c.val = s.value; c.hold = false; } });
      used = true; if (table) table.removeAttribute('data-guard'); // this page asks by itself now
      draw(); if (all().some(ready) && may()) { keep(); soon(600); }
    } else if (used) boxes().forEach(function (s) { var c = cells[s.dataset.s + '|' + s.dataset.i]; if (!c) return; s.value = c.val; s.dataset.was = c.was; });
  }
  if (table) table.addEventListener('submit', function () { leaving = true; });
  if (small.addEventListener) small.addEventListener('change', turn); else small.addListener(turn);

  try { how = localStorage.getItem('rinda-ratings-how') === 'pupil' ? 'pupil' : 'item'; } catch (e) { /* skill by skill */ }
  ['item', 'pupil'].forEach(function (m) { var h = how; how = m; var k = 0; while (k < steps().length - 1 && !left(k)) k++; place[m] = left(k) ? k : 0; how = h; }); // the first one that is not finished
  try { var p = JSON.parse(sessionStorage.getItem(KEY + '|at') || 'null'); if (p && performance.getEntriesByType('navigation')[0].type !== 'navigate') ['item', 'pupil'].forEach(function (m) { if (p[m] < (m === 'item' ? D.items : D.pupils).length) place[m] = p[m]; }); } catch (e) { /* from the first */ }
  if (small.matches) turn();
  mode(how); restore();
});
</script>
HTML;
    }
}
