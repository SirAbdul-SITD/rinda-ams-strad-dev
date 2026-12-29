<?php
// Shop > Orders: what parents ordered, with size and number. Cancelled orders have a tab of their own.
// ?status= one kind, ?q= search, ?page=, ?part=1 only the list (the search box loads it while somebody types).
$pageTitle = 'Orders - Shop';
$activePage = 'orders';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/shop-orders.php';
require_once __DIR__ . '/../../includes/shop-sizes.php';
const ORDERS_PER = 50;

$get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$h = 'ui_e';
$q = mb_substr($get('q'), 0, 80);
// One tab for each status in use, with its count.
$counts = $pdo->query("SELECT COALESCE(status, '') AS s, COUNT(*) AS n FROM orders GROUP BY COALESCE(status, '')")->fetchAll(PDO::FETCH_KEY_PAIR);
$counts = array_replace(['Processing' => 0, 'Completed' => 0, 'Cancelled' => 0], $counts);
$show = isset($counts[$get('status')]) ? $get('status') : '';
$tabs = ['' => array_sum($counts) - $counts['Cancelled']] + array_diff_key($counts, ['' => 1, 'Cancelled' => 1]) + ['Cancelled' => $counts['Cancelled']];

$where = $args = [];
if ($q !== '') { // dates are found as shown, "24 Nov 2026", or as 2026-11-24
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = "(o.order_ref LIKE ? OR o.purchase_date LIKE ? OR DATE_FORMAT(o.purchase_date, '%e %b %Y') LIKE ? OR o.name LIKE ? OR o.phone LIKE ? OR REPLACE(o.total, ',', '') LIKE ? OR o.payment LIKE ? OR o.status LIKE ?
        OR EXISTS (SELECT 1 FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = o.id AND p.name LIKE ?)"
        . (shop_tables_ready($pdo) ? ' OR EXISTS (SELECT 1 FROM order_items i JOIN order_item_sizes z ON z.order_item_id = i.id WHERE i.order_id = o.id AND z.label LIKE ?)' : '') . ')';
    $args = array_merge(array_fill(0, 5, $like), ['%' . addcslashes(str_replace([',', '₦', ' '], '', $q), '%_\\') . '%'], array_fill(0, shop_tables_ready($pdo) ? 4 : 3, $like));
}
$found = static function (string $status) use ($pdo, $where, $args): int {
    $w = array_merge($where, [$status === '' ? "COALESCE(o.status, '') <> 'Cancelled'" : 'o.status = ?']);
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders o WHERE ' . implode(' AND ', $w));
    $st->execute($status === '' ? $args : array_merge($args, [$status]));
    return (int) $st->fetchColumn();
};
$total = $found($show);
$page = min(max(1, (int) $get('page')), max(1, (int) ceil($total / ORDERS_PER)));
$st = $pdo->prepare('SELECT o.* FROM orders o WHERE ' . implode(' AND ', array_merge($where, [$show === '' ? "COALESCE(o.status, '') <> 'Cancelled'" : 'o.status = ?']))
    . ' ORDER BY o.id DESC LIMIT ' . ORDERS_PER . ' OFFSET ' . ($page - 1) * ORDERS_PER);
$st->execute($show === '' ? $args : array_merge($args, [$show]));
$orders = $st->fetchAll(PDO::FETCH_ASSOC);
$items = shop_order_items($pdo, array_column($orders, 'id'));
$extra = shop_order_extras($pdo, array_column($orders, 'id'));
$off = $show === '' ? ($q === '' ? $counts['Cancelled'] : $found('Cancelled')) : 0;
$to = static fn(array $p): string => 'orders.php' . (($p = array_filter($p, static fn($v) => $v !== '' && $v !== 1)) ? '?' . http_build_query($p) : '');

