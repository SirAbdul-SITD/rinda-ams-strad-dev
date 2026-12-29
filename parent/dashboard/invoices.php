<?php
// Fees: what each child owes, one tap away from that child's invoices and how to pay.
require('../settings.php');
require_once __DIR__ . '/../includes/children.php';
$page_title = "Fees | " . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php

$loadError = false;
$owed = null;
$kids = [];
try {
  $kids = parent_children($pdo, (int) $user_id);
  $owed = parent_owed($pdo, (int) $user_id, array_column($kids, 'id'), (string) $curr_session, (int) $term);
} catch (Throwable $e) {
  // The details go to the server log, not to the page.
  error_log('parent invoices: ' . $e->getMessage());
  $loadError = !$kids;
}
if (count($kids) === 1) {
  header('Location: invoice.php?child=' . (int) $kids[0]['id']);
  exit();
}
$total = $owed ? array_sum(array_column($owed, 'sum')) : 0;
$later = $owed ? array_sum(array_column($owed, 'later')) : 0; // for terms that have not begun
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">Fees</h1>
          <p><?= $later > 0 ? 'Due now for all your children: <strong>₦' . number_format($total - $later, 2) . '</strong>. Later terms: ₦' . number_format($later, 2) . '. Choose a child to see how to pay.'
            : ($total > 0 ? 'To pay for all your children: <strong>₦' . number_format($total, 2) . '</strong>. Choose a child to see how to pay.' : 'Choose a child to see their invoices and receipts.') ?></p>
        </div><?php if ($total > 0): ?><div class="phead-actions"><a class="btn btn-primary" href="i-have-paid.php">I have paid</a></div><?php endif; ?></div>
        <?php if ($loadError): ?>
          <div class="alert alert-danger">This information could not be loaded. Please try again later.</div>
        <?php else: ?>
          <?= parent_children_rows($kids, fn($k) => 'invoice.php?child=' . (int) $k['id'], function ($k) use ($owed) {
            if ($owed === null) {
              return '';
            }
            $later = $owed[(int) $k['id']]['later'] ?? 0;
            $due = ($owed[(int) $k['id']]['sum'] ?? 0) - $later;
            $naira = static fn($v) => '₦' . number_format($v, fmod($v, 1) ? 2 : 0);
            if ($later > 0) {
              return '<span class="row-end"><strong>' . $naira($due) . '</strong><small class="d-block">due now</small><small class="d-block">' . $naira($later) . ' later</small></span>';
            }
            return $due > 0 ? '<span class="row-end"><strong>' . $naira($due) . '</strong><small class="d-block">to pay</small></span>' : '<span class="badge badge-success">Nothing to pay</span>';
          }) ?>
          <?php require_once __DIR__ . '/../../includes/family-receipt.php'; ?>
          <?= family_receipt_list($pdo, (int) $user_id) ?>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>
