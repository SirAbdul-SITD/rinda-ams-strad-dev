<?php require_once '../settings.php';

if (isset($_GET['ref'])) {
  $ref = $_GET['ref'];
} else {
  header('Location: applications.php');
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
  <title>Update Status - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <h1 class="page-title">Update Application Status</h1>
            <form class="needs-validation change_status">
              <div class="modal-body p-4">

                <div class="form-row">
                  <div class="form-group col-12">
                    <p>Meanings of Application Statuses:</p>

                    <p><strong>Initiated:</strong> Started the application process but has not yet completely filled out
                      the form. This status is usually handled by the system.</p>
                    <p><strong>Submitted:</strong> Completed and submitted the form. This status is also handled by the
                      system.</p>
                    <p><strong>Paid:</strong> Paid the application fees and will be or has been called in for an
                      interview. This status is usually handled manually by the management.</p>
                    <p><strong>Interviewed:</strong> The interview has been conducted successfully. This status is
                      handled by the management.</p>
                    <p><strong>Admitted:</strong> Admitted into the school and is now a student of <?= htmlspecialchars($SCH['name']) ?>.
                      Set by using <b>Grant Admission</b> on the Applications list, which also creates the pupil record.</p>
                    <p><strong>Rejected:</strong> Admission was not successful. You can contact the school for further
                      inquiry. This status is handled by the management.</p>
                  </div>
                  <p>Note: Upon changing the status of this application the person/parent incharge will receive an email
                    notification update</p>
                </div>



                <div class="form-row">
                  <div class="form-group col-12">
                    <label for="status">Select Status</label>
                    <?php
                    // Assuming you have a PDO instance named $pdo and a variable $ref that contains the reference
                    try {
                      $query = "SELECT status FROM applications WHERE ref = ?";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute([$ref]);
                      $application = $stmt->fetch(PDO::FETCH_ASSOC);

                      if ($application) {
                        $currentStatus = $application['status'];
                      } else {
                        $currentStatus = '';
                      }
                    } catch (Exception $e) {
                      echo 'Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                      $currentStatus = '';
                    }
                    ?>

                    <select id="status" class="form-control select2" required name="status">

                      <option value='Initiated' <?= $currentStatus === 'Initiated' ? 'selected disabled' : '' ?>>Initiated
                      </option>
                      <option value='Submitted' <?= $currentStatus === 'Submitted' ? 'selected disabled' : '' ?>>Submitted
                      </option>
                      <option value='Paid' <?= $currentStatus === 'Paid' ? 'selected disabled' : '' ?>>Paid</option>
                      <option value='Interviewed' <?= $currentStatus === 'Interviewed' ? 'selected disabled' : '' ?>>
                        Interviewed</option>
                      <option value='Rejected' <?= $currentStatus === 'Rejected' ? 'selected disabled' : '' ?>>Rejected
                      </option>
                    </select>

                  </div>
                </div>
                <input type="hidden" value="<?= htmlspecialchars((string) $ref, ENT_QUOTES, 'UTF-8') ?>" name="ref">
              </div>
              <div class="modal-footer d-flex justify-content-between">
                <button type="submit" class="btn mb-2 btn-primary w-100">Update Status</button>
              </div>
            </form>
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

  <script>
    //Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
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



    // Assign Class Teacher js
    document.querySelectorAll(".change_status").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        $.ajax({
          type: 'POST',
          url: 'change_application_status.php',
          data: $(this).serialize(),
          dataType: 'json',
          success: function (response) {
            $('#eventModal').modal('hide');
            if (response.success) {
              displayPopup(response.message, true);
              // Refresh the page after 2 seconds
              setTimeout(function () {
                window.location.href = 'applications.php';
              }, 2000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (error, xhr) {
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });
      });
    });
  </script>
</body>

</html>