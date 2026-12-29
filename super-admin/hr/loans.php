<?php
// HR > Payroll > Loans & salary advances. Each loan has a monthly instalment
// that payroll takes from the staff member's pay until it is repaid. Cash
// repayments made outside payroll can be recorded here too.
declare(strict_types=1);

$pageTitle  = 'Loans & Advances';
$activePage = 'loans';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
$money = fn($v) => '₦' . number_format((float) $v, 2);
$figure = fn($v) => preg_replace('/\.00$/', '', $money($v)); // tiles: kobo only when there is some
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$num = function ($v): float {
    $v = str_replace([',', '₦', ' '], '', trim((string) $v));
    return is_numeric($v) ? round((float) $v, 2) : 0.0;
};

// The staff member hears about it: what happened, never how much.
$tell = function (?array $loan, string $text) use ($pdo): void {
    if ($loan) {
        hr_record_notice($pdo, [(int) $loan['staff_id']], sprintf($text, ($loan['kind'] ?? '') === 'advance' ? 'salary advance' : 'loan'), 'loan' . (int) $loan['id'], 'profile/payslips.php');
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'add') {
                $sid = (int) ($_POST['staff_id'] ?? 0);
                $kind = ($_POST['kind'] ?? '') === 'advance' ? 'advance' : 'loan';
                $amt = $num($_POST['amount'] ?? '');
                $monthly = $kind === 'advance' ? $amt : $num($_POST['monthly'] ?? '');
                $start = (string) ($_POST['start_month'] ?? '');
                $ok = $pdo->prepare('SELECT COUNT(*) FROM staffs WHERE id = ?');
                $ok->execute([$sid]);
                if (!$ok->fetchColumn()) {
                    $flash = ['type' => 'danger', 'message' => 'Choose a staff member.'];
                } elseif ($amt <= 0 || $monthly <= 0) {
                    $flash = ['type' => 'danger', 'message' => 'Enter the amount and the monthly repayment.'];
                } elseif ($monthly > $amt) {
                    $flash = ['type' => 'danger', 'message' => 'The monthly repayment cannot be more than the amount.'];
                } elseif (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $start)) { // a real month: 01 to 12
                    $flash = ['type' => 'danger', 'message' => 'Choose the first month to deduct from (for example ' . date('Y-m') . ').'];
                } else {
                    // What this person would take home that month before this loan,
                    // to warn when the repayment can't come off in one go.
                    $netBefore = null;
                    try {
                        $netBefore = (float) hr_compute($pdo, $sid, $start, hr_settings($pdo))['net'];
                    } catch (Throwable $e) {
                        error_log('loans: net preview failed: ' . $e->getMessage());
                    }
                    $pdo->prepare('INSERT INTO staff_loans (staff_id, kind, amount, monthly, start_month, note, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$sid, $kind, $amt, $monthly, $start . '-01', mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255) ?: null, (int) $user_id]);
                    $when = date('F Y', strtotime($start . '-01'));
                    $tell(['id' => $pdo->lastInsertId(), 'staff_id' => $sid, 'kind' => $kind], "The school recorded a %s for you. It comes off your pay from $when.");
                    $flash = ['type' => 'success', 'message' => $kind === 'advance'
                        ? 'Salary advance of ' . $money($amt) . " recorded. It will come off the $when payslip."
                        : 'Loan of ' . $money($amt) . ' recorded. ' . $money($monthly) . " will come off each payslip from $when."];
                    if ($netBefore !== null && $monthly > $netBefore) {
                        $flash = ['type' => 'warning', 'message' => ($kind === 'advance' ? 'Salary advance of ' . $money($amt) . ' recorded. ' : 'Loan of ' . $money($amt) . ' recorded. ')
                            . "Their net pay for $when is only about " . $money(max(0, $netBefore)) . ', so payroll will take what fits each month and carry the rest'
                            . ' (about ' . (int) ceil($monthly / max(1, $netBefore)) . ' months for this ' . ($kind === 'advance' ? 'advance' : 'instalment') . ').'
                            . ' To leave them some pay, change the monthly amount to a smaller figure.'];
                    }
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Staff loan added', 'hr/loans.php', "staff=$sid amount=$amt");
                }
            } elseif ($action === 'repay') {
                $id = (int) ($_POST['id'] ?? 0);
                $loan = dash_rows($pdo, 'SELECT * FROM staff_loans WHERE id = ?', [$id])[0] ?? null;
                $amt = $num($_POST['amount'] ?? '');
                $date = (string) ($_POST['paid_on'] ?? '');
                if (!$loan) {
                    $flash = ['type' => 'danger', 'message' => 'Loan not found.'];
                } elseif ($amt <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $flash = ['type' => 'danger', 'message' => 'Enter the amount and date of the repayment.'];
                } elseif ($date > date('Y-m-d')) {
                    $flash = ['type' => 'danger', 'message' => 'The repayment date cannot be after today.'];
                } else {
                    $bal = hr_loan_balance($pdo, $id, (float) $loan['amount']);
                    if ($amt > $bal) {
                        $flash = ['type' => 'danger', 'message' => 'That is more than the balance of ' . $money($bal) . '.'];
                    } else {
                        $pdo->prepare('INSERT INTO staff_loan_repayments (loan_id, payroll_id, amount, paid_on, note) VALUES (?, NULL, ?, ?, ?)')
                            ->execute([$id, $amt, $date, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255) ?: 'Paid directly']);
                        if ($bal - $amt <= 0.004) {
                            $pdo->prepare("UPDATE staff_loans SET status = 'closed' WHERE id = ?")->execute([$id]);
                        }
                        $tell($loan, $bal - $amt <= 0.004 ? 'Your repayment was recorded and your %s is now fully repaid.' : 'Your %s repayment was recorded.');
                        $flash = ['type' => 'success', 'message' => 'Repayment of ' . $money($amt) . ' recorded. Balance: ' . $money($bal - $amt) . '.'];
                        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Loan repayment recorded', 'hr/loans.php', "loan=$id amount=$amt");
                    }
                }
            } elseif ($action === 'edit') {
                $id = (int) ($_POST['id'] ?? 0);
                $monthly = $num($_POST['monthly'] ?? '');
                if ($monthly <= 0) {
                    $flash = ['type' => 'danger', 'message' => 'Enter the monthly repayment.'];
                } else {
                    $loan = dash_rows($pdo, 'SELECT id, staff_id, kind, monthly FROM staff_loans WHERE id = ?', [$id])[0] ?? null;
                    $pdo->prepare('UPDATE staff_loans SET monthly = ?, note = ? WHERE id = ?')
                        ->execute([$monthly, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255) ?: null, $id]);
                    if ($loan && abs((float) $loan['monthly'] - $monthly) > 0.004) {
                        $tell($loan, 'The monthly repayment of your %s was changed.');
                    }
                    $flash = ['type' => 'success', 'message' => 'Monthly repayment changed to ' . $money($monthly) . '. It applies to payslips generated from now on.'];
                }
            } elseif ($action === 'close' || $action === 'reopen') {
                $id = (int) ($_POST['id'] ?? 0);
                $st = $pdo->prepare('UPDATE staff_loans SET status = ? WHERE id = ?');
                $st->execute([$action === 'close' ? 'closed' : 'active', $id]);
                if ($st->rowCount()) {
                    $tell(dash_rows($pdo, 'SELECT id, staff_id, kind FROM staff_loans WHERE id = ?', [$id])[0] ?? null,
                        $action === 'close' ? 'Your %s was closed. Nothing more comes off your pay for it.' : 'Your %s was opened again and comes off your pay.');
                }
                $flash = ['type' => 'success', 'message' => $action === 'close' ? 'Loan closed. Payroll will stop deducting it.' : 'Loan reopened.'];
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Loan ' . ($action === 'close' ? 'closed' : 'reopened'), 'hr/loans.php', "loan=$id");
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                $used = $pdo->prepare('SELECT COUNT(*) FROM staff_loan_repayments WHERE loan_id = ?');
                $used->execute([$id]);
                if ($used->fetchColumn()) {
                    $flash = ['type' => 'danger', 'message' => 'This loan already has repayments, so it can only be closed, not deleted.'];
                } else {
                    $loan = dash_rows($pdo, 'SELECT id, staff_id, kind FROM staff_loans WHERE id = ?', [$id])[0] ?? null;
                    $pdo->prepare('DELETE FROM staff_loans WHERE id = ?')->execute([$id]);
                    $tell($loan, 'A %s was removed from your record.');
                    $flash = ['type' => 'success', 'message' => 'Loan deleted.'];
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Loan deleted', 'hr/loans.php', "loan=$id");
                }
            }
        } catch (Throwable $e) {
            error_log('loans: ' . $e->getMessage());
            $flash = ['type' => 'danger', 'message' => 'Could not save. Please try again.'];
        }
    }
    $_SESSION['loans_flash'] = $flash;
    header('Location: loans.php' . (($_GET['show'] ?? '') === 'all' ? '?show=all' : ''));
    exit;
}
$flash = $_SESSION['loans_flash'] ?? null;
unset($_SESSION['loans_flash']);

