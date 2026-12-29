<?php
// HR > Payroll: prepare a month's payslips from each staff member's salary
// structure (with pension, NHF, PAYE, penalties, loans and unpaid absence as
// set up), check them, mark them paid, and download the bank, pension and
// PAYE schedules.
declare(strict_types=1);

$pageTitle  = 'Payroll';
$activePage = 'payroll';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
$money = fn($v) => '₦' . number_format((float) $v, 2);
$figure = fn($v) => preg_replace('/\.00$/', '', $money($v)); // tiles: kobo only when there is some
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$month = (string) ($_GET['m'] ?? $_POST['m'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}
$first = $month . '-01';
$monthName = date('F Y', strtotime($first));
// The filters of the list (search, department, unpaid) are kept in the address, also after a button was pressed.
$filterOf = static function (array $from): array {
    $q = is_string($from['q'] ?? null) ? mb_substr(trim($from['q']), 0, 60) : '';
    return array_filter(['q' => $q, 'dept' => (string) max(0, (int) ($from['dept'] ?? 0)), 'show' => in_array($from['show'] ?? '', ['unpaid', 'paid'], true) ? $from['show'] : '']);
};
$list = $filterOf($_SERVER['REQUEST_METHOD'] === 'POST' ? (array) ($_POST['list'] ?? []) : $_GET);

// ---------------------------------------------------------------- Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        $dept = (int) ($_POST['department'] ?? 0) ?: null;
        // Salaries in School Expenses (includes/payroll-expenses.php). The payslips are saved first; a problem here never undoes them.
        $toExpenses = static function (array $o) use ($pdo, $month, $monthName, $user_id, $full_name, $curr_session, $term): array {
            $seen = array_filter(array_map('intval', explode(',', is_string($_POST['seen'] ?? null) ? $_POST['seen'] : '')));
            try {
                $r = pe_sync($pdo, $month, $o + ['basis' => hr_settings($pdo)['payroll_cost'], 'seen' => $seen, 'shown' => is_string($_POST['shown'] ?? null) ? $_POST['shown'] : '',
                    'by' => (int) $user_id, 'session' => (string) $curr_session, 'term' => (int) $term]);
            } catch (Throwable $e) {
                error_log('payroll to expenses: ' . $e->getMessage());
                return ['warning', ' School Expenses could not be changed. Use the button on this page to try again.'];
            }
            if ($r['log'] !== '') {
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Salaries in School Expenses', 'hr/payroll.php', $r['log']);
            }
            if ($r['similar']) {
                return ['warning', " Nothing was added to School Expenses: someone has just written the salaries of $monthName there. Look below."];
            }
            return $r['kept'] ? ['warning', rtrim(' ' . $r['text']) . ' A line in School Expenses was changed by hand, so it was left as it is. Look below.'] : ['success', $r['text'] !== '' ? ' ' . $r['text'] : ''];
        };
        try {
            if ($action === 'generate') {
                $r = hr_generate($pdo, $month, $dept, ($_POST['recalculate'] ?? '') === '1');
                $msg = $r['created'] ? 'Prepared ' . dash_plural($r['created'], 'payslip') . " for $monthName." : "No new payslips were needed for $monthName.";
                if ($r['zero']) {
                    $msg .= ' No salary set for: ' . implode(', ', array_slice($r['zero'], 0, 8)) . (count($r['zero']) > 8 ? '…' : '') . ' (set it in Salary Structure).';
                }
                $flash = ['type' => $r['zero'] ? 'warning' : 'success', 'message' => $msg];
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payroll prepared', 'hr/payroll.php', "$month: {$r['created']} payslips");
            } elseif ($action === 'discard') {
                $pdo->beginTransaction();
                $n = hr_discard_pending($pdo, $month, $dept);
                $pdo->commit();
                $flash = ['type' => 'success', 'message' => 'Removed ' . dash_plural($n, 'unpaid payslip') . " for $monthName. Paid payslips were kept."];
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payroll discarded', 'hr/payroll.php', "$month: $n payslips");
            } elseif ($action === 'pay') {
                $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
                $date = (string) ($_POST['paid_on'] ?? date('Y-m-d'));
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dm) || !checkdate((int) $dm[2], (int) $dm[3], (int) $dm[1])) {
                    $date = date('Y-m-d');
                }
                $method = in_array($_POST['method'] ?? '', ['bank_transfer', 'cash', 'cheque'], true) ? (string) $_POST['method'] : 'bank_transfer';
                $ref = mb_substr(trim((string) ($_POST['reference'] ?? '')), 0, 100);
                if ($date > date('Y-m-d')) {
                    $flash = ['type' => 'danger', 'message' => 'The date paid cannot be after today. Nothing was changed.'];
                } else {
                    $n = hr_mark_paid($pdo, $ids, $date, $method, $ref);
                    $flash = $n ? ['type' => 'success', 'message' => 'Marked ' . dash_plural($n, 'payslip') . ' as paid.']
                                : ['type' => 'warning', 'message' => 'Tick the staff you have paid first.'];
                    if ($n) {
                        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payroll paid', 'hr/payroll.php', "$month: $n payslips ref=$ref");
                        $want = ($_POST['expenses'] ?? '') === '1';
                        // The next month starts with the same answer; not when salaries typed by hand, or a line deleted by hand, had turned the tick off.
                        if (($_POST['remember'] ?? '') === '1' && !demo_active() && hr_settings($pdo)['payroll_to_expenses'] !== ($want ? '1' : '0')) {
                            hr_settings_save($pdo, ['payroll_to_expenses' => $want ? '1' : '0']);
                        }
                        if ($want) {
                            [$tone, $more] = $toExpenses(['add' => ($_POST['expenses_do'] ?? '') === 'add']);
                            $flash = ['type' => $tone, 'message' => $flash['message'] . $more];
                        }
                    }
                }
            } elseif ($action === 'expenses') { // the button of the School Expenses box
                [$tone, $more] = $toExpenses(['add' => ($_POST['expenses_do'] ?? '') === 'add']);
                $flash = ['type' => $tone, 'message' => trim($more) !== '' ? trim($more) : 'School Expenses already agrees with Payroll. Nothing was changed.'];
            } elseif ($action === 'unpay') {
                $undone = hr_unmark_paid($pdo, (int) ($_POST['id'] ?? 0));
                $flash = $undone ? ['type' => 'success', 'message' => 'The payment of ' . $undone['name'] . ' was undone. The payslip is unpaid again, and they were told.']
                                 : ['type' => 'warning', 'message' => 'That payslip is not marked as paid.'];
                if ($undone) {
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payment undone', 'hr/payroll.php',
                        date('F Y', strtotime((string) $undone['month'])) . ": {$undone['name']}, " . $money($undone['net_salary']) . ', was paid on ' . date('j M Y', strtotime((string) ($undone['payment_date'] ?: 'today'))));
                    if (($_POST['expenses'] ?? '') === '1' && substr((string) $undone['month'], 0, 7) === $month) {
                        [$tone, $more] = $toExpenses([]);
                        $flash = ['type' => $tone, 'message' => $flash['message'] . $more];
                    }
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('payroll action: ' . $e->getMessage());
            $flash = ['type' => 'danger', 'message' => 'Something went wrong. Nothing was changed. Please try again.'];
        }
    }
    $_SESSION['payroll_flash'] = $flash;
    header('Location: payroll.php?' . http_build_query(['m' => $month] + $list));
    exit;
}
$flash = $_SESSION['payroll_flash'] ?? null;
unset($_SESSION['payroll_flash']);

