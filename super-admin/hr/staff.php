<?php
// HR > Staff > View: one staff member's profile.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/staff-lookup.php';
require_once __DIR__ . '/../../includes/account-security.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/staff-files-ui.php';
acct_ensure($pdo);

$staff = load_staff($pdo, requested_staff_id());
if (!$staff) {
    header('Location: staffs.php');
    exit;
}

$pageTitle  = trim($staff['first_name'] . ' ' . $staff['last_name']) . ' - Staff';
$activePage = 'staffs';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$show = fn($v) => ($v === null || $v === '' || $v === '0000-00-00') ? '<span class="text-muted">—</span>' : nl2br($h($v));

// A few HR records for this person
$counts = ['leave' => 0, 'penalties' => 0, 'payslips' => 0];
foreach ([
    'leave' => 'SELECT COUNT(*) FROM leave_applications WHERE staff_id = ?',
    'penalties' => 'SELECT COUNT(*) FROM penalties WHERE staff_id = ?',
    'payslips' => 'SELECT COUNT(*) FROM payroll WHERE staff_id = ?',
] as $k => $sql) {
    try {
        $st = $pdo->prepare($sql);
        $st->execute([(int) $staff['id']]);
        $counts[$k] = (int) $st->fetchColumn();
    } catch (PDOException $e) {
        // table not installed on this database
    }
}

