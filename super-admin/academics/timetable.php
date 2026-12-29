<?php
// Academics > Timetable: the school's periods (lessons and breaks) and each
// class's weekly timetable. A teacher can't be put in two classes at the same
// time. Teachers see theirs under "My timetable"; parents see their child's.
declare(strict_types=1);

$pageTitle  = 'Timetable';
$activePage = 'timetable';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/timetable-print.php';
require_once __DIR__ . '/../../includes/class-list.php';
require_once __DIR__ . '/../../includes/teacher-pick.php';

timetable_ensure($pdo);
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$classes = class_list_names($pdo);
$teachers = [];
foreach ($pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name") as $t) {
    $teachers[(int) $t['id']] = $t['name'];
}

$view = (string) ($_GET['view'] ?? 'class');
if (!in_array($view, ['class', 'teacher', 'periods', 'print'], true)) {
    $view = 'class';
}
$classId = (int) ($_GET['class_id'] ?? 0);
if (!isset($classes[$classId])) {
    $classId = 0;
}
$teacherId = (int) ($_GET['teacher_id'] ?? 0);

$flash = $_SESSION['tt_flash'] ?? null;
unset($_SESSION['tt_flash']);

/**
 * Tells teachers that their own timetable changed. A timetable is typed one lesson at a time, so
 * someone who has an unread line from the last few hours is not told again.
 */
