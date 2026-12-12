<?php
// Assessments > Assessment Types (admin portal). Same rules as the super-admin page:
// types become the mark columns per class; a type with marks can be edited but not deleted;
// the exam keeps the name "Exams". Only rows are added/changed here, never the table itself.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!admin_can($pdo, 'assessment_types')) {
    $_SESSION['assess_flash'] = 'Changing assessment types is not allowed for admins. Ask the super admin to allow it in Settings > Permissions.';
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../includes/grading.php';
$bestCa = grading_best_ca($pdo);

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
const EXAM_NAME = 'Exams';

// ---------- Classes ----------
$classes = [];
foreach ($pdo->query("SELECT c.id, c.class, s.section FROM classes c
        LEFT JOIN sections s ON s.id = c.section_id
        WHERE c.status = 1 ORDER BY c.section_id, c.class") as $r) {
    $classes[(int) $r['id']] = $r;
}
$className = fn(int $id) => isset($classes[$id]) ? trim($classes[$id]['class']) : 'Class #' . $id;

$classId = (int) ($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
if ($classId && !isset($classes[$classId])) {
    $classId = 0;
}

/** Week text as stored ("3 week") to a number, or null. */
$weekNum = function ($v): ?int {
    return preg_match('/(\d+)/', (string) $v, $m) ? (int) $m[1] : null;
};
$weekText = fn(?int $n) => $n === null ? null : $n . ' week';

$typesFor = function (int $cid) use ($pdo): array {
    $st = $pdo->prepare("SELECT t.*, (SELECT COUNT(*) FROM assessment_marks m WHERE m.assessment_id = t.assessment_id) AS used
        FROM assessment_types t WHERE t.class_id = ? ORDER BY t.assessment_id");
    $st->execute([$cid]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
};

$flash = $_SESSION['atype_flash'] ?? null;
unset($_SESSION['atype_flash']);
$back = function (string $type, string $message, int $cid) {
    $_SESSION['atype_flash'] = ['type' => $type, 'message' => $message];
    header('Location: assessment-types.php' . ($cid ? '?class_id=' . $cid : ''));
    exit;
};

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $back('danger', 'Your session expired. Please try again.', $classId);
    }
    $action = (string) ($_POST['action'] ?? '');

    // Shared validation for add and edit.
    $readFields = function () use ($weekNum): array {
        $kind  = ($_POST['kind'] ?? 'ca') === 'exam' ? 'exam' : 'ca';
        $name  = trim(preg_replace('/\s+/', ' ', (string) ($_POST['assessment_type'] ?? '')));
        $marks = is_numeric($_POST['marks'] ?? null) ? round((float) $_POST['marks'], 2) : null;
        $start = ($_POST['start'] ?? '') === '' ? null : $weekNum($_POST['start']);
        $end   = ($_POST['deadline'] ?? '') === '' ? null : $weekNum($_POST['deadline']);
        $err = null;
        if ($kind === 'exam') {
            $name = EXAM_NAME;
        } elseif ($name === '') {
            $err = 'Enter a name, for example "C.A 5".';
        } elseif (mb_strlen($name) > 50) {
            $err = 'The name can be at most 50 characters.';
        } elseif (strcasecmp($name, EXAM_NAME) === 0) {
            $err = 'The name "Exams" is kept for the exam. Choose "Exam" as the kind instead.';
        }
        if (!$err && ($marks === null || $marks <= 0 || $marks > 100)) {
            $err = 'Maximum marks must be more than 0 and at most 100.';
        }
        if (!$err && (($start !== null && ($start < 1 || $start > 52)) || ($end !== null && ($end < 1 || $end > 52)))) {
            $err = 'Weeks must be between 1 and 52.';
        }
        if (!$err && $start !== null && $end !== null && $end < $start) {
            $err = 'The deadline week can\'t be before the start week.';
        }
        return [$kind, $name, $marks, $start, $end, $err];
    };
    $nameTaken = function (int $cid, string $name, int $exceptId = 0) use ($pdo): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM assessment_types WHERE class_id = ? AND LOWER(TRIM(assessment_type)) = LOWER(?) AND assessment_id <> ?');
        $st->execute([$cid, $name, $exceptId]);
        return (int) $st->fetchColumn() > 0;
    };

    if ($action === 'add') {
        [$kind, $name, $marks, $start, $end, $err] = $readFields();
        $targets = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['also'] ?? [])),
            fn($id) => isset($classes[$id]))));
        if ($classId) {
            array_unshift($targets, $classId);
            $targets = array_values(array_unique($targets));
        }
        if (!$targets) {
            $err = $err ?? 'Choose at least one class.';
        }
        if ($err) {
            $back('danger', $err, $classId);
        }
        $added = [];
        $skipped = [];
        $ins = $pdo->prepare('INSERT INTO assessment_types (class_id, assessment_type, marks, start, deadline) VALUES (?, ?, ?, ?, ?)');
        $pdo->beginTransaction();
        foreach ($targets as $cid) {
            if ($nameTaken($cid, $name)) {
                $skipped[] = $className($cid);
                continue;
            }
            $ins->execute([$cid, $name, $marks, $weekText($start), $weekText($end)]);
            $added[] = $className($cid);
        }
        $pdo->commit();
        $msg = $added ? '"' . $name . '" added to ' . implode(', ', $added) . '.' : 'Nothing was added.';
        if ($skipped) {
            $msg .= ' Skipped ' . implode(', ', $skipped) . ': ' . (count($skipped) === 1 ? 'it already has' : 'they already have') . ' "' . $name . '".';
        }
        $back($added ? 'success' : 'warning', $msg, $classId ?: $targets[0]);
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['assessment_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM assessment_types WHERE assessment_id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $back('danger', 'That assessment type no longer exists.', $classId);
        }
        $cid = (int) $row['class_id'];
        // The exam keeps its kind: report cards look for it by name.
        $_POST['kind'] = strcasecmp(trim((string) $row['assessment_type']), EXAM_NAME) === 0 ? 'exam' : 'ca';
        [$kind, $name, $marks, $start, $end, $err] = $readFields();
        if (!$err && $nameTaken($cid, $name, $id)) {
            $err = $className($cid) . ' already has "' . $name . '".';
        }
        if ($err) {
            $back('danger', $err, $cid);
        }
        $pdo->prepare('UPDATE assessment_types SET assessment_type = ?, marks = ?, start = ?, deadline = ? WHERE assessment_id = ?')
            ->execute([$name, $marks, $weekText($start), $weekText($end), $id]);
        $note = '';
        $used = $pdo->prepare('SELECT COUNT(*) FROM assessment_marks WHERE assessment_id = ? AND mark > ?');
        $used->execute([$id, $marks]);
        if (($over = (int) $used->fetchColumn()) > 0) {
            $note = " Note: $over mark(s) already recorded are higher than the new maximum.";
        }
        $back($note ? 'warning' : 'success', '"' . $name . '" saved.' . $note, $cid);
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['assessment_id'] ?? 0);
        $st = $pdo->prepare('SELECT t.*, (SELECT COUNT(*) FROM assessment_marks m WHERE m.assessment_id = t.assessment_id) AS used
            FROM assessment_types t WHERE t.assessment_id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $back('danger', 'That assessment type no longer exists.', $classId);
        }
        if ((int) $row['used'] > 0) {
            $back('danger', '"' . $row['assessment_type'] . '" can\'t be deleted because ' . (int) $row['used']
                . ' mark(s) have been recorded for it. You can still rename it or change its marks.', (int) $row['class_id']);
        }
        $pdo->prepare('DELETE FROM assessment_types WHERE assessment_id = ?')->execute([$id]);
        $back('success', '"' . $row['assessment_type'] . '" removed from ' . $className((int) $row['class_id']) . '.', (int) $row['class_id']);
    }

    if ($action === 'copy') {
        $from = (int) ($_POST['from_class'] ?? 0);
        if (!$classId || !isset($classes[$from]) || $from === $classId) {
            $back('danger', 'Choose a different class to copy from.', $classId);
        }
        $src = $typesFor($from);
        if (!$src) {
            $back('warning', $className($from) . ' has no assessment types to copy.', $classId);
        }
        $ins = $pdo->prepare('INSERT INTO assessment_types (class_id, assessment_type, marks, start, deadline) VALUES (?, ?, ?, ?, ?)');
        $n = 0;
        $pdo->beginTransaction();
        foreach ($src as $t) {
            if ($nameTaken($classId, trim((string) $t['assessment_type']))) {
                continue;
            }
            $ins->execute([$classId, trim((string) $t['assessment_type']), $t['marks'], $t['start'], $t['deadline']]);
            $n++;
        }
        $pdo->commit();
        $back($n ? 'success' : 'warning', $n
            ? "Copied $n assessment type(s) from " . $className($from) . '.'
            : 'Nothing copied: this class already has every type ' . $className($from) . ' has.', $classId);
    }

    $back('danger', 'Unknown action.', $classId);
}

