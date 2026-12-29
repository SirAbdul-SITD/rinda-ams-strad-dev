<?php
// Fees > I have paid: the parent sends the slip of a payment and follows what the school answers.
// ?slip=ID shows one slip, ?child=ID opens the form for one child. The rules are in includes/payment-slips.php.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/children.php';
require_once __DIR__ . '/../../includes/payment-slips.php';
require_once __DIR__ . '/../../includes/form-tools.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = static fn($v): int => is_scalar($v) ? max(0, (int) $v) : 0;
$day = static fn($d): string => date('j M Y', (int) strtotime((string) $d));
$parentId = (int) $user_id;
$page_title = 'I have paid | ' . ($SCH['name'] ?? 'Rinda');
$demo = demo_active();

$kids = $lines = [];
$loadError = false;
try {
    $kids = array_values(fee_family_children($pdo, $parentId)); // also those who left: a reminder names what they still owe too
    $lines = fee_open_lines($pdo, (string) $curr_session, array_column($kids, 'id'));
} catch (Throwable $e) {
    error_log('i-have-paid: ' . $e->getMessage());
    $loadError = true;
}
$child = $num($_GET['child'] ?? null);
$child = in_array($child, array_map('intval', array_column($kids, 'id')), true) ? $child : 0;
$all = array_map(static fn($l) => $l['kind'] . '-' . $l['id'], $lines);
$ofChild = array_filter($lines, static fn($l) => !$child || $l['student_id'] === $child);

$in = ['amount' => '', 'paid_on' => date('Y-m-d'), 'method' => 'Bank transfer', 'bank' => '', 'reference' => '', 'note' => '', 'key' => bin2hex(random_bytes(16)),
    'fees' => $ofChild ? array_map(static fn($l) => $l['kind'] . '-' . $l['id'], $ofChild) : $all];
