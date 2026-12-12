<?php
// My Account > Settings: change the signed-in super admin's password.
declare(strict_types=1);

$pageTitle  = 'Account Settings';
$activePage = 'settings';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/account-security.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['settings_flash'] ?? null;
unset($_SESSION['settings_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $stmt = $pdo->prepare('SELECT password FROM super_admin WHERE id = ?');
    $stmt->execute([(int) $user_id]);
    $hash = $stmt->fetchColumn();

    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['type' => 'danger', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($hash === false || !password_verify($current, (string) $hash)) {
        $flash = ['type' => 'danger', 'message' => 'Your current password is not correct.'];
    } elseif (password_verify($new, (string) $hash)) {
        $flash = ['type' => 'danger', 'message' => 'Choose a password different from the current one.'];
    } elseif (($problem = acct_password_problem($new, $confirm, (string) $email)) !== null) {
        // Same rules as the reset page: 8+ characters, letters and numbers, not the email address.
        $flash = ['type' => 'danger', 'message' => $problem];
    } else {
        // Also ends any reset links still waiting in an inbox.
        acct_set_password($pdo, 'super-admin', (int) $user_id, $new);
        session_regenerate_id(true);
        $_SESSION['settings_flash'] = ['type' => 'success', 'message' => 'Password changed.'];
        header('Location: settings.php');
        exit;
    }
}

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-6">
        <h2 class="h4 mb-3">Change Password</h2>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <form method="post" class="card shadow" autocomplete="off">
          <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <div class="form-group">
              <label for="current_password">Current password</label>
              <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
              <label for="new_password">New password</label>
              <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required autocomplete="new-password">
              <small class="form-text text-muted">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="form-group mb-0">
              <label for="confirm_password">Confirm new password</label>
              <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">Change password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
