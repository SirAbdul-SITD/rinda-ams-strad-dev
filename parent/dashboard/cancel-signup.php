<?php
// A school service > Cancel sign-up: asks first, then takes back a sign-up this parent made today. ?id= (of service_parent_signups)
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/own-signup.php';

$id = $_POST['id'] ?? $_GET['id'] ?? 0;
$id = is_scalar($id) ? (int) $id : 0;
$mine = array_column(service_signup_mine($pdo, (int) $user_id), null, 'id');
$g = $mine[$id] ?? null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
        $error = 'You were away for a while. Nothing was changed. Please try again.';
    } else {
        $r = service_signup_cancel($pdo, $id, (int) $user_id, (string) $full_name);
        if ($r['ok']) {
            parent_service_back($r['kind'], true, $r['message'], $r['student_id']);
        }
        $error = $r['message'];
        $g = null;
    }
}
$names = ['islamiyyah' => 'Islamiyyah'];
$service = $g ? ($names[$g['kind']] ?? parent_service($g['kind'])['name']) : '';
$page_title = 'Cancel sign-up | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Cancel sign-up', 'back' => $g ? 'dashboard/' . $g['kind'] . '.php' : 'dashboard/index.php']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div><h1 class="page-title"><?= $g ? 'Cancel this sign-up?' : 'Cancel sign-up' ?></h1></div></div>
        <?php if ($error !== ''): ?><div class="alert alert-warning" role="alert"><?= ui_e($error) ?></div><?php endif; ?>
        <?php if ($g): ?>
          <section class="block">
            <ul class="rows">
              <li><span class="row-main"><strong><?= ui_e($service) ?></strong><small><?= ui_e(implode(' · ', array_filter([$g['student'], $g['what']]))) ?></small></span>
                <span class="row-end"><strong><?= ui_e(fee_money($g['amount'])) ?></strong></span></li>
            </ul>
            <form method="post" action="cancel-signup.php" class="block-body pt-3">
              <input type="hidden" name="csrf_token" value="<?= ui_e($_SESSION['csrf_token'] ?? '') ?>">
              <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
              <p><?= ui_e($g['student']) ?> will not have it, and you do not pay for it. You can sign up again later.</p>
              <div class="btn-row">
                <button type="submit" class="btn btn-danger">Yes, cancel it</button>
                <a class="btn btn-secondary" href="<?= ui_e($g['kind']) ?>.php">Keep it</a>
              </div>
            </form>
          </section>
        <?php else: ?>
          <section class="block"><?= ui_empty('There is no sign-up to cancel', 'You can cancel a sign-up you made yourself, on the same day and before anything is paid. For anything else, send the school a message.', 'calendar',
              '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>
