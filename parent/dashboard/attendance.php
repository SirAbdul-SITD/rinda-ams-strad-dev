<?php
// Attendance: the days each of the parent's own children was marked present or
// absent by the class teacher (staff portal > Mark Attendance). Read only.
require('../settings.php');
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons
$page_title = 'Attendance | ' . ($SCH['name'] ?? 'Rinda');
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Only children linked to this account.
$st = $pdo->prepare("SELECT DISTINCT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.class_id, TRIM(c.class) AS class
    FROM parent_student p INNER JOIN students s ON s.id = p.student_id LEFT JOIN classes c ON c.id = s.class_id
    WHERE p.parent_id = ? AND p.status = 1 AND s.status = 1 ORDER BY name");
$st->execute([$user_id]);
$children = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $children[(int) $row['id']] = $row;
}
$childId = is_scalar($_GET['child'] ?? null) ? (int) $_GET['child'] : 0;
if (!isset($children[$childId])) {
    $childId = (int) (array_key_first($children) ?? 0);
}

// Terms with dates in the school calendar (Settings > School & Term).
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$periods = [];
try {
    foreach ($pdo->query('SELECT session, term_id, start_date, end_date FROM academic_terms
        WHERE start_date IS NOT NULL AND end_date IS NOT NULL AND start_date <= CURDATE() ORDER BY start_date DESC') as $t) {
        $periods[$t['session'] . '|' . (int) $t['term_id']] = [($termNames[(int) $t['term_id']] ?? 'Term ' . (int) $t['term_id']) . ' ' . $t['session'], $t['start_date'], $t['end_date']];
    }
} catch (PDOException $e) {
    // term dates are not set up on this database
}
$periods['all'] = ['All dates', '1000-01-01', '9999-12-31'];
$period = is_scalar($_GET['period'] ?? null) ? (string) $_GET['period'] : '';
if (!isset($periods[$period])) {
    $current = $curr_session . '|' . (int) $term;
    $period = isset($periods[$current]) ? $current : 'all';
}

// One mark per day and class (the newest, should a day have been saved twice).
$byClass = [];
if ($childId) {
    try {
        $st = $pdo->prepare('SELECT a.date, a.status, a.class_id, TRIM(c.class) AS class FROM attendance a
            LEFT JOIN classes c ON c.id = a.class_id
            WHERE a.student_id = ? AND a.date BETWEEN ? AND ? ORDER BY a.date DESC, a.id');
        $st->execute([$childId, $periods[$period][1], $periods[$period][2]]);
        $notes = att_notes($pdo, 'student', $childId, $periods[$period][1], $periods[$period][2])[$childId] ?? [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $note = $notes[(int) $r['class_id']][$r['date']] ?? null;
            $byClass[(int) $r['class_id']]['name'] = (string) ($r['class'] ?? '');
            $byClass[(int) $r['class_id']]['days'][$r['date']] = [att_state((string) $r['status'], $note), att_reason((string) $r['status'], $note)];
        }
    } catch (PDOException $e) {
        error_log('parent attendance: ' . $e->getMessage());
    }
}
// The child's own class first, then others (Islamiyyah, or a class before a move).
$own = (int) ($children[$childId]['class_id'] ?? 0);
uksort($byClass, fn($a, $b) => ($b === $own) <=> ($a === $own));

$count = function (array $days): array {
    $n = ['Present' => 0, 'Late' => 0, 'Absent' => 0, 'Excused' => 0];
    foreach ($days as [$s]) {
        $n[$s] = ($n[$s] ?? 0) + 1;
    }
    return $n;
};
$badge = ['Present' => 'success', 'Absent' => 'danger'];
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-0">Attendance</h2>
            <p class="text-muted mb-0">The days your child was marked by the class teacher. Excused means away for a reason the school accepts.</p>
          </div>
        </div>
        <?php if (!$children): ?>
          <div class="card shadow"><div class="card-body text-muted">No children are linked to your account yet.</div></div>
        <?php else: ?>
          <form method="get" class="form-row mb-3">
            <div class="col-sm-6 col-md-4 mb-2">
              <label for="child" class="small text-muted mb-1">Child</label>
              <select name="child" id="child" class="form-control" onchange="this.form.submit()">
                <?php foreach ($children as $id => $c): ?>
                  <option value="<?= $id ?>"<?= $id === $childId ? ' selected' : '' ?>><?= $h($c['name'] . ($c['class'] ? ' (' . $c['class'] . ')' : '')) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-4 mb-2">
              <label for="period" class="small text-muted mb-1">Period</label>
              <select name="period" id="period" class="form-control" onchange="this.form.submit()">
                <?php foreach ($periods as $key => $p): ?>
                  <option value="<?= $h($key) ?>"<?= (string) $key === $period ? ' selected' : '' ?>><?= $h($p[0]) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </form>
          <?php if (!$byClass): ?>
            <div class="card shadow"><div class="card-body text-muted">No attendance has been marked for <?= $h($children[$childId]['name']) ?> in this period yet.</div></div>
          <?php endif; ?>
          <?php foreach ($byClass as $class):
            $total = $count($class['days']);
            $marked = count($class['days']);
            $cameIn = areg_came($total); // a late child was in school
            $months = [];
            foreach ($class['days'] as $date => $status) {
                $months[substr($date, 0, 7)][$date] = $status;
            } ?>
            <h5 class="mt-3 mb-3"><?= $h($class['name'] !== '' ? $class['name'] : 'Class') ?></h5>
            <div class="row">
              <?php foreach (['Present' => $cameIn, 'Absent' => areg_away($total), 'Attendance rate' => round($cameIn / $marked * 100) . '%'] as $label => $value):
                $more = $label === 'Present' && $total['Late'] ? $total['Late'] . ' of them late' : ($label === 'Absent' && $total['Excused'] ? $total['Excused'] . ' of them excused' : ''); ?>
                <div class="col-6 col-md-3 mb-3">
                  <div class="card shadow"><div class="card-body">
                    <small class="text-muted"><?= $h($label) ?></small>
                    <h3 class="mb-0<?= isset($badge[$label]) ? ' text-' . $badge[$label] : '' ?>"><?= $h($value) ?></h3>
                    <?php if ($more !== ''): ?><small class="text-muted"><?= $h($more) ?></small><?php endif; ?>
                  </div></div>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="card shadow mb-4">
              <div class="card-body">
                <?php foreach ($months as $month => $days):
                  $n = $count($days); ?>
                  <details class="border-bottom py-2"<?= $month === array_key_first($months) ? ' open' : '' ?>>
                    <summary><strong><?= $h(date('F Y', strtotime($month . '-01'))) ?></strong>
                      <span class="text-muted small ml-2"><?= $h(att_count_text($n)) ?></span></summary>
                    <table class="table table-sm table-borderless d-table mt-2 mb-1">
                      <thead class="sr-only"><tr><th>Date</th><th>Status</th></tr></thead>
                      <tbody>
                        <?php foreach ($days as $date => [$state, $reason]): ?>
                          <tr>
                            <td><?= $h(date('D j M', strtotime($date))) ?><?php if ($reason !== ''): ?><br><small class="text-muted"><?= $h($reason) ?></small><?php endif; ?></td>
                            <td class="text-right"><span class="text-<?= att_tone($state) ?>"><?= $h($state) ?></span></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </details>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>
