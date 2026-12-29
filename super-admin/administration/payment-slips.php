<?php
// Administration > Finance > Payment slips: what parents sent with "I have paid". Those that wait come first.
// ?id= opens one slip beside the family's open fees, to accept and record it or not. The rules are in includes/payment-slips.php.
declare(strict_types=1);

$pageTitle  = 'Payment Slips';
$activePage = 'invoices';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/payment-slips.php';
require_once __DIR__ . '/../../includes/fee-lines-form.php';
require_once __DIR__ . '/../../includes/form-tools.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = static fn($k): int => is_scalar($_GET[$k] ?? null) ? max(0, (int) $_GET[$k]) : 0;
$day = static fn($d): string => date('j M Y', (int) strtotime((string) $d));
$currSession = (string) $curr_session;
$who = ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name];
$flash = is_array($_SESSION['slips_flash'] ?? null) ? $_SESSION['slips_flash'] : null;
unset($_SESSION['slips_flash']);
$back = static function (string $type, string $message, string $to = 'payment-slips.php', int $receipt = 0): void {
    unset($_SESSION['attention_cache']); // the bell counts the waiting slips
    $_SESSION['slips_flash'] = ['type' => $type, 'message' => $message, 'receipt' => $receipt];
    header('Location: ' . $to);
    exit;
};

$id = $num('id');
$slip = $id ? slip_get($pdo, $id) : null;
if ($id && !$slip) {
    $back('warning', 'That slip was not found.');
}
$self = 'payment-slips.php?id=' . $id;
$error = $reason = '';
$askSame = false;

