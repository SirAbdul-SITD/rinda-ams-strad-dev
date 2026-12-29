<?php
// Administration > Finance > Family payment: one sum from a parent, shared over the open fees of all their children.
// ?parent=ID or ?student=ID opens a family, ?q= searches. The saving is in includes/fee-pay.php.
declare(strict_types=1);

$pageTitle  = 'Family Payment';
$activePage = 'invoices';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/fee-pay.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = static fn($k): int => is_scalar($_GET[$k] ?? null) ? max(0, (int) $_GET[$k]) : 0;
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
$currSession = (string) $curr_session;

$parentId = $num('parent');
$studentId = $num('student');
$people = fee_family_people($pdo);
if (!$parentId && $studentId) {
    $parentId = $people['main'][$studentId] ?? 0;
}
$family = null; // the open family: name, phone, email, children
if ($parentId) {
    $p = $people['parents'][$parentId] ?? null;
    if ($p) {
        $studentId = 0;
        $family = ['name' => $p['name'], 'phone' => $p['phone'], 'email' => $p['email'], 'active' => $p['active'], 'children' => fee_family_children($pdo, $parentId)];
    }
} elseif ($studentId && ($one = fee_family_children($pdo, 0, [$studentId]))) {
    $family = ['name' => $one[$studentId]['student'], 'phone' => '', 'email' => '', 'active' => false, 'children' => $one];
}
$lost = !$family && ($num('parent') || $num('student'));
$self = 'family-payment.php?' . ($parentId ? 'parent=' . $parentId : 'student=' . $studentId);
$lines = $family ? fee_open_lines($pdo, $currSession, array_keys($family['children'])) : [];
$owed = array_sum(array_column($lines, 'owed'));

// What the form shows: the first time nothing, after a refusal what was typed.
$in = ['sum' => '', 'method' => 'Bank transfer', 'paid_on' => date('Y-m-d'), 'reference' => '', 'note' => '', 'notify' => true, 'key' => bin2hex(random_bytes(16)), 'line' => []];
$error = $hint = '';
$same = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $family) {
    $text = static fn($k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    foreach (['sum', 'method', 'paid_on', 'reference', 'note', 'key'] as $k) {
        $in[$k] = $text($k);
    }
    $in['notify'] = !empty($_POST['notify']);
    $in['line'] = array_filter(is_array($_POST['line'] ?? null) ? $_POST['line'] : [], static fn($v) => is_string($v) && trim($v) !== '');
    $sum = fee_typed_amount($in['sum']);
    $send = [];
    foreach ($in['line'] as $k => $v) {
        $amount = fee_typed_amount($v);
        [$kind, $id] = explode('-', (string) $k) + ['', 0];
        if ($amount === null) {
            $error = $error ?: '"' . mb_substr($v, 0, 20) . '" is not an amount. Type numbers only, like 25000.';
        }
        $send[] = ['kind' => $kind, 'id' => (int) $id, 'amount' => (float) $amount];
    }
    if (!csrf_ok()) {
        $error = 'You were away for a while. Nothing was saved. Please check the form and record the payment again.';
    } elseif (!$sum) {
        $error = 'Enter the sum received, like 150000.';
    } elseif ($sum > round($owed, 2)) {
        $error = $owed > 0 ? fee_money($sum) . ' is more than this family owes. They owe ' . fee_money($owed) . '. Rinda cannot keep money for later: record ' . fee_money($owed) . ' or less, or create the next invoice first.'
            : 'This family owes nothing, so no payment can be recorded.';
    } elseif (!$error && !array_filter(array_column($send, 'amount'))) { // sent without scripts: show how the sum is shared first
        $in['line'] = [];
        $hint = 'The sum is shared over the oldest fees. Check the lines and press Record payment again.';
        foreach (fee_family_spread($lines, $sum) as $i => $v) {
            if ($i !== 'left' && $v > 0) {
                $in['line'][$lines[$i]['kind'] . '-' . $lines[$i]['id']] = (string) $v;
            }
        }
    } elseif (!$error) {
        $r = fee_family_pay($pdo, $send, ['sum' => $sum, 'parent_id' => $parentId, 'student_id' => $studentId, 'method' => $in['method'], 'paid_on' => $in['paid_on'],
            'reference' => $in['reference'], 'note' => $in['note'], 'key' => $in['key'], 'session' => $currSession, 'same_ok' => !empty($_POST['same_ok'])],
            ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name]);
        if ($r['ok']) {
            $mailed = !$r['again'] && fee_family_tell($pdo, $SCH, $r['id'], $in['notify']);
            $_SESSION['family_flash'] = ['type' => 'success', 'message' => $r['message'] . ($mailed ? ' The receipt was emailed to the parent.' : ($in['notify'] && !$r['again'] && $parentId ? ' No email was sent: the parent has no working email address.' : ''))];
            header('Location: family-receipt.php?id=' . $r['id']);
            exit;
        }
        $error = $r['message'];
        $same = $r['same'];
        $lines = fee_open_lines($pdo, $currSession, array_keys($family['children'])); // the balances of now
        $owed = array_sum(array_column($lines, 'owed'));
    }
}
$found = !$family && $q !== '' ? fee_family_search($pdo, $q) : [];
$receipts = $family ? fee_family_list($pdo, $parentId ? ['parent' => $parentId] : ['student' => $studentId]) : ($q === '' ? fee_family_list($pdo, [], 8) : []);