$error = '';
$same = [];
$flash = is_array($_SESSION['slip_flash'] ?? null) ? $_SESSION['slip_flash'] : null;
unset($_SESSION['slip_flash']);
$back = static function (string $type, string $message, string $to = 'i-have-paid.php'): void {
    $_SESSION['slip_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $to);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $big = csrf_post_too_large();
    $text = static fn($k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if (!$big && $text('action') === 'withdraw') {
        $id = $num($_POST['slip'] ?? null);
        if (!csrf_ok()) {
            $back('danger', 'You were away for a while. Nothing was changed. Please try again.', 'i-have-paid.php?slip=' . $id);
        }
        slip_withdraw($pdo, $parentId, $id) ? $back('success', 'The slip was taken back. The school will not look at it any more.')
            : $back('danger', 'This slip can no longer be taken back: the school has already answered it.', 'i-have-paid.php?slip=' . $id);
    }
    if ($big) {
        $error = "That file is too large: this website takes at most $big at a time. Please choose a smaller one, or send a screenshot of the slip.";
    } else {
        foreach (['amount', 'paid_on', 'method', 'bank', 'reference', 'note', 'key'] as $k) {
            $in[$k] = $text($k);
        }
        $in['fees'] = array_values(array_filter(is_array($_POST['fees'] ?? null) ? $_POST['fees'] : [], 'is_string'));
        if (!csrf_ok()) {
            $error = 'You were away for a while. Nothing was sent. Please check the form, choose the slip again and send it.';
        } elseif (!$kids) {
            $error = 'No child is linked to your account yet. Please write to the school under Help & Support.';
        } else {
            $up = null;
            foreach (['photo', 'file'] as $k) { // the camera or a file: the one that was used
                if (is_array($_FILES[$k] ?? null) && is_int($_FILES[$k]['error'] ?? null) && $_FILES[$k]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $up = $_FILES[$k];
                }
            }
            $r = slip_send($pdo, $SCH, ['id' => $parentId, 'name' => $full_name, 'email' => $user_email],
                ['amount' => fee_typed_amount($in['amount']), 'same_ok' => !empty($_POST['same_ok'])] + $in, $up, $lines);
            if ($r['ok']) {
                $back('success', $r['message'], 'i-have-paid.php?slip=' . $r['id']);
            }
            $error = $r['message'];
            $same = $r['same'];
        }
    }
}

$slips = slip_rows($pdo, 'SELECT * FROM fee_payment_slips WHERE parent_id = ? ORDER BY id DESC LIMIT 60', [$parentId]);
$receipts = [];
foreach ($slips as $s) {
    if ((int) $s['family_payment_id']) {
        $receipts[(int) $s['id']] = fee_family_load($pdo, (int) $s['family_payment_id']);
    }
}
$cancelled = static fn(array $s): bool => isset($receipts[(int) $s['id']]) && $receipts[(int) $s['id']]['counts'] <= 0;
$waiting = count(array_filter($slips, static fn($s) => $s['status'] === 'waiting'));

$one = null;
if (($want = $num($_GET['slip'] ?? null)) && !$error) {
    foreach ($slips as $s) {
        $one = (int) $s['id'] === $want ? $s : $one;
    }
    $one = $one ?? (($s = slip_get($pdo, $want)) && (int) $s['parent_id'] === $parentId ? $s : null);
    $flash = $one || $flash ? $flash : ['type' => 'warning', 'message' => 'That slip was not found.'];
}
$slipRow = static function (array $s) use ($h, $day, $cancelled): string {
    return '<a href="i-have-paid.php?slip=' . (int) $s['id'] . '"><span class="row-main"><strong>' . $h(fee_money($s['amount'])) . ' ' . slip_badge((string) $s['status'], $cancelled($s)) . '</strong><small>Paid on ' . $h($day($s['paid_on'])) . ', '
        . $h($s['method']) . '</small>' . ($s['status'] === 'declined' ? '<small>' . $h($s['reason']) . '</small>' : '') . '</span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>';
};
// What the page checks before sending, so that a photo does not have to be chosen twice; the server checks it again.
$known = [];
foreach ($slips as $s) {
    if (in_array($s['status'], ['waiting', 'accepted'], true) && !$cancelled($s)) {
        $known[] = [(int) round((float) $s['amount'] * 100), $s['paid_on']];
    }
}
$owed = array_sum(array_column($lines, 'owed'));
$byKid = [];
foreach ($lines as $l) {
    $byKid[$l['student']][] = $l;
}
$bank = [];
if (!empty($SCH['bank_set'])) {
    $bank = array_filter(['Bank' => $SCH['bank_name'], 'Account name' => $SCH['bank_account_name'], 'Account number' => $SCH['bank_account_number']], static fn($v) => trim((string) $v) !== '');
}
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= slip_css() ?>
  <style>
    .pay-fields { display: grid; gap: 0 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr)) }
    .pay-sum { font-size: 1.25rem; font-weight: 600; font-variant-numeric: tabular-nums }
    .slip-pick { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr)) }
    .slip-pick > div { position: relative }
    .slip-pick input { position: absolute; inset: 0; width: 100%; height: 48px; opacity: 0; cursor: pointer; font-size: 16px }
    .slip-pick label { margin: 0; min-height: 48px }
    .slip-pick > div:focus-within label { outline: 2px solid var(--accent); outline-offset: 2px }
    @media (hover: hover) and (pointer: fine) { .slip-pick .by-camera { display: none } }
    .picked { display: flex; align-items: center; gap: .75rem; margin-top: .75rem; padding: .5rem; border: 1px solid var(--border); border-radius: var(--r-lg) }
    .picked[hidden], .same-box[hidden] { display: none }
    .picked img { width: 56px; height: 56px; object-fit: cover; border-radius: 8px }
    .picked strong { flex: 1; min-width: 0; overflow-wrap: anywhere; font-weight: 500 }
    .fee-tick { cursor: pointer; margin: 0 }
    .fee-tick input { width: 22px; height: 22px; flex: none }
    .block > .fold > summary, .fee-list > summary { padding: .5rem 1.5rem }
    @media (max-width: 767.98px) { .block > .fold > summary, .fee-list > summary { padding: .5rem 1rem } }
  </style>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => $one ? 'Payment slip' : 'I have paid', 'back' => $one ? 'dashboard/i-have-paid.php' : ($child ? 'dashboard/invoice.php?child=' . $child : 'dashboard/invoices.php')]); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
      <?php if ($one): $g = $receipts[(int) $one['id']] ?? null; $void = $cancelled($one); ?>
        <div class="phead"><div>
          <h1 class="page-title">Payment slip</h1>
          <p>Sent on <?= $h($day($one['created_at'])) ?></p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>
        <div class="grid-2">
          <section class="block">
            <header class="block-head"><h2><?= $h(fee_money($one['amount'])) ?></h2><?= slip_badge((string) $one['status'], $void) ?></header>
            <div class="block-body">
              <?php if ($one['status'] === 'waiting'): ?>
                <p class="mb-0">The school has not looked at it yet. What you owe changes only after the school has accepted it.</p>
              <?php elseif ($one['status'] === 'accepted'): ?>
                <p><?= $void ? 'The school accepted this slip and cancelled the payment later. The reason is on the receipt.' : 'The school accepted this slip on ' . $h($day($one['decided_at'])) . '. Thank you.' ?>
                  <?php if ($g && abs((float) $g['amount'] - (float) $one['amount']) > 0.004): ?>The school recorded <strong><?= $h(fee_money($g['amount'])) ?></strong>, not the amount you typed.<?php endif; ?></p>
                <?php if ($g): ?><a class="btn btn-primary btn-block" href="family-receipt.php?id=<?= (int) $g['id'] ?>">See the receipt</a><?php endif; ?>
              <?php elseif ($one['status'] === 'declined'): ?>
                <p>The school did not accept this slip on <?= $h($day($one['decided_at'])) ?>.</p>
                <div class="alert alert-warning"><strong>Reason:</strong> <?= $h($one['reason']) ?></div>
                <div class="btn-row"><a class="btn btn-primary" href="i-have-paid.php">Send a new slip</a><a class="btn btn-secondary" href="support.php?category=fees">Write to the school</a></div>
              <?php else: ?>
                <p class="mb-0">You took this slip back. The school does not look at it.</p>
              <?php endif; ?>
            </div>
            <div class="rows slip-facts">
              <?php
              $chosen = slip_fees($one);
              $names = [];
              foreach ($lines as $l) {
                  if (in_array($l['kind'] . '-' . $l['id'], $chosen, true)) {
                      $names[] = $l['label'] . ' (' . $l['student'] . ')';
                  }
              }
              foreach (array_filter(['Date you paid' => $day($one['paid_on']), 'How you paid' => $one['method'], 'Paid from' => $one['bank'], 'Reference' => $one['reference'], 'Your note' => $one['note'],
                  'For' => $chosen ? ($one['status'] === 'waiting' ? implode(', ', $names) : '') : 'The school shares it over the open fees'], static fn($v) => trim((string) $v) !== '') as $k => $v): ?>
                <div><span class="row-main"><small><?= $h($k) ?></small><strong><?= nl2br($h($v)) ?></strong></span></div>
              <?php endforeach; ?>
            </div>
            <?php if ($one['status'] === 'waiting'): ?>
              <form method="post" class="block-body pt-3" onsubmit="return confirm('Take this slip back? The school will not look at it any more.')">
                <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="withdraw"><input type="hidden" name="slip" value="<?= (int) $one['id'] ?>">
                <button class="btn btn-outline-danger btn-block">Take this slip back</button>
              </form>
            <?php endif; ?>
          </section>
          <?php if ($one['status'] !== 'withdrawn'): ?>
          <section class="block"><header class="block-head"><h2>The slip</h2></header>
            <div class="block-body"><?= slip_file_html($one) ?: '<p class="text-muted mb-0">You sent no picture with this slip.</p>' ?></div></section>
          <?php endif; ?>
        </div>

      <?php else: ?>
        <div class="phead"><div>
          <h1 class="page-title">I have paid</h1>
          <p>Send the slip of your payment. The school checks it, and you get the receipt here.</p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>

        <?php if ($loadError): ?>
          <div class="alert alert-danger">This information could not be loaded. Please try again later.</div>
        <?php elseif (!$kids): ?>
          <?= parent_children_rows([], static fn($k) => '') ?>
        <?php else: ?>
        <?php if ($slips): $first = array_slice($slips, 0, max(3, min(SLIP_MAX_WAITING, $waiting))); $older = array_slice($slips, count($first)); ?>
          <section class="block">
            <header class="block-head"><h2>Slips you sent</h2><?php if ($waiting): ?><p><?= $waiting ?> waiting for the school</p><?php endif; ?></header>
            <div class="rows"><?= implode('', array_map($slipRow, $first)) ?></div>
            <?php if ($older): ?><details class="fold"><summary><span class="row-main">Older slips</span><span class="row-end"><?= count($older) ?></span></summary><div class="rows"><?= implode('', array_map($slipRow, $older)) ?></div></details><?php endif; ?>
          </section>
        <?php endif; ?>
        <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert" id="slipError"><?= $h($error) ?></div><?php endif; ?>

        <div class="grid-2 is-wide">
          <?php if ($waiting >= SLIP_MAX_WAITING): ?>
            <section class="block"><?= ui_empty('Please wait for the school', 'You have ' . $waiting . ' slips waiting. When the school has answered one, you can send the next.', 'clock') ?></section>
          <?php else: ?>
          <form method="post" action="i-have-paid.php<?= $child ? '?child=' . $child : '' ?>" enctype="multipart/form-data" class="block" id="slipForm" data-guard="<?= $error !== '' ? 'unsaved' : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="key" value="<?= $h($in['key']) ?>">
            <header class="block-head"><h2><?= $slips ? 'Send another slip' : 'Your payment' ?></h2></header>
            <div class="block-body">
              <div class="pay-fields">
                <div class="form-group"><label for="amount">Amount you paid (&#8358;)</label>
                  <input class="form-control pay-sum" id="amount" name="amount" inputmode="decimal" autocomplete="off" maxlength="16" required placeholder="0" value="<?= $h($in['amount']) ?>">
                  <small class="form-text text-muted" id="amountSays"><?= $owed > 0 ? 'You owe ' . $h(fee_money($owed)) . ' in all.' : 'There is nothing to pay here at the moment. You can still send a slip if you paid.' ?></small></div>
                <div class="form-group"><label for="paid_on">Date you paid</label>
                  <input type="date" class="form-control" id="paid_on" name="paid_on" required max="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d', strtotime('-1 year')) ?>" value="<?= $h($in['paid_on']) ?>"></div>
                <div class="form-group"><label for="method">How you paid</label>
                  <select class="custom-select" id="method" name="method"><?php foreach (fee_payment_methods() as $m): ?><option<?= $m === $in['method'] ? ' selected' : '' ?>><?= $h($m) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="bank">From which bank or app <span class="text-muted">(optional)</span></label>
                  <input class="form-control" id="bank" name="bank" maxlength="100" value="<?= $h($in['bank']) ?>"></div>
              </div>

              <?php if ($demo): ?>
                <div class="alert alert-info">In the demo no photo or file can be sent. The rest of this form works without one.</div>
              <?php else: ?>
              <div class="form-group" role="group" aria-labelledby="pickSays">
                <div class="mb-2" id="pickSays"><strong>The slip</strong><small class="d-block text-muted">A photo, a screenshot from your bank app, or a PDF.</small></div>
                <div class="slip-pick">
                  <div class="by-camera"><label class="btn btn-secondary btn-block" for="photo"><i class="fe fe-camera mr-2" aria-hidden="true"></i>Take a photo</label><input type="file" id="photo" name="photo" accept="image/*" capture="environment"<?= upload_attrs(SLIP_MAX_BYTES) ?>></div>
                  <div><label class="btn btn-secondary btn-block" for="file"><i class="fe fe-image mr-2" aria-hidden="true"></i>Choose a photo or PDF</label><input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf"<?= upload_attrs(SLIP_MAX_BYTES) ?>></div>
                </div>
                <div class="picked" id="picked" hidden><img alt="" hidden><i class="fe fe-file-text" aria-hidden="true" hidden></i><strong></strong><button type="button" class="btn btn-link" id="unpick">Remove</button></div>
              </div>
              <?php endif; ?>
              <div class="form-group"><label for="reference">Reference on the slip <span class="text-muted">(optional)</span></label>
                <input class="form-control" id="reference" name="reference" maxlength="100" autocomplete="off" value="<?= $h($in['reference']) ?>" aria-describedby="refSays">
                <small class="form-text text-muted" id="refSays">The transfer or teller number. Type it if you have no picture.</small></div>
              <div class="form-group mb-0"><label for="note">Note for the school <span class="text-muted">(optional)</span></label>
                <textarea class="form-control" id="note" name="note" rows="2" maxlength="500"><?= $h($in['note']) ?></textarea></div>
            </div>

            <?php if ($lines): ?>
            <details class="fold fee-list" id="feeList"<?= array_diff($all, $in['fees']) ? ' open' : '' ?>>
              <summary><span class="row-main"><strong>What it is for</strong><small id="feeSays">All open fees. The school shares it.</small></span></summary>
              <p class="block-body small text-muted mb-0 pt-0">Take a tick away if the money is not for that fee. Not sure? Leave everything ticked, and the school shares it, the oldest fee first.</p>
              <?php foreach ($byKid as $name => $list): ?>
                <div class="block-head"><h3><?= $h($name) ?></h3></div>
                <div class="rows">
                  <?php foreach ($list as $l): $k = $l['kind'] . '-' . $l['id']; ?>
                    <div><label class="fee-tick d-flex align-items-center flex-fill" style="gap:1rem;min-height:44px"><input type="checkbox" name="fees[]" value="<?= $h($k) ?>"<?= in_array($k, $in['fees'], true) ? ' checked' : '' ?>>
                      <span class="row-main"><strong><?= $h($l['label']) ?></strong><small><?= $h(fee_term_words($l['session'] . '|' . $l['term'])) ?></small></span><span class="row-end"><?= $h(fee_money($l['owed'])) ?></span></label></div>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </details>
            <?php endif; ?>

            <div class="block-body pt-3">
              <div class="same-box" id="sameBox"<?= $same ? '' : ' hidden' ?>>
                <div class="alert alert-warning"><span id="sameSays"><?= $h($same ? implode(' ', $same) : 'You already sent a slip for this amount and date.') ?></span>
                  <label class="d-flex align-items-center mb-0 mt-2" style="gap:.75rem;min-height:44px"><input type="checkbox" name="same_ok" id="same_ok" value="1" style="width:22px;height:22px;flex:none"> Yes, I paid this amount twice</label></div>
              </div>
              <p class="text-danger" id="slipSays" role="alert" hidden></p>
              <div class="form-actions mt-0"><button class="btn btn-primary">Send to the school</button></div>
            </div>
          </form>
          <?php endif; ?>

          <section class="block">
            <header class="block-head"><h2>The school's account</h2></header>
            <?php if ($bank): ?>
              <ul class="rows">
                <?php foreach ($bank as $k => $v): ?>
                  <li><span class="row-main"><small><?= $h($k) ?></small><strong><?= $h($v) ?></strong></span><?php if ($k === 'Account number'): ?><button type="button" class="btn btn-outline-primary" style="min-height:44px" data-copy="<?= $h($v) ?>" aria-label="Copy the account number"><i class="fe fe-copy" aria-hidden="true"></i><span>Copy</span></button><?php endif; ?></li>
                <?php endforeach; ?>
              </ul>
              <div class="block-body pt-3"><p class="mb-0 text-muted">Write your child's name as the payment reference. Keep the slip until you have the receipt.</p></div>
            <?php else: ?>
              <div class="block-body"><p class="mb-0">Pay to <?= $h($SCH['bank_sentence']) ?>. Keep the slip until you have the receipt.</p></div>
            <?php endif; ?>
          </section>
        </div>
        <?php endif; ?>
      <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
  <?= form_script('file-check') . form_script('form-guard') ?>
  <script>
  (function () {
    // Copy the account number, also on an address without https.
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-copy]');
      if (!b) return;
      var text = b.getAttribute('data-copy'), word = b.querySelector('span');
      function done(ok) {
        if (!ok) { rindaToast('Could not copy. Press and hold the number to copy it.', 'bad'); return; }
        word.textContent = 'Copied';
        setTimeout(function () { word.textContent = 'Copy'; }, 2500);
      }
      function old() {
        var t = document.createElement('textarea'), ok = false;
        t.value = text; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
        document.body.appendChild(t); t.select();
        try { ok = document.execCommand('copy'); } catch (x) { /* not allowed */ }
        t.remove(); b.focus(); done(ok);
      }
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(function () { done(true); }, old); else old();
    });

    var form = document.getElementById('slipForm');
    if (!form) return;
    var KNOWN = <?= json_encode($known, JSON_HEX_TAG | JSON_HEX_AMP) ?>, OWED = <?= (int) round($owed * 100) ?>, DEMO = <?= $demo ? 'true' : 'false' ?>;
    var $ = function (id) { return document.getElementById(id); };
    var amount = $('amount'), date = $('paid_on'), box = $('sameBox'), says = $('slipSays'), owes = $('amountSays'), owesText = owes.textContent;
    function kobo() { // null: not an amount
      var t = amount.value.replace(/[\s,₦]/g, '');
      return /^\d{1,10}(\.\d{1,2})?$/.test(t) ? Math.round(parseFloat(t) * 100) : null;
    }
    function seen() { var k = kobo(); return KNOWN.some(function (s) { return s[0] === k && s[1] === date.value; }); }
    var fromServer = !box.hidden;
    function look(e) {
      var k = kobo();
      if (e) fromServer = false;
      if (seen() && box.hidden) $('sameSays').textContent = 'You already sent a slip for this amount and date.';
      box.hidden = !(fromServer || seen());
      if (box.hidden) $('same_ok').checked = false;
      owes.textContent = OWED && k > OWED ? 'This is more than you owe here. You can still send it, and the school will contact you.' : owesText;
      says.hidden = true;
    }
    amount.addEventListener('input', look); date.addEventListener('input', look); look();

    // Camera or file: the last one chosen is sent, and shown small.
    var inputs = [$('photo'), $('file')].filter(Boolean), picked = $('picked');
    function used() { return inputs.filter(function (i) { return i.files && i.files.length; })[0]; }
    function empty(i) { i.value = ''; i.dispatchEvent(new Event('change', { bubbles: true })); }
    function preview() {
      var i = used(), f = i && i.files[0], img = picked.querySelector('img'), ico = picked.querySelector('i');
      if (img.src) { URL.revokeObjectURL(img.src); img.removeAttribute('src'); }
      picked.hidden = !f;
      if (!f) return;
      var pic = /^image\//.test(f.type);
      img.hidden = !pic; ico.hidden = pic;
      if (pic) img.src = URL.createObjectURL(f);
      picked.querySelector('strong').textContent = i.id === 'photo' ? 'Your photo' : f.name;
      says.hidden = true;
    }
    inputs.forEach(function (i) {
      i.addEventListener('change', function () {
        if (i.files.length) inputs.forEach(function (o) { if (o !== i && o.files.length) empty(o); });
        preview();
      });
    });
    if ($('unpick')) $('unpick').addEventListener('click', function () { inputs.forEach(function (i) { if (i.files.length) empty(i); }); });

    // What it is for, in one line
    var ticks = [].slice.call(form.querySelectorAll('input[name="fees[]"]'));
    function fees() {
      var n = ticks.filter(function (t) { return t.checked; }).length;
      if ($('feeSays')) $('feeSays').textContent = n === ticks.length ? 'All open fees. The school shares it.' : n ? n + ' of ' + ticks.length + ' open fees' : 'Nothing ticked: the school decides';
    }
    ticks.forEach(function (t) { t.addEventListener('change', fees); });
    fees();

    form.addEventListener('submit', function (e) {
      var why = '', at = null;
      if (!kobo()) { why = 'Type the amount you paid in numbers, like 150000.'; at = amount; }
      else if (!DEMO && !used() && !$('reference').value.trim()) { why = 'Add a photo or PDF of the slip, or type the reference, so that the school can find your payment.'; at = $('reference'); }
      else if (!box.hidden && !$('same_ok').checked) { why = 'If you really paid this amount twice, tick the box above. Otherwise you do not need to send it again.'; at = $('same_ok'); }
      if (why) { e.preventDefault(); e.stopImmediatePropagation(); says.textContent = why; says.hidden = false; at.focus({ preventScroll: true }); says.scrollIntoView({ block: 'center' }); }
    }, true);
    if ($('slipError')) $('slipError').scrollIntoView({ block: 'center' });
  })();
  </script>
</body>

</html>
