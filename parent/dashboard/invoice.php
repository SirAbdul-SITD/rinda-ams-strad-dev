<?php require('../settings.php');
require_once __DIR__ . '/../../includes/fee-ledger.php';

// Opened from the list of children (POST student_id) or from a fee notice in the bell (GET notice).
$student_id = 0;
$noticeInvoice = 0;
if (isset($_POST['student_id'])) {
  $student_id = (int) $_POST['student_id'];
} elseif (isset($_GET['notice'])) {
  try {
    fee_ledger_ensure($pdo);
    $st = $pdo->prepare('SELECT student_id, invoice_id FROM parent_fee_notices WHERE id = ? AND parent_id = ?');
    $st->execute([(int) $_GET['notice'], (int) $user_id]);
    if ($nt = $st->fetch(PDO::FETCH_ASSOC)) {
      $student_id = (int) $nt['student_id'];
      $noticeInvoice = (int) $nt['invoice_id'];
    }
  } catch (Throwable $e) {
  }
}
// Only this parent's own children (same rule as the list on invoices.php).
$st = $pdo->prepare("SELECT CONCAT(s.firstName, ' ', s.lastName) FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id
  WHERE ps.parent_id = ? AND ps.student_id = ? AND ps.status = 1 AND s.status = 1 LIMIT 1");
$st->execute([(int) $user_id, $student_id]);
$name = $st->fetchColumn();
if ($student_id <= 0 || $name === false) {
  header('Location: invoices.php');
  exit();
}
$name = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
// Seeing this child's invoices clears their fee notices from the bell.
try {
  fee_ledger_ensure($pdo);
  $pdo->prepare('UPDATE parent_fee_notices SET read_at = NOW() WHERE parent_id = ? AND student_id = ? AND read_at IS NULL')
    ->execute([(int) $user_id, $student_id]);
  unset($_SESSION['parent_notif_cache']);
} catch (Throwable $e) {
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
  <title>Invoice | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Invoices for <?= $name ?> </h2>
              </div>
            </div>
            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Term</th>
                          <th>Class</th>
                          <th>Type</th>
                          <th>Amount</th>
                          <th>Status</th>
                          <th>Receipt</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {

                          $status = 'Paid';

                          $sql = "SELECT
                          s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, i.id AS invoice_id, i.paid_amount,
                          c.class, 
                          i.invoice_ref, 
                          i.type, 
                          i.amount, 
                          i.validity, 
                          i.session, 
                          i.status,
                          CASE WHEN i.term = 1 THEN 'First Term' 
                          WHEN i.term = 2 THEN 'Second Term' 
                          WHEN i.term = 3 THEN 'Third Term' 
                          ELSE '' END AS term, 
                          p.student_id 
                          FROM students s  
                          INNER JOIN  fees_invoices i ON i.student_id = s.id 
                          INNER JOIN classes c ON i.class_id =  c.id
                          INNER JOIN parent_student p ON p.student_id = s.id 
                          WHERE s.status = 1 AND i.amount != 0 AND p.parent_id = :user AND s.id = :student_id AND (i.session = :session OR i.status != :status) ORDER BY i.term ASC";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->bindParam(':session', $curr_session);
                          $stmt->bindParam(':status', $status);
                          $stmt->bindParam(':student_id', $student_id);
                          $stmt->execute();
                          $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // The details go to the server log, not to the page.
                          error_log('parent invoice: ' . $e->getMessage());
                          echo 'This information could not be loaded. Please try again later.';
                          die();
                        }

                        foreach ($invoices as $index => $invoice) : ?>
                          <tr id="inv-<?= (int) $invoice['invoice_id'] ?>"<?= (int) $invoice['invoice_id'] === $noticeInvoice ? ' class="table-warning"' : '' ?>>
                            <td>
                              <?= $index + 1 ?>
                            </td>

                            <td>
                              <?= htmlspecialchars((string) $invoice['term'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['type'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?php
                              $formatted_amount = '₦' . number_format($invoice['amount'], 2);
                              echo
                              $formatted_amount;
                              ?>
                            </td>

                            <td>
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
                </div>
              </div> <!-- simple table -->


            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <!-- Notifications modal -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>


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
</body>

</html>