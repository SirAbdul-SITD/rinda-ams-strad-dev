<?php
// Academics > Staff > profile. Contact and employment details only; salary, bank
// details and sign-in stay in the super-admin HR module. Photo and documents
// follow the "Staff photos and documents" switch in super-admin Settings > Permissions.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/staff-files-ui.php';
require_once __DIR__ . '/../../super-admin/hr/staff-lookup.php';

$staff = load_staff($pdo, (int) ($_GET['id'] ?? 0));
if (!$staff) {
    header('Location: staffs.php');
    exit;
}
$canFiles = admin_can($pdo, 'staff_files');
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$show = fn($v) => ($v === null || $v === '' || $v === '0000-00-00') ? '<span class="text-muted">—</span>' : nl2br($h($v));

// Classes and subjects this person teaches, if any.
$st = $pdo->prepare("SELECT TRIM(c.class) AS class, a.pos FROM assigned_classes a JOIN classes c ON c.id = a.class_id
    WHERE a.teacher_id = ? ORDER BY c.section_id, c.class");
$st->execute([(int) $staff['id']]);
$classes = $st->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("SELECT TRIM(s.subject) AS subject, TRIM(c.class) AS class FROM subjects s LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.assigned = ? ORDER BY c.section_id, c.class, s.subject");
$st->execute([(int) $staff['id']]);
$subjects = $st->fetchAll(PDO::FETCH_ASSOC);

$sections = [
    'Contact' => [
        'Email' => $staff['email'], 'Mobile Number' => $staff['mobile_number'], 'Emergency Contact' => $staff['emergency_contact'],
        'Current Address' => $staff['current_address'],
    ],
    'Employment' => [
        'Department' => $staff['department'], 'Designation' => $staff['designation'], 'Employment Date' => $staff['employment_date'],
        'Contract Type' => $staff['contract_type'], 'Qualifications' => $staff['qualifications'], 'Experience' => $staff['experience'],
    ],
];

$pageTitle = trim($staff['first_name'] . ' ' . $staff['last_name']) . ' - Staff';
$sidebarFile = __DIR__ . '/sidebar.php';
$extraHead = '<style>.tag-wrap{white-space:normal;text-align:left;line-height:1.4;max-width:100%;overflow-wrap:anywhere}</style>';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="container-fluid">
  <div class="row justify-content-center">
    <div class="col-12 col-xl-10">
      <div class="my-3">
        <a href="staffs.php" class="text-muted small"><span class="fe fe-arrow-left mr-1"></span>Staff</a>
        <h3 class="page-title mb-0 mt-1"><?= $h($staff['first_name'] . ' ' . $staff['last_name']) ?></h3>
        <p class="text-muted mb-0">
          <?= $h($staff['designation'] ?: 'No designation') ?><?= $staff['department'] ? ' &middot; ' . $h($staff['department']) : '' ?>
          &nbsp;<span class="badge badge-<?= (int) $staff['status'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $staff['status'] === 1 ? 'Active' : 'Inactive' ?></span>
        </p>
      </div>
      <?= staff_files_flash_html() ?>
      <div class="row">
        <div class="col-lg-4 mb-4">
          <div class="card shadow text-center mb-4">
            <div class="card-body">
              <?= staff_photo_block($staff, $canFiles) ?>
              <p class="mb-1 text-break"><?= $h($staff['email'] ?? '') ?></p>
              <p class="text-muted mb-0"><?= $h($staff['mobile_number'] ?? '') ?></p>
            </div>
          </div>
          <div class="card shadow">
            <div class="card-header"><strong>Teaching</strong></div>
            <div class="card-body">
              <p class="small text-muted mb-1">Class teacher</p>
              <p class="mb-3">
                <?php if ($classes): foreach ($classes as $c): ?>
                  <span class="badge badge-light mr-1 mb-1 tag-wrap"><?= $h($c['class']) ?><?= (int) $c['pos'] === 2 ? ' (assistant)' : '' ?></span>
                <?php endforeach; else: ?><span class="text-muted">—</span><?php endif; ?>
              </p>
              <p class="small text-muted mb-1">Subjects</p>
              <p class="mb-0">
                <?php if ($subjects): foreach ($subjects as $s): ?>
                  <span class="badge badge-light mr-1 mb-1 tag-wrap"><?= $h($s['subject']) ?><?= $s['class'] ? ' · ' . $h($s['class']) : '' ?></span>
                <?php endforeach; else: ?><span class="text-muted">—</span><?php endif; ?>
              </p>
            </div>
          </div>
        </div>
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
          <?php if ($canFiles): ?>
            <?= staff_docs_card($pdo, $staff, true) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/page-bottom.php';
