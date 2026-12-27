<?php
// HR dashboard: staff at a glance, today's attendance, leave, payroll for the
// month, and the staff records that are missing details.
declare(strict_types=1);

$pageTitle  = 'HR Dashboard';
$activePage = 'hr-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';

$h = 'dash_h';
$money = fn($v) => '₦' . number_format((float) $v, 0);

// ---- Staff
$staffTotal = dash_int($pdo, 'SELECT COUNT(*) FROM staffs WHERE status = 1');
$genderRows = dash_rows($pdo, "SELECT COALESCE(NULLIF(gender, ''), 'Not set') AS g, COUNT(*) AS n FROM staffs WHERE status = 1 GROUP BY g ORDER BY n DESC");
$departments = dash_rows($pdo,
    "SELECT COALESCE(d.department, 'No department') AS name, COUNT(*) AS n
       FROM staffs s LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id))
      WHERE s.status = 1 GROUP BY 1 ORDER BY n DESC");
$ageRows = dash_rows($pdo,
    "SELECT CASE WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) < 26 THEN 'Under 26'
                 WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) <= 35 THEN '26-35'
                 WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) <= 45 THEN '36-45'
                 WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) <= 55 THEN '46-55'
                 ELSE '56+' END AS band, COUNT(*) AS n
       FROM staffs WHERE status = 1 AND dob IS NOT NULL AND dob > '1900-01-01' AND dob < CURDATE() - INTERVAL 15 YEAR
      GROUP BY band");
$ageOrder = ['Under 26', '26-35', '36-45', '46-55', '56+'];
$ages = array_fill_keys($ageOrder, 0);
foreach ($ageRows as $r) $ages[$r['band']] = (int) $r['n'];

