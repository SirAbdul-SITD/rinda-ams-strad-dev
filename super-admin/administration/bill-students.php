<?php
// Administration > Bill Students: an invoice for one child or a few, for a fee from General Fees or a one-off
// item. Choose, look at the preview, then create. The rules are in includes/bill-students.php.
//   ?student=12   opens with that student ticked (from the student page)
declare(strict_types=1);

$pageTitle  = 'Bill Students';
$activePage = 'bill-students';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/bill-students.php';
require_once __DIR__ . '/../../includes/class-list.php';
require_once __DIR__ . '/../includes/dash.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$str = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$step = $_SERVER['REQUEST_METHOD'] === 'POST' ? $str('step') : '';
$error = '';

// Year choices, as on Create Invoices: the academic years, the current one, and years that already have invoices.
$years = array_map('strval', $sessions ?? []);
$years[] = (string) ($curr_session ?? '');
try {
    $years = array_merge($years, $pdo->query("SELECT session FROM fees_invoices WHERE session <> '' GROUP BY session")->fetchAll(PDO::FETCH_COLUMN));
} catch (Throwable $e) {
    error_log('bill-students: ' . $e->getMessage());
}
$years = array_values(array_unique(array_filter($years, fn($y) => $y !== '')));
rsort($years);

$year = $step !== '' ? $str('session') : (string) $curr_session;
$pickTerm = $step !== '' ? (int) $str('term') : max(1, min(3, (int) $term));
$chosen = invoice_cancel_ids($step !== '' ? $str('students') : ($_GET['student'] ?? '')); // "12,15,20"
$kind = $str('kind') === 'item' ? 'item' : 'fee';
$feeName = $str('fee');
$item = trim((string) preg_replace('/\s+/u', ' ', $str('item')));
$amountText = $str('amount');
$amount = is_numeric($clean = str_replace([',', '₦', ' '], '', $amountText)) ? round((float) $clean, 2) : 0.0;

