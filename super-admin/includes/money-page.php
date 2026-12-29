<?php
/**
 * The page of School Expenses and of Other income ($moneyKind: 'expense' or 'income'): figures, a total for each category,
 * the list with ticks, adding, changing, deleting and the Excel file. The rules are in includes/money-lines.php.
 */
require_once __DIR__ . '/dash.php';
require_once __DIR__ . '/../../includes/money-lines.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';

$h = 'dash_h';
$book = money_book($moneyKind);
$isIncome = $moneyKind === 'income';
$ready = money_ensure($pdo);
$f = money_filters($pdo, $moneyKind, $_GET, $sessions);
$allCategories = money_categories($pdo, $moneyKind, true);
$categories = array_filter($allCategories, static fn($c) => $c['status'] === 1);
$noSalaries = !$isIncome && bursar_hides_salaries($pdo); // the owner's choice in Settings > Permissions
$links = $isIncome ? [] : pe_links($pdo);
$rows = [];
$failed = false;
try {
    $rows = money_rows($pdo, $moneyKind, $f);
} catch (Throwable $e) {
    error_log('money-page: ' . $e->getMessage());
    $failed = true;
}
$total = $monthSum = 0.0;
$monthCount = 0;
$byMonth = [];
for ($i = 5; $i >= 0; $i--) {
    $byMonth[date('Y-m', mktime(0, 0, 0, (int) date('n') - $i, 1, (int) date('Y')))] = 0.0;
}
foreach ($rows as $r) {
    $total += (float) $r['amount'];
    $m = substr((string) $r['date'], 0, 7);
    if ($m === date('Y-m')) {
        $monthSum += (float) $r['amount'];
        $monthCount++;
    }
    if (isset($byMonth[$m])) {
        $byMonth[$m] += (float) $r['amount'];
    }
}
$byCategory = money_by_category($rows);
$none = array_values(array_filter($byCategory, static fn($c) => $c['id'] === 0))[0] ?? ['n' => 0, 'sum' => 0.0];
$money = static fn($v): string => fee_money($v, abs($v - round($v)) > 0.004 ? 2 : 0);
$terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$words = money_filter_words($f, $allCategories);
$query = money_query($f);
$flash = $_SESSION['money_flash'] ?? null;
unset($_SESSION['money_flash']);
$catUrl = 'money-categories.php' . ($isIncome ? '?kind=income' : '');
$export = 'money-export.php?' . http_build_query(['kind' => $moneyKind]) . ($query !== '' ? '&' . substr($query, 1) : '');

