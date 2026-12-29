<?php
/**
 * Class Management > Many pupils: tick pupils of a class, choose the new class, one Save. Owner and admin.
 * The page frame, the sign-in and the form token: sp_school_page() in student-school.php. The change itself: class-move.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/class-move.php';

function cmove_ui_post(PDO $pdo, array $viewer): void
{
    $class = is_string($_POST['class'] ?? null) && ($_POST['class'] === 'none' || ctype_digit($_POST['class'])) ? $_POST['class'] : '';
    $here = $viewer['self'] . ($class !== '' ? '?class=' . $class : '');
    // One box with all ticks: a very large class cannot run into the server's limit of form boxes.
    $picks = is_string($_POST['picks'] ?? null) && $_POST['picks'] !== '' ? explode(',', $_POST['picks']) : (is_array($_POST['pick'] ?? null) ? $_POST['pick'] : []);
    $to = is_string($_POST['to'] ?? null) ? $_POST['to'] : '';
    try {
        $r = class_move($pdo, $picks, $to);
    } catch (Throwable $e) {
        error_log('class_move: ' . $e->getMessage());
        $r = ['error' => 'The classes could not be changed, so nobody was moved. Please try again.'];
    }
    if (isset($r['error'])) {
        $_SESSION['class_move_kept'] = [$class, array_slice(array_filter($picks, 'is_string'), 0, 2000), $to];
        sp_back($here, $r['error'], 'danger');
    }
    if ($r['moved']) {
        $from = array_count_values(array_map(static fn($s) => $s['from_name'] !== '' ? $s['from_name'] : 'no class', $r['moved']));
        $line = count($r['moved']) . (count($r['moved']) === 1 ? ' pupil' : ' pupils') . ' to ' . ($r['to'] !== '' ? $r['to'] : 'no Islamiyyah class') . ' from ' . implode(', ', array_keys($from)) . ': ';
        foreach (array_chunk($r['moved'], 20) as $some) { // a line of the log is not endless, and every name belongs in it
            sp_log($pdo, $viewer, 'Moved to another class', $line . implode(', ', array_map(static fn($s) => trim($s['name'] . ' ' . $s['admission_no']), $some)));
        }
    }
    $_SESSION['class_move_done'] = $r;
    header('Location: ' . $here);
    exit;
}

/** "Ada Obi, Musa Bello and 3 more" is not enough here: every name is shown. */
function cmove_done_html(array $r, string $class, array $classes): string
{
    $n = count($r['moved']);
    $what = $r['second'] ? ($r['to'] !== '' ? 'now in ' . $r['to'] . ' (Islamiyyah)' : 'no longer in an Islamiyyah class') : 'now in ' . $r['to'];
    $out = '<section class="block" role="status"><header class="block-head"><h2>' . ($n ? $n . ' ' . ($n === 1 ? 'pupil is ' : 'pupils are ') . sp_h($what) : 'Nobody was moved') . '</h2></header><div class="block-body">';
    if ($n) {
        $out .= '<p>' . sp_h(implode(', ', array_column($r['moved'], 'name'))) . '</p>';
    }
    if ($r['skipped']) {
        $out .= '<div class="alert alert-warning"><strong>' . count($r['skipped']) . ' not moved</strong><ul class="mb-0 pl-3">';
        foreach ($r['skipped'] as [$name, $why]) {
            $out .= '<li>' . sp_h($name) . ': ' . sp_h($why) . '</li>';
        }
        $out .= '</ul></div>';
    }
    // Everyone came from the same class, which is still in use: a mistake can be put right with one button.
    $from = array_values(array_unique(array_column($r['moved'], 'from')));
    if ($n && count($from) === 1 && ($from[0] ? isset($classes[$from[0]]) : $r['second'])) {
        $back = $from[0] ? $r['moved'][0]['from_name'] : 'no Islamiyyah class';
        $out .= '<form method="post" data-ask="' . sp_h('Move ' . ($n === 1 ? 'this pupil' : "these $n pupils") . ' back to ' . $back . '? Their parents are told.') . '">' . sp_token()
            . '<input type="hidden" name="class" value="' . sp_h($class) . '"><input type="hidden" name="to" value="' . ($r['second'] ? 'i:' : 'c:') . $from[0] . '">'
            . '<input type="hidden" name="picks" value="' . sp_h(implode(',', array_map('class_move_pick', $r['moved']))) . '">'
            . '<button class="btn btn-outline-secondary">Wrong class? Move ' . ($n === 1 ? 'back' : 'them back') . '</button></form>';
    }
    return $out . '</div></section>';
}