if ($slip) {
    $open = $slip['status'] === 'waiting';
    $children = fee_family_children($pdo, (int) $slip['parent_id']);
    $lines = $children ? fee_open_lines($pdo, $currSession, array_keys($children)) : [];
    $chosen = slip_fees($slip);
    foreach ($lines as $i => $l) {
        $lines[$i]['first'] = in_array($l['kind'] . '-' . $l['id'], $chosen, true);
    }
    $owed = round(array_sum(array_column($lines, 'owed')), 2);
    $plain = static fn(float $v): string => number_format($v, fmod($v, 1) ? 2 : 0);
    $in = ['sum' => $plain((float) $slip['amount']), 'method' => (string) $slip['method'], 'paid_on' => (string) $slip['paid_on'], 'reference' => (string) $slip['reference'], 'note' => '',
        'line' => fee_lines_share($lines, min((float) $slip['amount'], $owed))];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $text = static fn($k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        $no = $text('action') === 'decline';
        if ($no) {
            $reason = $text('reason');
        } else {
            foreach (['sum', 'method', 'paid_on', 'reference', 'note'] as $k) {
                $in[$k] = $text($k);
            }
            [$in['line'], $send, $error] = fee_lines_read($_POST['line'] ?? null);
        }
        $sum = fee_typed_amount($in['sum']);
        if (!csrf_ok()) {
            $error = 'You were away for a while. Nothing was saved. Please check the page and try again.';
        } elseif ($no) {
            $r = slip_decline($pdo, $SCH, $slip, $reason, $who);
            if ($r['ok']) {
                $back('success', $r['message']);
            }
            $error = $r['message'];
        } elseif (!$open) {
            $error = 'This slip is no longer waiting. Nothing was recorded.';
        } elseif (!$sum) {
            $error = 'Enter the sum received, like 150000.';
        } elseif ($sum > $owed) {
            $error = $owed > 0 ? fee_money($sum) . ' is more than this family owes. They owe ' . fee_money($owed) . '. Rinda cannot keep money for later: record ' . fee_money($owed) . ' or less, or create the next invoice first.'
                : 'This family owes nothing, so no payment can be recorded.';
        } elseif (!$error && empty($_POST['same_ok']) && ($found = slip_same($pdo, ['id' => $id, 'file_hash' => $slip['file_hash'], 'parent_id' => $slip['parent_id'], 'amount' => $sum, 'paid_on' => $in['paid_on'], 'reference' => $in['reference']]))) {
            $askSame = true;
            $error = 'This money may be recorded already: ' . $found[0]['text'] . ' Nothing was saved. If it is really another payment, tick the box above the button and try again.';
        } elseif (!$error) {
            $r = slip_accept($pdo, $slip, $send, ['sum' => $sum, 'method' => $in['method'], 'paid_on' => $in['paid_on'], 'reference' => $in['reference'], 'note' => $in['note'], 'session' => $currSession, 'same_ok' => true], $who);
            if ($r['ok']) {
                $mailed = !$r['again'] && fee_family_tell($pdo, $SCH, $r['id'], true);
                $back($r['again'] ? 'info' : 'success', $r['message'] . ($mailed ? ' The receipt was emailed to the parent.' : ($r['again'] ? '' : ' The parent can see the receipt in the parent portal.')), 'payment-slips.php', $r['id']);
            }
            $error = $r['message'];
        }
        // What is true now, after a refusal
        $slip = slip_get($pdo, $id) ?? $slip;
        $open = $slip['status'] === 'waiting';
        if (!$open && !$no) { // two people, or two presses of the button
            $error = $slip['status'] === 'accepted' ? 'This slip was already accepted. Nothing was recorded a second time.' : 'This slip is no longer waiting: it was answered or withdrawn while this page was open. Nothing was recorded.';
        }
        $lines = array_map(static fn($l) => $l + ['first' => in_array($l['kind'] . '-' . $l['id'], $chosen, true)], $children ? fee_open_lines($pdo, $currSession, array_keys($children)) : []);
        $owed = round(array_sum(array_column($lines, 'owed')), 2);
    }
    $same = $open ? slip_same($pdo, $slip) : [];
    $askSame = $askSame || $same;
    $receipt = (int) $slip['family_payment_id'] ? fee_family_load($pdo, (int) $slip['family_payment_id']) : null;
    // What the parent chose and is not open any more: paid in another way, or cancelled by the school.
    $gone = $open ? array_values(array_diff($chosen, array_map(static fn($l) => $l['kind'] . '-' . $l['id'], $lines))) : [];
    $goneIds = implode(',', array_map(static fn($k) => (int) substr($k, 8), array_filter($gone, static fn($k) => strncmp($k, 'invoice-', 8) === 0)));
    $goneNames = $goneIds === '' ? [] : array_map(static fn($i) => trim((string) $i['type']) . ' of ' . trim((string) $i['student']) . (fee_invoice_cancelled($i) ? ' (cancelled)' : (fee_invoice_owed($i) > 0 ? ' (not a child of this parent any more)' : ' (paid)')),
        slip_rows($pdo, "SELECT i.type, i.amount, i.paid_amount, i.status, CONCAT(s.firstName, ' ', COALESCE(s.lastName, '')) AS student FROM fees_invoices i INNER JOIN students s ON s.id = i.student_id WHERE i.id IN ($goneIds)"));
    $next = (int) (slip_rows($pdo, "SELECT id FROM fee_payment_slips WHERE status = 'waiting' AND id <> ? ORDER BY id > ? DESC, id LIMIT 1", [$id, $id])[0]['id'] ?? 0);
} else {
    // ---------- The list ----------
    $show = is_string($_GET['show'] ?? null) && in_array($_GET['show'], ['accepted', 'declined', 'withdrawn'], true) ? $_GET['show'] : '';
    $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
    $page = max(1, $num('page'));
    $per = 30;
    $count = array_map('intval', array_column(slip_rows($pdo, 'SELECT status, COUNT(*) AS n FROM fee_payment_slips GROUP BY status'), 'n', 'status')) + ['waiting' => 0, 'accepted' => 0, 'declined' => 0, 'withdrawn' => 0];
    $list = static fn(string $where, array $args, string $order): array => slip_rows($pdo, "SELECT s.*, TRIM(CONCAT(COALESCE(p.firstName, ''), ' ', COALESCE(p.lastName, ''))) AS parent, f.id IS NOT NULL AND NOT " . fee_family_counts_sql() . " AS cancelled
        FROM fee_payment_slips s LEFT JOIN parents p ON p.id = s.parent_id LEFT JOIN fee_family_payments f ON f.id = s.family_payment_id WHERE $where ORDER BY $order", $args);
    $where = '';
    $args = [];
    foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5) as $w) {
        $where .= " AND CONCAT_WS(' ', p.firstName, p.lastName, p.phoneNumber, s.reference) LIKE ?";
        $args[] = '%' . addcslashes($w, '%_\\') . '%';
    }
    $waiting = $list("s.status = 'waiting'" . $where, $args, 's.id LIMIT 200');
    $done = $list(($show ? 's.status = ?' : "s.status <> 'waiting'") . $where, array_merge($show ? [$show] : [], $args), 's.decided_at DESC, s.id DESC LIMIT ' . ($per + 1) . ' OFFSET ' . ($page - 1) * $per);
    $more = count($done) > $per;
    $done = array_slice($done, 0, $per);
    $link = static fn(array $set): string => 'payment-slips.php?' . http_build_query(array_filter($set + ['show' => $show, 'q' => $q], static fn($v) => $v !== '' && $v !== 0));
    // The names of the children, for the rows on this page
    $kids = [];
    $ids = implode(',', array_unique(array_map('intval', array_column(array_merge($waiting, $done), 'parent_id'))));
    foreach ($ids === '' ? [] : dash_rows($pdo, "SELECT DISTINCT ps.parent_id, s.id, s.firstName FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id WHERE ps.status = 1 AND ps.parent_id IN ($ids) ORDER BY s.firstName") as $r) {
        $kids[(int) $r['parent_id']][] = $r['firstName'];
    }
    $row = static function (array $s) use ($h, $day, $kids): string {
        $wait = $s['status'] === 'waiting';
        return '<a href="payment-slips.php?id=' . (int) $s['id'] . '"><span class="row-ico' . ($wait ? ' is-warn' : '') . '"><i class="fe fe-' . ($s['file'] === '' ? 'file-text' : (substr($s['file'], -4) === '.pdf' ? 'file' : 'image')) . '" aria-hidden="true"></i></span>'
            . '<span class="row-main"><strong>' . $h($s['parent'] ?: 'Parent no longer here') . ' ' . ($wait ? '' : slip_badge((string) $s['status'], !empty($s['cancelled']))) . '</strong><small>'
            . $h(implode(', ', $kids[(int) $s['parent_id']] ?? []) ?: 'No child linked') . '</small><small>Paid ' . $h($day($s['paid_on'])) . ', ' . $h($s['method']) . ' &middot; '
            . ($wait ? 'sent ' . $h($day($s['created_at'])) : $h($day($s['decided_at'])) . ($s['decided_by_name'] !== '' ? ' by ' . $h($s['decided_by_name']) : ' by the parent')) . '</small></span>'
            . '<span class="row-end"><strong>' . $h(fee_money($s['amount'])) . '</strong></span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>';
    };
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<?= fee_lines_css() . slip_css() ?>
<style>
  .slip-two { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); align-items: start }
  .slip-two .block { margin-bottom: 0 }
  .slip-two > div { display: grid; gap: 1.5rem; min-width: 0 }
  @media (min-width: 1100px) { .slip-two { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr) } .slip-see { position: sticky; top: 5rem } .slip-pic img { max-height: calc(100vh - 14rem) } }
  .slip-why { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .75rem }
  .slip-why button { min-height: 44px; white-space: normal; text-align: left }
  .slip-no > summary { padding: .5rem 1.5rem; color: var(--bad-text) }
  @media (max-width: 767.98px) { .slip-no > summary { padding: .5rem 1rem } }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
  <?php if ($slip): ?>
    <?= dash_header('Slip from ' . ($slip['parent'] ?: 'a parent who is no longer here'), 'Sent on ' . $day($slip['created_at']) . ($open ? '. Check your bank account before you accept it.' : ''),
        ($next ? '<a class="btn btn-secondary" href="payment-slips.php?id=' . $next . '">Next waiting slip</a>' : '') . '<a class="btn btn-secondary" href="payment-slips.php">All slips</a>') ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert" id="fpError"><?= $h($error) ?></div><?php endif; ?>
    <?php if ($same): ?>
      <div class="alert alert-warning" role="status"><strong>Look first: this money may be recorded already.</strong>
        <ul class="mb-0 mt-1 pl-3"><?php foreach ($same as $s): ?><li><?= $h($s['text']) ?> <a href="<?= $h($s['href']) ?>" target="_blank" rel="noopener">See it</a></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="slip-two">
      <section class="block slip-see">
        <header class="block-head"><h2><?= $h(fee_money($slip['amount'])) ?></h2><?= slip_badge((string) $slip['status'], $receipt && $receipt['counts'] <= 0) ?></header>
        <div class="block-body"><?= slip_file_html($slip) ?: '<div class="empty py-4"><span class="empty-ico"><i class="fe fe-image" aria-hidden="true"></i></span><h3>No picture</h3><p class="mb-0">' . ($slip['status'] === 'withdrawn' ? 'The parent took this slip back.' : 'The parent sent only what is written below.') . '</p></div>' ?></div>
        <div class="rows slip-facts">
          <?php foreach (array_filter(['Date paid' => $day($slip['paid_on']), 'How it was paid' => $slip['method'], 'From' => $slip['bank'], 'Reference' => $slip['reference'], 'Note from the parent' => $slip['note'],
              'For' => $chosen ? 'The parent chose ' . dash_plural(count($chosen), 'fee') : 'The school may share it'], static fn($v) => trim((string) $v) !== '') as $k => $v): ?>
            <div><span class="row-main"><small><?= $h($k) ?></small><strong><?= nl2br($h($v)) ?></strong></span></div>
          <?php endforeach; ?>
          <?php if (trim((string) $slip['phone']) !== ''): ?>
            <a href="tel:<?= $h(preg_replace('/[^\d+]/', '', (string) $slip['phone'])) ?>"><span class="row-main"><small>Phone of the parent</small><strong><?= $h($slip['phone']) ?></strong></span><i class="fe fe-phone text-muted" aria-hidden="true"></i></a>
          <?php endif; ?>
        </div>
      </section>

      <div>
      <?php if (!$open): ?>
        <section class="block">
          <header class="block-head"><h2><?= $h(slip_state((string) $slip['status'], $receipt && $receipt['counts'] <= 0)[0]) ?></h2></header>
          <div class="block-body">
            <p><?= $slip['status'] === 'withdrawn' ? 'The parent took this slip back on ' . $h($day($slip['decided_at'])) . '.' : 'Answered on ' . $h($day($slip['decided_at'])) . ' by ' . $h($slip['decided_by_name']) . '.' ?></p>
            <?php if ($slip['reason'] !== ''): ?><p><strong>Reason:</strong> <?= $h($slip['reason']) ?></p><?php endif; ?>
            <?php if ($receipt): ?>
              <?php if ($receipt['counts'] <= 0): ?><p>The payment was cancelled later. The reason is on the receipt.</p><?php elseif (abs((float) $receipt['amount'] - (float) $slip['amount']) > 0.004): ?><p>Recorded: <strong><?= $h(fee_money($receipt['amount'])) ?></strong>, not the amount the parent typed.</p><?php endif; ?>
              <a class="btn btn-primary" href="family-receipt.php?id=<?= (int) $receipt['id'] ?>">Receipt <?= $h(fee_family_number((int) $receipt['id'])) ?></a>
            <?php endif; ?>
            <a class="btn btn-secondary" href="family-payment.php?parent=<?= (int) $slip['parent_id'] ?>">Open the family</a>
          </div>
        </section>
      <?php else: ?>
        <?php if (!$lines): ?>
          <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-check" aria-hidden="true"></i></span><h3><?= $children ? 'This family owes nothing' : 'No child is linked to this parent' ?></h3>
            <p><?= $children ? 'Rinda cannot keep money for later. Create the next invoice first and open this slip again, or tell the parent below why it is not accepted.' : (bursar_active() ? 'Ask the school office to link the children to the parent, and then open this slip again.' : 'Link the children to the parent first, and then open this slip again.') ?></p>
            <?php if ($children || !bursar_active()): ?><a class="btn btn-secondary" href="<?= $children ? 'create-invoices.php' : '../academics/parents.php' ?>"><?= $children ? 'Create invoices' : 'Open Parents' ?></a><?php endif; ?></div></section>
        <?php else: ?>
        <form method="post" action="<?= $h($self) ?>" id="familyForm" novalidate>
          <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
          <input type="hidden" name="action" value="accept">
          <section class="block">
            <header class="block-head"><h2>Accept and record</h2><p>They owe <strong><?= $h(fee_money($owed)) ?></strong> in all</p></header>
            <div class="block-body pb-0">
              <div class="fp-fields">
                <div class="form-group"><label for="sum">Sum received (&#8358;)</label>
                  <input class="form-control fp-sum" id="sum" name="sum" inputmode="decimal" autocomplete="off" maxlength="16" required value="<?= $h($in['sum']) ?>"></div>
                <div class="form-group"><label for="paid_on">Date paid</label>
                  <input type="date" class="form-control" id="paid_on" name="paid_on" max="<?= date('Y-m-d') ?>" value="<?= $h($in['paid_on']) ?>" required></div>
                <div class="form-group"><label for="method">How it was paid</label>
                  <select class="custom-select" id="method" name="method"><?php foreach (fee_payment_methods() as $m): ?><option <?= $m === $in['method'] ? 'selected' : '' ?>><?= $h($m) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="reference">Reference <span class="text-muted">(optional)</span></label>
                  <input class="form-control" id="reference" name="reference" maxlength="100" autocomplete="off" value="<?= $h($in['reference']) ?>"></div>
              </div>
              <div class="form-group"><label for="note">Note on the receipt <span class="text-muted">(optional, the parent sees it)</span></label>
                <input class="form-control" id="note" name="note" maxlength="255" autocomplete="off" value="<?= $h($in['note']) ?>"></div>
            </div>
            <?php if ($gone): ?><div class="block-body pb-0"><div class="alert alert-info mb-0" role="status">The parent chose <?= $h(dash_plural(count($gone), 'fee')) ?> that <?= count($gone) === 1 ? 'is' : 'are' ?> not open any more<?= $goneNames ? ': ' . $h(implode(', ', $goneNames)) : '' ?>. Ask the parent before you use the money for something else.</div></div><?php endif; ?>
            <header class="block-head"><div><h2>What it pays</h2><p><?= array_filter(array_column($lines, 'first')) ? 'First what the parent chose, then the oldest fees.' : 'Shared over the oldest fees first.' ?> You can change every line.</p></div>
              <div class="btn-row"><button type="button" class="btn btn-secondary" id="fpAll"<?= (float) $slip['amount'] > $owed ? '' : ' hidden' ?>>Record only <?= $h(fee_money($owed)) ?></button><button type="button" class="btn btn-secondary" id="fpAgain">Share again</button></div></header>
            <?= fee_lines_rows($lines, $in['line']) ?>
            <div class="block-body pt-3">
              <?php if (array_filter($lines, static fn($l) => $l['kind'] !== 'invoice')): ?><p class="small text-muted mb-2">School services can only be paid in full, so they are ticked only when the money covers them.</p><?php endif; ?>
              <?php if ($askSame): ?>
                <div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="same_ok" name="same_ok" value="1" <?= !empty($_POST['same_ok']) ? 'checked' : '' ?>><label class="custom-control-label" for="same_ok">I looked: this is another payment, not recorded yet</label></div>
              <?php endif; ?>
              <div class="form-actions fp-bar"><p class="fp-state" id="fpState" role="status" aria-live="polite"></p><button class="btn btn-primary" id="fpSave">Accept and record</button></div>
            </div>
          </section>
        </form>
        <?php endif; ?>

        <section class="block">
          <details class="fold border-0 slip-no"<?= $reason !== '' || !$lines ? ' open' : '' ?>>
            <summary>Do not accept this slip</summary>
            <form method="post" action="<?= $h($self) ?>" class="block-body pt-2" id="noForm">
              <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
              <input type="hidden" name="action" value="decline">
              <p class="text-muted">Nothing is recorded. The parent gets your reason and can send a new slip.</p>
              <div class="slip-why"><?php foreach (['The money is not in our account yet.', 'The picture cannot be read. Please send a clearer one.', 'The amount on the slip is not the amount you typed.', 'This payment was already recorded.'] as $why): ?>
                <button type="button" class="btn btn-secondary btn-sm" data-why="<?= $h($why) ?>"><?= $h($why) ?></button><?php endforeach; ?></div>
              <div class="form-group"><label for="reason">Reason for the parent</label><textarea class="form-control" id="reason" name="reason" rows="2" maxlength="255" required><?= $h($reason) ?></textarea></div>
              <button class="btn btn-danger">Do not accept</button>
            </form>
          </details>
        </section>
      <?php endif; ?>
      </div>
    </div>

  <?php else: ?>
    <?= dash_header('Payment slips', 'What parents sent with "I have paid". A slip changes no balance until you accept it.', '<a class="btn btn-secondary" href="family-payment.php">Family payment</a>') ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?><?php if (!empty($flash['receipt'])): ?> <a href="family-receipt.php?id=<?= (int) $flash['receipt'] ?>">See receipt <?= $h(fee_family_number((int) $flash['receipt'])) ?></a><?php endif; ?></div><?php endif; ?>
    <?php if ($q !== '' || array_sum($count) > 10): ?>
      <form method="get" class="filters" role="search">
        <?php if ($show): ?><input type="hidden" name="show" value="<?= $h($show) ?>"><?php endif; ?>
        <div><label for="q">Find a slip</label><input type="search" class="form-control" id="q" name="q" value="<?= $h($q) ?>" maxlength="80" placeholder="Parent, phone or reference"></div>
        <button class="btn btn-secondary">Find</button>
        <?php if ($q !== ''): ?><a class="btn btn-link" href="payment-slips.php">Show all</a><?php endif; ?>
      </form>
    <?php endif; ?>
    <section class="block">
      <header class="block-head"><h2>Waiting for you</h2><?php if ($waiting): ?><p><?= $h(dash_plural(count($waiting), 'slip')) ?>, <?= $h(fee_money(array_sum(array_column($waiting, 'amount')))) ?></p><?php endif; ?></header>
      <?php if ($waiting): ?><div class="rows"><?= implode('', array_map($row, $waiting)) ?></div>
      <?php elseif ($q !== ''): ?><div class="empty"><h3>No waiting slip for "<?= $h($q) ?>"</h3></div>
      <?php else: ?><div class="empty"><span class="empty-ico"><i class="fe fe-check" aria-hidden="true"></i></span><h3>No slip is waiting</h3><p>When a parent pays into the school's account, they tap "I have paid" on the Fees page and send the slip. It shows here.</p></div><?php endif; ?>
    </section>
    <?php if (array_sum($count) > $count['waiting']): ?>
      <section class="block" id="done">
        <header class="block-head"><h2>Answered</h2></header>
        <div class="block-body pb-0"><nav class="chips mb-2" aria-label="Show"><?php foreach (['' => 'All', 'accepted' => 'Accepted', 'declined' => 'Not accepted', 'withdrawn' => 'Withdrawn'] as $k => $word): ?>
          <a class="chip<?= $k === $show ? ' active' : '' ?>" href="<?= $h($link(['show' => $k])) ?>#done"<?= $k === $show ? ' aria-current="true"' : '' ?>><?= $word ?><?= $k !== '' ? ' ' . $count[$k] : '' ?></a><?php endforeach; ?></nav></div>
        <?php if ($done): ?><div class="rows"><?= implode('', array_map($row, $done)) ?></div>
        <?php else: ?><div class="empty"><h3>Nothing here</h3></div><?php endif; ?>
        <?php if ($page > 1 || $more): ?><div class="block-body pt-3"><div class="btn-row"><?php if ($page > 1): ?><a class="btn btn-secondary" href="<?= $h($link(['page' => $page - 1])) ?>#done">Newer</a><?php endif; ?><?php if ($more): ?><a class="btn btn-secondary" href="<?= $h($link(['page' => $page + 1])) ?>#done">Older</a><?php endif; ?></div></div><?php endif; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>
  </div>
</main>
<?php
$extraScripts = $slip && $open ? fee_lines_js() . <<<'HTML'

<script>
(function () {
  var form = document.getElementById('noForm'), box = document.getElementById('reason');
  form.addEventListener('click', function (e) {
    var b = e.target.closest('[data-why]');
    if (b) { box.value = b.getAttribute('data-why'); box.focus(); }
  });
  // The box is above the button: say so when it was missed.
  var pay = document.getElementById('familyForm'), same = document.getElementById('same_ok');
  if (pay && same) pay.addEventListener('submit', function (e) {
    if (same.checked) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var say = document.getElementById('fpState');
    say.textContent = 'This money may be recorded already. Look at the warning at the top, then tick the box if it is another payment.';
    say.style.color = 'var(--bad-text, #b91c1c)';
    same.focus();
  }, true);
})();
</script>
HTML : '';
require_once __DIR__ . '/../includes/foot.php';
