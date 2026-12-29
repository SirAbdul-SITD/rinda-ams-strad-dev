<?php
// Settings > Store: may parents cancel their own orders.
declare(strict_types=1);

$pageTitle  = 'Store';
$activePage = 'store';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/shop-orders.php';
require_once __DIR__ . '/../../includes/admin-permissions.php'; // makes app_settings

$csrf = (string) $_SESSION['csrf_token'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['store_settings_flash'] = [$type, $msg];
        header('Location: store.php', true, 303);
        exit;
    };
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($csrf, $_POST['csrf_token'])) {
        $back('danger', 'Your session expired. Please try again.');
    }
    $on = !empty($_POST['cancel']);
    try {
        admin_perm_ensure($pdo);
        $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('shop_parent_cancel', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$on ? '1' : '0']);
    } catch (Throwable $e) {
        error_log('store settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Store settings changed', 'settings/store.php', 'Parents can cancel an order: ' . ($on ? 'yes' : 'no'));
    $back('success', $on ? 'Saved. Parents can cancel an order that is not paid and not handled yet.' : 'Saved. Parents ask the school when they want to cancel an order.');
}
$flash = $_SESSION['store_settings_flash'] ?? null;
unset($_SESSION['store_settings_flash']);
$isOn = shop_parent_cancel_on($pdo);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead">
      <div><h1 class="page-title">Store</h1><p>How the store in the parent portal works.</p></div>
      <div class="phead-actions"><a class="btn btn-secondary" href="../shop/orders.php">See the orders</a></div>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= ui_e($flash[0]) ?>" role="status"><?= ui_e($flash[1]) ?></div><?php endif; ?>
    <form method="post" class="block">
      <input type="hidden" name="csrf_token" value="<?= ui_e($csrf) ?>">
      <header class="block-head"><h2>Cancelling an order</h2></header>
      <div class="block-body">
        <div class="custom-control custom-switch mb-3">
          <input type="checkbox" class="custom-control-input" id="cancel" name="cancel" value="1" <?= $isOn ? 'checked' : '' ?>>
          <label class="custom-control-label" for="cancel">Parents can cancel an order themselves
            <small class="text-muted d-block">Only while it is "Processing" and not paid. The things go back in stock and you are told in the bell.</small></label>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
    <section class="block">
      <header class="block-head"><h2>Sizes</h2></header>
      <div class="block-body"><p class="mb-0">Does a product come in sizes, or for each house? Open it under <a href="../shop/products.php">Shop, Products</a> and add the sizes with the stock of each. Parents then choose one before they order.</p></div>
    </section>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
