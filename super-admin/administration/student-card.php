<?php
// Administration > Find a Student (bursar): a small card to look at, not to change: name, class, admission number,
// the parents and their phones, and the fees. Nothing about health, results or documents is read here.
//   ?admission_no= or ?id=  one student     ?parent_id=  a parent and their children     ?q= and ?class=  a list
declare(strict_types=1);

$pageTitle  = 'Find a Student';
$activePage = 'student-card';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/class-list.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../../includes/student-fees.php';
require_once __DIR__ . '/../../includes/student-number.php';
require_once __DIR__ . '/../../includes/ui.php';

$h = 'dash_h';
$get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$cardUrl = static fn(array $s): string => 'student-card.php?' . ((string) $s['admission_no'] !== '' ? 'admission_no=' . rawurlencode((string) $s['admission_no']) : 'id=' . (int) $s['id']);
$who = static fn(array $s): string => trim($s['firstName'] . ' ' . $s['lastName']) ?: 'Student';

$number = is_string($_GET['admission_no'] ?? null) && trim($_GET['admission_no']) !== '' ? $_GET['admission_no'] : '';
$id = (int) $get('id');
$parentId = (int) $get('parent_id');
$q = mb_substr($get('q'), 0, 80);
$classId = (int) $get('class');
$one = $number !== '' || $id > 0;

