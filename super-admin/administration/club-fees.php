<?php
// Administration > Club fees: the fee of a club for a term, and the invoices of its members. Opened from the page of the
// club (Academics > Clubs and groups); the bursar has it in the menu. Nobody is billed until the button here is pressed
// and the question is answered. The rules are in includes/club-extra.php and includes/bill-students.php.
//   ?club=12   one club
declare(strict_types=1);

$pageTitle  = 'Club fees';
$activePage = 'club-fees';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/student-portal.php';
require_once __DIR__ . '/../../includes/school-life.php';
require_once __DIR__ . '/../../includes/club-extra.php';
require_once __DIR__ . '/../../includes/bill-students.php';
require_once __DIR__ . '/../../includes/activity-log.php';
require_once __DIR__ . '/../includes/dash.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$year = (string) $curr_session;
$termNo = (int) $term;
$when = fee_term_name($termNo) . ' ' . $year;
$clubs = clubs_have($pdo) ? life_clubs($pdo) : [];
$club = $clubs[(int) (is_scalar($_POST['club'] ?? null) ? $_POST['club'] : ($_GET['club'] ?? 0))] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg) use ($club): void {
        $_SESSION['club_fees_flash'] = [$type, $msg];
        header('Location: club-fees.php' . ($club ? '?club=' . (int) $club['id'] : ''));
        exit;
    };
    if (!csrf_ok()) {
        $back('danger', 'Your session expired. Please press the button again.');
    }
    if (!$club) {
        $back('warning', 'This club is no longer there.');
    }
    $id = (int) $club['id'];
    try {
        if ($text('do') === 'fee') {
            $fee = $text('fee') === '' ? 0.0 : club_money_typed($text('fee'));
            if ($fee === null || $fee > 10000000) {
                $_SESSION['club_fee_typed'] = [$id, $text('fee')];
                $back('danger', $fee === null ? 'Type the fee as an amount, e.g. 5,000. Leave it empty when the club has no fee.' : 'That amount is too large. Please check the number of zeros.');
            }
            $was = club_fee($pdo, $id);
            $why = club_fee_save($pdo, $id, $fee > 0 ? $fee : null, (float) $text('was'), (string) $full_name);
            if ($why !== '') {
                $back('warning', $why);
            }
            if (abs($was - $fee) >= 0.005) {
                activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Club fee changed', 'administration/club-fees.php', $club['name'] . ', from ' . club_money($was) . ' to ' . club_money($fee) . ' a term');
            }
            $back('success', $fee > 0 ? 'Saved. Nobody is billed yet. Invoices that were made before keep their amount.' : 'Saved. This club has no fee. Invoices that were made before stay.');
        }
        if ($text('do') !== 'bill') {
            $back('danger', 'Nothing was saved. Please try again.');
        }
        if ($text('session') !== $year || (int) $text('term') !== $termNo) {
            $back('warning', 'The term has changed since you opened this page. Nobody was billed. Please look again.');
        }
        if ($termNo < 1 || $termNo > 3 || $year === '') {
            $back('warning', 'There is no current term. Set it first. Nobody was billed.');
        }
        $seen = array_values(array_filter(is_array($_POST['seen'] ?? null) ? $_POST['seen'] : [], static fn($s) => is_string($s) && preg_match('/^\d+:\d+:\d+\.\d\d$/D', $s)));
        if (!$seen) {
            $back('warning', 'Tick at least one member.');
        }
        $r = club_fee_bill($pdo, $club, $seen, $year, $termNo, (int) $user_id, (string) $full_name);
        $n = count($r['made']);
        $left = count($r['left']);
        $leftText = $left ? ' ' . ($left === 1 ? $r['left'][0] . ' was' : $left . ' members were') . ' left out, because something changed since you opened the page. Perhaps someone has just billed them.' : '';
        if (!$n) {
            $back('warning', 'No invoice was made.' . $leftText);
        }
        $by = [];
        foreach ($r['made'] as $m) {
            $by[(int) $m['student_id']] = ['name' => trim((string) $m['student']), 'fees' => [[(string) $m['type'], (float) $m['amount']]]];
        }
        $mail = !empty($_POST['notify_email']);
        fee_new_invoices_tell($pdo, $SCH, $by, $year, $termNo, !empty($_POST['notify_bell']), $mail);
        $back('success', ($n === 1 ? trim((string) $r['made'][0]['student']) . ' was' : number_format($n) . ' members were') . ' billed for ' . $r['made'][0]['type'] . ', ' . $when . ': together '
            . club_money((float) array_sum(array_column($r['made'], 'amount'))) . '.' . $leftText . ($mail ? ' Parents are being emailed now.' : ''));
    } catch (PDOException $e) {
        error_log('club-fees: ' . $e->getMessage());
        $back('danger', 'Nothing was saved. Please try again. If it happens again, the main super admin should run Settings > Database update.');
    } catch (RuntimeException $e) {
        $back('warning', $e->getMessage());
    }
}

