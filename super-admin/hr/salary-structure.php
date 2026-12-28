<?php
// HR > Payroll > Salary structure: each staff member's basic salary, the
// allowances they get every month (housing, transport, ...), the recurring
// deductions taken every month (co-operative, union dues, ...), and the
// pension / tax details used on payslips and remittance schedules.
declare(strict_types=1);

$pageTitle  = 'Salary Structure';
$activePage = 'salary-structure';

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
$amount = function ($v): ?float {
    $v = str_replace([',', '₦', ' '], '', trim((string) $v));
    return $v === '' ? null : (is_numeric($v) && (float) $v >= 0 ? round((float) $v, 2) : -1.0);
};

// ---------------------------------------------------------------- Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'salary-structure.php';
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'add_item' || $action === 'edit_item') {
                $kind = ($_POST['kind'] ?? '') === 'deduction' ? 'deductions' : 'allowances';
                $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 100);
                $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                if ($name === '') {
                    $flash = ['type' => 'danger', 'message' => 'Give the item a name.'];
                } else {
                    $dup = $pdo->prepare("SELECT id FROM $kind WHERE LOWER(name) = LOWER(?) AND id <> ?");
                    $dup->execute([$name, (int) ($_POST['id'] ?? 0)]);
                    if ($dup->fetchColumn()) {
                        $flash = ['type' => 'danger', 'message' => "\"$name\" already exists."];
                    } elseif ($kind === 'allowances') {
                        $pen = ($_POST['pensionable'] ?? '') === '1' ? 1 : 0;
                        $tax = ($_POST['taxable'] ?? '') === '1' ? 1 : 0;
                        if ($action === 'add_item') {
                            $pdo->prepare('INSERT INTO allowances (name, status, pensionable, taxable) VALUES (?, ?, ?, ?)')->execute([$name, $status, $pen, $tax]);
                        } else {
                            $pdo->prepare('UPDATE allowances SET name = ?, status = ?, pensionable = ?, taxable = ? WHERE id = ?')->execute([$name, $status, $pen, $tax, (int) $_POST['id']]);
                        }
                        $flash = ['type' => 'success', 'message' => "Allowance \"$name\" saved."];
                    } else {
                        if ($action === 'add_item') {
                            $pdo->prepare('INSERT INTO deductions (name, status) VALUES (?, ?)')->execute([$name, $status]);
                        } else {
                            $pdo->prepare('UPDATE deductions SET name = ?, status = ? WHERE id = ?')->execute([$name, $status, (int) $_POST['id']]);
                        }
                        $flash = ['type' => 'success', 'message' => "Deduction \"$name\" saved."];
                    }
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, $action === 'add_item' ? 'Pay item added' : 'Pay item changed', 'hr/salary-structure.php', rtrim($kind, 's') . ": $name ($status)");
                }
            } elseif ($action === 'save_staff') {
                $sid = (int) ($_POST['staff_id'] ?? 0);
                $exists = $pdo->prepare('SELECT CONCAT(first_name, " ", last_name) FROM staffs WHERE id = ?');
                $exists->execute([$sid]);
                $name = $exists->fetchColumn();
                $basic = $amount($_POST['salary'] ?? '');
                $rent = $amount($_POST['annual_rent'] ?? '');
                $bad = $basic === -1.0 || $rent === -1.0;
                foreach (['allow', 'deduct'] as $grp) {
                    foreach ((array) ($_POST[$grp] ?? []) as $v) {
                        if ($amount($v) === -1.0) $bad = true;
                    }
                }
                if ($name === false) {
                    $flash = ['type' => 'danger', 'message' => 'Staff member not found.'];
                } elseif ($bad) {
                    $flash = ['type' => 'danger', 'message' => 'Amounts must be numbers of zero or more. Nothing was saved.'];
                    $back .= '?staff=' . $sid;
                } else {
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE staffs SET salary = ?, pension_pfa = ?, pension_pin = ?, tax_id = ?, annual_rent = ? WHERE id = ?')->execute([
                        $basic, mb_substr(trim((string) ($_POST['pension_pfa'] ?? '')), 0, 120) ?: null,
                        mb_substr(trim((string) ($_POST['pension_pin'] ?? '')), 0, 40) ?: null,
                        mb_substr(trim((string) ($_POST['tax_id'] ?? '')), 0, 40) ?: null, $rent, $sid]);
                    foreach (['allow' => ['staff_allowances', 'allowance_id', 'allowances'], 'deduct' => ['staff_deductions', 'deduction_id', 'deductions']] as $grp => [$table, $col, $types]) {
                        // Only replace amounts for types shown on the form (those "In use").
                        // Amounts for types set to "Not used" are kept, so switching a type
                        // back on later restores what each person had.
                        $pdo->prepare("DELETE FROM $table WHERE staff_id = ? AND $col NOT IN (SELECT id FROM $types WHERE status <> 'active')")->execute([$sid]);
                        $ins = $pdo->prepare("INSERT INTO $table (staff_id, $col, amount, status) VALUES (?, ?, ?, 'active')");
                        $activeIds = array_map('intval', $pdo->query("SELECT id FROM $types WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN));
                        foreach ((array) ($_POST[$grp] ?? []) as $itemId => $v) {
                            if (!in_array((int) $itemId, $activeIds, true)) {
                                continue;
                            }
                            $a = $amount($v);
                            if ($a !== null && $a > 0) {
                                $ins->execute([$sid, (int) $itemId, $a]);
                            }
                        }
                    }
                    $pdo->commit();
                    $flash = ['type' => 'success', 'message' => "Salary structure for $name saved. Recalculate any unpaid payslips on the Payroll page to apply it."];
                    $now = hr_compute($pdo, $sid, date('Y-m'), hr_settings($pdo));
                    if ($now['gross'] > 0 && $now['short'] > 0) {
                        $flash = ['type' => 'warning', 'message' => "Saved, but the deductions of $name are more than the pay of " . $money($now['gross']) . ' a month: '
                            . $money($now['short']) . ' does not fit, and the net pay is ₦0. Payroll takes only what fits. Please check the amounts.'];
                        $back .= '?staff=' . $sid;
                    }
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Salary changed', 'hr/salary-structure.php', "staff=$sid");
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('salary-structure: ' . $e->getMessage());
            $flash = ['type' => 'danger', 'message' => 'Could not save. Please try again.'];
        }
    }
    $_SESSION['salary_flash'] = $flash;
    header('Location: ' . $back);
    exit;
}
$flash = $_SESSION['salary_flash'] ?? null;
unset($_SESSION['salary_flash']);

