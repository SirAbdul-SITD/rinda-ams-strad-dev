<?php
require '../settings.php';

// Needs a valid invoice id; otherwise go back to the invoice list.
$invoiceCheck = $pdo->prepare('SELECT id FROM invoice WHERE id = ?');
$invoiceCheck->execute([filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0]);
if (!$invoiceCheck->fetchColumn()) {
  header('Location: invoices.php');
  exit;
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Rinda AMS | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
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

    @media print {
      table {
        /* Reset margins and padding */
        margin: 0;
        padding: 0;

        /* Adjust width if necessary */
        width: 100%;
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
            <span class="dot dot-md bg-success"></span>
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
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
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
          <?php
          // Retrieve invoice data from the database
          $invoiceId = (int) $_GET['id']; // validated at the top of the page
          $query = "SELECT * FROM invoice WHERE id = :id";
          $stmt = $pdo->prepare($query);
          $stmt->bindParam(':id', $invoiceId, PDO::PARAM_INT);
          $stmt->execute();
          $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

          // Retrieve invoice items data from the database
          $query = "SELECT * FROM invoice_item WHERE invoice_id = :invoice_id";
          $stmt = $pdo->prepare($query);
          $stmt->bindParam(':invoice_id', $invoiceId, PDO::PARAM_INT);
          $stmt->execute();
          $invoiceItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

          // Retrieve student name
          $studentId = $invoice['student_id'];
          $query = "SELECT * FROM students WHERE id = :id";
          $stmt = $pdo->prepare($query);
          $stmt->bindParam(':id', $studentId, PDO::PARAM_INT);
          $stmt->execute();
          $student = $stmt->fetch(PDO::FETCH_ASSOC);

          // Function to calculate the total amount of invoice items
          function calculateTotalAmount($invoiceId)
          {
            global $pdo; // Assuming $pdo is your PDO database connection object
          
            // Prepare SQL query to sum the total amount of invoice items
            $stmt = $pdo->prepare("SELECT SUM(amount) AS total_amount FROM invoice_item WHERE invoice_id = :invoice_id");
            $stmt->bindParam(':invoice_id', $invoiceId, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row['total_amount'] ?? 0;
          }

          // Function to calculate the total paid amount
          function calculatePaidAmount($invoiceId)
          {
            global $pdo; // Assuming $pdo is your PDO database connection object
          
            // Prepare SQL query to sum the total paid amount
            $stmt = $pdo->prepare("SELECT SUM(amount) AS total_paid FROM invoice_item WHERE invoice_id = :invoice_id AND status = 'paid'");
            $stmt->bindParam(':invoice_id', $invoiceId, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row['total_paid'] ?? 0;
          }
          ?>

          <div class="col-12 col-lg-10 col-xl-8">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title"><small class="text-muted text-uppercase">Invoice</small><br />#
                  <?= $invoice['invoice_number'] ?>
                </h2>
              </div>
              <div class="col-auto">
                <button type="button" class="btn btn-secondary" onclick="printDiv('invoice')">Print</button>
                <button type="button" class="btn btn-primary">Pay</button>
              </div>
            </div>
            <div class="card shadow">
              <div class="card-body p-5" id="invoice">
                <div class="row mb-4">
                  <div class="col-12 text-center mb-4">
                    <img src="../assets/images/logo.jpg" class="navbar-brand-img brand-sm mx-auto mb-4" alt="...">
                    <h2 class="mb-0 text-uppercase">Invoice</h2>
                    <p class="text-muted">
                      <?= $school_name ?>
                    </p>
                  </div>
                  <div class="col-md-5">
                    <p class="mb-4">
                    <p class="small text-muted text-uppercase mb-2">Invoice from</p>
                    <strong>
                      <?= $school_name ?>
                    </strong><br /> <br />
                    <?= $school_address ?> <br />
                    </p>
                  </div>

                  <div class="col-md-2"></div>

                  <div class="col-md-5">
                    <p class="mb-4">
                    <p class="small text-muted text-uppercase mb-2">Invoice To</p>
                    <strong>
                      <?= $invoice['student_name'] ?>
                    </strong><br /> <br />
                    <?= $student['address'] ?> <br />

                    </p>
                  </div>
                </div> <!-- /.row -->
                <div class="row mb-4">

                  <div class="col-md-7">

                    <p>
                      <span class="small text-muted text-uppercase">Invoice #</span><br />
                      <strong>
                        <?= $invoice['invoice_number'] ?>
                      </strong>
                    </p>
                  </div>
                  <div class="col-md-5">

                    <p>
                      <small class="small text-muted text-uppercase">Due date</small><br />
                      <strong>
                        <?= $invoice['due_date'] ?>
                      </strong>
                    </p>
                  </div>
                </div> <!-- /.row -->
                <table class="table table-borderless table-striped align-self-center">
                  <thead>
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">Description</th>
                      <th scope="col" class="text-right">Amount</th>
                      <th scope="col" class="text-right">Qty</th>
                      <th scope="col" class="text-right">Total</th>
                      <th scope="col" class="text-right">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($invoiceItems as $index => $item): ?>
                      <tr>
                        <th scope="row">
                          <?= $index + 1 ?>
                        </th>
                        <td>
                          <?= $item['description'] ?>
                        </td>
                        <td class="text-right">
                          <?= '$' . number_format($item['unit_price'], 2) ?>
                        </td>
                        <td class="text-right">
                          <?= $item['quantity'] ?>
                        </td>
                        <td class="text-right">
                          <?= '$' . number_format($item['unit_price'] * $item['quantity'], 2) ?>
                        </td>
                        <td>
                          <?php
                          if ($item['status'] == 'paid') {
                            $status = 'Paid';
                            $badgeClass = 'badge-success';
                          } else {
                            $status = 'Pending';
                            $badgeClass = 'badge-warning';
                          }
                          ?>
                          <span class="badge <?= $badgeClass ?>"><?= $status ?></span>
                        </td>

                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
                <div class="row mt-5">
                  <div class="col-2 text-center">
                    <!-- <img src="../assets/images/qrcode.svg" class="navbar-brand-img brand-sm mx-auto my-4" alt="..."> -->
                  </div>
                  <div class="col-md-5">
                    <!-- <p class="text-muted small">
                      <strong>Note :</strong> Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nam hendrerit
                      nisi sed sollicitudin pellentesque. Nunc posuere purus rhoncus pulvinar aliquam.
                    </p> -->
                  </div>
                  <?php
                  // Assuming $totalAmount, $paidAmount, and $balance are defined or calculated somewhere in your PHP code
                  $totalAmount = calculateTotalAmount($invoiceId); // Example function to calculate total amount
                  $paidAmount = calculatePaidAmount($invoiceId); // Example function to calculate paid amount
                  $balance = $totalAmount - $paidAmount; // Calculate the balance
                  ?>

                  <div class="col-md-5">
                    <div class="text-right mr-2">
                      <p class="mb-2 h6">
                        <span class="text-muted">Invoice Total : </span>
                        <strong>$
                          <?= number_format($totalAmount, 2) ?>
                        </strong>
                      </p>
                      <p class="mb-2 h6">
                        <span class="text-muted">Total Paid : </span>
                        <strong>$
                          <?= number_format($paidAmount, 2) ?>
                        </strong>
                      </p>
                      <p class="mb-2 h6">
                        <span class="text-muted">Total Outstanding: </span>
                        <span>$
                          <?= number_format($balance, 2) ?>
                        </span>
                      </p>
                    </div>
                  </div>

                </div> <!-- /.row -->
              </div> <!-- /.card-body -->
            </div> <!-- /.card -->

          </div> <!-- /.col-12 -->

        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close"
                data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal"
                disabled>Clear All</button> </div>
          </div>
        </div>
      </div>
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <script>
    function printDiv(divId) {
      var content = document.getElementById(divId).innerHTML;
      var printWindow = window.open('', '_blank');
      printWindow.document.open();
      printWindow.document.write('<html><head><title>Print</title></head><body>' + content + '</body></html>');
      printWindow.document.close();
      printWindow.print();
    }
  </script>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
  <!-- Global site tag (gtag.js) - Google Analytics -->

  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>