function cmove_ui_html(PDO $pdo, array $viewer): string
{
    $owner = $viewer['kind'] === 'super-admin';
    $targets = class_move_targets($pdo);
    $noClass = (int) $pdo->query('SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.id IS NULL')->fetchColumn();
    $class = is_string($_GET['class'] ?? null) ? $_GET['class'] : '';
    if ($class !== 'none' && !isset($targets['class'][(int) $class])) {
        // a removed class may still have pupils
        $st = $pdo->prepare('SELECT TRIM(c.class) FROM classes c WHERE c.id = ? AND EXISTS (SELECT 1 FROM students s WHERE s.status = 1 AND (s.class_id = c.id OR s.`2ndClass_id` = c.id))');
        $st->execute([(int) $class]);
        $old = $st->fetchColumn();
        $class = $old === false ? '' : (string) (int) $class;
    }
    $from = $targets['class'];
    if ($class !== '' && $class !== 'none' && !isset($from[(int) $class])) {
        $from[(int) $class] = $old . ' (removed)';
    }
    $done = $_SESSION['class_move_done'] ?? null;
    $kept = $_SESSION['class_move_kept'] ?? null;
    unset($_SESSION['class_move_done'], $_SESSION['class_move_kept']);
    $kept = is_array($kept) && $kept[0] === $class ? $kept : [$class, [], ''];

    $out = '<div class="phead"><div><h1 class="page-title">Change class for many pupils</h1><p>Tick the pupils of a class, choose the new class and save once.</p></div>'
        . '<div class="phead-actions"><a class="btn btn-outline-primary" href="class_management.php">One pupil at a time</a></div></div>';
    if (is_array($done)) {
        $out .= cmove_done_html($done, $class, $targets['class']);
    }
    $out .= '<div class="note"><i class="fe fe-trending-up" aria-hidden="true"></i><div>' . ($owner
        ? 'Moving whole classes up for a new academic year? Use <a href="promotion.php">Promote Students</a>. It moves every class at once and can be undone.'
        : 'Moving whole classes up for a new academic year is done by the school owner with Promote Students, not here.') . '</div></div>';
    if (!$targets['class']) {
        return $out . '<section class="block">' . ui_empty('No classes yet', 'Add the classes of your school first.', 'home') . '</section>';
    }
    $out .= '<form method="get" class="filters cm-from" id="cmFrom"><div><label for="cmClass">Pupils of</label><select class="custom-select" id="cmClass" name="class"><option value="">Choose a class</option>';
    foreach ($from as $id => $name) {
        $out .= '<option value="' . $id . '"' . ((string) $id === $class ? ' selected' : '') . '>' . sp_h($name) . '</option>';
    }
    if ($noClass || $class === 'none') {
        $out .= '<option value="none"' . ($class === 'none' ? ' selected' : '') . '>No class (' . $noClass . ')</option>';
    }
    $out .= '</select></div><button class="btn btn-outline-secondary" id="cmShow">Show</button></form>';
    if ($class === '') {
        return $out . cmove_css() . cmove_js();
    }
    $rows = class_move_pupils($pdo, $class);
    $title = $class === 'none' ? 'Pupils without a class' : $from[(int) $class];
    if (!$rows) {
        return $out . '<section class="block">' . ui_empty('No pupils in ' . ($class === 'none' ? 'this list' : $title), 'Choose another class above.', 'users') . '</section>' . cmove_css() . cmove_js();
    }
    $ticked = array_flip(array_map(static fn($p) => (int) $p, $kept[1]));
    $out .= '<form method="post" class="block" id="cmMove">' . sp_token() . '<input type="hidden" name="class" value="' . sp_h($class) . '">'
        . '<header class="block-head"><h2>' . sp_h($title) . '</h2><p>' . count($rows) . (count($rows) === 1 ? ' pupil' : ' pupils') . '</p></header>'
        . '<div class="rows cm-rows"><label class="cm-all"><input type="checkbox" id="cmAll"><span class="row-main"><strong>Tick all</strong></span><span class="row-end" id="cmCount">0 ticked</span></label>';
    foreach ($rows as $s) {
        $second = (string) $s['second_class'];
        $more = $class !== 'none' && (int) $s['class_id'] !== (int) $class ? 'Class: ' . ((string) $s['class'] !== '' ? $s['class'] : 'none') : '';
        $more = implode(' · ', array_filter([trim((string) $s['admission_no']), $more, $second !== '' ? 'Islamiyyah: ' . $second : '']));
        $out .= '<label><input type="checkbox" name="pick[]" value="' . class_move_pick($s) . '" data-now="' . (int) $s['class_id'] . '" data-second="' . (int) $s['second_id'] . '"' . (isset($ticked[(int) $s['id']]) ? ' checked' : '') . '>'
            . '<span class="row-main"><strong>' . sp_h(trim($s['firstName'] . ' ' . $s['lastName']) ?: 'No name') . '</strong>' . ($more !== '' ? '<small>' . sp_h($more) . '</small>' : '') . '</span></label>';
    }
    $opt = static fn(string $v, string $t): string => '<option value="' . $v . '"' . ($v === $kept[2] ? ' selected' : '') . '>' . sp_h($t) . '</option>';
    $out .= '</div><div class="form-actions is-sticky cm-save"><div class="cm-to"><label for="cmTo">New class</label><select class="custom-select" id="cmTo" name="to"><option value="">Choose the new class</option>';
    $isl = '';
    foreach ($targets['islamiyyah'] as $id => $name) {
        $isl .= $opt('i:' . $id, $name . ' (Islamiyyah)');
    }
    if ($isl !== '' || array_filter(array_column($rows, 'second_id'))) {
        $isl .= $opt('i:0', 'None (leaves Islamiyyah)');
    }
    $main = '';
    foreach ($targets['class'] as $id => $name) {
        if ((string) $id !== $class || array_filter($rows, static fn($s) => (int) $s['class_id'] !== $id)) {
            $main .= $opt('c:' . $id, $name);
        }
    }
    $out .= $isl === '' ? $main : '<optgroup label="Class">' . $main . '</optgroup><optgroup label="Islamiyyah class">' . $isl . '</optgroup>';
    return $out . '</select></div><button class="btn btn-primary" id="cmSave">Save</button></div></form>' . cmove_css() . cmove_js();
}

