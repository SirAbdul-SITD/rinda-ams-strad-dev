<?php
// My Account > Profile: the signed-in super admin's name and email.
declare(strict_types=1);

$pageTitle  = 'My profile';
$activePage = 'profile';
require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['profile_flash'] ?? null;
unset($_SESSION['profile_flash']);

$stmt = $pdo->prepare('SELECT id, first_name, last_name, email, type, create_datetime FROM super_admin WHERE id = ?');
$stmt->execute([(int) $user_id]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);

if ($me && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim((string) ($_POST['first_name'] ?? ''));
    $last  = trim((string) ($_POST['last_name'] ?? ''));
    $mail  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $passwordOk = function () use ($pdo, $me): bool {
        $current = $_POST['current_password'] ?? '';
        $st = $pdo->prepare('SELECT password FROM super_admin WHERE id = ?');
        $st->execute([$me['id']]);
        $hash = $st->fetchColumn();
        return is_string($current) && $current !== '' && $hash !== false && password_verify($current, (string) $hash);
    };
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['type' => 'danger', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($first === '' || $last === '') {
        $flash = ['type' => 'danger', 'message' => 'First and last name are required.'];
    } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $flash = ['type' => 'danger', 'message' => 'Enter a valid email address.'];
    } elseif ($mail !== mb_strtolower(trim((string) $me['email'])) && !$passwordOk()) {
        // The email is the sign-in name and where password-reset links go: changing it
        // needs the current password, so an unattended signed-in screen is not enough.
        $flash = ['type' => 'danger', 'message' => !is_string($_POST['current_password'] ?? null) || $_POST['current_password'] === ''
            ? 'To change the email address, also enter your current password.'
            : 'The current password is not correct, so the email address was not changed.'];
    } else {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM super_admin WHERE email = ? AND id <> ?');
        $dup->execute([$mail, $me['id']]);
        if ($dup->fetchColumn() > 0) {
            $flash = ['type' => 'danger', 'message' => 'Another account already uses that email.'];
        } else {
            $pdo->prepare('UPDATE super_admin SET first_name = ?, last_name = ?, email = ? WHERE id = ?')
                ->execute([$first, $last, $mail, $me['id']]);
            $_SESSION['first_name'] = $first;
            $_SESSION['last_name'] = $last;
            $_SESSION['email'] = $mail;
            $_SESSION['profile_flash'] = ['type' => 'success', 'message' => 'Profile updated.'];
            header('Location: index.php');
            exit;
        }
    }
    $me = array_merge($me, ['first_name' => $first, 'last_name' => $last, 'email' => $mail]);
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-lg-8">
        <div class="phead"><h1 class="page-title">My profile</h1></div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?php if (!$me): ?>
          <div class="alert alert-warning">Your account could not be found. Please log out and sign in again.</div>
        <?php else: ?>
          <form method="post" class="card shadow">
            <div class="card-body">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="first_name">First name</label>
                  <input type="text" class="form-control" id="first_name" name="first_name" required value="<?= $h($me['first_name']) ?>">
                </div>
                <div class="form-group col-md-6">
                  <label for="last_name">Last name</label>
                  <input type="text" class="form-control" id="last_name" name="last_name" required value="<?= $h($me['last_name']) ?>">
                </div>
              </div>
              <div class="form-group">
                <label for="email">Email (used to sign in)</label>
                <input type="email" class="form-control" id="email" name="email" required value="<?= $h($me['email']) ?>">
              </div>
              <div class="form-group">
                <label for="current_password">Current password <span class="text-muted small">(only needed to change the email address)</span></label>
                <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password">
              </div>
              <p class="text-muted small mb-0">Account type: <?= $me['type'] === 'super_admin' ? 'Main super admin' : (bursar_active() ? 'Bursar' : $h($me['type'])) ?> · Created <?= $h(date('j M Y', strtotime((string) $me['create_datetime']))) ?></p>
            </div>
            <div class="card-footer d-flex justify-content-between">
              <a href="settings.php" class="btn btn-outline-secondary">Change password</a>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
