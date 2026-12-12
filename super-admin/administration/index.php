<?php
// Administration dashboard: this term's money, the school at a glance, what
// needs attention, and recent activity. Pick another term to look back.
declare(strict_types=1);

$pageTitle  = 'Administration Dashboard';
$activePage = 'administration-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/attention.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => '₦' . number_format((float) $v, 2);
$money0 = fn($v) => '₦' . number_format((float) $v, 0);
$moneyShort = function ($v): string {
    $v = (float) $v;
    if (abs($v) >= 1e9) return '₦' . rtrim(rtrim(number_format($v / 1e9, 2), '0'), '.') . 'bn';
    if (abs($v) >= 1e6) return '₦' . rtrim(rtrim(number_format($v / 1e6, 2), '0'), '.') . 'm';
    if (abs($v) >= 1e4) return '₦' . rtrim(rtrim(number_format($v / 1e3, 1), '0'), '.') . 'k';
    return '₦' . number_format($v, 0);
};
$TERM_NAMES = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$termLabel = fn(string $session, int $t) => ($TERM_NAMES[$t] ?? "Term $t") . ' ' . $session;

$q = function (string $sql, array $args = []) use ($pdo): array {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Admin dashboard: ' . $e->getMessage());
        return [];
    }
};
$one = function (string $sql, array $args = []) use ($q) {
    $r = $q($sql, $args);
    return $r ? reset($r[0]) : null;
};

// ---------------------------------------------------------------- Term picker
$currSession = (string) ($curr_session ?? '');
$currTerm = (int) ($term ?? 1);
// Every term of every academic year (up to the current term), plus any term that
// has invoices; terms without invoices are marked so an empty year is easy to spot.
$withInvoices = [];
foreach ($q('SELECT DISTINCT session, term FROM fees_invoices WHERE amount != 0') as $r) {
    $withInvoices[$r['session'] . '|' . (int) $r['term']] = true;
}
$all = $withInvoices;
foreach (array_unique(array_merge(array_map('strval', $sessions ?? []), [$currSession])) as $yr) {
    if ($yr === '') {
        continue;
    }
    foreach ([1, 2, 3] as $tn) {
        if ($yr === $currSession && $tn > $currTerm) {
            continue; // terms not reached yet
        }
        $all["$yr|$tn"] = true;
    }
}
$termKeys = array_keys($all);
usort($termKeys, function ($a, $b) {
    [$sa, $ta] = explode('|', $a);
    [$sb, $tb] = explode('|', $b);
    return [$sb, (int) $tb] <=> [$sa, (int) $ta];
});
$terms = array_map(function ($k) {
    [$se, $tn] = explode('|', $k);
    return ['session' => $se, 'term' => (int) $tn];
}, $termKeys);
$pick = (string) ($_GET['t'] ?? '');
if (!in_array($pick, $termKeys, true)) {
    $pick = "$currSession|$currTerm";
}
[$viewSession, $viewTerm] = explode('|', $pick);
$viewTerm = (int) $viewTerm;