$showAll = ($_GET['show'] ?? '') === 'all';
$loans = dash_rows($pdo,
    "SELECT l.*, CONCAT(s.first_name, ' ', s.last_name) AS name, s.status AS staff_status,
            (SELECT COALESCE(SUM(r.amount), 0) FROM staff_loan_repayments r WHERE r.loan_id = l.id) AS repaid,
            (SELECT MAX(r.paid_on) FROM staff_loan_repayments r WHERE r.loan_id = l.id) AS last_paid
       FROM staff_loans l JOIN staffs s ON s.id = l.staff_id
      " . ($showAll ? '' : "WHERE l.status = 'active'") . "
      ORDER BY l.status, s.first_name, l.start_month");
$staff = dash_rows($pdo, "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name");
$outstanding = 0.0;
$monthlyTotal = 0.0;
foreach ($loans as $l) {
    if ($l['status'] === 'active') {
        $outstanding += max(0, (float) $l['amount'] - (float) $l['repaid']);
        // Someone who has left gets no payslip, so nothing comes off for them.
        $monthlyTotal += (int) $l['staff_status'] !== 1 ? 0 : min((float) $l['monthly'], max(0, (float) $l['amount'] - (float) $l['repaid']));
    }
}
$history = [];
foreach (dash_rows($pdo, 'SELECT r.*, p.month FROM staff_loan_repayments r LEFT JOIN payroll p ON p.id = r.payroll_id ORDER BY r.paid_on DESC, r.id DESC') as $r) {
    $history[$r['loan_id']][] = $r;
}

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Loans & Advances', 'Repaid automatically from payslips each month', '<a class="btn btn-outline-primary mr-2" href="payroll.php"><span class="fe fe-arrow-left mr-1"></span>Payroll</a><button class="btn btn-primary" data-toggle="modal" data-target="#addLoan"><span class="fe fe-plus mr-1"></span>New loan / advance</button>') ?>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

        <div class="stats is-4">
          <?= dash_kpi('Outstanding', $figure($outstanding), 'still owed to the school', 'credit-card', 'warning') ?>
          <?= dash_kpi('Next payroll', $figure($monthlyTotal), 'will be deducted', 'calendar', 'primary') ?>
          <?= dash_kpi('Active loans', (string) count(array_filter($loans, fn($l) => $l['status'] === 'active')), '', 'users', 'info') ?>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="card-header d-flex align-items-center">
            <strong class="card-title mb-0"><?= $showAll ? 'All loans' : 'Active loans' ?></strong>
            <a class="small ml-auto" href="<?= $showAll ? 'loans.php' : '?show=all' ?>"><?= $showAll ? 'Active only' : 'Show closed too' ?></a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead><tr><th>Staff</th><th>Type</th><th class="text-right">Amount</th><th class="text-right">Monthly</th><th>From</th><th class="text-right">Repaid</th><th class="text-right">Balance</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($loans as $l):
                    $bal = max(0, (float) $l['amount'] - (float) $l['repaid']); $id = (int) $l['id']; ?>
                  <tr>
                    <td><?= $h($l['name']) ?><?php if ($l['note']): ?><div class="small text-muted"><?= $h($l['note']) ?></div><?php endif; ?></td>
                    <td><?= $l['kind'] === 'advance' ? 'Salary advance' : 'Loan' ?></td>
                    <td class="text-right"><?= $h($money($l['amount'])) ?></td>
                    <td class="text-right"><?= $h($money($l['monthly'])) ?></td>
                    <td><?= $h(date('M Y', strtotime($l['start_month']))) ?></td>
                    <td class="text-right"><?= $h($money($l['repaid'])) ?></td>
                    <td class="text-right"><strong><?= $h($money($bal)) ?></strong><?php if ($l['status'] === 'active' && $bal > 0 && (int) $l['staff_status'] === 1): ?><div class="small text-muted">~<?= (int) ceil($bal / max(0.01, (float) $l['monthly'])) ?> more month<?= ceil($bal / max(0.01, (float) $l['monthly'])) == 1 ? '' : 's' ?></div><?php endif; ?></td>
                    <td><?php if ($l['status'] === 'active' && (int) $l['staff_status'] !== 1): ?><span class="badge badge-secondary">Has left</span><div class="small text-muted">Not taken by payroll</div><?php else: ?><span class="badge badge-<?= $l['status'] === 'active' ? 'warning' : 'success' ?>"><?= $l['status'] === 'active' ? 'Repaying' : 'Closed' ?></span><?php endif; ?></td>
                    <td class="text-right text-nowrap">
                      <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-label="Actions">Actions</button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <?php if ($l['status'] === 'active'): ?>
                            <button class="dropdown-item js-repay" data-id="<?= $id ?>" data-name="<?= $h($l['name']) ?>" data-bal="<?= $h($bal) ?>">Record cash repayment</button>
                            <button class="dropdown-item js-edit" data-id="<?= $id ?>" data-monthly="<?= $h((float) $l['monthly']) ?>" data-note="<?= $h($l['note'] ?? '') ?>">Change monthly amount</button>
                          <?php endif; ?>
                          <?php if (!empty($history[$id])): ?><button class="dropdown-item" data-toggle="collapse" data-target="#hist<?= $id ?>">Repayment history</button><?php endif; ?>
                          <form method="post" data-confirm="<?= $h($l['status'] === 'active' ? 'Close the ' . $money($bal) . ' that ' . $l['name'] . ' still owes? Payroll will stop deducting it.' : 'Reopen the loan of ' . $l['name'] . '? Payroll deducts it again.') ?>">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
                            <button class="dropdown-item" name="action" value="<?= $l['status'] === 'active' ? 'close' : 'reopen' ?>"><?= $l['status'] === 'active' ? 'Close / write off' : 'Reopen' ?></button>
                          </form>
                          <?php if (empty($history[$id])): ?>
                            <form method="post" data-confirm="<?= $h('Delete the ' . ($l['kind'] === 'advance' ? 'salary advance' : 'loan') . ' of ' . $money($l['amount']) . ' to ' . $l['name'] . '? This cannot be undone. The staff member is told.') ?>">
                              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
                              <button class="dropdown-item text-danger" name="action" value="delete">Delete</button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <?php if (!empty($history[$id])): ?>
                    <tr class="collapse" id="hist<?= $id ?>"><td colspan="9" class="bg-light small">
                      <?php foreach ($history[$id] as $r): ?>
                        <div><?= $h(date('j M Y', strtotime($r['paid_on']))) ?> · <?= $h($money($r['amount'])) ?> · <?= $r['payroll_id'] ? 'Payroll ' . $h(date('F Y', strtotime($r['month'] . '-01'))) : $h($r['note'] ?? 'Paid directly') ?></div>
                      <?php endforeach; ?>
                    </td></tr>
                  <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$loans): ?><tr><td colspan="9" class="text-center text-muted py-4">No <?= $showAll ? '' : 'active ' ?>loans or advances.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer small text-muted">Instalments are taken when a month's payroll is generated, and only if they fit in the staff member's net pay. Deleting or recalculating an unpaid payroll puts the instalment back.</div>
        </div>
      </div>
    </div>
  </div>
