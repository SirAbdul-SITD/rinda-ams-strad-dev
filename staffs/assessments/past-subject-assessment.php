<?php require_once __DIR__ . '/../../includes/mark-limit.php';
require_once __DIR__ . '/../../includes/marks-lookup.php'; require '../settings.php';
require_once __DIR__ . '/../../includes/result-class.php';

if (isset($_POST['session']) && isset($_POST['term'])) {
  $session = $_POST['session'];
  $term = $_POST['term'];

  if ($term == 1) {
    $term_name = 'First Term';
  } elseif ($term == 2) {
    $term_name = 'Second Term';
  } elseif ($term == 3) {
    $term_name = 'Third Term';
  }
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
  <title>Modify Past Assessments - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    /* Marks table: scroll sideways when there are many C.A columns; subject stays visible. */
    .card-body { background: inherit; }
    .marks-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; background: inherit; }
    .marks-wrap table, .marks-wrap thead, .marks-wrap tbody, .marks-wrap tr { background: inherit; }
    .marks-wrap table { min-width: max-content; margin-bottom: 0; }
    .marks-wrap th, .marks-wrap td { white-space: nowrap; vertical-align: middle; }
    .marks-wrap th:first-child, .marks-wrap td:first-child {
      position: sticky; left: 0; z-index: 2; background: inherit;
      white-space: normal; min-width: 150px; max-width: 220px; box-shadow: 2px 0 4px rgba(0, 0, 0, .06);
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <script>
      function toggleButtonClass(button) {
        if (button.classList.contains('btn-secondary')) {
          button.classList.remove('btn-secondary');
          button.classList.add('btn-success');
        }
      }
    </script>
    <main role="main" class="main-content">
      <div class="row justify-content-center">
        <div class="col-12">
          <div class="row">
            <!-- Small table -->
            <div class="col-md-12 my-4">
              <!-- <div class="row align-items-center my-3">
                <div class="col">
                  <h2 class="page-title">Assessment Types</h2>
                </div>
                <div class="col-auto">
                  <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModel"><span
                      class="fe fe-plus fe-16 mr-3"></span>New</button>
                </div>
              </div> -->
              <div class="card shadow">

                <div class="card-body">
                  <?php
                  if (isset($_REQUEST['subject'])) {
                    $subject = $_REQUEST['subject'];


                    // Fetch subjects
                    $query_subjects = "SELECT s.class_id, s.subject, c.class FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.id = :subject";
                    $stmt_subjects = $pdo->prepare($query_subjects);
                    $stmt_subjects->bindParam(':subject', $subject, PDO::PARAM_INT);
                    $stmt_subjects->execute();
                    $subjects_class = $stmt_subjects->fetch(PDO::FETCH_ASSOC);

                    $class = $subjects_class['class_id'];
                    $class_name = $subjects_class['class'];
                    $subject_name = $subjects_class['subject'];

                    // Same rule as Mark by Subject: the class teacher, or this subject's teacher.
                    $sAssigned = $pdo->prepare("SELECT 1 FROM assigned_classes WHERE teacher_id = :tid AND class_id = :cid
                                                UNION SELECT 1 FROM subjects WHERE id = :sid AND assigned = :tid2
                                                UNION SELECT 1 FROM assigned_subjects WHERE subject_id = :sid2 AND teacher_id = :tid3 LIMIT 1");
                    $sAssigned->execute([':tid' => (int) $user_id, ':cid' => (int) $class, ':sid' => (int) $subject, ':tid2' => (int) $user_id, ':sid2' => (int) $subject, ':tid3' => (int) $user_id]);
                    if (!$sAssigned->fetchColumn()) {
                      echo "<div class='alert alert-danger'>You are not the teacher of this subject or class.</div>";
                      $refused = true;
                      $class = 0;
                    }

                    // Fetch students
                    $query_students = "SELECT * FROM students WHERE (class_id = :class OR `2ndClass_id` = :class2) AND status = 1 ORDER BY firstName ASC";
                    $stmt_students = $pdo->prepare($query_students);
                    $stmt_students->bindParam(':class', $class, PDO::PARAM_INT);
                    $stmt_students->bindParam(':class2', $class, PDO::PARAM_INT);
                    $stmt_students->execute();
                    $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);
                    // Past term: the students who were in this class then (includes/result-class.php).
                    $students = past_term_class_students($pdo, $class, $session, $term) ?? $students;


                    if (empty($refused)) {
                    ?>
                    <h4 class="card-title">Marks Entry for
                      <?= htmlspecialchars((string) $subject_name, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string) $class_name, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars((string) $term_name, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') ?> Session
                    </h4>
                    <div class="marks-wrap">
<table class="table table-hover">
                      <thead>
                        <tr>
                          <th>Student Name</th>
                          <?php
                          // Fetch assessment types
                          $query_assessment_types = "SELECT * FROM assessment_types WHERE class_id = :class ORDER BY `assessment_types`.`assessment_id` ASC";
                          $stmt_assessment_types = $pdo->prepare($query_assessment_types);
                          $stmt_assessment_types->bindParam(':class', $class, PDO::PARAM_INT);
                          $stmt_assessment_types->execute();
                          $assessment_types = $stmt_assessment_types->fetchAll(PDO::FETCH_ASSOC);

                          foreach ($assessment_types as $assessment_type) {
                            echo "<th>" . htmlspecialchars((string) $assessment_type['assessment_type'], ENT_QUOTES, 'UTF-8') . mark_max_html($assessment_type) . "</th>";
                          }
                          ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        foreach ($students as $student) {
                          echo "<tr>";
                          echo "<td>" . htmlspecialchars((string) $student['firstName'], ENT_QUOTES, 'UTF-8') . " " . htmlspecialchars((string) $student['lastName'], ENT_QUOTES, 'UTF-8') . "</td>";

                          foreach ($assessment_types as $assessment_type) {
                            $assessment_id = $assessment_type['assessment_id'];
                            $student_id = $student['id'];

                            // All marks for this grid are read once (includes/marks-lookup.php)
                            $marks = marks_cell($pdo, 'subject', $student_id, $subject, $assessment_id, $session, $term);

                            // Display input field to enter marks 
                            echo "<td>";
                            echo "<form action='save-marks.php' class='add_marks_form' method='POST'>";
                            echo "<input type='hidden' name='student_id' value='" . htmlspecialchars((string) $student_id, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='hidden' name='subject_id' value='" . htmlspecialchars((string) $subject, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='hidden' name='class_id' value='" . htmlspecialchars((string) $class, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='hidden' name='assessment_id' value='" . htmlspecialchars((string) $assessment_id, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='hidden' name='session' value='" . htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='hidden' name='term' value='" . htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') . "'>";
                            echo "<input type='number' step='any' min='0' class='form-control' name='marks' value='" . htmlspecialchars((string) ($marks['mark'] ?? ''), ENT_QUOTES, 'UTF-8') . "'" . mark_input_attrs($assessment_type, $marks['mark'] ?? '') . " style='width: 70px; margin-bottom: 3px;'>";
                            echo "<button type='submit' class='btn btn-sm btn-secondary' style='width: 70px' onclick='toggleButtonClass(this)'>Save</button>";
                            echo "</form>";
                            echo "</td>";
                          }
                          echo "</tr>";
                        }
                        ?>
                      </tbody>
                    </table>
</div>

                  <?php } ?>
                  <?php } else { ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                      <strong>Nothing Selected! Redirecting...</strong>
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                      </button>
                    </div>
                    <?php
                    //Redirect to assessment.php if no class is selected
                    echo "<script>window.location.href = 'subjects.php'</script>";
                  }
                  ?>
                </div>

              </div>
            </div> <!-- customized table -->
          </div> <!-- end section -->
        </div> <!-- .col-12 -->
      </div> <!-- .row -->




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

    /** date range picker */
    if ($('.datetimes').length) {
      $('.datetimes').daterangepicker({
        timePicker: true,
        startDate: moment().startOf('hour'),
        endDate: moment().startOf('hour').add(32, 'hour'),
        locale: {
          format: 'M/DD hh:mm A'
        }
      });
    }
  </script>
  <script src="../js/apps.js"></script>






  <script>
    // Function to display a popup message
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
      }, success ? 1000 : 5000);
    }

    $(document).ready(function () {
      $('.add_marks_form').submit(function (event) { var form = this;
        event.preventDefault();

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'save-marks.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            // Handle the response
            if (response.success) {
              displayPopup(response.message, true);

            } else {
              displayPopup(response.message, false); $(form).find('button[type=submit]').removeClass('btn-success').addClass('btn-secondary');
            }
          },
          error: function (xhr, status, error) {
            // console.error(xhr.responseText);
            // Handle errors if any
          }
        });
      });
    });
  </script>
  <?= mark_limit_script() ?>
</body>

</html>