$fees = []; // name as it is compared => [name, [class id => [amount per term]]]
foreach ($pdo->query('SELECT type, class_id, first_term, second_term, third_term FROM compulsory_fees ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $f) {
    $k = fee_name_key($f['type']);
    $fees[$k] ??= [trim((string) $f['type']), []];
    $fees[$k][1][(int) $f['class_id']] ??= [(float) $f['first_term'], (float) $f['second_term'], (float) $f['third_term']];
}
$what = $kind === 'item' ? ['item' => $item, 'amount' => $amount] : ['fee' => $fees[fee_name_key($feeName)][0] ?? ''];

$plan = null;
$sent = [];
if ($step === 'preview' || $step === 'create') {
    if (!csrf_ok()) {
        $error = 'Your session expired. Please press the button again.';
    } elseif (!$chosen) {
        $error = 'Tick at least one student.';
    } elseif ($kind === 'fee' && $what['fee'] === '') {
        $error = 'Choose a fee, or type a one-off item.';
    } elseif ($kind === 'item' && ($item === '' || mb_strlen($item) > 100)) {
        $error = $item === '' ? 'Say what it is for, e.g. Excursion.' : 'That name is too long. Use up to 100 letters.';
    } elseif ($kind === 'item' && ($amount <= 0 || $amount > 999999999)) {
        $error = $amount > 0 ? 'That amount is too large. Please check the number of zeros.' : 'Enter the amount for each student, e.g. 5,000.';
    } elseif (!in_array($year, $years, true) || !in_array($pickTerm, [1, 2, 3], true)) {
        $error = 'Choose the term and the academic year.';
    }
    if ($error === '' && $step === 'create') {
        $seen = array_filter(explode(',', $str('seen')), fn($s) => preg_match('/^\d+:\d+:\d+\.\d\d$/', $s));
        if (!$seen) {
            $error = 'Tick at least one student.';
        } else {
            try {
                $r = bill_students_run($pdo, $seen, $what, $year, $pickTerm, (int) $user_id, (string) $full_name);
                $n = count($r['made']);
                $left = count($r['left']);
                $leftText = $left ? ($left === 1 ? $r['left'][0] . ' was' : number_format($left) . ' students were') . ' left out, because something changed after the preview. Perhaps someone has just billed '
                    . ($left === 1 ? 'this student.' : 'them.') : '';
                if ($n) {
                    $byStudent = [];
                    foreach ($r['made'] as $m) {
                        $byStudent[(int) $m['student_id']] = ['name' => trim((string) $m['student']), 'fees' => [[(string) $m['type'], (float) $m['amount']]]];
                    }
                    $mail = !empty($_POST['notify_email']);
                    fee_new_invoices_tell($pdo, $SCH, $byStudent, $year, $pickTerm, !empty($_POST['notify_bell']), $mail);
                    $_SESSION['invoice_session'] = $year;
                    $_SESSION['invoice_term'] = $pickTerm;
                    $_SESSION['invoice_who'] = 'all';
                    $_SESSION['invoice_flash'] = ['type' => 'success', 'message' => ($n === 1 ? trim((string) $r['made'][0]['student']) . ' was billed' : number_format($n) . ' students were billed')
                        . ' for ' . $r['made'][0]['type'] . ', ' . fee_term_name($pickTerm) . ' ' . $year . ' (' . fee_money(array_sum(array_column($r['made'], 'amount'))) . ').'
                        . ($leftText !== '' ? ' ' . $leftText : '') . ($mail ? ' Parents are being emailed now.' : '')];
                    header('Location: invoices.php');
                    exit;
                }
                $error = 'No invoice was created. ' . $leftText . ' This is how it is now.';
            } catch (RuntimeException $e) {
                $error = $e instanceof PDOException ? 'Nothing was saved. Please try again.' : $e->getMessage();
                if ($e instanceof PDOException) {
                    error_log('bill-students: ' . $e->getMessage());
                }
            } catch (Throwable $e) {
                error_log('bill-students: ' . $e->getMessage());
                $error = 'Nothing was saved. Please try again.';
            }
        }
        $plan = bill_students_plan($pdo, $chosen, $what, $year, $pickTerm);
    } elseif ($error === '') {
        $plan = bill_students_plan($pdo, $chosen, $what, $year, $pickTerm);
    }
}
// What was filled in, for both forms on the preview.
$hidden = '<input type="hidden" name="csrf_token" value="' . $h($_SESSION['csrf_token']) . '"><input type="hidden" name="students" value="' . implode(',', $chosen) . '">';
foreach (['kind' => $kind, 'fee' => $feeName, 'item' => $item, 'amount' => $amountText, 'session' => $year, 'term' => $pickTerm] as $k => $v) {
    $hidden .= '<input type="hidden" name="' . $k . '" value="' . $h($v) . '">';
}
$when = fee_term_name($pickTerm) . ' ' . $year;

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center"><div class="col-12 col-xl-9">
<?php if ($plan !== null):
    $bill = array_values(array_filter($plan, fn($r) => $r['no'] === ''));
    $cannot = array_values(array_filter($plan, fn($r) => $r['no'] !== ''));
    $gone = count($chosen) - count($plan);
    $already = count(array_filter($bill, fn($r) => $r['n'] > 0));
    $names = array_values(array_unique(array_filter(array_map(fn($r) => $r['general'] ? trim((string) $r['class']) : '', $bill))));
    $lost = invoice_cancel_history($pdo, array_filter(array_column($bill, 'cancelled')));
    ?>
      <?= dash_header('Check, then create', ($kind === 'item' ? $item : $what['fee']) . ', ' . $when . '. Nothing is saved yet.') ?>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($error) ?></div><?php endif; ?>
      <?php if ($bill): ?>
        <div class="stats">
          <?= dash_kpi('Invoices to create', '0', 'one for each ticked student', 'file-text', 'primary') ?>
          <?= dash_kpi('Total', '₦0.00', $when, 'credit-card', 'success') ?>
        </div>
        <?php if ($already): ?><div class="alert alert-warning"><?= $already === 1 ? '1 student already has' : number_format($already) . ' students already have' ?> an invoice of this name for <?= $h($when) ?>, so
          <?= $already === 1 ? 'this student is' : 'they are' ?> not ticked. Tick only if you want to charge a second time.</div><?php endif; ?>
        <?php if ($names): ?><div class="alert alert-info"><?= $h($item) ?> is also a General Fee of <?= $h(implode(', ', array_slice($names, 0, 6)) . (count($names) > 6 ? ' and other classes' : '')) ?>. After this, Create Invoices takes it as that fee and skips these students for it.</div><?php endif; ?>
        <?php if ($kind === 'item' && preg_match('/hostel|boarding/i', $item)): ?><div class="alert alert-info">Anything with hostel or boarding in its name counts as the hostel fee of that term, so the hostel page will not charge these students again.</div><?php endif; ?>
        <?php if ($kind === 'item' && $amount > 10000000): ?><div class="alert alert-warning"><?= $h(fee_money($amount)) ?> for one child? Please check the number of zeros.</div><?php endif; ?>
        <form method="post" action="bill-students.php" id="billForm">
          <?= $hidden ?>
          <input type="hidden" name="step" value="create">
          <input type="hidden" name="seen" value="">
          <section class="block mb-4">
            <header class="block-head"><h2>Who gets it</h2></header>
            <ul class="rows bill-list" id="billRows">
              <?php foreach ($bill as $r):
                  $was = $r['cancelled'] ? invoice_cancel_open($lost[$r['cancelled']] ?? []) : null;
                  $notes = [];
                  foreach ($r['rows'] as $x) {
                      $notes[] = 'Already has ' . $x['type'] . ': ' . fee_money($x['amount']) . ', ' . $x['status'];
                  } ?>
                <li><div class="custom-control custom-checkbox row-main">
                    <input type="checkbox" class="custom-control-input" id="b<?= (int) $r['student_id'] ?>" value="<?= $h(bill_students_seen($r)) ?>" data-amount="<?= $h($r['amount']) ?>" <?= $r['n'] ? '' : 'checked' ?>>
                    <label class="custom-control-label" for="b<?= (int) $r['student_id'] ?>"><strong><?= $h($r['student']) ?></strong>
                      <small><?= $h(implode(' · ', array_filter([trim((string) $r['class']) ?: 'No class', $r['admission_no']]))) ?></small>
                      <?php foreach ($notes as $t): ?><small class="text-danger"><?= $h($t) ?></small><?php endforeach; ?>
                      <?php if ($r['cancelled']): ?><small>This was cancelled before<?= $was ? $h(', on ' . date('j M Y', strtotime((string) $was['cancelled_at'])) . ': ' . $was['reason']) : '' ?></small><?php endif; ?></label>
                  </div><span class="row-end"><strong><?= $h(fee_money($r['amount'])) ?></strong></span></li>
              <?php endforeach; ?>
            </ul>
          </section>
      <?php endif; ?>
          <?php if ($cannot || $gone > 0): ?>
            <section class="block mb-4" id="billCannot">
              <header class="block-head"><h2>Not billed</h2></header>
              <ul class="rows bill-list">
                <?php foreach ($cannot as $r): ?><li><span class="row-main"><strong><?= $h($r['student']) ?></strong><small><?= $h($r['no']) ?></small></span></li><?php endforeach; ?>
                <?php if ($gone > 0): ?><li><span class="row-main text-muted"><?= $gone === 1 ? '1 student is' : number_format($gone) . ' students are' ?> not in the school any more.</span></li><?php endif; ?>
              </ul>
            </section>
          <?php endif; ?>
      <?php if ($bill): ?>
          <div class="custom-control custom-checkbox mb-1">
            <input type="checkbox" class="custom-control-input" id="bsBell" name="notify_bell" value="1" checked>
            <label class="custom-control-label" for="bsBell">Show it in the parents' notifications on their portal</label>
          </div>
          <div class="custom-control custom-checkbox mb-4">
            <input type="checkbox" class="custom-control-input" id="bsEmail" name="notify_email" value="1">
            <label class="custom-control-label" for="bsEmail">Also email the parents</label>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary" id="billCreate">Create invoices</button>
            <button type="submit" class="btn btn-secondary" form="billBack">Back and change</button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-info">Nobody can be billed for this. Go back and choose something else.</div>
        <button type="submit" class="btn btn-primary" form="billBack">Back and change</button>
      <?php endif; ?>
      <form method="post" action="bill-students.php" id="billBack"><?= $hidden ?><input type="hidden" name="step" value="change"></form>
<?php else:
    $students = $pdo->query("SELECT s.id, s.firstName, s.lastName, s.admission_no, s.class_id FROM students s WHERE s.status = 1 ORDER BY s.firstName, s.lastName, s.id")->fetchAll(PDO::FETCH_ASSOC);
    $classes = [];
    foreach (class_list($pdo) as $c) {
        $classes[] = [(int) $c['id'], trim((string) $c['class'])];
    }
    if ($step === '' && $chosen && !array_intersect($chosen, array_map('intval', array_column($students, 'id')))) {
        $error = 'This student is not in the school any more, so no invoice can be made.';
    }
    ?>
      <?= dash_header('Bill students', 'Make an invoice for one child, or for a few. For a whole class or school, use Create Invoices.',
          '<a class="btn btn-outline-primary" href="create-invoices.php">Create invoices</a><a class="btn btn-outline-primary" href="invoices.php">Student invoices</a>') ?>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($error) ?></div><?php endif; ?>
      <?php if (!$students): ?>
        <section class="block"><?= ui_empty('No students yet', (bursar_active() ? 'The school office adds the students first.' : 'Add the students first.') . ' Then you can bill them here.', 'users', bursar_active() ? '' : '<a class="btn btn-primary" href="../academics/students.php">Students</a>') ?></section>
      <?php else: ?>
      <form method="post" action="bill-students.php" id="pickForm" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="step" value="preview">
        <input type="hidden" name="students" value="<?= implode(',', $chosen) ?>">
        <section class="block mb-4">
          <header class="block-head"><h2>1. Who</h2><strong id="pickCount" aria-live="polite"></strong></header>
          <div class="block-body">
            <div class="form-row">
              <div class="form-group col-md-5">
                <label for="pickClass">Class</label>
                <select class="custom-select" id="pickClass"><option value="">All classes</option><?php foreach ($classes as [$cid, $cname]): ?><option value="<?= $cid ?>"><?= $h($cname) ?></option><?php endforeach; ?></select>
              </div>
              <div class="form-group col-md-7">
                <label for="pickSearch">Name or admission number</label>
                <input type="search" class="form-control" id="pickSearch" placeholder="Type to search">
              </div>
            </div>
            <div class="btn-row mb-2">
              <button type="button" class="btn btn-sm btn-outline-primary" id="pickAll">Tick all shown</button>
              <button type="button" class="btn btn-sm btn-secondary" id="pickOnly" aria-pressed="false">Show only ticked</button>
              <button type="button" class="btn btn-sm btn-secondary" id="pickNone">Clear ticks</button>
            </div>
          </div>
          <ul class="rows bill-list" id="pickList"></ul>
          <noscript><div class="block-body">This page needs JavaScript. Please turn it on in your browser.</div></noscript>
        </section>

        <section class="block mb-4">
          <header class="block-head"><h2>2. What for</h2></header>
          <div class="block-body">
            <div class="custom-control custom-radio mb-2">
              <input type="radio" class="custom-control-input" id="kindFee" name="kind" value="fee" <?= $kind === 'fee' ? 'checked' : '' ?>>
              <label class="custom-control-label" for="kindFee">A fee from General Fees</label>
            </div>
            <div class="custom-control custom-radio mb-3">
              <input type="radio" class="custom-control-input" id="kindItem" name="kind" value="item" <?= $kind === 'item' ? 'checked' : '' ?>>
              <label class="custom-control-label" for="kindItem">A one-off item, like an excursion or a damaged book</label>
            </div>
            <div id="feePart" class="form-group">
              <label for="fee">Fee</label>
              <select class="custom-select" id="fee" name="fee"><option value="">Choose a fee</option><?php foreach ($fees as $k => [$name]): ?><option value="<?= $h($name) ?>" data-key="<?= $h($k) ?>" <?= $k === fee_name_key($feeName) && $feeName !== '' ? 'selected' : '' ?>><?= $h($name) ?></option><?php endforeach; ?></select>
              <small class="form-text text-muted" id="feeHint">Each child is charged the amount of their own class.</small>
            </div>
            <div id="itemPart" class="form-row">
              <div class="form-group col-md-7"><label for="item">What is it for?</label>
                <input type="text" class="form-control" id="item" name="item" maxlength="100" value="<?= $h($item) ?>" placeholder="e.g. Excursion"></div>
              <div class="form-group col-md-5"><label for="amount">Amount for each student (₦)</label>
                <input type="text" class="form-control" id="amount" name="amount" inputmode="decimal" maxlength="20" value="<?= $h($amountText) ?>" placeholder="e.g. 5,000"></div>
            </div>
          </div>
        </section>

        <section class="block mb-4">
          <header class="block-head"><h2>3. When</h2></header>
          <div class="block-body"><div class="form-row">
            <div class="form-group col-6"><label for="term">Term</label>
              <select class="custom-select" id="term" name="term"><?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $pickTerm ? 'selected' : '' ?>><?= $h(fee_term_name($t)) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-6"><label for="session">Academic year</label>
              <select class="custom-select" id="session" name="session"><?php foreach ($years as $y): ?><option <?= $y === $year ? 'selected' : '' ?>><?= $h($y) ?></option><?php endforeach; ?></select></div>
          </div></div>
        </section>
        <div class="btn-row"><button type="submit" class="btn btn-primary">Next: check it</button></div>
        <p class="small text-muted mt-2">Nothing is saved until you have checked it.</p>
      </form>
      <?php endif; ?>
<?php endif; ?>
    </div></div>
  </div>
</main>
<?php
$json = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE;
$data = $plan === null && !empty($students) ? ['students' => array_map(fn($s) => [(int) $s['id'], trim($s['firstName'] . ' ' . $s['lastName']), (string) $s['admission_no'], (int) $s['class_id']], $students),
    'classes' => $classes, 'fees' => array_map(fn($f) => (object) $f[1], $fees) ?: new stdClass()] : null;
$extraScripts = '<style>.bill-list{max-height:28rem;overflow:auto}.bill-list .custom-control{min-height:44px;display:flex;align-items:center}.bill-list label{flex:1;padding:.25rem 0;margin:0;cursor:pointer}'
    . '.bill-list .custom-control-label::before,.bill-list .custom-control-label::after{top:calc(50% - .5rem)}</style>'
    . '<script>window.billData = ' . json_encode($data, $json) . ';</script>' . <<<'HTML'

<script>
(function () {
  var $id = function (x) { return document.getElementById(x); };
  var naira = function (v) { return '₦' + v.toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

  // The preview: count what is ticked.
  var bill = $id('billForm');
  if (bill) {
    var values = document.querySelectorAll('.stats .stat-value'), create = $id('billCreate');
    var ticked = function () { return [].slice.call(bill.querySelectorAll('#billRows input:checked')); };
    var count = function () {
      var t = ticked(), sum = t.reduce(function (s, b) { return s + Number(b.dataset.amount); }, 0);
      values[0].textContent = t.length.toLocaleString('en');
      values[1].textContent = naira(sum);
      create.textContent = t.length === 1 ? 'Create 1 invoice' : 'Create ' + t.length.toLocaleString('en') + ' invoices';
      create.disabled = !t.length;
    };
    bill.addEventListener('change', count);
    bill.addEventListener('submit', function () {
      bill.elements.seen.value = ticked().map(function (b) { return b.value; }).join(',');
      create.disabled = true;
    });
    window.addEventListener('pageshow', count);
    return;
  }

  // Choosing the students.
  var form = $id('pickForm'), D = window.billData;
  if (!form || !D) return;
  var list = $id('pickList'), cls = $id('pickClass'), search = $id('pickSearch'), only = $id('pickOnly'), MOST = 150;
  var className = {}, on = {};
  D.classes.forEach(function (c) { className[c[0]] = c[1]; });
  form.elements.students.value.split(',').forEach(function (i) { if (i) on[i] = true; });
  D.students = D.students.map(function (s) { return { id: s[0], name: s[1], no: s[2], cls: s[3], text: (s[1] + ' ' + s[2]).toLowerCase() }; });
  var known = {};
  D.students.forEach(function (s) { known[s.id] = true; });
  Object.keys(on).forEach(function (i) { if (!known[i]) delete on[i]; });
  if (Object.keys(on).length) only.setAttribute('aria-pressed', 'true');

  function shown() {
    var words = search.value.toLowerCase().split(/\s+/).filter(Boolean), justOn = only.getAttribute('aria-pressed') === 'true';
    return D.students.filter(function (s) {
      return (!cls.value || String(s.cls) === cls.value) && (!justOn || on[s.id]) && words.every(function (w) { return s.text.indexOf(w) >= 0; });
    });
  }
  function el(tag, cl, text) { var e = document.createElement(tag); if (cl) e.className = cl; if (text !== undefined) e.textContent = text; return e; }
  function count() {
    var n = Object.keys(on).length;
    $id('pickCount').textContent = n === 0 ? 'Nobody ticked' : n + (n === 1 ? ' student ticked' : ' students ticked');
    form.elements.students.value = Object.keys(on).join(',');
    $id('pickNone').disabled = !n;
    fees();
  }
  function draw() {
    var found = shown(), justOn = only.getAttribute('aria-pressed') === 'true';
    list.textContent = '';
    only.textContent = justOn ? 'Show everyone' : 'Show only ticked';
    $id('pickAll').textContent = 'Tick all shown (' + found.length.toLocaleString('en') + ')';
    $id('pickAll').disabled = !found.length;
    found.slice(0, MOST).forEach(function (s) {
      var li = el('li'), box = el('div', 'custom-control custom-checkbox row-main'), i = el('input', 'custom-control-input'), l = el('label', 'custom-control-label');
      i.type = 'checkbox'; i.id = 's' + s.id; i.value = s.id; i.checked = !!on[s.id]; l.htmlFor = i.id;
      l.appendChild(el('strong', '', s.name));
      l.appendChild(el('small', '', [className[s.cls] || 'No class', s.no].filter(Boolean).join(' · ')));
      box.appendChild(i); box.appendChild(l); li.appendChild(box); list.appendChild(li);
    });
    if (!found.length || found.length > MOST) {
      var note = el('li');
      note.appendChild(el('span', 'row-main text-muted', !found.length ? (justOn ? 'Nobody is ticked here yet.' : 'No student matches.') : (found.length - MOST).toLocaleString('en') + ' more. Choose a class or type a name to see them.'));
      list.appendChild(note);
    }
    count();
  }
  // Only the fees of the ticked children's classes can be chosen.
  function fees() {
    var classes = {}, sel = $id('fee'), t = Number($id('term').value) - 1, amounts = {};
    D.students.forEach(function (s) { if (on[s.id]) classes[s.cls] = true; });
    var ids = Object.keys(classes);
    [].slice.call(sel.options).forEach(function (o) {
      if (!o.value) return;
      var has = !ids.length || ids.some(function (c) { return D.fees[o.dataset.key] && D.fees[o.dataset.key][c]; });
      o.hidden = o.disabled = !has;
      if (!has && o.selected) sel.value = '';
    });
    var now = sel.options[sel.selectedIndex], hint = 'Each child is charged the amount of their own class.';
    if (now && now.value && ids.length) {
      var missing = ids.filter(function (c) { var f = D.fees[now.dataset.key][c]; if (f) amounts[f[t]] = true; return !f; });
      var a = Object.keys(amounts).map(Number);
      if (a.length === 1) hint = naira(a[0]) + ' for each child in this term.';
      if (missing.length) hint += ' Not set for ' + missing.map(function (c) { return className[c] || 'no class'; }).join(', ') + '.';
    }
    $id('feeHint').textContent = hint;
  }
  function kind() {
    var item = $id('kindItem').checked;
    $id('feePart').hidden = item;
    $id('itemPart').hidden = !item;
  }
  list.addEventListener('change', function (e) { if (e.target.checked) on[e.target.value] = true; else delete on[e.target.value]; count(); });
  $id('pickAll').addEventListener('click', function () { shown().forEach(function (s) { on[s.id] = true; }); draw(); });
  $id('pickNone').addEventListener('click', function () { on = {}; only.setAttribute('aria-pressed', 'false'); draw(); });
  only.addEventListener('click', function () { only.setAttribute('aria-pressed', only.getAttribute('aria-pressed') === 'true' ? 'false' : 'true'); draw(); });
  cls.addEventListener('change', function () { only.setAttribute('aria-pressed', 'false'); draw(); });
  search.addEventListener('input', function () { if (search.value) only.setAttribute('aria-pressed', 'false'); draw(); });
  search.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  $id('fee').addEventListener('change', fees); $id('term').addEventListener('change', fees);
  $id('kindFee').addEventListener('change', kind); $id('kindItem').addEventListener('change', kind);
  form.addEventListener('submit', function (e) {
    var item = $id('kindItem').checked, wrong = '';
    if (!Object.keys(on).length) wrong = 'Tick at least one student.';
    else if (!item && !$id('fee').value) wrong = 'Choose a fee, or type a one-off item.';
    else if (item && !$id('item').value.trim()) wrong = 'Say what it is for, e.g. Excursion.';
    else if (item && !(parseFloat($id('amount').value.replace(/[,₦\s]/g, '')) > 0)) wrong = 'Enter the amount for each student, e.g. 5,000.';
    if (wrong) { e.preventDefault(); rindaToast(wrong, 'bad'); }
  });
  window.addEventListener('pageshow', kind);
  kind(); draw();
})();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
