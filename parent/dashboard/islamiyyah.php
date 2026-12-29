<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-islamiyyah.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../includes/own-signup.php';


?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Islamiyyah | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Islamiyyah']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 mb-4">
                <div class="phead"><div><h1 class="page-title">Islamiyyah</h1><p>Your children who attend Islamiyyah and the fees for it.</p></div>
                  <div class="phead-actions"><a class="btn btn-primary" href="subscribe-islamiyyah.php"><i class="fe fe-plus" aria-hidden="true"></i> Enroll</a></div></div>
                <?= parent_service_flash('islamiyyah') ?>
                <?= parent_signup_block($pdo, 'islamiyyah', (int) $user_id) ?>
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table table-borderless table-hover" data-title="Full Name" data-sum="Class,Type,Total Fees">
                      <thead>
                        <tr>

                          <th>#</th>
                          <th>Full Name</th>
                          <th>Class</th>
                          <th>Type</th>
                          <th>Total Fees</th>

                        </tr>
                      </thead>
                      <tbody> 
                        <?php
                        try {
                          $status = 'Paid';
                          $type1 = 'School Fees (Weekdays & Weekends)';
                          $type2 = 'School Fees (Weekends)';

                          // One row per child and Islamiyyah option. (The old query mixed SUM() with
                          // plain columns and no GROUP BY: MySQL 8 refuses that, and elsewhere it
                          // returned a single row for the whole family.)
                          $sql = "SELECT s.id AS student_id,
                               CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                               c.class,
                               i.type, SUM(i.amount) AS total_amount
                                FROM students s
                                INNER JOIN fees_invoices i ON i.student_id = s.id
                                INNER JOIN classes c ON c.id = i.class_id
                                WHERE s.status = 1
                                  AND (i.type = :type1 OR i.type = :type2)
                                  AND " . fee_invoice_shown_sql($pdo) . "
                                  AND EXISTS (SELECT 1 FROM parent_student p WHERE p.student_id = s.id AND p.parent_id = :user AND p.status = 1)
                                  AND (i.session = :session OR i.status != :status)
                                GROUP BY s.id, s.firstName, s.lastName, c.class, i.type
                                ORDER BY s.id ASC";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id, PDO::PARAM_INT);
                          $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
                          $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                          $stmt->bindParam(':type1', $type1, PDO::PARAM_STR);
                          $stmt->bindParam(':type2', $type2, PDO::PARAM_STR);
                          $stmt->execute();
                          $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          // Children the school placed in an Islamiyyah class without an invoice attend too.
                          $billed = array_column($invoices, 'student_id', 'student_id');
                          $st = $pdo->prepare("SELECT DISTINCT s.id AS student_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                                 c.class, '' AS type, NULL AS total_amount
                               FROM students s
                               INNER JOIN parent_student p ON p.student_id = s.id AND p.parent_id = ? AND p.status = 1
                               INNER JOIN classes c ON c.id IN (s.class_id, s.`2ndClass_id`) AND c.section_id = ?
                               WHERE s.status = 1 ORDER BY s.id");
                          $st->execute([(int) $user_id, islamiyyah_offered_section($pdo) ?? 0]);
                          foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                            if (!isset($billed[$row['student_id']])) {
                              $invoices[] = $row;
                            }
                          }
                        } catch (PDOException $e) {
                          // The details go to the server log, not to the page.
                          error_log('parent islamiyyah list: ' . $e->getMessage());
                          $invoices = [];
                          echo '<tr><td colspan="5" class="text-center text-danger">This list could not be loaded. Please try again later.</td></tr>';
                        }

                        foreach ($invoices as $index => $invoice) :
                          // Extract 'Weekdays & Weekends' or 'Weekends' from the type
                          $displayType = str_replace(['School Fees ', '(', ')'], '', (string) ($invoice['type'] ?? ''));
                        ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= $displayType !== '' ? htmlspecialchars($displayType, ENT_QUOTES, 'UTF-8') : '-' ?>
                            </td>
                            <td>
                              <?= $invoice['total_amount'] !== null ? '₦' . number_format((float) $invoice['total_amount'], 2) : 'No fees added yet' ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (!$invoices && !isset($e)): ?>
                          <tr><td colspan="5" class="text-center text-muted">None of your children attend Islamiyyah yet. Tap Enroll to add one.</td></tr>
                        <?php endif; ?>
                      </tbody>


                    </table>
                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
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