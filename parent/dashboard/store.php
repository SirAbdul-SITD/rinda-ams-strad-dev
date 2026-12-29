<?php
// Store: what the school sells. "Add" puts a thing in the basket (basket.php); one order holds the whole basket.
require_once '../settings.php';
require_once __DIR__ . '/../includes/shop-page.php';
$page_title = 'Store | ' . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php

$products = $sizes = $kinds = [];
$loadError = false;
try {
    $products = $pdo->query('SELECT p.*, c.category_name FROM products p INNER JOIN product_categories c ON p.category_id = c.category_id
        ORDER BY CASE WHEN p.quantity_available <= 0 THEN 2 ELSE 1 END, p.id DESC')->fetchAll(PDO::FETCH_ASSOC); // what is sold out comes last
    $sizes = shop_sizes($pdo, array_column($products, 'id'));
    foreach ($products as $p) {
        $kinds[(string) $p['category_id']] = (string) $p['category_name'];
    }
    asort($kinds);
    $basket = basket_read($pdo, (int) $user_id);
} catch (PDOException $e) {
    error_log('parent store: ' . $e->getMessage());
    $loadError = true;
    $basket = ['count' => 0, 'total' => 0.0];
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
        <div class="phead"><div>
          <h1 class="page-title">Store</h1>
          <p>Put what you need in your basket, then send one order. You pay the school afterwards.</p>
        </div>
        <div class="phead-actions">
          <a class="btn btn-secondary" href="orders.php">My orders</a>
          <a class="btn btn-secondary" href="basket.php">My basket</a>
        </div></div>
        <?= shop_flash_html(shop_flash(), $SCH) ?>

        <?php if ($loadError): ?>
          <div class="alert alert-danger">The store could not be loaded. Please try again later.</div>
        <?php elseif (!$products): ?>
          <section class="block"><?= ui_empty('Nothing is for sale right now', 'When the school puts something in the store, you see it here.', 'shopping-bag') ?></section>
        <?php else: ?>
          <?php if (count($kinds) > 1): ?>
            <div class="chips shop-kinds" id="shopKinds" role="group" aria-label="Show">
              <button type="button" class="chip" data-kind="" aria-pressed="true">All</button>
              <?php foreach ($kinds as $id => $name): ?><button type="button" class="chip" data-kind="<?= $h($id) ?>" aria-pressed="false"><?= $h($name) ?></button><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="shop-list" id="shopList">
            <?php foreach ($products as $p): $id = (int) $p['id']; $left = (int) $p['quantity_available']; $of = $sizes[$id] ?? []; ?>
              <article class="shop-thing" data-kind="<?= $h($p['category_id']) ?>">
                <?= shop_page_picture($p['image_url'], $SCH) ?>
                <div class="shop-text">
                  <h2><?= $h($p['name']) ?></h2>
                  <?php if (trim((string) $p['description']) !== ''): ?><p><?= $h($p['description']) ?></p><?php endif; ?>
                  <div class="shop-price"><strong><?= $h(shop_money((float) $p['price'])) ?></strong><small><?= $left > 0 ? number_format($left) . ' left' : 'Out of stock' ?></small></div>
                  <?php if ($left > 0): ?>
                    <form method="post" action="basket.php" class="shop-add">
                      <?= shop_csrf() ?>
                      <input type="hidden" name="do" value="add">
                      <input type="hidden" name="product" value="<?= $id ?>">
                      <?php if ($of): ?>
                        <fieldset class="shop-sizes"><legend>Choose</legend>
                          <?php foreach ($of as $z): $n = $z['quantity']; ?>
                            <label><input type="radio" name="size" value="<?= $z['id'] ?>" required<?= $n <= 0 ? ' disabled' : '' ?>><span><?= $h($z['label']) ?><small><?= $n <= 0 ? 'none left' : ($n <= SHOP_LOW_STOCK ? $n . ' left' : '') ?></small></span></label>
                          <?php endforeach; ?>
                        </fieldset>
                      <?php endif; ?>
                      <button type="submit" class="btn btn-primary btn-block" aria-label="Add <?= $h($p['name']) ?> to basket">Add to basket</button>
                    </form>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="shop-bar" id="shopBar"<?= $basket['count'] ? '' : ' hidden' ?>>
          <span aria-live="polite"><strong data-count><?= $basket['count'] === 1 ? '1 thing' : number_format($basket['count']) . ' things' ?></strong><small data-total><?= $h(shop_money($basket['total'])) ?></small><small class="sr-only" data-said></small></span>
          <a class="btn btn-primary" href="basket.php">See basket</a>
        </div>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
  <script>
    (function () {
      var bar = document.getElementById('shopBar'), kinds = document.getElementById('shopKinds'), said = bar.querySelector('[data-said]');
      function say(text, ok) { window.rindaToast ? rindaToast(text, ok ? 'ok' : 'bad') : alert(text); }

      // The kinds of things: show one kind. The choice stays when the page is loaded again.
      function pick(kind) {
        kinds.querySelectorAll('.chip').forEach(function (c) { c.setAttribute('aria-pressed', String(c.dataset.kind === kind)); });
        document.querySelectorAll('.shop-thing').forEach(function (t) { t.hidden = kind !== '' && t.dataset.kind !== kind; });
        history.replaceState(null, '', kind ? '#kind' + kind : location.pathname + location.search);
      }
      if (kinds) {
        kinds.addEventListener('click', function (e) { var c = e.target.closest('.chip'); if (c) pick(c.dataset.kind); });
        var was = (/^#kind(\d+)$/.exec(location.hash) || [])[1];
        if (was && kinds.querySelector('[data-kind="' + was + '"]')) pick(was);
      }

      // Add without leaving the page. Without this script the form simply opens the basket.
      document.querySelectorAll('.shop-add').forEach(function (f) {
        f.addEventListener('submit', function (e) {
          e.preventDefault();
          fetch('basket.php', { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (r) {
              if (r.redirect_url) { location.href = r.redirect_url; return; }
              if (r.count !== undefined) {
                bar.hidden = !r.count;
                bar.querySelector('[data-count]').textContent = r.count_text;
                bar.querySelector('[data-total]').textContent = r.total_text;
              }
              if (!r.ok) { say(r.message || r.error || 'That did not work. Please try again.', false); return; }
              said.textContent = r.message; // said by the bar above the menu, which a message would cover
              var b = f.querySelector('button[type="submit"]'), word = b.dataset.word || (b.dataset.word = b.textContent);
              b.textContent = 'Added';
              clearTimeout(b.back);
              b.back = setTimeout(function () { b.textContent = word; }, 1500);
            })
            .catch(function () { say('No answer from the school\'s website. Check your connection and try again.', false); });
        });
      });
      // Back from the basket: the browser may show this page as it was before.
      window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
    })();
  </script>
</body>

</html>