// ---------- Overview of every class ----------
$summary = [];
foreach ($pdo->query("SELECT class_id, assessment_type, marks FROM assessment_types ORDER BY assessment_id") as $r) {
    $cid = (int) $r['class_id'];
    $summary[$cid] ??= ['ca' => [], 'exam' => null, 'names' => []];
    $name = trim((string) $r['assessment_type']);
    if (strcasecmp($name, EXAM_NAME) === 0) {
        $summary[$cid]['exam'] = (float) $r['marks'];
    } else {
        $summary[$cid]['ca'][] = (float) $r['marks'];
    }
    $summary[$cid]['names'][] = strtolower($name);
}
/** Report card total: best N C.A. maximums plus the exam. */
$reportTotal = function (array $s) use ($bestCa): float {
    $ca = $s['ca'];
    rsort($ca);
    return array_sum(array_slice($ca, 0, $bestCa)) + (float) ($s['exam'] ?? 0);
};
$hasDupes = fn(array $s) => count($s['names']) !== count(array_unique($s['names']));
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');

$types = $classId ? $typesFor($classId) : [];
$hasExam = false;
foreach ($types as $t) {
    if (strcasecmp(trim((string) $t['assessment_type']), EXAM_NAME) === 0) {
        $hasExam = true;
    }
}
$nextCa = 1;
foreach ($types as $t) {
    if (preg_match('/^C\.?A\.?\s*(\d+)$/i', trim((string) $t['assessment_type']), $m)) {
        $nextCa = max($nextCa, (int) $m[1] + 1);
    }
}

