<?php
// Administration > Finance > Debtors: who owes money, for each family or each student, with the phone number, reminders and an Excel list.
// The figures are those of fee_balances(): see includes/fee-family.php.
declare(strict_types=1);

$pageTitle  = 'Debtors';
$activePage = 'invoices';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/fee-family.php';
require_once __DIR__ . '/../../includes/fee-remind.php';
require_once __DIR__ . '/../../includes/channels.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currSession = (string) $curr_session;
$get = static fn($k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$sorts = ['most' => 'Owes most first', 'least' => 'Owes least first', 'old' => 'Oldest debt first', 'name' => 'Name, A to Z', 'class' => 'Class'];
$f = [
    'by' => $get('by') === 'student' ? 'student' : 'family',
    'who' => isset(fee_who_options()[$get('who')]) ? $get('who') : 'all',
    'class' => max(0, (int) $get('class')),
    'more' => fee_typed_amount($get('more')) ?? 0.0,
    'sort' => isset($sorts[$get('sort')]) ? $get('sort') : 'most',
];
$link = static fn(array $change = []): string => 'debtors.php?' . http_build_query(array_filter(array_merge($f, $change)));
$ways = ['email' => 'Email'] + (sms_configured() ? ['sms' => 'SMS'] : []) + (wa_configured() ? ['whatsapp' => 'WhatsApp'] : []);

// ---- Send reminders to the ticked rows ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $done = static function (string $type, string $message) use ($link): void {
        $_SESSION['debtors_flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $link());
        exit;
    };
    if (!csrf_ok()) {
        $done('danger', 'You were away for a while. Nothing was sent. Please try again.');
    }
    $people = fee_family_people($pdo);
    $to = [];
    foreach (explode(',', is_string($_POST['keys'] ?? null) ? $_POST['keys'] : '') as $k) {
        if (preg_match('/^([ps])(\d{1,9})$/D', $k, $m)) {
            $id = $m[1] === 'p' ? (int) $m[2] : ($people['main'][(int) $m[2]] ?? 0);
            if (!empty($people['parents'][$id]['active'])) {
                $to[$id] = $id;
            }
        }
    }
    if (!$to) {
        $done('danger', 'Tick at least one family with a parent to remind.');
    }
    $channels = array_values(array_intersect(array_keys($ways), is_array($_POST['ways'] ?? null) ? $_POST['ways'] : []));
    $_SESSION['debtors_flash'] = ['type' => 'success', 'message' => 'Reminders are going out to ' . dash_plural(count($to), 'parent') . '. A parent who was reminded today already gets no second one. The date shows beside each family when it has gone out.'];
    // Many emails take a while: the page answers first and the sending goes on behind it.
    register_shutdown_function(static function () use ($pdo, $SCH, $to, $channels, $user_id, $full_name, $currSession): void {
        foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $finish) {
            if (function_exists($finish)) {
                @$finish();
                break;
            }
        }
        ignore_user_abort(true);
        @set_time_limit(0);
        $n = ['sent' => 0, 'today' => 0, 'nothing' => 0, 'failed' => 0];
        foreach ($to as $id) {
            $n[fee_family_remind($pdo, $SCH, $id, $channels, ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name], $currSession)]++;
        }
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Fee reminders sent', 'administration/debtors.php',
            sprintf('%d sent, %d had one today already, %d owed nothing, %d could not be sent', $n['sent'], $n['today'], $n['nothing'], $n['failed']));
    });
    session_write_close();
    header('Location: ' . $link());
    exit;
}

