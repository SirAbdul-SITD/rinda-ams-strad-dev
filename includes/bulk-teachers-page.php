<?php
/**
 * Subject teachers, the same page in super-admin/academics and admin/academics (bulk-teachers.php):
 * all the subjects of one class, or all the subjects of one teacher, in one save. A teacher is only
 * replaced or taken off after the preview has said so.
 */
declare(strict_types=1);

require_once __DIR__ . '/bulk-setup-ui.php';

$h = 'dash_h';
$me = 'bulk-teachers.php';
$classes = bulk_classes($pdo);
$staff = bulk_staff($pdo);
$flash = bulk_flash();
$step = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['step'] ?? '') : '';
$classId = isset($classes[(int) ($_GET['class'] ?? 0)]) ? (int) $_GET['class'] : 0;
$teacherId = isset($staff[(int) ($_GET['teacher'] ?? 0)]) ? (int) $_GET['teacher'] : 0;
$byTeacher = isset($_GET['teacher']);
$want = [];

if ($step !== '') {
    $wrong = bulk_post_problem();
    $sent = bulk_input();
    if ($sent !== null) {
        $byTeacher = ($sent['by'] ?? '') === 'teacher';
        $id = is_scalar($sent['id'] ?? null) ? (int) $sent['id'] : 0;
        $classId = !$byTeacher && isset($classes[$id]) ? $id : 0;
        $teacherId = $byTeacher && isset($staff[$id]) ? $id : 0;
        $want = is_array($sent['set'] ?? null) ? array_slice($sent['set'], 0, BULK_MAX_CHANGES) : [];
        if (is_array($sent['skip'] ?? null)) {
            $want = array_values(array_filter($want, static fn($w) => is_array($w) && !in_array((string) ($w[0] ?? ''), $sent['skip'], true)));
        }
    } elseif ($wrong === '') {
        $wrong = 'That could not be read. Please try again.';
    }
    $back = $me . ($byTeacher ? '?teacher=' . $teacherId : ($classId ? '?class=' . $classId : ''));
    if ($wrong === '' && !$want) {
        $wrong = 'You have not changed any teacher.';
    }
    if ($wrong === '' && $step === 'save') {
        $flash = bulk_once((string) ($_POST['key'] ?? ''), static fn() => bulk_teachers_save($pdo, $want, (int) $user_id, !empty($_POST['sure'])));
        if (empty($flash['failed'])) {
            bulk_flash($flash);
            bulk_go($back);
        }
        $step = 'preview';
    }
    if ($wrong !== '') {
        $flash = ['type' => 'danger', 'message' => $wrong];
        $step = 'edit';
    }
}

$pageTitle = 'Subject teachers';
$activePage = 'bulk-teachers';
$extraScripts = '';
require __DIR__ . '/bulk-setup-top.php';

if ($step === 'preview'):
    // Compared with the teachers as they are now, so what is shown here is what the save checks again.
    $lines = bulk_teacher_plan($pdo, array_map(static fn($w) => is_array($w) ? [$w[0] ?? 0, $w[1] ?? 0] : [0, 0], $want));
    $lines = array_values(array_filter($lines, static fn($l) => $l['state'] !== 'same'));
    $n = array_count_values(array_column($lines, 'state')) + ['give' => 0, 'swap' => 0, 'off' => 0, 'gone' => 0];
    $todo = $n['give'] + $n['swap'] + $n['off'];
    $data = ['by' => $byTeacher ? 'teacher' : 'class', 'id' => $byTeacher ? $teacherId : $classId,
        'set' => array_map(static fn($l) => [$l['id'], $l['new'], implode(',', $l['old'])], $lines)];
    echo dash_header('Check before saving', ($byTeacher ? $staff[$teacherId] ?? '' : $classes[$classId]['class'] ?? '') . '. Nothing is saved yet.');
    echo bulk_alert($flash);
    $groups = ['swap' => ['Change of teacher', 'These subjects have a teacher now, who loses them.', 'is-warn', 'refresh-cw'], 'off' => ['Without a teacher after this', 'Nobody takes over. Only the class teacher and the office can enter the marks.', 'is-bad', 'user-x'],
        'give' => ['Get a teacher', 'These subjects have no teacher now.', 'is-ok', 'user-check'], 'gone' => ['Not possible', 'This person is no longer active.', '', 'slash']];
    if (!$lines): ?>
      <section class="block"><div class="empty"><h3>Nothing to change</h3><p>These subjects have these teachers already.</p></div></section>
    <?php endif;
    foreach ($groups as $state => [$title, $about, $tone, $icon]):
        if (!$n[$state]) { continue; } ?>
      <section class="block">
        <header class="block-head"><h2><?= $h($title) ?> (<?= $n[$state] ?>)</h2><p><?= $h($about) ?></p></header>
        <ul class="rows">
          <?php foreach ($lines as $l): if ($l['state'] !== $state) { continue; } ?>
            <li><span class="row-ico <?= $tone ?>"><i class="fe fe-<?= $icon ?>" aria-hidden="true"></i></span>
              <span class="row-main"><strong><?= $h($l['subject']) ?>, <?= $h($l['class']) ?></strong>
                <small><?php if ($state === 'swap'): ?>From <?= $h($l['old_names']) ?> to <b><?= $h($l['new_name']) ?></b><?php elseif ($state === 'off'): ?><?= $h($l['old_names']) ?> is taken off<?php elseif ($state === 'give'): ?>To <b><?= $h($l['new_name']) ?></b><?php else: ?>Choose someone else<?php endif; ?></small></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
    <form method="post" action="<?= $me ?>" class="bk-actions">
      <?= bulk_fields($data, bin2hex(random_bytes(8))) ?>
      <span class="bk-count">Marks and past results stay as they are.</span>
      <button class="btn btn-outline-secondary" name="step" value="edit" formnovalidate>Change</button>
      <?php if ($todo): ?>
        <?php if ($n['swap'] + $n['off']): ?><div class="bk-count" style="flex:1 0 100%;order:-1"><?= bulk_tick('1', 'Yes, ' . bulk_n($n['swap'] + $n['off'], 'subject loses', 'subjects lose') . ' the present teacher', false, 'required name="sure"') ?></div><?php endif; ?>
        <button class="btn btn-primary" name="step" value="save">Save <?= $h(bulk_n($todo, 'change')) ?></button>
      <?php endif; ?>
    </form>
    <?php

