<?php require_once __DIR__ . '/../../includes/mark-limit.php'; require '../settings.php'; ?>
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

    /* === Marks entry table UI fixes (same as previous) === */
    .marks-table-wrap {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
      border-radius: 8px;
    }

    .marks-table {
      min-width: 1200px;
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
      width: 240px;
      min-width: 240px;
      max-width: 240px;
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

    /* === First column background (Student Name) === */
    .student-cell {
      background: var(--surface); color: var(--text);
      font-weight: 600;
      border-right: 1px solid var(--border);
      position: relative;
    }

    .marks-table tbody td.student-cell {
      background: var(--surface); color: var(--text);
    }

    .marks-table thead th.student-cell {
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
            <div class="col-md-12 my-4">
              <div class="card shadow">
                <div class="card-body">
                  <?php
                  if (isset($_REQUEST['subject'])) {
                    $subject = (int) $_REQUEST['subject'];

                    // Fetch subject + class
                    $query_subjects = "SELECT s.class_id, s.subject, c.class
                                       FROM subjects s
                                       INNER JOIN classes c ON s.class_id = c.id
                                       WHERE s.id = :subject
                                       LIMIT 1";
                    $stmt_subjects = $pdo->prepare($query_subjects);
                    $stmt_subjects->bindValue(':subject', $subject, PDO::PARAM_INT);
                    $stmt_subjects->execute();
                    $subjects_class = $stmt_subjects->fetch(PDO::FETCH_ASSOC);

                    if (!$subjects_class) {
                      echo "<div class='alert alert-danger'>Subject not found.</div>";
                    } else {

                      $class = (int) $subjects_class['class_id'];
                      $class_name = $subjects_class['class'];
                      $subject_name = $subjects_class['subject'];

                      // Only the class teacher or this subject's teacher (set on the subject,
                      // or in assigned_subjects) may enter its marks.
                      $qAssigned = "SELECT 1 FROM assigned_classes WHERE teacher_id = :tid AND class_id = :cid
                                    UNION SELECT 1 FROM subjects WHERE id = :sid AND assigned = :tid2
                                    UNION SELECT 1 FROM assigned_subjects WHERE subject_id = :sid2 AND teacher_id = :tid3
                                    LIMIT 1";
                      $sAssigned = $pdo->prepare($qAssigned);
                      $sAssigned->bindValue(':tid', (int) $user_id, PDO::PARAM_INT);
                      $sAssigned->bindValue(':cid', $class, PDO::PARAM_INT);
                      $sAssigned->bindValue(':sid', $subject, PDO::PARAM_INT);
                      $sAssigned->bindValue(':tid2', (int) $user_id, PDO::PARAM_INT);
                      $sAssigned->bindValue(':sid2', $subject, PDO::PARAM_INT);
                      $sAssigned->bindValue(':tid3', (int) $user_id, PDO::PARAM_INT);
                      $sAssigned->execute();
                      $isAssigned = (bool) $sAssigned->fetchColumn();

                      if (!$isAssigned) {
                        echo "<div class='alert alert-danger'>You are not the teacher of this subject or class.</div>";
                      } else {

                        // Fetch assessment types
                        $query_assessment_types = "SELECT assessment_id, assessment_type, marks
                                                   FROM assessment_types
                                                   WHERE class_id = :class
                                                   ORDER BY assessment_id ASC";
                        $stmt_assessment_types = $pdo->prepare($query_assessment_types);
                        $stmt_assessment_types->bindValue(':class', $class, PDO::PARAM_INT);
                        $stmt_assessment_types->execute();
                        $assessment_types = $stmt_assessment_types->fetchAll(PDO::FETCH_ASSOC);

                        if (!$assessment_types) {
                          echo "<div class='alert alert-danger'>No assessment types found for this class.</div>";
                        } else {

                          // Fetch students (FIXED precedence + backticks for `2ndClass_id`)
                          $query_students = "SELECT DISTINCT id, firstName, lastName
                                             FROM students
                                             WHERE status = 1
                                               AND (class_id = :class1 OR `2ndClass_id` = :class2)
                                             ORDER BY firstName ASC";
                          $stmt_students = $pdo->prepare($query_students);
                          $stmt_students->bindValue(':class1', $class, PDO::PARAM_INT);
                          $stmt_students->bindValue(':class2', $class, PDO::PARAM_INT);
                          $stmt_students->execute();
                          $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

                          if (!$students) {
                            echo "<div class='alert alert-danger'>No students found for this class.</div>";
                          } else {

                            // Preload all marks for this subject/session/term (fixes alignment + AJAX weirdness caused by slow per-cell queries)
                            $qAllMarks = "SELECT student_id, assessment_id, mark
                                          FROM assessment_marks
                                          WHERE subject_id = :sub
                                            AND session = :sess
                                            AND term = :trm
                                          ORDER BY id ASC";
                            $stAllMarks = $pdo->prepare($qAllMarks);
                            $stAllMarks->bindValue(':sub', $subject, PDO::PARAM_INT);
                            $stAllMarks->bindValue(':sess', $session, PDO::PARAM_STR);
                            $stAllMarks->bindValue(':trm', (int) $term, PDO::PARAM_INT);
                            $stAllMarks->execute();
                            $allMarksRows = $stAllMarks->fetchAll(PDO::FETCH_ASSOC);

                            $marksMap = [];
                            foreach ($allMarksRows as $mr) {
                              $sid = (int) $mr['student_id'];
                              $aid = (int) $mr['assessment_id'];
                              // First (oldest) row, the same one Save updates.
                              $marksMap[$sid][$aid] ??= $mr['mark'];
                            }
                            ?>

                            <h4 class="card-title">Marks Entry for <?= htmlspecialchars($subject_name, ENT_QUOTES, 'UTF-8') ?> -
                              <?= htmlspecialchars($class_name, ENT_QUOTES, 'UTF-8') ?>
                            </h4>

                            <div class="table-responsive marks-table-wrap">
                              <table class="table table-hover marks-table">
                                <thead>
                                  <tr>
                                    <th class="student-cell">Student Name</th>
                                    <?php foreach ($assessment_types as $assessment_type) { ?>
                                      <th><?= htmlspecialchars($assessment_type['assessment_type'], ENT_QUOTES, 'UTF-8') ?><?= mark_max_html($assessment_type) ?></th>
                                    <?php } ?>
                                  </tr>
                                </thead>
                                <tbody>
                                  <?php
                                  foreach ($students as $student) {
                                    $student_id = (int) $student['id'];
                                    $student_full = trim(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? ''));

                                    echo "<tr>";
                                    echo "<td class='student-cell'>" . htmlspecialchars($student_full, ENT_QUOTES, 'UTF-8') . "</td>";

                                    foreach ($assessment_types as $assessment_type) {
                                      $assessment_id = (int) $assessment_type['assessment_id'];
                                      $val = $marksMap[$student_id][$assessment_id] ?? '';

                                      echo "<td>";
                                      echo "<form class='add_marks_form'>";
                                      echo "<input type='hidden' name='student_id' value='" . htmlspecialchars((string) $student_id, ENT_QUOTES, 'UTF-8') . "'>";
                                      echo "<input type='hidden' name='subject_id' value='" . htmlspecialchars((string) $subject, ENT_QUOTES, 'UTF-8') . "'>";
                                      echo "<input type='hidden' name='class_id' value='" . htmlspecialchars((string) $class, ENT_QUOTES, 'UTF-8') . "'>";
                                      echo "<input type='hidden' name='assessment_id' value='" . htmlspecialchars((string) $assessment_id, ENT_QUOTES, 'UTF-8') . "'>";
                                      echo "<input type='hidden' name='session' value='" . htmlspecialchars($session, ENT_QUOTES, 'UTF-8') . "'>";
                                      echo "<input type='hidden' name='term' value='" . htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') . "'>";

                                      echo "<div class='marks-cell'>";
                                      echo "<input type='number' step='any' min='0' class='form-control marks-input' name='marks' value='" . htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') . "'" . mark_input_attrs($assessment_type, $val) . ">";
                                      echo "<button type='submit' class='btn btn-sm btn-secondary marks-btn' onclick='toggleButtonClass(this)'>Save</button>";
                                      echo "</div>";

                                      echo "</form>";
                                      echo "</td>";
                                    }

                                    echo "</tr>";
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
                  } else { ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                      <strong>Nothing Selected! Redirecting...</strong>
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                      </button>
                    </div>
                    <?php echo "<script>window.location.href = 'subjects.php'</script>"; ?>
                  <?php } ?>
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


  <script>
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
      setTimeout(function () { popup.remove(); }, success ? 1000 : 5000);
    }

    $(document).ready(function () {
      $('.add_marks_form').submit(function (event) { var form = this;
        event.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
          url: 'save-marks.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
            } else {
              displayPopup(response.message, false); $(form).find('button[type=submit]').removeClass('btn-success').addClass('btn-secondary');
            }
          },
          error: function (xhr, status, error) {
            console.error(xhr.responseText);
          }
        });
      });
    });
  </script>
  <?= mark_limit_script() ?>
</body>

</html>