$classOptions = function (int $selected = 0, int $exclude = 0) use ($classes, $h): string {
    $out = '';
    $section = null;
    foreach ($classes as $id => $c) {
        if ($id === $exclude) {
            continue;
        }
        if ($c['section'] !== $section) {
            $out .= ($section !== null ? '</optgroup>' : '') . '<optgroup label="' . $h($c['section'] ?? 'Other') . '">';
            $section = $c['section'];
        }
        $out .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $h(trim($c['class'])) . '</option>';
    }
    return $out . ($section !== null ? '</optgroup>' : '');
};

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Assessment Types - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Assessment Types</h2>
            <p class="text-muted mb-0">The C.A.s and exam each class is marked on. They appear as columns when marking, in the order shown here.
              Report cards count the <strong>best <?= (int) $bestCa ?> C.A. score<?= $bestCa === 1 ? '' : 's' ?> plus the exam</strong>
              (<?php if (admin_can($pdo, 'grading')): ?><a href="grading.php">change in Grading</a><?php else: ?>set by the super admin<?php endif; ?>).</p>
          </div>
          <div class="col-auto mt-2 mt-md-0">
            <form method="get" class="form-inline">
              <select name="class_id" class="form-control" onchange="this.form.submit()" aria-label="Class">
                <option value="">Choose a class…</option>
                <?= $classOptions($classId) ?>
              </select>
              <noscript><button class="btn btn-primary ml-2">Open</button></noscript>
            </form>
          </div>
        </div>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($classId): ?>
          <?php $s = $summary[$classId] ?? null; ?>
          <div class="card shadow mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
              <div>
                <strong><?= $h($className($classId)) ?></strong>
                <span class="text-muted small ml-1"><?= $h($classes[$classId]['section'] ?? '') ?></span>
              </div>
              <div class="mt-2 mt-sm-0">
                <a href="assessment-types.php" class="btn btn-sm btn-outline-secondary">All classes</a>
                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addModal"><span class="fe fe-plus"></span> Add type</button>
              </div>
            </div>
            <div class="card-body">
              <?php if ($s): ?>
                <p class="mb-3">Report card total for this class:
                  <strong><?= $h($fmt($reportTotal($s))) ?></strong>
                  <span class="text-muted small">(best <?= (int) $bestCa ?> C.A.s + exam)</span>
                  <?php if (!$hasExam): ?><span class="badge badge-warning ml-1">No exam yet</span><?php endif; ?>
                  <?php if ($hasDupes($s)): ?><span class="badge badge-danger ml-1">Same name used twice</span><?php endif; ?>
                </p>
              <?php endif; ?>

              <?php if (!$types): ?>
                <div class="text-center py-4">
                  <p class="text-muted mb-3">This class has no assessment types yet, so there is nothing to mark.</p>
                  <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModal">Add the first one</button>
                  <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#copyModal">Copy from another class</button>
                </div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-hover mb-0">
                    <thead>
                      <tr><th>#</th><th>Name</th><th>Kind</th><th class="text-right">Max marks</th><th>Start</th><th>Deadline</th><th class="text-right">Marks recorded</th><th class="text-right">Action</th></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($types as $i => $t):
                          $isExam = strcasecmp(trim((string) $t['assessment_type']), EXAM_NAME) === 0; ?>
                        <tr>
                          <td><?= $i + 1 ?></td>
                          <td><strong><?= $h($t['assessment_type']) ?></strong></td>
                          <td><?= $isExam ? '<span class="badge badge-primary">Exam</span>' : '<span class="badge badge-light">C.A.</span>' ?></td>
                          <td class="text-right"><?= $h($fmt($t['marks'])) ?></td>
                          <td><?= $weekNum($t['start']) !== null ? 'Week ' . $weekNum($t['start']) : '<span class="text-muted">—</span>' ?></td>
                          <td><?= $weekNum($t['deadline']) !== null ? 'Week ' . $weekNum($t['deadline']) : '<span class="text-muted">—</span>' ?></td>
                          <td class="text-right"><?= (int) $t['used'] ?: '<span class="text-muted">0</span>' ?></td>
                          <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary edit-btn"
                              data-id="<?= (int) $t['assessment_id'] ?>"
                              data-name="<?= $h($t['assessment_type']) ?>"
                              data-exam="<?= $isExam ? '1' : '0' ?>"
                              data-marks="<?= $h($fmt($t['marks'])) ?>"
                              data-start="<?= $h($weekNum($t['start'])) ?>"
                              data-deadline="<?= $h($weekNum($t['deadline'])) ?>"
                              data-used="<?= (int) $t['used'] ?>"><span class="fe fe-edit-2"></span> Edit</button>
                            <?php if ((int) $t['used'] === 0): ?>
                              <form method="post" class="d-inline delete-form">
                                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="class_id" value="<?= $classId ?>">
                                <input type="hidden" name="assessment_id" value="<?= (int) $t['assessment_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" data-name="<?= $h($t['assessment_type']) ?>"><span class="fe fe-trash-2"></span> Delete</button>
                              </form>
                            <?php else: ?>
                              <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Marks have been recorded for this type, so it can't be deleted"><span class="fe fe-lock"></span> In use</button>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <p class="small text-muted mt-3 mb-0">Types with recorded marks can be renamed or changed, but not deleted.
                  <a href="#" data-toggle="modal" data-target="#copyModal">Copy types from another class</a></p>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <div class="card shadow mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
              <strong>All classes</strong>
              <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addModal"><span class="fe fe-plus"></span> Add type to classes</button>
            </div>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead><tr><th>Class</th><th class="text-right">C.A.s</th><th class="text-right">Exam marks</th><th class="text-right">Report total</th><th></th><th class="text-right">Action</th></tr></thead>
                <tbody>
                  <?php foreach ($classes as $cid => $c):
                      $s = $summary[$cid] ?? null; ?>
                    <tr>
                      <td><strong><?= $h(trim($c['class'])) ?></strong> <span class="text-muted small"><?= $h($c['section'] ?? '') ?></span></td>
                      <td class="text-right"><?= $s ? count($s['ca']) : 0 ?></td>
                      <td class="text-right"><?= $s && $s['exam'] !== null ? $h($fmt($s['exam'])) : '<span class="text-muted">—</span>' ?></td>
                      <td class="text-right"><?= $s ? $h($fmt($reportTotal($s))) : '<span class="text-muted">—</span>' ?></td>
                      <td>
                        <?php if (!$s): ?><span class="badge badge-warning">Not set up</span>
                        <?php else: ?>
                          <?php if ($s['exam'] === null): ?><span class="badge badge-warning">No exam</span><?php endif; ?>
                          <?php if ($hasDupes($s)): ?><span class="badge badge-danger">Same name twice</span><?php endif; ?>
                        <?php endif; ?>
                      </td>
                      <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="?class_id=<?= $cid ?>">Manage</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