require_once __DIR__ . '/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  #moneyTable td { vertical-align: top }
  #moneyTable .ml-note { max-width: 22rem; overflow-wrap: anywhere }
  .ml-tick { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; min-height: 28px; margin: 0; cursor: pointer }
  .ml-tick input { width: 18px; height: 18px }
  .ml-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; margin-bottom: 1rem }
  .ml-bar select { width: auto; flex: 0 1 15rem }
  .ml-cat { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .25rem 1rem; width: 100% }
  .ml-cat .meter { grid-column: 1 / -1 } .ml-cat small { color: var(--text-2) }
  .rows > a.is-now { font-weight: 500 }
  @media (max-width: 767.98px) { .ml-tick { min-width: 44px; min-height: 44px } .ml-bar .btn, .ml-bar select { min-height: 44px } .ml-bar select { flex: 1 1 100% } #moneyTable .ml-note { max-width: none } }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header($book['title'], $isIncome ? 'Money that came in besides school fees: hall rent, donations, book sales and so on.' : 'What the school has spent.',
        ($rows ? '<a class="btn btn-secondary" id="moneyExport" href="' . $h($export) . '" download>Export to Excel</a>' : '')
        . ($ready || !$isIncome ? '<button type="button" class="btn btn-primary" id="moneyNew"><i class="fe fe-plus mr-1" aria-hidden="true"></i>' . ($isIncome ? 'Add income' : 'Add expense') . '</button>' : '')) ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>
    <?php if ($failed): ?><div class="alert alert-danger">This list could not be loaded. Please try again later.</div><?php endif; ?>
    <?php if ($isIncome && !$ready): ?><div class="alert alert-warning">Other income is not ready here yet. Ask the person who looks after the website to run the database update.</div><?php endif; ?>
    <?php if ($noSalaries): ?><p class="text-muted">Salaries are not shown here, and the totals leave them out.</p><?php endif; ?>
    <?php if ($f['turned']): ?><div class="alert alert-info" role="status">The start date was after the end date, so they were changed round.</div><?php endif; ?>

    <details class="fold mb-3"<?= $f['on'] ? ' open' : '' ?>>
      <summary><span class="fe fe-filter" aria-hidden="true"></span><?= $f['on'] ? 'Showing: <strong id="moneyWords">' . $h($words) . '</strong>' : 'Filter' ?></summary>
      <form method="get" class="filters mb-0" id="filterForm">
        <div class="form-group"><label for="session">Academic year</label><select class="custom-select" id="session" name="session"><option value="">All years</option><?php foreach ($sessions as $s): ?><option <?= $s === $f['session'] ? 'selected' : '' ?>><?= $h($s) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="term">Term</label><select class="custom-select" id="term" name="term"><option value="">All terms</option><?php foreach ($terms as $k => $t): ?><option value="<?= $k ?>" <?= $k === $f['term'] ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <?php if ($ready): ?><div class="form-group"><label for="category">Category</label><select class="custom-select" id="category" name="category"><option value="">All categories</option><?php foreach ($allCategories as $id => $c): ?><option value="<?= $id ?>" <?= (string) $id === $f['category'] ? 'selected' : '' ?>><?= $h($c['name']) ?></option><?php endforeach; ?><option value="none" <?= $f['category'] === 'none' ? 'selected' : '' ?>>No category</option></select></div><?php endif; ?>
        <div class="form-group"><label for="start_date">From</label><input type="date" class="form-control" id="start_date" name="start_date" value="<?= $h($f['start_date']) ?>"></div>
        <div class="form-group"><label for="end_date">Until</label><input type="date" class="form-control" id="end_date" name="end_date" value="<?= $h($f['end_date']) ?>"></div>
        <button class="btn btn-secondary">Show</button><?php if ($f['on']): ?><a class="btn btn-light" href="<?= $book['page'] ?>">Show all</a><?php endif; ?>
      </form>
    </details>

    <?php if (!$rows && !$failed): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-<?= $isIncome ? 'plus-circle' : 'credit-card' ?>" aria-hidden="true"></i></span>
        <h3><?= $f['on'] ? 'Nothing matches' : ($isIncome ? 'No other income yet' : 'No expenses yet') ?></h3>
        <p><?= $f['on'] ? 'No lines with these choices.' : ($isIncome ? 'Write down money such as hall rent or a donation. It is then counted on the home page, beside the fees. Fees, school services and shop orders have their own pages.' : 'Write down what the school spends. It is taken off the fees on the home page.') ?></p>
        <?php if ($f['on']): ?><a class="btn btn-secondary" href="<?= $book['page'] ?>">Show all</a><?php endif; ?></div></section>
    <?php elseif ($rows): ?>
    <div class="stats">
      <?= dash_kpi('Total ' . $book['spent'], $money($total), dash_plural(count($rows), 'line') . ($words !== '' ? ' · ' . $words : ''), $isIncome ? 'trending-up' : 'credit-card', $isIncome ? 'success' : 'danger') ?>
      <?= dash_kpi('This month', $money($monthSum), dash_plural($monthCount, 'line') . ' in ' . date('F Y') . ($total > 0 ? ' · ' . rtrim(rtrim(number_format($monthSum / $total * 100, 1), '0'), '.') . '% of the total' : ''), 'calendar', 'info') ?>
      <?php if ($ready): ?><?= dash_kpi('No category yet', $money($none['sum']), $none['n'] ? dash_plural($none['n'], 'line') . '. Tick them below to choose one.' : 'Every line has one', 'tag', $none['n'] ? 'warning' : 'success', $none['n'] ? $book['page'] . money_query($f, ['category' => 'none']) : '') ?><?php endif; ?>
    </div>

    <div class="row">
      <?php if ($ready): ?>
      <div class="col-lg-6 mb-4"><section class="block h-100" id="byCategory">
        <header class="block-head"><h2>Total for each category <small class="text-muted"><?= $h($words !== '' ? $words : 'all years') ?></small></h2><a href="<?= $catUrl ?>">Change the list</a></header>
        <div class="rows">
          <?php $most = max(array_column($byCategory, 'sum')) ?: 1; $open = array_slice($byCategory, 0, 6); $rest = array_slice($byCategory, 6);
          $line = static fn(array $c): string => '<a href="' . $h($book['page'] . money_query($f, ['category' => $c['id'] ?: 'none'])) . '"' . ($f['category'] === (string) ($c['id'] ?: 'none') ? ' class="is-now"' : '') . '><span class="ml-cat"><span>' . $h($c['name'])
              . ' <small>' . dash_plural($c['n'], 'line') . '</small></span><strong class="text-nowrap">' . $h($money($c['sum'])) . '</strong><span class="meter"><span style="width:' . max(0, min(100, round($c['sum'] / $most * 100, 1))) . '%"></span></span></span></a>';
          echo implode('', array_map($line, $open)); ?>
        </div>
        <?php if ($rest): ?><details class="fold px-3"><summary><?= count($rest) ?> more</summary><div class="rows"><?= implode('', array_map($line, $rest)) ?></div></details><?php endif; ?>
      </section></div>
      <?php endif; ?>
      <div class="col-lg-<?= $ready ? 6 : 12 ?> mb-4"><section class="block h-100">
        <header class="block-head"><h2>Last 6 months</h2></header>
        <div class="block-body"><div class="chart-box"><canvas id="monthChart" role="img" aria-label="<?= $h(implode(', ', array_map(static fn($m, $v) => date('M Y', strtotime("$m-01")) . ' ' . $money($v), array_keys($byMonth), $byMonth))) ?>"></canvas></div></div>
      </section></div>
    </div>

    <?php if ($ready): ?>
    <form method="post" action="money-categories.php" class="ml-bar" id="setForm">
      <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="do" value="set"><input type="hidden" name="kind" value="<?= $moneyKind ?>"><input type="hidden" name="back" value="<?= $h(substr($query, 1)) ?>"><input type="hidden" name="ids" id="setIds">
      <button type="button" class="btn btn-secondary" id="tickAll">Tick all shown</button><button type="button" class="btn btn-secondary" id="tickNone" hidden>Untick all</button>
      <label for="setCategory" class="mb-0" id="setText">Tick lines to give them a category. Search first to tick many at once.</label>
      <select class="custom-select" id="setCategory" name="category" hidden><option value="">Choose a category</option><?php foreach ($categories as $id => $c): ?><option value="<?= $id ?>"><?= $h($c['name']) ?></option><?php endforeach; ?><option value="0">No category</option></select>
      <button class="btn btn-primary" id="setGo" hidden>Set category</button>
    </form>
    <?php endif; ?>
    <div class="card shadow mb-4"><div class="card-body">
      <table class="table table-hover" id="moneyTable" data-title="Description" data-sum="Amount,Date,Category">
        <thead><tr><?php if ($ready): ?><th data-orderable="false">Tick</th><?php endif; ?><th>Date</th><th>Description</th><th>Amount</th><?php if ($ready): ?><th>Category</th><?php endif; ?><th>Term</th><th>Note</th><th data-orderable="false">Action</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $id = (int) $r['id']; $link = $links[$id] ?? null;
            $data = ['id' => $id, 'was' => money_mark($r), 'description' => (string) $r['description'], 'amount' => number_format((float) $r['amount'], 2, '.', ''), 'date' => (string) $r['date'], 'session' => (string) $r['session'],
                'term' => (int) $r['term'], 'note' => (string) $r['note'], 'payer' => (string) ($r['payer'] ?? ''), 'category_id' => (int) $r['category_id'], 'category' => (string) $r['category'], 'payroll' => $link ? date('F Y', strtotime($link['month'] . '-01')) : '']; ?>
          <tr>
            <?php if ($ready): ?><td><label class="ml-tick"><input type="checkbox" class="pick" value="<?= $id ?>" aria-label="Tick <?= $h($r['description']) ?>"></label></td><?php endif; ?>
            <td class="text-nowrap" data-order="<?= $h($r['date']) ?>"><?= $h(money_day($r['date'])) ?></td>
            <td><strong><?= $h($r['description']) ?></strong><?php if (($r['payer'] ?? '') !== ''): ?> <small class="d-block text-muted">From <?= $h($r['payer']) ?></small><?php endif; ?></td>
            <td class="text-nowrap" data-order="<?= round((float) $r['amount'], 2) ?>"><?= $h(fee_money($r['amount'] ?? 0)) ?></td>
            <?php if ($ready): ?><td><?= $r['category_id'] ? $h($r['category']) : '<span class="text-muted">No category</span>' ?></td><?php endif; ?>
            <td><?= $h(trim(($terms[(int) $r['term']] ?? '') . ' ' . $r['session'])) ?></td>
            <td class="ml-note"><?php if ($link): ?><?= bursar_active() ? '<span class="badge badge-light border">From Payroll</span>' : '<a class="badge badge-light border" href="../hr/payroll.php?m=' . $h($link['month']) . '">From Payroll</a>' ?> <?php endif; ?><?= $h($r['note']) ?></td>
            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
              <div class="dropdown-menu dropdown-menu-right">
                <a class="dropdown-item money-edit" href="#" data-line="<?= $h(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">Edit</a>
                <a class="dropdown-item text-danger money-delete" href="#" data-id="<?= $id ?>" data-description="<?= $h($r['description']) ?>">Delete</a></div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>
    <?php endif; ?>
  </div>

  <div class="modal fade" id="moneyModal" tabindex="-1" role="dialog" aria-labelledby="moneyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form class="modal-content" id="moneyForm" method="post" action="<?= $book['save'] ?>">
        <input type="hidden" name="id"><input type="hidden" name="was"><input type="hidden" name="once"><input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
        <div class="modal-header"><h5 class="modal-title" id="moneyModalLabel"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <div class="alert alert-info" id="moneyPayroll" hidden></div>
          <div class="form-group"><label for="m_description">Description</label><input type="text" class="form-control" id="m_description" name="description" maxlength="<?= $isIncome ? 255 : 1000 ?>" required autocomplete="off" placeholder="<?= $isIncome ? 'Hall rent for a wedding' : 'Diesel for the generator' ?>"></div>
          <?php if ($isIncome): ?><div class="form-group"><label for="m_payer">Received from (optional)</label><input type="text" class="form-control" id="m_payer" name="payer" maxlength="150" autocomplete="off"></div><?php endif; ?>
          <div class="form-row">
            <div class="form-group col-6"><label for="m_amount">Amount (&#8358;)</label><input class="form-control" id="m_amount" name="amount" inputmode="decimal" maxlength="20" required autocomplete="off"></div>
            <div class="form-group col-6"><label for="m_date">Date <?= $isIncome ? 'received' : 'spent' ?></label><input type="date" class="form-control" id="m_date" name="date" required></div>
          </div>
          <?php if ($ready): ?><div class="form-group"><label for="m_category">Category</label><select class="custom-select" id="m_category" name="category_id"><option value="0">No category</option><?php foreach ($categories as $id => $c): ?><option value="<?= $id ?>"><?= $h($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
          <div class="form-row">
            <div class="form-group col-6"><label for="m_session">Academic year</label><select class="custom-select" id="m_session" name="session" required><option value="">Choose</option><?php foreach ($sessions as $s): ?><option value="<?= $h($s) ?>" <?= $s === $curr_session ? 'selected' : '' ?>><?= $h($s) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-6"><label for="m_term">Term</label><select class="custom-select" id="m_term" name="term" required><option value="">Choose</option><?php foreach ($terms as $k => $t): ?><option value="<?= $k ?>" <?= $k === (int) $term ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="form-group mb-0"><label for="m_note">Note (optional)</label><textarea class="form-control" id="m_note" name="note" rows="2" maxlength="2000"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary" id="moneySave">Save</button></div>
      </form>
    </div>
  </div>
</main>
<?php
$js = dash_json(['today' => date('Y-m-d'), 'one' => $isIncome ? 'income' : 'expense', 'income' => $isIncome, 'del' => $book['delete'], 'months' => array_map(static fn($m) => date('M Y', strtotime("$m-01")), array_keys($byMonth)), 'sums' => array_map(static fn($v) => round($v, 2), array_values($byMonth))]);
$extraScripts = dash_chart_js() . "<script>window.moneyPage = $js;</script>" . <<<'HTML'
<script>
(function () {
  var P = window.moneyPage, form = document.getElementById('moneyForm'), F = form.elements, save = document.getElementById('moneySave'), $modal = $('#moneyModal');
  DashChart.bar('monthChart', P.months, [{ label: P.income ? 'Received' : 'Spent', data: P.sums, backgroundColor: window.chartColors ? chartColors[0] : undefined }], { money: true });

  function say(text, ok) { if (window.rindaToast) rindaToast(text, ok ? 'ok' : 'bad'); else alert(text); }
  // A sent form gets an answer, or a question ("confirm") that has to be answered first.
  function send(url, data, done) {
    $.ajax({ url: url, type: 'POST', data: data, dataType: 'json' }).done(function (r) {
      if (r.confirm) { rindaAsk(r.confirm).then(function (yes) { if (yes) send(url, data + '&sure=1', done); else done(false); }); return; }
      say(r.message, r.success); done(r.success);
    }).fail(function (x) { say(x.responseJSON && x.responseJSON.message || 'No answer from the school website. Check your internet connection and try again.', false); done(false); });
  }
  function again() { setTimeout(function () { location.reload(); }, 900); }

  function option(select, value, text) { // a year or category that is no longer in the list stays possible for the line that has it
    if (!select || value === '' || Array.prototype.some.call(select.options, function (o) { return o.value === String(value); })) return;
    var o = new Option(text, value); o.className = 'ml-extra'; select.add(o);
  }
  function open(line) {
    form.reset(); $(form).find('.ml-extra').remove();
    F.id.value = line ? line.id : ''; F.was.value = line ? line.was : '';
    F.once.value = line ? '' : Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
    F.date.max = P.today; F.date.value = P.today;
    if (line) {
      if (line.date > P.today) F.date.max = line.date; // a later date saved before can stay
      option(F.session, line.session, line.session); if (F.category_id) option(F.category_id, line.category_id, line.category);
      ['description', 'date', 'session', 'note'].forEach(function (k) { F[k].value = line[k]; });
      var sum = line.amount.split('.'); F.amount.value = sum[0].replace(/\B(?=(\d{3})+$)/g, ',') + (sum[1] === '00' ? '' : '.' + sum[1]);
      F.term.value = line.term || ''; if (F.payer) F.payer.value = line.payer; if (F.category_id) F.category_id.value = line.category_id;
    }
    var from = document.getElementById('moneyPayroll');
    from.hidden = !(line && line.payroll);
    if (line && line.payroll) from.textContent = 'This line comes from Payroll for ' + line.payroll + '. A change of the amount here is not made in Payroll.';
    document.getElementById('moneyModalLabel').textContent = (line ? 'Edit ' : 'Add ') + P.one; save.disabled = false;
    $modal.modal('show');
  }
  $('#moneyNew').on('click', function () { open(null); });
  $(document).on('click', '.money-edit', function (e) { e.preventDefault(); open(JSON.parse(this.dataset.line)); });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (save.disabled) return;
    save.disabled = true;
    send(form.getAttribute('action'), $(form).serialize(), function (ok) { if (ok) { $modal.modal('hide'); again(); } else save.disabled = false; });
  });
  $(document).on('click', '.money-delete', function (e) {
    e.preventDefault();
    if (!window.confirm('Delete "' + this.dataset.description + '"? This cannot be undone.')) return;
    send(P.del, 'do=delete&csrf_token=' + encodeURIComponent(F.csrf_token.value) + '&id=' + encodeURIComponent(this.dataset.id), function (ok) { if (ok) again(); });
  });

  if (!document.getElementById('moneyTable')) return;
  var table = $('#moneyTable').DataTable({ order: [], autoWidth: true, lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'All']], language: { search: 'Search', emptyTable: 'Nothing here yet.' } });
  var link = document.getElementById('moneyExport'), href = link ? link.getAttribute('href') : '';
  table.on('search.dt', function () { if (link) link.href = href + (table.search() ? '&find=' + encodeURIComponent(table.search()) : ''); });
  var set = document.getElementById('setForm');
  if (!set) return;
  var choose = document.getElementById('setCategory'), go = document.getElementById('setGo'), none = document.getElementById('tickNone');
  function ticked() { return table.$('.pick:checked').toArray(); } // also on the other pages of the list
  function show() {
    var n = ticked().length;
    choose.hidden = go.hidden = none.hidden = !n;
    document.getElementById('setText').textContent = n ? n + (n === 1 ? ' line' : ' lines') + ' ticked. Category:' : 'Tick lines to give them a category. Search first to tick many at once.';
  }
  $('#moneyTable').on('change', '.pick', show);
  document.getElementById('tickAll').addEventListener('click', function () { table.$('.pick', { search: 'applied' }).prop('checked', true); show(); });
  none.addEventListener('click', function () { table.$('.pick').prop('checked', false); show(); });
  set.addEventListener('submit', function (e) {
    if (!choose.value) { e.preventDefault(); say('Choose a category first.', false); choose.focus(); return; }
    document.getElementById('setIds').value = ticked().map(function (b) { return b.value; }).join(',');
  });
  show();
})();
</script>
HTML;
require_once __DIR__ . '/foot.php';
