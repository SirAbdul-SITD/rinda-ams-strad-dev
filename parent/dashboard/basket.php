<?php
// My basket: what the parent chose in the store, how many of each, and one button that sends it all as one order (place-order.php).
// POST do=add (product, size) | set (key, qty) | remove (key). The store's script gets JSON back, a plain form comes back to this page.
require_once '../settings.php';
require_once __DIR__ . '/../includes/shop-page.php';
$me = (int) $user_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $whole = static fn(string $v): int => preg_match('/^\d{1,6}$/', $v) ? (int) $v : -1;
    $ok = false;
    try {
        if (!shop_token_ok()) {
            $message = 'You were away for a while. Nothing was changed. Load the page again and try once more.';
        } elseif ($text('do') === 'add') {
            $r = basket_add($pdo, $me, max(0, $whole($text('product'))), max(0, $whole($text('size'))), 1);
            [$ok, $message] = [$r['ok'], $r['message']];
        } elseif ($text('do') === 'set') {
            $message = basket_set($me, $text('key'), $whole($text('qty')));
            $ok = $message === '';
        } else {
            $message = $text('do') === 'remove' ? basket_set($me, $text('key'), 0) : 'This page is out of date. Reload it and try again.';
            $ok = $message === '';
        }
        $basket = basket_read($pdo, $me);
    } catch (PDOException $e) {
        error_log('parent basket: ' . $e->getMessage());
        [$ok, $message, $basket] = [false, 'Your basket could not be changed. Please try again.', null];
    }
    if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest' && $text('do') === 'add') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message] + ($basket ? ['count' => $basket['count'],
            'count_text' => $basket['count'] === 1 ? '1 thing' : number_format($basket['count']) . ' things', 'total_text' => shop_money($basket['total'])] : []), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if ($message !== '') {
        shop_flash($ok, $message);
    }
    header('Location: basket.php', true, 303);
    exit;
}

