<?php require_once __DIR__ . '/../../includes/mark-limit.php'; require '../settings.php'; ?>
<?php require_once __DIR__ . '/../../includes/result-class.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Process - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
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

    /* === Marks entry table UI fixes === */
    .marks-table-wrap {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
      border-radius: 8px;
    }

    .marks-table {
      width: 100%;
      min-width: calc(220px + 110px * var(--cols, 4));
      table-layout: fixed;
      border-collapse: separate;
      border-spacing: 0;
    }

    .marks-table thead th {
      position: sticky;
      top: 0;
      z-index: 5;
      background: inherit;
    }

    .marks-table thead th:first-child,
    .marks-table tbody td:first-child {
      position: sticky;
      left: 0;
      z-index: 6;
      background: inherit;
    }

    .marks-table thead th:first-child,
    .marks-table tbody td:first-child {
      width: 220px;
      min-width: 220px;
      max-width: 220px;
      white-space: normal;
      word-break: break-word;
      vertical-align: middle;
    }

    .marks-table thead th:not(:first-child),
    .marks-table tbody td:not(:first-child) {
      width: 110px;
      min-width: 110px;
      text-align: center;
      vertical-align: middle;
    }

    .marks-cell {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
    }

    .marks-input {
      width: 90px !important;
      max-width: 90px;
      text-align: center;
      padding: 6px 8px;
    }

    .marks-btn {
      width: 90px;
      padding: 6px 8px;
      white-space: nowrap;
    }

    /* Subject column styling */
    .subject-cell {
      background: var(--surface); color: var(--text);
      font-weight: 600;
      border-right: 1px solid var(--border);
    }

    /* Make sure sticky keeps color */
    .marks-table tbody td.subject-cell {
      background: var(--surface); color: var(--text);
    }

    /* Make sure sticky keeps color */
    .marks-table thead th.subject-cell {
      background: var(--surface-2);
    }

  
    @media (max-width: 767.98px) {
      .marks-table thead th:first-child, .marks-table tbody td:first-child { width: 130px; min-width: 130px; max-width: 130px; }
      .marks-table { min-width: 0; width: max-content; }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['back' => 'assessments/students.php?class_id=' . (int) ($_REQUEST['class_id'] ?? 0)]); ?>

    <?php rinda_ui_menu(); ?>


    <main role="main" class="main-content">
      <div class="row justify-content-center">
        <div class="col-12">
          <div class="row">
            <div class="col-md-12 my-4">
              <div class="card shadow">
                <div class="card-body">
                  <?php
                  // Inputs
                  $student_id = isset($_REQUEST['student']) ? (int) $_REQUEST['student'] : 0;
                  $class_id = isset($_REQUEST['class_id']) ? (int) $_REQUEST['class_id'] : 0;

                  if ($student_id <= 0 || $class_id <= 0) {
                    echo "<div class='alert alert-danger'>Student ID not provided.</div>";
                  } else {
                    try {
                      // Teacher must be assigned to this class
                      $qAssigned = "SELECT 1 FROM assigned_classes WHERE teacher_id = :tid AND class_id = :cid LIMIT 1";
                      $sAssigned = $pdo->prepare($qAssigned);
                      $sAssigned->bindValue(':tid', (int) $user_id, PDO::PARAM_INT);
                      $sAssigned->bindValue(':cid', (int) $class_id, PDO::PARAM_INT);
                      $sAssigned->execute();
                      $isAssigned = (bool) $sAssigned->fetchColumn();

                      if (!$isAssigned) {
                        echo "<div class='alert alert-danger'>You are not assigned to this class.</div>";
                      } else {

                        // Student must belong to this class (main or second)
                        $qStudent = "
                          SELECT s.id, s.firstName, s.lastName
                          FROM students s
                          WHERE s.id = :sid
                            AND s.status = 1
                            AND (s.class_id = :cid1 OR s.`2ndClass_id` = :cid2)
                          LIMIT 1
                        ";
                        $stStudent = $pdo->prepare($qStudent);
                        $stStudent->bindValue(':sid', $student_id, PDO::PARAM_INT);
                        $stStudent->bindValue(':cid1', $class_id, PDO::PARAM_INT);
                        $stStudent->bindValue(':cid2', $class_id, PDO::PARAM_INT);
                        $stStudent->execute();
                        $student = $stStudent->fetch(PDO::FETCH_ASSOC);

                        if (!$student) {
                          echo "<div class='alert alert-danger'>Student not found in this class.</div>";
                        } else {

                          // Class name
                          $qClass = "SELECT class FROM classes WHERE id = :cid LIMIT 1";
                          $stClass = $pdo->prepare($qClass);
                          $stClass->bindValue(':cid', $class_id, PDO::PARAM_INT);
                          $stClass->execute();
                          $classRow = $stClass->fetch(PDO::FETCH_ASSOC);
                          $className = $classRow ? $classRow['class'] : '';

                          // Subjects
                          $subjects = result_subjects($pdo, $class_id, $session, $term);

                          if (!$subjects) {
                            echo "<div class='alert alert-danger'>No subjects found for the student's class.</div>";
                          } else {

                            // Assessment types
                            $qTypes = "SELECT assessment_id, assessment_type, marks FROM assessment_types WHERE class_id = :cid ORDER BY (TRIM(assessment_type) = 'Exams'), assessment_id";
                            $stTypes = $pdo->prepare($qTypes);
                            $stTypes->bindValue(':cid', $class_id, PDO::PARAM_INT);
                            $stTypes->execute();
                            $assessment_types = $stTypes->fetchAll(PDO::FETCH_ASSOC);

                            if (!$assessment_types) {
                              echo mark_no_types($pdo, $class_id, false);
                            } else {

                              // Preload marks
                              $qAllMarks = "
                                SELECT subject_id, assessment_id, mark
                                FROM assessment_marks
                                WHERE student_id = :sid
                                  AND session = :sess
                                  AND term = :trm
                                ORDER BY id ASC
                              ";
                              $stAllMarks = $pdo->prepare($qAllMarks);
                              $stAllMarks->bindValue(':sid', $student_id, PDO::PARAM_INT);
                              $stAllMarks->bindValue(':sess', $session, PDO::PARAM_STR);
                              $stAllMarks->bindValue(':trm', (int) $term, PDO::PARAM_INT);
                              $stAllMarks->execute();
                              $allMarksRows = $stAllMarks->fetchAll(PDO::FETCH_ASSOC);

                              $marksMap = [];
                              foreach ($allMarksRows as $mr) {
                                $sid = (int) $mr['subject_id'];
                                $aid = (int) $mr['assessment_id'];
                                // First (oldest) row, the same one Save updates.
                                $marksMap[$sid][$aid] ??= $mr['mark'];
                              }
                              ?>
                              <h4 class="card-title">Marks Entry for
                                <?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName'], ENT_QUOTES, 'UTF-8') ?>
                                <?= htmlspecialchars($className, ENT_QUOTES, 'UTF-8') ?>
                              </h4>

                              <?= marks_neighbour_links($pdo, $class_id, $student_id, 'student-assessment.php', ['class_id' => (int) $class_id]) ?>
                              <div class="table-responsive marks-table-wrap">
                                <table class="table table-hover marks-table" style="--cols:<?= count($assessment_types) + 1 ?>">
                                  <thead>
                                    <tr>
                                      <th class="subject-cell">Subject</th>
                                      <?php foreach ($assessment_types as $assessment_type) { ?>
                                        <th><?= htmlspecialchars($assessment_type['assessment_type'], ENT_QUOTES, 'UTF-8') ?><?= mark_max_html($assessment_type) ?></th>
                                      <?php } ?>
                                    <?= mark_sum_head($pdo, $class_id, $session, $term) ?>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <?php
                                    foreach ($subjects as $subject) {
                                      $subId = (int) $subject['subject_id'];
                                      echo "<tr>";
                                      echo "<td class='subject-cell'>" . htmlspecialchars($subject['subject'], ENT_QUOTES, 'UTF-8') . "</td>";

                                      foreach ($assessment_types as $assessment_type) {
                                        $assessment_id = (int) $assessment_type['assessment_id'];
                                        $val = $marksMap[$subId][$assessment_id] ?? '';

                                        echo "<td>";
                                        echo "<form class='add_marks_form'>";
                                        echo "<input type='hidden' name='student_id' value='" . htmlspecialchars((string) $student_id, ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='class_id' value='" . htmlspecialchars((string) $class_id, ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='subject_id' value='" . htmlspecialchars((string) $subId, ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='assessment_id' value='" . htmlspecialchars((string) $assessment_id, ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='session' value='" . htmlspecialchars($session, ENT_QUOTES, 'UTF-8') . "'>";
                                        echo "<input type='hidden' name='term' value='" . htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') . "'>";

                                        echo "<div class='marks-cell'>";
                                        echo "<input type='text' class='form-control marks-input' name='marks' value='" . htmlspecialchars(mark_box($pdo, $val, $student_id, $subId, $assessment_id, $session, $term), ENT_QUOTES, 'UTF-8') . "'" . mark_input_attrs($assessment_type, $val, $subject['subject']) . ">";
                                        echo "<button type='submit' class='btn btn-sm btn-secondary marks-btn'>Save</button>";
                                        echo "</div>";

                                        echo "</form>";
                                        echo "</td>";
                                      }

                                      echo mark_sum_cell($pdo, 'student', $student_id, $subId, $class_id, $session, $term) . "</tr>";
                                    }
                                    ?>
                                  </tbody>
                                </table>
                              </div>
                              <?php
                            }
                          }
                        }
                      }
                    } catch (PDOException $e) {
                      error_log('Mark by student error: ' . $e->getMessage());
                      echo "<div class='alert alert-danger'>Could not load this student's marks. Please try again.</div>";
                      die();
                    }
                  }
                  ?>
                </div>
              </div>
            </div>
          </div>



        </div>
      </div>
    </main>
  </div>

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

    if ($('.datetimes').length) {
      $('.datetimes').daterangepicker({
        timePicker: true,
        startDate: moment().startOf('hour'),
        endDate: moment().startOf('hour').add(32, 'hour'),
        locale: { format: 'M/DD hh:mm A' }
      });
    }
  </script>

  <script src="../js/apps.js"></script>
  <?= mark_limit_script() ?>
</body>

</html>