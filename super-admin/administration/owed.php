<?php
// Administration > Dashboard > Owed from earlier terms: every student who still owes for a term before
// the chosen one, also those who have left, with the full balance. Read only.
declare(strict_types=1);

$pageTitle  = 'Owed From Earlier Terms';
$activePage = 'invoices';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/fee-totals.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currSession = (string) $curr_session;
$viewSession = $currSession;
$viewTerm = max(1, (int) $term);
if (is_string($_GET['t'] ?? null) && preg_match('/^([0-9\/ -]{4,20})\|([1-3])$/', $_GET['t'], $m)) { // the term chosen on the dashboard
    [, $viewSession, $viewTerm] = $m;
    $viewTerm = (int) $viewTerm;
}
$who = is_string($_GET['who'] ?? null) && isset(fee_who_options()[$_GET['who']]) ? $_GET['who'] : 'all';

$rows = [];
$oldServices = ['sum' => 0.0, 'students' => []];
$failed = false;
try {
    $rows = array_filter(fee_balances($pdo, $viewSession, $viewTerm, $currSession),
        fn($b) => $b['earlier'] > 0 && ($who === 'all' || ($b['status'] === 1) === ($who === 'current')));
    uasort($rows, fn($a, $b) => $b['earlier'] <=> $a['earlier']);
    foreach (service_charges($pdo, ['who' => $who]) as $c) {
        if ($c['owed'] > 0 && strcmp($c['session'], $currSession) < 0) {
            $oldServices['sum'] += $c['owed'];
            $oldServices['students'][$c['student_id']] = true;
        }
    }
} catch (Throwable $e) {
    error_log('owed: ' . $e->getMessage());
    $failed = true;
}
$termNames = function (array $keys): string {
    ksort($keys);
    return implode(', ', array_map(function ($k) {
        [$year, $t] = explode('|', (string) $k);
        return dash_term_label((int) $t, $year);
    }, array_keys($keys)));
};
$left = array_filter($rows, fn($b) => $b['status'] !== 1);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header('Owed from earlier terms', 'What students still owe for the terms before ' . dash_term_label($viewTerm, $viewSession) . '.',
        '<a class="btn btn-outline-primary" href="debtors.php">All debtors</a><a class="btn btn-outline-primary" href="invoices.php">Student invoices</a>') ?>

    <?php if ($failed): ?>
      <div class="alert alert-danger">This list could not be loaded. Please try again later.</div>
    <?php else: ?>
    <div class="stats">
      <?= dash_kpi('Owed from earlier terms', fee_money(array_sum(array_column($rows, 'earlier')), 0), dash_plural(count($rows), 'student'), 'clock', 'warning') ?>
      <?= dash_kpi('By students who left', fee_money(array_sum(array_column($left, 'earlier')), 0), dash_plural(count($left), 'student'), 'log-out', 'info') ?>
    </div>

    <form method="get" class="form-inline mb-3">
      <input type="hidden" name="t" value="<?= $h($viewSession . '|' . $viewTerm) ?>">
      <label for="who" class="mr-2">Show</label>
      <select class="custom-select" id="who" name="who" onchange="this.form.submit()">
        <?php foreach (fee_who_options() as $k => $label): ?><option value="<?= $k ?>" <?= $k === $who ? 'selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-secondary ml-2">Show</button></noscript>
    </form>

    <div class="card shadow">
      <div class="card-body">
        <table class="table table-hover" id="owedTable" data-title="Student" data-sum="Class,Earlier terms">
          <thead><tr><th>Student</th><th>Class</th><th>Not paid for</th><th>Earlier terms</th><th><?= $h(dash_term_label($viewTerm)) ?></th><th>Full balance</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $b): ?>
              <tr>
                <td><?php if ($b['admission_no'] !== ''): ?><a href="../academics/student.php?admission_no=<?= rawurlencode($b['admission_no']) ?>#studentFees"><?= $h($b['student']) ?></a><?php else: ?><?= $h($b['student']) ?><?php endif; ?><?= fee_left_badge($b['status']) ?></td>
                <td><?= $h($b['class']) ?></td>
                <td><?= $h($termNames($b['from'])) ?></td>
                <td class="text-nowrap" data-order="<?= $b['earlier'] ?>"><strong><?= $h(fee_money($b['earlier'])) ?></strong></td>
                <td class="text-nowrap" data-order="<?= $b['now'] ?>"><?= $h(fee_money($b['now'])) ?></td>
                <td class="text-nowrap" data-order="<?= $b['total'] ?>"><?= $h(fee_money($b['total'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="small text-muted mt-3">The full balance is every unpaid invoice and this year's unpaid school services, as on the student's own page.<?php if ($oldServices['sum'] > 0): ?>
      School services of earlier years still marked Unpaid are not added: <?= $h(fee_money($oldServices['sum'])) ?>, <?= $h(dash_plural(count($oldServices['students']), 'student')) ?>.<?php endif; ?></p>
    <?php endif; ?>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
  if ($.fn && $.fn.DataTable) {
    $('#owedTable').DataTable({ order: [], autoWidth: true, language: { emptyTable: 'Nobody owes anything from earlier terms.' }, lengthMenu: [[32, 64, -1], [32, 64, 'All']] });
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
