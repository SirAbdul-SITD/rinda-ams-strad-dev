<?php
// Compile Results was a duplicate of the remarks form in Process Results
// (student-remark.php); old links and bookmarks go there instead. (It also
// listed every student in the school and let any teacher edit any student's
// head-of-school remarks.)
header('Location: add-remarks.php');
exit;
?>
<?php require('../settings.php');

if (!isset($_POST['student'])) {
  header("Location: compile.php");
  exit;
}

$id = $_POST['student'];

// Fetch student info
$sql = "SELECT s.*, c.class, sessions.session AS session_name,
        CASE
            WHEN s.term = 1 THEN 'First Term'
            WHEN s.term = 2 THEN 'Second Term'
            WHEN s.term = 3 THEN 'Third Term'
            ELSE ''
        END AS term_name
        FROM students s
        INNER JOIN classes c ON s.class_id = c.id
        INNER JOIN sessions ON s.session = sessions.id
        WHERE s.id = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
  header("Location: compile.php");
  exit;
}

$session = $student['session'];
$term = $student['term'];

// Fetch existing result info / remarks
$sql = "SELECT * FROM result_info WHERE student_id = :id AND term = :term AND session = :session";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $id);
$stmt->bindParam(':term', $term);
$stmt->bindParam(':session', $session);
$stmt->execute();
$result_info = $stmt->fetch(PDO::FETCH_ASSOC);

function displayIfEmpty($value)
{
  return empty($value) ? ": Nil" : ': ' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
  <title>Add Remarks - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Add Remarks</h2>
              </div>
            </div>
            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- Student Info -->
                    <div class="row mb-4">
                      <div class="col-md-6">
                        <div class="row">
                          <p class="text-muted">Name </p>
                          <p><?= displayIfEmpty($student['firstName'] . ' ' . $student['lastName']); ?></p>
                        </div>
                        <div class="row">
                          <p class="text-muted">Admission No </p>
                          <p><?= displayIfEmpty($student['admission_no']); ?></p>
                        </div>
                        <div class="row">
                          <p class="text-muted">Class </p>
                          <p><?= displayIfEmpty($student['class']); ?></p>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="row">
                          <p class="text-muted">Session </p>
                          <p><?= displayIfEmpty($student['session_name']); ?></p>
                        </div>
                        <div class="row">
                          <p class="text-muted">Term </p>
                          <p><?= displayIfEmpty($student['term_name']); ?></p>
                        </div>
                      </div>
                    </div>

                    <hr>

                    <!-- Remarks Form -->
                    <h5 class="mb-3">Facilitators Remarks</h5>
                    <form id="update-result-remarks">
                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="class_teacher">Class Teacher's Comment</label>
                            <textarea id="class_teacher" name="class_teacher"
                              class="form-control"><?= htmlspecialchars((string) ($result_info['class_teacher'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="islamiyya_teacher">Islamiyya Teacher's Comment</label>
                            <textarea id="islamiyya_teacher" name="islamiyya_teacher"
                              class="form-control"><?= htmlspecialchars((string) ($result_info['islamiyya_teacher'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="primary_head">Head Of Primary's Comment</label>
                            <textarea id="primary_head" name="primary_head"
                              class="form-control"><?= htmlspecialchars((string) ($result_info['primary_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="islamiyya_head">Head Of Islamiyya's Comment</label>
                            <textarea id="islamiyya_head" name="islamiyya_head"
                              class="form-control"><?= htmlspecialchars((string) ($result_info['islamiyya_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="school_head">Head Of School Comment</label>
                            <textarea id="school_head" name="school_head"
                              class="form-control"><?= htmlspecialchars((string) ($result_info['school_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="student_id" value="<?= $id ?>">
                      <input type="hidden" name="session" value="<?= htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="term" value="<?= htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="btn mb-2 btn-primary w-100">Save Changes</button>
                    </form>
                  </div>
                </div>
              </div>
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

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
    // Function to display a popup message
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

    document.addEventListener("DOMContentLoaded", function () {
      const form = document.querySelector("#update-result-remarks");
      if (form) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();

          $.ajax({
            type: 'POST',
            url: 'update-result-remarks.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                displayPopup(response.message, true);
              } else {
                displayPopup(response.message, false);
              }
            },
            error: function (xhr, status, error) {
              console.log(xhr, status, error);
              displayPopup(error);
            }
          });
        });
      }
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
