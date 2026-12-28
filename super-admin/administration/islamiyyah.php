<?php require '../settings.php';
require_once __DIR__ . '/../../includes/fee-totals.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Islamiyyah Invoices | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <!-- jquery -->

  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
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
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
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
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <div class="row align-items-center my-3">
                  <div class="col">
                    <h3 class="page-title">Islamiyyah Invoices</h3>
                  </div>
                  <!-- <div class="col-auto">
                    <a href="new.php">
                      <button type="button" class="btn  btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>New</button></a>
                  </div> -->
                </div>
                <div class="row">
                  <!-- Striped rows -->
                  <div class="col-md-12 my-4">
                    <div class="card shadow">
                      <div class="card-body">
                        <!-- table -->

                        <table class="table datatables" id="dataTable-1">
                          <thead>
                            <tr>
                              <th>#</th>
                              <th>First Name</th>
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
                            <?php
                            try {

                              $status = 'Paid';

                              $sql = "SELECT
            s.id, 
            i.id AS invoice_id,
            CONCAT(s.firstName, ' ', s.lastName) AS full_name, s.status AS student_status,
            c.class, 
            i.invoice_ref, 
            i.type, 
            i.amount, 
            i.paid_amount,
            i.validity, 
            i.session, 
            i.status,
            ps.parent_id,
            ps.student_id,
            CASE 
                WHEN i.term = 1 THEN 'First Term' 
                WHEN i.term = 2 THEN 'Second Term' 
                WHEN i.term = 3 THEN 'Third Term' 
                ELSE '' 
            END AS term
        FROM students s  
        INNER JOIN fees_invoices i ON i.student_id = s.id 
        INNER JOIN classes c ON i.class_id = c.id
        LEFT JOIN (SELECT l.student_id, MIN(l.parent_id) AS parent_id FROM parent_student l INNER JOIN parents p ON p.id = l.parent_id AND COALESCE(p.status, 1) = 1 WHERE l.status = 1 GROUP BY l.student_id) ps ON ps.student_id = s.id
        WHERE c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)
        AND " . fee_invoice_shown_sql($pdo) . "
        AND (i.session = :session OR i.status != :status) 
        ORDER BY i.term ASC, full_name ASC";


                              $stmt = $pdo->prepare($sql);
                              $stmt->bindParam(':session', $curr_session);
                              $stmt->bindParam(':status', $status);
                              $stmt->execute();
                              $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } catch (PDOException $e) {
                              // Handle database error
                              error_log($e->getMessage());
                              die();
                            }

                            foreach ($invoices as $index => $invoice): ?>
                              <tr>
                                <td>
                                  <?= $index + 1 ?>
                                </td>

                                <td>
                                  <?= htmlspecialchars((string) $invoice['full_name'], ENT_QUOTES, 'UTF-8') . fee_left_badge($invoice['student_status']) ?>
                                </td>
                                <td>
                                  <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                  <?= htmlspecialchars((string) $invoice['type'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                  <?= htmlspecialchars((string) $invoice['term'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                  <?php
                                  $formatted_amount = '₦' . number_format((float) $invoice['amount'], 2);
                                  echo
                                    $formatted_amount;
                                  ?>
                                </td>
                                <td>
                                  <?php
                                  $formatted_amount = '₦' . number_format(fee_invoice_paid($invoice), 2);
                                  echo
                                    $formatted_amount;
                                  ?>
                                </td>
                                <td>
                                  <?php
                                  $defaulting_balance = null;
                                  if ($invoice['status'] !== 'Paid' && $invoice['status'] !== 'Paid (Discounted)') {
                                    $defaulting_balance = fee_invoice_owed($invoice);
                                    if ($defaulting_balance == 0) {
                                      echo "<p class='text-success'>₦ " . number_format($defaulting_balance, 2) . "</p>";
                                    } else {
                                      echo "<p class='text-danger'>₦ " . number_format($defaulting_balance, 2) . "</p>";
                                    }
                                  } else {
                                    echo "<p class='text-success'>₦ 0.00</p>";
                                  }
                                  ?>
                                </td>
                                <td>
                                  <?php
                                  if ($invoice['status'] === 'Paid') {
                                    echo "<p class='text-success'>Paid in full</p>";
                                  } elseif ($invoice['status'] == 'Unpaid') {
                                    echo "<p class='text-danger'>Unpaid</p>";
                                  } elseif ($defaulting_balance !== null && $defaulting_balance == 0) {
                                    echo "<p class='text-success'>Paid in full</p>";
                                  } elseif ($invoice['status'] == 'Paid (Discounted)') {
                                    echo "<p class='text-success'>Paid (Discounted)</p>";
                                  } else {
                                    $statusUnpaid = htmlspecialchars((string) $invoice['status'], ENT_QUOTES, 'UTF-8');
                                    echo "<p class='text-warning'>$statusUnpaid</p>";
                                  }
                                  ?>
                                </td>
                                <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="text-muted sr-only">Action</span>
                                  </button>
                                  <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item"
                                      href="update-invoice-status.php?id=<?= (int) $invoice['invoice_id'] ?>">Payments &amp;
                                      discounts</a>

                                    <?php if (!empty($invoice['parent_id'])): ?>
                                      <form action="invoice-reminder.php" method="POST" class="m-0">
                                        <input type="hidden" name="parent" value="<?= (int) $invoice['parent_id'] ?>">
                                        <input type="hidden" name="student" value="<?= (int) $invoice['id'] ?>">
                                        <button type="submit" class="dropdown-item">Send Reminder</button>
                                      </form>
                                    <?php else: ?>
                                      <span class="dropdown-item disabled" title="Student not linked to any parent">Send Reminder</span>
                                    <?php endif; ?>

                                    <a class="dropdown-item <?php if (empty($invoice['parent_id'])) {
                                      echo 'disabled';
                                    } ?>" href="../academics/parent.php?parent_id=<?= htmlspecialchars((string) $invoice['parent_id'], ENT_QUOTES, 'UTF-8') ?>" <?php if (empty($invoice['parent_id'])) {
                                         echo 'title="Student not linked to any parent"';
                                       } ?>>
                                      Parent Profile
                                    </a>
                                  </div>

                                </td>
                              </tr>
                            <?php endforeach; ?>

                          </tbody>
                        </table>

                      </div>
                    </div>
                  </div> <!-- simple table -->
                </div> <!-- end section -->
              </div> <!-- .col-12 -->
            </div> <!-- .row -->
          </div> <!-- .container-fluid -->
          <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->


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
</body>

</html>