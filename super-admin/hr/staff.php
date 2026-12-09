<?php
// HR > Staff > View: one staff member's profile.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/staff-lookup.php';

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
        'Salary' => $staff['salary'] !== null ? '₦' . number_format((float) $staff['salary'], 2) : null,
        'Bank Name' => $staff['bank_name'], 'Account Name' => $staff['account_name'], 'Account Number' => $staff['account_number'],
    ],
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

        <div class="row">
          <div class="col-md-4 mb-4">
            <div class="card shadow text-center">
              <div class="card-body">
                <?php if (!empty($staff['profile_image'])): ?>
                  <img src="<?= $h($staff['profile_image']) ?>" alt="" class="avatar-img rounded-circle mb-3" style="width:96px;height:96px;object-fit:cover">
                <?php else: ?>
                  <div class="circle circle-lg bg-light mx-auto mb-3"><span class="fe fe-user fe-24 text-muted"></span></div>
                <?php endif; ?>
                <p class="mb-1"><?= $h($staff['email'] ?? '') ?></p>
                <p class="text-muted mb-3"><?= $h($staff['mobile_number'] ?? '') ?></p>
                <div class="row text-center border-top pt-3">
                  <div class="col"><strong><?= $counts['leave'] ?></strong><br><small class="text-muted">Leave requests</small></div>
                  <div class="col"><strong><?= $counts['penalties'] ?></strong><br><small class="text-muted">Penalties</small></div>
                  <div class="col"><strong><?= $counts['payslips'] ?></strong><br><small class="text-muted">Payslips</small></div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-8">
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
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
