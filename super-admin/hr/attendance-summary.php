<?php
// HR > Attendance > Monthly summary: per staff member, days present, late,
// half-day, absent, on approved leave and not marked, average check-in and
// attendance rate, for one month (up to today). Downloadable.
declare(strict_types=1);

$pageTitle  = 'Attendance Summary';
$activePage = 'attendance-summary';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
$month = (string) ($_GET['m'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}
$rows = hr_attendance_month($pdo, $month);
$label = date('F Y', strtotime($month . '-01'));
$settings = hr_settings($pdo);

if (($_GET['download'] ?? '') === '1') {
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported attendance summary', 'hr/attendance-summary.php', "month=$month");
    sheet_download("staff-attendance-$month", ['Staff', 'Department', 'Working days', 'Present', 'Late', 'Half day', 'Absent', 'On leave', 'Not marked', 'Average check-in', 'Hours', 'Attendance %'],
        array_map(fn($r) => [$r['name'], $r['department'] ?? '', $r['working'], (int) $r['present'], (int) $r['late'], (int) $r['half'], (int) $r['absent'],
            $r['leave'], $r['unmarked'], $r['avg_in'] ? substr($r['avg_in'], 0, 5) : '', $r['hours'] !== null ? round((float) $r['hours'], 1) : '', $r['rate'] ?? ''], $rows));
}

$tot = ['late' => 0, 'absent' => 0, 'unmarked' => 0];
$rates = [];
foreach ($rows as $r) {
    $tot['late'] += (int) $r['late'];
    $tot['absent'] += (int) $r['absent'];
    $tot['unmarked'] += $r['unmarked'];
    if ($r['rate'] !== null) {
        $rates[] = $r['rate'];
    }
}
$prev = date('Y-m', strtotime($month . '-01 -1 month'));
$next = date('Y-m', strtotime($month . '-01 +1 month'));

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Staff attendance · ' . $label, ($rows ? $rows[0]['working'] : 0) . ' working days counted so far (weekdays up to today)',
            '<a class="btn btn-outline-secondary mr-1" href="?m=' . $prev . '" aria-label="Previous month"><span class="fe fe-chevron-left"></span></a>'
            . '<a class="btn btn-outline-secondary mr-2" href="?m=' . $next . '" aria-label="Next month"><span class="fe fe-chevron-right"></span></a>'
            . '<a class="btn btn-outline-primary" href="?m=' . $month . '&download=1"><span class="fe fe-download mr-1"></span>Download</a>') ?>

        <div class="row">
          <?= dash_kpi('Average attendance', $rates ? round(array_sum($rates) / count($rates)) . '%' : '—', 'of working days, leave excluded', 'check-circle', 'success') ?>
          <?= dash_kpi('Late arrivals', number_format($tot['late']), 'after ' . $settings['late_after'], 'clock', 'warning') ?>
          <?= dash_kpi('Absences', number_format($tot['absent']), 'not covered by leave', 'x-circle', 'danger') ?>
          <?= dash_kpi('Not marked', number_format($tot['unmarked']), 'staff-days with no record', 'help-circle', 'secondary', 'attendance.php') ?>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead><tr><th>Staff</th><th>Department</th><th class="text-right">Present</th><th class="text-right">Late</th><th class="text-right">Half day</th><th class="text-right">Absent</th><th class="text-right">Leave</th><th class="text-right">Not marked</th><th class="text-right">Avg in</th><th class="text-right">Rate</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><?= $h($r['name']) ?></td>
                    <td><?= $h($r['department'] ?? '') ?></td>
                    <td class="text-right"><?= (int) $r['present'] ?></td>
                    <td class="text-right <?= (int) $r['late'] ? 'text-warning font-weight-bold' : 'text-muted' ?>"><?= (int) $r['late'] ?></td>
                    <td class="text-right"><?= (int) $r['half'] ?></td>
                    <td class="text-right <?= (int) $r['absent'] ? 'text-danger font-weight-bold' : 'text-muted' ?>"><?= (int) $r['absent'] ?></td>
                    <td class="text-right"><?= (int) $r['leave'] ?></td>
                    <td class="text-right <?= $r['unmarked'] ? '' : 'text-muted' ?>"><?= (int) $r['unmarked'] ?></td>
                    <td class="text-right"><?= $r['avg_in'] ? $h(substr($r['avg_in'], 0, 5)) : '—' ?></td>
                    <td class="text-right"><?= $r['rate'] !== null ? (int) $r['rate'] . '%' : '—' ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted py-4">No active staff.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer small text-muted">Rate = (present + late + half of half-days) ÷ (working days − leave days). "Not marked" days are neither present nor absent, so mark or import them for a true rate.</div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
