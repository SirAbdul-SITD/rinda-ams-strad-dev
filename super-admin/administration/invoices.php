<?php
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../../includes/invoice-cancel.php';
$activePage = 'invoices';


function e($v): string
{
  return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

/**
 * Ensure we have sessions list.
 * Preferred: loaded in settings.php as $sessions from your sessions table.
 * Fallback: load from DB here.
 */
if (!isset($sessions) || !is_array($sessions)) {
  $sessions = [];
}
// Older years can have invoices without a row in the sessions table, so the
// year list also includes every year that already has invoices (read only).
$invoiceYears = [];
try {
  $invoiceYears = $pdo->query("SELECT session FROM fees_invoices WHERE session <> '' GROUP BY session ORDER BY session DESC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Throwable $e) {
  error_log("Invoices: failed to load invoice years: " . $e->getMessage());
}
$sessions = array_values(array_unique(array_merge(array_map('strval', $sessions), array_map('strval', $invoiceYears))));
rsort($sessions);

// --------------------------
// Handle filter submission
// --------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['session']) || isset($_POST['term']))) {
  $sess = trim((string) ($_POST['session'] ?? ''));
  $term = (int) ($_POST['term'] ?? 4);

  // Validate session
  if ($sess !== '' && in_array($sess, $sessions, true)) {
    $_SESSION['invoice_session'] = $sess;
  } else {
    // fallback to current system session from general_settings
    $_SESSION['invoice_session'] = $curr_session ?? '';
  }

  // Validate term: 1..3 or 4(full year)
  if (!in_array($term, [1, 2, 3, 4], true))
    $term = 4;
  $_SESSION['invoice_term'] = $term;
  $_SESSION['invoice_who'] = isset(fee_who_options()[$_POST['who'] ?? '']) ? $_POST['who'] : 'all';

  header('Location: invoices.php' . (($_POST['show'] ?? '') === 'cancelled' ? '?show=cancelled' : '')); // avoid resubmission
  exit();
}

// Opened from the dashboard for one term (?session=2026/2027&term=1&who=left)
if (in_array($_GET['session'] ?? '', $sessions, true)) {
  $_SESSION['invoice_session'] = $_GET['session'];
}
if (in_array((int) ($_GET['term'] ?? 0), [1, 2, 3, 4], true)) {
  $_SESSION['invoice_term'] = (int) $_GET['term'];
}
if (is_string($_GET['who'] ?? null) && isset(fee_who_options()[$_GET['who']])) {
  $_SESSION['invoice_who'] = $_GET['who'];
}

// --------------------------
// Read current filter values
// --------------------------
$who = isset(fee_who_options()[$_SESSION['invoice_who'] ?? '']) ? $_SESSION['invoice_who'] : 'all';
$selectedSession = $_SESSION['invoice_session'] ?? ($curr_session ?? '');
$selectedTerm = (int) ($_SESSION['invoice_term'] ?? 4); // default full year

// Safety: if selectedSession not in sessions list, fallback to curr_session
if ($selectedSession !== '' && !in_array($selectedSession, $sessions, true)) {
  $selectedSession = $curr_session ?? '';
}

// The cancelled invoices are only listed when they are asked for, and never kept as the choice for next time.
$showCancelled = ($_GET['show'] ?? '') === 'cancelled';

// --------------------------
// Fetch invoices
// --------------------------
$params = [':session' => $selectedSession];

$sql = "
  SELECT
    s.id,
    CONCAT(s.firstName, ' ', s.lastName) AS full_name,
    s.status AS student_status,
    c.class,
    i.id AS invoice_id,
    i.invoice_ref,
    i.type,
    i.amount,
    i.paid_amount,
    i.validity,
    i.session,
    i.term,
    i.status,
    COALESCE(ps.parent_id, NULL) AS parent_id
  FROM students s
  INNER JOIN fees_invoices i ON i.student_id = s.id
  LEFT JOIN classes c ON i.class_id = c.id
  LEFT JOIN (
    SELECT l.student_id, MIN(l.parent_id) AS parent_id
    FROM parent_student l INNER JOIN parents p ON p.id = l.parent_id AND COALESCE(p.status, 1) = 1
    WHERE l.status = 1
    GROUP BY l.student_id
  ) ps ON ps.student_id = s.id
  WHERE " . fee_who_sql($who) . "
    AND " . ($showCancelled ? fee_invoice_cancelled_sql() : fee_invoice_shown_sql($pdo)) . "
    AND i.session = :session
";

if (in_array($selectedTerm, [1, 2, 3], true)) {
  $sql .= " AND i.term = :term ";
  $params[':term'] = $selectedTerm;
}

$sql .= " ORDER BY i.term ASC, full_name ASC ";

try {
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
  error_log("Invoices query error: " . $e->getMessage());
  $invoices = [];
}

$cancels = $showCancelled ? invoice_cancel_history($pdo, array_column($invoices, 'invoice_id')) : []; // what each one was before

// --------------------------
// Summaries
// --------------------------
$totalInvoices = 0;
$totalInvoicesPaid = 0;
$totalInvoicesUnpaid = 0;
$totalAmountPaid = 0.0;
$totalAmount = 0.0;

// Same rules as the Administration dashboard (includes/fee-totals.php).
$totalAmountUnpaid = 0.0;
foreach ($invoices as $k => $inv) {
  $totalInvoices++;
  $amt = (float) ($inv['amount'] ?? 0);
  $paid = fee_invoice_paid($inv);
  $invoices[$k]['paid_amount'] = $paid;
  $invoices[$k]['owed'] = fee_invoice_owed($inv);

  $totalAmount += $amt;
  $totalAmountPaid += $paid;

  if (fee_invoice_settled($inv)) {
    $totalInvoicesPaid++;
  } else {
    $totalInvoicesUnpaid++;
    $totalAmountUnpaid += $invoices[$k]['owed'];
  }
}

// School services are charged outside the invoices: shown under the totals, never mixed into them.
require_once __DIR__ . '/../../includes/service-plans.php';
$svcTotal = $svcOwed = 0.0;
foreach (service_charges($pdo, ['session' => (string) $selectedSession] + (in_array($selectedTerm, [1, 2, 3], true) ? ['term' => $selectedTerm] : []) + ['who' => $who]) as $c) {
  $svcTotal += $c['amount'];
  $svcOwed += $c['owed'];
}

$percentagePaid = $totalAmount > 0 ? ($totalAmountPaid / $totalAmount) * 100 : 0;
$percentageUnpaid = $totalAmount > 0 ? ($totalAmountUnpaid / $totalAmount) * 100 : 0;

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Student Invoices - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">

  <style>
    .card {
      border-radius: 8px;
    }

    .tick-box {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 44px;
      height: 44px;
      margin: -8px -12px;
      cursor: pointer;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php if (!empty($_SESSION['invoice_flash'])): $invoice_flash = $_SESSION['invoice_flash']; unset($_SESSION['invoice_flash']); ?>
          <div class="alert alert-<?= $invoice_flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mt-3" role="alert">
            <?= htmlspecialchars($invoice_flash['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
          </div>
        <?php endif; ?>
        <?php if (!$invoices && $invoiceYears && !in_array($selectedSession, $invoiceYears, true)): ?>
          <div class="alert alert-info mt-3">
            There are no invoices for <?= htmlspecialchars((string) $selectedSession, ENT_QUOTES, 'UTF-8') ?> yet.
            The latest year with invoices is <strong><?= htmlspecialchars((string) $invoiceYears[0], ENT_QUOTES, 'UTF-8') ?></strong>.
            Use <em>Filter</em> to change the academic year.
          </div>
        <?php endif; ?>
        <div class="row justify-content-center">
          <div class="col-12">

            <div class="row align-items-center my-3">
              <div class="col" style="min-width:14rem">
                <h3 class="page-title"><?= $showCancelled ? 'Cancelled Invoices' : 'Student Invoices' ?></h3>
                <div class="text-muted small">
                  Academic year: <strong><?= e($selectedSession) ?></strong>
                  • Term:
                  <strong>
                    <?= $selectedTerm === 4 ? 'Full Year' : e($termNames[$selectedTerm] ?? '') ?>
                  </strong>
                  • <strong id="whoShown"><?= e(fee_who_options()[$who]) ?></strong>
                </div>
              </div>
              <div class="col-auto">
                <?php if ($showCancelled): ?>
                <a class="btn btn-outline-primary mr-2" href="invoices.php"><span class="fe fe-arrow-left fe-16 mr-2"></span>Student invoices</a>
                <?php else: ?>
                <a class="btn btn-outline-primary mr-2" href="bill-students.php"><span class="fe fe-user-plus fe-16 mr-2"></span>Bill students</a>
                <a class="btn btn-outline-primary mr-2" href="family-payment.php"><span class="fe fe-users fe-16 mr-2"></span>Family payment</a>
                <a class="btn btn-outline-primary mr-2" href="debtors.php"><span class="fe fe-alert-circle fe-16 mr-2"></span>Debtors</a>
                <a class="btn btn-outline-primary mr-2" href="create-invoices.php?<?= e(http_build_query(['session' => $selectedSession, 'term' => in_array($selectedTerm, [1, 2, 3], true) ? $selectedTerm : 1])) ?>"><span class="fe fe-plus fe-16 mr-2"></span>Create invoices</a>
                <a class="btn btn-outline-success mr-2" href="../export.php?<?= e(http_build_query(['type' => 'invoices', 'session' => $selectedSession, 'term' => $selectedTerm, 'who' => $who])) ?>"><span class="fe fe-download fe-16 mr-2"></span>Export to Excel</a>
                <?php endif; ?>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#filterModal">
                  <span class="fe fe-filter fe-16 mr-2"></span>Filter
                </button>
              </div>
            </div>

            <?php if ($showCancelled): ?>
              <p class="text-muted">These invoices were made by mistake and cancelled. Nothing is charged or owed for them, and parents do not see them.</p>
              <?php if (!$invoices): ?><section class="block"><?= ui_empty('No cancelled invoices', 'No invoice of this period was cancelled.', 'file-text', '<a class="btn btn-primary" href="invoices.php">Student invoices</a>') ?></section><?php endif; ?>
            <?php else: ?>
            <div class="row align-items-center my-3">
              <div class="col-md-6 mb-3">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col">
                        <span class="badge badge-pill badge-success">
                          <?= number_format($percentagePaid, 2) ?>%
                        </span>
                        <p class="small text-muted mb-0">Total paid amount</p>
                        <p class="h2 mb-0">₦<?= number_format($totalAmountPaid, 2) ?></p>
                      </div>
                      <div class="col-auto">
                        <p class="small text-muted mb-0">Invoices Paid</p>
                        <p class="h2 mb-0"><?= number_format($totalInvoicesPaid) ?></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-6 mb-3">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col">
                        <span class="badge badge-pill badge-danger">
                          <?= number_format($percentageUnpaid, 2) ?>%
                        </span>
                        <p class="small text-muted mb-0">Total unpaid amount</p>
                        <p class="h2 mb-0">₦<?= number_format($totalAmountUnpaid, 2) ?></p>
                      </div>
                      <div class="col-auto">
                        <p class="small text-muted mb-0">Invoices Unpaid</p>
                        <p class="h2 mb-0"><?= number_format($totalInvoicesUnpaid) ?></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <?php if ($svcTotal > 0): ?>
              <p class="text-muted small mb-0">These totals are the invoices. School services (meals, shuttle, IEP, shadow teacher) for the same period:
                <strong>₦<?= number_format($svcTotal, 2) ?></strong> charged, <strong>₦<?= number_format($svcOwed, 2) ?></strong> still to be paid. The Administration dashboard adds both together.</p>
            <?php endif; ?>

            <?php endif; ?>

            <?php if ($showCancelled && $invoices): ?>
            <div class="card shadow my-4">
              <div class="card-body">
                <table class="table datatables" id="cancelledTable" data-title="Student" data-sum="Type,Was,Status">
                  <thead><tr><th>Student</th><th>Class</th><th>Type</th><th>Term</th><th>Was</th><th>Why</th><th>Cancelled</th><th>Status</th><th>Action</th></tr></thead>
                  <tbody>
                    <?php foreach ($invoices as $inv): $was = invoice_cancel_open($cancels[(int) $inv['invoice_id']] ?? []); ?>
                      <tr>
                        <td><?= e($inv['full_name']) ?><?= fee_left_badge($inv['student_status']) ?></td>
                        <td><?= e($inv['class'] ?? '') ?></td>
                        <td><?= e($inv['type']) ?></td>
                        <td><?= e($termNames[(int) $inv['term']] ?? '') ?></td>
                        <td data-order="<?= (float) ($was['amount_before'] ?? 0) ?>"><?= $was ? e(fee_money($was['amount_before'])) : '-' ?></td>
                        <td><?= e($was['reason'] ?? '') ?></td>
                        <td data-order="<?= e($was['cancelled_at'] ?? '') ?>"><?= $was ? e(date('j M Y', strtotime((string) $was['cancelled_at'])) . ', ' . $was['cancelled_by_name']) : '' ?></td>
                        <td><span class="badge badge-secondary">Cancelled</span></td>
                        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="cancel-invoice.php?undo=<?= (int) $inv['invoice_id'] ?>">Undo</a>
                          <a class="btn btn-sm btn-secondary" href="update-invoice-status.php?id=<?= (int) $inv['invoice_id'] ?>">Open</a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <?php elseif (!$showCancelled): ?>
            <div class="card shadow my-4">
              <div class="card-body">
                <table class="table datatables" id="dataTable-1" data-sum="Type,Amount,Status">
                  <thead>
                    <tr>
                      <th>Tick</th>
                      <th>#</th>
                      <th>Student</th>
                      <th>Class</th>
                      <th>Type</th>
                      <th>Term</th>
                      <th>Amount</th>
                      <th>Paid</th>
                      <th>Outstanding</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($invoices as $index => $inv): ?>
                      <?php
                      $amount = (float) $inv['amount'];
                      $paid = (float) $inv['paid_amount'];
                      $status = (string) $inv['status'];
                      $outstanding = $inv['owed'];
                      $termLabel = $termNames[(int) $inv['term']] ?? '';
                      ?>
                      <tr>
                        <td><label class="tick-box"><input type="checkbox" class="inv-tick" value="<?= (int) $inv['invoice_id'] ?>" aria-label="<?= e('Tick ' . $inv['full_name'] . ', ' . $inv['type']) ?>"></label></td>
                        <td><?= (int) $index + 1 ?></td>
                        <td><?= e($inv['full_name'] ?? '') ?><?= fee_left_badge($inv['student_status']) ?></td>
                        <td><?= e($inv['class'] ?? '') ?></td>
                        <td><?= e($inv['type'] ?? '') ?></td>
                        <td><?= e($termLabel) ?></td>
                        <td>₦<?= number_format($amount, 2) ?></td>
                        <td>₦<?= number_format($paid, 2) ?></td>
                        <td>
                          <?php if ($outstanding <= 0): ?>
                            <span class="text-success">₦0.00</span>
                          <?php else: ?>
                            <span class="text-danger">₦<?= number_format($outstanding, 2) ?></span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php
                          if ($status === 'Paid')
                            echo "<span class='text-success'>Paid in full</span>";
                          elseif ($status === 'Paid (Discounted)')
                            echo "<span class='text-success'>Paid (Discounted)</span>";
                          elseif ($status === 'Unpaid')
                            echo "<span class='text-danger'>Unpaid</span>";
                          elseif ($outstanding <= 0)
                            echo "<span class='text-success'>Paid in full</span>";
                          else
                            echo "<span class='text-warning'>" . e($status) . "</span>";
                          ?>
                        </td>
                        <td>
                          <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown"
                            aria-haspopup="true" aria-expanded="false">
                            <span class="text-muted sr-only">Action</span>
                          </button>
                          <div class="dropdown-menu dropdown-menu-right">

                            <form action="update-invoice-status.php" method="POST">
                              <input type="hidden" name="invoice_id" value="<?= (int) $inv['invoice_id'] ?>">
                              <button type="submit" class="dropdown-item">Payments &amp; discounts</button>
                            </form>
                            <a class="dropdown-item" href="family-payment.php?student=<?= (int) $inv['id'] ?>">Family payment</a>
                            <?php if ($paid <= 0.004): ?>
                              <a class="dropdown-item" href="cancel-invoice.php?id=<?= (int) $inv['invoice_id'] ?>">Cancel invoice</a>
                            <?php endif; ?>
                            <?php if ($paid > 0 || $status === 'Paid'): ?>
                              <a class="dropdown-item" href="receipt.php?id=<?= (int) $inv['invoice_id'] ?>" target="_blank" rel="noopener">Print receipt</a>
                            <?php endif; ?>

                            <?php if (!empty($inv['parent_id'])): ?>
                              <form action="invoice-reminder.php" method="POST">
                                <input type="hidden" name="parent" value="<?= (int) $inv['parent_id'] ?>">
                                <input type="hidden" name="student" value="<?= (int) $inv['id'] ?>">
                                <button type="submit" class="dropdown-item">Send Reminder</button>
                              </form>

                              <form action="../academics/parent.php" method="POST">
                                <input type="hidden" name="parent_id" value="<?= (int) $inv['parent_id'] ?>">
                                <button type="submit" class="dropdown-item">Parent Profile</button>
                              </form>
                            <?php else: ?>
                              <button class="dropdown-item disabled" title="Student not linked to any parent">Send
                                Reminder</button>
                              <button class="dropdown-item disabled" title="Student not linked to any parent">Parent
                                Profile</button>
                            <?php endif; ?>

                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
                <form method="post" action="cancel-invoice.php" id="tickedBar" class="form-actions is-sticky" hidden>
                  <input type="hidden" name="ids" value="">
                  <div class="btn-row">
                    <button type="submit" class="btn btn-danger">Cancel ticked invoices</button>
                    <button type="button" class="btn btn-secondary" id="tickedClear">Clear ticks</button>
                  </div>
                </form>
              </div>
            </div>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Filter Modal -->
  <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="filterModalLabel">Filter Invoices</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <form method="post" action="">
          <div class="modal-body">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="session">Academic Year</label>
                <select class="custom-select" id="session" name="session" required>
                  <option value="" disabled>Select</option>
                  <?php foreach ($sessions as $sess): ?>
                    <option value="<?= e($sess) ?>" <?= ($sess === $selectedSession) ? 'selected' : '' ?>>
                      <?= e($sess) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group col-md-6">
                <label for="term">Term</label>
                <select class="custom-select" id="term" name="term" required>
                  <option value="4" <?= ($selectedTerm === 4) ? 'selected' : '' ?>>Full Year</option>
                  <option value="1" <?= ($selectedTerm === 1) ? 'selected' : '' ?>>First Term</option>
                  <option value="2" <?= ($selectedTerm === 2) ? 'selected' : '' ?>>Second Term</option>
                  <option value="3" <?= ($selectedTerm === 3) ? 'selected' : '' ?>>Third Term</option>
                </select>
              </div>

              <div class="form-group col-12">
                <label for="show">Show</label>
                <select class="custom-select" id="show" name="show">
                  <option value="">Invoices</option>
                  <option value="cancelled" <?= $showCancelled ? 'selected' : '' ?>>Cancelled invoices</option>
                </select>
              </div>

              <div class="form-group col-12">
                <label for="who">Students</label>
                <select class="custom-select" id="who" name="who">
                  <?php foreach (fee_who_options() as $k => $label): ?><option value="<?= $k ?>" <?= $k === $who ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="submit" class="btn mb-2 btn-primary w-100">Apply Filter</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>


  <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src="../js/apps.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      order: [[1, 'asc']],
      columnDefs: [{ orderable: false, searchable: false, targets: 0 }],
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]]
    });
    $('#cancelledTable').DataTable({ order: [], autoWidth: true, lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]] });

    // Ticked invoices, also the ones on other pages of the list.
    (function () {
      var bar = document.getElementById('tickedBar');
      if (!bar) return;
      var boxes = function () { return $('#dataTable-1').DataTable().$('.inv-tick:checked'); };
      function show() {
        var n = boxes().length;
        bar.hidden = n === 0;
        bar.querySelector('button[type=submit]').textContent = n === 1 ? 'Cancel 1 ticked invoice' : 'Cancel ' + n + ' ticked invoices';
      }
      $('#dataTable-1').on('change', '.inv-tick', show);
      $('#tickedClear').on('click', function () { boxes().prop('checked', false); show(); });
      bar.addEventListener('submit', function () { bar.elements.ids.value = boxes().map(function () { return this.value; }).get().join(','); });
      window.addEventListener('pageshow', show);
    })();

    // Accessibility: return focus to Filter button after modal close (kills Chrome aria warning)
    $('#filterModal').on('hidden.bs.modal', function () {
      $('button[data-target="#filterModal"]').trigger('focus');
    });
  </script>

</body>

</html>