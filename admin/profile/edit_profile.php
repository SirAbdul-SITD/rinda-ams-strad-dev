<?php
// Admin portal > Profile: the signed-in admin changes their own contact, address, bank details
// and photo (as staffs/profile/edit_profile.php; the rules are in includes/hr-self.php).
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/hr-self.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
        $error = empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            ? 'That picture is too large: this server accepts at most ' . staff_files_ini_size('post_max_size') . ' at a time. Nothing was saved.'
            : 'Your session expired. Please refresh the page and try again.';
    } else {
        $error = hr_self_profile_save($pdo, (int) $user_id, $_POST, $_FILES['profile_image'] ?? null);
        if ($error === '') {
            $_SESSION['profile_saved'] = 1;
            header('Location: index.php');
            exit;
        }
    }
}
$me = hr_self_record($pdo, (int) $user_id);
if (!$me) {
    header('Location: index.php');
    exit;
}
// After a refused save the form keeps what was typed.
$val = fn(string $f) => $h($error !== '' && is_string($_POST[$f] ?? null) ? $_POST[$f] : ($me[$f] ?? ''));
$sections = [
    'Personal' => [['first_name', 'First name', 'text'], ['last_name', 'Last name', 'text'], ['email', 'Email (used to sign in)', 'email'],
        ['mobile_number', 'Mobile number', 'tel'], ['emergency_contact', 'Emergency contact number', 'tel']],
    'Address' => [['current_address', 'Current address', 'area'], ['permanent_address', 'Permanent address', 'area']],
    'Professional' => [['qualifications', 'Qualifications', 'area'], ['experience', 'Experience', 'area']],
    'Bank details (where your salary is paid)' => [['bank_name', 'Bank', 'text'], ['account_name', 'Account name', 'text'], ['account_number', 'Account number', 'text']],
];
$required = ['first_name', 'last_name', 'email', 'mobile_number'];

$pageTitle = 'Edit Profile';
require __DIR__ . '/../includes/page-top.php';
?>
      <div class="container-fluid">
        <div class="row">
          <div class="col-12 col-lg-8">
            <div class="phead"><h1 class="page-title">Edit Profile</h1></div>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>
            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
              <div class="card shadow mb-4">
                <div class="card-body d-flex flex-wrap align-items-center">
                  <img src="<?= $h(staff_photo_src($me)) ?>" alt="Your photo" class="rounded-circle mr-3 mb-2" style="width:80px;height:80px;object-fit:cover">
                  <div class="mb-2"><label for="profile_image">Photo</label>
                    <input type="file" class="form-control-file" id="profile_image" name="profile_image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
                </div>
              </div>
              <?php foreach ($sections as $title => $fields): ?>
                <div class="card shadow mb-4">
                  <div class="card-header"><strong><?= $h($title) ?></strong></div>
                  <div class="card-body"><div class="form-row">
                    <?php foreach ($fields as [$f, $label, $type]): ?>
                      <div class="form-group col-md-6">
                        <label for="<?= $f ?>"><?= $h($label) ?></label>
                        <?php if ($type === 'area'): ?><textarea class="form-control" id="<?= $f ?>" name="<?= $f ?>" rows="3"><?= $val($f) ?></textarea>
                        <?php else: ?><input type="<?= $type ?>" class="form-control" id="<?= $f ?>" name="<?= $f ?>" value="<?= $val($f) ?>"<?= in_array($f, $required, true) ? ' required' : '' ?><?= $f === 'account_number' ? ' inputmode="numeric" placeholder="10 digits"' : '' ?>><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                    <?= isset($fields[2]) && $fields[2][0] === 'account_number' ? bank_password_box($error !== '', 'col-12') : '' ?>
                  </div></div>
                </div>
              <?php endforeach; ?>
              <div class="mb-4"><button type="submit" class="btn btn-primary">Save changes</button> <a href="index.php" class="btn btn-secondary">Cancel</a></div>
            </form>
          </div>
        </div>
      </div>
<?php require __DIR__ . '/../includes/page-bottom.php';