$tellTeachers = function (array $ids) use ($pdo): void {
    if (!($ids = array_filter(array_map('intval', $ids)))) {
        return;
    }
    require_once __DIR__ . '/../../includes/notices.php';
    try {
        $st = $pdo->prepare("SELECT user_id FROM app_notices WHERE who = 'staff' AND kind = 'timetable' AND ref = 'tt' AND read_at IS NULL AND created_at > ?");
        $st->execute([date('Y-m-d H:i:s', time() - 6 * 3600)]);
        $ids = array_diff($ids, array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)));
    } catch (PDOException $e) {
        // no notice was ever made here
    }
    notice($pdo, 'timetable', 'staff', $ids, 'Timetable changed', 'Your timetable has changed. Open it to see your lessons.', ['staffs' => 'academics/timetable.php', 'admin' => 'academics/timetable.php'], 'tt');
};
$periodTeachers = function (int $periodId) use ($pdo): array {
    $st = $pdo->prepare('SELECT DISTINCT teacher_id FROM timetable_entries WHERE period_id = ? AND teacher_id > 0');
    $st->execute([$periodId]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
};
$periodRow = function (int $periodId) use ($pdo): array {
    $st = $pdo->prepare('SELECT start_time, end_time, is_break FROM timetable_periods WHERE id = ?');
    $st->execute([$periodId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: ['is_break' => 1];
};
$slotRow = function (int $classId, int $day, int $periodId) use ($pdo): array {
    $st = $pdo->prepare('SELECT subject_id, teacher_id, note FROM timetable_entries WHERE class_id = ? AND day = ? AND period_id = ?');
    $st->execute([$classId, $day, $periodId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: [];
};

$timeOk = fn(string $t) => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $back = 'timetable.php';
    $result = ['type' => 'danger', 'message' => 'Unknown action.'];
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        if ($action === 'period_save' || $action === 'period_delete') {
            $back = 'timetable.php?view=periods';
            $id = (int) ($_POST['id'] ?? 0);
            if ($action === 'period_delete') {
                $used = $pdo->prepare('SELECT COUNT(*) FROM timetable_entries WHERE period_id = ?');
                $used->execute([$id]);
                $n = (int) $used->fetchColumn();
                $who = $periodRow($id)['is_break'] ? [] : $periodTeachers($id);
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM timetable_entries WHERE period_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM timetable_periods WHERE id = ?')->execute([$id]);
                $pdo->commit();
                $tellTeachers($who);
                $result = ['type' => 'success', 'message' => 'Period deleted' . ($n ? " along with $n timetable slot" . ($n === 1 ? '' : 's') : '') . '.'];
            } else {
                $label = trim((string) ($_POST['label'] ?? ''));
                $start = (string) ($_POST['start_time'] ?? '');
                $end = (string) ($_POST['end_time'] ?? '');
                $isBreak = !empty($_POST['is_break']) ? 1 : 0;
                if ($label === '' || mb_strlen($label) > 40) {
                    throw new RuntimeException('Give the period a name of up to 40 characters (e.g. "Period 1" or "Break").');
                }
                if (!$timeOk($start) || !$timeOk($end) || $end <= $start) {
                    throw new RuntimeException('Check the times: the period must end after it starts.');
                }
                $ov = $pdo->prepare('SELECT label FROM timetable_periods WHERE id <> ? AND start_time < ? AND end_time > ? LIMIT 1');
                $ov->execute([$id, $end . ':00', $start . ':00']);
                if (($other = $ov->fetchColumn()) !== false) {
                    throw new RuntimeException("$label overlaps with $other. Periods can't overlap.");
                }
                // The same name twice would mix up lessons. Two breaks may share one, and so may periods saved that way long ago.
                $old = $pdo->prepare('SELECT label, is_break FROM timetable_periods WHERE id = ?');
                $old->execute([$id]);
                $old = $old->fetch(PDO::FETCH_ASSOC);
                if (!$old || mb_strtolower(trim($old['label'])) !== mb_strtolower($label) || (int) $old['is_break'] !== $isBreak) {
                    $same = $pdo->prepare('SELECT start_time FROM timetable_periods WHERE id <> ? AND LOWER(TRIM(label)) = LOWER(?) AND NOT (is_break = 1 AND ? = 1) LIMIT 1');
                    $same->execute([$id, $label, $isBreak]);
                    if (($at = $same->fetchColumn()) !== false) {
                        throw new RuntimeException("The name $label is already used for the period at " . timetable_time($at) . '. Choose another name.');
                    }
                }
                if ($id > 0) {
                    $was = $periodRow($id);
                    $pdo->prepare('UPDATE timetable_periods SET label = ?, start_time = ?, end_time = ?, is_break = ? WHERE id = ?')
                        ->execute([$label, $start, $end, $isBreak, $id]);
                    $now = $periodRow($id);
                    if ($was !== $now && !($was['is_break'] && $now['is_break'])) {
                        $tellTeachers($periodTeachers($id));
                    }
                    // Lessons already placed in a period that becomes a break are kept but not
                    // shown, so they come back if it is made a lesson again.
                    $kept = 0;
                    if ($isBreak) {
                        $c = $pdo->prepare('SELECT COUNT(*) FROM timetable_entries WHERE period_id = ?');
                        $c->execute([$id]);
                        $kept = (int) $c->fetchColumn();
                    }
                    $result = ['type' => 'success', 'message' => "$label saved."
                        . ($kept ? " It is now a break, so its $kept lesson" . ($kept === 1 ? ' is' : 's are') . ' hidden from the timetables.' : '')];
                } else {
                    $pdo->prepare('INSERT INTO timetable_periods (label, start_time, end_time, is_break) VALUES (?, ?, ?, ?)')
                        ->execute([$label, $start, $end, $isBreak]);
                    $result = ['type' => 'success', 'message' => "$label added."];
                }
            }
        } elseif ($action === 'slot_save' || $action === 'slot_clear') {
            $cid = (int) ($_POST['class_id'] ?? 0);
            $day = (int) ($_POST['day'] ?? 0);
            $pid = (int) ($_POST['period_id'] ?? 0);
            $back = 'timetable.php?class_id=' . $cid;
            if (!isset($classes[$cid]) || !isset(TIMETABLE_DAYS[$day])) {
                throw new RuntimeException('Choose a class and day.');
            }
            $p = $pdo->prepare('SELECT * FROM timetable_periods WHERE id = ?');
            $p->execute([$pid]);
            $period = $p->fetch(PDO::FETCH_ASSOC);
            if (!$period || $period['is_break']) {
                throw new RuntimeException('That period does not exist or is a break.');
            }
            $slot = TIMETABLE_DAYS[$day] . ', ' . $period['label'];
            $was = $slotRow($cid, $day, $pid);
            if ($action === 'slot_clear') {
                $pdo->prepare('DELETE FROM timetable_entries WHERE class_id = ? AND day = ? AND period_id = ?')->execute([$cid, $day, $pid]);
                $tellTeachers([$was['teacher_id'] ?? 0]);
                $result = ['type' => 'success', 'message' => "$slot cleared."];
            } else {
                $subjectId = (int) ($_POST['subject_id'] ?? 0) ?: null;
                $tid = (int) ($_POST['teacher_id'] ?? 0) ?: null;
                $note = trim((string) ($_POST['note'] ?? ''));
                if ($subjectId === null && $note === '') {
                    throw new RuntimeException('Choose a subject or write an activity (e.g. Assembly, Sports).');
                }
                if (mb_strlen($note) > 60) {
                    throw new RuntimeException('The activity/note can be 60 characters at most.');
                }
                if ($subjectId !== null) {
                    $s = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id = ? AND class_id = ?');
                    $s->execute([$subjectId, (string) $cid]);
                    if (!$s->fetchColumn()) {
                        throw new RuntimeException('That subject is not one of this class\'s subjects.');
                    }
                }
                if ($tid !== null) {
                    if (!isset($teachers[$tid])) {
                        // A teacher whose account was disabled may stay in the slot they already hold.
                        $k = $pdo->prepare("SELECT TRIM(CONCAT(s.first_name, ' ', s.last_name)) FROM timetable_entries e JOIN staffs s ON s.id = e.teacher_id
                                WHERE e.class_id = ? AND e.day = ? AND e.period_id = ? AND e.teacher_id = ?");
                        $k->execute([$cid, $day, $pid, $tid]);
                        if (($kept = $k->fetchColumn()) !== false) {
                            $teachers[$tid] = (string) $kept;
                        }
                    }
                    if (!isset($teachers[$tid])) {
                        throw new RuntimeException('Choose an active member of staff.');
                    }
                    $c = $pdo->prepare('SELECT e.class_id FROM timetable_entries e INNER JOIN classes k ON k.id = e.class_id AND k.status = 1
                            WHERE e.teacher_id = ? AND e.day = ? AND e.period_id = ? AND e.class_id <> ? LIMIT 1');
                    $c->execute([$tid, $day, $pid, $cid]);
                    if (($busy = $c->fetchColumn()) !== false) {
                        throw new RuntimeException("{$teachers[$tid]} already teaches " . ($classes[(int) $busy] ?? 'another class') . " on $slot.");
                    }
                }
                $pdo->prepare('INSERT INTO timetable_entries (class_id, day, period_id, subject_id, teacher_id, note, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE subject_id = VALUES(subject_id), teacher_id = VALUES(teacher_id),
                            note = VALUES(note), updated_by = VALUES(updated_by)')
                    ->execute([$cid, $day, $pid, $subjectId, $tid, $note === '' ? null : $note, (int) $user_id]);
                if ($was !== $slotRow($cid, $day, $pid)) {
                    $tellTeachers(array_unique([(int) ($was['teacher_id'] ?? 0), (int) $tid]));
                }
                $result = ['type' => 'success', 'message' => "$slot saved."];
            }
        } elseif ($action === 'copy_class') {
            $cid = (int) ($_POST['class_id'] ?? 0);
            $from = (int) ($_POST['from_class_id'] ?? 0);
            $back = 'timetable.php?class_id=' . $cid;
            if (!isset($classes[$cid]) || !isset($classes[$from]) || $cid === $from) {
                throw new RuntimeException('Choose another class to copy from.');
            }
            // Copies activities (notes) only; subjects differ between classes and teachers would clash.
            $pdo->prepare('INSERT IGNORE INTO timetable_entries (class_id, day, period_id, note, updated_by)
                    SELECT ?, day, period_id, note, ? FROM timetable_entries WHERE class_id = ? AND subject_id IS NULL AND note IS NOT NULL')
                ->execute([$cid, (int) $user_id, $from]);
            $result = ['type' => 'success', 'message' => 'Activities copied from ' . $classes[$from] . ' into empty slots.'];
        }
    } catch (RuntimeException $e) {
        $result = ['type' => 'danger', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('timetable: ' . $e->getMessage());
        $result = ['type' => 'danger', 'message' => 'Could not save the timetable.'];
    }
    $_SESSION['tt_flash'] = $result;
    header('Location: ' . $back);
    exit;
}

$periods = timetable_periods($pdo);
$periodUse = []; // period id => [lessons, classes], told before a period is deleted
if ($view === 'periods') {
    foreach ($pdo->query('SELECT period_id, COUNT(*) AS lessons, COUNT(DISTINCT class_id) AS classes FROM timetable_entries GROUP BY period_id') as $u) {
        $periodUse[(int) $u['period_id']] = [(int) $u['lessons'], (int) $u['classes']];
    }
}
$subjects = [];
$subjectTeacher = [];
if ($view === 'class' && $classId) {
    $st = $pdo->prepare('SELECT id, TRIM(subject) AS subject FROM subjects WHERE class_id = ?
        AND (status = 1 OR id IN (SELECT subject_id FROM timetable_entries WHERE class_id = ? AND subject_id IS NOT NULL)) ORDER BY subject');
    $st->execute([(string) $classId, $classId]);
    $subjects = $st->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($subjects) {
        // The teacher assigned to each subject, to pre-fill the editor (kept in
        // either of two places, see includes/subject-teacher.php).
        $in = implode(',', array_fill(0, count($subjects), '?'));
        $st = $pdo->prepare("SELECT subject_id, teacher_id FROM assigned_subjects WHERE subject_id IN ($in)
            UNION ALL SELECT id, assigned FROM subjects WHERE id IN ($in) AND assigned > 0");
        $st->execute(array_merge(array_keys($subjects), array_keys($subjects)));
        foreach ($st as $r) {
            $subjectTeacher[(int) $r['subject_id']] = (int) $r['teacher_id'];
        }
    }
}
$grid = [];
if ($view === 'class' && $classId) {
    $grid = timetable_grid($pdo, 'class', $classId);
} elseif ($view === 'teacher' && $teacherId) {
    $grid = timetable_grid($pdo, 'teacher', $teacherId);
}
// Lessons that still name a teacher who has left or a subject that was removed.
$outdated = [];
if ($view === 'class' && $classId) {
    foreach ($periods as $p) {
        foreach (TIMETABLE_DAYS as $d => $dayName) {
            $e = $p['is_break'] ? null : ($grid[$d][(int) $p['id']] ?? null);
            if (!$e) {
                continue;
            }
            if ($e['teacher_id'] && !isset($teachers[(int) $e['teacher_id']])) {
                $outdated[] = "$dayName, {$p['label']}: " . ($e['teacher'] ?: 'the teacher') . ' is no longer active';
            }
            if ($e['subject_id'] && (int) ($e['subject_status'] ?? 0) !== 1) {
                $outdated[] = "$dayName, {$p['label']}: " . ($e['subject'] ?: 'the subject') . ' was removed from this class';
            }
        }
    }
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
echo timetable_css();
$sheets = $view === 'print' ? timetable_class_sheets($pdo, $classes)
    : ($view === 'class' && $classId ? [['title' => $classes[$classId], 'grid' => $grid, 'show' => 'class']]
    : ($view === 'teacher' && isset($teachers[$teacherId]) ? [['title' => $teachers[$teacherId], 'grid' => $grid, 'show' => 'teacher']] : []));
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?php timetable_sheets($pdo, $periods, $sheets); ?>
    <div class="row align-items-center my-3">
      <div class="col">
        <h2 class="page-title mb-1">Timetable</h2>
        <p class="text-muted mb-0 no-print">Set the school's periods once, then fill in each class's week. Click a slot to edit it.</p>
      </div>
      <div class="col-auto no-print mt-2 mt-md-0">
        <?php if (($view === 'class' && $classId) || ($view === 'teacher' && $teacherId)): ?>
          <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><span class="fe fe-printer mr-2"></span>Print</button>
        <?php endif; ?>
        <?php if ($view === 'class' && $periods): ?>
          <a class="btn btn-outline-secondary" href="timetable.php?view=print">Print all classes</a>
        <?php endif; ?>
      </div>
    </div>

    <ul class="nav nav-tabs mb-3 no-print">
      <li class="nav-item"><a class="nav-link <?= $view === 'class' ? 'active' : '' ?>" href="timetable.php<?= $classId ? '?class_id=' . $classId : '' ?>">Class timetables</a></li>
      <li class="nav-item"><a class="nav-link <?= $view === 'teacher' ? 'active' : '' ?>" href="timetable.php?view=teacher">By teacher</a></li>
      <li class="nav-item"><a class="nav-link <?= $view === 'periods' ? 'active' : '' ?>" href="timetable.php?view=periods">Periods &amp; breaks</a></li>
    </ul>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $h($flash['type']) ?> no-print"><?= $h($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($view === 'print'): ?>
      <?= timetable_print_all($periods, $classes, $sheets) ?>
    <?php elseif ($view === 'periods'): ?>
      <div class="card shadow mb-4">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:.5rem">
            <h5 class="card-title mb-0">Periods &amp; breaks</h5>
            <div class="d-flex flex-wrap justify-content-end" style="gap:.5rem"><a class="btn btn-<?= $periods ? 'outline-primary' : 'primary' ?> btn-sm" href="timetable-day.php"><span class="fe fe-clock mr-1"></span>Make my day</a>
            <button type="button" class="btn btn-<?= $periods ? 'primary' : 'outline-primary' ?> btn-sm" id="newPeriodBtn"><span class="fe fe-plus mr-1"></span>Add period</button></div>
          </div>
          <?php if (!$periods): ?>
            <p class="text-muted">No periods yet. Press Make my day: you type when the day starts and how long a lesson is, and Rinda fills in all the times. Or add the lessons and breaks one by one.</p>
          <?php else: ?>
            <table class="table table-sm">
              <thead><tr><th>Name</th><th>Starts</th><th>Ends</th><th>Type</th><th class="text-right">Action</th></tr></thead>
              <tbody>
                <?php foreach ($periods as $p): ?>
                  <tr>
                    <td><?= $h($p['label']) ?></td>
                    <td><?= $h(timetable_time($p['start_time'])) ?></td>
                    <td><?= $h(timetable_time($p['end_time'])) ?></td>
                    <td><?= $p['is_break'] ? '<span class="badge badge-light">Break</span>' : 'Lesson' ?></td>
                    <td class="text-right text-nowrap">
                      <button type="button" class="btn btn-sm btn-outline-primary edit-period" data-id="<?= (int) $p['id'] ?>"
                        data-label="<?= $h($p['label']) ?>" data-start="<?= $h(substr($p['start_time'], 0, 5)) ?>"
                        data-end="<?= $h(substr($p['end_time'], 0, 5)) ?>" data-break="<?= (int) $p['is_break'] ?>">Edit</button>
                      <form method="post" class="d-inline delete-period-form" data-name="<?= $h($p['label'] . ' (' . timetable_time($p['start_time']) . ')') ?>" data-lessons="<?= $periodUse[(int) $p['id']][0] ?? 0 ?>" data-classes="<?= $periodUse[(int) $p['id']][1] ?? 0 ?>">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="period_delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <div class="modal fade" id="periodModal" tabindex="-1" role="dialog" aria-labelledby="periodModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <form method="post" class="modal-content" id="periodForm">
            <div class="modal-header">
              <h5 class="modal-title" id="periodModalLabel">Add period</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <input type="hidden" name="action" value="period_save">
              <input type="hidden" name="id" value="">
              <div class="form-group">
                <label for="p_label">Name</label>
                <input class="form-control" id="p_label" name="label" maxlength="40" required placeholder="Period 1">
              </div>
              <div class="form-row">
                <div class="form-group col-6"><label for="p_start">Starts</label><input type="time" class="form-control" id="p_start" name="start_time" required></div>
                <div class="form-group col-6"><label for="p_end">Ends</label><input type="time" class="form-control" id="p_end" name="end_time" required></div>
              </div>
              <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="p_break" name="is_break" value="1">
                <label class="custom-control-label" for="p_break">This is a break (no lessons)</label>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary" id="periodSave">Add</button>
            </div>
          </form>
        </div>
      </div>

    <?php elseif ($view === 'teacher'): ?>
      <form method="get" class="form-inline mb-3 no-print">
        <input type="hidden" name="view" value="teacher">
        <label for="teacher_id" class="mr-2">Teacher</label>
        <select class="custom-select mr-2" id="teacher_id" name="teacher_id" onchange="this.form.submit()">
          <option value="">Choose a teacher</option>
          <?= teacher_options($pdo, $teachers, $teacherId) ?>
        </select>
        <noscript><button class="btn btn-primary">Show</button></noscript>
      </form>
      <?php if ($teacherId && isset($teachers[$teacherId])): ?>
        <div class="card shadow mb-4">
          <div class="card-body">
            <h5 class="mb-3"><?= $h($teachers[$teacherId]) ?></h5>
            <?php timetable_render($periods, $grid, 'teacher'); ?>
          </div>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <form method="get" class="form-inline mb-3 no-print">
        <label for="class_id" class="mr-2">Class</label>
        <select class="custom-select mr-2" id="class_id" name="class_id" onchange="this.form.submit()">
          <option value="">Choose a class</option>
          <?php foreach ($classes as $id => $name): ?>
            <option value="<?= $id ?>" <?= $id === $classId ? 'selected' : '' ?>><?= $h($name) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-primary">Show</button></noscript>
      </form>

      <?php if (!$periods): ?>
        <div class="alert alert-info">Start by adding the school's periods and breaks under <a href="timetable.php?view=periods">Periods &amp; breaks</a>.</div>
      <?php elseif ($classId): ?>
        <div class="card shadow mb-4">
          <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
              <h5 class="mb-0"><?= $h($classes[$classId]) ?></h5>
              <?php if (!$subjects): ?>
                <span class="text-muted small no-print">This class has no subjects yet; add them under Subjects. Activities can still be added.</span>
              <?php endif; ?>
            </div>
            <?php if ($outdated): ?>
              <div class="alert alert-warning no-print">These lessons need a change:
                <ul class="mb-0 pl-3"><?php foreach ($outdated as $o): ?><li><?= $h($o) ?></li><?php endforeach; ?></ul>
              </div>
            <?php endif; ?>
            <?php timetable_render($periods, $grid, 'class', true); ?>
          </div>
        </div>
        <form method="post" class="form-inline mb-4 no-print" id="copyForm">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="copy_class">
          <input type="hidden" name="class_id" value="<?= $classId ?>">
          <label for="from_class_id" class="mr-2 small text-muted">Copy activities (Assembly, Sports&hellip;) from</label>
          <select class="custom-select custom-select-sm mr-2" id="from_class_id" name="from_class_id">
            <?php foreach ($classes as $id => $name): if ($id === $classId) continue; ?>
              <option value="<?= $id ?>"><?= $h($name) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-outline-secondary">Copy into empty slots</button>
        </form>

        <div class="modal fade" id="slotModal" tabindex="-1" role="dialog" aria-labelledby="slotModalLabel" aria-hidden="true">
          <div class="modal-dialog" role="document">
            <form method="post" class="modal-content" id="slotForm">
              <div class="modal-header">
                <h5 class="modal-title" id="slotModalLabel">Slot</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                <input type="hidden" name="action" value="slot_save">
                <input type="hidden" name="class_id" value="<?= $classId ?>">
                <input type="hidden" name="day" value="">
                <input type="hidden" name="period_id" value="">
                <div class="form-group">
                  <label for="s_subject">Subject</label>
                  <select class="custom-select" id="s_subject" name="subject_id">
                    <option value="">&mdash; None (activity only) &mdash;</option>
                    <?php foreach ($subjects as $id => $name): ?>
                      <option value="<?= (int) $id ?>" data-teacher="<?= (int) ($subjectTeacher[(int) $id] ?? 0) ?>"><?= $h($name) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="s_teacher">Teacher</label>
                  <select class="custom-select" id="s_teacher" name="teacher_id">
                    <option value="">&mdash; None &mdash;</option>
                    <?= teacher_options($pdo, $teachers) ?>
                  </select>
                </div>
                <div class="form-group mb-0">
                  <label for="s_note">Activity / note <span class="text-muted small">(optional)</span></label>
                  <input class="form-control" id="s_note" name="note" maxlength="60" placeholder="e.g. Assembly, Sports, Library, Lab 2">
                </div>
              </div>
              <div class="modal-footer justify-content-between">
                <button type="submit" class="btn btn-outline-danger" id="slotClear" name="action" value="slot_clear" formnovalidate>Clear slot</button>
                <div>
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Save</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  // Periods
  $('#newPeriodBtn').on('click', function () {
    var f = $('#periodForm')[0]; f.reset(); $(f).find('[name=id]').val('');
    $('#periodModalLabel').text('Add period'); $('#periodSave').text('Add'); $('#periodModal').modal('show');
  });
  $(document).on('click', '.edit-period', function () {
    var d = $(this).data(), f = $('#periodForm');
    f.find('[name=id]').val(d.id); $('#p_label').val(d.label); $('#p_start').val(d.start); $('#p_end').val(d.end);
    $('#p_break').prop('checked', String(d.break) === '1');
    $('#periodModalLabel').text('Edit period'); $('#periodSave').text('Save'); $('#periodModal').modal('show');
  });
  $(document).on('submit', '.delete-period-form', function () {
    var d = $(this).data(), n = +d.lessons, c = +d.classes;
    return confirm('Delete ' + d.name + '? ' + (n ? 'Its ' + n + ' lesson' + (n === 1 ? '' : 's') + ' in ' + c + ' class' + (c === 1 ? '' : 'es') + ' will be deleted too, and cannot be brought back.' : 'It has no lessons.'));
  });
  // Slots
  function openSlot(td) {
    var d = $(td).data(), f = $('#slotForm');
    f.find('[name=day]').val(d.day); f.find('[name=period_id]').val(d.period);
    $('#s_subject').val(d.subject ? String(d.subject) : '');
    // The slot's own teacher stays selectable even when that account is disabled.
    $('#s_teacher option.js-kept').remove();
    if (d.teacher && !$('#s_teacher option[value="' + d.teacher + '"]').length) {
      $('#s_teacher').append($('<option class="js-kept"></option>').val(String(d.teacher)).text((d.teacherName || 'Current teacher') + ' (inactive)'));
    }
    $('#s_teacher').val(d.teacher ? String(d.teacher) : '');
    $('#s_note').val(d.note || '');
    $('#slotClear').toggle(!!(d.subject || d.note));
    $('#slotModalLabel').text(d.slot); $('#slotModal').modal('show');
  }
  $(document).on('click', '.tt-edit', function () { openSlot(this); });
  $(document).on('keydown', '.tt-edit', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openSlot(this); } });
  $('#s_subject').on('change', function () {
    var t = $(this).find(':selected').data('teacher');
    if (t && $('#s_teacher option[value="' + t + '"]').length) { $('#s_teacher').val(String(t)); }
  });
  $('#copyForm').on('submit', function () {
    return confirm('Copy activities from ' + $('#from_class_id option:selected').text() + ' into this class\'s empty slots?');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