<!-- Add -->
<div class="modal fade" id="addModal" tabindex="-1" role="dialog" aria-labelledby="addTitle" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form method="post" class="modal-content" id="addForm">
      <div class="modal-header"><h5 class="modal-title" id="addTitle">Add assessment type</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <div class="form-group">
          <label class="d-block">Kind</label>
          <div class="custom-control custom-radio custom-control-inline">
            <input type="radio" id="kindCa" name="kind" value="ca" class="custom-control-input" checked>
            <label class="custom-control-label" for="kindCa">Continuous assessment (C.A.)</label>
          </div>
          <div class="custom-control custom-radio custom-control-inline">
            <input type="radio" id="kindExam" name="kind" value="exam" class="custom-control-input"<?= $classId && $hasExam ? ' disabled' : '' ?>>
            <label class="custom-control-label" for="kindExam">Exam<?= $classId && $hasExam ? ' <span class="text-muted small">(already added)</span>' : '' ?></label>
          </div>
        </div>
        <div class="form-group" id="nameGroup">
          <label for="addName">Name</label>
          <input type="text" class="form-control" id="addName" name="assessment_type" maxlength="50" value="C.A <?= $nextCa ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group col-4">
            <label for="addMarks">Max marks</label>
            <input type="number" class="form-control" id="addMarks" name="marks" min="0.5" max="100" step="0.5" value="10" required>
          </div>
          <div class="form-group col-4">
            <label for="addStart">Start week</label>
            <input type="number" class="form-control" id="addStart" name="start" min="1" max="52" placeholder="optional">
          </div>
          <div class="form-group col-4">
            <label for="addEnd">Deadline week</label>
            <input type="number" class="form-control" id="addEnd" name="deadline" min="1" max="52" placeholder="optional">
          </div>
        </div>
        <div class="form-group mb-0">
          <label><?= $classId ? 'Also add to these classes' : 'Add to these classes' ?></label>
          <div class="border rounded p-2" style="max-height:200px;overflow:auto">
            <?php if (!$classId): ?>
              <a href="#" id="tickAllClasses" class="small">Tick all</a> · <a href="#" id="untickAllClasses" class="small">Untick all</a>
            <?php endif; ?>
            <?php foreach ($classes as $cid => $c): if ($cid === $classId) continue; ?>
              <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input also" id="also<?= $cid ?>" name="also[]" value="<?= $cid ?>">
                <label class="custom-control-label" for="also<?= $cid ?>"><?= $h(trim($c['class'])) ?> <span class="text-muted small"><?= $h($c['section'] ?? '') ?></span></label>
              </div>
            <?php endforeach; ?>
          </div>
          <small class="form-text text-muted">Classes that already have a type with this name are skipped.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editTitle" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form method="post" class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="editTitle">Edit assessment type</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="assessment_id" id="editId">
        <div class="form-group">
          <label for="editName">Name</label>
          <input type="text" class="form-control" id="editName" name="assessment_type" maxlength="50" required>
          <small class="form-text text-muted" id="examNote" style="display:none">The exam must stay named "Exams" so report cards can find it.</small>
        </div>
        <div class="form-row">
          <div class="form-group col-4">
            <label for="editMarks">Max marks</label>
            <input type="number" class="form-control" id="editMarks" name="marks" min="0.5" max="100" step="0.5" required>
          </div>
          <div class="form-group col-4">
            <label for="editStart">Start week</label>
            <input type="number" class="form-control" id="editStart" name="start" min="1" max="52">
          </div>
          <div class="form-group col-4">
            <label for="editEnd">Deadline week</label>
            <input type="number" class="form-control" id="editEnd" name="deadline" min="1" max="52">
          </div>
        </div>
        <p class="small text-muted mb-0" id="usedNote"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<?php if ($classId): ?>