// ---------------------------------------------------------------- Fees for the chosen term
// Same rules as Student Invoices: active students, non-zero invoices; a "Paid"
// invoice with no amount recorded counts as paid in full; nothing is owed on
// Paid or Paid (Discounted).
$invoiceRows = $q(
    "SELECT i.student_id, CONCAT(s.firstName, ' ', s.lastName) AS student, c.id AS class_id, c.class,
            i.amount, i.paid_amount, i.status
       FROM fees_invoices i
       JOIN students s ON s.id = i.student_id AND s.status = 1
       LEFT JOIN classes c ON c.id = i.class_id
      WHERE i.amount != 0 AND i.session = ? AND i.term = ?",
    [$viewSession, $viewTerm]
);
$fees = ['expected' => 0.0, 'collected' => 0.0, 'outstanding' => 0.0, 'count' => 0];
$statusCount = ['Paid in full' => 0, 'Part paid' => 0, 'Unpaid' => 0, 'Discounted' => 0];
$byClass = [];
$byStudent = [];
foreach ($invoiceRows as $r) {
    $amount = (float) $r['amount'];
    $status = (string) $r['status'];
    $paid = $r['paid_amount'] !== null ? (float) $r['paid_amount'] : ($status === 'Paid' ? $amount : 0.0);
    $owed = ($status === 'Paid' || $status === 'Paid (Discounted)') ? 0.0 : max(0.0, $amount - $paid);

    $fees['count']++;
    $fees['expected'] += $amount;
    $fees['collected'] += $paid;
    $fees['outstanding'] += $owed;

    if ($status === 'Paid (Discounted)') $statusCount['Discounted']++;
    elseif ($owed <= 0) $statusCount['Paid in full']++;
    elseif ($paid > 0) $statusCount['Part paid']++;
    else $statusCount['Unpaid']++;

    $ck = (string) ($r['class_id'] ?? 0);
    $byClass[$ck] ??= ['class' => $r['class'] ?? 'No class', 'expected' => 0.0, 'collected' => 0.0, 'outstanding' => 0.0, 'students' => []];
    $byClass[$ck]['expected'] += $amount;
    $byClass[$ck]['collected'] += $paid;
    $byClass[$ck]['outstanding'] += $owed;
    $byClass[$ck]['students'][$r['student_id']] = true;

    if ($owed > 0) {
        $sk = (int) $r['student_id'];
        $byStudent[$sk] ??= ['student' => $r['student'], 'class' => $r['class'] ?? '', 'owed' => 0.0];
        $byStudent[$sk]['owed'] += $owed;
    }
}
uasort($byClass, fn($a, $b) => strnatcasecmp((string) $a['class'], (string) $b['class']));
uasort($byStudent, fn($a, $b) => $b['owed'] <=> $a['owed']);
$topOwing = array_slice($byStudent, 0, 6, true);
$collectedPct = $fees['expected'] > 0 ? round($fees['collected'] / $fees['expected'] * 100, 1) : 0;

// Expenses are stored by session/term; older rows without them are matched by date to the term's dates.
$expenseSql = "SELECT COALESCE(SUM(e.amount), 0) FROM expenses e
    LEFT JOIN academic_terms t ON t.session = ? AND t.term_id = ?
    WHERE (e.session = ? AND e.term = ?)
       OR ((e.session IS NULL OR e.session = '') AND e.date BETWEEN t.start_date AND t.end_date)";
$termExpenses = (float) ($one($expenseSql, [$viewSession, $viewTerm, $viewSession, $viewTerm]) ?? 0);

// ---------------------------------------------------------------- Trend: last 6 terms
$trend = ['labels' => [], 'expected' => [], 'collected' => [], 'expenses' => []];
foreach (array_reverse(array_slice($terms, 0, 6)) as $t) {
    $s = (string) $t['session'];
    $n = (int) $t['term'];
    $row = $q(
        "SELECT COALESCE(SUM(i.amount), 0) AS expected,
                COALESCE(SUM(CASE WHEN i.paid_amount IS NOT NULL THEN i.paid_amount
                                  WHEN i.status = 'Paid' THEN i.amount ELSE 0 END), 0) AS collected
           FROM fees_invoices i JOIN students st ON st.id = i.student_id AND st.status = 1
          WHERE i.amount != 0 AND i.session = ? AND i.term = ?",
        [$s, $n]
    )[0] ?? ['expected' => 0, 'collected' => 0];
    $trend['labels'][] = "Term $n " . $s;
    $trend['expected'][] = round((float) $row['expected'], 2);
    $trend['collected'][] = round((float) $row['collected'], 2);
    $trend['expenses'][] = round((float) ($one($expenseSql, [$s, $n, $s, $n]) ?? 0), 2);
}

