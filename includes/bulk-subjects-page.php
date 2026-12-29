<?php
/**
 * Add subjects to classes, the same page in super-admin/academics and admin/academics (bulk-subjects.php):
 * many names to many classes, or all the subjects of one class to others, with their teachers if wanted.
 */
declare(strict_types=1);

require_once __DIR__ . '/bulk-setup-ui.php';

$h = 'dash_h';
$me = 'bulk-subjects.php';
$classes = bulk_classes($pdo);
$flash = bulk_flash();
$step = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['step'] ?? '') : '';
$in = ['mode' => ($_GET['copy'] ?? '') !== '' ? 'copy' : 'names', 'names' => '', 'from' => (int) ($_GET['copy'] ?? 0), 'classes' => [], 'teachers' => true, 'pick' => null, 'skip' => []];

if ($step !== '') {
    $wrong = bulk_post_problem();
    $sent = bulk_input();
    if ($wrong === '' && $sent === null) {
        $wrong = 'That could not be read. Please try again.';
    }
    if ($sent !== null) {
        $in['mode'] = ($sent['mode'] ?? '') === 'copy' ? 'copy' : 'names';
        $in['classes'] = bulk_ids($sent['classes'] ?? [], $classes);
        $in['names'] = is_array($sent['names'] ?? null) ? implode("\n", array_filter($sent['names'], 'is_string')) : (is_string($sent['names'] ?? null) ? $sent['names'] : '');
        $in['from'] = isset($classes[(int) ($sent['from'] ?? 0)]) ? (int) $sent['from'] : 0;
        $in['teachers'] = !empty($sent['teachers']);
        $in['pick'] = is_array($sent['pick'] ?? null) ? array_values(array_unique(array_map('intval', array_filter($sent['pick'], 'is_scalar')))) : null;
        $in['skip'] = array_fill_keys(array_filter(is_array($sent['skip'] ?? null) ? $sent['skip'] : [], 'is_string'), true);
    }

    // The subjects, as a numbered list. The numbers stay the same from the preview to the save.
    $subjects = [];
    if ($wrong === '' && $in['mode'] === 'copy') {
        $in['classes'] = array_values(array_diff($in['classes'], [$in['from']]));
        $source = $in['from'] ? array_column(bulk_class_subjects($pdo, $in['from']), null, 'id') : [];
        foreach ($in['pick'] ?? array_keys($source) as $n => $id) {
            if (isset($source[$id])) {
                $subjects[$n] = ['subject' => $source[$id]['subject'], 'teacher' => $in['teachers'] ? $source[$id]['teacher'] : 0];
            }
        }
        $in['pick'] ??= array_keys($source);
        $wrong = !$in['from'] ? 'Choose the class to copy from.' : (!$subjects ? 'Tick at least one subject to copy.' : '');
    } elseif ($wrong === '') {
        [$names, $wrong] = bulk_names($in['names']);
        foreach ($names as $name) {
            $subjects[] = ['subject' => $name, 'teacher' => 0];
        }
        if ($wrong === '' && !$subjects) {
            $wrong = 'Type or tick at least one subject.';
        }
    }
    if ($wrong === '' && !$in['classes']) {
        $wrong = 'Tick at least one class.';
    }

    if ($step === 'save' && $wrong === '') {
        $flash = bulk_once((string) ($_POST['key'] ?? ''), static fn() => bulk_subjects_save($pdo, $subjects, $in['classes'], $in['skip'], (int) $user_id,
            $in['mode'] === 'copy' ? $classes[$in['from']]['class'] : ''));
        if (empty($flash['failed'])) {
            $flash['next'] = true;
            bulk_flash($flash);
            bulk_go($me . ($in['mode'] === 'copy' ? '?copy=0' : ''));
        }
        $step = 'preview'; // nothing was saved: the same preview again
    }
    if ($wrong !== '') {
        $flash = ['type' => 'danger', 'message' => $wrong];
        $step = 'edit';
    }
}

