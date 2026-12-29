<?php
/**
 * The scheme of work a person may change: 14 weeks, on a phone as cards that open, on a wider screen as a list.
 * Used by ln_scheme_html() and ln_scheme_post() in lesson-notes-ui.php.
 *
 * Only the weeks somebody changed are sent, each with what it was when the page opened. A week somebody else has saved
 * meanwhile is not written over: it comes back and the person chooses.
 */
require_once __DIR__ . '/lesson-notes.php';

if (!function_exists('scheme_weeks_save')) {
    define('SCHEME_TOPIC_MOST', 255);
    define('SCHEME_DETAILS_MOST', 5000);

    function scheme_term_name(int $term): string
    {
        return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? '';
    }

    /** As it is compared and kept: no spaces at the ends, a topic on one line. @return array{0: string, 1: string} */
    function scheme_clean($pair): array
    {
        $pair = is_array($pair) ? array_values($pair) : [];
        // Hard spaces too (text pasted from Word), as the page's script does: else an untouched week looks changed by somebody else.
        $trim = static fn(string $v): string => preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/uD', '', $v) ?? trim($v);
        $text = static fn($v): string => $trim(str_replace(["\r\n", "\r"], "\n", is_scalar($v) ? (string) $v : ''));
        $topic = $text($pair[0] ?? '');
        return [$trim(preg_replace('/\s*\n\s*/u', ' ', $topic) ?? $topic), $text($pair[1] ?? '')];
    }

    /**
     * $rows: week => [[topic, details] as it was, [topic, details] now, [[topic, details] sent before without an answer, ...]].
     * A week without a topic is taken out, as before.
     * @return array{saved: array, changed: array, wrong: array, log: string[]} by week; changed also says who saved it
     */
    function scheme_weeks_save(PDO $pdo, int $classId, int $subjectId, int $term, array $rows, int $by, string $byType): array
    {
        if ($term < 1 || $term > 3) {
            throw new RuntimeException('Choose a term.');
        }
        $out = ['saved' => [], 'changed' => [], 'wrong' => [], 'log' => []];
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM subjects WHERE id = ? FOR UPDATE')->execute([$subjectId]); // one save at a time for this subject
            $have = ln_scheme($pdo, $classId, $subjectId, $term);
            $up = $pdo->prepare('INSERT INTO scheme_of_work (class_id, subject_id, term, week, topic, details, updated_by, updated_by_type)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE topic = VALUES(topic), details = VALUES(details), updated_by = VALUES(updated_by), updated_by_type = VALUES(updated_by_type)');
            $del = $pdo->prepare('DELETE FROM scheme_of_work WHERE class_id = ? AND subject_id = ? AND term = ? AND week = ?');
            foreach ($rows as $w => $r) {
                $w = (int) $w;
                if ($w < 1 || $w > LN_WEEKS || !is_array($r) || !is_array($r[1] ?? null)) {
                    continue;
                }
                $was = scheme_clean($r[0] ?? null);
                $new = scheme_clean($r[1]);
                $now = scheme_clean([$have[$w]['topic'] ?? '', $have[$w]['details'] ?? '']);
                $tried = array_map('scheme_clean', is_array($r[2] ?? null) ? array_slice($r[2], -20) : []);
                if ($new === $now) {
                    $out['saved'][$w] = $now;
                } elseif ($was !== $now && !in_array($now, $tried, true)) {
                    $out['changed'][$w] = [$now[0], $now[1], scheme_who($pdo, $have[$w] ?? null)];
                } elseif ($new[0] === '' && $new[1] !== '') {
                    $out['wrong'][$w] = 'Type a topic for this week. Without a topic its details cannot be saved.';
                } elseif (mb_strlen($new[0]) > SCHEME_TOPIC_MOST) {
                    $out['wrong'][$w] = 'This topic is too long. Please keep it under ' . SCHEME_TOPIC_MOST . ' letters.';
                } elseif (mb_strlen($new[1]) > SCHEME_DETAILS_MOST) {
                    $out['wrong'][$w] = 'These details are too long. Please keep them under ' . number_format(SCHEME_DETAILS_MOST) . ' letters.';
                } else {
                    if ($new[0] === '') {
                        $del->execute([$classId, $subjectId, $term, $w]);
                    } else {
                        $up->execute([$classId, $subjectId, $term, $w, $new[0], $new[1] !== '' ? $new[1] : null, $by, $byType]);
                    }
                    $out['saved'][$w] = $new;
                    $short = static fn(string $s): string => '"' . mb_strimwidth($s, 0, 60, '...') . '"';
                    $out['log'][] = "week $w " . ($new[0] === '' ? 'removed, it was ' . $short($now[0]) : ($now[0] === '' ? $short($new[0]) : ($now[0] !== $new[0] ? $short($now[0]) . ' changed to ' . $short($new[0]) : $short($new[0]) . ', new details')));
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            throw $e;
        }
        return $out;
    }

    /** Who saved a week last, in words. */
    function scheme_who(PDO $pdo, ?array $row): string
    {
        if (!$row) {
            return '';
        }
        if (($row['updated_by_type'] ?? '') !== 'staff') {
            return ($row['updated_by_type'] ?? '') === '' ? '' : 'The school office';
        }
        $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE id = ?");
        $st->execute([(int) $row['updated_by']]);
        return (string) $st->fetchColumn();
    }

    /** One line in the activity log. $v: the viewer of lesson-notes-ui.php. */
    function scheme_log(PDO $pdo, array $v, string $action, string $summary): void
    {
        require_once __DIR__ . '/activity-log.php';
        activity_log($pdo, ['staff' => 'staffs', 'super' => 'super-admin'][$v['kind']] ?? $v['kind'], (int) $v['id'], (string) ($v['name'] ?? ''), $action, 'academics/scheme.php', $summary);
    }

    function scheme_log_saved(PDO $pdo, array $v, array $subject, int $term, array $log): void
    {
        if ($log) {
            scheme_log($pdo, $v, 'Scheme of work saved', trim($subject['subject']) . ', ' . trim($subject['class']) . ', ' . scheme_term_name($term) . ': ' . implode('; ', $log) . '.');
        }
    }

    /** Answers the page's own script (ln_action=scheme_weeks) and ends the request. */
    function scheme_answer(PDO $pdo, array $v): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $say = static function (array $a, int $status = 200): void {
            http_response_code($status);
            echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };
        $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        if (!hash_equals(ln_ui_csrf(), $text('csrf_token'))) {
            $say(['success' => false, 'message' => 'Not saved. This page was open for a long time. Please press Save again.'], 419);
        }
        if ((int) $text('me') !== (int) $v['id']) { // signed in again as somebody else in another tab
            $say(['success' => false, 'message' => 'Not saved. Another person is signed in on this device now. Sign in as yourself, then open this page again.']);
        }
        $rows = json_decode($text('rows'), true);
        if (!is_array($rows) || !$rows) {
            $say(['success' => false, 'message' => 'Not saved. Please open the page again and try once more.'], 400);
        }
        try {
            $subject = ln_scheme_subject($pdo, $v, (int) $text('subject_id'), true);
            $r = scheme_weeks_save($pdo, (int) $subject['class_id'], (int) $subject['id'], (int) $text('term'), $rows, (int) $v['id'], $v['kind']);
        } catch (PDOException $e) {
            error_log('scheme of work: ' . $e->getMessage());
            $say(['success' => false, 'message' => 'Not saved. Something went wrong. Please try again.'], 500);
        } catch (RuntimeException $e) {
            $say(['success' => false, 'message' => 'Not saved. ' . $e->getMessage()], 403);
        }
        scheme_log_saved($pdo, $v, $subject, (int) $text('term'), $r['log']);
        $say(['success' => true, 'saved' => (object) $r['saved'], 'changed' => (object) $r['changed'], 'wrong' => (object) $r['wrong']]);
    }

    /** The form. $weeks: ln_scheme(). $now: this week's number when this is the current term, else 0. */
    function scheme_form_html(array $v, array $subject, int $term, array $weeks, int $now): string
    {
        $h = 'asg_h';
        $data = ['me' => (int) $v['id'], 'kind' => $v['kind'], 'subject' => (int) $subject['id'], 'term' => $term, 'url' => $v['self'], 'now' => $now, 'any' => (bool) $weeks];
        $seen = [];
        for ($w = 1; $w <= LN_WEEKS; $w++) {
            $seen[$w] = [(string) ($weeks[$w]['topic'] ?? ''), (string) ($weeks[$w]['details'] ?? '')];
        }
        ob_start(); ?>
<form method="post" class="card shadow-sm sw" id="schemeForm" data-guard data-token="<?= $h(ln_ui_csrf()) ?>">
  <input type="hidden" name="csrf_token" value="<?= $h(ln_ui_csrf()) ?>"><input type="hidden" name="ln_action" value="scheme_save">
  <input type="hidden" name="subject_id" value="<?= (int) $subject['id'] ?>"><input type="hidden" name="term" value="<?= $term ?>">
  <input type="hidden" name="seen" value="<?= $h((string) json_encode($seen, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
  <div class="card-header sw-title"><strong><?= $h($subject['subject'] . ' – ' . $subject['class'] . ', ' . scheme_term_name($term)) ?></strong><span id="swCount" role="status"></span></div>
  <div class="sw-heads" aria-hidden="true"><span>Week</span><span>Topic</span><span>Details</span></div>
  <?php for ($w = 1; $w <= LN_WEEKS; $w++): [$t, $d] = $seen[$w]; ?>
  <section class="sw-week<?= $w === $now ? ' is-now' : '' ?>" data-week="<?= $w ?>" aria-label="Week <?= $w ?>">
    <span class="sw-no">Week <?= $w ?><?= $w === $now ? '<small>This week</small>' : '' ?></span>
    <button type="button" class="sw-head" aria-expanded="false" aria-controls="sw<?= $w ?>"><b>Week <?= $w ?><?= $w === $now ? '<small>This week</small>' : '' ?></b><span class="sw-name"><?= $h($t) ?></span><em class="sw-tag"></em></button>
    <div class="sw-body" id="sw<?= $w ?>">
      <div class="sw-f"><label for="swt<?= $w ?>">Topic<span class="sr-only"> of week <?= $w ?></span></label><textarea class="form-control sw-topic" id="swt<?= $w ?>" name="topic[<?= $w ?>]" rows="1" maxlength="<?= SCHEME_TOPIC_MOST ?>" enterkeyhint="next"><?= $h($t) ?></textarea></div>
      <div class="sw-f"><label for="swd<?= $w ?>">Details<span class="sr-only"> of week <?= $w ?></span></label><textarea class="form-control sw-details" id="swd<?= $w ?>" name="details[<?= $w ?>]" rows="1" maxlength="<?= SCHEME_DETAILS_MOST ?>"><?= $h($d) ?></textarea></div>
      <div class="sw-say"></div>
      <div class="sw-move"><?php if ($w > 1): ?><button type="button" class="btn btn-secondary" data-to="<?= $w - 1 ?>"><i class="fe fe-chevron-left mr-1" aria-hidden="true"></i>Week <?= $w - 1 ?></button><?php endif; ?><?php if ($w < LN_WEEKS): ?><button type="button" class="btn btn-secondary" data-to="<?= $w + 1 ?>">Week <?= $w + 1 ?><i class="fe fe-chevron-right ml-1" aria-hidden="true"></i></button><?php endif; ?></div>
    </div>
  </section>
  <?php endfor; ?>
  <p class="sw-help">Leave the topic empty for a week with no lesson, like exams.</p>
  <noscript><div class="card-footer"><button class="btn btn-primary">Save scheme</button></div></noscript>
  <div class="mark-bar sw-bar no-print" id="swBar" data-no-busy hidden><p role="status"></p><button type="submit" class="btn btn-primary">Save</button></div>
</form>
<div id="swKept" class="alert alert-info" hidden></div>
<script type="application/json" id="swData"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <?php
        return ob_get_clean() . scheme_form_style() . scheme_form_script();
    }

    function scheme_form_style(): string
    {
        return <<<'HTML'
<style>
.sw{overflow:visible}
.sw p{margin:0}
.sw-title{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.25rem 1rem}.sw-title span{font-size:.875rem;color:var(--text-2)}
.sw-heads,.sw-week{display:grid;grid-template-columns:5.5rem minmax(0,1fr);gap:0 1rem;padding:.625rem 1.25rem;border-top:1px solid var(--border)}
.sw-heads{grid-template-columns:5.5rem minmax(0,2fr) minmax(0,3fr);padding-top:.5rem;padding-bottom:.5rem;border-top:0;background:var(--surface-2);font-size:.875rem;font-weight:500;color:var(--text-2)}
.sw-body{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,3fr);gap:.5rem 1rem;align-items:start}
.sw-no{padding-top:.5rem;white-space:nowrap}.sw-no small{display:block;color:var(--accent-text);font-weight:500}
.sw-week[data-state=edit]{box-shadow:inset 4px 0 0 var(--warn)}.sw-week[data-state=bad]{box-shadow:inset 4px 0 0 var(--bad)}
.sw-f label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
.sw textarea.form-control{min-height:2.5rem;padding-top:.5rem;padding-bottom:.5rem;line-height:1.45;resize:none;overflow:hidden}
.sw-head,.sw-move{display:none}
.sw-say{grid-column:1/-1;font-size:.875rem;color:var(--bad-text)}.sw-say:empty{display:none}
.sw-say q{display:block;color:var(--text);white-space:pre-line;overflow-wrap:anywhere;quotes:none}.sw-say .link-btn{min-height:44px;margin-right:1.25rem}
.sw-help{padding:.75rem 1.25rem;border-top:1px solid var(--border);font-size:.875rem;color:var(--text-2)}
.mark-bar.sw-bar{border-color:var(--border-2);background:var(--surface);color:var(--text)}
.mark-bar.sw-bar.is-ok p{color:var(--ok-text)}.mark-bar.sw-bar.is-bad{border-color:var(--bad-line);background:var(--bad-bg);color:var(--bad-text)}
.sw-bar .btn{min-height:44px;min-width:6rem}.sw-bar .btn[aria-disabled=true]{opacity:.55}
@media screen and (max-width:767.98px){
  .sw.card{border:0;background:transparent;box-shadow:none!important}
  .sw .sw-title{padding:0 0 .75rem;border:0;background:transparent}
  .sw-heads,.sw-no{display:none!important}
  .sw-week{display:block;margin-bottom:.5rem;padding:0;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface);scroll-margin-top:calc(var(--top-h) + .75rem)}
  .sw-week.is-open{border-color:var(--border-2)}
  .sw-head{display:grid;grid-template-columns:4.5rem minmax(0,1fr) auto;gap:.125rem .75rem;align-items:start;width:100%;min-height:52px;padding:.875rem 1rem;border:0;border-radius:inherit;background:transparent;color:var(--text);font:inherit;text-align:left}
  .sw-head b{font-weight:600;white-space:nowrap}.sw-head small{display:block;color:var(--accent-text);font-weight:500}
  .sw-name{overflow-wrap:anywhere}.sw-name:empty::before{content:"No topic yet";color:var(--text-2)}
  .is-open .sw-name{visibility:hidden;height:1.5em;overflow:hidden}
  .sw-tag{font-style:normal;font-size:.875rem;color:var(--warn-text)}
  .sw-tag:empty::before{content:"";display:block;width:8px;height:8px;margin:.375rem .25rem 0;border:solid var(--text-3);border-width:0 2px 2px 0;transform:rotate(45deg)}
  .is-open .sw-tag:empty::before{transform:rotate(-135deg);margin-top:.625rem}
  .sw-body{display:block;padding:0 1rem 1rem}
  .sw-js .sw-week:not(.is-open) .sw-body{display:none}
  .sw-f{margin-bottom:.75rem}.sw-f label{position:static;width:auto;height:auto;clip:auto;margin:0 0 .25rem;font-size:.875rem;font-weight:500}
  .sw textarea.form-control{min-height:3rem;font-size:1rem}.sw textarea.sw-details{min-height:6rem}
  .sw-say{margin-bottom:.75rem}
  .sw-move{display:flex;gap:.5rem}.sw-move .btn{flex:1 1 0;min-height:44px}
  .sw-help{padding:.25rem 0 .5rem;border:0}
}
#schemeForm [data-state=bad] .sw-tag{color:var(--bad-text)}
#swKept .link-btn{display:block;min-height:44px}
#nerdcTopics .disabled{background:transparent;color:var(--text-2)}
@media print{.sw{display:none}}
</style>
HTML;
    }

    /**
     * What is typed waits for Save, and is kept on this device meanwhile: a lost connection, an ended session or a closed page
     * loses nothing. The key holds the person's number, so nobody else who signs in on the phone sees it.
     */
    function scheme_form_script(): string
    {
        return <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var D = JSON.parse(document.getElementById('swData').textContent), form = document.getElementById('schemeForm'), bar = document.getElementById('swBar'), told = bar.querySelector('p'), go = bar.querySelector('button'), kept = document.getElementById('swKept');
  var KEY = 'rinda-scheme|' + location.pathname + '|' + D.me + '|' + D.subject + '|' + D.term, OLD = 14 * 24 * 3600 * 1000, token = form.getAttribute('data-token'), small = window.matchMedia('(max-width:767.98px)');
  var sending = false, bad = '', ok = false, offline = false, timer = 0, weeks;

  function clean(v) { return String(v).replace(/\r\n?/g, '\n').trim(); }
  function line(v) { return clean(v).replace(/\s*\n\s*/g, ' '); }
  function same(a, b) { return a[0] === b[0] && a[1] === b[1]; }
  function count(n) { return n + (n === 1 ? ' week' : ' weeks'); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function link(text, fn) { var b = el('button', 'link-btn', text); b.type = 'button'; b.addEventListener('click', fn); return b; }
  // was: the week on the server as far as this page knows; now: what somebody else has saved, waiting for a choice; why: what the server said is wrong
  weeks = [].map.call(form.querySelectorAll('.sw-week'), function (e) {
    var t = e.querySelector('.sw-topic'), d = e.querySelector('.sw-details');
    if (t.value !== t.defaultValue) t.value = t.defaultValue; if (d.value !== d.defaultValue) d.value = d.defaultValue; // the browser's own memory is not what is saved
    return { n: +e.getAttribute('data-week'), el: e, t: t, d: d, was: [line(t.value), clean(d.value)], now: null, why: '', tried: [] };
  });
  function val(w) { return [line(w.t.value), clean(w.d.value)]; }
  function dirty(w) { return !same(val(w), w.was); }
  function week(n) { return weeks[n - 1]; }
  function grow(i) { if (!i.offsetParent) return; i.style.height = 'auto'; i.style.height = (i.scrollHeight + 2) + 'px'; }

  function paint(w) {
    var d = dirty(w), b = w.now || w.why, tag = w.el.querySelector('.sw-tag'), name = w.el.querySelector('.sw-name'), t = b ? 'Check' : d ? 'Not saved' : '';
    w.el.setAttribute('data-state', b ? 'bad' : d ? 'edit' : '');
    if (tag.textContent !== t) tag.textContent = t;
    if (name.textContent !== val(w)[0]) name.textContent = val(w)[0];
  }
  function say(w) {
    var s = w.el.querySelector('.sw-say');
    s.textContent = '';
    if (w.why) s.textContent = w.why;
    if (!w.now) return;
    var empty = !w.now[0] && !w.now[1];
    s.appendChild(document.createTextNode((w.by || 'Somebody else') + (empty ? ' has emptied this week since you opened it. ' : ' has saved this week since you opened it:')));
    if (!empty) s.appendChild(el('q', '', w.now.filter(Boolean).join('\n')));
    s.appendChild(link('Keep mine', function () { w.was = w.now; w.now = null; say(w); changed(w); }));
    s.appendChild(link(empty ? 'Leave it empty' : 'Use theirs', function () { w.t.value = w.now[0]; w.d.value = w.now[1]; w.was = w.now; w.now = null; say(w); grow(w.t); grow(w.d); changed(w); }));
  }
  function status() {
    var n = weeks.filter(dirty).length, b = weeks.filter(function (w) { return w.now || w.why; }).length, t, cls = '', full = weeks.filter(function (w) { return w.was[0]; }).length;
    if (sending) t = 'Saving\u2026';
    else if (bad) { t = bad; cls = 'is-bad'; }
    else if (b) { t = count(b) + ' to check'; cls = 'is-bad'; }
    else if (n) t = count(n) + ' not saved yet';
    else { t = ok ? '\u2713 Everything is saved' : 'No changes yet'; cls = ok ? 'is-ok' : ''; }
    if (told.textContent !== t) told.textContent = t;
    bar.className = 'mark-bar sw-bar no-print ' + cls; bar.hidden = !small.matches && !sending && !n && !b && !bad && !ok; // on a phone always there
    document.body.classList.toggle('has-mark-bar', !bar.hidden);
    go.textContent = sending ? 'Saving\u2026' : bad ? 'Try again' : 'Save';
    go.setAttribute('aria-disabled', sending || !n ? 'true' : 'false');
    document.getElementById('swCount').textContent = full + ' of ' + weeks.length + ' weeks have a topic';
    if (n) form.setAttribute('data-guard', 'unsaved'); else form.removeAttribute('data-guard'); // form-guard.js asks before the page is left
  }
  function changed(w) { if (!sending) bad = ''; paint(w); status(); if (!timer) timer = setTimeout(keep, 400); }

  /* ---- the cards on a phone ---- */
  function open(n, type) {
    weeks.forEach(function (w) { var on = w.n === n; w.el.classList.toggle('is-open', on); w.el.querySelector('.sw-head').setAttribute('aria-expanded', on ? 'true' : 'false'); });
    if (!n) return;
    var w = week(n);
    grow(w.t); grow(w.d);
    if (!small.matches) return;
    if (type) w.t.focus({ preventScroll: true });
    w.el.scrollIntoView({ block: 'start', behavior: 'auto' });
  }
  var typing = false;
  form.addEventListener('pointerdown', function (e) { if (e.target.closest('.sw-move')) typing = !!(document.activeElement && document.activeElement.matches('.sw textarea')); });
  form.addEventListener('click', function (e) {
    var to = e.target.closest('[data-to]'), head = e.target.closest('.sw-head');
    if (to) { open(+to.getAttribute('data-to'), typing); typing = false; } // the keyboard stays for somebody who is typing
    else if (head) { var w = head.closest('.sw-week'); if (w.classList.contains('is-open')) open(0); else open(+w.getAttribute('data-week')); }
  });
  form.addEventListener('input', function (e) {
    var s = e.target.closest('.sw-week'), w = s && week(+s.getAttribute('data-week'));
    if (!w) return;
    if (w.why) { w.why = ''; say(w); }
    grow(e.target); changed(w);
  });
  form.addEventListener('keydown', function (e) { // a topic is one line: Enter goes on to the details
    if (e.key === 'Enter' && !e.isComposing && e.target.matches('.sw-topic')) { e.preventDefault(); e.target.closest('.sw-week').querySelector('.sw-details').focus(); }
  });
  window.addEventListener('resize', function () { status(); weeks.forEach(function (w) { grow(w.t); grow(w.d); }); });

  /* ---- a topic from the curriculum list: the open week when it is empty, else the first empty one ---- */
  window.schemePut = function (topic, details) {
    var on = weeks.filter(function (w) { return small.matches && w.el.classList.contains('is-open') && !w.t.value.trim(); })[0], w = on || weeks.filter(function (w) { return !w.t.value.trim(); })[0];
    if (!w) { alert('Every week already has a topic. Clear a week first.'); return false; }
    w.t.value = String(topic).slice(0, 255); if (!w.d.value.trim()) w.d.value = details;
    if (small.matches) { if (window.rindaToast) rindaToast('Put in week ' + w.n + '. Press Save when you are ready.', 'ok'); } else { grow(w.t); grow(w.d); w.t.focus(); }
    grow(w.t); grow(w.d); changed(w);
    return true;
  };

  /* ---- kept on this device until it is saved ---- */
  function keep() {
    clearTimeout(timer); timer = 0;
    var rows = {}, any = false;
    weeks.forEach(function (w) { if (dirty(w)) { rows[w.n] = [w.was, [w.t.value, w.d.value], w.tried]; w.kept = any = true; } });
    try {
      var d = JSON.parse(localStorage.getItem(KEY) || 'null');
      weeks.forEach(function (w) { if (d && d.rows && d.rows[w.n] && !w.kept) { rows[w.n] = d.rows[w.n]; any = true; } }); // typed in another tab
      if (any) localStorage.setItem(KEY, JSON.stringify({ at: Date.now(), rows: rows })); else localStorage.removeItem(KEY);
    } catch (e) { /* no room or not allowed: the page still works */ }
  }
  function restore() {
    var i, k, d = null, back = [];
    try {
      for (i = localStorage.length - 1; i >= 0; i--) { // old ones are thrown away
        k = localStorage.key(i);
        if (k && k.indexOf('rinda-scheme|') === 0) { d = JSON.parse(localStorage.getItem(k) || '{}'); if (!(d.at > Date.now() - OLD)) localStorage.removeItem(k); }
      }
      d = JSON.parse(localStorage.getItem(KEY) || 'null');
    } catch (e) { d = null; }
    if (!d || !d.rows) return;
    weeks.forEach(function (w) {
      var r = d.rows[w.n], now = w.was, was;
      if (r) w.kept = true;
      if (!r || same([line(r[1][0]), clean(r[1][1])], now)) return;
      w.t.value = r[1][0]; w.d.value = r[1][1]; w.tried = r[2] || []; back.push(w);
      was = [line(r[0][0]), clean(r[0][1])];
      if (!same(was, now) && !w.tried.some(function (t) { return same(t, now); })) { w.was = was; w.now = now; say(w); }
    });
    if (!back.length) return keep();
    var x = new Date(d.at);
    kept.textContent = 'We kept what you typed for ' + count(back.length) + ' and did not save (' + x.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][x.getMonth()] + ', ' + x.getHours() + ':' + ('0' + x.getMinutes()).slice(-2) + '). Check it, then press Save. ';
    kept.appendChild(link('Throw it away', function () {
      if (!confirm('Throw away what you typed and did not save?')) return;
      back.forEach(function (w) { var v = w.now || w.was; w.t.value = v[0]; w.d.value = v[1]; w.was = v; w.now = null; say(w); paint(w); grow(w.t); grow(w.d); });
      kept.hidden = true; keep(); status();
    }));
    form.parentNode.insertBefore(kept, form); kept.hidden = false;
    return back[0].n;
  }

  /* ---- saving ---- */
  form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
  function save(renewed) {
    if (sending) return;
    var l = weeks.filter(function (w) { return dirty(w) && !w.now; }), gone;
    if (!l.length) { l = weeks.filter(function (w) { return w.now || w.why; }); if (l.length) show(l[0]); bad = ''; return status(); }
    gone = l.filter(function (w) { var v = val(w); return !v[0] && !v[1]; });
    if (gone.length && !renewed && !confirm((gone.length === 1 ? 'Week ' + gone[0].n + ' is empty now. ' : 'Weeks ' + gone.map(function (w) { return w.n; }).join(', ') + ' are empty now. ') + 'Remove what was saved there?')) return;
    sending = true; bad = ''; offline = false;
    var rows = {}, sent = {};
    // Without an answer nobody knows whether it was saved, so what was sent is remembered: finding it there is no conflict.
    l.forEach(function (w) { sent[w.n] = val(w); rows[w.n] = [w.was, sent[w.n], w.tried.slice()]; w.why = ''; say(w); w.tried = w.tried.concat([sent[w.n]]).slice(-10); });
    keep(); status();
    var stop = window.AbortController ? new AbortController() : null, late = setTimeout(function () { if (stop) stop.abort(); }, 40000);
    fetch(D.url, { method: 'POST', credentials: 'same-origin', signal: stop ? stop.signal : undefined, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ ln_action: 'scheme_weeks', csrf_token: token, me: D.me, subject_id: D.subject, term: D.term, rows: JSON.stringify(rows) }) }).then(function (r) {
      return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) { /* a sign-in page */ } return { status: r.status, j: j }; });
    }).then(function (r) {
      clearTimeout(late); sending = false;
      if (r.status === 419 && renewed !== true) return renew();
      if (r.status === 401 || !r.j) return failed(r.status >= 500 ? 'Not saved. Something went wrong. What you typed is kept.' : 'Not saved. You are signed out. Sign in again in another tab, then press Try again. What you typed is kept.');
      if (!r.j.success) return failed(r.j.message || 'Not saved. Please try again.');
      answer(sent, r.j);
    }, function () { clearTimeout(late); sending = false; offline = true; failed('Not saved. No connection. What you typed is kept on this device.'); });
  }
  function failed(text) { bad = text; keep(); status(); }
  window.addEventListener('online', function () { // an emptied week waits for the person: taking it out is asked first
    if (bad && offline && !weeks.some(function (w) { var v = val(w); return dirty(w) && !v[0] && !v[1]; })) save(true);
  });
  // Signed in again since this page was opened: take the new key and go on.
  function renew() {
    sending = true;
    fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).catch(function () { return ''; }).then(function (html) {
      var m = /id="schemeForm"[^>]*data-token="([0-9a-f]{16,})"/.exec(html);
      sending = false;
      if (!m) return failed('Not saved. You are signed out. Sign in again in another tab, then press Try again. What you typed is kept.');
      token = m[1]; [].forEach.call(document.querySelectorAll('input[name=csrf_token]'), function (i) { i.value = token; }); save(true);
    });
  }
  function show(w) { open(w.n); w.el.scrollIntoView({ block: 'center' }); }
  function answer(sent, r) {
    var n, w, look = null;
    for (n in sent) {
      w = week(+n);
      if (r.saved[n]) {
        w.was = r.saved[n]; w.tried = [];
        var out = document.querySelectorAll('[data-print-week="' + n + '"] td'); // the paper version
        if (out.length) { out[1].textContent = w.was[0] || '\u2013'; out[2].textContent = w.was[1]; }
      } else if (r.changed[n]) { w.tried = []; w.now = r.changed[n].slice(0, 2); w.by = r.changed[n][2]; look = look || w; }
      else if (r.wrong[n]) { w.tried = []; w.why = r.wrong[n]; look = look || w; }
      say(w); paint(w);
    }
    ok = true; keep(); status();
    if (look) return show(look);
    if (!weeks.some(dirty)) { kept.hidden = true; if (!D.any) { try { sessionStorage.setItem(KEY, '1'); } catch (e) { /* only the word is missing */ } location.reload(); } } // the first save: Print and Copy show now
  }
  window.addEventListener('pagehide', function () { if (timer) keep(); });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden' && timer) keep(); });

  form.classList.add('sw-js');
  try { if (sessionStorage.getItem(KEY)) { ok = true; sessionStorage.removeItem(KEY); } } catch (e) { /* not allowed here */ }
  var first = restore();
  weeks.forEach(function (w) { paint(w); grow(w.t); grow(w.d); });
  var start = first || D.now || (weeks.filter(function (w) { return !w.was[0]; })[0] || weeks[0]).n;
  weeks.forEach(function (w) { var on = w.n === start; w.el.classList.toggle('is-open', on); w.el.querySelector('.sw-head').setAttribute('aria-expanded', on ? 'true' : 'false'); if (on) { grow(w.t); grow(w.d); } });
  status();
});
</script>
HTML;
    }
}