$rows = $classes = [];
$failed = false;
$oldServices = 0.0;
try {
    $rows = fee_debtors($pdo, $currSession, $f['by'], $f);
    $classes = $pdo->query('SELECT id, class FROM classes ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (service_charges($pdo, ['who' => $f['who']]) as $c) {
        $oldServices += $c['owed'] > 0 && $c['session'] !== $currSession && (!$f['class'] || (int) $c['class_id'] === $f['class']) ? $c['owed'] : 0;
    }
} catch (Throwable $e) {
    error_log('debtors: ' . $e->getMessage());
    $failed = true;
}
$money = static fn($v): string => fee_money($v, abs($v - round($v)) > 0.004 ? 2 : 0);
$name = static fn(array $r): string => $r['key'][0] === 'p' ? $r['name'] : (string) reset($r['students'])['student'];
$firstClass = static fn(array $r): array => [(int) reset($r['students'])['class_id'], $name($r)];
$order = ['least' => static fn($a, $b) => $a['total'] <=> $b['total'], 'name' => static fn($a, $b) => strcasecmp($name($a), $name($b)),
    'old' => static fn($a, $b) => [array_key_first($a['terms']), -$a['total']] <=> [array_key_first($b['terms']), -$b['total']],
    'class' => static fn($a, $b) => $firstClass($a) <=> $firstClass($b)][$f['sort']] ?? null;
if ($order) {
    uasort($rows, $order);
}
$allTerms = [];
$sum = ['all' => 0.0, 'current' => 0.0, 'left' => 0.0];
$count = ['current' => 0, 'left' => 0];
foreach ($rows as $r) {
    $allTerms += $r['terms'];
    foreach ($r['students'] as $s) {
        $is = $s['status'] === 1 ? 'current' : 'left';
        $sum[$is] += $s['owed'];
        $sum['all'] += $s['owed'];
        $count[$is]++;
    }
}
ksort($allTerms);

if ($get('export') === '1' && !$failed) {
    require_once __DIR__ . '/../../includes/sheet-excel.php';
    $family = $f['by'] === 'family';
    $head = array_merge($family ? ['Parent', 'Phone', 'Email', 'Children', 'Class'] : ['Student', 'Admission number', 'Class', 'Parent', 'Phone', 'Email'], ['Current or left'],
        array_map(static fn($t) => fee_term_words((string) $t), array_keys($allTerms)), ['Total owed']);
    $out = [];
    foreach ($rows as $r) {
        $s = $r['students'];
        $first = reset($s);
        $states = array_unique(array_map(static fn($x) => $x['status'] === 1 ? 'Current' : 'Left', $s));
        $classNames = implode(', ', array_unique(array_filter(array_column($s, 'class'))));
        $line = $family ? [$r['parent_id'] ? $r['name'] : 'No parent here', $r['phone'], $r['email'], implode(', ', array_column($s, 'student')), $classNames]
            : [$first['student'], $first['admission_no'], $classNames, $r['parent_id'] ? $r['name'] : 'No parent here', $r['phone'], $r['email']];
        $line[] = implode(' and ', $states);
        foreach (array_keys($allTerms) as $t) {
            $line[] = isset($r['terms'][$t]) ? round($r['terms'][$t], 2) : '';
        }
        $out[] = array_merge($line, [round($r['total'], 2)]);
    }
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Debtors list downloaded', 'administration/debtors.php', count($out) . ' rows, ' . fee_money($sum['all']));
    sheet_excel('debtors-' . date('Y-m-d') . '.xlsx', $head, $out);
}