ob_start();
if (!$orders) {
    echo '<section class="block">' . ($q !== '' ? ui_empty('No orders found', 'Nothing here fits "' . $q . '". Try the order number, the name of the parent or a product.', 'search')
        : ui_empty($show === 'Cancelled' ? 'No cancelled orders' : 'No orders yet', $show === 'Cancelled' ? 'Orders that you or a parent cancel are listed here.' : 'When a parent orders something in the store, it is listed here.', 'shopping-bag')) . '</section>';
} else { ?>
  <table class="table border table-hover bg-white sum-wrap" id="ordersTable" data-title="Parent" data-sum="<?= bursar_active() ? 'Things,Total,Payment' : 'Things,Total,Status' ?>">
    <thead><tr><th>Order</th><th>Parent</th><th>Things</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): $id = (int) $o['id']; $x = $extra[$id] ?? ['note' => '', 'cancelled_by' => '', 'cancelled_at' => null]; $unpaid = shop_payment_unpaid($o['payment']); ?>
        <tr>
          <td><strong><?= $h($o['order_ref']) ?></strong><small class="d-block text-muted text-nowrap" title="<?= $h($o['purchase_date']) ?>"><?= $h(date('j M Y', strtotime((string) $o['purchase_date']))) ?></small></td>
          <td><?= $h($o['name']) ?><?php if (trim((string) $o['phone']) !== ''): ?><small class="d-block text-muted"><?= $h($o['phone']) ?></small><?php endif; ?></td>
          <td class="order-things" data-says="<?= $h(implode(', ', array_map('shop_item_text', $items[$id] ?? [])) ?: 'Not listed') ?><?= $x['note'] !== '' ? $h('. Note: ' . preg_replace('/\s+/u', ' ', $x['note'])) : '' ?>">
            <?php foreach ($items[$id] ?? [] as $n => $i): ?><div><?= $n ? '<span class="sr-only">, </span>' : '' ?><?= $h(shop_item_text($i)) ?></div><?php endforeach; ?>
            <?php if (empty($items[$id])): ?><span class="text-muted">Not listed</span><?php endif; ?>
            <?php if ($x['note'] !== ''): ?><small class="d-block text-muted"><span class="sr-only">. </span>Note: <?= nl2br($h($x['note'])) ?></small><?php endif; ?>
          </td>
          <td class="text-nowrap">₦<?= number_format((float) $o['total'], 2) ?></td>
          <td><?= shop_payment_badge($o['payment']) ?></td>
          <td><?= shop_status_badge($o['status']) ?><?php if (strcasecmp((string) $o['status'], 'Cancelled') === 0 && $x['cancelled_by'] !== ''): ?><small class="d-block text-muted"><?= $x['cancelled_by'] === 'parent' ? 'by the parent' : 'by the school' ?>, <?= $h(date('j M', strtotime((string) $x['cancelled_at']))) ?></small><?php endif; ?></td>
          <td>
            <div class="dropdown">
              <button class="btn btn-sm dropdown-toggle more-vertical" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
              <div class="dropdown-menu dropdown-menu-right" data-order="<?= $id ?>" data-status="<?= $h($o['status']) ?>" data-payment="<?= $h($o['payment']) ?>">
                <button type="button" class="dropdown-item view-items-link">See the order</button>
                <?php if (!bursar_active()): ?><button type="button" class="dropdown-item change-status-link">Change status</button><?php endif; ?>
                <button type="button" class="dropdown-item change-payment-link"><?= $unpaid ? 'Mark as paid' : 'Change payment' ?></button>
                <button type="button" class="dropdown-item send-receipt-link">Send Receipt</button>
              </div>
            </div>
            <template class="order-more">
              <p class="mb-1"><strong><?= $h($o['name']) ?></strong><?= trim((string) $o['phone']) !== '' ? '<br>' . $h($o['phone']) : '' ?><?= trim((string) $o['email']) !== '' ? '<br>' . $h($o['email']) : '' ?></p>
              <p class="text-muted"><?= $h(date('j M Y, g:i a', strtotime((string) $o['purchase_date']))) ?></p>
              <ul class="rows mb-3">
                <?php foreach ($items[$id] ?? [] as $i): ?>
                  <li class="px-0"><span class="row-main"><strong><?= $h($i['name']) ?></strong><small><?= $h(($i['size'] !== '' ? $i['size'] . ' · ' : '') . number_format($i['quantity']) . ' x ₦' . number_format($i['price'], 2)) ?></small></span><span class="row-end">₦<?= number_format($i['quantity'] * $i['price'], 2) ?></span></li>
                <?php endforeach; ?>
                <li class="px-0"><span class="row-main"><strong>Total</strong></span><span class="row-end"><strong>₦<?= number_format((float) $o['total'], 2) ?></strong></span></li>
              </ul>
              <?php if ($x['note'] !== ''): ?><p class="mb-0">Note from the parent: <?= nl2br($h($x['note'])) ?></p><?php endif; ?>
            </template>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php
}
if ($off > 0) {
    echo '<p class="mt-3"><a href="' . $h($to(['status' => 'Cancelled', 'q' => $q])) . '">' . ($off === 1 ? '1 cancelled order' : number_format($off) . ' cancelled orders') . ($q !== '' ? ' with "' . $h($q) . '"' : '') . '</a> ' . ($off === 1 ? 'is' : 'are') . ' kept apart.</p>';
}
$last = (int) ceil($total / ORDERS_PER);
if ($last > 1) {
    $link = static fn(int $p, string $t): string => $p < 1 || $p > $last ? '' : '<a class="btn btn-secondary" href="' . $h($to(['status' => $show, 'q' => $q, 'page' => $p])) . '">' . $t . '</a>';
    echo '<nav class="d-flex align-items-center justify-content-between mb-4" aria-label="Pages"><span>' . $link($page - 1, 'Previous') . '</span><span class="text-muted">Page ' . $page . ' of ' . $last . '</span><span>' . $link($page + 1, 'Next') . '</span></nav>';
}
$list = (string) ob_get_clean();
if ($get('part') === '1') {
    echo $list;
    exit;
}