function cmove_css(): string
{
    return '<style>.cm-from>div{flex:0 1 20rem}.cm-rows>label{display:flex;align-items:center;gap:1rem;min-height:48px;margin:0;padding:.5rem 1.5rem;border-top:1px solid var(--border);cursor:pointer;font-weight:400}'
        . '.cm-rows>label:hover{background:var(--surface-2)}.cm-rows>label:has(input:checked){background:var(--accent-subtle)}.cm-rows input{flex:none;width:20px;height:20px;margin:0}'
        . '.cm-save{align-items:flex-end;margin:0;padding:1rem 1.5rem}.cm-to{flex:0 1 20rem}.cm-to label{margin-bottom:.25rem}'
        . 'body:has(#cmMove) .toasts{bottom:120px}'
        . '@media (max-width:767.98px){body:has(#cmMove) .toasts{bottom:calc(var(--tabbar-h) + var(--safe-b) + 108px)}.cm-from>div{flex:1 1 100%}.cm-from .btn{min-height:44px;width:100%}.cm-rows>label{padding:.5rem 1rem}.cm-save{padding:.75rem 1rem;flex-wrap:nowrap}.cm-to{flex:1 1 0;min-width:0}.cm-save .btn{flex:0 0 auto;min-width:6rem;min-height:44px}}</style>';
}

function cmove_js(): string
{
    return <<<'JS'
<script>
(function () {
  var from = document.getElementById('cmFrom'), form = document.getElementById('cmMove'), asked = false;
  if (from) {
    document.getElementById('cmShow').hidden = true;
    window.addEventListener('pageshow', function () { from.reset(); });
    from.addEventListener('change', function () { from.submit(); });
  }
  document.querySelectorAll('form[data-ask]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (f.sent || !confirm(f.getAttribute('data-ask'))) { e.preventDefault(); return; }
      f.sent = true;
    });
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
  if (!form) return;
  var all = document.getElementById('cmAll'), boxes = [].slice.call(form.querySelectorAll('[name="pick[]"]')), to = document.getElementById('cmTo'), sent = false;
  function count() {
    var n = boxes.filter(function (b) { return b.checked; }).length;
    document.getElementById('cmCount').textContent = n + ' ticked';
    all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length;
    document.getElementById('cmSave').textContent = n ? 'Save ' + n : 'Save';
    return n;
  }
  all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); count(); });
  form.addEventListener('change', count);
  count();
  form.addEventListener('submit', function (e) {
    var n = count(), who = n === 1 ? '1 pupil' : n + ' pupils', name = to.selectedIndex > 0 ? to.options[to.selectedIndex].text : '';
    if (sent) { e.preventDefault(); return; }
    if (!n || !name) {
      e.preventDefault();
      window.rindaToast ? rindaToast(!n ? 'Tick at least one pupil.' : 'Choose the new class.', 'bad') : alert(!n ? 'Tick at least one pupil.' : 'Choose the new class.');
      if (n) to.focus();
      return;
    }
    var where = to.value === 'i:0' ? 'Take ' + who + ' out of Islamiyyah?' : 'Move ' + who + ' to ' + name + '?';
    if (!confirm(where + ' Their parents are told. Marks and invoices they already have stay as they are.')) { e.preventDefault(); return; }
    sent = true;
    // the ticks go in one box (see cmove_ui_post)
    var one = document.createElement('input');
    one.type = 'hidden'; one.name = 'picks'; one.value = boxes.filter(function (b) { return b.checked; }).map(function (b) { return b.value; }).join(',');
    form.appendChild(one);
    boxes.forEach(function (b) { b.removeAttribute('name'); });
  });
})();
</script>
JS;
}
