<?php
// Administration dashboard: this term's money, the school at a glance, what
// needs attention, and recent activity. Pick another term to look back.
declare(strict_types=1);

$pageTitle  = 'Administration Dashboard';
$activePage = 'administration-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/attention.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/service-plans.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../../includes/money-lines.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => fee_money($v);
$money0 = fn($v) => fee_money($v, 0);
$moneyShort = function ($v): string {
    $v = (float) $v;
    if (abs($v) >= 1e9) return '₦' . rtrim(rtrim(number_format($v / 1e9, 2), '0'), '.') . 'bn';
    if (abs($v) >= 1e6) return '₦' . rtrim(rtrim(number_format($v / 1e6, 2), '0'), '.') . 'm';
    if (abs($v) >= 1e4) return '₦' . rtrim(rtrim(number_format($v / 1e3, 1), '0'), '.') . 'k';
    return '₦' . number_format($v, 0);
};
$TERM_NAMES = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$termLabel = fn(string $session, int $t) => ($TERM_NAMES[$t] ?? ($t > 0 ? "Term $t" : 'No term chosen yet')) . ' ' . $session;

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
foreach ($q('SELECT DISTINCT session, term FROM fees_invoices i WHERE ' . fee_invoice_shown_sql($pdo)) as $r) {
    $withInvoices[$r['session'] . '|' . (int) $r['term']] = true;
}
$all = $withInvoices;
foreach (array_unique(array_merge(array_map('strval', $sessions ?? []), [$currSession])) as $yr) {
    if ($yr === '' || ($currSession !== '' && strcmp($yr, $currSession) > 0)) { // a later year shows once it has invoices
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
// Same rules as Student Invoices (includes/fee-totals.php). Students who have left count as well: what
// was charged and paid stays in the term. Only head counts leave them out.
$invoiceRows = $q(
    "SELECT i.student_id, CONCAT(s.firstName, ' ', s.lastName) AS student, c.id AS class_id, c.class,
            i.amount, i.paid_amount, i.status, s.status AS student_status
       FROM fees_invoices i
       JOIN students s ON s.id = i.student_id
       LEFT JOIN classes c ON c.id = i.class_id
      WHERE " . fee_invoice_shown_sql($pdo) . " AND i.session = ? AND i.term = ?",
    [$viewSession, $viewTerm]
);
// School services (meals, shuttle, IEP, shadow teacher) are charged outside the invoices: they are
// added here, and the cards say how much of each total they are.
$serviceRows = service_charges($pdo);
$fees = ['expected' => 0.0, 'collected' => 0.0, 'outstanding' => 0.0, 'count' => 0];
$svc = ['expected' => 0.0, 'collected' => 0.0, 'outstanding' => 0.0];
$classThen = []; // the class on the student's invoice of that term, for services (which don't keep a class)
foreach ($invoiceRows as $r) {
    if ($r['class_id'] !== null) $classThen[(int) $r['student_id']] ??= [$r['class_id'], $r['class']];
}
foreach ($serviceRows as $r) {
    if ($r['session'] === $viewSession && $r['term'] === $viewTerm) {
        [$cid, $cname] = $classThen[$r['student_id']] ?? [$r['class_id'], $r['class']];
        $invoiceRows[] = ['student_id' => $r['student_id'], 'student' => $r['student'], 'class_id' => $cid, 'class' => $cname,
            'amount' => $r['amount'], 'paid_amount' => $r['paid'], 'status' => $r['owed'] > 0 ? 'Unpaid' : 'Paid', 'student_status' => $r['student_status'], 'service' => true];
        $svc['expected'] += $r['amount'];
        $svc['collected'] += $r['paid'];
        $svc['outstanding'] += $r['owed'];
    }
}
$statusCount = ['Paid in full' => 0, 'Part paid' => 0, 'Unpaid' => 0, 'Discounted' => 0];
$byClass = [];
$owing = []; // who owes for this term: student id => status
foreach ($invoiceRows as $r) {
    $amount = (float) $r['amount'];
    $status = (string) $r['status'];
    $paid = fee_invoice_paid($r);
    $owed = fee_invoice_owed($r);

    if (empty($r['service'])) $fees['count']++;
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
    if ((int) $r['student_status'] === 1) $byClass[$ck]['students'][$r['student_id']] = true;

    if ($owed > 0) $owing[(int) $r['student_id']] = (int) $r['student_status'];
}
uasort($byClass, fn($a, $b) => strnatcasecmp((string) $a['class'], (string) $b['class']));
// The full balance of each student, over all terms, and what of it is from before the chosen term.
$balances = [];
try {
    $balances = fee_balances($pdo, $viewSession, $viewTerm, $currSession);
} catch (Throwable $e) {
    error_log('Admin dashboard: ' . $e->getMessage());
}
uasort($balances, fn($a, $b) => $b['total'] <=> $a['total']);
$topOwing = array_slice($balances, 0, 6, true);
$earlier = array_filter($balances, fn($b) => $b['earlier'] > 0);
$earlierSum = array_sum(array_column($earlier, 'earlier'));
$collectedPct = $fees['expected'] > 0 ? round($fees['collected'] / $fees['expected'] * 100, 1) : 0;

// Expenses are stored by session/term; older rows without them are matched by date to the term's dates.
$noSalaries = bursar_hides_salaries($pdo); // a bursar, when the owner chose that in Settings > Permissions
$expenseSql = "SELECT COALESCE(SUM(e.amount), 0) FROM expenses e
    LEFT JOIN academic_terms t ON t.session = ? AND t.term_id = ?
    WHERE ((e.session = ? AND e.term = ?)
       OR ((e.session IS NULL OR e.session = '') AND e.date BETWEEN t.start_date AND t.end_date))"
    . ($noSalaries ? ' AND NOT ' . money_salary_sql($pdo, 'e.') : '');
$termExpenses = (float) ($one($expenseSql, [$viewSession, $viewTerm, $viewSession, $viewTerm]) ?? 0);
// Money that came in besides the fees (Finance > Other income). A school that writes none down sees the page as before.
$otherIncome = other_income_total($pdo, $viewSession, $viewTerm);

// ---------------------------------------------------------------- Trend: last 6 terms
$trend = ['labels' => [], 'expected' => [], 'collected' => [], 'expenses' => []];
$trendOther = [];
foreach (array_reverse(array_slice($terms, 0, 6)) as $t) {
    $s = (string) $t['session'];
    $n = (int) $t['term'];
    $row = $q(
        "SELECT COALESCE(SUM(i.amount), 0) AS expected,
                COALESCE(SUM(" . fee_invoice_paid_sql() . "), 0) AS collected
           FROM fees_invoices i JOIN students st ON st.id = i.student_id
          WHERE i.amount != 0 AND i.session = ? AND i.term = ?",
        [$s, $n]
    )[0] ?? ['expected' => 0, 'collected' => 0];
    $trend['labels'][] = ["Term $n", $s]; // two lines under the bars
    foreach ($serviceRows as $r) {
        if ($r['session'] === $s && $r['term'] === $n) {
            $row['expected'] += $r['amount'];
            $row['collected'] += $r['paid'];
        }
    }
    $trend['expected'][] = round((float) $row['expected'], 2);
    $trend['collected'][] = round((float) $row['collected'], 2);
    $trendOther[] = round(other_income_total($pdo, $s, $n), 2);
    $trend['expenses'][] = round((float) ($one($expenseSql, [$s, $n, $s, $n]) ?? 0), 2);
}
if (array_filter($trendOther)) {
    $trend['other'] = $trendOther;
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
$setupSteps = !bursar_active() && setup_guide_on($pdo, true) ? setup_guide_steps($pdo) : []; // a new school (includes/setup-guide.php)
$attention = attention_items($pdo, true);
if ($setupSteps) { // the card says it already
    $attention = array_values(array_filter($attention, fn($a) => $a['href'] !== 'settings/setup-guide.php'));
    $extraHead = steps_css();
}
$events = $q(
    'SELECT title, event_type, start_date, end_date FROM academic_calendar
      WHERE COALESCE(end_date, start_date) >= CURDATE() AND start_date <= CURDATE() + INTERVAL 30 DAY
      ORDER BY start_date LIMIT 6'
);
$activity = activity_log_recent($q('SELECT portal, user_name, action, page, status, created_at FROM activity_log ORDER BY id DESC LIMIT 300'), 5);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">

        <?php ob_start(); ?>
          <form method="get" class="hero-form">
            <label for="t">Fees for</label>
            <select name="t" id="t" class="custom-select" onchange="this.form.submit()">
              <?php foreach ($terms as $t): $k = $t['session'] . '|' . (int) $t['term']; ?>
                <option value="<?= $h($k) ?>" <?= $k === $pick ? 'selected' : '' ?>><?= $h($termLabel((string) $t['session'], (int) $t['term'])) ?><?= $k === "$currSession|$currTerm" ? ' (current)' : '' ?><?= isset($withInvoices[$k]) ? '' : ' — no invoices' ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button class="btn">Show</button></noscript>
          </form>
        <?php $termForm = ob_get_clean();
        echo ui_hero(ui_greeting() . ', ' . trim(explode(' ', trim((string) ($full_name ?? '')))[0]), date('l, j F Y') . ' · ' . $termLabel($currSession, $currTerm), $terms ? $termForm : ''); ?>

        <?= setup_guide_card($setupSteps) ?>
        <?php if (!$fees['count'] && !$setupSteps): ?>
          <div class="alert alert-light border d-flex align-items-center">
            <span class="fe fe-info mr-2 text-primary"></span>
            <span class="mr-auto">No invoices have been raised for <?= $h($termLabel($viewSession, $viewTerm)) ?> yet.</span>
            <a class="btn btn-sm btn-primary ml-2" href="create-invoices.php?<?= $h(http_build_query(['session' => $viewSession, 'term' => $viewTerm])) ?>">Create invoices</a>
            <a class="btn btn-sm btn-outline-primary ml-2" href="fees.php">Set up fees</a>
          </div>
        <?php endif; ?>

        <!-- Money -->
        <div class="stats is-4 has-phone-home">
          <?php $owingCount = count($owing);
          $owingLeft = count(array_filter($owing, fn($s) => $s !== 1));
          $invoicesUrl = 'invoices.php?' . http_build_query(['session' => $viewSession, 'term' => $viewTerm, 'who' => 'all']); ?>
          <?= dash_kpi('Fees expected', $money0($fees['expected']), dash_plural($fees['count'], 'invoice') . ($svc['expected'] > 0 ? ' · services ' . $moneyShort($svc['expected']) : ''), 'file-text', 'primary', $invoicesUrl) ?>
          <?= dash_kpi('Collected', $money0($fees['collected']), $collectedPct . '% of expected' . ($svc['collected'] > 0 ? ' · services ' . $moneyShort($svc['collected']) : ''), 'check-circle', 'success', $invoicesUrl, (float) $collectedPct) ?>
          <?= dash_kpi('Outstanding', $money0($fees['outstanding']), dash_plural($owingCount, 'student') . ' owing' . ($owingLeft ? " ($owingLeft left)" : '') . ($svc['outstanding'] > 0 ? ' · services ' . $moneyShort($svc['outstanding']) : ''), 'alert-circle', 'warning', $invoicesUrl) ?>
          <?= dash_kpi('Expenses', $money0($termExpenses), $noSalaries ? 'without salaries' : 'Net ' . $money0($fees['collected'] + $otherIncome - $termExpenses) . ($otherIncome > 0 ? ' with other income' : ''), 'credit-card', 'danger', 'expenses.php') ?>
        </div>
        <?php $phoneTerm = "$viewSession|$viewTerm" === "$currSession|$currTerm" ? 'this term' : 'in ' . $termLabel($viewSession, $viewTerm);
        echo ui_phone_home([
            ['Collected ' . $phoneTerm, $money0($fees['collected']), $collectedPct . '% of ' . $money0($fees['expected']), 'See fees', $invoicesUrl],
            ['Still owed', $money0($fees['outstanding']), dash_plural($owingCount, 'student'), 'See who owes', bursar_active() && !bursar_has('administration/debtors.php') ? $invoicesUrl : 'debtors.php'],
            ['Expenses', $money0($termExpenses), $noSalaries ? 'Without salaries' : 'Left over: ' . $money0($fees['collected'] + $otherIncome - $termExpenses), 'See expenses', 'expenses.php'],
        ], bursar_active() ? array_values(array_filter(bursar_quick(), fn($a) => $a[0] !== '')) : [
            ['invoices.php', 'credit-card', 'Fees'],
            ['../academics/admit_student.php', 'user-plus', 'Admit'],
            ['../messages/compose.php', 'send', 'Message'],
            ['../hr/index.php', 'users', 'Staff'],
        ]); ?>

        <?php if ($otherIncome > 0): ?>
          <section class="block mb-4" id="otherIncome"><div class="rows">
            <a href="other-income.php?<?= $h(http_build_query(['session' => $viewSession, 'term' => $viewTerm])) ?>">
              <i class="fe fe-trending-up text-success" aria-hidden="true"></i>
              <span class="row-main"><strong>Other income</strong>
                <small><?= $noSalaries ? 'Money besides school fees, not counted in Collected above' : $h('Net = collected ' . $money0($fees['collected']) . ' + other income ' . $money0($otherIncome) . ' − expenses ' . $money0($termExpenses)) ?></small></span>
              <span class="row-end"><strong class="text-nowrap"><?= $h($money0($otherIncome)) ?></strong></span>
              <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
            </a>
          </div></section>
        <?php endif; ?>
        <?php if ($earlierSum > 0): ?>
          <section class="block mb-4" id="earlierTerms"><div class="rows">
            <a href="owed.php?<?= $h(http_build_query(['t' => $pick])) ?>">
              <i class="fe fe-clock text-warning" aria-hidden="true"></i>
              <span class="row-main"><strong>Owed from earlier terms</strong>
                <small><?= $h(dash_plural(count($earlier), 'student')) ?>, not counted in Outstanding above</small></span>
              <span class="row-end"><strong class="text-nowrap"><?= $h($money0($earlierSum)) ?></strong></span>
              <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
            </a>
          </div></section>
        <?php endif; ?>

        <?php if (!bursar_active()): // a bursar sees the money part of this page ?>
        <!-- School -->
        <div class="stats is-4">
          <?php
          $unset = $studentTotal - $boys - $girls;
          $genderNote = $boys + $girls > 0
              ? number_format($boys) . ' boys · ' . number_format($girls) . ' girls' . ($unset > 0 ? ' · ' . number_format($unset) . ' not set' : '')
              : 'Active students';
          ?>
          <?= dash_kpi('Students', number_format($studentTotal), $genderNote, 'users', 'info', '../academics/students.php') ?>
          <?= dash_kpi('Staff', number_format($staffTotal), $staffMarked ? "$staffPresent of $staffMarked marked present today" : 'Attendance not marked today', 'briefcase', 'primary', '../hr/attendance.php') ?>
          <?= dash_kpi('Classes', number_format($classTotal), 'Active classes', 'layers', 'success', '../academics/classes.php') ?>
          <?= dash_kpi('Applications', number_format($pendingApplications), 'Waiting for review', 'file-plus', $pendingApplications ? 'warning' : 'success', '../academics/applications.php') ?>
        </div>
        <?php endif; ?>

        <div class="row">
          <!-- Needs attention -->
          <?= dash_attention(array_map(fn($a) => ['href' => '../' . $a['href']] + $a, $attention)) ?>
          <!-- Quick actions -->
          <?= dash_quick(bursar_active() ? bursar_quick() : [
              ['../academics/admit_student.php', 'user-plus', 'Admit student'],
              ['invoices.php', 'file-text', 'Invoices'],
              ['fees.php', 'layers', 'Fees'],
              ['expenses.php', 'credit-card', 'Expenses'],
              ['calendar.php', 'calendar', 'Calendar'],
              ['../academics/import-students.php', 'upload', 'Import students'],
              ['../academics/timetable.php', 'clock', 'Timetable'],
              empty($is_owner) ? ['', 'database', 'Backup', 'Only the main super admin account can open this.'] : ['../settings/backup.php', 'database', 'Backup'],
          ]) ?>
        </div>

        <div class="row">
          <div class="col-lg-8 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Fees and expenses by term</h2></header>
              <div class="block-body">
                <?php if ($trend['labels']): ?>
                  <div class="chart-box"><canvas id="trendChart"></canvas></div>
                <?php else: ?>
                  <p class="text-muted mb-0">No invoices yet.</p>
                <?php endif; ?>
              </div>
            </section>
          </div>
          <div class="col-lg-4 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Payment status <small class="text-muted"><?= $h($termLabel($viewSession, $viewTerm)) ?></small></h2></header>
              <div class="block-body">
                <?php if (array_sum($statusCount)): ?>
                  <div class="chart-box"><canvas id="statusChart"></canvas></div>
                <?php else: ?>
                  <p class="text-muted mb-0">No invoices for this term.</p>
                <?php endif; ?>
              </div>
            </section>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-7 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Fees by class <small class="text-muted"><?= $h($termLabel($viewSession, $viewTerm)) ?></small></h2></header>
              <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 no-stack">
                  <thead><tr><th>Class</th><th class="text-right d-none d-md-table-cell">Students</th><th class="text-right d-none d-md-table-cell">Expected</th><th class="text-right d-none d-md-table-cell">Collected</th><th style="width:22%">Paid</th><th class="text-right">Outstanding</th></tr></thead>
                  <tbody>
                    <?php if (!$byClass): ?>
                      <tr><td colspan="6" class="text-center text-muted py-3">No invoices for this term.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($byClass as $c): $pct = $c['expected'] > 0 ? (int) round($c['collected'] / $c['expected'] * 100) : 0; ?>
                      <tr>
                        <td><?= $h($c['class']) ?></td>
                        <td class="text-right d-none d-md-table-cell"><?= count($c['students']) ?></td>
                        <td class="text-right d-none d-md-table-cell" title="<?= $h($money($c['expected'])) ?>"><?= $h($moneyShort($c['expected'])) ?></td>
                        <td class="text-right d-none d-md-table-cell" title="<?= $h($money($c['collected'])) ?>"><?= $h($moneyShort($c['collected'])) ?></td>
                        <td class="align-middle"><div class="d-flex align-items-center">
                          <div class="progress progress-thin flex-fill mr-2"><div class="progress-bar <?= $pct >= 75 ? 'bg-success' : ($pct >= 40 ? 'bg-warning' : 'bg-danger') ?>" style="width: <?= min(100, $pct) ?>%"></div></div>
                          <small class="text-muted"><?= $pct ?>%</small></div></td>
                        <td class="text-right" title="<?= $h($money($c['outstanding'])) ?>"><?= $h($moneyShort($c['outstanding'])) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </section>
          </div>
          <div class="col-lg-5 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Largest balances <small class="text-muted">all terms</small></h2><a href="<?= $h($invoicesUrl) ?>">All invoices</a></header>
              <div class="list-group list-group-flush">
                <?php if (!$topOwing): ?>
                  <div class="list-group-item text-muted text-center py-3">Nobody owes anything.</div>
                <?php endif; ?>
                <?php foreach ($topOwing as $sid => $s):
                    echo dash_row($s['student'], $s['class'] . ($s['status'] === 1 ? '' : ' · Left'), '<strong>' . $h($money($s['total'])) . '</strong><i class="fe fe-chevron-right text-muted ml-2" aria-hidden="true"></i>',
                        $s['admission_no'] !== '' ? '../academics/student.php?admission_no=' . rawurlencode($s['admission_no']) . '#studentFees' : '');
                endforeach; ?>
              </div>
            </section>
          </div>
        </div>

        <?php if (!bursar_active()): ?>
        <div class="row">
          <div class="col-lg-5 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Coming up</h2><a href="calendar.php">Calendar</a></header>
              <div class="list-group list-group-flush">
                <?php if (!$events): ?>
                  <div class="list-group-item text-muted text-center py-3">Nothing on the calendar for the next 30 days.</div>
                <?php endif; ?>
                <?php foreach ($events as $ev):
                    $start = strtotime((string) $ev['start_date']);
                    $end = $ev['end_date'] ? strtotime((string) $ev['end_date']) : $start; ?>
                  <div class="list-group-item d-flex align-items-center">
                    <span class="datebox mr-3"><small><?= date('M', $start) ?></small><b><?= date('j', $start) ?></b></span>
                    <div style="min-width:0">
                      <div class="text-truncate"><?= $h($ev['title']) ?></div>
                      <small class="text-muted"><?= $h(ucfirst((string) $ev['event_type'])) ?><?= $end > $start ? ' · until ' . date('j M', $end) : '' ?></small>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
          <div class="col-lg-7 mb-4">
            <section class="block h-100">
              <header class="block-head"><h2>Recent activity</h2><a href="../settings/activity-log.php">Activity log</a></header>
              <div class="list-group list-group-flush">
                <?php if (!$activity): ?>
                  <div class="list-group-item text-muted text-center py-3">No activity recorded yet.</div>
                <?php endif; ?>
                <?php foreach ($activity as $ac): ?>
                  <div class="list-group-item d-flex align-items-center">
                    <span class="fe fe-<?= $ac['action'] === 'Sign-in failed' ? 'x-circle text-danger' : ($ac['action'] === 'Signed in' ? 'log-in text-success' : 'edit-3 text-muted') ?> mr-3" aria-hidden="true"></span>
                    <div class="mr-auto" style="min-width:0">
                      <div><?= $h($ac['user_name'] ?: 'Someone') ?> <span class="text-muted">&middot; <?= $h($ac['words']) ?><?= $ac['times'] > 1 ? ', ' . (int) $ac['times'] . ' times' : '' ?></span></div>
                      <small class="text-muted"><?= $h(ucfirst((string) $ac['portal'])) ?></small>
                    </div>
                    <small class="text-muted ml-2 text-nowrap"><?= $h(date('j M, H:i', strtotime((string) $ac['created_at']))) ?></small>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</main>
<?php
$chartData = json_encode([
    'trend' => $trend,
    'status' => ['labels' => array_keys($statusCount), 'values' => array_values($statusCount)],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

$extraScripts = dash_chart_js() . '<script>(function () { var d = ' . $chartData . ', c = window.chartColors, s = window.base;'
    // Expected is the quiet backdrop, collected the main colour, expenses the second one
    . "DashChart.bar('trendChart', d.trend.labels, [{label:'Expected', data:d.trend.expected, backgroundColor:extend.primaryColorLight},{label:'Collected', data:d.trend.collected, backgroundColor:c[0]},{label:'Expenses', data:d.trend.expenses, backgroundColor:c[1]}].concat(d.trend.other ? [{label:'Other income', data:d.trend.other, backgroundColor:s.successColor}] : []), {money:true});"
    . "DashChart.doughnut('statusChart', d.status.labels, d.status.values, [s.successColor, s.warningColor, s.dangerColor, s.infoColor]);"
    . '})();</script>';

require_once __DIR__ . '/../includes/foot.php';
