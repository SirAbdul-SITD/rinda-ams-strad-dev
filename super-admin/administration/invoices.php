<?php
declare(strict_types=1);

require_once '../settings.php';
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

  header("Location: invoices.php"); // avoid resubmission
  exit();
}

// --------------------------
// Read current filter values
// --------------------------
$selectedSession = $_SESSION['invoice_session'] ?? ($curr_session ?? '');
$selectedTerm = (int) ($_SESSION['invoice_term'] ?? 4); // default full year

// Safety: if selectedSession not in sessions list, fallback to curr_session
if ($selectedSession !== '' && !in_array($selectedSession, $sessions, true)) {
  $selectedSession = $curr_session ?? '';
}

// --------------------------
// Fetch invoices
// --------------------------
$params = [':session' => $selectedSession];

$sql = "
  SELECT
    s.id,
    CONCAT(s.firstName, ' ', s.lastName) AS full_name,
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
    FROM parent_student l INNER JOIN parents p ON p.id = l.parent_id AND p.status = 1
    WHERE l.status = 1
    GROUP BY l.student_id
  ) ps ON ps.student_id = s.id
  WHERE s.status = 1
    AND i.amount != 0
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

// --------------------------
// Summaries
// --------------------------
$totalInvoices = 0;
$totalInvoicesPaid = 0;
$totalInvoicesUnpaid = 0;
$totalAmountPaid = 0.0;
$totalAmount = 0.0;

// Same rules as the Administration dashboard: "Paid" with no amount recorded counts as
// paid in full, and nothing is owed on Paid or Paid (Discounted).
$totalAmountUnpaid = 0.0;
foreach ($invoices as $k => $inv) {
  $totalInvoices++;
  $status = (string) ($inv['status'] ?? '');
  $amt = (float) ($inv['amount'] ?? 0);
  $paid = $inv['paid_amount'] !== null ? (float) $inv['paid_amount'] : ($status === 'Paid' ? $amt : 0.0);
  $invoices[$k]['paid_amount'] = $paid;

  $totalAmount += $amt;
  $totalAmountPaid += $paid;

  if ($status === 'Paid' || $status === 'Paid (Discounted)') {
    $totalInvoicesPaid++;
  } else {
    $totalInvoicesUnpaid++;
    $totalAmountUnpaid += max(0, $amt - $paid);
  }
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
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>

  <style>
    .card {
      border-radius: 8px;
    }
  </style>
</head>

<body class="vertical light">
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
              <div class="col">
                <h3 class="page-title">Invoices</h3>
                <div class="text-muted small">
                  Session: <strong><?= e($selectedSession) ?></strong>
                  • Term:
                  <strong>
                    <?= $selectedTerm === 4 ? 'Full Year' : e($termNames[$selectedTerm] ?? '') ?>
                  </strong>
                </div>
              </div>
              <div class="col-auto">
                <a class="btn btn-outline-primary mr-2" href="create-invoices.php?<?= e(http_build_query(['session' => $selectedSession, 'term' => in_array($selectedTerm, [1, 2, 3], true) ? $selectedTerm : 1])) ?>"><span class="fe fe-plus fe-16 mr-2"></span>Create invoices</a>
                <a class="btn btn-outline-success mr-2" href="../export.php?<?= e(http_build_query(['type' => 'invoices', 'session' => $selectedSession, 'term' => $selectedTerm])) ?>"><span class="fe fe-download fe-16 mr-2"></span>Export to Excel</a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#filterModal">
                  <span class="fe fe-filter fe-16 mr-2"></span>Filter
                </button>
              </div>
            </div>

            <div class="row align-items-center my-3">
              <div class="col-md-6 mb-3">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col">
                        <span class="badge badge-pill badge-success" style="background-color:#93bb84">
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
                        <span class="badge badge-pill badge-danger" style="background-color:#FB1010">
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

            <div class="card shadow my-4">
              <div class="card-body">
                <table class="table datatables" id="dataTable-1">
                  <thead>
                    <tr>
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
                      $outstanding = 0.0;

                      if ($status !== 'Paid' && $status !== 'Paid (Discounted)') {
                        $outstanding = max(0, $amount - $paid);
                      }
                      $termLabel = $termNames[(int) $inv['term']] ?? '';
                      ?>
                      <tr>
                        <td><?= (int) $index + 1 ?></td>
                        <td><?= e($inv['full_name'] ?? '') ?></td>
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
              </div>
            </div>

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

  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>

  <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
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
  <script src="../js/apps.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]]
    });

    // Accessibility: return focus to Filter button after modal close (kills Chrome aria warning)
    $('#filterModal').on('hidden.bs.modal', function () {
      $('button[data-target="#filterModal"]').trigger('focus');
    });
  </script>

</body>

</html>