<?php
// HR > Payroll > Settings: statutory deductions (pension, NHF, PAYE), how
// penalties and absences reach payroll, and the school's working hours.
declare(strict_types=1);

$pageTitle  = 'HR Settings';
$activePage = 'payroll-settings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $errors = [];
        $rate = function (string $key, float $max) use (&$errors): string {
            $v = trim((string) ($_POST[$key] ?? ''));
            if (!is_numeric($v) || (float) $v < 0 || (float) $v > $max) {
                $errors[] = 'Rates must be between 0 and ' . $max . '%.';
                return '0';
            }
            return (string) round((float) $v, 2);
        };
        $time = function (string $key, string $default) use (&$errors): string {
            $v = trim((string) ($_POST[$key] ?? ''));
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
                $errors[] = 'Times must look like 08:00.';
                return $default;
            }
            return $v;
        };
        $values = [
            'pension_on' => ($_POST['pension_on'] ?? '') === '1' ? '1' : '0',
            'pension_employee_rate' => $rate('pension_employee_rate', 100),
            'pension_employer_rate' => $rate('pension_employer_rate', 100),
            'nhf_on' => ($_POST['nhf_on'] ?? '') === '1' ? '1' : '0',
            'nhf_rate' => $rate('nhf_rate', 100),
            'paye_on' => ($_POST['paye_on'] ?? '') === '1' ? '1' : '0',
            'penalties_to_payroll' => ($_POST['penalties_to_payroll'] ?? '') === '1' ? '1' : '0',
            'absence_deduction_on' => ($_POST['absence_deduction_on'] ?? '') === '1' ? '1' : '0',
            'late_fine' => (string) round(max(0.0, (float) ($_POST['late_fine'] ?? 0)), 2),
            'late_free_days' => (string) min(31, max(0, (int) ($_POST['late_free_days'] ?? 0))),
            'work_start' => $time('work_start', '08:00'),
            'late_after' => $time('late_after', '08:15'),
            'payroll_to_expenses' => ($_POST['payroll_to_expenses'] ?? '') === '1' ? '1' : '0',
            'payroll_cost' => ($_POST['payroll_cost'] ?? '') === 'net' ? 'net' : 'full',
            'tomprint_url' => mb_substr(trim((string) ($_POST['tomprint_url'] ?? '')), 0, 255),
            'tomprint_device' => mb_substr(trim((string) ($_POST['tomprint_device'] ?? '')), 0, 100),
        ];
        // The key is only replaced when a new one is typed (it is never shown back).
        if (trim((string) ($_POST['tomprint_key'] ?? '')) !== '') {
            $values['tomprint_key'] = mb_substr(trim((string) $_POST['tomprint_key']), 0, 255);
        }
        if ($values['tomprint_url'] !== '' && !preg_match('~^https?://~i', $values['tomprint_url'])) {
            $errors[] = 'The device server address must start with http:// or https://.';
        }
        // Tax bands: each row is "up to" (blank on the last row) and a rate.
        $bands = [];
        $uppers = (array) ($_POST['band_upper'] ?? []);
        $rates = (array) ($_POST['band_rate'] ?? []);
        $prev = 0.0;
        foreach ($rates as $i => $r) {
            $r = trim((string) $r);
            $u = str_replace([',', ' '], '', trim((string) ($uppers[$i] ?? '')));
            if ($r === '' && $u === '') {
                continue;
            }
            if (!is_numeric($r) || (float) $r < 0 || (float) $r > 100) {
                $errors[] = 'Each tax band needs a rate between 0 and 100%.';
                break;
            }
            if ($u === '') {
                $bands[] = [null, (float) $r];
                break;                      // the open-ended band ends the table
            }
            if (!is_numeric($u) || (float) $u <= $prev) {
                $errors[] = 'Tax band limits must go up from one row to the next.';
                break;
            }
            $bands[] = [(float) $u, (float) $r];
            $prev = (float) $u;
        }
        if ($bands && end($bands)[0] !== null) {
            $errors[] = 'Leave "up to" blank on the last tax band so income above it is covered.';
        }
        if (isset($_POST['reset_bands'])) {
            $values['paye_bands'] = '';
        } elseif (!$errors) {
            $values['paye_bands'] = $bands == HR_DEFAULT_PAYE_BANDS ? '' : json_encode($bands);
        }
        if ($values['late_after'] < $values['work_start']) {
            $errors[] = '"Late after" cannot be before the start of the day.';
        }
        if ($errors) {
            $flash = ['type' => 'danger', 'message' => implode(' ', array_unique($errors)) . ' Nothing was saved.'];
        } else {
            hr_settings_save($pdo, $values);
            $flash = ['type' => 'success', 'message' => 'Payroll settings saved. They apply to payslips generated or recalculated from now on; paid payslips do not change.'];
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Payroll settings changed', 'hr/payroll-settings.php',
                'pension=' . $values['pension_on'] . ' nhf=' . $values['nhf_on'] . ' paye=' . $values['paye_on'] . ' expenses=' . $values['payroll_to_expenses'] . ' (' . $values['payroll_cost'] . ')');
        }
    }
    $_SESSION['psettings_flash'] = $flash;
    header('Location: payroll-settings.php');
    exit;
}
$flash = $_SESSION['psettings_flash'] ?? null;
unset($_SESSION['psettings_flash']);

