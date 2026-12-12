<?php
// HR > Staff > View: one staff member's profile.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/staff-lookup.php';
require_once __DIR__ . '/../../includes/account-security.php';
require_once __DIR__ . '/../../includes/staff-files.php';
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
        'Salary' => $staff['salary'] !== null ? '₦' . number_format((float) $staff['salary'], 2) : null,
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
$filesFlash = $_SESSION['staff_files_flash'] ?? null;
unset($_SESSION['staff_files_flash']);
$docs = staff_docs_list($pdo, (int) $staff['id']);
$hasPhoto = !empty($staff['profile_image']) && is_file(staff_files_root() . '/staff-profiles/' . basename((string) $staff['profile_image']));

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
        <?php if ($loginError): ?><div class="alert alert-danger"><?= $h($loginError) ?></div><?php endif; ?>
        <?php if ($filesFlash): ?><div class="alert alert-<?= $h($filesFlash[0]) ?>"><?= $h($filesFlash[1]) ?></div><?php endif; ?>
        <div class="row">
          <div class="col-lg-4 mb-4"><div class="row">
          <div class="col-md-6 col-lg-12 mb-4 mb-lg-0">
            <div class="card shadow text-center h-100">
              <div class="card-body">
                <div id="photo">
                  <img src="<?= $h(staff_photo_src($staff)) ?>" alt="Photo of <?= $h($staff['first_name']) ?>" class="rounded-circle mb-2" style="width:96px;height:96px;object-fit:cover">
                  <form method="post" action="staff-files.php" enctype="multipart/form-data" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
                    <input type="hidden" name="action" value="photo">
                    <label class="btn btn-sm btn-outline-primary mb-0">
                      <span class="fe fe-camera mr-1"></span><?= $hasPhoto ? 'Change photo' : 'Upload photo' ?>
                      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" onchange="if (this.files.length) this.form.submit()">
                    </label>
                    <?php if ($hasPhoto): ?>
                      <button type="submit" name="action" value="photo_remove" class="btn btn-sm btn-link text-danger" onclick="return confirm('Remove this photo?')">Remove</button>
                    <?php endif; ?>
                  </form>
                </div>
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

            <div class="card shadow mb-4" id="documents">
              <div class="card-header d-flex align-items-center">
                <strong>Documents</strong>
                <span class="badge badge-light ml-2"><?= count($docs) ?></span>
              </div>
              <div class="card-body">
                <?php if ($docs): ?>
                  <div class="table-responsive">
                    <table class="table table-sm table-hover mb-3">
                      <thead><tr><th>Document</th><th class="d-none d-md-table-cell">File</th><th class="text-nowrap">Added</th><th></th></tr></thead>
                      <tbody>
                        <?php foreach ($docs as $d): $canView = in_array($d['mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true); ?>
                          <tr>
                            <td><span class="fe fe-file-text text-muted mr-1"></span><?= $h($d['title']) ?></td>
                            <td class="d-none d-md-table-cell small text-muted text-break"><?= $h($d['original_name']) ?> &middot; <?= $h(staff_doc_size((int) $d['size'])) ?></td>
                            <td class="small text-nowrap"><?= $h(date('j M Y', strtotime((string) $d['created_at']))) ?></td>
                            <td class="text-right text-nowrap">
                              <?php if ($canView): ?><a class="btn btn-sm btn-link px-1" href="staff-files.php?doc=<?= (int) $d['id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a><?php endif; ?>
                              <a class="btn btn-sm btn-link px-1" href="staff-files.php?doc=<?= (int) $d['id'] ?>">Download</a>
                              <form method="post" action="staff-files.php" class="d-inline" onsubmit="return confirm('Delete <?= $h(addslashes((string) $d['title'])) ?>? This cannot be undone.')">
                                <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
                                <input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>">
                                <button type="submit" name="action" value="doc_delete" class="btn btn-sm btn-link text-danger px-1">Delete</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php else: ?>
                  <p class="text-muted">No documents yet. Add the CV, application letter, certificates, ID or anything else HR keeps on file.</p>
                <?php endif; ?>
                <form method="post" action="staff-files.php" enctype="multipart/form-data">
                  <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
                  <input type="hidden" name="action" value="docs">
                  <div class="form-row align-items-end">
                    <div class="form-group col-md-5 mb-2">
                      <label for="doc-title" class="small mb-1">Name (optional)</label>
                      <input type="text" id="doc-title" name="title" maxlength="150" class="form-control form-control-sm" placeholder="e.g. CV, NYSC certificate">
                    </div>
                    <div class="form-group col-md-5 mb-2">
                      <label for="doc-files" class="small mb-1">Files</label>
                      <input type="file" id="doc-files" name="documents[]" multiple required class="form-control-file form-control-sm"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="form-group col-md-2 mb-2">
                      <button type="submit" class="btn btn-sm btn-primary btn-block"><span class="fe fe-upload mr-1"></span>Upload</button>
                    </div>
                  </div>
                  <small class="text-muted">PDF, Word, Excel or pictures, up to 10MB each. When several files are chosen, each is named after its file.</small>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
