<?php require_once '../settings.php';
require_once __DIR__ . '/../includes/own-application.php';
// "Find my application": an application started on the public admissions page
// is listed here once the parent enters its reference number (own-application.php).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'find_application') {
  if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['app_find_flash'] = ['danger', 'Your session expired. Please try again.'];
  } else {
    [$appFound, $appFindMsg] = parent_app_claim($pdo, (int) $user_id, (string) $user_email, (string) ($_POST['ref'] ?? ''));
    $_SESSION['app_find_flash'] = [$appFound ? 'success' : 'danger', $appFindMsg];
  }
  header('Location: applications.php', true, 303);
  exit;
}
$appFindFlash = $_SESSION['app_find_flash'] ?? null;
unset($_SESSION['app_find_flash']);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>My Applications | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
                <h2 class="mb-2 page-title">Applications</h2>
              </div>
              <!-- <div class="col-auto">
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#eventModal"><span
                    class="fe fe-filter fe-12 mr-2"></span>Load All</button>
              </div> -->
            </div>

            <?php if ($appFindFlash): ?>
              <div class="alert alert-<?= htmlspecialchars((string) $appFindFlash[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $appFindFlash[1], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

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
                          <th>Application Ref.</th>
                          <th>Applicant Name</th>
                          <th>Class Applied</th>
                          <th>Home Address</th>
                          <th>Fathers Name</th>
                          <th>Mothers Name</th>
                          <th>Applied Date</th>
                          <th>Application Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>

                      <tbody>
                        <?php
                        try {
                          // Prepare SQL statement to fetch student data
                          $sql = "SELECT a.*, CONCAT(a.student_firstName, ' ', a.student_lastName) AS student_name, CONCAT(a.father_firstName, ' ', a.father_lastName) AS father_name, CONCAT(a.mother_firstName, ' ', a.mother_lastName) AS mother_name, c.class
            FROM applications a
            LEFT JOIN classes c ON a.class_id = c.id WHERE a.email = :email";
                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam('email', $user_email);
                          $stmt->execute();
                          // The email alone is not proof (anyone can register with any address).
                          $applications = array_values(array_filter($stmt->fetchAll(PDO::FETCH_ASSOC), fn($a) => parent_app_can_open($pdo, (int) $user_id, $a)));
                        } catch (PDOException $e) {
                          // The details go to the server log, not to the page.
                          error_log('parent applications: ' . $e->getMessage());
                          echo 'This information could not be loaded. Please try again later.';
                          die();
                        }

                        foreach ($applications as $index => $application) : ?>
                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['ref'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['student_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['student_address'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['father_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['mother_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                              <?= htmlspecialchars((string) $application['apply_datetime'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $application['status'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="upload-documents.php?ref=<?= htmlspecialchars(rawurlencode((string) $application['ref']), ENT_QUOTES, 'UTF-8') ?>">Upload Document</a>
                                <a class="dropdown-item" href="application-status.php?ref=<?= htmlspecialchars(rawurlencode((string) $application['ref']), ENT_QUOTES, 'UTF-8') ?>">View Application</a>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>
                  </div>
                </div>
              </div> <!-- simple table -->
              <div class="col-md-12 mt-3">
                <div class="card shadow">
                  <div class="card-body">
                    <p class="mb-2">Applied on the school's admissions page? Enter the reference number from the email you received, to see that application here. You only need to do this once. If you no longer have the email, please ask the school office for the number.</p>
                    <form method="post" action="applications.php" class="form-inline">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="find_application">
                      <label class="sr-only" for="find-ref">Reference number</label>
                      <input type="text" class="form-control mr-2 mb-2" id="find-ref" name="ref" required maxlength="60" autocomplete="off" placeholder="e.g. GHA_1720248555_AB12CD" style="min-width: 17em">
                      <button type="submit" class="btn btn-outline-primary mb-2">Find application</button>
                    </form>
                  </div>
                </div>
              </div>
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>


      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>



 <!-- new event modal -->

      <!--Admit confirmation Modal -->
      <div class="modal fade" id="confirmationModel" tabindex="-1" role="dialog" aria-labelledby="confirmationModelTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="confirmationModelTitle">Class Role Already Assigned</h5>
            </div>
            <div class="modal-body">This Role Is Already Assigned to another teacher, do you want to change teacher
              assign to this role?</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="force_assign">Change Role</button>
            </div>
          </div>
        </div>
      </div>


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