$flash = $_SESSION['club_fees_flash'] ?? null;
$typed = $_SESSION['club_fee_typed'] ?? null;
unset($_SESSION['club_fees_flash'], $_SESSION['club_fee_typed']);
$extra = club_extra_all($pdo);
$toClubs = bursar_active() ? '' : '<a class="btn btn-secondary" href="../academics/clubs.php' . ($club ? '?club=' . (int) $club['id'] : '') . '">' . ($club ? 'Open the club' : 'Clubs and groups') . '</a>';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
echo life_css();
?>
<style>
.club-bill .custom-control{min-height:44px;display:flex;align-items:center}
.club-bill label{flex:1;padding:.25rem 0;margin:0;cursor:pointer}
.club-bill .custom-control-label::before,.club-bill .custom-control-label::after{top:calc(50% - .5rem)}
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
<?php if (!$club): ?>
    <?= dash_header('Club fees', 'A fee for each term, billed to the members when you press the button. ' . $when . '.', $toClubs) ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>
    <?php if (!$clubs): ?>
    <section class="block"><?= ui_empty('No clubs yet', bursar_active() ? 'The school office makes the clubs and puts students in them.' : 'Make a club and put students in it. Then you can bill a fee here.', 'award', bursar_active() ? '' : '<a class="btn btn-primary" href="../academics/clubs.php?new=1">New club</a>') ?></section>
    <?php else: ?>
    <section class="block"><ul class="rows">
      <?php foreach ($clubs as $c):
          $fee = (float) ($extra[(int) $c['id']]['fee'] ?? 0);
          if ((int) $c['status'] !== 1 && $fee <= 0) {
              continue;
          }
          $plan = $fee > 0 ? array_count_values(array_column(club_fee_plan($pdo, $c, $year, $termNo), 'state')) : []; ?>
      <li><a href="club-fees.php?club=<?= (int) $c['id'] ?>"><span class="row-main"><strong><?= $h($c['name']) ?></strong><small><?= life_n((int) $c['members'], 'member') ?> · <?= $fee > 0 ? club_money($fee) . ' a term' : 'no fee' ?><?= (int) $c['status'] !== 1 ? ' · closed' : '' ?></small></span>
        <span class="row-end"><?php if (!empty($plan['bill'])): ?><span class="badge badge-warning"><?= (int) $plan['bill'] ?> not billed</span><?php elseif ($fee > 0 && $plan && empty($plan['cancelled'])): ?><span class="badge badge-success">All billed</span><?php endif; ?></span></a></li>
      <?php endforeach; ?>
    </ul></section>
    <?php endif; ?>