// ---------------------------------------------------------------- School at a glance
$students = $q("SELECT LOWER(COALESCE(gender, '')) AS g, COUNT(*) AS n FROM students WHERE status = 1 GROUP BY LOWER(COALESCE(gender, ''))");
$studentTotal = (int) array_sum(array_column($students, 'n'));
$boys = $girls = 0;
foreach ($students as $r) {
    if ($r['g'] === 'male') $boys = (int) $r['n'];
    if ($r['g'] === 'female') $girls = (int) $r['n'];
}
$staffTotal = (int) ($one('SELECT COUNT(*) FROM staffs WHERE status = 1') ?? 0);
$staffToday = $q('SELECT status, COUNT(*) AS n FROM staffs_attendance WHERE date = CURDATE() GROUP BY status');
$staffMarked = (int) array_sum(array_column($staffToday, 'n'));
$staffPresent = 0;
foreach ($staffToday as $r) {
    if ($r['status'] !== 'absent') $staffPresent += (int) $r['n'];
}
$classTotal = (int) ($one('SELECT COUNT(*) FROM classes WHERE status = 1') ?? 0);
$pendingApplications = (int) ($one("SELECT COUNT(*) FROM applications WHERE status = 'Submitted'") ?? 0);

if (function_exists('activity_log_ensure')) {
    activity_log_ensure($pdo);
}
$attention = attention_items($pdo, true);
$events = $q(
    'SELECT title, event_type, start_date, end_date FROM academic_calendar
      WHERE COALESCE(end_date, start_date) >= CURDATE() AND start_date <= CURDATE() + INTERVAL 30 DAY
      ORDER BY start_date LIMIT 6'
);
$activity = $q('SELECT portal, user_name, action, page, created_at FROM activity_log ORDER BY id DESC LIMIT 8');

