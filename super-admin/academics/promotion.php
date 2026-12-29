<?php
// Academics > Promote Students.
//
// Moves students to their next class in bulk, either the whole school at the
// end of a session (a class-to-class mapping) or one class at a time with
// individual students held back. Islamiyyah second classes (2ndClass_id) use
// the same mapping. Nothing changes until the preview is confirmed; every
// change is logged per batch and the latest batch can be undone.
declare(strict_types=1);

$pageTitle  = 'Promote Students';
$activePage = 'promotion';

require_once __DIR__ . '/../settings.php';

require_once __DIR__ . '/../../includes/next-term.php';
require_once __DIR__ . '/../../includes/promotion-undo.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['promotion_flash'] ?? null;
unset($_SESSION['promotion_flash']);

// ---------- Classes ----------
$classes = [];
try {
    $rows = $pdo->query("SELECT c.id, c.class, s.section,
            (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.status = 1) AS main_count,
            (SELECT COUNT(*) FROM students st WHERE st.`2ndClass_id` = c.id AND st.status = 1) AS second_count
        FROM classes c INNER JOIN sections s ON s.id = c.section_id
        WHERE c.status = 1
        ORDER BY c.section_id, c.class")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $classes[(int) $r['id']] = $r;
    }
} catch (PDOException $e) {
    error_log('promotion classes: ' . $e->getMessage());
}
$className = fn(?int $id) => $id !== null && isset($classes[$id])
    ? trim($classes[$id]['class']) . ' (' . $classes[$id]['section'] . ')' : 'Unknown class';
$targetLabel = fn(string $t) => $t === 'graduate' ? 'Graduated / left school' : $className((int) substr($t, 2));

$savedMap = [];
try {
    foreach ($pdo->query('SELECT class_id, target FROM class_promotion_map') as $r) {
        $savedMap[(int) $r['class_id']] = $r['target'];
    }
} catch (PDOException $e) {
    // Table missing until the migration is run; mapping just starts blank.
}

/** Valid target value: 'c:<active class id>' or 'graduate'. */
$validTarget = function (string $t) use ($classes): bool {
    if ($t === 'graduate') {
        return true;
    }
    return preg_match('/^c:(\d+)$/', $t, $m) === 1 && isset($classes[(int) $m[1]]);
};

/**
 * Work out every change without touching the database.
 * $moves: list of [source class id, target, ?array of "field:studentId" picks]
 * Returns a list of changes, each one student + one field.
 */