// ---------------------------------------------------------------- Data
$rows = dash_rows($pdo,
    "SELECT p.*, CONCAT(s.first_name, ' ', s.last_name) AS name, s.status AS staff_status, d.id AS department_id, d.department, " . pe_cost_sql('full') . " AS cost,
            (s.account_number IS NULL OR s.account_number = '' OR s.bank_name IS NULL OR s.bank_name = '') AS no_bank
       FROM payroll p JOIN staffs s ON s.id = p.staff_id
       LEFT JOIN designations ds ON ds.id = s.designation_id
       LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
      WHERE p.month = ? ORDER BY s.first_name, s.last_name", [$first]);
$tot = ['gross' => 0.0, 'ded' => 0.0, 'net' => 0.0, 'employer' => 0.0, 'paid' => 0, 'pending' => 0, 'net_pending' => 0.0];
foreach ($rows as $r) {
    $tot['gross'] += (float) $r['basic_salary'] + (float) $r['total_allowances'];
    $tot['ded'] += (float) $r['total_deductions'];
    $tot['net'] += (float) $r['net_salary'];
    $tot['employer'] += (float) $r['employer_pension'];
    if ($r['status'] === 'paid') {
        $tot['paid']++;
    } else {
        $tot['pending']++;
        $tot['net_pending'] += (float) $r['net_salary'];
    }
}
$activeStaff = dash_int($pdo, 'SELECT COUNT(*) FROM staffs WHERE status = 1');
$withoutSlip = dash_int($pdo, 'SELECT COUNT(*) FROM staffs s WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM payroll p WHERE p.staff_id = s.id AND p.month = ?)', [$first]);
$goneSlips = count(array_filter($rows, fn($r) => (int) $r['staff_status'] !== 1)); // payslips of staff who have left since
$noBank = count(array_filter($rows, fn($r) => (int) $r['no_bank'] === 1));
$departments = dash_rows($pdo, 'SELECT id, department FROM departments ORDER BY department');
// School Expenses: what is there for this month, and what Payroll says it should be.
$settings = hr_settings($pdo);
$lines = pe_lines($pdo, $month);
$linked = $lines['salary'] || $lines['pension'];
$basis = $linked && $lines['basis'] !== '' ? $lines['basis'] : $settings['payroll_cost'];
$paid = $tot['paid'] ? pe_totals($pdo, $month, $basis) : ['n' => 0, 'salary' => 0.0, 'pension' => 0.0, 'last' => ''];
$similar = [];
if (!$lines['salary'] && $rows) {
    try {
        $similar = pe_similar($pdo, $month);
    } catch (Throwable $e) {
        error_log('payroll similar: ' . $e->getMessage());
    }
}
$byHand = array_filter([$lines['salary'], $lines['pension']], static fn($l) => $l && $l['by_hand']);
$agrees = true;
foreach (['salary', 'pension'] as $k) {
    if ($linked && !in_array($k, $lines['out'], true) && abs(($lines[$k]['amount'] ?? 0) - $paid[$k]) > 0.004) {
        $agrees = false;
    }
}
$departmentsHere = [];
foreach ($rows as $r) {
    if ($r['department_id'] !== null) {
        $departmentsHere[(int) $r['department_id']] = (string) $r['department'];
    }
}
asort($departmentsHere);
$history = dash_rows($pdo,
    "SELECT DATE_FORMAT(month, '%Y-%m') AS ym, COUNT(*) AS n, SUM(status = 'paid') AS paid, SUM(net_salary) AS net
       FROM payroll GROUP BY ym ORDER BY ym DESC LIMIT 12");
$statutory = array_filter([
    $settings['pension_on'] === '1' ? 'Pension' : null,
    $settings['nhf_on'] === '1' ? 'NHF' : null,
    $settings['paye_on'] === '1' ? 'PAYE' : null,
    $settings['penalties_to_payroll'] === '1' ? 'penalties' : null,
    $settings['absence_deduction_on'] === '1' ? 'unpaid absence' : null,
    (float) ($settings['late_fine'] ?? 0) > 0 ? 'late arrivals' : null,
]);

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$prev = date('Y-m', strtotime("$first -1 month"));
$next = date('Y-m', strtotime("$first +1 month"));
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="phead">
          <div>
            <h1 class="page-title">Payroll</h1>
            <p>Deducting: <?= $statutory ? $h(implode(', ', $statutory)) . ', recurring deductions and loans' : 'recurring deductions and loans only' ?> ·
              <a href="payroll-settings.php">HR settings</a></p>
          </div>
          <form method="get" class="month-pick">
            <a class="btn btn-light" href="?m=<?= $h($prev) ?>" aria-label="Previous month"><span class="fe fe-chevron-left"></span></a>
            <input type="month" name="m" value="<?= $h($month) ?>" class="form-control" onchange="this.form.submit()" aria-label="Month">
            <a class="btn btn-light" href="?m=<?= $h($next) ?>" aria-label="Next month"><span class="fe fe-chevron-right"></span></a>
          </form>
        </div>

        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

        <div class="stats is-4">
          <?= dash_kpi('Payslips · ' . $monthName, (count($rows) - $goneSlips) . ' of ' . $activeStaff, ($withoutSlip ? dash_plural($withoutSlip, 'active staff member') . ' without one' : 'All active staff included')
              . ($goneSlips ? ', and ' . $goneSlips . ' for staff who left' : ''), 'file-text', 'primary', '', $activeStaff ? round((count($rows) - $goneSlips) / $activeStaff * 100) : null) ?>
          <?= dash_kpi('Gross pay', $figure($tot['gross']), 'Deductions ' . $figure($tot['ded']), 'trending-up', 'info') ?>
          <?= dash_kpi('Net pay', $figure($tot['net']), $tot['employer'] > 0 ? 'Employer pension ' . $figure($tot['employer']) : 'To be paid to staff', 'dollar-sign', 'success') ?>
          <?= dash_kpi('Still to pay', $figure($tot['net_pending']), $tot['paid'] . ' of ' . count($rows) . ' paid', 'clock', $tot['pending'] ? 'warning' : 'success', '', count($rows) ? round($tot['paid'] / count($rows) * 100) : null) ?>
        </div>

        <div class="page-tools">
          <?php if ($tot['pending']): ?>
            <button type="button" class="btn btn-primary" id="payBtn"><span class="fe fe-check mr-1"></span>Mark selected paid</button>
          <?php else: ?>
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#generateModal"><span class="fe fe-play mr-1"></span><?= $rows ? 'Prepare / recalculate' : 'Prepare payslips' ?></button>
          <?php endif; ?>
          <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">More</button>
            <div class="dropdown-menu dropdown-menu-right">
              <?php if ($tot['pending']): ?>
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#generateModal">Prepare / recalculate payslips</button>
              <?php endif; ?>
              <a class="dropdown-item" href="salary-structure.php">Salary structure</a>
              <a class="dropdown-item" href="loans.php">Loans &amp; advances</a>
              <?php if ($rows): ?>
                <div class="dropdown-divider"></div>
                <h6 class="dropdown-header">Downloads</h6>
                <a class="dropdown-item" href="payroll-export.php?type=bank&pending=1&month=<?= $h($month) ?>">Bank transfer schedule (unpaid)</a>
                <a class="dropdown-item" href="payroll-export.php?type=bank&month=<?= $h($month) ?>">Bank transfer schedule (all)</a>
                <a class="dropdown-item" href="payroll-export.php?type=bank&pending=1&file=csv&month=<?= $h($month) ?>">File for the bank's website, unpaid (CSV)</a>
                <a class="dropdown-item" href="payroll-export.php?type=bank&file=csv&month=<?= $h($month) ?>">File for the bank's website, all (CSV)</a>
                <a class="dropdown-item" href="payroll-export.php?type=pension&month=<?= $h($month) ?>">Pension schedule</a>
                <a class="dropdown-item" href="payroll-export.php?type=paye&month=<?= $h($month) ?>">PAYE schedule</a>
                <a class="dropdown-item" href="payroll-export.php?type=register&month=<?= $h($month) ?>">Payroll register</a>
              <?php endif; ?>
              <?php if ($tot['pending']): ?>
                <div class="dropdown-divider"></div>
                <form method="post" onsubmit="return confirm('Remove all unpaid payslips for <?= $h($monthName) ?>? Paid payslips are kept, and penalties and loan instalments go back to waiting.');">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="discard"><input type="hidden" name="m" value="<?= $h($month) ?>">
                  <button class="dropdown-item text-danger">Discard unpaid payslips</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php if ($noBank): ?>
          <div class="alert alert-warning"><?= dash_plural($noBank, 'staff member') ?> on this payroll <?= $noBank === 1 ? 'has' : 'have' ?> no bank details, so the bank schedule will be incomplete. Add them in <a href="staffs.php" class="alert-link">Staff directory</a>.</div>
        <?php endif; ?>

        <?php
        $two = static fn(array $a): string => implode(' and ', array_filter([$a['salary'] > 0 ? 'salaries ' . $figure($a['salary']) : '', $a['pension'] > 0 ? 'employer pension ' . $figure($a['pension']) : '']));
        $there = ['salary' => (float) ($lines['salary']['amount'] ?? 0), 'pension' => (float) ($lines['pension']['amount'] ?? 0)];
        $someLine = $lines['salary'] ?? $lines['pension'];
        $expensesUrl = '../administration/expenses.php' . ($someLine ? '?' . http_build_query(['session' => $someLine['session'], 'term' => $someLine['term']]) : '');
        $similarWords = implode(', ', array_map(static fn($l) => '"' . $l['description'] . '" ' . $figure($l['amount']) . ' on ' . date('j M Y', strtotime($l['date'])), array_slice($similar, 0, 4))) . (count($similar) > 4 ? ' and ' . (count($similar) - 4) . ' more' : '');
        $wordsOut = implode(' and ', array_map(static fn($k) => $k === 'salary' ? 'salaries' : 'employer pension', array_filter($lines['out'], static fn($k) => $paid[$k] > 0)));
        $expenseFields = '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="m" value="' . $h($month) . '"><input type="hidden" name="seen" value="' . implode(',', array_keys($similar)) . '"><input type="hidden" name="shown" value="' . $h(pe_shown($lines)) . '">';
        foreach (['q', 'dept', 'show'] as $k) {
            $expenseFields .= '<input type="hidden" name="list[' . $k . ']" value="' . $h($list[$k] ?? '') . '" class="js-list-' . $k . '">';
        }
        $expenseButton = static fn(string $do, string $label, string $ask, string $class = 'btn-secondary'): string => '<form method="post" class="mb-0"' . ($ask !== '' ? ' onsubmit="return confirm(this.dataset.ask)" data-ask="' . $h($ask) . '"' : '') . '>'
            . $expenseFields . '<input type="hidden" name="action" value="expenses"><input type="hidden" name="expenses_do" value="' . $do . '"><button class="btn ' . $class . '">' . $h($label) . '</button></form>';
        if ($linked || $paid['n']): ?>
          <style>@media (max-width: 767.98px) { #expensesBox .rows > div { flex-wrap: wrap } #expensesBox .row-main { flex: 1 1 60% } #expensesBox .btn, #expensesBox form { flex: 1 1 100%; width: 100% } }</style>
          <section class="block mb-4" id="expensesBox"><div class="rows"><div>
            <?php if ($linked && $agrees): ?>
              <span class="row-ico is-ok"><i class="fe fe-check" aria-hidden="true"></i></span>
              <span class="row-main"><strong>In School Expenses</strong><small class="d-block text-muted"><?= $h(ucfirst($two($there))) ?>.<?= $wordsOut !== '' ? ' The ' . $h($wordsOut) . ' line was taken out there.' : '' ?></small></span>
              <?= $wordsOut !== '' ? $expenseButton('add', 'Put it back', $similar && in_array('salary', $lines['out'], true) ? "School Expenses already has $similarWords. If that is the same money it will be counted twice. Add all the same?" : '') : '' ?>
              <a class="btn btn-secondary" href="<?= $h($expensesUrl) ?>">Open</a>
            <?php elseif ($linked): ?>
              <span class="row-ico is-warn"><i class="fe fe-alert-circle" aria-hidden="true"></i></span>
              <span class="row-main"><strong>School Expenses does not agree with Payroll</strong><small class="d-block text-muted">There: <?= $h($two($there) ?: 'nothing') ?>. Paid here: <?= $h($two($paid) ?: 'nothing') ?>.<?= $byHand ? ' Someone changed the amount in School Expenses by hand.' : '' ?></small></span>
              <?= $expenseButton('update', 'Correct School Expenses', $paid['n'] === 0 ? 'Nobody is marked paid for ' . $monthName . '. The lines are taken out of School Expenses. Go on?' : ($byHand ? 'The amount typed by hand is replaced by the amount from Payroll. Go on?' : ''), 'btn-primary') ?>
            <?php elseif ($similar): ?>
              <span class="row-ico"><i class="fe fe-info" aria-hidden="true"></i></span>
              <span class="row-main"><strong>Salaries of <?= $h($monthName) ?> are already in School Expenses</strong><small class="d-block text-muted"><?= $h($similarWords) ?>. So Payroll adds nothing.</small></span>
              <?= $expenseButton('add', 'Add all the same', 'School Expenses already has ' . $similarWords . '. If that is the same money it will be counted twice. Add ' . $two($paid) . ' all the same?') ?>
            <?php else: ?>
              <span class="row-ico"><i class="fe fe-credit-card" aria-hidden="true"></i></span>
              <span class="row-main"><strong>Not in School Expenses</strong><small class="d-block text-muted">Paid for <?= $h($monthName) ?>: <?= $h($two($paid)) ?>.</small></span>
              <?= $expenseButton('add', 'Add to School Expenses', '') ?>
            <?php endif; ?>
          </div></div></section>
        <?php endif; ?>

        <?php if ($rows): ?>
          <div class="filters mb-3" id="payFilters">
            <div class="form-group"><label for="payFind">Search</label><input type="search" class="form-control" id="payFind" value="<?= $h($list['q'] ?? '') ?>" maxlength="60" autocomplete="off" placeholder="Name of staff"></div>
            <div class="form-group"><label for="payDept">Department</label><select class="custom-select" id="payDept"><option value="">All departments</option><?php foreach ($departmentsHere as $id => $d): ?><option value="<?= $id ?>" <?= (string) $id === ($list['dept'] ?? '') ? 'selected' : '' ?>><?= $h($d) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="payShow">Show</label><select class="custom-select" id="payShow"><?php foreach (['' => 'Paid and unpaid', 'unpaid' => 'Unpaid only', 'paid' => 'Paid only'] as $k => $t): ?><option value="<?= $k ?>" <?= $k === ($list['show'] ?? '') ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
            <span class="filters-end small text-muted" id="payShown" role="status"></span>
            <?php if ($tot['pending']): // on a phone the list has no head, so no box to tick everyone ?><button type="button" class="btn btn-secondary d-md-none" id="payAll">Tick all unpaid in the list</button><?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <?php if (!$rows): ?>
              <div class="text-center text-muted py-5">
                <span class="fe fe-file-text fe-32 d-block mb-2"></span>
                No payslips for <?= $h($monthName) ?> yet. Set salaries in <a href="salary-structure.php">Salary structure</a>, then press <strong>Prepare payslips</strong>.
              </div>
            <?php else: ?>
              <form method="post" id="payForm">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="pay"><input type="hidden" name="m" value="<?= $h($month) ?>">
                <input type="hidden" name="paid_on" id="f_paid_on"><input type="hidden" name="method" id="f_method"><input type="hidden" name="reference" id="f_reference">
                <input type="hidden" name="expenses" id="f_expenses"><input type="hidden" name="expenses_do" value="<?= $linked ? 'update' : 'add' ?>"><input type="hidden" name="remember" value="<?= $linked || $similar || $lines['out'] ? '' : '1' ?>">
                <?= str_replace(['<input type="hidden" name="csrf_token" value="' . $h($csrf) . '">', '<input type="hidden" name="m" value="' . $h($month) . '">'], '', $expenseFields) ?>
                <style>.pay-tick { margin: 0 } @media (max-width: 767.98px) { .pay-tick { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; min-height: 44px } .pay-tick input { width: 18px; height: 18px } }</style>
                <div class="table-responsive">
                  <table class="table table-hover table-sm mb-0" id="payrollTable">
                    <thead>
                      <tr>
                        <th style="width:30px"><input type="checkbox" id="checkAll" aria-label="Tick everyone unpaid in this list"></th>
                        <th>Staff</th><th>Department</th>
                        <th class="text-right">Gross</th><th class="text-right">Deductions</th><th class="text-right">Net pay</th>
                        <th>Status</th><th class="text-right">Payslip</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($rows as $r): $gross = (float) $r['basic_salary'] + (float) $r['total_allowances']; ?>
                        <tr data-who="<?= $h($r['name']) ?>" data-name="<?= $h(mb_strtolower((string) $r['name'])) ?>" data-dept="<?= (int) $r['department_id'] ?>" data-state="<?= $r['status'] === 'paid' ? 'paid' : 'unpaid' ?>" data-net="<?= $h($r['net_salary']) ?>" data-cost="<?= $h($basis === 'net' ? $r['net_salary'] : $r['cost']) ?>" data-pension="<?= $h($r['employer_pension']) ?>">
                          <td><?php if ($r['status'] === 'pending'): ?><label class="pay-tick"><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" class="pick" aria-label="Tick <?= $h($r['name']) ?>"></label><?php endif; ?></td>
                          <td><?= $h($r['name']) ?><?php if ((int) $r['no_bank']): ?> <span class="fe fe-alert-triangle text-warning" title="No bank details"></span><?php endif; ?><?php if ((int) $r['staff_status'] !== 1): ?> <span class="badge badge-secondary">Has left</span><?php endif; ?>
                            <?php if ($r['notes']): ?><div class="small text-muted"><?= $h($r['notes']) ?></div><?php endif; ?></td>
                          <td><?= $h($r['department'] ?? '') ?></td>
                          <td class="text-right"><?= $h($money($gross)) ?></td>
                          <td class="text-right"><?= $h($money($r['total_deductions'])) ?></td>
                          <td class="text-right"><strong><?= $h($money($r['net_salary'])) ?></strong></td>
                          <td><?= $r['status'] === 'paid'
                              ? '<span class="badge badge-pill badge-success">Paid</span><div class="small text-muted">' . $h($r['payment_date'] ? date('j M', strtotime((string) $r['payment_date'])) : '') . '</div>'
                              : '<span class="badge badge-pill badge-warning">Unpaid</span>' ?></td>
                          <td class="text-right text-nowrap"><?php if ($r['status'] === 'paid'): ?><button type="button" class="btn btn-sm btn-outline-secondary js-unpay" data-id="<?= (int) $r['id'] ?>" data-name="<?= $h($r['name']) ?>">Undo payment</button> <?php endif; ?><a class="btn btn-sm btn-outline-primary" href="view-payslip.php?id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">View</a></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                  <p class="text-center text-muted py-4 mb-0" id="payNone" hidden>Nobody matches. <button type="button" class="btn btn-link p-0 align-baseline" id="payClear">Show everyone</button></p>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($history): ?>
          <div class="row">
            <?= dash_card_open('Past months', 'col-lg-8') ?>
              <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                  <thead><tr><th>Month</th><th class="text-right">Payslips</th><th class="text-right">Paid</th><th class="text-right">Net pay</th></tr></thead>
                  <tbody>
                    <?php foreach ($history as $hr): ?>
                      <tr<?= $hr['ym'] === $month ? ' class="table-active"' : '' ?>>
                        <td><a href="?m=<?= $h($hr['ym']) ?>"><?= $h(date('F Y', strtotime($hr['ym'] . '-01'))) ?></a></td>
                        <td class="text-right"><?= (int) $hr['n'] ?></td>
                        <td class="text-right"><?= (int) $hr['paid'] === (int) $hr['n'] ? '<span class="text-success">All</span>' : (int) $hr['paid'] ?></td>
                        <td class="text-right"><?= $h($money($hr['net'])) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?= dash_card_close() ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="modal fade" id="generateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="generate"><input type="hidden" name="m" value="<?= $h($month) ?>">
        <div class="modal-header"><h5 class="modal-title">Prepare payslips · <?= $h($monthName) ?></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button></div>
        <div class="modal-body">
          <p class="small text-muted">Works out each active staff member's pay from their salary structure. Staff who already have a payslip this month are skipped.</p>
          <div class="form-group">
            <label for="g_dept">Department</label>
            <select class="custom-select" id="g_dept" name="department">
              <option value="">All departments</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= $h($d['department']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="g_recalc" name="recalculate" value="1" <?= $tot['pending'] ? 'checked' : '' ?>>
            <label class="custom-control-label" for="g_recalc">Recalculate unpaid payslips (use after changing salaries, penalties or settings). Paid payslips never change.</label>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Prepare</button></div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="payModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Mark as paid</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button></div>
        <div class="modal-body">
          <p id="payCount" class="mb-3"></p>
          <div class="form-group"><label for="p_date">Date paid</label><input type="date" class="form-control" id="p_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
          <div class="form-group"><label for="p_method">Method</label>
            <select class="custom-select" id="p_method"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
          <div class="form-group mb-0"><label for="p_ref">Reference (optional)</label><input type="text" class="form-control" id="p_ref" maxlength="100" placeholder="e.g. bank batch number"></div>
          <div class="border-top mt-3 pt-3" id="payExpenses" data-salary="<?= $paid['salary'] ?>" data-pension="<?= $paid['pension'] ?>" data-linked="<?= $linked ? '1' : '' ?>" data-was="<?= $h($two($there)) ?>" data-out="<?= $h(implode(',', $lines['out'])) ?>">
            <?php if ($similar && !$linked): ?><div class="alert alert-warning">School Expenses already has <?= $h($similarWords) ?>. Tick this only if that is something else, or the money is counted twice.</div><?php endif; ?>
            <?php if ($byHand): ?><div class="alert alert-warning">Someone changed the amount in School Expenses by hand. Tick this only if the amount from Payroll should replace it.</div><?php endif; ?>
            <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="p_expenses" <?= ($linked && !$byHand) || (!$linked && !$similar && !$lines['out'] && $settings['payroll_to_expenses'] === '1') ? 'checked' : '' ?>>
              <label class="custom-control-label" for="p_expenses"><?= $linked ? 'Also bring School Expenses up to date' : 'Also add to School Expenses' ?></label></div>
            <p class="small text-muted mb-0 mt-1" id="payExpensesText"></p>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="button" class="btn btn-success" id="payConfirm">Mark paid</button></div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="unpayModal" tabindex="-1" role="dialog" aria-labelledby="unpayTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content"><?= $expenseFields ?><input type="hidden" name="action" value="unpay"><input type="hidden" name="id" id="unpayId">
        <div class="modal-header"><h5 class="modal-title" id="unpayTitle">Undo payment?</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button></div>
        <div class="modal-body">
          <p>The payslip of <strong id="unpayName"></strong> becomes unpaid again and they are told. Do this only when it was marked by mistake.</p>
          <?php if ($linked): ?>
            <?php if ($byHand): ?><div class="alert alert-warning">Someone changed the amount in School Expenses by hand. Tick this only if the amount from Payroll should replace it.</div><?php endif; ?>
            <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="u_expenses" name="expenses" value="1" <?= $byHand ? '' : 'checked' ?>><label class="custom-control-label" for="u_expenses">Also take it off in School Expenses</label></div>
            <p class="small text-muted mb-0 mt-1" id="unpayText"></p>
          <?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-danger">Undo payment</button></div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  // Search and filters: rows are only hidden, a tick stays. The address keeps them, so they are still there after a button.
  var find = document.getElementById('payFind'), dept = document.getElementById('payDept'), show = document.getElementById('payShow'), rows = $('#payrollTable tbody tr').toArray();
  function shown(tr) { return !tr.hidden; }
  function money(v) { return '₦' + v.toLocaleString('en-NG', { minimumFractionDigits: Math.abs(v - Math.round(v)) > 0.004 ? 2 : 0, maximumFractionDigits: 2 }); }
  function both(salary, pension) { return [salary > 0.004 ? 'salaries ' + money(salary) : '', pension > 0.004 ? 'employer pension ' + money(pension) : ''].filter(Boolean).join(' and '); }
  function filter() {
    if (!find) return;
    var words = find.value.trim().toLowerCase().split(/\s+/), n = 0;
    rows.forEach(function (tr) {
      var ok = words.every(function (w) { return tr.dataset.name.indexOf(w) >= 0; }) && (!dept.value || tr.dataset.dept === dept.value) && (!show.value || tr.dataset.state === show.value);
      tr.hidden = !ok; tr.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    var on = find.value.trim() || dept.value || show.value;
    document.getElementById('payShown').textContent = on ? n + ' of ' + rows.length + ' shown' : '';
    document.getElementById('payNone').hidden = n > 0;
    document.getElementById('payrollTable').hidden = !n;
    $('.js-list-q').val(find.value.trim()); $('.js-list-dept').val(dept.value); $('.js-list-show').val(show.value);
    var u = new URL(location.href);
    [['q', find.value.trim()], ['dept', dept.value], ['show', show.value]].forEach(function (p) { if (p[1]) u.searchParams.set(p[0], p[1]); else u.searchParams.delete(p[0]); });
    if (u.href !== location.href) history.replaceState(history.state, '', u.href);
    ticks();
  }
  function open() { return rows.filter(shown).map(function (tr) { return tr.querySelector('.pick'); }).filter(Boolean); }
  function ticks() {
    var all = document.getElementById('checkAll'), list = open(), n = list.filter(function (b) { return b.checked; }).length;
    if (all) { all.checked = n > 0 && n === list.length; all.indeterminate = n > 0 && n < list.length; all.disabled = !list.length; }
    $('#payAll').prop('disabled', !list.length).text(n > 0 && n === list.length ? 'Untick all' : 'Tick all unpaid in the list');
  }
  $(find).on('input search', filter); $(dept).add(show).on('change', filter);
  $(find).on('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  $('#payClear').on('click', function () { find.value = dept.value = show.value = ''; filter(); find.focus(); });
  $('#checkAll').on('change', function () { var on = this.checked; open().forEach(function (b) { b.checked = on; }); ticks(); });
  $('#payAll').on('click', function () { var list = open(), on = list.some(function (b) { return !b.checked; }); list.forEach(function (b) { b.checked = on; }); ticks(); });
  $('#payrollTable').on('change', '.pick', ticks);
  filter();

  function sum(list, key) { return list.reduce(function (n, tr) { return n + (parseFloat(tr.dataset[key]) || 0); }, 0); }
  $('#payBtn').on('click', function () {
    var list = rows.filter(function (tr) { var b = tr.querySelector('.pick'); return b && b.checked; }), n = list.length, away = list.filter(function (tr) { return !shown(tr); });
    if (!n) {
      var ask = 'Tick the staff you have paid first. To pay everyone, tick all at the top of the list.';
      if (window.rindaToast) rindaToast(ask, 'bad'); else alert(ask);
      return;
    }
    $('#payCount').text(n + ' payslip' + (n === 1 ? '' : 's') + ', ' + money(sum(list, 'net')) + ' in all, will be marked as paid.'
      + (away.length ? ' ' + away.length + ' of them ' + (away.length === 1 ? 'is' : 'are') + ' ticked but not in the list you see now: ' + away.slice(0, 5).map(function (tr) { return tr.dataset.who; }).join(', ') + (away.length > 5 ? ' and others' : '') + '.' : ''));
    var box = document.getElementById('payExpenses').dataset, out = box.out.split(','),
      now = both(out.indexOf('salary') >= 0 && box.linked ? 0 : +box.salary + sum(list, 'cost'), out.indexOf('pension') >= 0 && box.linked ? 0 : +box.pension + sum(list, 'pension'));
    $('#payExpensesText').text(box.linked ? 'There now: ' + box.was + '. It becomes: ' + now + '.' : 'One line for ' + now.replace(' and ', ' and one for ') + ': everyone marked paid for this month.');
    $('#payModal').modal('show');
  });
  $('#payConfirm').on('click', function () {
    var day = document.getElementById('p_date');
    if (!day.value) day.value = day.max;
    if (!day.reportValidity()) return; // after today
    this.disabled = true;
    $('#f_paid_on').val($('#p_date').val()); $('#f_method').val($('#p_method').val()); $('#f_reference').val($('#p_ref').val()); $('#f_expenses').val($('#p_expenses').prop('checked') ? '1' : '');
    $('#payForm').submit();
  });
  window.addEventListener('pageshow', function () { $('#payConfirm').prop('disabled', false); });
  $('.js-unpay').on('click', function () {
    var tr = this.closest('tr');
    $('#unpayName').text($(this).data('name')); $('#unpayId').val($(this).data('id'));
    $('#unpayText').text(both(+tr.dataset.cost, +tr.dataset.pension).replace(/^./, function (c) { return c.toUpperCase(); }) + ' less.');
    $('#unpayModal').modal('show');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