$s = hr_settings($pdo);
$bands = hr_paye_bands($s);
$customBands = trim((string) $s['paye_bands']) !== '';
// Worked example so the bursar can sanity-check the bands.
$exampleMonthly = 250000.0;
$exampleTax = hr_paye_annual($exampleMonthly * 12, $bands) / 12;

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$check = fn(string $k) => $s[$k] === '1' ? 'checked' : '';
// Penalty types that look like they are for lateness or absence, to warn about charging twice.
$absenceTypes = [];
try {
    $absenceTypes = $pdo->query("SELECT type_name FROM penalty_types WHERE type_name LIKE '%absen%' OR type_name LIKE '%absc%' OR type_name LIKE '%late%' ORDER BY type_name")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    // No penalty types table yet.
}
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <?= dash_header('HR Settings', 'Statutory deductions, penalties, working hours and fingerprint device', '<a class="btn btn-outline-primary" href="payroll.php"><span class="fe fe-arrow-left mr-1"></span>Payroll</a>') ?>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
        <div class="alert alert-light border small">
          These settings are a starting point based on Nigeria's Pension Reform Act 2014, the NHF Act and the Nigeria Tax Act 2025 (in force from January 2026).
          Confirm the rates with your accountant or tax office before switching them on. Every amount can still be seen on each payslip before it is paid.
        </div>

        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">Pension (contributory scheme)</strong></div>
            <div class="card-body">
              <div class="custom-control custom-switch mb-3"><input type="checkbox" class="custom-control-input" id="pension_on" name="pension_on" value="1" <?= $check('pension_on') ?>><label class="custom-control-label" for="pension_on">Deduct pension from staff pay</label></div>
              <div class="form-row">
                <div class="form-group col-sm-6"><label for="per">Staff contribution (% of basic + pensionable allowances)</label><input class="form-control" id="per" name="pension_employee_rate" value="<?= $h($s['pension_employee_rate']) ?>" inputmode="decimal"></div>
                <div class="form-group col-sm-6"><label for="pr">School contribution (%)</label><input class="form-control" id="pr" name="pension_employer_rate" value="<?= $h($s['pension_employer_rate']) ?>" inputmode="decimal"><small class="form-text text-muted">Not taken from pay. Shown on payslips and the pension schedule so you know what to remit.</small></div>
              </div>
              <p class="small text-muted mb-0">The law sets at least 8% (staff) and 10% (employer) for employers with 3 or more staff. Mark Housing and Transport as pensionable on <a href="salary-structure.php">Salary structure</a>.</p>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">National Housing Fund (NHF)</strong></div>
            <div class="card-body">
              <div class="custom-control custom-switch mb-3"><input type="checkbox" class="custom-control-input" id="nhf_on" name="nhf_on" value="1" <?= $check('nhf_on') ?>><label class="custom-control-label" for="nhf_on">Deduct NHF</label></div>
              <div class="form-group mb-0" style="max-width:260px"><label for="nhf">Rate (% of basic salary)</label><input class="form-control" id="nhf" name="nhf_rate" value="<?= $h($s['nhf_rate']) ?>" inputmode="decimal"></div>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header d-flex align-items-center"><strong class="card-title mb-0">PAYE income tax</strong><?php if ($customBands): ?><span class="badge badge-light ml-2">custom bands</span><?php endif; ?></div>
            <div class="card-body">
              <div class="custom-control custom-switch mb-3"><input type="checkbox" class="custom-control-input" id="paye_on" name="paye_on" value="1" <?= $check('paye_on') ?>><label class="custom-control-label" for="paye_on">Deduct PAYE</label></div>
              <p class="small text-muted">Worked out on the year: (taxable pay − pension − NHF) × 12, less rent relief (20% of annual rent, up to ₦500,000), then taxed band by band and divided by 12. Allowances marked tax-free are left out.</p>
              <div class="table-responsive">
                <table class="table table-sm mb-2" style="max-width:520px">
                  <thead><tr><th>Yearly income up to (₦)</th><th>Rate (%)</th></tr></thead>
                  <tbody id="bands">
                    <?php foreach (array_merge($bands, [['', '']]) as $i => [$u, $r]):
                        $isLast = $i === count($bands); ?>
                      <tr<?= $isLast ? ' class="d-none js-spare"' : '' ?>>
                        <td><input class="form-control form-control-sm" name="band_upper[]" value="<?= $u === null ? '' : $h($u === '' ? '' : number_format((float) $u, 0, '.', '')) ?>" placeholder="<?= $u === null ? 'Above (leave blank)' : '' ?>" inputmode="numeric" aria-label="Up to"></td>
                        <td><input class="form-control form-control-sm" name="band_rate[]" value="<?= $h($r === '' ? '' : (float) $r) ?>" inputmode="decimal" aria-label="Rate"></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <button type="button" class="btn btn-sm btn-link px-0" id="addBand">+ Add a band</button>
              <?php if ($customBands): ?><button class="btn btn-sm btn-link" name="reset_bands" value="1" onclick="return confirm('Put back the Nigeria Tax Act 2025 bands?')">Reset to Nigeria Tax Act 2025 bands</button><?php endif; ?>
              <p class="small text-muted mb-0 mt-2">Example: ₦<?= number_format($exampleMonthly) ?> a month with no pension, NHF or rent relief → about <strong>₦<?= number_format($exampleTax, 2) ?></strong> PAYE a month.</p>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">Lateness &amp; absence (automatic, from attendance)</strong></div>
            <div class="card-body">
              <p class="small text-muted">Payroll reads staff attendance for the month by itself. Nobody has to record a penalty for these.</p>
              <div class="form-row align-items-end">
                <div class="form-group col-sm-5">
                  <label for="lf">Deduct for each late day (₦)</label>
                  <input type="number" class="form-control" id="lf" name="late_fine" min="0" step="any" value="<?= $h((float) $s['late_fine'] ?: '') ?>" placeholder="0 = don't deduct">
                </div>
                <div class="form-group col-sm-5">
                  <label for="lfree">Late days allowed free each month</label>
                  <input type="number" class="form-control" id="lfree" name="late_free_days" min="0" max="31" step="1" value="<?= $h((int) $s['late_free_days']) ?>">
                </div>
              </div>
              <p class="small text-muted">A day counts as late when attendance says Late (check-in after the "Late after" time below). Example: ₦500 with 2 free days, and someone late 5 times in the month, loses ₦1,500. Days on approved leave are never charged.</p>
              <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="abs" name="absence_deduction_on" value="1" <?= $check('absence_deduction_on') ?>><label class="custom-control-label" for="abs">Deduct a day's pay for each absent day</label></div>
              <p class="small text-muted mb-0">Days marked Absent in attendance that are not covered by approved leave are deducted at basic salary ÷ working days in the month.</p>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">Other penalties (fines you record)</strong></div>
            <div class="card-body">
              <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="pen" name="penalties_to_payroll" value="1" <?= $check('penalties_to_payroll') ?>><label class="custom-control-label" for="pen">Take unpaid staff penalties (fines) from the next payroll</label></div>
              <p class="small text-muted">For fines that are not lateness or absence, recorded on the Penalties page. Each one is deducted once and marked settled when the payroll that takes it is paid. If it is more than the staff member's net pay, payroll takes what fits and the rest comes off the next month.
                When this is off, penalties are only recorded: payroll ignores them, and you mark them settled yourself once collected.</p>
              <?php if ($absenceTypes): ?>
                <div class="text-warning small"><span class="fe fe-alert-triangle mr-1"></span>You still have a penalty type for lateness or absence (<?= $h(implode(', ', $absenceTypes)) ?>). Lateness and absence are now taken from attendance above, so using that type as well would charge the same day twice.</div>
              <?php endif; ?>
            </div>
          </div>

          <div class="card shadow-sm mb-4" id="payrollExpenses">
            <div class="card-header"><strong class="card-title mb-0">Salaries in School Expenses</strong></div>
            <div class="card-body">
              <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="pex" name="payroll_to_expenses" value="1" <?= $check('payroll_to_expenses') ?>><label class="custom-control-label" for="pex">Start with "Also add to School Expenses" ticked when salaries are marked paid</label></div>
              <p class="small text-muted">Payroll then writes one line for the month's salaries and one for the school's part of the pension. It always asks first. If the salaries of that month are already in School Expenses, it says so and leaves the tick off. Payroll remembers your last answer here.</p>
              <div class="form-group mb-0" style="max-width:480px"><label for="pcost">Count as salaries</label>
                <select class="custom-select" id="pcost" name="payroll_cost"><?php foreach (pe_bases() as $k => $label): ?><option value="<?= $k ?>" <?= $k === $s['payroll_cost'] ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select>
                <small class="form-text text-muted">Full pay is what staff cost the school: tax and pension taken from pay are sent on by the school. Days not worked and fines are left out. Months already in School Expenses keep the way they were counted.</small></div>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">Working hours</strong></div>
            <div class="card-body">
              <div class="form-row">
                <div class="form-group col-sm-4"><label for="ws">Day starts</label><input type="time" class="form-control" id="ws" name="work_start" value="<?= $h($s['work_start']) ?>"></div>
                <div class="form-group col-sm-4"><label for="la">Late after</label><input type="time" class="form-control" id="la" name="late_after" value="<?= $h($s['late_after']) ?>"></div>
              </div>
              <p class="small text-muted mb-0">Staff who check in after this time are marked late in attendance and fingerprint imports.</p>
            </div>
          </div>

          <div class="card shadow-sm mb-4">
            <div class="card-header"><strong class="card-title mb-0">Fingerprint device sync (optional)</strong></div>
            <div class="card-body">
              <p class="small text-muted">Only needed for the "Sync Tomprint" button on Attendance. Most devices can instead export a log file that you upload with <a href="attendance-import.php">Import fingerprint log</a>.</p>
              <div class="form-row">
                <div class="form-group col-md-6"><label for="tu">Device server address</label><input class="form-control" id="tu" name="tomprint_url" value="<?= $h($s['tomprint_url']) ?>" placeholder="https://..."></div>
                <div class="form-group col-md-3"><label for="td">Device ID</label><input class="form-control" id="td" name="tomprint_device" value="<?= $h($s['tomprint_device']) ?>"></div>
                <div class="form-group col-md-3"><label for="tk">API key</label><input type="password" class="form-control" id="tk" name="tomprint_key" autocomplete="new-password" placeholder="<?= $s['tomprint_key'] !== '' ? 'Saved; type to replace' : '' ?>"></div>
              </div>
            </div>
          </div>

          <div class="text-right mb-5"><button class="btn btn-primary">Save settings</button></div>
        </form>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$('#addBand').on('click', function () {
  var spare = $('#bands .js-spare');
  var row = spare.clone().removeClass('d-none js-spare');
  row.find('input').val('');
  // Insert above the open-ended "above" row when there is one.
  var rows = $('#bands tr').not('.js-spare');
  var last = rows.last();
  if (last.length && last.find('input[name="band_upper[]"]').val() === '') { row.insertBefore(last); } else { row.insertBefore(spare); }
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