// School services of earlier years that are still marked Unpaid are in no balance here; say so.
$oldServices = 0.0;
foreach ($family ? service_charges($pdo, ['students' => array_keys($family['children'])]) : [] as $c) {
    $oldServices += $c['owed'] > 0 && $c['session'] !== $currSession ? $c['owed'] : 0;
}
$terms = [];
foreach ($lines as $l) {
    $terms[$l['session'] . '|' . $l['term']][] = $l;
}
$kidOwes = [];
foreach ($lines as $l) {
    $kidOwes[$l['student_id']] = ($kidOwes[$l['student_id']] ?? 0) + $l['owed'];
}
// The other parents of these children, to change who paid
$others = [];
foreach ($family['children'] ?? [] as $kid) {
    foreach ($people['all'][$kid['id']] ?? [] as $id) {
        if ($id !== $parentId) {
            $others[$id] = $people['parents'][$id]['name'];
        }
    }
}
$receiptRow = static function (array $g) use ($h): string {
    $names = fee_join_names(array_column($g['lines'], 'student_name'));
    $state = $g['counts'] <= 0 ? '<span class="badge badge-danger">Cancelled</span>' : ($g['counts'] < (float) $g['amount'] - 0.004 ? '<span class="badge badge-warning">Partly cancelled</span>' : '');
    return '<a href="family-receipt.php?id=' . (int) $g['id'] . '"><span class="row-ico"><i class="fe fe-file-text" aria-hidden="true"></i></span><span class="row-main"><strong>' . $h($g['payer_name']) . ' ' . $state . '</strong><small>'
        . $h(date('j M Y', strtotime((string) $g['paid_on']))) . ', ' . $h($g['method']) . ', for ' . $h($names) . '</small></span><span class="row-end"><strong>' . $h(fee_money($g['amount'])) . '</strong><br><small>' . $h(fee_family_number((int) $g['id'])) . '</small></span></a>';
};

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  .fp-line .row-end { min-width: 7rem }
  .fp-line input.form-control { width: 9.5rem; text-align: right; font-variant-numeric: tabular-nums }
  .fp-line .fp-box { width: 9.5rem; display: flex; justify-content: flex-end }
  .fp-line label.fp-tick { display: inline-flex; align-items: center; gap: .5rem; min-height: 44px; margin: 0; cursor: pointer }
  .fp-line label.fp-tick input { width: 20px; height: 20px }
  .fp-line.is-paid { background: var(--accent-subtle) }
  .fp-state { flex: 1 1 100%; margin: 0; font-weight: 500 }
  .fp-fields { display: grid; gap: 0 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr)) }
  .fp-sum { font-size: 1.25rem; font-weight: 600; font-variant-numeric: tabular-nums }
  .fp-tel { display: inline-flex; align-items: center; min-height: 44px }
  @media screen and (min-width: 768px) { .fp-bar { position: sticky; bottom: 0; z-index: 5; background: var(--surface); padding-bottom: 1rem; align-items: center } .fp-state { flex: 1 1 auto } }
  @media (max-width: 767.98px) { .fp-line .row-main { flex: 1 1 9rem !important } .fp-line .row-end { display: none } }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header('Family payment', $family ? ($parentId ? $family['name'] : $family['name'] . ', a student without a parent here') : 'One sum from a parent, shared over the fees of all their children.',
        $family || $q !== '' ? '<a class="btn btn-secondary" href="family-payment.php">Find another family</a>' : '<a class="btn btn-secondary" href="debtors.php">Debtors</a>') ?>

    <?php if (!$family): ?>
      <?php if ($lost): ?><div class="alert alert-warning" role="alert">That family was not found. The parent may have no child linked any more. Search below.</div><?php endif; ?>
      <form method="get" class="block" role="search">
        <div class="block-body pt-4">
          <label for="q">Who is paying?</label>
          <div class="d-flex" style="gap:.5rem">
            <input type="search" class="form-control" id="q" name="q" value="<?= $h($q) ?>" placeholder="Parent, phone, child or admission number" maxlength="80" autocomplete="off" required <?= $q === '' ? 'autofocus' : '' ?>>
            <button class="btn btn-primary">Find</button>
          </div>
        </div>
      </form>
      <?php if ($q !== ''): ?>
        <section class="block">
          <header class="block-head"><h2><?= $found ? $h(dash_plural(count($found), 'family', 'families')) . ' found' : 'Nobody found' ?></h2></header>
          <?php if (!$found): ?>
            <div class="empty"><span class="empty-ico"><i class="fe fe-search" aria-hidden="true"></i></span><h3>No family for "<?= $h($q) ?>"</h3><p>Try only the surname, a part of the phone number, or the child's admission number.</p></div>
          <?php else: ?>
            <div class="rows">
              <?php foreach ($found as $f): ?>
                <a href="family-payment.php?<?= $f['parent_id'] ? 'parent=' . $f['parent_id'] : 'student=' . $f['student_id'] ?>">
                  <span class="row-main"><strong><?= $h($f['name'] !== '' ? $f['name'] : ($f['children'][0]['student'] ?? '')) ?></strong>
                    <small><?= $f['name'] === '' ? 'Student without a parent here' : $h(fee_join_names(array_map(static fn($c) => $c['student'] . ' (' . ($c['status'] === 1 ? ($c['class'] ?: 'no class') : 'left') . ')', $f['children']))) ?><?= $f['phone'] !== '' ? ' &middot; ' . $h($f['phone']) : '' ?></small></span>
                  <span class="row-end"><?= $f['owed'] > 0 ? '<strong>' . $h(fee_money($f['owed'])) . '</strong><br><small>owed</small>' : 'Owes nothing' ?></span>
                  <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
                </a>
              <?php endforeach; ?>
            </div>
            <?php if (count($found) === 20): ?><p class="block-body small text-muted mb-0">Only the first 20 are shown. Type more of the name.</p><?php endif; ?>
          <?php endif; ?>
        </section>
      <?php else: ?>
        <section class="block">
          <header class="block-head"><h2>Latest family payments</h2></header>
          <?php if ($receipts): ?><div class="rows"><?= implode('', array_map($receiptRow, $receipts)) ?></div>
          <?php else: ?><div class="empty"><span class="empty-ico"><i class="fe fe-users" aria-hidden="true"></i></span><h3>No family payment yet</h3><p>When a parent pays for two or three children at once, record it here one time. The parent gets one receipt for everything.</p></div><?php endif; ?>
        </section>
      <?php endif; ?>

    <?php else: ?>
      <section class="block">
        <header class="block-head"><div><h2><?= $parentId ? 'Children' : 'Student' ?></h2></div>
          <?php if ($family['phone'] !== ''): ?><a class="fp-tel" href="tel:<?= $h(preg_replace('/[^\d+]/', '', $family['phone'])) ?>"><i class="fe fe-phone mr-2" aria-hidden="true"></i><?= $h($family['phone']) ?></a><?php endif; ?></header>
        <div class="rows">
          <?php foreach ($family['children'] as $kid): ?>
            <div><span class="row-main"><strong><a href="../academics/student.php?admission_no=<?= rawurlencode($kid['admission_no']) ?>"><?= $h($kid['student']) ?></a><?= fee_left_badge($kid['status']) ?></strong><small><?= $h(implode(', ', array_filter([$kid['class'], $kid['admission_no']]))) ?></small></span>
              <span class="row-end"><?= !empty($kidOwes[$kid['id']]) ? '<strong>' . $h(fee_money($kidOwes[$kid['id']])) . '</strong>' : 'Owes nothing' ?></span></div>
          <?php endforeach; ?>
          <?php if ($others): ?><div><span class="row-main small">Paid by the other parent? <?php foreach ($others as $id => $name): ?><a class="fp-tel mr-2" href="family-payment.php?parent=<?= $id ?>"><?= $h($name) ?></a> <?php endforeach; ?></span></div><?php endif; ?>
        </div>
      </section>

      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert" id="fpError"><?= $h($error) ?></div><?php endif; ?>
      <?php if ($hint !== ''): ?><div class="alert alert-info" role="status"><?= $h($hint) ?></div><?php endif; ?>

      <?php if (!$lines): ?>
        <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-check" aria-hidden="true"></i></span><h3>Everything is paid</h3><p>There is no open invoice or school service for this family, so there is nothing to record.</p><a class="btn btn-secondary" href="family-payment.php">Find another family</a></div></section>
      <?php else: ?>
      <form method="post" action="<?= $h($self) ?>" id="familyForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
        <input type="hidden" name="key" value="<?= $h($in['key']) ?>">
        <section class="block">
          <header class="block-head"><h2>Payment</h2><p>They owe <strong><?= $h(fee_money($owed)) ?></strong> in all</p></header>
          <div class="block-body">
            <div class="fp-fields">
              <div class="form-group"><label for="sum">Sum received (&#8358;)</label>
                <input class="form-control fp-sum" id="sum" name="sum" inputmode="decimal" autocomplete="off" maxlength="16" required value="<?= $h($in['sum']) ?>" placeholder="0" <?= $error === '' ? 'autofocus' : '' ?>></div>
              <div class="form-group"><label for="method">How it was paid</label>
                <select class="custom-select" id="method" name="method"><?php foreach (fee_payment_methods() as $m): ?><option <?= $m === $in['method'] ? 'selected' : '' ?>><?= $h($m) ?></option><?php endforeach; ?></select></div>
              <div class="form-group"><label for="paid_on">Date paid</label>
                <input type="date" class="form-control" id="paid_on" name="paid_on" max="<?= date('Y-m-d') ?>" value="<?= $h($in['paid_on']) ?>" required></div>
              <div class="form-group"><label for="reference">Reference <span class="text-muted">(optional)</span></label>
                <input class="form-control" id="reference" name="reference" maxlength="100" autocomplete="off" value="<?= $h($in['reference']) ?>" placeholder="Teller or transfer number"></div>
            </div>
            <div class="form-group"><label for="note">Note <span class="text-muted">(optional)</span></label>
              <input class="form-control" id="note" name="note" maxlength="255" autocomplete="off" value="<?= $h($in['note']) ?>"></div>
            <?php if ($parentId): ?>
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="notify" name="notify" value="1" <?= $in['notify'] ? 'checked' : '' ?>>
              <label class="custom-control-label" for="notify">Email the receipt to the parent<?= $family['email'] === '' ? ' (no email address here)' : '' ?></label>
            </div>
            <?php endif; ?>
          </div>
        </section>

        <section class="block">
          <header class="block-head"><div><h2>What it pays</h2><p>Shared over the oldest fees first. You can change every line.</p></div>
            <div class="btn-row"><button type="button" class="btn btn-secondary" id="fpAll">Pay all</button><button type="button" class="btn btn-secondary" id="fpAgain">Share again</button></div></header>
          <?php foreach ($terms as $t => $list): ?>
            <div class="block-head"><h3><?= $h(fee_term_words((string) $t)) ?></h3><p><?= $h(fee_money(array_sum(array_column($list, 'owed')))) ?> owed</p></div>
            <div class="rows">
              <?php foreach ($list as $l): $k = $l['kind'] . '-' . $l['id']; $service = $l['kind'] !== 'invoice'; $was = $in['line'][$k] ?? ''; ?>
                <div class="fp-line" data-owed="<?= number_format($l['owed'], 2, '.', '') ?>" data-kind="<?= $service ? 'service' : 'invoice' ?>">
                  <span class="row-main"><strong><?= $h($l['label']) ?></strong><small><?= $h($l['student']) ?><?= $l['status'] !== 1 ? ' (left)' : '' ?></small>
                    <small><?= $h(fee_money($l['owed'])) ?> owed<?= $l['paid'] > 0 ? ' of ' . $h(fee_money($l['amount'])) : '' ?></small></span>
                  <span class="fp-box"><?php if ($service): ?>
                    <label class="fp-tick" title="A school service can only be paid in full"><input type="checkbox" name="line[<?= $h($k) ?>]" value="<?= number_format($l['owed'], 2, '.', '') ?>" <?= $was !== '' ? 'checked' : '' ?>> Pay in full</label>
                  <?php else: ?>
                    <input class="form-control" name="line[<?= $h($k) ?>]" inputmode="decimal" autocomplete="off" maxlength="16" value="<?= $h($was) ?>" placeholder="0" aria-label="<?= $h('Amount for ' . $l['label'] . ', ' . $l['student'] . ', ' . fee_term_words((string) $t)) ?>">
                  <?php endif; ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
          <div class="block-body pt-3">
            <?php if (array_filter($lines, static fn($l) => $l['kind'] !== 'invoice')): ?><p class="small text-muted mb-2">School services can only be paid in full, so they are ticked only when the money covers them.</p><?php endif; ?>
            <?php if ($oldServices > 0): ?><p class="small text-muted mb-2">School services of earlier years still marked Unpaid are not in this list: <?= $h(fee_money($oldServices)) ?>. Mark them on the page of the service.</p><?php endif; ?>
            <?php if ($same): ?>
              <div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="same_ok" name="same_ok" value="1"><label class="custom-control-label" for="same_ok">Yes, this is a second payment of the same sum. <a href="family-receipt.php?id=<?= $same ?>">See the first one</a></label></div>
            <?php endif; ?>
            <div class="form-actions fp-bar"><p class="fp-state" id="fpState" role="status" aria-live="polite"></p><button class="btn btn-primary" id="fpSave">Record payment</button></div>
          </div>
        </section>
      </form>
      <?php endif; ?>

      <?php if ($receipts): ?>
        <section class="block"><header class="block-head"><h2>Earlier family payments</h2></header><div class="rows"><?= implode('', array_map($receiptRow, $receipts)) ?></div></section>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
(function () {
  var form = document.getElementById('familyForm');
  if (!form) return;
  var sum = document.getElementById('sum'), state = document.getElementById('fpState'), save = document.getElementById('fpSave');
  var lines = [].map.call(form.querySelectorAll('.fp-line'), function (row) {
    return { row: row, input: row.querySelector('input'), service: row.dataset.kind === 'service', owed: Math.round(parseFloat(row.dataset.owed) * 100) };
  });
  var owes = lines.reduce(function (n, l) { return n + l.owed; }, 0);
  // Money is counted in kobo, so that no part of a naira gets lost. null: not an amount.
  function kobo(text) {
    var t = String(text).replace(/[\s,₦]/g, '');
    if (t === '') return 0;
    return /^\d{1,10}(\.\d{1,2})?$/.test(t) ? Math.round(parseFloat(t) * 100) : null;
  }
  function plain(k) { return (k / 100).toLocaleString('en-NG', { minimumFractionDigits: k % 100 ? 2 : 0, maximumFractionDigits: 2 }); }
  function naira(k) { return '₦' + plain(k); }
  function amount(l) { return l.service ? (l.input.checked ? l.owed : 0) : kobo(l.input.value); }
  function share(left) {
    [false, true].forEach(function (services) {
      lines.forEach(function (l) {
        if (l.service !== services) return;
        var give = services ? (l.owed <= left ? l.owed : 0) : Math.min(l.owed, left);
        if (services) l.input.checked = give > 0; else l.input.value = give ? plain(give) : '';
        left -= give;
      });
    });
  }
  function show() {
    var got = kobo(sum.value), placed = 0, wrong = '';
    lines.forEach(function (l) {
      var a = amount(l), bad = a === null || a > l.owed;
      l.row.classList.toggle('is-paid', !bad && a > 0);
      l.input.classList.toggle('is-invalid', bad);
      if (a === null) wrong = 'One of the lines is not an amount.';
      else if (bad) wrong = 'One of the lines is more than is owed for it.';
      placed += a || 0;
    });
    var text;
    if (got === null) text = 'Type the sum in numbers, like 150000.';
    else if (!got) text = 'Type the sum received.';
    else if (got > owes) text = naira(got) + ' is more than this family owes (' + naira(owes) + '). Rinda cannot keep money for later.';
    else if (wrong) text = wrong;
    else if (placed > got) text = 'The lines are ' + naira(placed - got) + ' more than the sum received.';
    else if (placed < got) {
      var open = lines.some(function (l) { return !l.service && amount(l) < l.owed; });
      text = open ? naira(got - placed) + ' is not placed on a fee yet.'
        : naira(got - placed) + ' is left, and a school service can only be paid in full. Record ' + naira(placed) + ' now and the rest when it covers a service.';
    } else text = '';
    state.textContent = text || (naira(placed) + ' placed. ' + (owes > placed ? naira(owes - placed) + ' still owed after this.' : 'Everything is paid after this.'));
    state.style.color = text && got ? 'var(--bad-text, #b91c1c)' : '';
    return text;
  }
  sum.addEventListener('input', function () { var k = kobo(sum.value); if (k !== null && k <= owes) share(k); show(); });
  lines.forEach(function (l) { l.input.addEventListener(l.service ? 'change' : 'input', show); });
  document.getElementById('fpAgain').addEventListener('click', function () { share(Math.min(kobo(sum.value) || 0, owes)); show(); });
  document.getElementById('fpAll').addEventListener('click', function () { sum.value = plain(owes); share(owes); show(); });
  form.addEventListener('submit', function (e) {
    if (show()) {
      e.preventDefault(); e.stopImmediatePropagation();
      if (!kobo(sum.value)) sum.focus();
      state.scrollIntoView({ block: 'center' });
    }
  }, true);
  if (kobo(sum.value) && !lines.some(amount)) share(Math.min(kobo(sum.value), owes));
  show();
  var error = document.getElementById('fpError');
  if (error) error.scrollIntoView({ block: 'center' });
})();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