<!-- Copy -->
<div class="modal fade" id="copyModal" tabindex="-1" role="dialog" aria-labelledby="copyTitle" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form method="post" class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="copyTitle">Copy from another class</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="copy">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <div class="form-group mb-1">
          <label for="fromClass">Copy every assessment type from</label>
          <select class="form-control" id="fromClass" name="from_class" required>
            <option value="">Choose a class…</option>
            <?= $classOptions(0, $classId) ?>
          </select>
        </div>
        <small class="text-muted">Types <?= $h($className($classId)) ?> already has (same name) are left as they are.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Copy</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">

                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>
      <!-- Menu Modal -->
      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../academics" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Academics</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-check-square fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Assessments</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../curriculum" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-book-open fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Curriculum</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../resources" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-archive fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">E-learning</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../profile" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-user fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary">Profile</p>
                  </a>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
<?php
$needsClass = $classId ? 'false' : 'true';
$extraScripts = <<<JS
<script>
$(function () {
  var nameBefore = $('#addName').val();
  $('input[name="kind"]').on('change', function () {
    var exam = $('#kindExam').is(':checked');
    if (exam) { nameBefore = $('#addName').val(); $('#addName').val('Exams').prop('readonly', true); $('#addMarks').val(60); }
    else { $('#addName').val(nameBefore).prop('readonly', false); $('#addMarks').val(10); }
  });
  $('#tickAllClasses').on('click', function (e) { e.preventDefault(); $('.also').prop('checked', true); });
  $('#untickAllClasses').on('click', function (e) { e.preventDefault(); $('.also').prop('checked', false); });
  $('#addForm').on('submit', function () {
    if ($needsClass && !$('.also:checked').length) { alert('Tick at least one class.'); return false; }
    var s = +$('#addStart').val(), d = +$('#addEnd').val();
    if (s && d && d < s) { alert("The deadline week can't be before the start week."); return false; }
  });
  $('.edit-btn').on('click', function () {
    var b = $(this), exam = b.data('exam') == 1, used = +b.data('used');
    $('#editId').val(b.data('id'));
    $('#editName').val(b.data('name')).prop('readonly', exam);
    $('#examNote').toggle(exam);
    $('#editMarks').val(b.data('marks'));
    $('#editStart').val(b.data('start'));
    $('#editEnd').val(b.data('deadline'));
    $('#usedNote').text(used ? used + ' mark(s) have been recorded for this type. Changing the name or maximum keeps those marks.' : '');
    $('#editModal').modal('show');
  });
  $('.delete-form').on('submit', function () {
    return confirm('Delete "' + $(this).find('button').data('name') + '"? It will no longer appear when marking.');
  });
});
</script>
JS;
echo $extraScripts;
?>
</body>

</html>
