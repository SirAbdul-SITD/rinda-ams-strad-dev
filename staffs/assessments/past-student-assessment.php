<?php require_once __DIR__ . '/../../includes/mark-limit.php';
require_once __DIR__ . '/../../includes/marks-lookup.php'; require '../settings.php';
require_once __DIR__ . '/../../includes/result-class.php';
require_once __DIR__ . '/../../includes/result-lock.php';

$past = marks_past_term();
if (!$past) {
  header('Location: past-results.php');
  exit;
}
[$session, $term, $term_name] = $past;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Past Results - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
    <?php rinda_ui_top(['back' => 'assessments/past-students.php?' . http_build_query(['session' => $session, 'term' => $term])]); ?>
    <?php rinda_ui_menu(); ?>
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
                  require_once '../settings.php'; // Include your settings file with database connection
                  
                  // Check if the student ID is provided in the request
                  if (isset($_REQUEST['student'])) {
                    $student_id = $_REQUEST['student'];

                    // Fetch student details
                    $query_student = "SELECT * FROM students WHERE id = :student_id";
                    $stmt_student = $pdo->prepare($query_student);
                    $stmt_student->bindParam(':student_id', $student_id, PDO::PARAM_INT);
                    $stmt_student->execute();
                    $student = $stmt_student->fetch(PDO::FETCH_ASSOC);

                    if ($student) {
                      // Fetch subjects for the student's class
                      // The class picked in the list, or the class the student was in that term.
                      $class_id = past_term_student_class($pdo, $student, $session, $term, $_REQUEST['class_id'] ?? 0);
                      $subjects = result_subjects($pdo, $class_id, $session, $term);

                      // Same rule as Mark by Student: only the class teacher (or assistant).
                      $sAssigned = $pdo->prepare("SELECT 1 FROM assigned_classes WHERE teacher_id = :tid AND class_id = :cid LIMIT 1");
                      $sAssigned->execute([':tid' => (int) $user_id, ':cid' => (int) $class_id]);
                      if (!$sAssigned->fetchColumn()) {
                        echo "<div class='alert alert-danger'>You are not a class teacher of this student's class.</div>";
                        $subjects = null;
                      } elseif ($subjects) {
                        ?>
                        <?php $closed = result_lock_why($pdo, $session, $term, [(int) $class_id]); echo result_lock_note($closed); // a past term is only shown, unless the owner opened it ?>
                        <h4 class="card-title"><?= $closed === null ? 'Marks Entry for' : 'Marks of' ?>
                          <?= htmlspecialchars((string) $student['firstName'], ENT_QUOTES, 'UTF-8') ?>
                          <?= htmlspecialchars((string) $student['lastName'], ENT_QUOTES, 'UTF-8') ?>
                          <?= htmlspecialchars((string) ($subjects[0]['class'] ?? ''), ENT_QUOTES, 'UTF-8') ?>,
                          <?= htmlspecialchars((string) $term_name, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') ?> Session
                        </h4>
                        <?php if ($none = mark_no_types($pdo, $class_id, false)) { echo $none; } else { ?>
                        <div class="marks-wrap">
<table class="table table-hover">
                          <thead>
                            <tr>
                              <th>Subject</th>
                              <?php
                              // Fetch assessment types
                              $query_assessment_types = "SELECT * FROM assessment_types WHERE class_id = :class_id ORDER BY (TRIM(assessment_type) = 'Exams'), assessment_id";
                              $stmt_assessment_types = $pdo->prepare($query_assessment_types);
                              $stmt_assessment_types->bindParam(':class_id', $class_id, PDO::PARAM_INT);
                              $stmt_assessment_types->execute();
                              $assessment_types = $stmt_assessment_types->fetchAll(PDO::FETCH_ASSOC);

                              foreach ($assessment_types as $assessment_type) {
                                echo "<th>" . htmlspecialchars((string) $assessment_type['assessment_type'], ENT_QUOTES, 'UTF-8') . mark_max_html($assessment_type) . "</th>";
                              }
                              echo mark_sum_head($pdo, $class_id, $session, $term);
                              ?>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                            foreach ($subjects as $subject) {
                              echo "<tr>";
                              echo "<td>" . htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8') . "</td>";

                              foreach ($assessment_types as $assessment_type) {
                                $assessment_id = $assessment_type['assessment_id'];

                                // All marks for this grid are read once (includes/marks-lookup.php)
                                $marks = marks_cell($pdo, 'student', $student_id, $subject['subject_id'], $assessment_id, $session, $term);

                                if ($closed !== null) {
                                  echo "<td class='text-center'>" . result_lock_mark(mark_box($pdo, $marks['mark'] ?? null, $student_id, $subject['subject_id'], $assessment_id, $session, $term)) . "</td>";
                                  continue;
                                }
                                // Display input field to enter marks
                                echo "<td>";
                                echo "<form action='save-marks.php' class='add_marks_form' method='POST'>";
                                echo "<input type='hidden' name='student_id' value='" . htmlspecialchars((string) $student_id, ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='hidden' name='class_id' value='" . htmlspecialchars((string) $class_id, ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='hidden' name='subject_id' value='" . htmlspecialchars((string) $subject['subject_id'], ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='hidden' name='assessment_id' value='" . htmlspecialchars((string) $assessment_id, ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='hidden' name='session' value='" . htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='hidden' name='term' value='" . htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') . "'>";
                                echo "<input type='text' class='form-control' name='marks' value='" . htmlspecialchars(mark_box($pdo, $marks['mark'] ?? null, $student_id, $subject['subject_id'], $assessment_id, $session, $term), ENT_QUOTES, 'UTF-8') . "'" . mark_input_attrs($assessment_type, $marks['mark'] ?? '', $subject['subject']) . " style='width: 70px; margin-bottom: 3px;'>";
                                echo "<button type='submit' class='btn btn-sm btn-secondary' style='width: 70px'>Save</button>";
                                echo "</form>";
                                echo "</td>";
                              }
                              echo mark_sum_cell($pdo, 'student', $student_id, $subject['subject_id'], $class_id, $session, $term) . "</tr>";
                            }
                            ?>
                          </tbody>
                        </table>
</div>
                        <?php } ?>
                        <?php
                      } else {
                        echo "<div class='alert alert-danger'>No subjects found for the student's class.</div>";
                      }
                    } else {
                      echo "<div class='alert alert-danger'>Student not found.</div>";
                    }
                  } else {
                    // Redirect or display an error message if the student ID is not provided
                    echo "<div class='alert alert-danger'>Student ID not provided.</div>";
                  }
                  ?>


                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->

      </div>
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
  <?= mark_limit_script() ?>
</body>

</html>