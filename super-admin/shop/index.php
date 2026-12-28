<?php
// Shop dashboard: sales this month, orders waiting to be fulfilled, stock
// running low, best sellers and the latest orders from parents.
declare(strict_types=1);

$pageTitle  = 'Shop Dashboard';
$activePage = 'shop-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';

$h = 'dash_h';
$money = fn($v) => '₦' . number_format((float) $v, 0);
require_once __DIR__ . '/../../includes/shop-stock.php'; // SHOP_LOW_STOCK

$thisMonth = date('Y-m');
$lastMonth = date('Y-m', strtotime('first day of last month'));
// purchase_date is when the parent ordered; order_date moves with every later change of the order.
$monthSales = function (string $ym) use ($pdo): array {
    return dash_rows($pdo,
        "SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total FROM orders
          WHERE DATE_FORMAT(purchase_date, '%Y-%m') = ? AND LOWER(status) <> 'cancelled'", [$ym])[0] ?? ['n' => 0, 'total' => 0];
};
$now = $monthSales($thisMonth);
$prev = $monthSales($lastMonth);
$change = (float) $prev['total'] > 0 ? round(((float) $now['total'] - (float) $prev['total']) / (float) $prev['total'] * 100) : null;

$statusRows = dash_rows($pdo, 'SELECT status, COUNT(*) AS n FROM orders GROUP BY status ORDER BY n DESC');
$processing = 0;
foreach ($statusRows as $r) {
    if (strcasecmp((string) $r['status'], 'Processing') === 0) $processing += (int) $r['n'];
}
$allTime = dash_rows($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total FROM orders WHERE LOWER(status) <> 'cancelled'")[0] ?? ['n' => 0, 'total' => 0];

$products = dash_int($pdo, 'SELECT COUNT(*) FROM products');
$lowStock = dash_rows($pdo,
    'SELECT p.name, p.quantity_available, p.price, c.category_name
       FROM products p LEFT JOIN product_categories c ON c.category_id = p.category_id
      WHERE p.quantity_available <= ? ORDER BY p.quantity_available, p.name LIMIT 8', [SHOP_LOW_STOCK]);
$outOfStock = count(array_filter($lowStock, fn($p) => (int) $p['quantity_available'] <= 0));
$emptyCategories = dash_int($pdo,
    'SELECT COUNT(*) FROM product_categories c WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.category_id)');

// Last 12 months of sales
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $months[date('Y-m', strtotime("first day of -$i months"))] = ['total' => 0.0, 'n' => 0];
}
foreach (dash_rows($pdo,
    "SELECT DATE_FORMAT(purchase_date, '%Y-%m') AS ym, COUNT(*) AS n, COALESCE(SUM(total), 0) AS total
       FROM orders WHERE purchase_date >= ? AND LOWER(status) <> 'cancelled' GROUP BY ym", [array_key_first($months) . '-01']) as $r) {
    if (isset($months[$r['ym']])) $months[$r['ym']] = ['total' => (float) $r['total'], 'n' => (int) $r['n']];
}

$topProducts = dash_rows($pdo,
    "SELECT p.name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price_at_purchase) AS revenue
       FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
      WHERE o.purchase_date >= CURDATE() - INTERVAL 12 MONTH AND LOWER(o.status) <> 'cancelled'
      GROUP BY p.id ORDER BY qty DESC LIMIT 6");
$recentOrders = dash_rows($pdo, 'SELECT order_ref, name, total, status, purchase_date FROM orders ORDER BY id DESC LIMIT 7');

$attention = [];
if ($processing) {
    $attention[] = ['level' => 'warning', 'icon' => 'package', 'href' => 'orders.php', 'text' => dash_plural($processing, 'order') . ' still processing (to hand over to parents)'];
}
if ($outOfStock) {
    $attention[] = ['level' => 'danger', 'icon' => 'x-circle', 'href' => 'products.php', 'text' => dash_plural($outOfStock, 'product') . ' out of stock'];
}
if (count($lowStock) > $outOfStock) {
    $attention[] = ['level' => 'info', 'icon' => 'alert-circle', 'href' => 'products.php', 'text' => dash_plural(count($lowStock) - $outOfStock, 'product') . ' with ' . SHOP_LOW_STOCK . ' or fewer left'];
}
if ($products === 0) {
    $attention[] = ['level' => 'info', 'icon' => 'plus-circle', 'href' => 'products.php', 'text' => 'No products yet, so parents have nothing to order'];
}
if ($emptyCategories) {
    $attention[] = ['level' => 'info', 'icon' => 'tag', 'href' => 'categories.php', 'text' => dash_plural($emptyCategories, 'category', 'categories') . ' with no products'];
}

$statusBadge = function (string $s) use ($h): string {
    $tone = strcasecmp($s, 'Completed') === 0 ? 'success' : (strcasecmp($s, 'Cancelled') === 0 ? 'secondary' : 'warning');
    return '<span class="badge badge-pill badge-' . $tone . '">' . $h($s) . '</span>';
};

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Shop', date('l, j F Y')) ?>

        <div class="stats is-4">
          <?= dash_kpi('Sales · ' . date('F'), $money($now['total']), $change === null ? dash_plural((int) $now['n'], 'order') : ($change >= 0 ? '+' : '') . $change . '% on ' . date('F', strtotime($lastMonth . '-01')), 'trending-up', 'success', 'orders.php') ?>
          <?= dash_kpi('To fulfil', number_format($processing), 'Orders still processing', 'package', $processing ? 'warning' : 'success', 'orders.php') ?>
          <?= dash_kpi('Products', number_format($products), $outOfStock ? dash_plural($outOfStock, 'product') . ' out of stock' : 'In the shop', 'shopping-bag', 'primary', 'products.php') ?>
          <?= dash_kpi('All-time sales', $money($allTime['total']), dash_plural((int) $allTime['n'], 'order'), 'dollar-sign', 'info', 'orders.php') ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick([
              ['orders.php', 'package', 'Orders', 'text-warning'],
              ['products.php', 'shopping-bag', 'Products', 'text-primary'],
              ['categories.php', 'tag', 'Categories', 'text-success'],
          ]) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Sales, last 12 months', 'col-lg-8', 'orders.php', 'All orders') ?>
            <div class="card-body"><div class="chart-box"><canvas id="salesChart"></canvas></div></div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Best sellers', 'col-lg-4', '', '', 'last 12 months') ?>
            <div class="list-group list-group-flush">
              <?php if (!$topProducts) echo dash_empty('No sales in the last 12 months.'); ?>
              <?php foreach ($topProducts as $p):
                  echo dash_row((string) $p['name'], $money($p['revenue']), '<strong>' . number_format((int) $p['qty']) . '</strong> <small class="text-muted">sold</small>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Latest orders', 'col-lg-7', 'orders.php', 'All orders') ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Order</th><th>Parent</th><th class="text-right">Total</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                  <?php if (!$recentOrders): ?><tr><td colspan="5" class="text-center text-muted py-3">No orders yet.</td></tr><?php endif; ?>
                  <?php foreach ($recentOrders as $o): ?>
                    <tr>
                      <td><?= $h($o['order_ref']) ?></td>
                      <td class="text-truncate" style="max-width:180px"><?= $h($o['name']) ?></td>
                      <td class="text-right"><?= $h($money($o['total'])) ?></td>
                      <td><?= $statusBadge((string) $o['status']) ?></td>
                      <td class="text-nowrap"><?= $o['purchase_date'] ? $h(date('j M Y', strtotime((string) $o['purchase_date']))) : '' ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Low stock', 'col-lg-5', 'products.php', 'Products') ?>
            <div class="list-group list-group-flush">
              <?php if (!$lowStock) echo dash_empty('Nothing is running low.'); ?>
              <?php foreach ($lowStock as $p):
                  $q = (int) $p['quantity_available'];
                  echo dash_row((string) $p['name'], (string) ($p['category_name'] ?? ''),
                      '<span class="badge badge-pill badge-' . ($q <= 0 ? 'danger">Out of stock' : 'warning">' . $q . ' left') . '</span>', 'products.php');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
$chart = [
    'labels' => array_map(fn($ym) => date('M Y', strtotime($ym . '-01')), array_keys($months)),
    'total' => array_map(fn($m) => round($m['total'], 2), array_values($months)),
];
$extraScripts = dash_chart_js() . '<script>(function(){var d=' . dash_json($chart) . ';'
    . "DashChart.bar('salesChart', d.labels, [{label:'Sales', data:d.total, backgroundColor:base.primaryColor}], {money:true});"
    . '})();</script>';
require_once __DIR__ . '/../includes/foot.php';
