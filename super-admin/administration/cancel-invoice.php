<?php
// Administration > Student Invoices > Cancel: cancel one invoice or the ticked ones, with a reason, and undo that.
//   GET  ?id=12              asks about one invoice (from the invoice page)
//   POST ids=12,15           asks about the ticked ones (from the list); nothing is changed yet
//   POST action=cancel       cancels them
//   GET  ?undo=12            asks before a cancelled invoice is put back
//   POST action=undo         puts it back
// The rules are in includes/invoice-cancel.php.
declare(strict_types=1);

$pageTitle  = 'Cancel Invoice';
$activePage = 'invoices';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/invoice-cancel.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $post && is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$undoId = is_scalar($_GET['undo'] ?? null) ? (int) $_GET['undo'] : 0;
$ids = invoice_cancel_ids($post ? ($_POST['ids'] ?? '') : ($_GET['id'] ?? ''));
$reason = mb_substr(trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : ''), 0, 255);
$tell = $action !== 'cancel' || !empty($_POST['tell']);
$error = '';
$plural = fn(int $n) => number_format($n) . ($n === 1 ? ' invoice' : ' invoices');
$leave = function (string $to, string $type, string $message): void {
    $_SESSION['invoice_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $to);
    exit;
};

if ($action === 'undo') {
    $undoId = (int) ($ids[0] ?? 0);
    if (!csrf_ok()) {
        $error = 'Your session expired. Please press the button again.';
    } else {
        [$ok, $message] = invoice_cancel_undo($pdo, $undoId, (int) ($_POST['twin'] ?? 0), (int) $user_id, (string) $full_name);
        if ($ok) {
            $leave('update-invoice-status.php?id=' . $undoId, 'success', $message);
        }
        $error = $message;
    }
} elseif ($action === 'cancel') {
    if (!csrf_ok()) {
        $error = 'Your session expired. Please press the button again.';
    } elseif ($reason === '') {
        $error = 'Say why, so that everyone can understand it later.';
    } elseif ($ids) {
        try {
            $r = invoice_cancel_run($pdo, $ids, $reason, $tell, (int) $user_id, (string) $full_name);
            $n = count($r['done']);
            if ($n === 0) {
                $error = count($ids) === 1 ? 'The invoice was not cancelled.' : 'None of these invoices were cancelled.'; // the page says why for each
            } else {
                $sum = array_sum(array_column($r['done'], 'amount'));
                $leave(count($ids) === 1 ? 'update-invoice-status.php?id=' . $ids[0] : 'invoices.php', 'success', $plural($n) . ($n === 1 ? ' was' : ' were') . ' cancelled (' . fee_money($sum) . ').'
                    . ($r['left'] ? ' ' . $plural(count($r['left'])) . ' could not be cancelled and ' . (count($r['left']) === 1 ? 'is' : 'are') . ' as before.' : '')
                    . (count($ids) > 1 ? ' To see or undo this, choose Filter, then Cancelled invoices.' : ''));
            }
        } catch (Throwable $e) {
            error_log('cancel-invoice: ' . $e->getMessage());
            $error = 'Nothing was cancelled. Please try again.';
        }
    }
}

$rows = [];
$twin = null;
try {
    $rows = invoice_cancel_load($pdo, $undoId ? [$undoId] : $ids);
    $was = $undoId && $rows ? invoice_cancel_open(invoice_cancel_history($pdo, [$undoId])[$undoId] ?? []) : null;
    if ($undoId && $rows && !fee_invoice_cancelled($rows[$undoId])) {
        $leave('update-invoice-status.php?id=' . $undoId, 'error', $error ?: 'This invoice is not cancelled any more. Someone has already put it back.');
    }
    $twin = $undoId && $was ? invoice_cancel_twin($pdo, $rows[$undoId]) : null;
} catch (PDOException $e) {
    error_log('cancel-invoice: ' . $e->getMessage());
    $leave('invoices.php', 'error', 'The invoices could not be loaded. Please try again.');
}
if (!$rows) {
    $leave('invoices.php', 'error', $ids || $undoId ? 'That invoice could not be found.' : 'Tick the invoices to cancel first.');
}
$can = $cannot = [];
foreach ($undoId ? [] : $rows as $id => $r) {
    $why = invoice_cancel_problem($r);
    if ($why === '') {
        $can[$id] = $r;
    } else {
        $cannot[$id] = $r + ['why' => $why];
    }
}
$one = count($rows) === 1;
$first = reset($rows);
$line = fn(array $r) => implode(' · ', array_filter([trim((string) $r['class']), $r['type'], fee_term_name((int) $r['term']) . ' ' . $r['session']]));
$back = $one ? 'update-invoice-status.php?id=' . (int) $first['id'] : 'invoices.php';

require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center"><div class="col-12 col-xl-9">
    <?php if ($undoId): $r = $first; ?>
      <?= dash_header('Put this invoice back?', 'It becomes what it was before it was cancelled.') ?>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($error) ?></div><?php endif; ?>
      <section class="block mb-4">
        <ul class="rows">
          <li><span class="row-main"><strong><?= $h($r['student'] ?? 'Student ' . $r['student_id']) ?></strong><small><?= $h($line($r)) ?></small></span>
            <?php if ($was): ?><span class="row-end"><strong><?= $h(fee_money($was['amount_before'])) ?></strong><br><?= $h($was['status_before']) ?></span><?php endif; ?></li>
          <?php if ($was): ?><li><span class="row-main"><small>Cancelled on <?= $h(date('j M Y', strtotime((string) $was['cancelled_at']))) ?> by <?= $h($was['cancelled_by_name']) ?></small><?= $h($was['reason']) ?></span></li><?php endif; ?>
        </ul>
      </section>
      <?php if (!$was): ?>
        <div class="alert alert-warning">What this invoice was before is not known any more, so it cannot be put back.
          <a href="bill-students.php?student=<?= (int) $r['student_id'] ?>">Bill the student again</a> instead.</div>
      <?php else: ?>
        <?php if ($twin): ?>
          <div class="alert alert-warning"><strong>This student already has another invoice for <?= $h($twin['type']) ?> in that term:</strong>
            <?= $h(fee_money($twin['amount'])) ?>, <?= $h($twin['status']) ?>. If you put this one back too, the student is charged twice.</div>
        <?php endif; ?>
        <form method="post" action="cancel-invoice.php" class="js-once">
          <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="action" value="undo">
          <input type="hidden" name="ids" value="<?= (int) $r['id'] ?>">
          <input type="hidden" name="twin" value="<?= (int) ($twin['id'] ?? 0) ?>">
          <?php if ((int) $was['parents_told'] === 1): ?><p class="text-muted">The parents were told that it was cancelled, so they are told that it is back.</p><?php endif; ?>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary"><?= $twin ? 'Put it back anyway' : 'Yes, put it back' ?></button>
            <a class="btn btn-secondary" href="<?= $h($back) ?>">Leave it cancelled</a>
          </div>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <?= dash_header($one ? 'Cancel this invoice?' : 'Cancel these invoices?', 'For an invoice made by mistake. Nothing is deleted, and you can undo it.') ?>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($error) ?></div><?php endif; ?>
      <?php if ($can): ?>
        <section class="block mb-4" id="willCancel">
          <header class="block-head"><h2><?= $h($plural(count($can))) ?> to cancel</h2><strong><?= $h(fee_money(array_sum(array_column($can, 'amount')))) ?></strong></header>
          <ul class="rows" style="max-height:28rem;overflow:auto">
            <?php foreach ($can as $r): ?>
              <li><span class="row-main"><strong><?= $h($r['student'] ?? 'Student ' . $r['student_id']) ?></strong><small><?= $h($line($r)) ?></small></span>
                <span class="row-end"><strong><?= $h(fee_money($r['amount'])) ?></strong><br><?= $h($r['status']) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>
      <?php if ($cannot): ?>
        <section class="block mb-4" id="cannotCancel">
          <header class="block-head"><div><h2><?= $one ? 'This invoice cannot be cancelled yet' : $h($plural(count($cannot))) . ' cannot be cancelled' ?></h2>
            <?php if (!$one): ?><p>They stay as they are.</p><?php endif; ?></div></header>
          <ul class="rows" style="max-height:28rem;overflow:auto">
            <?php foreach ($cannot as $r): ?>
              <li><span class="row-main"><strong><a href="update-invoice-status.php?id=<?= (int) $r['id'] ?>"><?= $h($r['student'] ?? 'Student ' . $r['student_id']) ?></a></strong>
                <small><?= $h($line($r)) ?></small><?= $h($r['why']) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>
      <?php if ($can): ?>
        <form method="post" action="cancel-invoice.php" class="js-once" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="action" value="cancel">
          <input type="hidden" name="ids" value="<?= implode(',', array_keys($can)) ?>">
          <section class="block mb-4"><div class="block-body pt-3">
            <div class="form-group">
              <label for="reason">Why?</label>
              <input type="text" class="form-control" id="reason" name="reason" maxlength="255" required value="<?= $h($reason) ?>" placeholder="e.g. Wrong class, or made twice">
              <small class="form-text text-muted">Only the school sees the reason.</small>
            </div>
            <div class="custom-control custom-checkbox mb-3">
              <input type="checkbox" class="custom-control-input" id="tell" name="tell" value="1" <?= $tell ? 'checked' : '' ?>>
              <label class="custom-control-label" for="tell">Tell the parents that <?= count($can) === 1 ? 'the invoice was' : 'the invoices were' ?> cancelled</label>
            </div>
            <p class="text-muted"><?= count($can) === 1 ? 'It is' : 'They are' ?> no longer charged or owed, and parents no longer see <?= count($can) === 1 ? 'it' : 'them' ?>. Create Invoices will not make the same fee again for the student unless you ask for it.</p>
            <div class="btn-row">
              <button type="submit" class="btn btn-danger">Cancel <?= $h($plural(count($can))) ?></button>
              <a class="btn btn-secondary" href="<?= $h($back) ?>">Keep <?= count($can) === 1 ? 'it' : 'them' ?></a>
            </div>
          </div></section>
        </form>
      <?php else: ?>
        <div class="btn-row"><a class="btn btn-primary" href="<?= $h($back) ?>"><?= $one ? 'Open the invoice' : 'Back to Student Invoices' ?></a></div>
      <?php endif; ?>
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
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