$sections = [
    'Personal' => [
        'Gender' => $staff['gender'], 'Date of Birth' => $staff['dob'], 'Marital Status' => $staff['marital_status'],
        'Email' => $staff['email'], 'Mobile Number' => $staff['mobile_number'], 'Emergency Contact' => $staff['emergency_contact'],
        'Current Address' => $staff['current_address'], 'Permanent Address' => $staff['permanent_address'],
    ],
    'Employment' => [
        'Department' => $staff['department'], 'Designation' => $staff['designation'], 'Employment Date' => $staff['employment_date'],
        'Contract Type' => $staff['contract_type'], 'Qualifications' => $staff['qualifications'], 'Experience' => $staff['experience'],
    ],
    'Payroll & Bank' => [
        'Salary' => $staff['salary'] !== null ? '₦' . number_format((float) $staff['salary'], 2)
            : (hr_basic_salary($pdo, (int) $staff['id']) > 0 ? '₦' . number_format(hr_basic_salary($pdo, (int) $staff['id']), 2) . ' (from the designation)' : null),
        'Bank Name' => $staff['bank_name'], 'Account Name' => $staff['account_name'], 'Account Number' => $staff['account_number'],
    ],
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Portal sign-in state
$st = $pdo->prepare('SELECT email, password, privilege, admin, must_change_password FROM staffs WHERE id = ?');
$st->execute([(int) $staff['id']]);
$login = $st->fetch(PDO::FETCH_ASSOC) ?: [];
$hasPassword = trim((string) ($login['password'] ?? '')) !== '';
$usesEmail = $hasPassword && password_verify((string) $login['email'], (string) $login['password']);
if (!$hasPassword) {
    $pwState = ['danger', 'No password yet, so they cannot sign in.'];
} elseif ($usesEmail) {
    $pwState = ['warning', 'Password is their email address. They must change it at next sign-in.'];
} elseif (!empty($login['must_change_password'])) {
    $pwState = ['info', 'Temporary password. They have not signed in and changed it yet.'];
} else {
    $pwState = ['success', 'They have set their own password.'];
}
$loginFlash = staff_login_flash_html((int) $staff['id']);
$loginError = $_SESSION['staff_login_error'] ?? '';
unset($_SESSION['staff_login_error']);

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="row align-items-center my-3">
          <div class="col">
            <a href="staffs.php" class="text-muted small"><span class="fe fe-arrow-left mr-1"></span>Staff Directory</a>
            <h3 class="page-title mb-0 mt-1"><?= $h($staff['first_name'] . ' ' . $staff['last_name']) ?></h3>
            <p class="text-muted mb-0">
              <?= $h($staff['designation'] ?: 'No designation') ?><?= $staff['department'] ? ' &middot; ' . $h($staff['department']) : '' ?>
              &nbsp;<span class="badge badge-<?= (int) $staff['status'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $staff['status'] === 1 ? 'Active' : 'Inactive' ?></span>
            </p>
          </div>
          <div class="col-auto">
            <form action="edit_staff.php" method="post" class="d-inline">
              <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
              <button type="submit" class="btn btn-primary"><span class="fe fe-edit-2 fe-16 mr-2"></span>Edit</button>
            </form>
          </div>
        </div>

        <?= $loginFlash ?>
        <?php if ((int) $staff['status'] !== 1 && ($duties = hr_staff_duties($pdo, (int) $staff['id'])) !== ''): ?>
          <div class="alert alert-warning">This account is disabled but is still: <?= $h($duties) ?>. Nothing was removed; please give these to someone else in Academics.</div>
        <?php endif; ?>
        <?php if ($loginError): ?><div class="alert alert-danger"><?= $h($loginError) ?></div><?php endif; ?>
        <?= staff_files_flash_html() ?>
        <div class="row">
          <div class="col-lg-4 mb-4"><div class="row">
          <div class="col-md-6 col-lg-12 mb-4 mb-lg-0">
            <div class="card shadow text-center h-100">
              <div class="card-body">
                <?= staff_photo_block($staff, true) ?>
                <p class="mb-1"><?= $h($staff['email'] ?? '') ?></p>
                <p class="text-muted mb-3"><?= $h($staff['mobile_number'] ?? '') ?></p>
                <div class="row text-center border-top pt-3">
                  <div class="col px-1"><strong><?= $counts['leave'] ?></strong><br><small class="text-muted text-nowrap">Leave</small></div>
                  <div class="col px-1"><strong><?= $counts['penalties'] ?></strong><br><small class="text-muted text-nowrap">Penalties</small></div>
                  <div class="col px-1"><strong><?= $counts['payslips'] ?></strong><br><small class="text-muted text-nowrap">Payslips</small></div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6 col-lg-12 mt-lg-4">
            <div class="card shadow h-100" id="sign-in">
              <div class="card-header"><strong>Portal sign-in</strong></div>
              <div class="card-body">
                <p class="mb-1 small text-break">Signs in with: <code><?= $h($login['email'] ?? '') ?></code></p>
                <p class="mb-1 small">Staff portal: <?= (int) ($login['privilege'] ?? 0) === 3 ? '<span class="text-success">allowed</span>' : '<span class="text-muted">not allowed</span>' ?>
                  &middot; Admin portal: <?= (int) ($login['admin'] ?? 0) === 1 ? '<span class="text-success">allowed</span>' : '<span class="text-muted">not allowed</span>' ?>
                  <a href="../settings/permissions.php" class="ml-1">Change</a></p>
                <p class="mb-3 small d-flex"><span class="fe fe-circle text-<?= $h($pwState[0]) ?> mr-2 mt-1" aria-hidden="true"></span><span><?= $h($pwState[1]) ?></span></p>
                <form method="post" action="staff-login.php" onsubmit="return confirm('Give <?= $h(addslashes($staff['first_name'])) ?> a new temporary password? Their current password will stop working.');">
                  <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
                  <div class="custom-control custom-checkbox mb-2">
                    <input type="checkbox" class="custom-control-input" id="send_email" name="send_email" value="1" checked>
                    <label class="custom-control-label small" for="send_email">Email it to them</label>
                  </div>
                  <button type="submit" class="btn btn-sm btn-outline-primary btn-block"><?= $hasPassword ? 'Reset password' : 'Create password' ?></button>
                </form>
              </div>
            </div>
          </div>
          </div></div>
          <div class="col-lg-8">
            <?php foreach ($sections as $title => $fields): ?>
              <div class="card shadow mb-4">
                <div class="card-header"><strong><?= $h($title) ?></strong></div>
                <div class="card-body">
                  <dl class="row mb-0">
                    <?php foreach ($fields as $label => $value): ?>
                      <dt class="col-sm-4 text-muted font-weight-normal"><?= $h($label) ?></dt>
                      <dd class="col-sm-8"><?= $show($value) ?></dd>
                    <?php endforeach; ?>
                  </dl>
                </div>
              </div>
            <?php endforeach; ?>

            <?= staff_docs_card($pdo, $staff, true) ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
