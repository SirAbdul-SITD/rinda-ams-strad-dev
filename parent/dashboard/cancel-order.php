<?php
// My orders > Cancel order: asks first, then takes back an order that is not paid and not handled yet. ?id= (of orders)
require_once '../settings.php';
require_once __DIR__ . '/../includes/shop-page.php';

$id = $_POST['id'] ?? $_GET['id'] ?? 0;
$id = is_scalar($id) ? (int) $id : 0;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!shop_token_ok()) {
        $error = 'You were away for a while. Nothing was changed. Please try again.';
    } else {
        $r = shop_own_cancel($pdo, $id, (int) $user_id, (string) $full_name);
        shop_flash($r['ok'], $r['message']);
        header('Location: orders.php', true, 303);
        exit;
    }
}
$order = shop_own_order($pdo, $id, (int) $user_id);
$why = !$order ? 'This order is not available.' : (shop_parent_cancel_on($pdo) ? shop_parent_cancel_problem($order) : 'Orders cannot be cancelled here. Please ask the school.');
$items = $order ? shop_order_items($pdo, [$id])[$id] ?? [] : [];
$page_title = 'Cancel order | ' . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= shop_page_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Cancel order', 'back' => 'dashboard/orders.php']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div><h1 class="page-title"><?= $why === '' ? 'Cancel this order?' : 'Cancel order' ?></h1></div></div>
        <?php if ($error !== ''): ?><div class="alert alert-warning" role="alert"><?= ui_e($error) ?></div><?php endif; ?>
        <?php if ($why !== ''): ?>
          <section class="block"><?= ui_empty('This order cannot be cancelled', $why, 'shopping-bag', '<a class="btn btn-primary" href="orders.php">My orders</a>') ?></section>
        <?php else: ?>
          <section class="block">
            <header class="block-head"><h2>Order <?= ui_e($order['order_ref']) ?></h2></header>
            <ul class="rows">
              <?php foreach ($items as $i): ?><li><span class="row-main"><?= ui_e(shop_item_text($i)) ?></span></li><?php endforeach; ?>
            </ul>
            <div class="shop-total"><span>Total</span><span><?= ui_e(shop_money((float) $order['total'])) ?></span></div>
            <form method="post" action="cancel-order.php" class="block-body">
              <?= shop_csrf() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <p>The whole order is cancelled and you do not pay for it. If you have already sent the money, keep the order and ask the school instead.</p>
              <div class="btn-row">
                <button type="submit" class="btn btn-danger">Yes, cancel it</button>
                <a class="btn btn-secondary" href="orders.php">Keep it</a>
              </div>
            </form>
          </section>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>