$planChanges = function (array $moves, bool $include2nd, bool $lock) use ($pdo): array {
    $changes = [];
    $forUpdate = $lock ? ' FOR UPDATE' : '';
    foreach ($moves as [$source, $target, $picks]) {
        $fields = ['class_id'];
        if ($include2nd) {
            $fields[] = '2ndClass_id';
        }
        foreach ($fields as $field) {
            $where = $field === 'class_id'
                ? 'class_id = ? AND status = 1'
                : '`2ndClass_id` = ? AND status = 1';
            $stmt = $pdo->prepare("SELECT id, firstName, lastName, admission_no, status, multiClass
                FROM students WHERE $where ORDER BY firstName, lastName$forUpdate");
            $stmt->execute([$source]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $st) {
                if ($picks !== null && !in_array($field . ':' . $st['id'], $picks, true)) {
                    continue; // held back
                }
                $change = [
                    'student_id' => (int) $st['id'],
                    'name' => trim($st['firstName'] . ' ' . $st['lastName']),
                    'admission_no' => $st['admission_no'],
                    'field' => $field,
                    'source' => $source,
                    'target' => $target,
                    'old_class_id' => $source, 'new_class_id' => $source,
                    'old_status' => (int) $st['status'], 'new_status' => (int) $st['status'],
                    'old_multi' => (int) $st['multiClass'], 'new_multi' => (int) $st['multiClass'],
                ];
                if ($target === 'graduate') {
                    if ($field === 'class_id') {
                        $change['new_status'] = 0;            // keeps last class for records
                    } else {
                        $change['new_class_id'] = null;       // leaves Islamiyyah only
                        $change['new_multi'] = 0;
                    }
                } else {
                    $change['new_class_id'] = (int) substr($target, 2);
                    if ($field === '2ndClass_id') {
                        $change['new_multi'] = 1;             // report cards and lists read it
                    }
                }
                $changes[] = $change;
            }
        }
    }
    return $changes;
};

/**
 * Students in $changes who were already promoted: "field:studentId" => ['at' => date, 'batch' => id]
 * of their latest move. That is anyone moved in the last 8 months by a promotion that was not undone
 * and who is not back in the class they started from. Comparing with the starting class (not the
 * exact class they went to) still knows a student who was put in another arm by hand afterwards,
 * and does not hold back one who was moved up by mistake and returned.
 * Months, not the session name: schools promote both before and after they
 * change the session, and next year's promotion must not be mistaken for a repeat.
 */
$movedBefore = function (array $changes) use ($pdo): array {
    if (!$changes) {
        return [];
    }
    $start = $latest = [];
    $rows = $pdo->query('SELECT l.batch_id, l.student_id, l.field, l.old_class_id, b.created_at
        FROM student_promotion_log l INNER JOIN student_promotion_batches b ON b.id = l.batch_id
        WHERE b.undone_at IS NULL AND b.created_at >= NOW() - INTERVAL 8 MONTH
          AND l.old_class_id IS NOT NULL AND l.new_class_id IS NOT NULL AND l.new_class_id <> l.old_class_id
        ORDER BY l.batch_id, l.id');
    foreach ($rows as $r) {
        $key = $r['field'] . ':' . $r['student_id'];
        $start[$key] = $start[$key] ?? (int) $r['old_class_id'];
        $latest[$key] = ['at' => (string) $r['created_at'], 'batch' => (int) $r['batch_id']];
    }
    $found = [];
    foreach ($changes as $c) {
        $key = $c['field'] . ':' . $c['student_id'];
        if (isset($start[$key]) && $start[$key] !== (int) $c['source']) {
            $found[$key] = $latest[$key];
        }
    }
    return $found;
};
$changeKey = fn(array $c): string => $c['field'] . ':' . $c['student_id'];
$moveAgain = !empty($_POST['again']); // the owner ticked "move them up again too"
$seenBatch = (int) ($_POST['seen_batch'] ?? 0); // the newest promotion when the preview was shown

// ---------- Read the request (preview and confirm share it) ----------
$mode = ($_POST['mode'] ?? $_GET['mode'] ?? 'school') === 'class' ? 'class' : 'school';
// Second classes move with the mapping unless unticked (one-class mode picks them per student).
$include2nd = $mode === 'class' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['include2nd']);
$moves = [];
$errors = [];
$formTargets = [];
$singleSource = (int) ($_POST['source'] ?? $_GET['source'] ?? 0);
$singleTarget = (string) ($_POST['single_target'] ?? '');
$picks = array_values(array_filter((array) ($_POST['pick'] ?? []), 'is_string'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['preview', 'promote'], true)) {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid session. Please refresh and try again.';
    } elseif ($mode === 'school') {
        foreach ((array) ($_POST['target'] ?? []) as $src => $t) {
            $src = (int) $src;
            $t = (string) $t;
            $formTargets[$src] = $t;
            if ($t === '' || !isset($classes[$src])) {
                continue;
            }
            if (!$validTarget($t)) {
                $errors[] = 'Invalid target for ' . $className($src) . '.';
            } elseif ($t === "c:$src") {
                $errors[] = $className($src) . ' cannot be promoted into itself.';
            } else {
                $moves[] = [$src, $t, null];
            }
        }
        if (!$moves && !$errors) {
            $errors[] = 'Choose where at least one class should go.';
        }
    } else {
        if (!isset($classes[$singleSource])) {
            $errors[] = 'Choose the class to promote from.';
        } elseif (!$validTarget($singleTarget)) {
            $errors[] = 'Choose where the students should go.';
        } elseif ($singleTarget === "c:$singleSource") {
            $errors[] = 'Choose a different class to promote into.';
        } elseif (!$picks) {
            $errors[] = 'Tick at least one student to promote.';
        } else {
            $moves[] = [$singleSource, $singleTarget, $picks];
        }
    }
}

