<?php
// My orders: what was bought in the store, with size and number, the total and how far each order is.
require_once '../settings.php';
require_once __DIR__ . '/../includes/shop-page.php';
$page_title = 'My orders | ' . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php

$orders = $items = $extra = [];
$loadError = false;
$counts = ['Processing' => 0, 'Completed' => 0, 'Cancelled' => 0];
$show = '';
$most = isset($_GET['all']) ? 1000 : 20;
try {
    $st = $pdo->prepare("SELECT COALESCE(status, '') AS s, COUNT(*) AS n FROM orders WHERE parent_id = ? GROUP BY COALESCE(status, '')");
    $st->execute([(int) $user_id]);
    $counts = array_replace($counts, $st->fetchAll(PDO::FETCH_KEY_PAIR));
    $show = is_string($_GET['status'] ?? null) && isset($counts[$_GET['status']]) ? $_GET['status'] : '';
    $st = $pdo->prepare('SELECT * FROM orders WHERE parent_id = ?' . ($show !== '' ? ' AND status = ?' : '') . ' ORDER BY id DESC LIMIT ' . ($most + 1));
    $st->execute($show !== '' ? [(int) $user_id, $show] : [(int) $user_id]);
    $orders = $st->fetchAll(PDO::FETCH_ASSOC);
    $more = count($orders) > $most;
    $orders = array_slice($orders, 0, $most);
    $items = shop_order_items($pdo, array_column($orders, 'id'));
    $extra = shop_order_extras($pdo, array_column($orders, 'id'));
    $mayCancel = shop_parent_cancel_on($pdo);
} catch (PDOException $e) {
    error_log('parent orders: ' . $e->getMessage());
    $loadError = true;
}
$h = 'ui_e';
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= shop_page_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div><h1 class="page-title">My orders</h1></div>
          <div class="phead-actions"><a class="btn btn-secondary" href="store.php">Go to the store</a></div></div>
        <?= shop_flash_html(shop_flash(), $SCH) ?>
        <?php if ($loadError): ?>
          <div class="alert alert-danger">Your orders could not be loaded. Please try again later.</div>
        <?php elseif (!array_sum($counts)): ?>
          <section class="block"><?= ui_empty('No orders yet', 'What you order in the store is listed here.', 'shopping-bag', '<a class="btn btn-primary" href="store.php">Go to the store</a>') ?></section>
        <?php else: ?>
          <nav class="chips shop-kinds" aria-label="Show">
            <?php foreach (['' => array_sum($counts)] + array_diff_key($counts, ['' => 1]) as $s => $n): if (!$n && $s !== $show) { continue; } ?>
              <a class="chip" href="orders.php<?= $s === '' ? '' : '?status=' . rawurlencode((string) $s) ?>"<?= (string) $s === $show ? ' aria-current="page"' : '' ?>><?= $s === '' ? 'All' : $h($s) ?> <?= (int) $n ?></a>
            <?php endforeach; ?>
          </nav>
          <?php foreach ($orders as $o): $id = (int) $o['id']; $off = strcasecmp((string) $o['status'], 'Cancelled') === 0; $x = $extra[$id] ?? ['note' => '', 'cancelled_by' => '']; ?>
            <section class="block shop-order<?= $off ? ' is-off' : '' ?>" id="order<?= $id ?>">
              <header class="block-head">
                <div><h2>Order <?= $h($o['order_ref']) ?></h2><p><?= $h(date('j M Y, g:i a', strtotime((string) $o['purchase_date']))) ?></p></div>
                <div class="shop-marks"><?= shop_status_badge($o['status']) ?><?php if (!$off && shop_payment_unpaid($o['payment'])): ?><?= shop_payment_badge($o['payment']) ?><?php endif; ?></div>
              </header>
              <ul class="rows">
                <?php foreach ($items[$id] ?? [] as $i): ?>
                  <li><span class="row-main"><strong><?= $h($i['name']) ?></strong><small><?= $h(($i['size'] !== '' ? $i['size'] . ' · ' : '') . number_format($i['quantity']) . ' x ' . shop_money($i['price'])) ?></small></span>
                    <span class="row-end"><?= $h(shop_money($i['quantity'] * $i['price'])) ?></span></li>
                <?php endforeach; ?>
                <?php if (empty($items[$id])): ?><li><span class="row-main text-muted">The things of this order are no longer listed.</span></li><?php endif; ?>
                <?php if ($x['note'] !== ''): ?><li><span class="row-main"><small>Your note: <?= nl2br($h($x['note'])) ?></small></span></li><?php endif; ?>
              </ul>
              <div class="shop-total"><span>Total</span><span><?= $h(shop_money((float) $o['total'])) ?></span></div>
              <?php if ($off): ?>
                <div class="block-body text-muted"><?= $x['cancelled_by'] === 'parent' ? 'You cancelled this order.' : 'This order was cancelled.' ?> <?= shop_payment_unpaid($o['payment']) ? 'There is nothing to pay for it.' : 'If you have already paid, please ask the school.' ?></div>
              <?php elseif (shop_payment_unpaid($o['payment']) || $mayCancel && shop_parent_cancel_problem($o) === ''): ?>
                <div class="block-body">
                  <?php if (shop_payment_unpaid($o['payment'])): ?><p>Pay to <?= $h($SCH['bank_sentence']) ?>.</p><?php endif; ?>
                  <?php if ($mayCancel && shop_parent_cancel_problem($o) === ''): ?><a class="btn btn-secondary" href="cancel-order.php?id=<?= $id ?>">Cancel order</a><?php endif; ?>
                </div>
              <?php endif; ?>
            </section>
          <?php endforeach; ?>
          <?php if (!$orders): ?><section class="block"><?= ui_empty('Nothing here', 'You have no orders of this kind.', 'shopping-bag') ?></section><?php endif; ?>
          <?php if (!empty($more)): ?><p><a class="btn btn-secondary" href="orders.php?all=1<?= $show !== '' ? '&amp;status=' . rawurlencode($show) : '' ?>">Show older orders</a></p><?php endif; ?>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>