$loadError = false;
try {
    $basket = basket_read($pdo, $me);
} catch (PDOException $e) {
    error_log('parent basket: ' . $e->getMessage());
    $loadError = true;
    $basket = ['lines' => [], 'total' => 0.0, 'count' => 0, 'problem' => false];
}
$note = (string) ($_SESSION['shop_note'] ?? ''); // typed before an order that could not be placed
unset($_SESSION['shop_note']);
$page_title = 'My basket | ' . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php
$h = 'ui_e';
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= shop_page_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'My basket', 'back' => 'dashboard/store.php']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid" id="basketPage">
        <div class="phead"><div><h1 class="page-title">My basket</h1></div>
          <?php if ($basket['lines']): ?><div class="phead-actions"><a class="btn btn-secondary" href="store.php">Add more things</a></div><?php endif; ?></div>
        <?= shop_flash_html(shop_flash(), $SCH) ?>
        <?php if ($loadError): ?>
          <div class="alert alert-danger">Your basket could not be loaded. Please try again later.</div>
        <?php elseif (!$basket['lines']): ?>
          <section class="block"><?= ui_empty('Your basket is empty', 'Choose what you need in the store. Everything in the basket becomes one order.', 'shopping-bag', '<a class="btn btn-primary" href="store.php">Go to the store</a>') ?></section>
        <?php else: ?>
          <section class="block">
            <ul class="rows">
              <?php foreach ($basket['lines'] as $l): $q = $l['quantity']; $name = shop_item_name($l); ?>
                <li class="shop-line<?= $l['problem'] !== '' ? ' is-wrong' : '' ?>">
                  <?= shop_page_picture($l['image'], $SCH, false) ?>
                  <span class="row-main"><strong><?= $h($l['name']) ?></strong><?php if ($l['size'] !== ''): ?><small><?= $h($l['size']) ?></small><?php endif; ?><small><?= $h(shop_money($l['price'])) ?> each</small></span>
                  <span class="row-end"><strong><?= $h(shop_money($l['sum'])) ?></strong></span>
                  <?php if ($l['problem'] !== ''): ?><span class="shop-wrong" role="alert"><?= $h($l['problem']) ?></span><?php endif; ?>
                  <div class="shop-side">
                    <?php if ($l['left'] > 0): ?>
                      <form method="post" action="basket.php" class="shop-many" data-no-busy>
                        <?= shop_csrf() ?><input type="hidden" name="do" value="set"><input type="hidden" name="key" value="<?= $h($l['key']) ?>">
                        <button type="button" class="btn btn-secondary" data-step="-1" aria-label="One <?= $h($name) ?> less"<?= $q <= 1 ? ' disabled' : '' ?>>&minus;</button>
                        <input type="number" class="form-control" name="qty" value="<?= $q ?>" min="1" max="<?= min(BASKET_MOST_EACH, $l['left']) ?>" step="1" required inputmode="numeric" aria-label="How many <?= $h($name) ?>">
                        <button type="button" class="btn btn-secondary" data-step="1" aria-label="One <?= $h($name) ?> more"<?= $q >= $l['left'] ? ' disabled' : '' ?>>+</button>
                        <noscript><button class="btn btn-secondary" style="width:auto;padding:0 .75rem;font-size:1rem">Save</button></noscript>
                      </form>
                    <?php else: ?><span></span><?php endif; ?>
                    <form method="post" action="basket.php" class="m-0" data-no-busy>
                      <?= shop_csrf() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="key" value="<?= $h($l['key']) ?>">
                      <button type="submit" class="btn btn-link" aria-label="Remove <?= $h($name) ?>">Remove</button>
                    </form>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
            <div class="shop-total"><span>Total</span><span aria-live="polite"><?= $h(shop_money($basket['total'])) ?></span></div>
          </section>
          <form method="post" action="place-order.php" class="block" id="orderForm">
            <div class="block-body pt-3">
              <?= shop_csrf() ?>
              <input type="hidden" name="token" value="<?= bin2hex(random_bytes(12)) ?>">
              <input type="hidden" name="seen" value="<?= $h(basket_seen($basket)) ?>">
              <div class="form-group">
                <label for="note">Note for the school (if you need one)</label>
                <textarea class="form-control" id="note" name="note" rows="2" maxlength="300" placeholder="For example: for Ada in Primary 3, red house"><?= $h($note) ?></textarea>
              </div>
              <p class="text-muted">You do not pay now. Pay the school afterwards to <?= $h($SCH['bank_sentence']) ?>.</p>
              <button type="submit" class="btn btn-primary btn-block"<?= $basket['problem'] ? ' disabled' : '' ?>>Place order, <?= $h(shop_money($basket['total'])) ?></button>
              <?php if ($basket['problem']): ?><p class="small text-muted mb-0 mt-2">First change or remove what is marked in red.</p><?php endif; ?>
            </div>
          </form>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
  <script>
    // How many: the number changes at once and is saved a moment later, without loading the whole page.
    (function () {
      var page = document.getElementById('basketPage'), timer = null, waiting = null, running = null;
      function text() { var n = document.getElementById('note'); return n ? n.value : null; }
      function show(html) {
        var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('basketPage'), note = text(), at = document.activeElement, keep = at && at.getAttribute('aria-label');
        if (!fresh) { location.reload(); return; }
        page.innerHTML = fresh.innerHTML;
        if (note !== null && document.getElementById('note')) document.getElementById('note').value = note;
        if (keep) page.querySelectorAll('[aria-label]').forEach(function (x) { if (x.getAttribute('aria-label') === keep && !x.disabled) x.focus({ preventScroll: true }); });
      }
      function send(form) {
        return running = (running || Promise.resolve()).then(function () {
          return fetch('basket.php', { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
        }).then(function (r) { return r.text(); }).then(function (html) { running = null; if (!waiting) show(html); return true; }, function () {
          running = null;
          rindaToast('No answer from the school\'s website. Check your connection and try again.', 'bad');
          return false;
        });
      }
      function save() {
        clearTimeout(timer);
        var f = waiting;
        waiting = null;
        return f ? send(f) : running || Promise.resolve(true);
      }
      function later(form) {
        if (waiting && waiting !== form) save();
        waiting = form;
        clearTimeout(timer);
        timer = setTimeout(save, 500);
      }
      page.addEventListener('click', function (e) {
        var b = e.target.closest('[data-step]');
        if (!b) return;
        var i = b.form.elements.qty, n = Math.min(+i.max, Math.max(1, (parseInt(i.value, 10) || 0) + +b.dataset.step));
        i.value = n;
        b.form.querySelector('[data-step="-1"]').disabled = n <= 1;
        b.form.querySelector('[data-step="1"]').disabled = n >= +i.max;
        later(b.form);
      });
      page.addEventListener('change', function (e) {
        if (e.target.name === 'qty' && e.target.reportValidity()) later(e.target.form);
      });
      page.addEventListener('submit', function (e) {
        var f = e.target;
        if (f.matches('.shop-many')) { e.preventDefault(); later(f); return; }
        if (f.id === 'orderForm' && (waiting || running)) { // a number is still being saved: the new total is shown first
          e.preventDefault();
          e.stopPropagation();
          save().then(function (ok) { if (ok) rindaToast('The total has changed. Please check it, then place the order.', 'ok'); });
        }
      });
      window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
    })();
  </script>
</body>

</html>