$extraHead = '<style>.order-things{min-width:12rem}.order-things div{overflow-wrap:anywhere}.order-find{flex:1 1 16rem;max-width:22rem}
@media(max-width:767.98px){.order-find{max-width:none;flex-basis:100%}.order-bar .nav-pills{flex-wrap:nowrap;overflow-x:auto;max-width:100%}.order-bar .nav-item{flex:none}}</style>';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead"><h1 class="page-title">Orders</h1></div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 order-bar" style="gap:.75rem 1rem">
      <ul class="nav nav-pills">
        <?php foreach ($tabs as $s => $n): $s = (string) $s; $on = $s === $show; ?>
          <li class="nav-item"><a class="nav-link<?= $on ? ' active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?> href="<?= $h($to(['status' => $s])) ?>"><?= $s === '' ? 'All' : $h($s) ?> <span class="badge badge-pill badge-secondary ml-2"><?= (int) $n ?></span></a></li>
        <?php endforeach; ?>
      </ul>
      <form method="get" class="order-find" role="search" id="findForm">
        <?php if ($show !== ''): ?><input type="hidden" name="status" value="<?= $h($show) ?>"><?php endif; ?>
        <input class="form-control" type="search" name="q" id="searchInput" maxlength="80" placeholder="Search order, parent or product" aria-label="Search orders" value="<?= $h($q) ?>" autocomplete="off">
      </form>
    </div>
    <div id="orderList"><?= $list ?></div>
  </div>
</main>

<div class="modal fade" id="orderModal" tabindex="-1" role="dialog" aria-labelledby="orderModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="orderModalLabel">Order</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body"></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
  </div></div>
</div>

<div class="modal fade" id="changeStatusModal" tabindex="-1" role="dialog" aria-labelledby="changeStatusModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="changeStatusModalLabel">Change Order Status</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body">
      <label for="statusSelect">Status</label>
      <select class="form-control" id="statusSelect">
        <option value="Processing">Processing</option>
        <option value="Completed">Completed</option>
        <option value="Cancelled">Cancelled (items go back in stock)</option>
      </select>
      <small class="form-text text-muted">The parent is told about the new status.</small>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="saveStatusBtn">Save changes</button></div>
  </div></div>
</div>

<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-labelledby="paymentModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="paymentModalLabel">Payment</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body">
      <label for="paymentSelect">Paid by</label>
      <select class="form-control" id="paymentSelect">
        <?php foreach (array_merge([SHOP_NOT_PAID], SHOP_PAID_BY) as $p): ?><option value="<?= $h($p) ?>"><?= $h(shop_payment_text($p)) ?></option><?php endforeach; ?>
      </select>
      <small class="form-text text-muted">When an unpaid order is marked as paid, the parent is told that the payment was received.</small>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="savePaymentBtn">Save</button></div>
  </div></div>