$pageTitle = 'Add subjects to classes';
$activePage = 'bulk-subjects';
$extraScripts = '';
require __DIR__ . '/bulk-setup-top.php';
$copy = $in['mode'] === 'copy';

if ($step === 'preview'):
    $plan = bulk_subject_plan($pdo, $subjects, $in['classes'], $in['skip']);
    $n = $plan['count'];
    $staff = bulk_staff($pdo);
    $cells = [];
    foreach ($plan['cells'] as $c => $line) {
        foreach ($line as $k => $x) {
            $gets = $x['teacher'] || !empty($x['keeps']) ? 'Teacher: ' . implode(' and ', array_map(static fn($t) => $staff[$t] ?? '', $x['teacher'] ? [$x['teacher']] : $x['keeps'])) : '';
            $cells[$c][$k] = ['kind' => $x['state'], 'off' => !empty($x['off']), 'small' => trim(($x['state'] === 'back' && $x['marks'] ? 'with ' . bulk_n($x['marks'], 'mark') . '. ' : '') . $gets),
                'word' => ['new' => 'New', 'back' => 'Comes back', 'teach' => 'Gets a teacher', 'have' => 'There already'][$x['state']]];
        }
    }
    $todo = $n['new'] + $n['back'] + $n['teach'];
    $data = ['mode' => $in['mode'], 'names' => array_column($subjects, 'subject'), 'from' => $in['from'], 'teachers' => $in['teachers'], 'pick' => $in['pick'], 'classes' => $in['classes'], 'skip' => array_keys($in['skip'])];
    echo dash_header('Check before saving', $copy ? 'Copied from ' . $classes[$in['from']]['class'] . '. Nothing is saved yet.' : 'Nothing is saved yet.');
    echo bulk_alert($flash);
    ?>
    <div class="stats">
      <?= dash_kpi('New', number_format($n['new']), 'subjects to add', 'plus', 'primary') ?>
      <?= dash_kpi('There already', number_format($n['have'] + $n['teach']), 'left as they are', 'check', 'success') ?>
      <?= $n['back'] ? dash_kpi('Come back', number_format($n['back']), 'removed before', 'rotate-ccw', 'warning') : '' ?>
      <?= $copy && $in['teachers'] ? dash_kpi('Teachers', number_format($n['taught']), 'subjects get a teacher', 'user', 'primary') : '' ?>
      <?= dash_kpi('Classes', number_format(count($in['classes'])), 'chosen', 'home', 'primary') ?>
    </div>
    <?php if ($n['back']): ?>
      <div class="note"><i class="fe fe-rotate-ccw" aria-hidden="true"></i><p>Some of these were removed from their class before. The old subject comes back, with the marks and lesson notes kept under it, instead of a second one beside it.</p></div>
    <?php endif; ?>
    <section class="block">
      <header class="block-head"><h2>Classes and subjects</h2><p><?= $todo ? 'Untick what you do not want.' : 'Everything is there already, so there is nothing to add.' ?></p></header>
      <div class="block-body">
        <?= bulk_legend(array_merge($n['new'] ? [['new', 'New']] : [], $n['back'] ? [['back', 'Removed before, comes back']] : [], $n['teach'] ? [['teach', 'There already, gets a teacher']] : [], $n['have'] ? [['have', 'There already, not changed']] : [])) ?>
        <?= bulk_grid($classes, array_map(static fn($s) => $s['subject'], $subjects), $cells) ?>
      </div>
    </section>
    <form method="post" action="<?= $me ?>" class="bk-actions" data-preview>
      <?= bulk_fields($data, bin2hex(random_bytes(8))) ?>
      <span class="bk-count">For <?= $h(bulk_n(count($in['classes']), 'class', 'classes')) ?></span>
      <button class="btn btn-outline-secondary" name="step" value="edit" formnovalidate>Change</button>
      <?php if ($todo): ?><button class="btn btn-primary" name="step" value="save" data-save="Save|subject">Save <?= $h(bulk_n($todo, 'subject')) ?></button><?php endif; ?>
    </form>
    <?php