</main>

<div class="modal fade" id="addLoan" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><form method="post" class="modal-content">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="add">
  <div class="modal-header"><h5 class="modal-title">New loan or salary advance</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
  <div class="modal-body">
    <div class="form-group"><label for="lStaff">Staff member</label><select class="custom-select" id="lStaff" name="staff_id" required><option value="">Choose…</option><?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>"><?= $h($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Type</label><div>
      <label class="mr-3"><input type="radio" name="kind" value="loan" checked> Loan (paid back over several months)</label>
      <label><input type="radio" name="kind" value="advance"> Salary advance (taken from one payslip)</label></div></div>
    <div class="form-row">
      <div class="form-group col-6"><label for="lAmt">Amount (₦)</label><input class="form-control" id="lAmt" name="amount" inputmode="decimal" required></div>
      <div class="form-group col-6" id="lMonthlyWrap"><label for="lMonthly">Monthly repayment (₦)</label><input class="form-control" id="lMonthly" name="monthly" inputmode="decimal"></div>
    </div>
    <div class="form-group"><label for="lStart">First month to deduct</label><input type="month" class="form-control" id="lStart" name="start_month" value="<?= date('Y-m') ?>" required></div>
    <div class="form-group mb-0"><label for="lNote">Note</label><input class="form-control" id="lNote" name="note" maxlength="255" placeholder="e.g. Approved by the proprietor on 3 March"></div>
    <p class="small text-muted mt-2 mb-0" id="lPlan"></p>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="repayModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><form method="post" class="modal-content">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="repay"><input type="hidden" name="id" id="rId">
  <div class="modal-header"><h5 class="modal-title">Record repayment: <span id="rName"></span></h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
  <div class="modal-body">
    <p class="small text-muted">For money paid back directly (cash or transfer), not through payroll. Balance: <strong id="rBal"></strong></p>
    <div class="form-row">
      <div class="form-group col-6"><label for="rAmt">Amount (₦)</label><input class="form-control" id="rAmt" name="amount" inputmode="decimal" required></div>
      <div class="form-group col-6"><label for="rDate">Date</label><input type="date" class="form-control" id="rDate" name="paid_on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
    </div>
    <div class="form-group mb-0"><label for="rNote">Note</label><input class="form-control" id="rNote" name="note" maxlength="255" placeholder="e.g. Cash to bursar"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Record</button></div>