// ---------- Confirm: apply in one transaction ----------
if (($_POST['action'] ?? '') === 'promote' && !$errors && $moves) {
    try {
        $pdo->beginTransaction();
        $changes = $planChanges($moves, $include2nd, true);
        if (!$changes) {
            throw new RuntimeException('No students to promote. The classes may have changed; please preview again.');
        }
        // Students already promoted this year stay where they are unless the owner said otherwise.
        // The tick covers only the students in that preview, not any moved since (someone else
        // promoting at the same time, or the same form sent again with the Back button).
        $leftOut = 0;
        if ($already = $movedBefore($changes)) {
            $total = count($changes);
            $changes = array_values(array_filter($changes, fn($c) => !isset($already[$changeKey($c)])
                || ($moveAgain && $already[$changeKey($c)]['batch'] <= $seenBatch)));
            $leftOut = $total - count($changes);
            if (!$changes) {
                throw new RuntimeException('Nothing was changed. All of these students were already promoted this year.');
            }
        }
        $movedFrom = array_column($changes, 'source', 'source');
        $summary = [];
        foreach ($moves as [$src, $t]) {
            if (!isset($movedFrom[$src])) {
                continue; // nobody moved from this class
            }
            $summary[] = $className($src) . ' → ' . $targetLabel($t);
        }
        $pdo->prepare('INSERT INTO student_promotion_batches (mode, session, summary, students_moved, created_by)
            VALUES (?, ?, ?, ?, ?)')->execute([$mode, $curr_session, implode("\n", $summary),
            count(array_unique(array_column($changes, 'student_id'))), (int) $user_id]);
        $batchId = (int) $pdo->lastInsertId();

        $log = $pdo->prepare('INSERT INTO student_promotion_log (batch_id, student_id, field, old_class_id,
            new_class_id, old_status, new_status, old_multi, new_multi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $updMain = $pdo->prepare('UPDATE students SET class_id = ?, status = ?, modified_by = ? WHERE id = ?');
        $updSecond = $pdo->prepare('UPDATE students SET `2ndClass_id` = ?, multiClass = ?, modified_by = ? WHERE id = ?');
        foreach ($changes as $c) {
            if ($c['field'] === 'class_id') {
                $updMain->execute([$c['new_class_id'], $c['new_status'], (int) $user_id, $c['student_id']]);
            } else {
                $updSecond->execute([$c['new_class_id'], $c['new_multi'], (int) $user_id, $c['student_id']]);
            }
            $log->execute([$batchId, $c['student_id'], $c['field'], $c['old_class_id'], $c['new_class_id'],
                $c['old_status'], $c['new_status'], $c['old_multi'], $c['new_multi']]);
        }
        if ($mode === 'school') {
            $remember = $pdo->prepare('INSERT INTO class_promotion_map (class_id, target) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE target = VALUES(target)');
            foreach ($moves as [$src, $t]) {
                $remember->execute([$src, $t]);
            }
        }
        $pdo->commit();
        if (!empty($_POST['tell'])) { // one line for each parent; not for those who left: their page no longer opens
            require_once __DIR__ . '/../../includes/notices.php';
            $stay = array_filter($changes, fn($c) => $c['new_status'] === 1 && $c['new_class_id'] !== null);
            $left = array_column(array_filter($changes, fn($c) => $c['new_status'] !== 1), 'student_id');
            notice($pdo, 'child_class', 'parent', notice_parents($pdo, array_diff(array_column($stay, 'student_id'), $left)), 'New class',
                ['Your child has moved to a new class. Open this to see it.', 'Your child has moved to a new class.'], 'dashboard/students.php', 'batch' . $batchId);
        }
        $_SESSION['promotion_flash'] = ['type' => 'success', 'message' => count($changes)
            . ' class placement(s) updated.' . ($leftOut ? " $leftOut already promoted this year were left where they are." : '')
            . ' You can undo this batch below if something is wrong.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('promotion apply: ' . $e->getMessage());
        $_SESSION['promotion_flash'] = ['type' => 'danger', 'message' => $e instanceof RuntimeException
            ? $e->getMessage() : 'Promotion failed and nothing was changed. Please try again.'];
    }
    header('Location: promotion.php');
    exit;
}

// ---------- Undo the latest batch ----------
if (($_POST['action'] ?? '') === 'undo') {
    $batchId = (int) ($_POST['batch_id'] ?? 0);
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        $pdo->beginTransaction();
        $latest = (int) $pdo->query('SELECT MAX(id) FROM student_promotion_batches WHERE undone_at IS NULL FOR UPDATE')->fetchColumn();
        if ($batchId <= 0 || $batchId !== $latest) {
            throw new RuntimeException('Only the most recent promotion can be undone.');
        }
        if (($why = promotion_undo_check($pdo, $batchId, $_POST)) !== '') { // the time limit, and what was entered since
            throw new RuntimeException($why);
        }
        $rows = $pdo->prepare('SELECT * FROM student_promotion_log WHERE batch_id = ? ORDER BY id DESC');
        $rows->execute([$batchId]);
        $restored = 0;
        $skipped = [];
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) {
            // Only restore students still exactly as this batch left them.
            if ($r['field'] === 'class_id') {
                $st = $pdo->prepare('UPDATE students SET class_id = ?, status = ?, modified_by = ?
                    WHERE id = ? AND class_id <=> ? AND status <=> ?');
                $st->execute([$r['old_class_id'], $r['old_status'], (int) $user_id, $r['student_id'],
                    $r['new_class_id'], $r['new_status']]);
            } else {
                $st = $pdo->prepare('UPDATE students SET `2ndClass_id` = ?, multiClass = ?, modified_by = ?
                    WHERE id = ? AND `2ndClass_id` <=> ? AND multiClass <=> ?');
                $st->execute([$r['old_class_id'], $r['old_multi'], (int) $user_id, $r['student_id'],
                    $r['new_class_id'], $r['new_multi']]);
            }
            $st->rowCount() > 0 ? $restored++ : $skipped[(int) $r['student_id']] = (int) $r['student_id'];
        }
        $pdo->prepare('UPDATE student_promotion_batches SET undone_at = NOW(), undone_by = ? WHERE id = ?')
            ->execute([(int) $user_id, $batchId]);
        $pdo->commit();
        require_once __DIR__ . '/../../includes/notices.php';
        notice_drop($pdo, 'child_class', 'batch' . $batchId); // parents who have not read it yet need not
        require_once __DIR__ . '/../../includes/activity-log.php';
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Promotion undone', 'academics/promotion.php', "Promotion $batchId: $restored placement(s) put back, " . count($skipped) . ' student(s) left alone');
        $msg = "Promotion undone: $restored placement(s) restored.";
        if ($skipped) {
            // The undone batch no longer protects them, so say who they are.
            $in = implode(',', array_slice($skipped, 0, 15));
            $names = $pdo->query("SELECT CONCAT(firstName, ' ', lastName) FROM students WHERE id IN ($in) ORDER BY firstName, lastName")
                ->fetchAll(PDO::FETCH_COLUMN);
            $msg .= ' ' . count($skipped) . ' student(s) were left alone because they were changed after the promotion: '
                . implode(', ', $names) . (count($skipped) > 15 ? ' and others' : '')
                . '. Please check their classes before you promote again.';
        }
        $_SESSION['promotion_flash'] = ['type' => $skipped ? 'warning' : 'success', 'message' => $msg];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('promotion undo: ' . $e->getMessage());
        $_SESSION['promotion_flash'] = ['type' => 'danger', 'message' => $e instanceof RuntimeException
            ? $e->getMessage() : 'Could not undo the promotion.'];
    }
    header('Location: promotion.php');
    exit;
}

// ---------- Preview ----------
$preview = null;
$already = [];
if (($_POST['action'] ?? '') === 'preview' && !$errors && $moves) {
    try {
        $preview = $planChanges($moves, $include2nd, false);
        if (!$preview) {
            $errors[] = 'No active students are in the chosen class(es).';
            $preview = null;
        } else {
            try {
                $seenBatch = (int) $pdo->query('SELECT MAX(id) FROM student_promotion_batches')->fetchColumn();
                $already = $movedBefore($preview);
                next_term_preview_seen($pdo, (string) $curr_session, (int) $term);
            } catch (PDOException $e) {
                // No history tables yet (said below); confirming is refused without them.
                error_log('promotion history: ' . $e->getMessage());
            }
        }
    } catch (PDOException $e) {
        error_log('promotion preview: ' . $e->getMessage());
        $errors[] = 'Could not build the preview.';
    }
}

// Students of the chosen class (one-class mode).
$classStudents = [];
if ($mode === 'class' && isset($classes[$singleSource])) {
    $st = $pdo->prepare("SELECT id, admission_no, firstName, lastName, 'class_id' AS field FROM students
            WHERE class_id = ? AND status = 1
        UNION ALL
        SELECT id, admission_no, firstName, lastName, '2ndClass_id' AS field FROM students
            WHERE `2ndClass_id` = ? AND status = 1
        ORDER BY firstName, lastName");
    $st->execute([$singleSource, $singleSource]);
    $classStudents = $st->fetchAll(PDO::FETCH_ASSOC);
}

$batches = [];
try {
    $batches = $pdo->query("SELECT b.*, CONCAT(a.first_name, ' ', a.last_name) AS by_name
        FROM student_promotion_batches b LEFT JOIN super_admin a ON a.id = b.created_by
        ORDER BY b.id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $flash = $flash ?? ['type' => 'danger', 'message' => 'Promotion history is unavailable. Has the latest database migration been run?'];
}
$latestOpen = 0;
foreach ($batches as $b) {
    if ($b['undone_at'] === null) {
        $latestOpen = max($latestOpen, (int) $b['id']);
    }
}

// The last whole-school promotion that still stands, for the notice above the form.
$lastSchool = null;
if ($mode === 'school' && $preview === null) {
    try {
        $lastSchool = $pdo->query("SELECT created_at, students_moved FROM student_promotion_batches
            WHERE mode = 'school' AND undone_at IS NULL AND created_at >= NOW() - INTERVAL 8 MONTH
            ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        // Table missing until the migration is run (said below).
    }
}

/** <option>s for a target select. */
$targetOptions = function (string $selected, ?int $exclude) use ($classes, $h): string {
    $out = '<option value="">— Don\'t move —</option>';
    $section = null;
    foreach ($classes as $id => $c) {
        if ($c['section'] !== $section) {
            $out .= ($section !== null ? '</optgroup>' : '') . '<optgroup label="' . $h($c['section']) . '">';
            $section = $c['section'];
        }
        if ($id === $exclude) {
            continue;
        }
        $v = "c:$id";
        $out .= '<option value="' . $v . '"' . ($selected === $v ? ' selected' : '') . '>' . $h(trim($c['class'])) . '</option>';
    }
    $out .= ($section !== null ? '</optgroup>' : '');
    $out .= '<option value="graduate"' . ($selected === 'graduate' ? ' selected' : '') . '>Graduated / left school</option>';
    return $out;
};

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Promote Students</h2>
            <p class="text-muted mb-0">Move students to their next class. Promote after results for the session are final.
              Nothing changes until you confirm the preview, and the latest promotion can be undone.</p>
          </div>
        </div>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($early = next_term_promotion_note($pdo, (string) $curr_session, (int) $term)): ?>
          <div class="alert alert-<?= $early[0] ?>" id="tooEarly"><?= $h($early[1]) ?> <a class="alert-link" href="../settings/next-term.php">Start next term</a></div>
        <?php endif; ?>
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= $h($err) ?></div>
        <?php endforeach; ?>

        <?php if ($preview !== null): ?>
          <?php
          $groups = $repeats = [];
          foreach ($preview as $c) {
              $g = $c['source'] . '|' . $c['target'] . '|' . $c['field'];
              isset($already[$changeKey($c)]) ? $repeats[$g][] = $c : $groups[$g][] = $c;
          }
          $fresh = array_filter($preview, fn($c) => !isset($already[$changeKey($c)]));
          $groupList = function (array $groups) use ($h, $className, $targetLabel): void {
              foreach ($groups as $rows):
                  $first = $rows[0]; ?>
                <details class="mb-2">
                  <summary>
                    <strong><?= $h($className($first['source'])) ?></strong> → <strong><?= $h($targetLabel($first['target'])) ?></strong>
                    <?= $first['field'] === '2ndClass_id' ? '<span class="badge badge-info ml-1">Islamiyyah second class</span>' : '' ?>
                    : <?= count($rows) ?> student(s)
                  </summary>
                  <ul class="small mt-2 mb-0">
                    <?php foreach ($rows as $r): ?>
                      <li><?= $h($r['name']) ?> <span class="text-muted"><?= $h($r['admission_no']) ?></span></li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              <?php endforeach;
          };
          ?>
          <div class="card shadow border-warning mb-4">
            <div class="card-header"><strong>Preview: please check before confirming</strong></div>
            <div class="card-body">
              <?php if ($fresh): ?>
                <p><?= count($fresh) ?> class placement(s) will be updated:</p>
                <?php $groupList($groups); ?>
              <?php endif; ?>
              <?php if ($repeats):
                  $repeatCount = count($preview) - count($fresh); ?>
                <div class="alert alert-warning <?= $fresh ? 'mt-3' : '' ?> mb-0" id="repeatWarning">
                  <p class="mb-2"><strong><?= $repeatCount ?> class placement(s) were already moved up this year</strong>
                    (last on <?= $h(date('j F Y', strtotime(max(array_column($already, 'at'))))) ?>). They will stay as they are, so nobody skips a class by mistake.</p>
                  <?php $groupList($repeats); ?>
                  <div class="custom-control custom-checkbox mt-3">
                    <input type="checkbox" class="custom-control-input" id="again" name="again" value="1" form="confirmForm">
                    <label class="custom-control-label" for="again">Move these <?= $repeatCount ?> up again too</label>
                  </div>
                </div>
              <?php endif; ?>
              <?php if (in_array('graduate', array_column($preview, 'target'), true)): ?>
                <p class="text-muted small mt-3 mb-0">Graduating students are disabled (kept with their last class for records);
                  a graduating Islamiyyah second class is removed from the student.</p>
                <?php
                require_once __DIR__ . '/../../includes/fee-totals.php';
                $leave = array_flip(array_column(array_filter($preview, fn($c) => $c['new_status'] !== 1), 'student_id'));
                $debts = array_filter(array_intersect_key(fee_balances($pdo, (string) $curr_session, (int) $term, (string) $curr_session), $leave), fn($b) => $b['total'] > 0);
                if ($debts): ?>
                  <div class="alert alert-warning mt-3 mb-0"><?= count($debts) ?> of the students who leave still owe <?= fee_money(array_sum(array_column($debts, 'total'))) ?>. It stays on <a href="../administration/invoices.php?who=left">Student Invoices</a> after they leave.</div>
                <?php endif; ?>
              <?php endif; ?>
            </div>
            <div class="card-footer">
              <form method="post" class="d-inline" id="confirmForm">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                <input type="hidden" name="action" value="promote">
                <input type="hidden" name="mode" value="<?= $h($mode) ?>">
                <input type="hidden" name="seen_batch" value="<?= (int) $seenBatch ?>">
                <?php if ($mode === 'school'): ?>
                  <?php if ($include2nd): ?><input type="hidden" name="include2nd" value="1"><?php endif; ?>
                  <?php foreach ($formTargets as $src => $t): ?>
                    <input type="hidden" name="target[<?= (int) $src ?>]" value="<?= $h($t) ?>">
                  <?php endforeach; ?>
                <?php else: ?>
                  <input type="hidden" name="source" value="<?= (int) $singleSource ?>">
                  <input type="hidden" name="single_target" value="<?= $h($singleTarget) ?>">
                  <?php foreach ($picks as $pk): ?>
                    <input type="hidden" name="pick[]" value="<?= $h($pk) ?>">
                  <?php endforeach; ?>
                <?php endif; ?>
                <div class="custom-control custom-checkbox mb-3">
                  <input type="checkbox" class="custom-control-input" id="tell" name="tell" value="1" checked>
                  <label class="custom-control-label" for="tell">Tell the parents about the new class</label>
                </div>
                <button type="submit" class="btn btn-warning" id="confirmPromotion"<?= $fresh ? '' : ' data-needs-again' ?>>Confirm promotion</button>
              </form>
              <a href="promotion.php?mode=<?= $h($mode) ?><?= $mode === 'class' ? '&source=' . (int) $singleSource : '' ?>" class="btn btn-link">Cancel</a>
            </div>
          </div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-3">
          <li class="nav-item"><a class="nav-link<?= $mode === 'school' ? ' active' : '' ?>" href="promotion.php?mode=school">Whole school (end of session)</a></li>
          <li class="nav-item"><a class="nav-link<?= $mode === 'class' ? ' active' : '' ?>" href="promotion.php?mode=class">One class</a></li>
        </ul>

        <?php if ($lastSchool): ?>
          <div class="alert alert-warning">
            <strong>A whole-school promotion was already run on <?= $h(date('j F Y', strtotime($lastSchool['created_at']))) ?></strong>
            and moved <?= (int) $lastSchool['students_moved'] ?> student(s). The classes are listed under Recent promotions below.
            If you promote again now, students who already moved up are left where they are unless you choose to move them a second time.
          </div>
        <?php endif; ?>
        <?php if ($mode === 'school'): ?>
          <form method="post" class="card shadow mb-4" id="schoolForm">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="preview">
            <input type="hidden" name="mode" value="school">
            <div class="card-body">
              <p class="text-muted">Choose where each class goes. Classes left on "Don't move" are not touched.
                Each class's students are picked before anything moves, so Grade 1 → Grade 2 and Grade 2 → Grade 3 in the
                same run never moves anyone twice. The mapping you use is remembered for next time.</p>
              <div class="table-responsive">
                <table class="table table-sm table-stack">
                  <thead><tr><th>Class</th><th class="text-right">Students</th><th class="text-right">Islamiyyah 2nd class</th><th style="min-width:220px">Promote to</th></tr></thead>
                  <tbody>
                    <?php foreach ($classes as $id => $c):
                        $sel = $formTargets[$id] ?? ($savedMap[$id] ?? '');
                        if ($sel !== '' && !$validTarget($sel)) { $sel = ''; } ?>
                      <tr>
                        <td><?= $h(trim($c['class'])) ?> <span class="text-muted small"><?= $h($c['section']) ?></span></td>
                        <td class="text-right"><?= (int) $c['main_count'] ?></td>
                        <td class="text-right"><?= (int) $c['second_count'] ?></td>
                        <td><select class="custom-select custom-select-sm" name="target[<?= (int) $id ?>]"><?= $targetOptions($sel, $id) ?></select></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="include2nd" name="include2nd" value="1" <?= $include2nd ? 'checked' : '' ?>>
                <label class="custom-control-label" for="include2nd">Also move Islamiyyah second-class students with the same mapping</label>
              </div>
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary" id="previewSchool">Preview promotion</button></div>
          </form>
        <?php else: ?>
          <form method="get" class="card shadow mb-3">
            <input type="hidden" name="mode" value="class">
            <div class="card-body form-row align-items-end">
              <div class="col-md-6">
                <label for="source">Promote from</label>
                <select class="custom-select" id="source" name="source" onchange="this.form.submit()">
                  <option value="">Select class</option>
                  <?php foreach ($classes as $id => $c): ?>
                    <option value="<?= (int) $id ?>"<?= $id === $singleSource ? ' selected' : '' ?>><?= $h(trim($c['class']) . ' (' . $c['section'] . ')') ?>: <?= (int) $c['main_count'] + (int) $c['second_count'] ?> student(s)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </form>
          <?php if (isset($classes[$singleSource])):
              $chosen = $picks ?: null; ?>
            <form method="post" class="card shadow mb-4" id="classForm">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <input type="hidden" name="action" value="preview">
              <input type="hidden" name="mode" value="class">
              <input type="hidden" name="source" value="<?= (int) $singleSource ?>">
              <div class="card-body">
                <div class="form-group" style="max-width:360px">
                  <label for="single_target">Promote to</label>
                  <select class="custom-select" id="single_target" name="single_target" required><?= $targetOptions($singleTarget ?: ($savedMap[$singleSource] ?? ''), $singleSource) ?></select>
                </div>
                <?php if (!$classStudents): ?>
                  <p class="text-muted mb-0">No active students in this class.</p>
                <?php else: ?>
                  <p class="text-muted">Untick students who are repeating the class.</p>
                  <div class="mb-2"><a href="#" id="tickAll">Tick all</a> · <a href="#" id="untickAll">Untick all</a></div>
                  <table class="table table-sm">
                    <thead><tr><th style="width:40px"></th><th>Name</th><th>Reg No</th><th>Placement</th></tr></thead>
                    <tbody>
                      <?php foreach ($classStudents as $s):
                          $val = $s['field'] . ':' . $s['id'];
                          $cid = 'pk_' . $s['field'] . '_' . $s['id']; ?>
                        <tr>
                          <td><div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input pick" id="<?= $h($cid) ?>" name="pick[]" value="<?= $h($val) ?>" <?= ($chosen === null || in_array($val, $chosen, true)) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="<?= $h($cid) ?>"></label></div></td>
                          <td><label for="<?= $h($cid) ?>" class="mb-0"><?= $h(trim($s['firstName'] . ' ' . $s['lastName'])) ?></label></td>
                          <td><?= $h($s['admission_no']) ?></td>
                          <td><?= $s['field'] === 'class_id' ? 'Main class' : '<span class="badge badge-info">Islamiyyah second class</span>' ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <?php if ($classStudents): ?>
                <div class="card-footer"><button type="submit" class="btn btn-primary" id="previewClass">Preview promotion</button></div>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        <?php endif; ?>

        <?php foreach ($batches as $b) { // ?undo=ID: the question first, with the numbers
            if ((int) ($_GET['undo'] ?? 0) === (int) $b['id'] && $b['undone_at'] === null && (int) $b['id'] === $latestOpen && !promotion_undo_state($pdo, $b)['over']) {
                echo promotion_undo_card($pdo, $b, $csrf);
            }
        } ?>
        <div class="card shadow mb-4">
          <div class="card-header"><strong>Recent promotions</strong></div>
          <div class="card-body">
            <?php if (!$batches): ?>
              <p class="text-muted mb-0">No promotions yet.</p>
            <?php else: ?>
              <table class="table table-sm mb-0">
                <thead><tr><th>Date</th><th>By</th><th>What</th><th class="text-right">Students</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($batches as $b): ?>
                    <tr>
                      <td class="text-nowrap"><?= $h(date('M j, Y g:ia', strtotime($b['created_at']))) ?></td>
                      <td><?= $h($b['by_name'] ?? '') ?></td>
                      <td class="small"><?= nl2br($h($b['summary'])) ?></td>
                      <td class="text-right"><?= (int) $b['students_moved'] ?></td>
                      <td class="text-right">
                        <?php if ($b['undone_at'] !== null): ?>
                          <span class="badge badge-secondary">Undone</span>
                        <?php elseif ((int) $b['id'] === $latestOpen): ?>
                          <?php $undoState = promotion_undo_state($pdo, $b); ?>
                          <?php if ($undoState['over']): ?>
                            <span class="small text-muted">Can no longer be undone. <?= $h(promotion_undo_over_text($undoState)) ?></span>
                          <?php else: ?>
                            <a class="btn btn-sm btn-outline-danger" href="promotion.php?undo=<?= (int) $b['id'] ?>#undo">Undo</a>
                            <?php if ($undoState['until']): ?><small class="d-block text-muted mt-1">until <?= $h(date('j M Y', strtotime($undoState['until']))) ?></small><?php endif; ?>
                          <?php endif; ?>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#tickAll').on('click', function (e) { e.preventDefault(); $('.pick').prop('checked', true); });
  $('#untickAll').on('click', function (e) { e.preventDefault(); $('.pick').prop('checked', false); });
  // Everyone in the preview was already promoted: nothing to confirm until the box is ticked.
  var needsAgain = $('#confirmPromotion[data-needs-again]');
  needsAgain.prop('disabled', !$('#again').prop('checked'));
  $('#again').on('change', function () { needsAgain.prop('disabled', !this.checked); });
  $('#confirmForm').on('submit', function () {
    if ($('#again').prop('checked')) {
      return confirm('Some of these students were already promoted this year and will move up a SECOND time. Are you sure?');
    }
    return confirm('Move these students now? You can undo the latest promotion afterwards.');
  });
  $(document).on('submit', '.undo-form', function () {
    return confirm(this.dataset.ask);
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