</div>
<?php
ob_start(); ?>
<script>
(function ($) {
  var token = <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?>, now = null, last = <?= json_encode($q, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>, timer = null;
  function say(text, ok) { rindaToast(text, ok ? 'ok' : 'bad'); }
  function menuOf(b) { var m = $(b).closest('[data-order]'); return now = { id: m.attr('data-order'), status: m.attr('data-status'), payment: m.attr('data-payment') }; }
  function load() {
    var q = $('#searchInput').val().trim(), at = $('#findForm').serialize();
    return $.get('orders.php', at + '&part=1' + (q === last ? '&page=<?= $page ?>' : ''), function (html) {
      if (q !== $('#searchInput').val().trim()) return; // an older search
      last = q;
      $('#orderList').html(html);
    }).fail(function () { say('The orders could not be loaded. Check your connection and try again.', false); });
  }
  $('#searchInput').on('input', function () { clearTimeout(timer); timer = setTimeout(load, 300); });
  $('#findForm').on('submit', function (e) { e.preventDefault(); clearTimeout(timer); load(); });

  // The small menu may be moved to the end of the page while it is open, so what is needed is on the menu itself.
  $(document).on('click', '.view-items-link', function () {
    var id = menuOf(this).id, row = $('#orderList .dropdown').filter(function () { var m = $(this).data('floatMenu') || $(this).children('[data-order]'); return m.attr('data-order') === id; }).closest('tr');
    $('#orderModalLabel').text('Order ' + row.find('td:first strong').text());
    $('#orderModal .modal-body').html(row.find('template.order-more').html());
    $('#orderModal').modal('show');
  });

  $(document).on('click', '.send-receipt-link', function () { // completed and paid orders only (the server checks)
    $.post('send-receipt.php', { order_id: menuOf(this).id, csrf_token: token }, function (r) { say(r.message, r.success); }, 'json')
      .fail(function (xhr) { say((xhr.responseJSON && xhr.responseJSON.message) || 'The receipt could not be sent.', false); });
  });

  $(document).on('click', '.change-payment-link', function () {
    var o = menuOf(this), unpaid = $(this).text() === 'Mark as paid', $s = $('#paymentSelect');
    $('#paymentModalLabel').text($(this).text());
    $s.find('.kept').remove();
    // An older order may hold another word: keep it as a choice.
    if (o.payment && !$s.find('option').filter(function () { return this.value === o.payment; }).length) $s.prepend($('<option class="kept">').val(o.payment).text(o.payment));
    $s.val(unpaid ? 'Bank transfer' : o.payment);
    $('#paymentModal').modal('show');
  });
  $('#savePaymentBtn').on('click', function () {
    var $b = $(this).prop('disabled', true);
    $.post('update_payment.php', { order_id: now.id, payment: $('#paymentSelect').val(), seen_status: now.status, csrf_token: token }, function (r) {
      say(r.message, r.success);
      $('#paymentModal').modal('hide');
      load();
    }, 'json').fail(function (xhr) { say((xhr.responseJSON && xhr.responseJSON.message) || 'The payment could not be saved.', false); })
      .always(function () { $b.prop('disabled', false); });
  });

  $(document).on('click', '.change-status-link', function () {
    var o = menuOf(this);
    if ($('#statusSelect option').filter(function () { return this.value === o.status; }).length) $('#statusSelect').val(o.status);
    $('#changeStatusModal').modal('show');
  });
  $('#saveStatusBtn').on('click', function () {
    var $b = $(this).prop('disabled', true), to = $('#statusSelect').val();
    if (to === now.status) { $b.prop('disabled', false); $('#changeStatusModal').modal('hide'); return; }
    $.post('update_status.php', { order_id: now.id, status: to, seen: now.status, csrf_token: token }, null, 'text').done(function (r) {
      $('#changeStatusModal').modal('hide');
      sessionStorage.setItem('orderSaid', r);
      location.reload(); // the numbers on the tabs change too
    }).fail(function (xhr) { $b.prop('disabled', false); say(xhr.responseText || 'Could not update the order status.', false); });
  });
  var said = sessionStorage.getItem('orderSaid');
  if (said) { sessionStorage.removeItem('orderSaid'); $(window).on('load', function () { say(said, true); }); }
})(jQuery);
</script>
<?php
$extraScripts = ob_get_clean();
require_once __DIR__ . '/../includes/foot.php';