else:
    $used = $pdo->query('SELECT TRIM(s.subject) AS subject, COUNT(*) AS n FROM subjects s INNER JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.status = 1 GROUP BY TRIM(s.subject) ORDER BY n DESC, subject')->fetchAll(PDO::FETCH_ASSOC);
    $has = [];
    foreach ($pdo->query('SELECT class_id + 0 AS c, COUNT(*) AS n FROM subjects WHERE status = 1 GROUP BY class_id + 0')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $has[(int) $r['c']] = (int) $r['n'];
    }
    $notes = [];
    foreach ($classes as $id => $c) {
        $notes[$id] = [($has[$id] ?? 0) ? bulk_n($has[$id], 'subject') : 'no subjects'];
    }
    echo dash_header('Add subjects to classes', 'Give many classes their subjects at once. You see what will be added before anything is saved.',
        '<a class="btn btn-outline-secondary" href="' . (ui_here()['portal'] === 'admin' ? 'all-subjects.php' : 'subjects.php') . '">All subjects</a>');
    if ($flash && !empty($flash['next'])) {
        $flash['more'] = '<a class="alert-link" href="bulk-teachers.php">Give the subjects their teachers</a>';
    }
    echo bulk_alert($flash);
    if (!$classes): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-home" aria-hidden="true"></i></span><h3>No classes yet</h3><p>Add the classes of the school first. Then you can give them their subjects here.</p><a class="btn btn-primary" href="<?= ui_here()['portal'] === 'admin' ? 'all-classes.php' : 'classes.php' ?>">Go to classes</a></div></section>
    <?php else:
    echo bulk_tabs([[$me, 'Type or tick subjects', !$copy], [$me . '?copy=0', 'Copy from another class', $copy]]);
    $from = isset($classes[$in['from']]) ? $in['from'] : 0;
    ?>
    <form method="post" action="<?= $me ?>" id="bulkForm" data-guard="<?= $step === 'edit' ? 'unsaved' : '' ?>">
      <?= bulk_fields(['mode' => $in['mode'], 'pick' => $in['pick']]) ?>
      <input type="hidden" name="step" value="preview">
      <?php if (!$copy): ?>
        <section class="block">
          <header class="block-head"><h2>1. Subjects</h2></header>
          <div class="block-body">
            <div class="form-group">
              <label for="names">Type or paste the names, one on each line</label>
              <textarea class="form-control bk-names" id="names" rows="8" placeholder="Mathematics&#10;English Language&#10;Basic Science" aria-describedby="namesHelp"><?= $h($in['names']) ?></textarea>
              <small class="form-text" id="namesHelp">Up to <?= BULK_MAX_NAMES ?> at a time. You can also tick them below.</small>
            </div>
            <?php if ($used): ?>
              <details class="fold" open><summary>Subjects this school already uses</summary><div class="bk-ticks" data-names>
                <?php foreach (array_slice($used, 0, 120) as $u) { echo bulk_tick((string) $u['subject'], (string) $u['subject'], false, '', (int) $u['n'] === 1 ? '1 class' : $u['n'] . ' classes'); } ?>
              </div></details>
            <?php endif;
            $known = array_fill_keys(array_map(static fn($u) => bulk_name_key($u['subject']), $used), true);
            foreach (BULK_COMMON as $level => $list): $list = array_filter($list, static fn($s) => !isset($known[bulk_name_key($s)])); if (!$list) { continue; } ?>
              <details class="fold"><summary>Common subjects: <?= $h($level) ?></summary><div class="bk-ticks" data-names>
                <?php foreach ($list as $s) { echo bulk_tick($s, $s); } ?>
              </div></details>
            <?php endforeach; ?>
          </div>
        </section>
      <?php else: $source = $from ? bulk_class_subjects($pdo, $from) : []; $staff = bulk_staff($pdo); $some = array_keys(array_filter($has)); ?>
        <section class="block">
          <header class="block-head"><h2>1. Copy the subjects of</h2></header>
          <div class="block-body">
            <?php if (!array_intersect($some, array_keys($classes))): ?>
              <p class="mb-0">No class has subjects yet. <a href="<?= $me ?>">Type or tick the subjects first.</a></p>
            <?php else: ?>
              <div class="form-group bk-pick">
                <label for="from">Class</label>
                <select class="form-control" id="from" data-go="<?= $me ?>?copy=">
                  <option value="0">Choose a class…</option>
                  <?= bulk_class_options($classes, $from, $some) ?>
                </select>
              </div>
              <?php if ($source): ?>
                <p class="mb-2">Subjects to copy</p>
                <div class="bk-ticks mb-3" data-pick>
                  <?php foreach ($source as $s) { echo bulk_tick((string) $s['id'], $s['subject'], $in['pick'] === null || in_array($s['id'], $in['pick'], true), '', $s['teacher'] ? $staff[$s['teacher']] : 'no teacher'); } ?>
                </div>
                <?= bulk_tick('1', 'Copy the teachers too', $in['teachers'], 'id="teachers"') ?>
                <small class="form-text">A subject that has a teacher in the other class keeps that teacher.</small>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </section>
      <?php endif;
      if (!$copy || $from):
        if ($copy) { $notes[$from] = ['copied from here', false]; } ?>
        <section class="block">
          <header class="block-head"><h2>2. Classes</h2></header>
          <div class="block-body"><?= bulk_class_picker($classes, $in['classes'], $notes) ?></div>
        </section>
        <div class="bk-actions"><span class="bk-count" data-count aria-live="polite"></span><button class="btn btn-primary">See what will be added</button></div>
      <?php endif; ?>
    </form>
    <?php
    $extraScripts = '<script>