<?php else:
    $id = (int) $club['id'];
    $fee = (float) ($extra[$id]['fee'] ?? 0);
    $group = ($g = $extra[$id]['group_id'] ?? null) ? (club_groups($pdo)[$g] ?? null) : null;
    $hint = $group && is_numeric(trim((string) $group['fees'])) && (float) $group['fees'] > 0 ? (float) $group['fees'] : 0.0;
    $value = $typed && $typed[0] === $id ? $typed[1] : ($fee > 0 ? ltrim(club_money($fee), '₦') : ($hint ? ltrim(club_money($hint), '₦') : ''));
    $plan = $fee > 0 ? club_fee_plan($pdo, $club, $year, $termNo) : [];
    $is = static fn(string $s): array => array_values(array_filter($plan, static fn($r) => $r['state'] === $s));
    [$bill, $done, $gone] = [$is('bill'), $is('billed'), $is('cancelled')];
    $item = club_fee_item((string) $club['name']);
    $general = array_filter($bill, static fn($r) => $r['general']);
    ?>
    <?= dash_header($club['name'], 'Club fee, ' . $when, '<a class="btn btn-secondary" href="club-fees.php">All clubs</a>' . $toClubs) ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>" role="status"><?= $h($flash[1]) ?></div><?php endif; ?>
    <section class="block">
      <header class="block-head"><h2>1. The fee</h2></header>
      <div class="block-body"><form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>"><input type="hidden" name="do" value="fee"><input type="hidden" name="club" value="<?= $id ?>"><input type="hidden" name="was" value="<?= $h($fee) ?>">
        <div class="form-row align-items-end">
          <div class="form-group col-sm-6 col-lg-4"><label for="fee">Fee for each term in ₦</label><input class="form-control" id="fee" name="fee" inputmode="decimal" maxlength="20" placeholder="e.g. 5,000" value="<?= $h($value) ?>"></div>
          <div class="form-group col-sm-6 col-lg-4"><button class="btn <?= $fee > 0 ? 'btn-secondary' : 'btn-primary' ?>">Save the fee</button></div>
        </div>
        <p class="text-muted mb-0"><?= $fee <= 0 && $hint ? 'The amount is from the old list of groups. It counts only after you save it. ' : '' ?>Leave it empty when the club has no fee. Saving does not bill anybody.</p>
      </form></div>
    </section>
    <?php if ($fee > 0): ?>
    <section class="block">
      <header class="block-head"><h2>2. Bill the members</h2></header>
      <?php if (!$plan && (int) $club['members']): ?>
        <div class="block-body"><p class="mb-0">The school has no current term. Set it first, then you can bill the members.</p></div>
      <?php elseif (!$plan): ?>
        <?= ui_empty('No members yet', bursar_active() ? 'The school office puts the members in the club.' : 'Put students in the club first.', 'users', bursar_active() ? '' : '<a class="btn btn-primary" href="../academics/clubs.php?club=' . $id . '&amp;add=1">Add members</a>') ?>
      <?php elseif (!$bill): ?>
        <div class="block-body"><p class="mb-0"><?= $gone ? 'There is nobody left to bill for ' . $h($when) . '.' : 'Every member was billed for ' . $h($when) . '.' ?></p></div>
      <?php else: ?>
      <form method="post" id="billForm" data-fee="<?= $h($fee) ?>" data-item="<?= $h($item) ?>" data-when="<?= $h($when) ?>">
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>"><input type="hidden" name="do" value="bill"><input type="hidden" name="club" value="<?= $id ?>"><input type="hidden" name="session" value="<?= $h($year) ?>"><input type="hidden" name="term" value="<?= $termNo ?>">
        <ul class="rows club-bill">
          <?php foreach ($bill as $r): ?>
          <li><div class="custom-control custom-checkbox row-main"><input type="checkbox" class="custom-control-input" id="b<?= (int) $r['student_id'] ?>" name="seen[]" value="<?= $h(bill_students_seen($r)) ?>" checked>
            <label class="custom-control-label" for="b<?= (int) $r['student_id'] ?>"><strong><?= $h($r['student']) ?></strong> <small class="d-block text-muted"><?= $h(implode(' · ', array_filter([trim((string) $r['class']) ?: 'No class', $r['admission_no']]))) ?></small></label></div>
            <span class="row-end"><?= club_money((float) $r['amount']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <div class="block-body border-top pt-3">
          <?php if ($general): ?><div class="alert alert-info"><?= $h($item) ?> is also a General Fee. After this, Create Invoices skips these students for it.</div><?php endif; ?>
          <p>The invoice says <strong><?= $h($item) ?></strong>, <?= $h($when) ?>.</p>
          <div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="cfBell" name="notify_bell" value="1" checked><label class="custom-control-label" for="cfBell">Show it in the parents' notifications on their portal</label></div>
          <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="cfEmail" name="notify_email" value="1"><label class="custom-control-label" for="cfEmail">Also email the parents</label></div>
          <button class="btn btn-primary" id="billGo">Bill the ticked members</button>
        </div>
      </form>
      <?php endif; ?>
    </section>
    <?php if ($gone): ?>
    <section class="block"><header class="block-head"><h2>Not billed again here</h2></header><p class="text-muted life-in">Their invoice for this club was cancelled this term. If they must pay after all, undo that on <a href="invoices.php">Student Invoices</a> or use <a href="bill-students.php">Bill Students</a>.</p>
      <ul class="rows"><?php foreach ($gone as $r): ?><li><span class="row-main"><strong><?= $h($r['student']) ?></strong><small><?= $h(trim((string) $r['class'])) ?></small></span></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <?php if ($done): ?>
    <section class="block"><header class="block-head"><h2>Billed this term</h2></header>
      <ul class="rows"><?php foreach ($done as $r): ?><li><a href="update-invoice-status.php?id=<?= (int) $r['invoice']['id'] ?>"><span class="row-main"><strong><?= $h($r['student']) ?></strong><small><?= $h($r['invoice']['type']) ?> · <?= $h($r['invoice']['status']) ?></small></span><span class="row-end"><?= club_money((float) $r['invoice']['amount']) ?></span></a></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
(function () {
  var form = document.getElementById('billForm');
  if (!form) { return; }
  var go = document.getElementById('billGo'), fee = Number(form.dataset.fee), sent = false;
  function naira(v) { return '₦' + v.toLocaleString('en', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }); }
  function ticked() { return form.querySelectorAll('[name="seen[]"]:checked').length; }
  function count() { var n = ticked(); go.disabled = !n; go.textContent = n ? 'Bill ' + n + (n === 1 ? ' member' : ' members') + ', ' + naira(n * fee) : 'Tick the members'; }
  form.addEventListener('change', count);
  form.addEventListener('submit', function (e) {
    var n = ticked();
    if (sent || !confirm('Make ' + n + (n === 1 ? ' invoice' : ' invoices') + ' of ' + naira(fee) + ' for ' + form.dataset.item + ', ' + form.dataset.when + '? Together ' + naira(n * fee) + '. Parents see it at once.')) { e.preventDefault(); return; }
    sent = true;
  });
  window.addEventListener('pageshow', function () { sent = false; count(); });
})();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