// ---------------------------------------------------------------- Data
$allowances = dash_rows($pdo, 'SELECT * FROM allowances ORDER BY status, name');
$deductions = dash_rows($pdo, 'SELECT * FROM deductions ORDER BY status, name');
$settings = hr_settings($pdo);

$editId = (int) ($_GET['staff'] ?? 0);
$edit = null;
if ($editId) {
    $edit = dash_rows($pdo,
        "SELECT s.*, ds.designation, ds.salary AS designation_salary FROM staffs s
           LEFT JOIN designations ds ON ds.id = s.designation_id WHERE s.id = ?", [$editId])[0] ?? null;
    if ($edit) {
        $edit['allow'] = array_column(dash_rows($pdo, "SELECT allowance_id, amount FROM staff_allowances WHERE staff_id = ? AND status = 'active'", [$editId]), 'amount', 'allowance_id');
        $edit['deduct'] = array_column(dash_rows($pdo, "SELECT deduction_id, amount FROM staff_deductions WHERE staff_id = ? AND status = 'active'", [$editId]), 'amount', 'deduction_id');
        // Preview the first month that has not been paid yet for this person.
        $previewMonth = date('Y-m');
        $paid = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE staff_id = ? AND month = ? AND status = 'paid'");
        for ($i = 0; $i < 12; $i++) {
            $paid->execute([$editId, $previewMonth . '-01']);
            if (!$paid->fetchColumn()) {
                break;
            }
            $previewMonth = date('Y-m', strtotime($previewMonth . '-01 +1 month'));
        }
        $preview = hr_compute($pdo, $editId, $previewMonth, $settings);
    }
}

$staff = dash_rows($pdo,
    "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name, s.salary, ds.designation, ds.salary AS designation_salary,
            (SELECT COALESCE(SUM(sa.amount), 0) FROM staff_allowances sa JOIN allowances a ON a.id = sa.allowance_id
              WHERE sa.staff_id = s.id AND sa.status = 'active' AND a.status = 'active') AS allowances,
            (SELECT COALESCE(SUM(sd.amount), 0) FROM staff_deductions sd JOIN deductions d ON d.id = sd.deduction_id
              WHERE sd.staff_id = s.id AND sd.status = 'active' AND d.status = 'active') AS deductions,
            (s.account_number IS NULL OR s.account_number = '') AS no_bank
       FROM staffs s LEFT JOIN designations ds ON ds.id = s.designation_id
      WHERE s.status = 1 ORDER BY s.first_name, s.last_name");
$noSalary = count(array_filter($staff, fn($s) => (float) ($s['salary'] ?? $s['designation_salary'] ?? 0) <= 0));

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Salary Structure', 'What each staff member earns and has deducted every month', '<a class="btn btn-outline-primary" href="payroll.php"><span class="fe fe-arrow-left mr-1"></span>Payroll</a>') ?>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

        <?php if ($edit): ?>
          <form method="post" class="card shadow-sm mb-4">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="save_staff"><input type="hidden" name="staff_id" value="<?= (int) $edit['id'] ?>">
            <div class="card-header d-flex align-items-center">
              <strong class="card-title mb-0"><?= $h($edit['first_name'] . ' ' . $edit['last_name']) ?></strong>
              <span class="small text-muted ml-2"><?= $h($edit['designation'] ?? '') ?></span>
              <a class="small ml-auto" href="salary-structure.php">Close</a>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-lg-4">
                  <h6 class="text-muted text-uppercase small">Basic pay</h6>
                  <div class="form-group">
                    <label for="salary">Basic salary per month (₦)</label>
                    <input type="text" inputmode="decimal" class="form-control" id="salary" name="salary" value="<?= $h($edit['salary'] !== null ? (float) $edit['salary'] : '') ?>"
                           placeholder="<?= $edit['designation_salary'] ? 'Blank = designation default ' . $h(number_format((float) $edit['designation_salary'])) : '0' ?>">
                    <small class="form-text text-muted">Leave blank to use the designation's salary.</small>
                  </div>
                  <h6 class="text-muted text-uppercase small mt-4">Pension &amp; tax details</h6>
                  <div class="form-group"><label for="pfa">Pension fund administrator (PFA)</label><input class="form-control" id="pfa" name="pension_pfa" maxlength="120" value="<?= $h($edit['pension_pfa'] ?? '') ?>"></div>
                  <div class="form-group"><label for="pin">RSA PIN</label><input class="form-control" id="pin" name="pension_pin" maxlength="40" value="<?= $h($edit['pension_pin'] ?? '') ?>"></div>
                  <div class="form-group"><label for="tin">Tax ID (TIN)</label><input class="form-control" id="tin" name="tax_id" maxlength="40" value="<?= $h($edit['tax_id'] ?? '') ?>"></div>
                  <div class="form-group"><label for="rent">Annual rent paid (₦)</label><input type="text" inputmode="decimal" class="form-control" id="rent" name="annual_rent" value="<?= $h($edit['annual_rent'] !== null ? (float) $edit['annual_rent'] : '') ?>">
                    <small class="form-text text-muted">Used for rent relief in PAYE (20% of rent, up to ₦500,000 a year) when the staff member has given proof.</small></div>
                </div>
                <div class="col-lg-4">
                  <h6 class="text-muted text-uppercase small">Allowances every month</h6>
                  <?php $any = false; foreach ($allowances as $a): if ($a['status'] !== 'active') continue; $any = true; ?>
                    <div class="form-group">
                      <label for="al<?= (int) $a['id'] ?>"><?= $h($a['name']) ?>
                        <?php if ((int) $a['pensionable']): ?><span class="badge badge-light">pensionable</span><?php endif; ?>
                        <?php if (!(int) $a['taxable']): ?><span class="badge badge-light">tax-free</span><?php endif; ?></label>
                      <input type="text" inputmode="decimal" class="form-control" id="al<?= (int) $a['id'] ?>" name="allow[<?= (int) $a['id'] ?>]" value="<?= isset($edit['allow'][$a['id']]) ? $h((float) $edit['allow'][$a['id']]) : '' ?>" placeholder="0">
                    </div>
                  <?php endforeach; ?>
                  <?php if (!$any): ?><p class="text-muted small">No allowance types yet. Add them below (e.g. Housing, Transport).</p><?php endif; ?>
                </div>
                <div class="col-lg-4">
                  <h6 class="text-muted text-uppercase small">Recurring deductions</h6>
                  <?php $any = false; foreach ($deductions as $d): if ($d['status'] !== 'active') continue; $any = true; ?>
                    <div class="form-group">
                      <label for="de<?= (int) $d['id'] ?>"><?= $h($d['name']) ?></label>
                      <input type="text" inputmode="decimal" class="form-control" id="de<?= (int) $d['id'] ?>" name="deduct[<?= (int) $d['id'] ?>]" value="<?= isset($edit['deduct'][$d['id']]) ? $h((float) $edit['deduct'][$d['id']]) : '' ?>" placeholder="0">
                    </div>
                  <?php endforeach; ?>
                  <?php if (!$any): ?><p class="text-muted small">No deduction types yet. Add them below (e.g. Co-operative, Union dues).</p><?php endif; ?>
                  <p class="small text-muted">Pension, NHF and PAYE are worked out automatically when switched on in <a href="payroll-settings.php">HR settings</a>. Penalties and loans are added by the payroll.</p>
                </div>
              </div>
              <?php if (!empty($preview)): ?>
                <div class="alert alert-light border mb-0">
                  <strong><?= $h(date('F Y', strtotime($previewMonth . '-01'))) ?> with the saved structure:</strong>
                  gross <?= $h($money($preview['gross'])) ?> · deductions <?= $h($money($preview['deductions_total'])) ?> · <strong>net <?= $h($money($preview['net'])) ?></strong>
                  <?php if ($preview['deductions']): ?><div class="small text-muted mt-1"><?= $h(implode(' · ', array_map(fn($d) => $d['label'] . ' ' . $money($d['amount']), $preview['deductions']))) ?></div><?php endif; ?>
                  <?php if ($preview['notes']): ?><div class="small text-danger mt-1"><?= $h(implode(' · ', $preview['notes'])) ?></div><?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
            <div class="card-footer text-right"><a class="btn btn-secondary" href="salary-structure.php">Cancel</a> <button class="btn btn-primary">Save</button></div>
          </form>
        <?php endif; ?>

        <?php if ($noSalary): ?>
          <div class="alert alert-warning"><?= dash_plural($noSalary, 'active staff member') ?> <?= $noSalary === 1 ? 'has' : 'have' ?> no salary and will be left out of payroll.</div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
          <div class="card-header"><strong class="card-title mb-0">Staff</strong></div>
          <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="staffTable" data-sum="Basic,Recurring deductions">
              <thead><tr><th>Staff</th><th>Designation</th><th class="text-right" data-short="Basic">Basic</th><th class="text-right">Allowances</th><th class="text-right">Gross</th><th class="text-right" data-short="Deductions">Recurring deductions</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($staff as $s):
                    $basic = (float) ($s['salary'] ?? $s['designation_salary'] ?? 0); ?>
                  <tr<?= $editId === (int) $s['id'] ? ' class="table-active"' : '' ?>>
                    <td><?= $h($s['name']) ?><?php if ((int) $s['no_bank']): ?> <span class="fe fe-alert-triangle text-warning" title="No bank details"></span><?php endif; ?></td>
                    <td><?= $h($s['designation'] ?? '') ?></td>
                    <td class="text-right"><?= $basic > 0 ? $h($money($basic)) . ($s['salary'] === null ? ' <small class="text-muted">(designation)</small>' : '') : '<span class="text-danger">Not set</span>' ?></td>
                    <td class="text-right"><?= $h($money($s['allowances'])) ?></td>
                    <td class="text-right"><strong><?= $h($money($basic + (float) $s['allowances'])) ?></strong></td>
                    <td class="text-right"><?= $h($money($s['deductions'])) ?><?php if ($basic > 0 && (float) $s['deductions'] > $basic + (float) $s['allowances']): ?><div class="small text-danger">More than the pay</div><?php endif; ?></td>
                    <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="?staff=<?= (int) $s['id'] ?>">Edit</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$staff): ?><tr><td colspan="7" class="text-center text-muted py-3">No active staff.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="row">
          <?php foreach (['allowance' => $allowances, 'deduction' => $deductions] as $kind => $items): ?>
            <div class="col-lg-6 mb-4">
              <div class="card shadow-sm h-100">
                <div class="card-header"><strong class="card-title mb-0"><?= $kind === 'allowance' ? 'Allowance types' : 'Deduction types' ?></strong></div>
                <div class="list-group list-group-flush">
                  <?php foreach ($items as $it): ?>
                    <form method="post" class="list-group-item">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="edit_item">
                      <input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                      <div class="form-row align-items-center">
                        <div class="col-12 col-sm"><input class="form-control form-control-sm" name="name" value="<?= $h($it['name']) ?>" maxlength="100" aria-label="Name"></div>
                        <?php if ($kind === 'allowance'): ?>
                          <div class="col-auto small"><label class="mb-0"><input type="checkbox" name="pensionable" value="1" <?= (int) $it['pensionable'] ? 'checked' : '' ?>> Pensionable</label></div>
                          <div class="col-auto small"><label class="mb-0"><input type="checkbox" name="taxable" value="1" <?= (int) $it['taxable'] ? 'checked' : '' ?>> Taxable</label></div>
                        <?php endif; ?>
                        <div class="col-auto"><select name="status" class="custom-select custom-select-sm" aria-label="Status">
                          <option value="active" <?= $it['status'] === 'active' ? 'selected' : '' ?>>In use</option>
                          <option value="inactive" <?= $it['status'] !== 'active' ? 'selected' : '' ?>>Not used</option></select></div>
                        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Save</button></div>
                      </div>
                    </form>
                  <?php endforeach; ?>
                  <form method="post" class="list-group-item bg-light">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="add_item"><input type="hidden" name="kind" value="<?= $kind ?>">
                    <div class="form-row align-items-center">
                      <div class="col-12 col-sm"><input class="form-control form-control-sm" name="name" maxlength="100" required placeholder="<?= $kind === 'allowance' ? 'New allowance, e.g. Housing' : 'New deduction, e.g. Co-operative' ?>" aria-label="New name"></div>
                      <?php if ($kind === 'allowance'): ?>
                        <div class="col-auto small"><label class="mb-0"><input type="checkbox" name="pensionable" value="1"> Pensionable</label></div>
                        <div class="col-auto small"><label class="mb-0"><input type="checkbox" name="taxable" value="1" checked> Taxable</label></div>
                      <?php endif; ?>
                      <div class="col-auto"><button class="btn btn-sm btn-primary">Add</button></div>
                    </div>
                  </form>
                </div>
                <?php if ($kind === 'allowance'): ?><div class="card-footer small text-muted">Under the Pension Reform Act, pension is worked out on basic + housing + transport, so tick "Pensionable" on housing and transport.</div><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