$flash = $_SESSION['debtors_flash'] ?? null;
unset($_SESSION['debtors_flash']);
$reminded = fee_reminded($pdo);
$filtered = $f['class'] || $f['who'] !== 'all' || $f['more'] > 0;
$noun = $f['by'] === 'family' ? ['family', 'families'] : ['student', 'students'];
$sample = null; // a real example of what is sent
foreach ($rows as $r) {
    if ($r['parent_id']) {
        $sample = fee_remind_text(fee_open_lines($pdo, $currSession, array_keys(fee_family_children($pdo, $r['parent_id']))), $SCH);
        break;
    }
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  #debtTable td { vertical-align: top }
  #debtTable .db-terms { min-width: 13rem }
  #debtTable .db-terms div { display: flex; justify-content: space-between; gap: 1rem; font-size: .875rem }
  #debtTable .db-terms div span:last-child { font-variant-numeric: tabular-nums; white-space: nowrap }
  .db-tick { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; min-height: 28px; margin: 0; cursor: pointer }
  .db-tick input { width: 18px; height: 18px }
  #debtTable .db-kid { min-width: 9rem }
  .db-kid + .db-kid { margin-top: .25rem }
  .db-tel { white-space: nowrap }
  .db-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem }
  .db-sample { max-height: 16rem; overflow: auto; white-space: pre-wrap; font: inherit; font-size: .875rem; margin: .5rem 0 0; color: inherit }
  @media (max-width: 767.98px) { .db-tick { min-width: 44px; min-height: 44px } .db-tel { display: inline-flex; align-items: center; min-height: 44px } #debtTable .db-terms { min-width: 0 } }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header('Debtors', 'Who owes money for all terms together, with the phone number of the parent.',
        '<a class="btn btn-secondary" href="owed.php">Owed from earlier terms</a>' . ($rows ? '<a class="btn btn-secondary" href="' . $h($link(['export' => '1'])) . '" download>Export to Excel</a>' : '')
        . '<a class="btn btn-primary" href="family-payment.php">Record family payment</a>') ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>

    <?php if ($failed): ?>
      <div class="alert alert-danger">This list could not be loaded. Please try again later.</div>
    <?php else: ?>
    <div class="stats">
      <?= dash_kpi('Owed in total', fee_money($sum['all'], 0), dash_plural(count($rows), ...$noun), 'alert-circle', 'danger') ?>
      <?= dash_kpi('By current students', fee_money($sum['current'], 0), dash_plural($count['current'], 'student'), 'users', 'primary') ?>
      <?= dash_kpi('By students who left', fee_money($sum['left'], 0), dash_plural($count['left'], 'student'), 'log-out', 'info') ?>
    </div>

    <div class="chips" role="group" aria-label="Show">
      <a class="chip" href="<?= $h($link(['by' => 'family'])) ?>" <?= $f['by'] === 'family' ? 'aria-current="true"' : '' ?>>Per family</a>
      <a class="chip" href="<?= $h($link(['by' => 'student'])) ?>" <?= $f['by'] === 'student' ? 'aria-current="true"' : '' ?>>Per student</a>
    </div>
    <form method="get" class="filters">
      <input type="hidden" name="by" value="<?= $f['by'] ?>">
      <div class="form-group"><label for="who">Students</label><select class="custom-select" id="who" name="who"><?php foreach (fee_who_options() as $k => $label): ?><option value="<?= $k ?>" <?= $k === $f['who'] ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="class">Class</label><select class="custom-select" id="class" name="class"><option value="">All classes</option><?php foreach ($classes as $id => $c): ?><option value="<?= (int) $id ?>" <?= (int) $id === $f['class'] ? 'selected' : '' ?>><?= $h($c) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="more">Owes more than (&#8358;)</label><input class="form-control" id="more" name="more" inputmode="decimal" maxlength="14" autocomplete="off" value="<?= $f['more'] > 0 ? $h(number_format($f['more'], fmod($f['more'], 1) ? 2 : 0)) : '' ?>" placeholder="0"></div>
      <div class="form-group"><label for="sort">Order</label><select class="custom-select" id="sort" name="sort"><?php foreach ($sorts as $k => $label): ?><option value="<?= $k ?>" <?= $k === $f['sort'] ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-secondary">Show</button>
    </form>

    <?php if (!$rows): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-check" aria-hidden="true"></i></span><h3><?= $filtered ? 'Nobody matches' : 'Nobody owes anything' ?></h3>
        <p><?= $filtered ? 'No one owes money with these choices.' : 'Every invoice and every school service of this year is paid.' ?></p><?php if ($filtered): ?><a class="btn btn-secondary" href="<?= $h($link(['who' => 'all', 'class' => 0, 'more' => 0])) ?>">Show all debtors</a><?php endif; ?></div></section>
    <?php else: ?>
    <div class="db-bar">
      <div class="btn-row"><button type="button" class="btn btn-secondary" id="tickAll">Tick all</button><button type="button" class="btn btn-secondary" id="tickNone" hidden>Untick all</button></div>
      <button type="button" class="btn btn-primary" id="remindOpen" disabled><span class="fe fe-send mr-2" aria-hidden="true"></span><span id="remindText">Send reminder</span></button>
    </div>
    <div class="card shadow"><div class="card-body">
      <table class="table table-hover" id="debtTable" data-title="<?= $f['by'] === 'family' ? 'Family' : 'Student' ?>" data-sum="Total">
        <thead><tr><th data-orderable="false">Tick</th><th><?= $f['by'] === 'family' ? 'Family' : 'Student' ?></th><th><?= $f['by'] === 'family' ? 'Children' : 'Parent' ?></th><th>Phone</th><th data-orderable="false">Owed for</th><th>Total</th><th data-orderable="false">Payment</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $k => $r):
            $can = $r['parent_id'] && $r['active'];
            $at = $r['parent_id'] ? ($reminded[$r['parent_id']] ?? '') : '';
            $kidRow = static fn(int $id, array $s): string => '<div class="db-kid">' . ($s['admission_no'] !== '' ? '<a href="../academics/student.php?admission_no=' . rawurlencode($s['admission_no']) . '#studentFees">' . $h($s['student']) . '</a>' : $h($s['student']))
                . fee_left_badge($s['status']) . ($s['class'] !== '' ? ' <small class="text-muted text-nowrap">' . $h($s['class']) . '</small>' : '') . '</div>';
            $parentLink = $r['parent_id'] ? '<a href="../academics/parent.php?parent_id=' . $r['parent_id'] . '">' . $h($r['name']) . '</a>' : '';
        ?>
          <tr>
            <td><?php if ($can): ?><label class="db-tick"><input type="checkbox" class="pick" value="<?= $h($k) ?>" data-parent="<?= $r['parent_id'] ?>"<?= $at !== '' && substr($at, 0, 10) === date('Y-m-d') ? ' data-today="1"' : '' ?> aria-label="Tick <?= $h($name($r)) ?>"></label><?php endif; ?></td>
            <td data-order="<?= $h($name($r)) ?>"><?= $f['by'] === 'family' ? ($parentLink ?: '<span class="text-muted">No parent here</span>') : implode('', array_map($kidRow, array_keys($r['students']), $r['students'])) ?>
              <?php if ($at !== ''): ?><small class="d-block text-muted">Reminded <?= $h(date('j M Y', strtotime($at))) ?></small><?php endif; ?></td>
            <td><?= $f['by'] === 'family' ? implode('', array_map($kidRow, array_keys($r['students']), $r['students'])) : ($parentLink ?: '<span class="text-muted">No parent here</span>') ?></td>
            <td><?= $r['phone'] !== '' ? '<a class="db-tel" href="tel:' . $h(preg_replace('/[^\d+]/', '', $r['phone'])) . '">' . $h($r['phone']) . '</a>' : '<span class="text-muted">None</span>' ?></td>
            <td class="db-terms"><?php foreach ($r['terms'] as $t => $v): ?><div><span><?= $h(fee_term_words((string) $t)) ?></span><span><?= $h($money($v)) ?></span></div><?php endforeach; ?></td>
            <td class="text-nowrap" data-order="<?= round($r['total'], 2) ?>"><strong><?= $h($money($r['total'])) ?></strong></td>
            <td><a class="btn btn-sm btn-outline-primary text-nowrap" href="family-payment.php?<?= $r['parent_id'] ? 'parent=' . $r['parent_id'] : 'student=' . array_key_first($r['students']) ?>" aria-label="Record payment of <?= $h($name($r)) ?>">Record</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>
    <?php endif; ?>
    <p class="small text-muted mt-3">Counted here: every unpaid invoice of every term, and this year's unpaid school services, as on the student's own page.
      <?= $f['by'] === 'family' ? 'A child with two parents is counted with one of them.' : '' ?>
      <?= $f['class'] || $f['who'] !== 'all' ? 'Only the students you chose above are counted; a reminder and a payment always show the whole family.' : '' ?>
      <?php if ($oldServices > 0): ?>School services of earlier years still marked Unpaid are not added: <?= $h(fee_money($oldServices)) ?>.<?php endif; ?></p>
    <?php endif; ?>
  </div>

  <div class="modal fade" id="remindModal" tabindex="-1" role="dialog" aria-labelledby="remindTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form class="modal-content" method="post" action="<?= $h($link()) ?>">
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="keys" id="remindKeys">
        <div class="modal-header"><h5 class="modal-title" id="remindTitle">Send reminder?</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <p id="remindWho"></p>
          <p class="mb-1">Each parent gets the list of what their children owe, the total and the bank details, in the messages of the parent portal and by:</p>
          <?php foreach ($ways as $k => $label): ?>
            <div class="custom-control custom-checkbox py-2"><input type="checkbox" class="custom-control-input" id="way_<?= $k ?>" name="ways[]" value="<?= $k ?>" <?= $k === 'email' ? 'checked' : '' ?>><label class="custom-control-label" for="way_<?= $k ?>"><?= $label ?><?= $k === 'sms' ? ' (only a short text that there is a reminder and where to read it; you pay for each one)' : '' ?></label></div>
          <?php endforeach; ?>
          <p class="small text-muted">A parent who turned one of these off does not get it that way.<?= empty($SCH['bank_set']) ? ' The bank details of the school are not filled in yet, so the text asks parents to get them from the school office. Add them in Settings.' : '' ?></p>
          <?php if ($sample): ?><details class="fold"><summary>See an example</summary><pre class="db-sample"><?= $h($sample[1]) ?></pre></details><?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Not now</button><button class="btn btn-primary" id="remindSend">Send reminder</button></div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