</form></div></div>

<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><form method="post" class="modal-content">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId">
  <div class="modal-header"><h5 class="modal-title">Change monthly repayment</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
  <div class="modal-body">
    <div class="form-group"><label for="eMonthly">Monthly repayment (₦)</label><input class="form-control" id="eMonthly" name="monthly" inputmode="decimal" required></div>
    <div class="form-group mb-0"><label for="eNote">Note</label><input class="form-control" id="eNote" name="note" maxlength="255"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  function plan() {
    var adv = $('input[name=kind]:checked').val() === 'advance';
    $('#lMonthlyWrap').toggle(!adv);
    var a = parseFloat(($('#lAmt').val() || '').replace(/,/g, '')), m = parseFloat(($('#lMonthly').val() || '').replace(/,/g, ''));
    $('#lPlan').text(adv ? 'The whole amount comes off one payslip.' : (a > 0 && m > 0 ? 'About ' + Math.ceil(a / m) + ' monthly instalment(s).' : ''));
  }
  $('#addLoan').on('input change', plan); plan();
  $('.js-repay').on('click', function () {
    var b = $(this).data();
    $('#rId').val(b.id); $('#rName').text(b.name); $('#rBal').text('₦' + Number(b.bal).toLocaleString(undefined, {minimumFractionDigits: 2}));
    $('#rAmt').val(''); $('#repayModal').modal('show');
  });
  $('.js-edit').on('click', function () {
    var b = $(this).data();
    $('#eId').val(b.id); $('#eMonthly').val(b.monthly); $('#eNote').val(b.note); $('#editModal').modal('show');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
