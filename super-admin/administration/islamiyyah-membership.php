<?php
require_once('../settings.php');
require_once __DIR__ . '/../../includes/fee-totals.php';


?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Islamiyyah Members | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <div class="row align-items-center my-3">
                  <div class="col">
                    <h3 class="page-title">Islamiyyah Members</h3>
                  </div>
                  <div class="col-auto">
                    <?php if (!bursar_active()): ?><a href="../academics/enroll_student.php">
                      <button type="button" class="btn btn-primary"><span
                          class="fe fe-plus fe-16 mr-3"></span>Enroll</button></a><?php endif; ?>
                  </div>
                </div>
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>

                          <th>#</th>
                          <th>Full Name</th>
                          <th>Class</th>
                          <th>Type</th>
                          <th>Total Fees</th>
                          <th>Paid</th>
                          <th>Balance</th>

                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          // Students in an Islamiyyah class this session (from their Islamiyyah invoices).
                          $sql = "SELECT s.id AS student_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                                c.class, MAX(CASE WHEN i.type LIKE 'School Fees%' THEN i.type END) AS type,
                                SUM(i.amount) AS total_amount, SUM(" . fee_invoice_paid_sql() . ") AS paid_amount,
                                SUM(CASE WHEN i.status IN ('Paid', 'Paid (Discounted)') THEN 0 ELSE GREATEST(0, i.amount - COALESCE(i.paid_amount, 0)) END) AS owed
                              FROM fees_invoices i
                              INNER JOIN students s ON s.id = i.student_id
                              INNER JOIN classes c ON c.id = i.class_id
                              WHERE s.status = 1 AND i.session = :session AND " . fee_invoice_shown_sql($pdo) . "
                                AND c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)
                              GROUP BY s.id, s.firstName, s.lastName, c.class
                              ORDER BY s.firstName, s.lastName";
                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
                          $stmt->execute();
                          $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }

                        $inserted = []; // Initialize the array to keep track of inserted student IDs
                        
                        foreach ($invoices as $index => $invoice):
                          if (in_array($invoice['student_id'], $inserted)) {
                            continue; // Skip this student if already inserted
                          }

                          $inserted[] = $invoice['student_id']; // Add student ID to the array
                        
                          // Extract 'Weekdays & Weekends' or 'Weekends' from the type
                          $displayType = str_replace(['School Fees ', '(', ')'], '', $invoice['type'] ?? '');
                          ?>
                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars($displayType !== '' ? $displayType : '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= '₦' . number_format((float) $invoice['total_amount'], 2) ?>
                            </td>
                            <td><?= '₦' . number_format((float) $invoice['paid_amount'], 2) ?></td>
                            <td><?= '₦' . number_format((float) $invoice['owed'], 2) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>


                    </table>
                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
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