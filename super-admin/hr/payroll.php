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
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
$money = fn($v) => '₦' . number_format((float) $v, 2);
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

// ---------------------------------------------------------------- Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        $dept = (int) ($_POST['department'] ?? 0) ?: null;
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
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $date = date('Y-m-d');
                }
                $method = in_array($_POST['method'] ?? '', ['bank_transfer', 'cash', 'cheque'], true) ? (string) $_POST['method'] : 'bank_transfer';
                $ref = mb_substr(trim((string) ($_POST['reference'] ?? '')), 0, 100);
                $n = hr_mark_paid($pdo, $ids, $date, $method, $ref);
                $flash = $n ? ['type' => 'success', 'message' => 'Marked ' . dash_plural($n, 'payslip') . ' as paid.']
                            : ['type' => 'warning', 'message' => 'Select at least one unpaid payslip.'];
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payroll paid', 'hr/payroll.php', "$month: $n payslips ref=$ref");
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
    header('Location: payroll.php?m=' . $month);
    exit;
}
$flash = $_SESSION['payroll_flash'] ?? null;
unset($_SESSION['payroll_flash']);

// ---------------------------------------------------------------- Data
$rows = dash_rows($pdo,
    "SELECT p.*, CONCAT(s.first_name, ' ', s.last_name) AS name, d.department,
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
$noBank = count(array_filter($rows, fn($r) => (int) $r['no_bank'] === 1));
$departments = dash_rows($pdo, 'SELECT id, department FROM departments ORDER BY department');
$history = dash_rows($pdo,
    "SELECT DATE_FORMAT(month, '%Y-%m') AS ym, COUNT(*) AS n, SUM(status = 'paid') AS paid, SUM(net_salary) AS net
       FROM payroll GROUP BY ym ORDER BY ym DESC LIMIT 12");
$settings = hr_settings($pdo);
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
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
$prev = date('Y-m', strtotime("$first -1 month"));
$next = date('Y-m', strtotime("$first +1 month"));
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center mb-3">
          <div class="col-12 col-md mb-2 mb-md-0">
            <h2 class="h4 page-title mb-1">Payroll</h2>
            <p class="text-muted mb-0">Deducting: <?= $statutory ? $h(implode(', ', $statutory)) . ', recurring deductions and loans' : 'recurring deductions and loans only' ?> ·
              <a href="payroll-settings.php">HR settings</a></p>
          </div>
          <div class="col-12 col-md-auto">
            <form method="get" class="form-inline">
              <a class="btn btn-sm btn-light mr-1" href="?m=<?= $h($prev) ?>" title="Previous month"><span class="fe fe-chevron-left"></span></a>
              <input type="month" name="m" value="<?= $h($month) ?>" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Month">
              <a class="btn btn-sm btn-light ml-1" href="?m=<?= $h($next) ?>" title="Next month"><span class="fe fe-chevron-right"></span></a>
            </form>
          </div>
        </div>

        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

        <div class="row">
          <?= dash_kpi('Payslips · ' . $monthName, count($rows) . ' of ' . $activeStaff, $withoutSlip ? dash_plural($withoutSlip, 'active staff member') . ' without one' : 'All active staff included', 'file-text', 'primary', '', $activeStaff ? round(count($rows) / $activeStaff * 100) : null) ?>
          <?= dash_kpi('Gross pay', $money($tot['gross']), 'Deductions ' . $money($tot['ded']), 'trending-up', 'info') ?>
          <?= dash_kpi('Net pay', $money($tot['net']), $tot['employer'] > 0 ? 'Employer pension ' . $money($tot['employer']) : 'To be paid to staff', 'dollar-sign', 'success') ?>
          <?= dash_kpi('Still to pay', $money($tot['net_pending']), $tot['paid'] . ' of ' . count($rows) . ' paid', 'clock', $tot['pending'] ? 'warning' : 'success', '', count($rows) ? round($tot['paid'] / count($rows) * 100) : null) ?>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="card-body d-flex flex-wrap align-items-center" style="gap:8px">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#generateModal">
              <span class="fe fe-play mr-1"></span><?= $rows ? 'Prepare / recalculate' : 'Prepare payslips' ?>
            </button>
            <button type="button" class="btn btn-success" id="payBtn" <?= $tot['pending'] ? '' : 'disabled' ?>>
              <span class="fe fe-check mr-1"></span>Mark selected paid
            </button>
            <div class="dropdown">
              <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown" <?= $rows ? '' : 'disabled' ?>>
                <span class="fe fe-download mr-1"></span>Downloads
              </button>
              <div class="dropdown-menu">
                <a class="dropdown-item" href="payroll-export.php?type=bank&pending=1&month=<?= $h($month) ?>">Bank transfer schedule (unpaid)</a>
                <a class="dropdown-item" href="payroll-export.php?type=bank&month=<?= $h($month) ?>">Bank transfer schedule (all)</a>
                <a class="dropdown-item" href="payroll-export.php?type=pension&month=<?= $h($month) ?>">Pension schedule</a>
                <a class="dropdown-item" href="payroll-export.php?type=paye&month=<?= $h($month) ?>">PAYE schedule</a>
                <a class="dropdown-item" href="payroll-export.php?type=register&month=<?= $h($month) ?>">Payroll register</a>
              </div>
            </div>
            <div class="ml-auto d-flex flex-wrap" style="gap:8px">
              <a class="btn btn-outline-primary" href="salary-structure.php"><span class="fe fe-sliders mr-1"></span>Salary structure</a>
              <a class="btn btn-outline-primary" href="loans.php"><span class="fe fe-credit-card mr-1"></span>Loans &amp; advances</a>
              <?php if ($tot['pending']): ?>
                <form method="post" onsubmit="return confirm('Remove all unpaid payslips for <?= $h($monthName) ?>? Paid payslips are kept, and penalties and loan instalments go back to waiting.');">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="discard"><input type="hidden" name="m" value="<?= $h($month) ?>">
                  <button class="btn btn-outline-danger"><span class="fe fe-trash-2 mr-1"></span>Discard unpaid</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
          <?php if ($noBank): ?>
            <div class="card-footer small text-warning"><span class="fe fe-alert-triangle mr-1"></span><?= dash_plural($noBank, 'staff member') ?> on this payroll <?= $noBank === 1 ? 'has' : 'have' ?> no bank details, so the bank schedule will be incomplete. Add them in Staff Directory.</div>
          <?php endif; ?>
        </div>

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
                <div class="table-responsive">
                  <table class="table table-hover table-sm mb-0" id="payrollTable">
                    <thead>
                      <tr>
                        <th style="width:30px"><input type="checkbox" id="checkAll" aria-label="Select all unpaid"></th>
                        <th>Staff</th><th>Department</th>
                        <th class="text-right">Gross</th><th class="text-right">Deductions</th><th class="text-right">Net pay</th>
                        <th>Status</th><th class="text-right">Payslip</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($rows as $r): $gross = (float) $r['basic_salary'] + (float) $r['total_allowances']; ?>
                        <tr>
                          <td><?php if ($r['status'] === 'pending'): ?><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" class="pick" aria-label="Select"><?php endif; ?></td>
                          <td><?= $h($r['name']) ?><?php if ((int) $r['no_bank']): ?> <span class="fe fe-alert-triangle text-warning" title="No bank details"></span><?php endif; ?>
                            <?php if ($r['notes']): ?><div class="small text-muted"><?= $h($r['notes']) ?></div><?php endif; ?></td>
                          <td><?= $h($r['department'] ?? '') ?></td>
                          <td class="text-right"><?= $h($money($gross)) ?></td>
                          <td class="text-right"><?= $h($money($r['total_deductions'])) ?></td>
                          <td class="text-right"><strong><?= $h($money($r['net_salary'])) ?></strong></td>
                          <td><?= $r['status'] === 'paid'
                              ? '<span class="badge badge-pill badge-success">Paid</span><div class="small text-muted">' . $h($r['payment_date'] ? date('j M', strtotime((string) $r['payment_date'])) : '') . '</div>'
                              : '<span class="badge badge-pill badge-warning">Unpaid</span>' ?></td>
                          <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="view-payslip.php?id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener">View</a></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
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
          <div class="form-group"><label for="p_date">Date paid</label><input type="date" class="form-control" id="p_date" value="<?= date('Y-m-d') ?>"></div>
          <div class="form-group"><label for="p_method">Method</label>
            <select class="custom-select" id="p_method"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
          <div class="form-group mb-0"><label for="p_ref">Reference (optional)</label><input type="text" class="form-control" id="p_ref" maxlength="100" placeholder="e.g. bank batch number"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="button" class="btn btn-success" id="payConfirm">Mark paid</button></div>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#checkAll').on('change', function () { $('.pick').prop('checked', this.checked); });
  $('#payBtn').on('click', function () {
    var n = $('.pick:checked').length;
    if (!n) { $('.pick').prop('checked', true); $('#checkAll').prop('checked', true); n = $('.pick:checked').length; }
    if (!n) return;
    $('#payCount').text(n + ' payslip' + (n === 1 ? '' : 's') + ' will be marked as paid.');
    $('#payModal').modal('show');
  });
  $('#payConfirm').on('click', function () {
    $('#f_paid_on').val($('#p_date').val()); $('#f_method').val($('#p_method').val()); $('#f_reference').val($('#p_ref').val());
    $('#payForm').submit();
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
