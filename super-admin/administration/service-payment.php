<?php
// Administration > a school service (breakfast, lunch, shuttle, IEP, shadow teacher) of one child: what it costs, what was paid,
// record a payment (also a part of it), cancel one that was wrong, set it back to Unpaid. ?kind=lunch&id=12
// ?void=p7 asks before one payment is cancelled, ?void=all before the service is unpaid again. The saving is in includes/service-pay.php.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/service-pay.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$kind = is_string($_GET['kind'] ?? null) ? $_GET['kind'] : '';
$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$it = fee_service_table($kind) ? service_item($pdo, $kind, $id) : null;
$list = $it ? $kind . '-membership.php' : 'invoices.php';
$self = 'service-payment.php?kind=' . rawurlencode($kind) . '&id=' . $id;
$pageTitle = $it ? $it['service'] . ' payment' : 'School service';
$activePage = $it ? $kind . '-membership' : 'invoices';
$who = ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name];

$in = ['amount' => '', 'method' => 'Bank transfer', 'paid_on' => date('Y-m-d'), 'reference' => '', 'note' => '', 'notify' => true, 'reason' => ''];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $it) {
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    foreach (['amount', 'method', 'paid_on', 'reference', 'note', 'reason'] as $k) {
        $in[$k] = $text($k);
    }
    $in['notify'] = !empty($_POST['notify']);
    if (!csrf_ok()) {
        $error = 'You were away for a while. Nothing was saved. Please check the form and send it again.';
    } elseif ($text('action') === 'pay') {
        $sum = fee_typed_amount($in['amount']);
        $r = $sum ? service_pay($pdo, $kind, $id, ['amount' => $sum, 'method' => $in['method'], 'paid_on' => $in['paid_on'], 'reference' => $in['reference'], 'note' => $in['note'],
            'key' => $text('key'), 'seen' => $text('seen')], $who) : ['ok' => false, 'message' => 'Enter the amount received, like 20000.'];
    } elseif ($text('action') === 'void') {
        $r = service_void($pdo, $kind, $id, $text('ref'), $in['reason'], $who);
    } else {
        $error = 'Nothing was saved. Please try again.';
    }
    if ($error === '' && $r['ok']) {
        $mailed = empty($r['again']) && service_pay_tell($pdo, $SCH, $kind, $id, $r, $in['notify']);
        $_SESSION['service_pay_flash'] = $r['message'] . ($mailed ? ' The parents were emailed.' : ($in['notify'] && empty($r['again']) ? ' No email went out: the parents have no working email address.' : ''));
        header('Location: ' . $self, true, 303);
        exit;
    }
    $error = $error ?: $r['message'];
    $it = service_item($pdo, $kind, $id); // the balance of now
}
$flash = $_SESSION['service_pay_flash'] ?? '';
unset($_SESSION['service_pay_flash']);

$hist = $it ? service_history($pdo, $kind, $it) : ['rows' => [], 'earlier' => 0.0];
$earlier = max(0.0, $hist['earlier']);
// The payment that may be cancelled, asked about first
$ask = is_string($_REQUEST['void'] ?? null) ? $_REQUEST['void'] : ($error !== '' && is_string($_POST['ref'] ?? null) ? $_POST['ref'] : '');
$asked = null;
if ($it && $ask === 'all' && ($it['paid'] > 0 || $it['settled'])) {
    $asked = ['sum' => $it['paid'], 'on' => null];
} elseif ($it && $ask === 'e' && $earlier > 0.004) {
    $asked = ['sum' => $earlier, 'on' => service_paid_on($it)];
}
foreach ($hist['rows'] as $r) {
    if ($r['ref'] === $ask && empty($r['voided_at'])) {
        $asked = ['sum' => (float) $r['amount'], 'on' => $r['paid_on']];
    }
}
$day = static fn($d): string => $d ? date('j M Y', strtotime((string) $d)) : '';