else:
    $asked = [];
    foreach ($want as $w) {
        if (is_array($w) && isset($w[0])) {
            $asked[(int) $w[0]] = (int) ($w[1] ?? 0);
        }
    }
    echo dash_header('Subject teachers', 'Give the subjects of a class, or of a teacher, their teachers in one save.',
        '<a class="btn btn-outline-secondary" href="' . (ui_here()['portal'] === 'admin' ? 'all-subjects.php' : 'subjects.php') . '">All subjects</a>');
    echo bulk_alert($flash);
    $rows = $pdo->query('SELECT s.id, TRIM(s.subject) AS subject, s.class_id + 0 AS class_id FROM subjects s INNER JOIN classes c ON c.id = s.class_id
        WHERE s.status = 1 AND c.status = 1' . ($classId ? ' AND c.id = ' . $classId : '') . ' ORDER BY ' . class_order_sql() . ', s.subject, s.id')->fetchAll(PDO::FETCH_ASSOC);
    $now = bulk_subject_teachers($pdo, array_column($rows, 'id'));
    $names = $staff + $pdo->query("SELECT id, TRIM(CONCAT(TRIM(first_name), ' ', TRIM(last_name))) FROM staffs WHERE status <> 1 OR status IS NULL")->fetchAll(PDO::FETCH_KEY_PAIR);
    $who = static fn(array $ids): string => implode(' and ', array_map(static fn($t) => $names[$t] ?? 'someone who left', $ids));
    if (!$staff || (!$rows && !$classId)): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-users" aria-hidden="true"></i></span>
        <?php if (!$staff): ?><h3>No staff yet</h3><p>Add the teachers of the school first<?= ui_here()['portal'] === 'admin' ? '. The super admin does this in HR' : '' ?>.</p><?php if (ui_here()['portal'] !== 'admin'): ?><a class="btn btn-primary" href="../hr/add-staff.php">Add staff</a><?php endif; ?>
        <?php else: ?><h3>No subjects yet</h3><p>Give the classes their subjects first.</p><a class="btn btn-primary" href="bulk-subjects.php">Add subjects to classes</a><?php endif; ?></div></section>
    <?php else:
    echo bulk_tabs([[$me, 'One class', !$byTeacher], [$me . '?teacher=0', 'One teacher', $byTeacher]]);

    // ---------- Nothing chosen: which classes still miss teachers
    if (!$byTeacher && !$classId):
        $sum = [];
        foreach ($rows as $r) {
            $c = (int) $r['class_id'];
            $sum[$c] = [($sum[$c][0] ?? 0) + 1, ($sum[$c][1] ?? 0) + (array_intersect_key(array_flip($now[(int) $r['id']]), $staff) ? 0 : 1)];
        } ?>
      <section class="block">
        <header class="block-head"><h2>Choose a class</h2></header>
        <ul class="rows">
          <?php foreach ($classes as $id => $c): [$all, $none] = $sum[$id] ?? [0, 0]; ?>
            <li class="is-link"><span class="row-main"><a class="stretched-link text-dark" href="<?= $me ?>?class=<?= $id ?>"><strong><?= $h($c['class']) ?></strong></a><small><?= $all ? $h(bulk_n($all, 'subject')) : 'No subjects yet' ?></small></span>
              <span class="row-end"><?= !$all ? '' : ($none ? '<span class="badge badge-warning">' . $none . ' without a teacher</span>' : '<span class="badge badge-success">All have a teacher</span>') ?></span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php
    // ---------- One class: a teacher beside each subject
    elseif ($classId):
        $form = $pdo->prepare('SELECT teacher_id FROM assigned_classes WHERE class_id = ? ORDER BY pos, id');
        $form->execute([$classId]);
        $form = array_values(array_filter(array_map('intval', $form->fetchAll(PDO::FETCH_COLUMN)), static fn($t) => isset($staff[$t])));
        $options = static function (int $selected) use ($staff, $h): string {
            $o = '';
            foreach ($staff as $id => $name) {
                $o .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $h($name) . '</option>';
            }
            return $o;
        }; ?>
      <form method="post" action="<?= $me ?>" id="bulkForm" data-guard="<?= $step === 'edit' ? 'unsaved' : '' ?>">
        <?= bulk_fields(['by' => 'class', 'id' => $classId]) ?>
        <input type="hidden" name="step" value="preview">
        <section class="block">
          <header class="block-head"><h2><?= $h($classes[$classId]['class']) ?></h2>
            <div class="bk-pick"><select class="form-control" name="how" aria-label="Class" data-go="<?= $me ?>?class="><?= bulk_class_options($classes, $classId) ?></select></div></header>
          <?php if (!$rows): ?>
            <div class="empty"><h3>No subjects yet</h3><p>This class has no subjects.</p><a class="btn btn-primary" href="bulk-subjects.php">Add subjects to classes</a></div>
          <?php else: ?>
            <div class="block-body">
              <label for="fill">One teacher for many subjects</label>
              <div class="d-flex flex-wrap" style="gap:.5rem">
                <div class="bk-pick"><select class="form-control" id="fill" name="how"><option value="">Choose a teacher…</option>
                  <?php foreach ($form as $t): ?><option value="<?= $t ?>"><?= $h($staff[$t]) ?> (class teacher)</option><?php endforeach; ?>
                  <?= $options(0) ?></select></div>
                <button type="button" class="btn btn-outline-secondary" id="fillFree">Give the subjects without a teacher</button>
              </div>
            </div>
            <ul class="rows">
              <?php foreach ($rows as $r): $id = (int) $r['id']; $ids = $now[$id];
                  $one = count($ids) === 1 && isset($staff[$ids[0]]) ? $ids[0] : 0; // else kept with its own line: two teachers, or one who left
                  $pick = array_key_exists($id, $asked) ? $asked[$id] : ($ids && !$one ? -1 : $one); ?>
                <li><span class="row-main"><strong id="s<?= $id ?>"><?= $h($r['subject']) ?></strong><small data-now><?= $ids ? 'Now ' . $h($who($ids)) : 'No teacher' ?></small></span>
                  <span class="bk-pick"><select class="form-control" aria-labelledby="s<?= $id ?>" data-s="<?= $id ?>" data-was="<?= implode(',', $ids) ?>" data-first="<?= $ids && !$one ? 'keep' : $one ?>"<?= $ids && !array_intersect_key(array_flip($ids), $staff) ? ' data-left' : '' ?>>
                    <?php if ($ids && !$one): ?><option value="keep"<?= $pick === -1 ? ' selected' : '' ?>><?= $h($who($ids)) ?><?= count($ids) === 1 ? ' (no longer active)' : '' ?></option><?php endif; ?>
                    <option value="0"<?= $pick === 0 ? ' selected' : '' ?>>No teacher</option><?= $options($pick) ?></select></span></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
        <?php if ($rows): ?><div class="bk-actions"><span class="bk-count" data-count aria-live="polite"></span><button class="btn btn-primary">Check the changes</button></div><?php endif; ?>
      </form>
    <?php
    // ---------- One teacher: tick the subjects, class by class
    else:
        $bySubject = [];
        foreach ($rows as $r) {
            $bySubject[bulk_name_key($r['subject'])]['name'] ??= (string) $r['subject'];
            $bySubject[bulk_name_key($r['subject'])]['rows'][] = $r;
        }
        ksort($bySubject); ?>
      <form method="post" action="<?= $me ?>" id="bulkForm" data-guard="<?= $step === 'edit' ? 'unsaved' : '' ?>">
        <?= bulk_fields(['by' => 'teacher', 'id' => $teacherId]) ?>
        <input type="hidden" name="step" value="preview">
        <section class="block">
          <header class="block-head"><h2>Teacher</h2></header>
          <div class="block-body"><div class="bk-pick"><select class="form-control" name="how" aria-label="Teacher" data-go="<?= $me ?>?teacher="><option value="0">Choose a teacher…</option>
            <?php foreach ($staff as $id => $name): ?><option value="<?= $id ?>"<?= $id === $teacherId ? ' selected' : '' ?>><?= $h($name) ?></option><?php endforeach; ?></select></div></div>
        </section>
        <?php if ($teacherId): ?>
          <section class="block">
            <header class="block-head"><h2>Tick what <?= $h($staff[$teacherId]) ?> teaches</h2></header>
            <div class="block-body">
              <div class="form-group bk-pick"><label for="find">Find a subject</label><input type="search" class="form-control" id="find" name="how" placeholder="For example Mathematics" autocomplete="off"></div>
              <?php foreach ($bySubject as $s): ?>
                <div class="bk-section" data-subject="<?= $h(mb_strtolower($s['name'])) ?>">
                  <div class="bk-section-head"><strong><?= $h($s['name']) ?></strong></div>
                  <div class="bk-ticks">
                    <?php foreach ($s['rows'] as $r) {
                        $id = (int) $r['id'];
                        $has = in_array($teacherId, $now[$id], true);
                        $others = array_values(array_diff($now[$id], [$teacherId]));
                        $on = array_key_exists($id, $asked) ? $asked[$id] === $teacherId : $has;
                        echo bulk_tick((string) $id, $classes[(int) $r['class_id']]['class'], $on, 'data-t data-has="' . ($has ? 1 : 0) . '" data-was="' . implode(',', $now[$id]) . '" data-rest="' . ($others[0] ?? 0) . '"', $others ? ($has ? 'with ' : '') . $who($others) : ($has ? '' : 'no teacher'));
                    } ?>
                  </div>
                </div>
              <?php endforeach; ?>
              <p class="text-muted mb-0" id="noneFound" hidden>No subject has that name.</p>
            </div>
          </section>
          <div class="bk-actions"><span class="bk-count" data-count aria-live="polite"></span><button class="btn btn-primary">Check the changes</button></div>
        <?php endif; ?>
      </form>
    <?php endif;
    $extraScripts = '<script>
(function () {
  var B = Bulk, f = document.getElementById("bulkForm"), by = "' . ($byTeacher ? 'teacher' : 'class') . '", id = ' . ($byTeacher ? $teacherId : $classId) . ', fill = document.getElementById("fill"), find = document.getElementById("find");
  B.all("[data-go]").forEach(function (s) { var was = s.value; s.addEventListener("change", function () { if (window.rindaGuard && !rindaGuard.ok()) { s.value = was; return; } location.href = s.getAttribute("data-go") + s.value; }); });
  if (!f || !f.querySelector("[data-count]")) return;
  function set() {
    return by === "class"
      ? B.all("[data-s]").filter(function (s) { return s.value !== s.getAttribute("data-first"); }).map(function (s) { return [+s.getAttribute("data-s"), +s.value, s.getAttribute("data-was")]; })
      : B.all("[data-t]").filter(function (t) { return t.checked !== (t.getAttribute("data-has") === "1"); }).map(function (t) { return [+t.value, t.checked ? id : +t.getAttribute("data-rest"), t.getAttribute("data-was")]; });
  }
  if (fill) document.getElementById("fillFree").addEventListener("click", function () {
    if (!fill.value) { B.say("Choose a teacher first.", true); fill.focus(); return; }
    var free = B.all("[data-s]").filter(function (s) { return s.value === "0" || (s.value === "keep" && s.hasAttribute("data-left")); });
    free.forEach(function (s) { s.value = fill.value; });
    B.say(free.length ? B.many(free.length, "subject") + " filled in. Nothing is saved yet." : "Every subject here has a teacher.", free.length ? false : true);
    document.dispatchEvent(new Event("bulk"));
  });
  if (find) find.addEventListener("input", function () {
    var q = find.value.trim().toLowerCase(), n = 0;
    B.all("[data-subject]").forEach(function (s) { var hit = s.getAttribute("data-subject").indexOf(q) > -1; s.hidden = !hit; n += hit ? 1 : 0; });
    document.getElementById("noneFound").hidden = n > 0;
  });
  if (find) find.addEventListener("keydown", function (e) { if (e.key === "Enter") e.preventDefault(); });
  B.form(f, function () { var s = set(); return s.length ? { by: by, id: id, set: s } : "You have not changed any teacher."; }, function () {
    var n = set().length;
    f.querySelector("[data-count]").textContent = n ? B.many(n, "change") + " not saved yet" : "No changes yet";
    B.all("[data-s]").forEach(function (s) { s.closest("li").classList.toggle("bk-changed", s.value !== s.getAttribute("data-first")); });
  });
})();
</script>';
    endif;
endif;
require __DIR__ . '/bulk-setup-bottom.php';