// ---- Attendance today and over the last 14 days
$todayRows = dash_rows($pdo, 'SELECT a.status, COUNT(DISTINCT a.staff_id) AS n FROM staffs_attendance a JOIN staffs s ON s.id = a.staff_id AND s.status = 1
    WHERE a.date = CURDATE() GROUP BY a.status');
$today = ['present' => 0, 'late' => 0, 'half-day' => 0, 'absent' => 0];
foreach ($todayRows as $r) $today[$r['status']] = (int) $r['n'];
$marked = array_sum($today);
$inToday = $today['present'] + $today['late'] + $today['half-day'];

$trendRows = dash_rows($pdo,
    "SELECT date, SUM(status IN ('present','late','half-day')) AS inn, SUM(status = 'absent') AS absent
       FROM staffs_attendance WHERE date > CURDATE() - INTERVAL 14 DAY GROUP BY date ORDER BY date");
$trend = ['labels' => [], 'in' => [], 'absent' => []];
foreach ($trendRows as $r) {
    $trend['labels'][] = date('D j M', strtotime((string) $r['date']));
    $trend['in'][] = (int) $r['inn'];
    $trend['absent'][] = (int) $r['absent'];
}

// ---- Leave. Dates are stored as text; a leave without an end date lasts its category's number of days.
$leaveEnd = "COALESCE(STR_TO_DATE(la.end_date, '%Y-%m-%d'),
             STR_TO_DATE(la.start_date, '%Y-%m-%d') + INTERVAL GREATEST(COALESCE(lc.days, 1), 1) - 1 DAY)";
$onLeave = dash_rows($pdo,
    "SELECT CONCAT(s.first_name, ' ', s.last_name) AS name, lc.category, la.start_date, $leaveEnd AS ends
       FROM leave_applications la
       JOIN staffs s ON s.id = la.staff_id
       LEFT JOIN leave_categories lc ON lc.id = la.category_id
      WHERE LOWER(la.status) = 'approved'
        AND STR_TO_DATE(la.start_date, '%Y-%m-%d') <= CURDATE() AND $leaveEnd >= CURDATE()
      ORDER BY ends");
$pendingLeave = dash_rows($pdo,
    "SELECT CONCAT(s.first_name, ' ', s.last_name) AS name, lc.category, la.start_date, la.create_datetime
       FROM leave_applications la
       JOIN staffs s ON s.id = la.staff_id
       LEFT JOIN leave_categories lc ON lc.id = la.category_id
      WHERE LOWER(la.status) = 'pending' ORDER BY la.id DESC");

// ---- Payroll for this month
$month = date('Y-m');
$pay = dash_rows($pdo,
    "SELECT COUNT(*) AS n, SUM(status = 'paid') AS paid, COALESCE(SUM(net_salary), 0) AS net,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN net_salary ELSE 0 END), 0) AS net_paid
       FROM payroll WHERE DATE_FORMAT(month, '%Y-%m') = ?", [$month])[0] ?? ['n' => 0, 'paid' => 0, 'net' => 0, 'net_paid' => 0];
$payCount = (int) $pay['n'];
$payPaid = (int) $pay['paid'];

// ---- Records missing details
$noDept = dash_int($pdo, 'SELECT COUNT(*) FROM staffs s LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id)) WHERE s.status = 1 AND d.id IS NULL');
$noBank = dash_int($pdo, "SELECT COUNT(*) FROM staffs WHERE status = 1 AND (COALESCE(account_number, '') = '' OR COALESCE(bank_name, '') = '')");
$noFinger = dash_val($pdo, 'SELECT COUNT(*) FROM staffs s WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM staff_fingerprints f WHERE f.staff_id = s.id)');
$penalties = dash_int($pdo, "SELECT COUNT(*) FROM penalties WHERE status IN ('active','pending')");

$birthdays = dash_rows($pdo,
    "SELECT CONCAT(first_name, ' ', last_name) AS name, dob,
            DATEDIFF(DATE_ADD(dob, INTERVAL (YEAR(CURDATE()) - YEAR(dob) + (DATE_FORMAT(dob, '%m%d') < DATE_FORMAT(CURDATE(), '%m%d'))) YEAR), CURDATE()) AS days
       FROM staffs WHERE status = 1 AND dob IS NOT NULL AND dob > '1900-01-01'
     HAVING days BETWEEN 0 AND 30 ORDER BY days LIMIT 5");

$attention = [];
if ($pendingLeave) {
    $attention[] = ['level' => 'warning', 'icon' => 'clock', 'href' => 'pending-leave.php', 'text' => dash_plural(count($pendingLeave), 'leave request') . ' waiting for a decision'];
}
if ($staffTotal && !$marked && (int) date('N') <= 5) {
    $attention[] = ['level' => 'info', 'icon' => 'check-square', 'href' => 'attendance.php', 'text' => 'Staff attendance has not been marked today'];
}
if ($staffTotal && $payCount < $staffTotal && (int) date('j') >= 20) {
    $attention[] = ['level' => 'warning', 'icon' => 'dollar-sign', 'href' => 'payroll.php', 'text' => 'Payroll for ' . date('F') . ' has not been prepared for ' . dash_plural($staffTotal - $payCount, 'staff member')];
}
if ($noBank) {
    $attention[] = ['level' => 'info', 'icon' => 'credit-card', 'href' => 'staffs.php', 'text' => dash_plural($noBank, 'staff member') . ' without bank details'];
}
if ($noDept) {
    $attention[] = ['level' => 'info', 'icon' => 'grid', 'href' => 'staffs.php', 'text' => dash_plural($noDept, 'staff member') . ' without a department'];
}
if ($noFinger !== null && (int) $noFinger > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'smartphone', 'href' => 'fingerprints.php', 'text' => dash_plural((int) $noFinger, 'staff member') . ' without a fingerprint registered'];
}
if ($penalties) {
    $attention[] = ['level' => 'info', 'icon' => 'alert-octagon', 'href' => 'penalties.php', 'text' => dash_plural($penalties, 'penalty', 'penalties') . ' still open'];
}

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('HR', date('l, j F Y')) ?>

        <div class="row">
          <?= dash_kpi('Staff', number_format($staffTotal), implode(' · ', array_map(fn($g) => $g['n'] . ' ' . strtolower((string) $g['g']), $genderRows)) ?: 'Active staff', 'users', 'primary', 'staffs.php') ?>
          <?= dash_kpi('In today', $marked ? "$inToday of $marked" : '—', $marked ? "{$today['late']} late · {$today['absent']} absent" : 'Attendance not marked today', 'check-square', 'success', 'attendance.php', $marked ? round($inToday / $marked * 100) : null) ?>
          <?= dash_kpi('On leave today', number_format(count($onLeave)), dash_plural(count($pendingLeave), 'request') . ' pending', 'sun', count($pendingLeave) ? 'warning' : 'info', 'pending-leave.php') ?>
          <?= dash_kpi('Payroll · ' . date('F'), $payCount ? $money($pay['net']) : '—', $payCount ? "$payPaid of $payCount paid" : 'Not prepared yet', 'dollar-sign', 'danger', 'payroll.php', $payCount ? round($payPaid / $payCount * 100) : null) ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick([
              ['staffs.php', 'users', 'Staff directory', 'text-primary'],
              ['attendance.php', 'check-square', 'Attendance', 'text-success'],
              ['pending-leave.php', 'clock', 'Leave requests', 'text-warning'],
              ['payroll.php', 'dollar-sign', 'Payroll', 'text-danger'],
              ['department.php', 'grid', 'Departments', 'text-info'],
              ['designation.php', 'award', 'Designations', 'text-secondary'],
              ['penalties.php', 'alert-octagon', 'Penalties', 'text-danger'],
              ['message.php', 'message-square', 'Message staff', 'text-primary'],
          ]) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Attendance, last 14 days', 'col-lg-8', 'attendance.php', 'Attendance') ?>
            <div class="card-body">
              <?php if ($trend['labels']): ?>
                <div class="chart-box"><canvas id="attChart"></canvas></div>
              <?php else: ?>
                <p class="text-muted mb-0">No staff attendance marked in the last 14 days.</p>
              <?php endif; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('By department', 'col-lg-4', 'department.php', 'Departments') ?>
            <div class="card-body">
              <?php if ($departments): ?>
                <div class="chart-box"><canvas id="deptChart"></canvas></div>
              <?php else: ?>
                <p class="text-muted mb-0">No staff yet.</p>
              <?php endif; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Leave requests waiting', 'col-lg-4', 'pending-leave.php', 'All requests') ?>
            <div class="list-group list-group-flush">
              <?php if (!$pendingLeave) echo dash_empty('No leave requests waiting.'); ?>
              <?php foreach (array_slice($pendingLeave, 0, 6) as $l):
                  $start = strtotime((string) $l['start_date']);
                  echo dash_row((string) $l['name'], ($l['category'] ?: 'Leave') . ($start && strlen((string) $l['start_date']) >= 10 ? ' · from ' . date('j M Y', $start) : ''),
                      '<span class="fe fe-chevron-right text-muted"></span>', 'pending-leave.php');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('On leave today', 'col-lg-4', 'approved-leave.php', 'Approved leave') ?>
            <div class="list-group list-group-flush">
              <?php if (!$onLeave) echo dash_empty('Nobody is on leave today.'); ?>
              <?php foreach ($onLeave as $l):
                  echo dash_row((string) $l['name'], (string) ($l['category'] ?: 'Leave'),
                      '<small class="text-muted">back after ' . $h(date('j M', strtotime((string) $l['ends']))) . '</small>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Staff birthdays this month', 'col-lg-4') ?>
            <div class="list-group list-group-flush">
              <?php if (!$birthdays) echo dash_empty('No staff birthdays in the next 30 days.'); ?>
              <?php foreach ($birthdays as $b):
                  $d = (int) $b['days'];
                  echo dash_row((string) $b['name'], '',
                      '<small class="' . ($d === 0 ? 'text-success font-weight-bold' : 'text-muted') . '">' . ($d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : "In $d days")) . '</small>',
                      '', dash_date_badge(date('Y-m-d', strtotime("+$d days"))));
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Age range', 'col-lg-6') ?>
            <div class="card-body"><div class="chart-box" style="height:220px"><canvas id="ageChart"></canvas></div></div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Payroll · ' . date('F Y'), 'col-lg-6', 'payroll.php', 'Payroll') ?>
            <div class="list-group list-group-flush">
              <?= dash_row('Payslips prepared', '', '<strong>' . number_format($payCount) . ' of ' . number_format($staffTotal) . '</strong>') ?>
              <?= dash_row('Paid', '', '<strong class="text-success">' . number_format($payPaid) . '</strong>') ?>
              <?= dash_row('Net salaries', '', '<strong>' . $h($money($pay['net'])) . '</strong>') ?>
              <?= dash_row('Already paid out', '', '<strong>' . $h($money($pay['net_paid'])) . '</strong>') ?>
            </div>
          <?= dash_card_close() ?>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
$chart = [
    'trend' => $trend,
    'dept' => ['labels' => array_column($departments, 'name'), 'values' => array_map('intval', array_column($departments, 'n'))],
    'age' => ['labels' => array_keys($ages), 'values' => array_values($ages)],
];
$extraScripts = dash_chart_js() . '<script>(function(){var d=' . dash_json($chart) . ';'
    . "DashChart.bar('attChart', d.trend.labels, [{label:'In', data:d.trend.in, backgroundColor:'#3ad29f'},{label:'Absent', data:d.trend.absent, backgroundColor:'#dc3545'}], {stacked:true});"
    . "DashChart.doughnut('deptChart', d.dept.labels, d.dept.values, ['#1b68ff','#3ad29f','#eec42f','#dc3545','#17a2b8','#6f42c1','#fd7e14','#20c997','#6c757d','#e83e8c']);"
    . "DashChart.bar('ageChart', d.age.labels, [{label:'Staff', data:d.age.values, backgroundColor:'#1b68ff'}]);"
    . '})();</script>';
require_once __DIR__ . '/../includes/foot.php';