$extraHead = <<<'CSS'
<style>
  .kpi .h4 { font-weight: 600; }
  .kpi .kpi-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex: 0 0 44px; }
  .kpi .kpi-icon .fe { font-size: 20px; }
  .bg-soft-primary { background: rgba(27, 104, 255, .12); color: #1b68ff; }
  .bg-soft-success { background: rgba(58, 210, 159, .15); color: #23a479; }
  .bg-soft-warning { background: rgba(238, 196, 47, .18); color: #b28704; }
  .bg-soft-danger  { background: rgba(220, 53, 69, .12); color: #dc3545; }
  .bg-soft-info    { background: rgba(23, 162, 184, .12); color: #17a2b8; }
  .attention-item { border-left: 3px solid transparent; }
  .attention-item.danger { border-left-color: #dc3545; }
  .attention-item.warning { border-left-color: #eec42f; }
  .attention-item.info { border-left-color: #1b68ff; }
  .quick a { display: block; text-align: center; padding: 14px 6px; border-radius: 8px; color: inherit; }
  .quick a:hover { background: rgba(27, 104, 255, .07); text-decoration: none; }
  .quick .fe { font-size: 22px; display: block; margin-bottom: 6px; }
  .chart-box { position: relative; height: 260px; }
  .progress-thin { height: 6px; }
</style>
CSS;

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">

        <div class="row align-items-center mb-3">
          <div class="col-12 col-md mb-2 mb-md-0">
            <h2 class="h4 page-title mb-1">Welcome, <?= $h($full_name ?? '') ?></h2>
            <p class="text-muted mb-0"><?= $h(date('l, j F Y')) ?> &middot; <?= $h($termLabel($currSession, $currTerm)) ?></p>
          </div>
          <div class="col-12 col-md-auto">
            <form method="get" class="form-inline">
              <label class="small text-muted mr-2" for="t">Fees for</label>
              <select name="t" id="t" class="custom-select custom-select-sm" onchange="this.form.submit()">
                <?php foreach ($terms as $t): $k = $t['session'] . '|' . (int) $t['term']; ?>
                  <option value="<?= $h($k) ?>" <?= $k === $pick ? 'selected' : '' ?>><?= $h($termLabel((string) $t['session'], (int) $t['term'])) ?><?= $k === "$currSession|$currTerm" ? ' (current)' : '' ?><?= isset($withInvoices[$k]) ? '' : ' — no invoices yet' ?></option>
                <?php endforeach; ?>
              </select>
              <noscript><button class="btn btn-sm btn-primary ml-2">Show</button></noscript>
            </form>
          </div>
        </div>

        <?php if (!$fees['count']): ?>
          <div class="alert alert-light border d-flex align-items-center">
            <span class="fe fe-info mr-2 text-primary"></span>
            <span class="mr-auto">No invoices have been raised for <?= $h($termLabel($viewSession, $viewTerm)) ?> yet.</span>
            <a class="btn btn-sm btn-primary ml-2" href="create-invoices.php?<?= $h(http_build_query(['session' => $viewSession, 'term' => $viewTerm])) ?>">Create invoices</a>
            <a class="btn btn-sm btn-outline-primary ml-2" href="fees.php">Set up fees</a>
          </div>
        <?php endif; ?>

        <!-- Money -->
        <div class="row">
          <?php
          $owingCount = count($byStudent);
          $kpis = [
              ['Fees expected', $money0($fees['expected']), number_format($fees['count']) . ' invoice' . ($fees['count'] === 1 ? '' : 's'), 'file-text', 'primary', 'invoices.php', null],
              ['Collected', $money0($fees['collected']), $collectedPct . '% of expected', 'check-circle', 'success', 'invoices.php', $collectedPct],
              ['Outstanding', $money0($fees['outstanding']), number_format($owingCount) . ' student' . ($owingCount === 1 ? '' : 's') . ' owing', 'alert-circle', 'warning', 'invoices.php', null],
              ['Expenses', $money0($termExpenses), 'Net ' . $money0($fees['collected'] - $termExpenses), 'credit-card', 'danger', 'expenses.php', null],
          ];
          foreach ($kpis as [$label, $value, $sub, $icon, $tone, $href, $bar]): ?>
            <div class="col-sm-6 col-xl-3 mb-4">
              <a href="<?= $h($href) ?>" class="card shadow-sm kpi h-100 text-reset text-decoration-none">
                <div class="card-body d-flex align-items-center">
                  <div class="kpi-icon bg-soft-<?= $tone ?> mr-3"><span class="fe fe-<?= $icon ?>"></span></div>
                  <div class="flex-fill" style="min-width:0">
                    <div class="small text-muted"><?= $h($label) ?></div>
                    <div class="h4 mb-0 text-truncate" title="<?= $h($value) ?>"><?= $h($value) ?></div>
                    <div class="small text-muted text-truncate" title="<?= $h($sub) ?>"><?= $h($sub) ?></div>
                  </div>
                </div>
                <?php if ($bar !== null): ?>
                  <div class="progress progress-thin mx-3 mb-3"><div class="progress-bar bg-success" style="width: <?= min(100, $bar) ?>%"></div></div>
                <?php endif; ?>
              </a>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- School -->
        <div class="row">
          <?php
          $unset = $studentTotal - $boys - $girls;
          $genderNote = $boys + $girls > 0
              ? number_format($boys) . ' boys · ' . number_format($girls) . ' girls' . ($unset > 0 ? ' · ' . number_format($unset) . ' not set' : '')
              : 'Active students';
          $school = [
              ['Students', number_format($studentTotal), $genderNote, 'users', 'info', '../academics/students.php'],
              ['Staff', number_format($staffTotal), $staffMarked ? "$staffPresent of $staffMarked marked present today" : 'Attendance not marked today', 'briefcase', 'primary', '../hr/attendance.php'],
              ['Classes', number_format($classTotal), 'Active classes', 'layers', 'success', '../academics/classes.php'],
              ['Applications', number_format($pendingApplications), 'Waiting for review', 'file-plus', $pendingApplications ? 'warning' : 'success', '../academics/applications.php'],
          ];
          foreach ($school as [$label, $value, $sub, $icon, $tone, $href]): ?>
            <div class="col-sm-6 col-xl-3 mb-4">
              <a href="<?= $h($href) ?>" class="card shadow-sm kpi h-100 text-reset text-decoration-none">
                <div class="card-body d-flex align-items-center">
                  <div class="kpi-icon bg-soft-<?= $tone ?> mr-3"><span class="fe fe-<?= $icon ?>"></span></div>
                  <div class="flex-fill" style="min-width:0">
                    <div class="small text-muted"><?= $h($label) ?></div>
                    <div class="h4 mb-0"><?= $h($value) ?></div>
                    <div class="small text-muted text-truncate" title="<?= $h($sub) ?>"><?= $h($sub) ?></div>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="row">
          <!-- Needs attention -->
          <div class="col-lg-5 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header d-flex align-items-center">
                <strong class="card-title mb-0">Needs attention</strong>
                <?php if ($attention): ?><span class="badge badge-pill badge-light ml-2"><?= count($attention) ?></span><?php endif; ?>
              </div>
              <div class="list-group list-group-flush">
                <?php if (!$attention): ?>
                  <div class="list-group-item text-center text-muted py-4">
                    <span class="fe fe-check-circle fe-24 text-success d-block mb-2"></span>
                    Nothing needs your attention right now.
                  </div>
                <?php endif; ?>
                <?php foreach ($attention as $a): ?>
                  <a href="../<?= $h($a['href']) ?>" class="list-group-item list-group-item-action attention-item <?= $h($a['level']) ?> d-flex align-items-center">
                    <span class="fe fe-<?= $h($a['icon']) ?> mr-3 text-<?= $a['level'] === 'info' ? 'primary' : $h($a['level']) ?>"></span>
                    <span class="mr-auto"><?= $h($a['text']) ?></span>
                    <span class="fe fe-chevron-right text-muted"></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Quick actions -->
          <div class="col-lg-7 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header"><strong class="card-title mb-0">Quick actions</strong></div>
              <div class="card-body quick">
                <div class="row no-gutters">
                  <?php
                  $actions = [
                      ['invoices.php', 'file-text', 'Invoices', 'text-success'],
                      ['fees.php', 'layers', 'Fees', 'text-primary'],
                      ['expenses.php', 'credit-card', 'Expenses', 'text-danger'],
                      ['calendar.php', 'calendar', 'Calendar', 'text-warning'],
                      ['../academics/import-students.php', 'upload', 'Import students', 'text-info'],
                      ['../academics/timetable.php', 'clock', 'Timetable', 'text-primary'],
                      ['../assessments/broadsheet.php', 'grid', 'Broadsheet', 'text-success'],
                      ['../settings/backup.php', 'database', 'Backup', 'text-secondary'],
                  ];
                  foreach ($actions as [$href, $icon, $label, $tone]): ?>
                    <div class="col-6 col-sm-3">
                      <?php if ($href === '../settings/backup.php' && empty($is_owner)): ?>
                        <span title="Only the main super admin account can open this." style="opacity:.45;cursor:not-allowed" aria-disabled="true"><span class="fe fe-<?= $icon ?> text-muted"></span><small class="text-muted"><?= $h($label) ?> <span class="fe fe-lock fe-12"></span></small></span>
                      <?php else: ?>
                        <a href="<?= $h($href) ?>"><span class="fe fe-<?= $icon ?> <?= $tone ?>"></span><small><?= $h($label) ?></small></a>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header"><strong class="card-title mb-0">Fees and expenses by term</strong></div>
              <div class="card-body">
                <?php if ($trend['labels']): ?>
                  <div class="chart-box"><canvas id="trendChart"></canvas></div>
                <?php else: ?>
                  <p class="text-muted mb-0">No invoices yet.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header"><strong class="card-title mb-0">Payment status</strong>
                <span class="small text-muted ml-1"><?= $h($termLabel($viewSession, $viewTerm)) ?></span></div>
              <div class="card-body">
                <?php if ($fees['count']): ?>
                  <div class="chart-box"><canvas id="statusChart"></canvas></div>
                <?php else: ?>
                  <p class="text-muted mb-0">No invoices for this term.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-7 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header"><strong class="card-title mb-0">Fees by class</strong>
                <span class="small text-muted ml-1"><?= $h($termLabel($viewSession, $viewTerm)) ?></span></div>
              <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                  <thead><tr><th>Class</th><th class="text-right">Students</th><th class="text-right">Expected</th><th class="text-right">Collected</th><th style="width:22%">Paid</th><th class="text-right">Outstanding</th></tr></thead>
                  <tbody>
                    <?php if (!$byClass): ?>
                      <tr><td colspan="6" class="text-center text-muted py-3">No invoices for this term.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($byClass as $c): $pct = $c['expected'] > 0 ? (int) round($c['collected'] / $c['expected'] * 100) : 0; ?>
                      <tr>
                        <td><?= $h($c['class']) ?></td>
                        <td class="text-right"><?= count($c['students']) ?></td>
                        <td class="text-right" title="<?= $h($money($c['expected'])) ?>"><?= $h($moneyShort($c['expected'])) ?></td>
                        <td class="text-right" title="<?= $h($money($c['collected'])) ?>"><?= $h($moneyShort($c['collected'])) ?></td>
                        <td class="align-middle"><div class="d-flex align-items-center">
                          <div class="progress progress-thin flex-fill mr-2"><div class="progress-bar <?= $pct >= 75 ? 'bg-success' : ($pct >= 40 ? 'bg-warning' : 'bg-danger') ?>" style="width: <?= min(100, $pct) ?>%"></div></div>
                          <small class="text-muted"><?= $pct ?>%</small></div></td>
                        <td class="text-right" title="<?= $h($money($c['outstanding'])) ?>"><?= $h($moneyShort($c['outstanding'])) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-5 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header d-flex align-items-center"><strong class="card-title mb-0 mr-auto">Largest balances</strong>
                <a class="small" href="invoices.php">All invoices</a></div>
              <div class="list-group list-group-flush">
                <?php if (!$topOwing): ?>
                  <div class="list-group-item text-muted text-center py-3">No outstanding balances for this term.</div>
                <?php endif; ?>
                <?php foreach ($topOwing as $s): ?>
                  <div class="list-group-item d-flex align-items-center">
                    <div class="mr-auto" style="min-width:0">
                      <div class="text-truncate"><?= $h($s['student']) ?></div>
                      <small class="text-muted"><?= $h($s['class']) ?></small>
                    </div>
                    <strong class="text-warning ml-2 text-nowrap"><?= $h($money($s['owed'])) ?></strong>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-5 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header d-flex align-items-center"><strong class="card-title mb-0 mr-auto">Coming up</strong>
                <a class="small" href="calendar.php">Calendar</a></div>
              <div class="list-group list-group-flush">
                <?php if (!$events): ?>
                  <div class="list-group-item text-muted text-center py-3">Nothing on the calendar for the next 30 days.</div>
                <?php endif; ?>
                <?php foreach ($events as $ev):
                    $start = strtotime((string) $ev['start_date']);
                    $end = $ev['end_date'] ? strtotime((string) $ev['end_date']) : $start; ?>
                  <div class="list-group-item d-flex align-items-center">
                    <div class="text-center mr-3" style="width:44px">
                      <div class="small text-muted text-uppercase"><?= date('M', $start) ?></div>
                      <div class="h5 mb-0"><?= date('j', $start) ?></div>
                    </div>
                    <div style="min-width:0">
                      <div class="text-truncate"><?= $h($ev['title']) ?></div>
                      <small class="text-muted"><?= $h(ucfirst((string) $ev['event_type'])) ?><?= $end > $start ? ' · until ' . date('j M', $end) : '' ?></small>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="col-lg-7 mb-4">
            <div class="card shadow-sm h-100">
              <div class="card-header d-flex align-items-center"><strong class="card-title mb-0 mr-auto">Recent activity</strong>
                <a class="small" href="../settings/activity-log.php">Activity log</a></div>
              <div class="list-group list-group-flush">
                <?php if (!$activity): ?>
                  <div class="list-group-item text-muted text-center py-3">No activity recorded yet.</div>
                <?php endif; ?>
                <?php foreach ($activity as $ac): ?>
                  <div class="list-group-item d-flex align-items-center">
                    <span class="fe fe-<?= $ac['action'] === 'Sign-in failed' ? 'x-circle text-danger' : ($ac['action'] === 'Signed in' ? 'log-in text-success' : 'edit-3 text-muted') ?> mr-3"></span>
                    <div class="mr-auto" style="min-width:0">
                      <div class="text-truncate"><?= $h($ac['user_name'] ?: 'Unknown') ?> <span class="text-muted">· <?= $h($ac['action']) ?></span></div>
                      <small class="text-muted text-truncate d-block"><?= $h(ucfirst((string) $ac['portal'])) ?><?= $ac['page'] !== '' && $ac['page'] !== 'login' ? ' · ' . $h($ac['page']) : '' ?></small>
                    </div>
                    <small class="text-muted ml-2 text-nowrap"><?= $h(date('j M, H:i', strtotime((string) $ac['created_at']))) ?></small>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
$chartData = json_encode([
    'trend' => $trend,
    'status' => ['labels' => array_keys($statusCount), 'values' => array_values($statusCount)],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

$extraScripts = '<script src="../js/Chart.min.js"></script><script>var DASH = ' . $chartData . ';</script>' . <<<'JS'
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  var naira = function (v) {
    var a = Math.abs(v);
    if (a >= 1e9) return '₦' + (v / 1e9).toFixed(1) + 'bn';
    if (a >= 1e6) return '₦' + (v / 1e6).toFixed(1) + 'm';
    if (a >= 1e3) return '₦' + Math.round(v / 1e3) + 'k';
    return '₦' + v;
  };
  var full = function (v) { return '₦' + Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };

  var trend = document.getElementById('trendChart');
  if (trend) {
    new Chart(trend.getContext('2d'), {
      type: 'bar',
      data: {
        labels: DASH.trend.labels,
        datasets: [
          {label: 'Expected', data: DASH.trend.expected, backgroundColor: 'rgba(27,104,255,.18)', borderColor: 'rgba(27,104,255,.5)', borderWidth: 1},
          {label: 'Collected', data: DASH.trend.collected, backgroundColor: '#3ad29f'},
          {label: 'Expenses', data: DASH.trend.expenses, backgroundColor: '#dc3545'}
        ]
      },
      options: {
        maintainAspectRatio: false,
        legend: {position: 'bottom'},
        scales: {yAxes: [{ticks: {beginAtZero: true, callback: naira}}], xAxes: [{gridLines: {display: false}}]},
        tooltips: {callbacks: {label: function (i, d) { return d.datasets[i.datasetIndex].label + ': ' + full(i.yLabel); }}}
      }
    });
  }

  var status = document.getElementById('statusChart');
  if (status) {
    new Chart(status.getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: DASH.status.labels,
        datasets: [{data: DASH.status.values, backgroundColor: ['#3ad29f', '#eec42f', '#dc3545', '#17a2b8'], borderWidth: 1}]
      },
      options: {maintainAspectRatio: false, cutoutPercentage: 62, legend: {position: 'bottom'}}
    });
  }
})();
</script>
JS;

require_once __DIR__ . '/../includes/foot.php';