(function () {
  if (!document.getElementById('debtTable')) return;
  var table = $('#debtTable').DataTable({ order: [], autoWidth: true, lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'All']], language: { search: 'Search', emptyTable: 'Nobody owes anything.' } });
  var open = document.getElementById('remindOpen'), none = document.getElementById('tickNone');
  // Also the rows on the other pages of the table
  function ticked() { return table.$('.pick:checked').toArray(); }
  function parents(list) { var seen = {}; list.forEach(function (b) { seen[b.dataset.parent] = b.dataset.today || ''; }); return seen; }
  function people(n) { return n + (n === 1 ? ' parent' : ' parents'); }
  function show() {
    var n = Object.keys(parents(ticked())).length;
    open.disabled = !n; none.hidden = !n;
    document.getElementById('remindText').textContent = n ? 'Send reminder to ' + people(n) : 'Send reminder';
  }
  $('#debtTable').on('change', '.pick', show);
  document.getElementById('tickAll').addEventListener('click', function () { table.$('.pick', { search: 'applied' }).prop('checked', true); show(); });
  none.addEventListener('click', function () { table.$('.pick').prop('checked', false); show(); });
  open.addEventListener('click', function () {
    var list = ticked(), all = parents(list), ids = Object.keys(all), today = ids.filter(function (i) { return all[i]; }).length, n = ids.length - today;
    document.getElementById('remindKeys').value = list.map(function (b) { return b.value; }).join(',');
    document.getElementById('remindTitle').textContent = n ? 'Send a fee reminder to ' + people(n) + '?' : 'Everybody was reminded today';
    document.getElementById('remindWho').textContent = today ? people(today) + (today === 1 ? ' was' : ' were') + ' reminded today already and will not get a second one.' : '';
    document.getElementById('remindSend').disabled = !n;
    $('#remindModal').modal('show');
  });
  show();
})();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