require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center"><div class="col-12 col-xl-9">
    <?php if (!$it): ?>
      <?= dash_header('School service', '') ?>
      <section class="block"><div class="block-body pt-3"><p>That sign-up was not found. It may have been removed.</p><a class="btn btn-primary" href="invoices.php">Back to Student Invoices</a></div></section>
    <?php else: ?>
      <?= dash_header($it['service'] . ': ' . $it['student'], implode(' · ', array_filter([(string) $it['class'], $it['plan'], fee_term_words($it['session'] . '|' . $it['term'])])),
          '<a class="btn btn-secondary" href="' . $h($list) . '">Back to the list</a>') ?>
      <?php if ($flash !== ''): ?><div class="alert alert-success" role="status" id="done"><?= $h($flash) ?></div><?php endif; ?>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert" id="error"><?= $h($error) ?></div><?php endif; ?>

      <?php if ($asked): $all = $ask === 'all'; ?>
        <section class="block mb-4" id="void">
          <header class="block-head"><h2><?= $all ? 'Set this service to Unpaid?' : 'Cancel this payment?' ?></h2><strong><?= $h(fee_money($asked['sum'])) ?></strong></header>
          <form method="post" action="<?= $h($self) ?>" class="block-body pt-3 js-once" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="void">
            <input type="hidden" name="ref" value="<?= $h($ask) ?>">
            <p><?= $all ? 'Everything paid for it is cancelled, and ' . $h(fee_money($it['amount'])) . ' is owed again.'
                : $h(fee_money($asked['sum']) . ($asked['on'] ? ' of ' . $day($asked['on']) : '')) . ' is taken back and is owed again.' ?>
              Do this only when it was recorded by mistake. Nothing is deleted: it stays in the history with your name and the reason.</p>
            <div class="form-group">
              <label for="reason">Why?</label>
              <input type="text" class="form-control" id="reason" name="reason" maxlength="255" required value="<?= $h($in['reason']) ?>" placeholder="e.g. Entered twice">
            </div>
            <div class="custom-control custom-checkbox mb-3">
              <input type="checkbox" class="custom-control-input" id="notifyVoid" name="notify" value="1" <?= $in['notify'] ? 'checked' : '' ?>>
              <label class="custom-control-label" for="notifyVoid">Email the parents about this, with the reason</label>
            </div>
            <p class="small text-muted">Parents also see it, with the reason, in their portal.</p>
            <div class="btn-row">
              <button type="submit" class="btn btn-danger"><?= $all ? 'Yes, set to Unpaid' : 'Yes, cancel this payment' ?></button>
              <a class="btn btn-secondary" href="<?= $h($self) ?>">Keep it</a>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <section class="block mb-4" id="sums">
        <ul class="rows">
          <li><span class="row-main">Price</span><span class="row-end"><strong><?= $h(fee_money($it['amount'])) ?></strong></span></li>
          <li><span class="row-main">Paid</span><span class="row-end"><strong id="paidSum"><?= $h(fee_money($it['paid'])) ?></strong></span></li>
          <li><span class="row-main">Still to pay</span><span class="row-end"><strong id="owedSum"<?= $it['owed'] > 0 ? ' class="text-danger"' : '' ?>><?= $h(fee_money($it['owed'])) ?></strong></span></li>
          <li><span class="row-main">Status</span><span class="row-end"><span class="badge badge-<?= $it['settled'] ? 'success' : ($it['paid'] > 0 ? 'warning' : 'danger') ?>"><?= $h($it['settled'] ? $it['status'] : ($it['paid'] > 0 ? 'Part Payment' : $it['status'])) ?></span></span></li>
        </ul>
        <?php if ($it['paid'] > 0 || $it['settled']): ?>
          <div class="block-body pt-3"><div class="btn-row">
            <?php if ($it['paid'] > 0): ?><a class="btn btn-primary" href="service-receipt.php?kind=<?= $h($kind) ?>&amp;id=<?= $id ?>" target="_blank" rel="noopener"><i class="fe fe-printer" aria-hidden="true"></i>Print receipt</a><?php endif; ?>
            <?php if ($ask !== 'all'): ?><a class="btn btn-outline-danger" href="<?= $h($self) ?>&amp;void=all">Set to Unpaid</a><?php endif; ?>
          </div></div>
        <?php endif; ?>
      </section>

      <?php if ($it['owed'] > 0 && !$asked): ?>
        <section class="block mb-4" id="pay">
          <header class="block-head"><h2>Record a payment</h2></header>
          <form method="post" action="<?= $h($self) ?>" class="block-body pt-3 js-once" autocomplete="off" id="payForm">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="pay">
            <input type="hidden" name="key" value="<?= bin2hex(random_bytes(16)) ?>">
            <input type="hidden" name="seen" value="<?= $h(number_format($it['paid'], 2, '.', '')) ?>">
            <div class="form-row">
              <div class="form-group col-sm-6">
                <label for="amount">Amount received (₦)</label>
                <input class="form-control" id="amount" name="amount" inputmode="decimal" maxlength="16" required value="<?= $h($in['amount']) ?>" aria-describedby="amountHelp">
                <button type="button" class="btn btn-link p-0" id="allOfIt" data-owed="<?= $h(number_format($it['owed'], fmod($it['owed'], 1) ? 2 : 0)) ?>">All of it: <?= $h(fee_money($it['owed'])) ?></button>
                <small class="form-text text-muted" id="amountHelp">It can be a part. The rest stays to be paid.</small>
              </div>
              <div class="form-group col-sm-6">
                <label for="paidOn">Date paid</label>
                <input type="date" class="form-control" id="paidOn" name="paid_on" value="<?= $h($in['paid_on']) ?>" max="<?= date('Y-m-d') ?>" required>
              </div>
              <div class="form-group col-sm-6">
                <label for="method">How it was paid</label>
                <select class="custom-select" id="method" name="method" required>
                  <?php foreach (fee_payment_methods() as $m): ?><option<?= $m === $in['method'] ? ' selected' : '' ?>><?= $h($m) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-sm-6">
                <label for="reference">Teller or transfer number <span class="text-muted">(optional)</span></label>
                <input class="form-control" id="reference" name="reference" maxlength="100" value="<?= $h($in['reference']) ?>">
              </div>
              <div class="form-group col-12">
                <label for="note">Note <span class="text-muted">(optional)</span></label>
                <input class="form-control" id="note" name="note" maxlength="255" value="<?= $h($in['note']) ?>">
              </div>
            </div>
            <div class="custom-control custom-checkbox mb-3">
              <input type="checkbox" class="custom-control-input" id="notify" name="notify" value="1" <?= $in['notify'] ? 'checked' : '' ?>>
              <label class="custom-control-label" for="notify">Email the parents that it was received</label>
            </div>
            <button type="submit" class="btn btn-primary">Record payment</button>
          </form>
        </section>
      <?php endif; ?>

      <section class="block mb-4" id="history">
        <header class="block-head"><h2>Payment history</h2></header>
        <?php if (!$hist['rows'] && $earlier <= 0.004): ?>
          <p class="block-body pt-3 mb-0 text-muted">No payments recorded yet.</p>
        <?php else: ?>
          <ul class="rows">
            <?php if ($earlier > 0.004): $on = service_paid_on($it); ?>
              <li><span class="row-main"><strong><?= $h(fee_money($earlier)) ?></strong><small>Recorded before payment history was kept<?= $on ? ', last changed for ' . $h($day($on)) : '' ?></small></span>
                <span class="row-end"><a class="btn btn-outline-danger" href="<?= $h($self) ?>&amp;void=e">Cancel</a></span></li>
            <?php endif; ?>
            <?php foreach (array_reverse($hist['rows']) as $r): $void = !empty($r['voided_at']); ?>
              <li><span class="row-main"><strong><?= $void ? '<s>' : '' ?><?= $h(fee_money($r['amount'])) ?><?= $void ? '</s>' : '' ?></strong>
                  <small><?= $h(implode(' · ', array_filter([$day($r['paid_on']), $r['method'], $r['reference'] !== '' ? 'Ref ' . $r['reference'] : '', $r['recorded_by_name'] !== '' ? 'by ' . $r['recorded_by_name'] : '']))) ?></small>
                  <?php if ($r['note'] !== ''): ?><small><?= $h($r['note']) ?></small><?php endif; ?>
                  <?php if ((int) $r['family_payment_id']): ?><small><a href="family-receipt.php?id=<?= (int) $r['family_payment_id'] ?>">Family receipt <?= $h(fee_family_number((int) $r['family_payment_id'])) ?></a></small><?php endif; ?>
                  <?php if ($void): ?><small class="text-danger">Cancelled <?= $h($day($r['voided_at'])) ?> by <?= $h($r['voided_by_name']) ?>: <?= $h($r['void_reason']) ?></small><?php endif; ?></span>
                <?php if (!$void): ?><span class="row-end"><a class="btn btn-outline-danger" href="<?= $h($self) ?>&amp;void=<?= $h($r['ref']) ?>">Cancel</a></span><?php endif; ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
      <?php if (trim((string) $it['admission_no']) !== ''): ?><p><a href="../academics/student.php?admission_no=<?= rawurlencode((string) $it['admission_no']) ?>">Open the page of <?= $h($it['student']) ?></a></p><?php endif; ?>
    <?php endif; ?>
    </div></div>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
  // One press is enough. Back from the next page: the button works again.
  document.querySelectorAll('.js-once').forEach(function (f) {
    var b = f.querySelector('button[type=submit]');
    f.addEventListener('submit', function () { b.disabled = true; });
    window.addEventListener('pageshow', function () { b.disabled = false; });
  });
  var all = document.getElementById('allOfIt');
  if (all) all.addEventListener('click', function () { document.getElementById('amount').value = all.dataset.owed; });
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
