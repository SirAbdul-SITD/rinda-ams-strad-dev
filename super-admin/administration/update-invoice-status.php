<?php require_once '../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';

// Opened from Student Invoices (POST invoice_id) or Islamiyyah Invoices (GET id, or an old ?ref= link).
$invoiceId = (int) ($_POST['invoice_id'] ?? $_GET['id'] ?? 0);
$back = (($_GET['from'] ?? '') === 'islamiyyah' || basename((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH)) === 'islamiyyah.php') ? 'islamiyyah.php' : 'invoices.php';
if ($invoiceId <= 0 && ($ref = trim((string) ($_POST['ref'] ?? $_GET['ref'] ?? ''))) !== '') {
  // A reference only identifies one invoice when no other invoice shares it.
  $st = $pdo->prepare('SELECT id FROM fees_invoices WHERE invoice_ref = ? LIMIT 2');
  $st->execute([$ref]);
  $ids = $st->fetchAll(PDO::FETCH_COLUMN);
  if (count($ids) === 1) {
    $invoiceId = (int) $ids[0];
  }
}
$inv = null;
if ($invoiceId > 0) {
  $st = $pdo->prepare("SELECT i.*, CONCAT(s.firstName, ' ', s.lastName) AS student, c.class
      FROM fees_invoices i LEFT JOIN students s ON s.id = i.student_id LEFT JOIN classes c ON c.id = i.class_id WHERE i.id = ?");
  $st->execute([$invoiceId]);
  $inv = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$inv) {
  $_SESSION['invoice_flash'] = ['type' => 'error', 'message' => 'That invoice could not be found. Use Change status on the invoice row.'];
  header('Location: invoices.php');
  exit;
}
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$invAmount = (float) $inv['amount'];
$invPaid = (float) ($inv['paid_amount'] ?? 0);
$hv = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$payments = fee_payments_for($pdo, (int) $inv['id']);
$charges = fee_charges_for($pdo, (int) $inv['id']);
$paymentsTotal = fee_payments_total($payments);
$earlierPaid = round($invPaid - $paymentsTotal, 2); // paid before history was kept, or corrected with Change status
$invBalance = max(0, round($invAmount - $invPaid, 2));
$selfUrl = 'update-invoice-status.php?id=' . (int) $inv['id'] . ($back === 'islamiyyah.php' ? '&from=islamiyyah' : '');

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Invoice - Administration | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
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
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Type something..." aria-label="Search">
      </form>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_dot_html($pdo ?? null); ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
              </p>
              <strong>
                <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <h1 class="page-title">Invoice payments &amp; adjustments</h1>
            <div class="card shadow-sm mb-3">
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4 mb-2"><small class="text-muted d-block">Student</small><strong><?= $hv($inv['student'] ?? '') ?></strong> <span class="text-muted"><?= $hv($inv['class'] ?? '') ?></span></div>
                  <div class="col-md-4 mb-2"><small class="text-muted d-block">Fee</small><strong><?= $hv($inv['type']) ?></strong>, <?= $hv($termNames[(int) $inv['term']] ?? '') ?> <?= $hv($inv['session']) ?></div>
                  <div class="col-md-4 mb-2"><small class="text-muted d-block">Reference</small><?= $hv($inv['invoice_ref']) ?></div>
                  <div class="col-md-3 col-6"><small class="text-muted d-block">Amount</small><strong>₦<?= number_format($invAmount, 2) ?></strong></div>
                  <div class="col-md-3 col-6"><small class="text-muted d-block">Paid so far</small><strong>₦<?= number_format($invPaid, 2) ?></strong></div>
                  <div class="col-md-3 col-6"><small class="text-muted d-block">Balance</small><strong class="<?= $invAmount - $invPaid > 0 ? 'text-danger' : 'text-success' ?>">₦<?= number_format(max(0, $invAmount - $invPaid), 2) ?></strong></div>
                  <div class="col-md-3 col-6"><small class="text-muted d-block">Current status</small><strong><?= $hv($inv['status']) ?></strong></div>
                </div>
                <?php if ($charges): ?>
                  <div class="mt-3 small" id="invCharges">
                    <strong>Original amount ₦<?= number_format(fee_original_amount($inv, $charges), 2) ?></strong>, then:
                    <ul class="mb-0 pl-3">
                      <?php foreach ($charges as $c): $amt = (float) $c['added_amount']; ?>
                        <li class="<?= $amt < 0 ? 'text-success' : '' ?>">
                          <?= $amt < 0 ? 'Discount −₦' . number_format(-$amt, 2) : 'Extra charge +₦' . number_format($amt, 2) ?>
                          on <?= $hv(date('j M Y', strtotime((string) $c['created_at']))) ?>
                          <?= $c['reason'] !== '' ? '(' . $hv($c['reason']) . ')' : '' ?> <span class="text-muted">by <?= $hv($c['added_by_name']) ?></span></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="row">
              <div class="col-lg-5 mb-3">
                <div class="card shadow-sm h-100">
                  <div class="card-header"><strong>Record a payment</strong></div>
                  <div class="card-body">
                    <?php if ($invBalance <= 0): ?>
                      <p class="text-success mb-0">This invoice is fully paid.</p>
                    <?php else: ?>
                      <form id="payForm" autocomplete="off">
                        <input type="hidden" name="action" value="record">
                        <input type="hidden" name="invoice_id" value="<?= (int) $inv['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= $hv($_SESSION['csrf_token'] ?? '') ?>">
                        <div class="form-row">
                          <div class="form-group col-sm-6">
                            <label for="payAmount">Amount received (₦)</label>
                            <input type="number" class="form-control" id="payAmount" name="amount" min="0.01" max="<?= $hv($invBalance) ?>" step="0.01" required placeholder="Balance ₦<?= number_format($invBalance, 2) ?>">
                          </div>
                          <div class="form-group col-sm-6">
                            <label for="payDate">Date paid</label>
                            <input type="date" class="form-control" id="payDate" name="paid_on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                          </div>
                          <div class="form-group col-sm-6">
                            <label for="payMethod">How it was paid</label>
                            <select class="form-control" id="payMethod" name="method" required>
                              <?php foreach (fee_payment_methods() as $m): ?><option><?= $hv($m) ?></option><?php endforeach; ?>
                            </select>
                          </div>
                          <div class="form-group col-sm-6">
                            <label for="payRef">Teller / transaction no. <span class="text-muted">(optional)</span></label>
                            <input type="text" class="form-control" id="payRef" name="reference" maxlength="100">
                          </div>
                          <div class="form-group col-12">
                            <label for="payNote">Note <span class="text-muted">(optional)</span></label>
                            <input type="text" class="form-control" id="payNote" name="note" maxlength="255">
                          </div>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                          <input type="checkbox" class="custom-control-input" id="payNotify" name="notify" value="1" checked>
                          <label class="custom-control-label" for="payNotify">Email the parents a payment confirmation</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Record payment</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="col-lg-7 mb-3">
                <div class="card shadow-sm h-100">
                  <div class="card-header"><strong>Payment history</strong></div>
                  <div class="card-body p-0">
                    <table class="table table-sm mb-0" id="payHistory">
                      <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Details</th><th></th></tr></thead>
                      <tbody>
                        <?php if ($earlierPaid > 0.004): ?>
                          <tr class="text-muted"><td>Earlier</td><td>₦<?= number_format($earlierPaid, 2) ?></td><td colspan="3">Paid before payment history was kept</td></tr>
                        <?php endif; ?>
                        <?php foreach ($payments as $p): $void = !empty($p['voided_at']); ?>
                          <tr class="<?= $void ? 'text-muted' : '' ?>" data-payment="<?= (int) $p['id'] ?>">
                            <td><?= $hv(date('j M Y', strtotime((string) $p['paid_on']))) ?></td>
                            <td><?= $void ? '<s>' : '' ?>₦<?= number_format((float) $p['amount'], 2) ?><?= $void ? '</s>' : '' ?></td>
                            <td><?= $hv($p['method'] !== '' ? $p['method'] : '-') ?></td>
                            <td class="small">
                              <?= $p['reference'] !== '' ? 'Ref ' . $hv($p['reference']) . '<br>' : '' ?>
                              <?= $p['note'] !== '' ? $hv($p['note']) . '<br>' : '' ?>
                              <span class="text-muted">by <?= $hv($p['recorded_by_name']) ?></span>
                              <?php if ($void): ?><br><span class="text-danger">Voided by <?= $hv($p['voided_by_name']) ?>: <?= $hv($p['void_reason']) ?></span><?php endif; ?>
                            </td>
                            <td class="text-right"><?php if (!$void): ?><button type="button" class="btn btn-sm btn-outline-danger text-nowrap pay-void" data-id="<?= (int) $p['id'] ?>" data-amount="₦<?= number_format((float) $p['amount'], 2) ?>" data-date="<?= $hv(date('j M Y', strtotime((string) $p['paid_on']))) ?>"
                              title="Entered by mistake? Cancel this payment. The invoice balance goes back up and the entry stays in the history, marked void." data-toggle="tooltip"><span class="fe fe-x-circle fe-12 mr-1"></span>Cancel payment</button><?php endif; ?></td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (!$payments && $earlierPaid <= 0.004): ?>
                          <tr><td colspan="5" class="text-muted">No payments recorded yet.</td></tr>
                        <?php endif; ?>
                        <?php if ($earlierPaid < -0.004): ?>
                          <tr class="text-muted"><td colspan="5">The paid amount was later corrected to ₦<?= number_format($invPaid, 2) ?> with Change status.</td></tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-lg-6 mb-3">
                <div class="card shadow-sm h-100">
                  <div class="card-header"><strong><span class="fe fe-percent fe-14 mr-1 text-success"></span>Give a discount</strong></div>
                  <div class="card-body">
                    <p class="small text-muted">Lowers what is owed on this invoice, e.g. a sibling or staff-child discount approved by the school. Once the rest is paid the invoice shows <em>Paid (Discounted)</em>.</p>
                    <?php if ($invBalance <= 0): ?>
                      <p class="mb-0 text-muted">Nothing is left to pay on this invoice, so there is nothing to discount.</p>
                    <?php else: ?>
                      <form class="adjust-form" data-action="discount" autocomplete="off">
                        <div class="form-row">
                          <div class="form-group col-sm-5">
                            <label for="discAmount">Discount (₦)</label>
                            <input type="number" class="form-control" id="discAmount" name="amount" min="0.01" max="<?= $hv($invBalance) ?>" step="0.01" required placeholder="Up to ₦<?= number_format($invBalance, 2) ?>">
                            <button type="button" class="btn btn-link btn-sm p-0 mt-1 disc-all" data-balance="<?= $hv($invBalance) ?>">Waive the whole balance</button>
                          </div>
                          <div class="form-group col-sm-7">
                            <label for="discReason">Reason</label>
                            <input type="text" class="form-control" id="discReason" name="reason" maxlength="255" required placeholder="e.g. Sibling discount, approved by the head">
                          </div>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                          <input type="checkbox" class="custom-control-input" id="discNotify" name="notify" value="1" checked>
                          <label class="custom-control-label" for="discNotify">Email the parents about the discount</label>
                        </div>
                        <button type="submit" class="btn btn-outline-success w-100">Apply discount</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="col-lg-6 mb-3">
                <div class="card shadow-sm h-100">
                  <div class="card-header"><strong><span class="fe fe-plus-circle fe-14 mr-1 text-warning"></span>Add an extra charge</strong></div>
                  <div class="card-body">
                    <p class="small text-muted">Raises what is owed, e.g. an approved fee increase or a missed item. If the invoice was already paid it shows <em>Additional Payment Required</em> until the extra is paid.</p>
                    <form class="adjust-form" data-action="charge" autocomplete="off">
                      <div class="form-row">
                        <div class="form-group col-sm-5">
                          <label for="chargeAmount">Extra amount (₦)</label>
                          <input type="number" class="form-control" id="chargeAmount" name="amount" min="0.01" step="0.01" required>
                        </div>
                        <div class="form-group col-sm-7">
                          <label for="chargeReason">What it is for</label>
                          <input type="text" class="form-control" id="chargeReason" name="reason" maxlength="255" required placeholder="e.g. Fee increase approved by the board">
                        </div>
                      </div>
                      <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="chargeNotify" name="notify" value="1" checked>
                        <label class="custom-control-label" for="chargeNotify">Email the parents about the new balance</label>
                      </div>
                      <button type="submit" class="btn btn-outline-warning w-100">Add extra charge</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
            <p class="small text-muted mb-2">The original amount and every discount or extra charge are kept in the list at the top of this page.</p>

            <a class="small" data-toggle="collapse" href="#manualStatus" role="button" aria-expanded="false" aria-controls="manualStatus">Correct the status by hand (rarely needed)</a>
            <div class="collapse" id="manualStatus">
              <form class="needs-validation change_status card card-body shadow-sm mt-2">
                <p class="small text-muted">Only for fixing an old record, for example an invoice marked paid before payments were recorded here. For money received, use <em>Record a payment</em>; for a mistake, use <em>Cancel payment</em> in the history.</p>
                <div class="form-row">
                  <div class="form-group col-sm-6">
                    <label for="status">Set status to</label>
                    <select id="status" class="form-control" required name="status">
                      <option value=''>Choose…</option>
                      <option value='Unpaid'>Unpaid (nothing paid)</option>
                      <option value='Part Payment'>Part Payment (enter the total paid)</option>
                      <option value='Paid'>Paid in full</option>
                    </select>
                  </div>
                  <div class="form-group col-sm-6" id="paid-amount-row" style="display: none;">
                    <label for="paid-amount">Total paid so far (₦)</label>
                    <input type="number" id="paid-amount" class="form-control" name="paid_amount" min="0" step="0.01"
                      value="<?= $invPaid > 0 ? $hv(round($invPaid, 2)) : '' ?>">
                  </div>
                </div>
                <script>
                  document.getElementById('status').addEventListener('change', function () {
                    document.getElementById('paid-amount-row').style.display = this.value === 'Part Payment' ? 'block' : 'none';
                  });
                </script>
                <div class="custom-control custom-checkbox mb-3">
                  <input type="checkbox" class="custom-control-input" id="statusNotify" name="notify" value="1">
                  <label class="custom-control-label" for="statusNotify">Email the parents about the new status</label>
                </div>
                <input type="hidden" value="<?= (int) $inv['id'] ?>" name="invoice_id">
                <input type="hidden" value="<?= $hv($_SESSION['csrf_token'] ?? '') ?>" name="csrf_token">
                <div><button type="submit" class="btn btn-secondary">Save correction</button></div>
              </form>
            </div>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->



      <div class="modal fade" id="voidModal" tabindex="-1" role="dialog" aria-labelledby="voidModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <form class="modal-content" id="voidForm" autocomplete="off">
            <div class="modal-header">
              <h5 class="modal-title" id="voidModalLabel">Cancel this payment?</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
              <p class="mb-2">You are cancelling the payment of <strong id="voidWhat"></strong>.</p>
              <ul class="small text-muted pl-3 mb-3">
                <li>Use this only when a payment was recorded by mistake (wrong amount, wrong invoice, entered twice).</li>
                <li>The invoice's paid amount goes down by this amount and its status is updated.</li>
                <li>Nothing is deleted: the payment stays in the history, marked void, with your name and reason.</li>
              </ul>
              <input type="hidden" name="payment_id" id="voidId">
              <div class="form-group mb-0">
                <label for="voidReason">Reason</label>
                <textarea class="form-control" id="voidReason" name="reason" rows="2" maxlength="255" required placeholder="e.g. Entered twice by mistake"></textarea>
              </div>
              <div class="custom-control custom-checkbox mt-3">
                <input type="checkbox" class="custom-control-input" id="voidNotify" value="1" checked>
                <label class="custom-control-label" for="voidNotify">Email the parents that this payment was cancelled, with the reason</label>
              </div>
              <p class="small text-muted mb-0 mt-2">Parents also see it in the notifications on their portal.</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Keep payment</button>
              <button type="submit" class="btn btn-danger" id="voidSubmit">Yes, cancel this payment</button>
            </div>
          </form>
        </div>
      </div>
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>

  <script>
    //Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 5000);
    }

    // Record / void a payment, then reload this invoice to show the history.
    $('#payForm').on('submit', function (e) {
      e.preventDefault();
      var btn = $(this).find('button[type=submit]').prop('disabled', true);
      $.post('fee-payment.php', $(this).serialize(), null, 'json').done(function (r) {
        displayPopup(r.message, r.success);
        if (r.success) { setTimeout(function () { location.href = <?= json_encode($selfUrl) ?>; }, 1200); } else { btn.prop('disabled', false); }
      }).fail(function () { displayPopup('Could not save the payment. Try again.', false); btn.prop('disabled', false); });
    });
    $('.pay-void').tooltip({ placement: 'left', boundary: 'window' });
    $('.disc-all').on('click', function () { $('#discAmount').val($(this).data('balance')); $('#discReason').trigger('focus'); });
    $('.adjust-form').on('submit', function (e) {
      e.preventDefault();
      var f = $(this), btn = f.find('button[type=submit]').prop('disabled', true);
      var data = f.serialize() + '&action=' + f.data('action') + '&invoice_id=<?= (int) $inv['id'] ?>&csrf_token=' + encodeURIComponent(<?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?>);
      $.post('fee-payment.php', data, null, 'json').done(function (r) {
        displayPopup(r.message, r.success);
        if (r.success) { setTimeout(function () { location.href = <?= json_encode($selfUrl) ?>; }, 1200); } else { btn.prop('disabled', false); }
      }).fail(function () { displayPopup('Could not save. Try again.', false); btn.prop('disabled', false); });
    });
    $(document).on('click', '.pay-void', function () {
      $(this).tooltip('hide');
      var b = $(this);
      $('#voidId').val(b.data('id'));
      $('#voidWhat').text(b.data('amount') + ' paid on ' + b.data('date'));
      $('#voidReason').val('');
      $('#voidModal').modal('show');
    });
    $('#voidModal').on('shown.bs.modal', function () { $('#voidReason').trigger('focus'); });
    $('#voidForm').on('submit', function (e) {
      e.preventDefault();
      var reason = $.trim($('#voidReason').val());
      if (!reason) { $('#voidReason').trigger('focus'); return; }
      var btn = $('#voidSubmit').prop('disabled', true);
      $.post('fee-payment.php', { action: 'void', payment_id: $('#voidId').val(), reason: reason, notify: $('#voidNotify').is(':checked') ? 1 : '', csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?> }, null, 'json').done(function (r) {
        $('#voidModal').modal('hide');
        displayPopup(r.message, r.success);
        if (r.success) { setTimeout(function () { location.href = <?= json_encode($selfUrl) ?>; }, 1200); } else { btn.prop('disabled', false); }
      }).fail(function () { displayPopup('Could not void the payment. Try again.', false); btn.prop('disabled', false); });
    });

    // Assign Class Teacher js
    document.querySelectorAll(".change_status").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        $.ajax({
          type: 'POST',
          url: 'change_invoice_status.php',
          data: $(this).serialize(),
          dataType: 'json',
          success: function (response) {
            $('#eventModal').modal('hide');
            if (response.success) {
              displayPopup(response.message, true);
              // Refresh the page after 2 seconds
              setTimeout(function () {
                location.href = <?= json_encode($selfUrl) ?>;
              }, 2000);
            } else {
              displayPopup(response.message || 'Could not update the invoice.', false);
            }
          },
          error: function (error, xhr) {
            console.log(error, xhr);
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });
      });
    });
  </script>
</body>

</html>