$student = $parent = null;
$people = $children = $found = $balances = $classes = [];
$failed = false;
$cols = 's.id, s.admission_no, s.firstName, s.lastName, s.status, TRIM(c.class) AS class';
try {
    if ($one) {
        $st = $pdo->prepare("SELECT $cols FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ? LIMIT 1");
        $st->execute([$number !== '' ? student_id_by_number($pdo, $number) : $id]);
        $student = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($student) {
            $st = $pdo->prepare('SELECT p.id, p.firstName, p.lastName, p.phoneNumber, MAX(ps.relationship_type) AS relationship
                FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id AND COALESCE(p.status, 1) = 1
                WHERE ps.student_id = ? AND ps.status = 1 GROUP BY p.id, p.firstName, p.lastName, p.phoneNumber ORDER BY p.id');
            $st->execute([(int) $student['id']]);
            $people = $st->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($parentId > 0) {
        $st = $pdo->prepare('SELECT id, firstName, lastName, phoneNumber, email FROM parents WHERE id = ?');
        $st->execute([$parentId]);
        $parent = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        $st = $pdo->prepare("SELECT DISTINCT $cols FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id LEFT JOIN classes c ON c.id = s.class_id
            WHERE ps.parent_id = ? AND ps.status = 1 ORDER BY s.firstName, s.lastName");
        $st->execute([$parentId]);
        $children = $parent ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } else {
        $classes = class_list_names($pdo);
        $words = array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 4);
        if ($words || isset($classes[$classId])) {
            $sql = $args = [];
            foreach ($words as $w) { // every word has to be in the name or the number
                $sql[] = "CONCAT_WS(' ', s.firstName, s.lastName, s.admission_no) LIKE ?";
                $args[] = '%' . addcslashes($w, '%_\\') . '%';
            }
            if (isset($classes[$classId])) {
                $sql[] = 's.class_id = ?';
                $args[] = $classId;
            }
            if (!$words) {
                $sql[] = 's.status = 1'; // a whole class: those who left are found by name
            }
            $st = $pdo->prepare("SELECT $cols FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE " . implode(' AND ', $sql) . ' ORDER BY s.status DESC, s.firstName, s.lastName LIMIT 101');
            $st->execute($args);
            $found = $st->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    if ($children || $found) {
        $balances = fee_balances($pdo, (string) $curr_session, (int) $term, (string) $curr_session);
    }
} catch (Throwable $e) {
    error_log('student-card: ' . $e->getMessage());
    $failed = true;
}
$owes = static fn(array $s): float => (float) ($balances[(int) $s['id']]['total'] ?? 0);
$end = static fn(float $v): string => '<span class="row-end"><strong class="text-nowrap ' . ($v > 0 ? 'text-danger' : 'text-success') . '">' . ($v > 0 ? dash_h(fee_money($v)) : 'Nothing owed') . '</strong></span>';
$row = static fn(array $s): string => '<a href="' . $h($cardUrl($s)) . '">' . ui_avatar($who($s), '', 'sm') . '<span class="row-main"><strong>' . $h($who($s)) . '</strong><small>'
    . $h(implode(' · ', array_filter([(string) $s['class'] ?: 'No class', (string) $s['admission_no'], (int) $s['status'] === 1 ? '' : 'Left']))) . '</small></span>' . $end($owes($s)) . '</a>';
$call = static function (?string $phone, string $name) use ($h): string {
    $tel = (string) preg_replace('/[^0-9+]/', '', (string) $phone);
    return $tel === '' ? '' : '<a class="btn btn-outline-primary" style="min-height:44px" href="tel:' . $h($tel) . '" aria-label="Call ' . $h($name) . '"><i class="fe fe-phone" aria-hidden="true"></i>Call</a>';
};
$again = '<a class="btn btn-primary" href="student-card.php">Find a student</a>';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top($student ? ['title' => $who($student), 'back' => 'administration/student-card.php'] : ($parent ? ['title' => trim($parent['firstName'] . ' ' . $parent['lastName']), 'back' => 'administration/student-card.php'] : []));
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?php if ($failed): ?>
      <div class="alert alert-danger">This page could not be loaded. Please try again.</div>

    <?php elseif ($one && !$student): ?>
      <h1 class="page-title">Find a student</h1>
      <?= ui_empty('Student not found', $number !== '' ? 'No student has the admission number ' . $number . '.' : 'This student is not in the records.', 'user-x', $again) ?>

    <?php elseif ($student): $f = student_fees_summary($pdo, (int) $student['id'], (string) $curr_session, (int) $term); $owed = $f['owed'] + $f['svc']['owed']; ?>
      <div class="person mb-4">
        <?= ui_avatar($who($student), '', 'lg') ?>
        <div class="person-text">
          <h1 class="page-title mb-1"><?= $h($who($student)) ?></h1>
          <span class="text-muted"><?= $h((string) $student['class'] ?: 'No class') ?><?= (string) $student['admission_no'] !== '' ? ' &middot; ' . $h($student['admission_no']) : '' ?></span>
          <?php if ((int) $student['status'] !== 1): ?><span class="badge badge-secondary ml-1">Left</span><?php endif; ?>
        </div>
      </div>
      <div class="grid-2">
        <div class="stats">
          <a class="stat" href="#studentFees">
            <span class="stat-label"><i class="fe fe-credit-card" aria-hidden="true"></i><?= $owed > 0 ? 'Owes' : 'Fees' ?></span>
            <span class="stat-value <?= $owed > 0 ? 'text-danger' : 'text-success' ?>"><?= $h(fee_money($owed)) ?></span>
            <span class="stat-meta"><?= $owed > 0 ? 'See each term below' : ($f['invoices'] ? 'Nothing left to pay' : 'No invoices yet') ?></span>
          </a>
        </div>
        <section class="block">
          <header class="block-head"><h2>Parents</h2></header>
          <div class="rows">
            <?php if (!$people): ?><div><span class="row-main text-muted">No parent is linked to this student yet.</span></div><?php endif; ?>
            <?php foreach ($people as $p): $name = trim($p['firstName'] . ' ' . $p['lastName']); ?>
              <div>
                <span class="row-main"><strong><a href="student-card.php?parent_id=<?= (int) $p['id'] ?>"><?= $h($name) ?></a></strong><small><?= $h(implode(', ', array_filter([(string) $p['relationship'], (string) $p['phoneNumber']]))) ?></small></span>
                <?= $call($p['phoneNumber'], $name) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
      <?php $do = array_filter([
          ['family-payment.php?student=' . (int) $student['id'], 'Take a payment', 'btn-primary'],
          ['bill-students.php?student=' . (int) $student['id'], 'Add a bill', 'btn-outline-primary'],
      ], static fn($d) => bursar_has('administration/' . $d[0])); ?>
      <?php if ($do): ?><div class="btn-row mb-4"><?php foreach ($do as $d): ?><a class="btn <?= $d[2] ?>" href="<?= $h($d[0]) ?>"><?= $h($d[1]) ?></a><?php endforeach; ?></div><?php endif; ?>
      <?= student_fees_card($pdo, (int) $student['id'], (string) $curr_session, (int) $term, $f) ?>
      <?php if ($f['invoices']): ?><p class="small text-muted">Open a fee to take a payment, give a discount or print the receipt.</p><?php endif; ?>

    <?php elseif ($parentId > 0 && !$parent): ?>
      <h1 class="page-title">Find a student</h1>
      <?= ui_empty('Parent not found', 'This parent is not in the records.', 'user-x', $again) ?>

    <?php elseif ($parent): $name = trim($parent['firstName'] . ' ' . $parent['lastName']); $all = array_sum(array_map($owes, $children)); ?>
      <div class="person mb-4">
        <?= ui_avatar($name, '', 'lg') ?>
        <div class="person-text">
          <h1 class="page-title mb-1"><?= $h($name) ?></h1>
          <span class="text-muted"><?= $h(implode(' · ', array_filter([(string) $parent['phoneNumber'], (string) $parent['email']]))) ?></span>
        </div>
      </div>
      <div class="btn-row mb-4"><?= $call($parent['phoneNumber'], $name) ?></div>
      <section class="block">
        <header class="block-head"><h2>Children</h2><?php if ($children): ?><span class="<?= $all > 0 ? 'text-danger' : 'text-success' ?>"><?= $all > 0 ? $h(fee_money($all)) . ' owed together' : 'Nothing owed' ?></span><?php endif; ?></header>
        <div class="rows">
          <?php if (!$children): ?><div><span class="row-main text-muted">No child is linked to this parent.</span></div><?php endif; ?>
          <?= implode('', array_map($row, $children)) ?>
        </div>
      </section>

    <?php else: ?>
      <?= dash_header('Find a student', 'Look up a child to see the parents\' phones and the fees.') ?>
      <form method="get" class="block" role="search"><div class="block-body pt-3">
        <div class="form-row align-items-end">
          <div class="form-group col-md-6"><label for="q">Name or admission number</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= $h($q) ?>" style="min-height:44px" autocomplete="off"></div>
          <div class="form-group col-md-4"><label for="class">Class</label>
            <select class="custom-select" id="class" name="class" style="min-height:44px"><option value="">Every class</option>
              <?php foreach ($classes as $cid => $label): ?><option value="<?= (int) $cid ?>"<?= $cid === $classId ? ' selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group col-md-2"><button class="btn btn-primary btn-block" style="min-height:44px">Find</button></div>
        </div>
      </div></form>
      <?php if ($found): ?>
        <section class="block" id="found">
          <header class="block-head"><h2><?= count($found) > 100 ? 'The first 100 students' : $h(dash_plural(count($found), 'student')) ?></h2></header>
          <div class="rows"><?= implode('', array_map($row, array_slice($found, 0, 100))) ?></div>
        </section>
        <?php if (count($found) > 100): ?><p class="small text-muted">There are more. Type more of the name, or choose a class.</p><?php endif; ?>
      <?php elseif ($q !== '' || $classId): ?>
        <?= ui_empty('No student found', 'Try a part of the name, or the admission number.', 'search') ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