(function () {
  var B = Bulk, f = document.getElementById("bulkForm"), copy = ' . ($copy ? 'true' : 'false') . ', from = ' . $from . ', area = document.getElementById("names"), t = document.getElementById("teachers"), go = document.getElementById("from");
  function key(s) { return s.replace(/^\s*(\d{1,2}[.)]\s*|[-*•–]\s*)/, "").trim().replace(/\s+/g, " ").toLowerCase(); }
  function names() {
    var seen = {}, out = [];
    /* "Mathematics, English" on one line are two, but not the name of a subject that is in the lists below */
    var known = {}; B.all("[data-names] input").forEach(function (x) { known[key(x.value)] = 1; });
    (area ? area.value.split(/[\r\n\t]+/) : []).reduce(function (all, line) { return all.concat(known[key(line)] ? [line] : line.split(/[;,]+/)); }, []).concat(B.all("[data-names] input:checked").map(function (x) { return x.value; })).forEach(function (n) { var k = key(n); if (k && !seen[k]) { seen[k] = 1; out.push(n.trim()); } });
    return out;
  }
  function pick() { return B.all("[data-pick] input:checked").map(function (x) { return +x.value; }); }
  if (go) go.addEventListener("change", function () { location.href = go.getAttribute("data-go") + go.value; });
  /* the same subject in two lists is one tick */
  document.addEventListener("change", function (e) { if (!e.target.closest("[data-names]")) return; B.all("[data-names] input").forEach(function (x) { if (x !== e.target && key(x.value) === key(e.target.value)) x.checked = e.target.checked; }); });
  if (copy && !from) return;
  B.form(f, function () {
    var c = B.classes(), n = copy ? pick() : names();
    if (!n.length) return copy ? "Tick at least one subject to copy." : "Type or tick at least one subject.";
    if (!c.length) return "Tick at least one class.";
    return copy ? { mode: "copy", from: from, pick: n, teachers: !!t && t.checked, classes: c } : { mode: "names", names: n, classes: c };
  }, function () {
    var n = copy ? pick().length : names().length, c = B.classes().length;
    f.querySelector("[data-count]").textContent = B.many(n, "subject") + ", " + B.many(c, "class", "classes");
  });
})();
</script>';
    endif;
endif;
require __DIR__ . '/bulk-setup-bottom.php';
