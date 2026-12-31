<?php
/**
 * Ready-made notes on the pages a teacher already knows: "Start from a ready-made note" on the New lesson note form and
 * "Fill from the ready-made plan" on the scheme of work. The library itself: lesson-library-ui.php.
 */
require_once __DIR__ . '/lesson-library.php';

if (!function_exists('lib_form_open')) {
    /**
     * What the form opens with: ['id' => the ready-made note its text came from, 'fields' => boxes to fill, 'banner'].
     * ?new=1&library=<id>&subject_id=&term=&week= fills the form; nothing is saved by that.
     */
    function lib_form_open(PDO $pdo, array $v, ?array $n, array $typed, ?array $draft, array $subjects): array
    {
        $out = ['id' => '', 'fields' => [], 'banner' => ''];
        if ($typed || $draft) {
            $out['id'] = lib_id($typed ? $typed['library_id'] ?? '' : (json_decode((string) $draft['data'], true) ?: [])['library_id'] ?? '');
            if ($out['id'] === '' && !$n && !empty($draft['note_id'])) { // changes typed for an approved note go on as a new one: with its diagrams
                $out['id'] = lib_origin_id($pdo, (int) $draft['note_id']);
            }
            return $out;
        }
        if ($n || !isset($_GET['library']) || !lib_open($pdo)) {
            return $out;
        }
        $note = lib_note($_GET['library']);
        if (!$note) {
            $out['banner'] = '<div class="alert alert-warning">That ready-made note is not here any more. <a href="lesson-library.php">See the ready-made notes</a></div>';
            return $out;
        }
        $num = static fn(string $k, int $most, int $else): int => is_scalar($_GET[$k] ?? null) && (int) $_GET[$k] >= 1 && (int) $_GET[$k] <= $most ? (int) $_GET[$k] : $else;
        $subject = $num('subject_id', PHP_INT_MAX, 0);
        $mine = array_map('intval', array_column($subjects, 'id'));
        if (!in_array($subject, $mine, true)) {
            $fits = lib_fits(lib_files_for($pdo, $subjects, (int) $v['id']), $note['file']);
            $subject = count($fits) === 1 ? $fits[0] : 0;
        }
        $term = $num('term', 3, $note['term']);
        $week = $num('week', LN_WEEKS, $note['week']);
        $have = $subject ? lib_have($pdo, (int) $v['id'])[$subject][$term][$week] ?? null : null;
        $out['id'] = $note['id'];
        $out['fields'] = lib_fields($note) + ['subject_id' => $subject, 'term' => $term, 'week' => $week];
        $out['banner'] = '<div class="alert alert-info">This is a ready-made note: ' . asg_h(lib_label($note['file'])) . '. Read it through and make it fit your class. It is not one of your notes until you save it.</div>'
            . ($have ? '<div class="alert alert-warning">You already have a note for this week: <a href="' . asg_h($v['notes'] . '?id=' . $have['id']) . '">' . asg_h($have['topic']) . '</a> (' . asg_h(LN_STATUSES[$have['status']] ?? $have['status']) . '). If you save this one, you have two.</div>' : '');
        return $out;
    }

    /** The box on the form. Its own fields belong to no form, so that they are never sent or counted as typed. */
    function lib_form_box(PDO $pdo): string
    {
        if (!lib_open($pdo)) {
            return '';
        }
        return <<<'HTML'
<div class="lib-box" id="lnLib"><div class="lib-box-say"><strong>Start from a ready-made note</strong><p id="lnLibSay" role="status">Choose the subject, term and week above. If there is a ready-made note for it, you see it here.</p></div>
  <select class="custom-select" id="lnLibPick" form="lnLibNone" aria-label="Ready-made note" hidden></select>
  <div class="lib-box-do"><button type="button" class="btn btn-secondary" id="lnLibUse" hidden>Fill the form with it</button><a class="btn btn-link" id="lnLibRead" target="_blank" rel="noopener" hidden>Read it first</a></div></div>
<style>
.lib-box{display:grid;gap:.75rem;margin:0 0 1.25rem;padding:1rem;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface-2)}
.lib-box p{margin:.125rem 0 0;color:var(--text-2);font-size:.875rem}.lib-box select{min-width:0;max-width:100%;min-height:44px}
.lib-box-do{display:flex;flex-wrap:wrap;gap:.5rem}.lib-box-do .btn{min-height:44px;display:inline-flex;align-items:center;justify-content:center}.lib-box [hidden]{display:none!important}
@media (max-width:480px){.lib-box-do .btn{flex:1 1 auto}}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function by(id) { return document.getElementById(id); }
  var s = by('lnSubject'), t = by('lnTerm'), w = by('lnWeek'), say = by('lnLibSay'), pick = by('lnLibPick'), use = by('lnLibUse'), read = by('lnLibRead'), form = by('lnForm'), from = form.elements.library_id;
  var KEYS = ['objectives', 'materials', 'previous_knowledge', 'introduction', 'presentation', 'evaluation', 'conclusion', 'assignment'], TERMS = ['', 'First Term', 'Second Term', 'Third Term'], seen = {}, shown = '', filled = '', minutes = '';
  function get(url) { return fetch('lesson-library.php?' + url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function box(k) { return form.elements[k]; }
  function link(text, url) { var a = document.createElement('a'); a.href = url; a.textContent = text; return a; }
  function state() { return ['topic', 'subtopic'].concat(KEYS).map(function (k) { return box(k).value.trim(); }).join('\u0001'); }
  function list(d) { /* all notes of this subject, by term */
    pick.textContent = '';
    pick.add(new Option('Choose a note\u2026', ''));
    [1, 2, 3].forEach(function (n) {
      var g = document.createElement('optgroup'); g.label = TERMS[n];
      d.notes.forEach(function (x) { if (x[1] === n) g.appendChild(new Option('Week ' + x[2] + ': ' + x[3] + (x[4] ? ' \u2013 ' + x[4] : '') + (x[6] ? ' \u00b7 Read first' : ''), x[0])); });
      if (g.children.length) pick.appendChild(g);
    });
  }
  function buttons() {
    use.hidden = read.hidden = !pick.value;
    if (pick.value) read.href = 'lesson-library.php?id=' + encodeURIComponent(pick.value) + '&subject=' + s.value;
  }
  function paint(d) {
    if (d.id !== s.value) return;
    if (!d.ok) { say.textContent = d.error || 'The ready-made notes cannot be shown now. You can write your own.'; pick.hidden = true; pick.value = ''; return buttons(); }
    if (!d.notes.length) {
      say.textContent = 'We do not know which ready-made notes fit this subject. '; say.appendChild(link('Choose them', 'lesson-library.php?subject=' + s.value));
      pick.hidden = true; pick.textContent = ''; return buttons();
    }
    if (shown !== s.value) { list(d); shown = s.value; }
    var hit = d.notes.filter(function (x) { return x[1] === +t.value && x[2] === +w.value; })[0];
    pick.hidden = false; pick.value = hit ? hit[0] : '';
    say.textContent = hit ? 'There is one for this week' + (d.version ? ' (' + d.version + ')' : '') + ':' : w.value ? 'There is none for this week. You can take another one of ' + d.label + ':' : 'Choose the week, or take a note of ' + d.label + ' here:';
    buttons();
  }
  function look() {
    var id = s.value;
    if (!id) { pick.hidden = true; pick.value = ''; return buttons(); }
    if (seen[id]) return paint(seen[id]);
    get('find=' + id).then(function (d) { d.id = id; if (d.ok) seen[id] = d; paint(d); }, function () { paint({ id: id, ok: false, error: 'The ready-made notes cannot be reached. Check your connection; you can write your own.' }); });
  }
  function put(d) {
    ['topic', 'subtopic'].concat(KEYS).forEach(function (k) { box(k).value = d.fields[k] || ''; });
    if (!box('duration').value.trim() || box('duration').value === minutes) box('duration').value = minutes = d.fields.duration || ''; /* typed minutes stay */
    if (!w.value) { t.value = d.term; w.value = d.week; }
    from.value = d.id;
    if (window.rindaFigs) rindaFigs(d.figures);
    if (window.rindaCare) rindaCare(d.id, d.care);
    filled = state();
    form.dispatchEvent(new Event('input', { bubbles: true }));
    say.textContent = 'Filled in. Read it through and make it fit your class.';
    if (window.rindaToast) rindaToast('The form is filled in. Nothing goes to the school until you submit it.', 'ok');
  }
  pick.addEventListener('change', buttons);
  use.addEventListener('click', function () {
    if (use.disabled || !pick.value) return;
    use.disabled = true;
    get('note=' + encodeURIComponent(pick.value)).then(function (d) {
      if (!d.ok) { say.textContent = d.error || 'This note cannot be opened now.'; return; }
      var topic = box('topic').value.trim(), typed = [box('subtopic').value].concat(KEYS.map(function (k) { return box(k).value; })).some(function (x) { return x.trim(); }) || topic && topic !== box('topic').dataset.auto;
      if (!typed || state() === filled) return put(d);
      return rindaAsk({ title: 'Replace what is in the form?', text: 'The ready-made note takes the place of the topic and all sections below.', yes: 'Replace', bad: true }).then(function (yes) { if (yes) put(d); });
    }).catch(function () { say.textContent = 'The note could not be fetched. Check your connection and try again.'; }).then(function () { use.disabled = false; });
  });
  form.addEventListener('input', function () { /* all emptied: what comes now is the teacher's own */
    if (from.value && !KEYS.some(function (k) { return box(k).value.trim(); })) from.value = '';
  }, true);
  [s, t, w].forEach(function (e) { e.addEventListener('change', look); });
  if (from.value) { filled = state(); minutes = box('duration').value; }
  look();
});
</script>
HTML;
    }

    // ------------------------------------------------------------ scheme of work

    /** [week => [topic, subtopic]] of one term of a file. */
    function lib_plan(string $file, int $term): array
    {
        $out = [];
        foreach (lib_index()[$file]['notes'] ?? [] as [$t, $w, $topic, $sub]) {
            if ($t === $term) {
                $out[$w] ??= [$topic, $sub];
            }
        }
        ksort($out);
        return $out;
    }

    /** Above the scheme: what would go into each week, and one button. */
    function lib_scheme_html(PDO $pdo, array $v, array $subject, int $term, array $weeks): string
    {
        if (!lib_open($pdo)) {
            return '';
        }
        $id = (int) $subject['id'];
        $file = lib_files_for($pdo, [$subject], $v['kind'] === 'staff' ? (int) $v['id'] : 0)[$id];
        $plan = lib_plan($file, $term);
        if (!$plan) {
            return $file !== '' ? '' : '<p class="small text-muted mb-3">Ready-made plan: we do not know which one fits this subject. <a href="lesson-library.php?subject=' . $id . '">Choose it</a></p>';
        }
        $free = array_diff_key($plan, $weeks);
        $n = count($free);
        $h = '<details class="block lib-plan" id="libPlan"><summary><strong>Fill from the ready-made plan</strong><small>' . asg_h(lib_label($file)) . ', ' . LIB_TERMS[$term] . ': '
            . ($n ? $n . ' empty week' . ($n === 1 ? '' : 's') . ' can be filled' : 'every week of the plan already has a topic here') . '</small></summary><ul class="rows">';
        foreach ($plan as $w => [$topic, $sub]) {
            $h .= '<li' . (isset($free[$w]) ? '' : ' class="is-full"') . '><b>Week ' . $w . '</b><span class="row-main">' . (isset($free[$w])
                ? asg_h($topic) . ($sub !== '' ? '<small>' . asg_h($sub) . '</small>' : '')
                : '<small>Stays as it is: ' . asg_h($weeks[$w]['topic']) . '</small>') . '</span></li>';
        }
        $h .= '</ul>';
        if ($n) {
            $h .= '<form method="post" class="lib-plan-do" action="' . asg_h($v['self']) . '"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '"><input type="hidden" name="ln_action" value="scheme_library">'
                . '<input type="hidden" name="subject_id" value="' . $id . '"><input type="hidden" name="term" value="' . $term . '"><input type="hidden" name="file" value="' . asg_h($file) . '">'
                . '<button class="btn btn-primary">Fill ' . $n . ' empty week' . ($n === 1 ? '' : 's') . '</button><span>Weeks that have a topic are not changed.</span></form>';
        }
        return $h . '</details><style>
.lib-plan>summary{display:block;position:relative;padding:.75rem 3rem .75rem 1.25rem;min-height:44px;cursor:pointer;list-style:none}.lib-plan>summary::-webkit-details-marker{display:none}
.lib-plan>summary::after{content:"";position:absolute;right:1.5rem;top:1.25rem;width:8px;height:8px;border:solid var(--text-3);border-width:0 2px 2px 0;transform:rotate(45deg)}.lib-plan[open]>summary::after{transform:rotate(-135deg);top:1.5rem}
.lib-plan small{display:block;color:var(--text-2);font-size:.875rem}.lib-plan .rows>li{align-items:flex-start;flex-wrap:nowrap}.lib-plan b{flex:0 0 4.5rem;font-weight:500}.lib-plan .row-main{flex:1 1 0;min-width:0;overflow-wrap:anywhere}.lib-plan .is-full b{color:var(--text-2)}
.lib-plan-do{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem;padding:1rem 1.25rem;border-top:1px solid var(--border);color:var(--text-2);font-size:.875rem}.lib-plan-do .btn{min-height:44px}
</style>';
    }

    /** Fills the empty weeks; a week that has something by now stays (scheme_weeks_save looks again). */
    function lib_scheme_post(PDO $pdo, array $v): void
    {
        require_once __DIR__ . '/scheme-form.php';
        $id = is_scalar($_POST['subject_id'] ?? null) ? (int) $_POST['subject_id'] : 0;
        $term = is_scalar($_POST['term'] ?? null) ? (int) $_POST['term'] : 0;
        try {
            if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(ln_ui_csrf(), $_POST['csrf_token'])) {
                throw new RuntimeException('Your session expired. Please try again.');
            }
            if (!lib_open($pdo)) {
                throw new RuntimeException('The ready-made notes are switched off at your school.');
            }
            $subject = ln_scheme_subject($pdo, $v, $id, true);
            $file = lib_files_for($pdo, [$subject], $v['kind'] === 'staff' ? (int) $v['id'] : 0)[$id];
            if ($term < 1 || $term > 3 || $file === '' || $file !== ($_POST['file'] ?? '')) {
                throw new RuntimeException('The ready-made plan of this subject is another one now. Please look at it again.');
            }
            $have = ln_scheme($pdo, (int) $subject['class_id'], $id, $term);
            $rows = array_map(static fn($p) => [null, $p], array_diff_key(lib_plan($file, $term), $have));
            $r = scheme_weeks_save($pdo, (int) $subject['class_id'], $id, $term, $rows, (int) $v['id'], $v['kind']);
            scheme_log_saved($pdo, $v, $subject, $term, $r['log']);
            $n = count($r['log']);
            ln_ui_flash($n ? "Filled $n week" . ($n === 1 ? '' : 's') . ' from the ready-made plan. Weeks that had a topic were not changed.' : 'Every week of the plan already has a topic here. Nothing was changed.', $n ? 'success' : 'info');
        } catch (PDOException $e) {
            error_log('scheme from the ready-made plan: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($v['self'] . '?subject_id=' . $id . '&term=' . $term);
    }
}
