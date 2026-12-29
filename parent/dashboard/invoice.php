<?php require('../settings.php');
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/service-plans.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../includes/children.php';

// Opened from Home or the list of children (GET child, or POST student_id) or from a fee notice in the bell (GET notice).
$student_id = 0;
$noticeInvoice = 0;
if (isset($_POST['student_id'])) {
  $student_id = (int) $_POST['student_id'];
} elseif (isset($_GET['notice'])) {
  try {
    fee_ledger_ensure($pdo);
    $st = $pdo->prepare('SELECT student_id, invoice_id, kind FROM parent_fee_notices WHERE id = ? AND parent_id = ?');
    $st->execute([(int) $_GET['notice'], (int) $user_id]);
    if ($nt = $st->fetch(PDO::FETCH_ASSOC)) {
      // A notice about a school service or a shop order opens that page instead.
      $opens = ['breakfast' => 'breakfast.php', 'lunch' => 'lunch.php', 'shuttle' => 'shuttle.php', 'iep' => 'iep.php',
        'shadow' => 'shadow.php', 'order' => 'orders.php'][$nt['kind']] ?? '';
      if ($opens !== '') {
        $pdo->prepare('UPDATE parent_fee_notices SET read_at = NOW() WHERE id = ? AND parent_id = ? AND read_at IS NULL')
          ->execute([(int) $_GET['notice'], (int) $user_id]);
        unset($_SESSION['parent_notif_cache']);
        header('Location: ' . $opens);
        exit();
      }
      if ($nt['kind'] === 'hostel') { // told in full in the bell: the child's page is the closest one
        $st = $pdo->prepare('SELECT admission_no FROM students WHERE id = ?');
        $st->execute([(int) $nt['student_id']]);
        $pdo->prepare('UPDATE parent_fee_notices SET read_at = NOW() WHERE id = ? AND parent_id = ? AND read_at IS NULL')
          ->execute([(int) $_GET['notice'], (int) $user_id]);
        unset($_SESSION['parent_notif_cache']);
        header('Location: student.php?admission_no=' . rawurlencode((string) $st->fetchColumn()));
        exit();
      }
      $student_id = (int) $nt['student_id'];
      $noticeInvoice = (int) $nt['invoice_id'];
    }
  } catch (Throwable $e) {
  }
} elseif (is_scalar($_GET['child'] ?? null)) {
  $student_id = (int) $_GET['child'];
}
// Only this parent's own children (same rule as the list on invoices.php).
$st = $pdo->prepare("SELECT CONCAT(s.firstName, ' ', s.lastName) FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id
  WHERE ps.parent_id = ? AND ps.student_id = ? AND ps.status = 1 AND s.status = 1 LIMIT 1");
$st->execute([(int) $user_id, $student_id]);
$name = $st->fetchColumn();
if ($student_id <= 0 || $name === false) {
  if (isset($_GET['notice'])) { // about a child who left or was taken off the account: it would stay in the bell for good
    try {
      $pdo->prepare('UPDATE parent_fee_notices SET read_at = NOW() WHERE id = ? AND parent_id = ? AND read_at IS NULL')->execute([(int) $_GET['notice'], (int) $user_id]);
      unset($_SESSION['parent_notif_cache']);
    } catch (Throwable $e) {
    }
  }
  header('Location: invoices.php');
  exit();
}
$childName = (string) $name;
$name = htmlspecialchars($childName, ENT_QUOTES, 'UTF-8');
// Seeing this child's invoices clears their fee notices from the bell.
try {
  fee_ledger_ensure($pdo);
  $pdo->prepare("UPDATE parent_fee_notices SET read_at = NOW() WHERE parent_id = ? AND student_id = ? AND read_at IS NULL
      AND kind NOT IN ('breakfast', 'lunch', 'shuttle', 'iep', 'shadow', 'order', 'hostel')")
    ->execute([(int) $user_id, $student_id]);
  unset($_SESSION['parent_notif_cache']);
} catch (Throwable $e) {
}
try {
  $sql = "SELECT
  s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, i.id AS invoice_id, i.paid_amount,
  c.class, 
  i.invoice_ref, 
  i.type, 
  i.amount, 
  i.validity, 
  i.session, 
  i.term AS term_no,
  i.status,
  CASE WHEN i.term = 1 THEN 'First Term' 
  WHEN i.term = 2 THEN 'Second Term' 
  WHEN i.term = 3 THEN 'Third Term' 
  ELSE '' END AS term, 
  p.student_id 
  FROM students s  
  INNER JOIN  fees_invoices i ON i.student_id = s.id 
  LEFT JOIN classes c ON i.class_id =  c.id
  INNER JOIN (SELECT DISTINCT parent_id, student_id, status FROM parent_student) p ON p.student_id = s.id 
  WHERE s.status = 1 AND " . fee_invoice_shown_sql($pdo) . " AND p.status = 1 AND p.parent_id = :user AND s.id = :student_id ORDER BY i.session DESC, i.term ASC, i.id ASC";

  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(':user', $user_id);
  $stmt->bindParam(':student_id', $student_id);
  $stmt->execute();
  $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  // The details go to the server log, not to the page.
  error_log('parent invoice: ' . $e->getMessage());
  http_response_code(500);
  echo 'This information could not be loaded. Please try again later.';
  die();
}

// Paid and balance of each invoice. Same rule as the school's own list: a settled invoice owes nothing.
// What was paid in earlier years goes in a closed block of its own, so that a receipt can still be printed.
$owing = $later = 0.0; // $later: the part of it all that is for terms that have not begun
// The day of the last payment that still counts, of each invoice. Not known for what was paid before payments were kept.
$paidOn = [];
if ($invoices) {
  try {
    $paidOn = $pdo->query('SELECT invoice_id, MAX(paid_on) FROM fee_payments WHERE voided_at IS NULL AND invoice_id IN (' . implode(',', array_map('intval', array_column($invoices, 'invoice_id'))) . ') GROUP BY invoice_id')
      ->fetchAll(PDO::FETCH_KEY_PAIR);
  } catch (Throwable $e) { // no payment was ever recorded here
  }
}
$now = $before = [];
foreach ($invoices as $invoice) {
  $invoice['paid'] = fee_invoice_paid($invoice);
  $invoice['balance'] = fee_invoice_owed($invoice);
  $owing += $invoice['balance'];
  $later += parent_fee_later(['term' => $invoice['term_no']] + $invoice, (string) $curr_session, (int) $term) ? $invoice['balance'] : 0;
  $invoice['paid_on'] = !empty($paidOn[$invoice['invoice_id']]) ? date('j M Y', strtotime((string) $paidOn[$invoice['invoice_id']])) : '';
  if ($invoice['balance'] <= 0 && strcmp((string) $invoice['session'], (string) $curr_session) < 0) {
    $before[] = $invoice;
  } else {
    $now[] = $invoice;
  }
}
// School services are charged outside the invoices: this year's unpaid ones are listed and added.
$svcOpen = array_filter(service_charges($pdo, ['students' => [$student_id], 'session' => (string) $curr_session]), fn($c) => $c['owed'] > 0);
$svcOwing = array_sum(array_column($svcOpen, 'owed'));
$toPay = $owing + $svcOwing;
foreach ($svcOpen as $c) {
  $later += parent_fee_later($c, (string) $curr_session, (int) $term) ? $c['owed'] : 0;
}

// A parent with one child comes here straight from the menu, so Back leads Home.
$st = $pdo->prepare('SELECT COUNT(DISTINCT s.id) FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id WHERE ps.parent_id = ? AND ps.status = 1 AND s.status = 1');
$st->execute([(int) $user_id]);
$back = (int) $st->fetchColumn() > 1 ? 'dashboard/invoices.php' : 'dashboard/index.php';
$hv = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// One line of the payment details; the ones a parent has to type at the bank can be copied.
$payRow = fn($label, $value, $copy = false) => trim((string) $value) === '' ? '' : '<li><span class="row-main"><small>' . $hv($label) . '</small><strong>' . $hv($value) . '</strong></span>'
  . ($copy ? '<button type="button" class="btn btn-sm btn-outline-primary" data-copy="' . $hv($value) . '" aria-label="Copy ' . $hv(strtolower($label)) . '"><i class="fe fe-copy" aria-hidden="true"></i><span>Copy</span></button>' : '') . '</li>';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Fees for <?= $name ?> | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['back' => $back]); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">Fees for <?= $name ?></h1>
          <p>What is left to pay, how to pay, and every invoice with its receipt.</p>
        </div></div>

        <div class="<?= $svcOpen ? 'grid-2 is-wide' : 'mb-4' ?>">
          <section class="block">
            <div class="block-head"><div>
              <span class="stat-label"><?= $later > 0 ? 'Due now' : 'To pay' ?></span>
              <strong class="stat-value">₦<?= number_format($toPay - $later, 2) ?></strong>
              <?php if ($later > 0): ?><span class="stat-meta" id="laterTerms">Later terms: <strong>₦<?= number_format($later, 2) ?></strong> · All together ₦<?= number_format($toPay, 2) ?></span><?php endif; ?>
              <?php if ($toPay <= 0): ?><span class="stat-meta">Everything is paid. Thank you.</span>
              <?php elseif ($svcOwing > 0 && $later <= 0): ?><span class="stat-meta">Fee invoices ₦<?= number_format($owing, 2) ?> · School services ₦<?= number_format($svcOwing, 2) ?></span><?php endif; ?>
            </div></div>
            <?php if ($toPay > 0): ?>
              <?php if (!empty($SCH['bank_set'])): ?>
                <ul class="rows">
                  <?= $payRow('Bank', $SCH['bank_name']) ?>
                  <?= $payRow('Account name', $SCH['bank_account_name']) ?>
                  <?= $payRow('Account number', $SCH['bank_account_number'], true) ?>
                  <?= $payRow('Payment reference', $childName, true) ?>
                </ul>
              <?php else: ?>
                <div class="block-body"><p class="mb-0">Pay to <?= $hv($SCH['bank_sentence']) ?>. Use your child's name as the payment reference.</p></div>
              <?php endif; ?>
              <div class="block-body pt-3">
                <p>After paying, send the school a photo of the slip. Your receipt will be here once the school has recorded it.</p>
                <a class="btn btn-primary btn-block" href="i-have-paid.php?child=<?= (int) $student_id ?>">I have paid: send the slip</a>
                <?php if (trim((string) ($SCH['address'] ?? '')) !== ''): ?>
                  <p class="small text-muted mt-3 mb-0"><?= $hv($SCH['name'] . ', ' . $SCH['address']) ?></p>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </section>

          <?php if ($svcOpen): ?>
            <section class="block">
              <header class="block-head"><h2>School services to pay</h2></header>
              <div class="rows">
                <?php foreach ($svcOpen as $c): ?>
                  <a href="<?= $c['kind'] ?>.php">
                    <span class="row-main"><strong><?= $hv($c['service']) ?></strong>
                      <small><?= $hv(implode(' · ', array_filter([$c['plan'], [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$c['term']] ?? '', $c['session']]))) ?></small></span>
                    <span class="row-end"><strong>₦<?= number_format($c['owed'], 2) ?></strong></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endif; ?>
        </div>

        <h2 class="h5 mb-3">Invoices</h2>
        <?php if (!$now): ?>
          <section class="block"><?= ui_empty($before ? 'No invoices this year yet' : 'No invoices yet', 'Invoices from the school for this child will show here.', 'file-text') ?></section>
        <?php endif; ?>
        <?php foreach (array_filter(['dataTable-1' => $now, 'earlierYears' => $before]) as $tableId => $list): $old = $tableId === 'earlierYears'; ?>
        <div class="card shadow<?= $old ? ' mt-4' : '' ?>">
          <div class="card-body<?= $old ? ' py-2' : '' ?>">
                    <?php if ($old): ?>
                    <details class="fold border-0"<?= in_array($noticeInvoice, array_map('intval', array_column($before, 'invoice_id')), true) ? ' open' : '' ?>>
                      <summary><span class="row-main">Earlier academic years, all paid</span><span class="row-end"><?= count($before) ?> <?= count($before) === 1 ? 'invoice' : 'invoices' ?></span></summary>
                    <?php endif; ?>
                    <div class="table-responsive">
                    <table class="table datatables sum-wrap" id="<?= $tableId ?>" data-title="Type" data-sum="Term,Balance,Status">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Term</th>
                          <th>Class</th>
                          <th>Type</th>
                          <th>Amount</th>
                          <th>Paid</th>
                          <th>Balance</th>
                          <th>Status</th>
                          <th>Receipt</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        foreach ($list as $index => $invoice) :
                          // A paid one says on the phone, before it is opened, what was paid and when; an open one what is left and its status.
                          $done = $invoice['balance'] <= 0 && $invoice['paid'] > 0;
                          $says = $done ? '₦' . number_format($invoice['paid'], fmod($invoice['paid'], 1) ? 2 : 0) . ' paid' : ''; ?>
                          <tr id="inv-<?= (int) $invoice['invoice_id'] ?>"<?= (int) $invoice['invoice_id'] === $noticeInvoice ? ' class="table-warning"' : '' ?>>
                            <td>
                              <?= $index + 1 ?>
                            </td>

                            <td>
                              <?= htmlspecialchars((string) $invoice['term'], ENT_QUOTES, 'UTF-8') ?>
                              <small class="d-block text-muted"><?= htmlspecialchars((string) $invoice['session'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['type'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              ₦<?= number_format((float) $invoice['amount'], 2) ?>
                            </td>
                            <td>₦<?= number_format($invoice['paid'], 2) ?><?php if ($invoice['paid_on'] !== ''): ?><small class="d-block text-muted"><?= $invoice['paid_on'] ?></small><?php endif; ?></td>
                            <td class="<?= $invoice['balance'] > 0 ? 'text-danger' : 'text-success' ?>"<?= $done ? ' data-says="' . $says . '"' : '' ?>>₦<?= number_format($invoice['balance'], 2) ?></td>

                            <td<?= $done ? ' data-says="' . str_replace(' ', "\u{a0}", $invoice['paid_on']) . '"' : '' ?>>
                              <?= htmlspecialchars((string) $invoice['status']) ?>
                            </td>
                            <td>
                              <?php if ((float) $invoice['paid_amount'] > 0 || $invoice['status'] === 'Paid'): ?>
                                <a class="btn btn-sm btn-outline-primary" href="receipt.php?id=<?= (int) $invoice['invoice_id'] ?>" target="_blank" rel="noopener"><span class="fe fe-printer mr-1"></span>Receipt</a>
                              <?php else: ?>
                                <span class="text-muted">&mdash;</span>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>
                    </div>
                    <?php if ($old): ?></details><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php require_once __DIR__ . '/../../includes/family-receipt.php'; ?>
        <div class="mt-4"><?= family_receipt_list($pdo, (int) $user_id, $student_id) ?></div>
      </div> <!-- .container-fluid -->


      <!-- Notifications modal -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>



    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    // Every invoice on one page, so that what is seen adds up to the total. The search box only helps in a long list.
    if (document.getElementById('dataTable-1')) $('#dataTable-1').DataTable({ autoWidth: true, paging: false, info: false, searching: <?= count($now) > 12 ? 'true' : 'false' ?> });

    // Copy the account number. On an address without https the browser has no clipboard, so the text is selected and copied.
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
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>