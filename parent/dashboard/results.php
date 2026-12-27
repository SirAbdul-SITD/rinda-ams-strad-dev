<?php
require_once('../settings.php');
require_once __DIR__ . '/../../includes/grading.php';
require_once __DIR__ . '/../../includes/result-highest.php';
require_once __DIR__ . '/../../includes/result-class.php';
require_once __DIR__ . '/../../includes/result-teacher.php';
require_once __DIR__ . '/../../includes/result-print.php';
require_once __DIR__ . '/../../includes/result-release.php';
$GRADING = grading_scale($pdo);
$GRADE_BEST_CA = grading_best_ca($pdo);


if (!isset($_POST['id'])) {
  header("Location: past-results.php");
  exit;
} else {
  $id = (int) $_POST['id'];
}
// A parent may only see the results of their own children.
$own = $pdo->prepare("SELECT COUNT(*) FROM parent_student WHERE parent_id = ? AND student_id = ? AND status = 1");
$own->execute([$user_id, (int) $id]);
if (!$own->fetchColumn()) {
  header("Location: past-results.php");
  exit;
}

// Without a session and term there is no result to show: let the parent pick them.
if (!is_string($_POST['session'] ?? null) || !in_array((int) ($_POST['term'] ?? 0), [1, 2, 3], true)) {
  header("Location: past-results.php");
  exit;
} else {
  $session = $_POST['session'];
  $term = (int) $_POST['term'];

  if ($term == 1) {
    $term_name = 'First Term';
  } elseif ($term == 2) {
    $term_name = 'Second Term';
  } elseif ($term == 3) {
    $term_name = 'Third Term';
  }
}

// The year exactly as the school wrote it, so another spelling can't slip past the check below.
$known = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
$known->execute([$session]);
$session = $known->fetchColumn();
if ($session === false) {
  header("Location: past-results.php");
  exit;
}
$session = (string) $session;

// Results the school has not released yet (Assessments > Release Results).
$kid = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?');
$kid->execute([$id]);
$kid = $kid->fetch(PDO::FETCH_ASSOC);
if (!release_open($pdo, $kid ? result_term_classes($pdo, $kid, $session, $term)['class_id'] : 0, $session, $term)) {
  $_SESSION['results_wait'] = ($kid ? trim((string) $kid['firstName']) . "'s" : 'The') . " $term_name $session results are not out yet. The school will tell you when they are ready.";
  header("Location: past-results.php");
  exit;
}




?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content=" initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Results | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
  </style>
  <?= result_print_css() ?>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?= result_print_heading($school_name, $term_name, $session) ?>
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center">
              <div class="col">
                <h2 class="page-title no-print">Result</h2>
              </div>
            </div>
            <?php


            // // SQL query to fetch student results data 
            $sql = "SELECT * FROM result_info WHERE student_id = :id AND term = :term AND session = :session";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':term', $term);
            $stmt->bindParam(':session', $session);
            $stmt->execute();
            $result_info = $stmt->fetch(PDO::FETCH_ASSOC);


            // SQL query to fetch student data based on admission number
            $sql = "SELECT s.*, c.class, c.section_id
        FROM students s
        INNER JOIN classes c ON s.class_id = c.id
        WHERE s.id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            // Past session/term: use the class(es) the student was in then (includes/result-class.php).
            $RC = $student ? result_term_classes($pdo, $student, $session, $term) : ['past' => false, 'from_marks' => false];
            if ($student) {
              $student = result_apply_term_classes($student, $RC);
            }
            $RESULT_PAST = !empty($RC['past']);


            if ($session === '2023/2024' && empty($RC['from_marks'])) {
              $currentClassId = $student['class_id'];
              $currentClass = $student['class'];
              $currentSectionId = $student['section_id'];

              // Initialize the previousClassId as the currentClassId (fallback)
              $previousClassId = $currentClassId;

              // Define the general class order
              $classOrder = [
                1, 2, 19, 20, 3, 4, 5, 6, 7, 8, 9
              ];

              // Define the special order for section 3 classes
              $specialClassOrder = [10, 11, 12, 13, 14, 15, 16, 17, 22];

              // Determine the previous class ID based on the current section ID
              if ($currentSectionId == 3) {
                // Handle section 3 classes
                $currentIndex = array_search($currentClassId, $specialClassOrder);
                if ($currentIndex !== false && $currentIndex > 0) {
                  $previousClassId = $specialClassOrder[$currentIndex - 1];
                }
              } else {
                // Handle general class order
                $currentIndex = array_search($currentClassId, $classOrder);
                if ($currentIndex !== false && $currentIndex > 0) {
                  $previousClassId = $classOrder[$currentIndex - 1];
                }
              }
            } else {
              $previousClassId = $student['class_id'];
            }






            function displayIfEmpty($value)
            {
              return empty($value) ? ": —" : ': ' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }

            // Check if student data exists
            if ($student) {
              // Output the student data in the form
            ?>
              <div class="row">
                <div class="col-md-12" id="studentInfoWindow">
                  <div class="card profile shadow">
                    <div class="card-body">

                      <div class="row align-items-center">
                        <div class="col-12 col-md-3 text-center mb-5">
                          <span class="avatar avatar-xl mb-2">
                            <?php
                            if ($student['photo'] == null) {
                              if ($student['gender'] == 'female') { ?>
                                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/2.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                              <?php } else { ?>
                                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/1.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                              <?php }
                            } else { ?>
                              <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/<?= htmlspecialchars(rawurlencode((string) $student['photo']), ENT_QUOTES, 'UTF-8') ?>" alt="Profile picture" class="avatar-img rounded-circle">
                            <?php } ?>
                          </span>
                          <div class="col-12">
                            <h5 class="mt-3 student-name">
                              <?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>
                            <p class="mt-3"><span class="badge badge-dark student-grade">
                                <?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>
                              </span></p>

                          </div>
                        </div>

                        <div class="col">

                          <div class="row mb-4">
                            <div class="col-md-7">
                              <div class="row">
                                <p class="text-muted">Class </p>
                                <p class="student-class">
                                  <?= displayIfEmpty($student['class'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Term </p>
                                <p class="student-gender">
                                  <?= displayIfEmpty($term_name); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Total School Days </p>
                                <p class="student-dob">
                                  <?= displayIfEmpty($days_opened); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Height At The Begining Of Term </p>
                                <p class="student-religion">
                                  <?= displayIfEmpty($result_info['start_height'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Weight At The Begining Of Term </p>
                                <p class="student-blood-group">
                                  <?= displayIfEmpty($result_info['start_weight'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Class Teacher </p>
                                <p class="student-height">
                                  <?php
                                  $class_id = $student['class_id'];
                                  echo displayIfEmpty(result_class_teacher_name($pdo, $class_id, 1, $session, $term, $RESULT_PAST));

                                  ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Award </p>
                                <p class="student-weight">
                                  <?= displayIfEmpty($result_info['award'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Significant Contribution </p>
                                <p class="student-disorder">
                                  <?= displayIfEmpty($result_info['contributions'] ?? ''); ?>
                                </p>
                              </div>
                            </div>
                            <div class="col">
                              <div class="row">
                                <p class="text-muted">Number In Class </p>
                                <p class="student-email">
                                  <?php
                                  $class_id = $student['class_id'];
                                  $count = "SELECT * FROM `students` WHERE `class_id` = :class_id AND status = 1";
                                  $stmt = $pdo->prepare($count);
                                  $stmt->bindParam(':class_id', $class_id);
                                  $stmt->execute();
                                  $row_count = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                  echo displayIfEmpty($RESULT_PAST ? result_class_size($pdo, $class_id, $session, $term, true) : count($row_count));

                                  ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Session </p>
                                <p class="student-phone">
                                  <?= displayIfEmpty($session); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Total Days Present </p>
                                <p class="student-admitted-term">
                                  <?= displayIfEmpty($result_info['days_present'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Height At The End Of Term </p>
                                <p class="student-admitted-session">
                                  <?= displayIfEmpty($result_info['end_height'] ?? ''); ?>
                                </p>
                              </div>

                              <div class="row">
                                <p class="text-muted">Weight At The End Of Term </p>
                                <p class="student-address">
                                  <?= displayIfEmpty($result_info['end_weight'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Class Teacher Assisstant </p>
                                <p class="student-city">
                                  <?php
                                  $class_id = $student['class_id'];
                                  echo displayIfEmpty(result_class_teacher_name($pdo, $class_id, 2, $session, $term, $RESULT_PAST));

                                  ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Office Held </p>
                                <p class="student-state">
                                  <?= displayIfEmpty($result_info['office_held'] ?? ''); ?>
                                </p>
                              </div>

                            </div>
                          </div>
                          <div class="row ">
                            <div class="row mb-2">


                              <span class="m-1">
                                <button href="./#" data-toggle="modal" data-target=".gradingModal" class="btn mb-2 btn-outline-secondary">Grading System</button>
                              </span>

                              <span class="m-1">
                                <button href="./#" data-toggle="modal" data-target=".pastResults" class="btn mb-2 btn-outline-success">Browse Past Results</button>
                              </span>
                              <span class="m-1">
                                <button href="./#" data-toggle="modal" data-target=".resultComment" class="btn mb-2 btn-outline-success">Facilitators Remarks</button>
                              </span>
                              <?= result_print_button() ?>

                            </div>
                          </div>
                        </div>


                      <?php
                    } else {
                      // If student data not found, display a message
                      echo "Student data not found.";
                    }
                      ?>

                      </div>

                    </div> <!-- / .row- -->
                  </div> <!-- / .card-body - -->
                </div> <!-- / .card- -->
              </div>
          </div> <!-- / .col- -->

          <!--<div class="row my-4">-->
          <!-- Small table -->
          <div class="col-md-12 mb-3 mt-3">
            <div class="card shadow">
              <div class="card-body">

                <table class="table table-borderless table-hover" data-sum="TOTAL MARKS,SUBJECT GRADE" data-sum-none="No marks yet">
                  <thead>
                    <tr>
                      <th>SUBJECTS</th>

                      <?php for ($ci = 1; $ci <= $GRADE_BEST_CA; $ci++): ?><th>CA <?= $ci ?></th><?php endfor; ?>
                      <?php
                      $exams = 'Exams';
                      $query_check_assessment_type = "SELECT * FROM assessment_types WHERE class_id = :class_id AND assessment_type = :exams";
                      $stmt_check_assessment_type = $pdo->prepare($query_check_assessment_type);
                      $stmt_check_assessment_type->bindParam(':class_id', $previousClassId);
                      $stmt_check_assessment_type->bindParam(':exams', $exams);
                      $stmt_check_assessment_type->execute();
                      $assessment_type = $stmt_check_assessment_type->fetch(PDO::FETCH_ASSOC);
                      echo "<th>" . htmlspecialchars((string) ($assessment_type['assessment_type'] ?? $exams), ENT_QUOTES, 'UTF-8') . "</th>";

                      ?>
                      <th>TOTAL MARKS</th>
                      <th>SUBJECT GRADE</th>
                      <th>HIGHEST SCORE</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $class_id = $student['class_id'];
                    // Query to fetch subjects for the class
                    $subjects = result_subjects($pdo, $previousClassId, $session, $term, $id);

                    // Loop through subjects
                    foreach ($subjects as $subject) {
                      $subject_id = $subject['id'];
                      echo "<tr class='text-center'>";
                      echo "<td class='text-left'>" . htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8') . "</td>";

                      // Query to fetch the best 4 CA marks for the subject and student
                      $query_ca_marks = "SELECT m.mark FROM assessment_marks m
                                               INNER JOIN assessment_types t ON m.assessment_id = t.assessment_id
                                               WHERE m.student_id = :student_id 
                                               AND m.subject_id = :subject_id 
                                               AND m.session = :session
                                               AND m.term = :term
                                               AND t.assessment_type != :exams
                                               ORDER BY m.mark DESC LIMIT " . (int) $GRADE_BEST_CA;
                      $stmt_ca_marks = $pdo->prepare($query_ca_marks);
                      $stmt_ca_marks->bindParam(':student_id', $id);
                      $stmt_ca_marks->bindParam(':subject_id', $subject_id);
                      $stmt_ca_marks->bindParam(':session', $session);
                      $stmt_ca_marks->bindParam(':term', $term);
                      $stmt_ca_marks->bindParam(':exams', $exams);
                      $stmt_ca_marks->execute();
                      $ca_marks = $stmt_ca_marks->fetchAll(PDO::FETCH_ASSOC);

                      // Display the best 4 CA marks
                      $total_ca_marks = 0;
                      foreach ($ca_marks as $ca_mark) {
                        echo "<td>" . $ca_mark['mark'] . "</td>";
                        $total_ca_marks += $ca_mark['mark'];
                      }

                      // Fill in empty cells if there are less than 4 CA marks
                      for ($i = count($ca_marks); $i < $GRADE_BEST_CA; $i++) {
                        echo "<td></td>";
                      }

                      // Query to fetch the exam mark for the subject and student
                      $query_exam_mark = "SELECT m.mark FROM assessment_marks m
                                                INNER JOIN assessment_types t ON m.assessment_id = t.assessment_id
                                                WHERE m.student_id = :student_id 
                                                AND m.subject_id = :subject_id 
                                                AND m.session = :session
                                                AND m.term = :term
                                                AND t.assessment_type = :exams";
                      $stmt_exam_mark = $pdo->prepare($query_exam_mark);
                      $stmt_exam_mark->bindParam(':student_id', $id);
                      $stmt_exam_mark->bindParam(':subject_id', $subject_id);
                      $stmt_exam_mark->bindParam(':session', $session);
                      $stmt_exam_mark->bindParam(':term', $term);
                      $stmt_exam_mark->bindParam(':exams', $exams);
                      $stmt_exam_mark->execute();
                      $exam_mark = $stmt_exam_mark->fetch(PDO::FETCH_ASSOC);

                      $exam_mark_value = $exam_mark ? $exam_mark['mark'] : 0;
                      // A subject with no marks yet is left blank, as on the broadsheet, not graded as zero.
                      $no_marks = !$ca_marks && !$exam_mark;
                      echo "<td>" . ($no_marks ? '' : $exam_mark_value) . "</td>";

                      // Calculate and display the total marks
                      $total_marks = $total_ca_marks + $exam_mark_value;
                      echo "<td>" . ($no_marks ? '' : $total_marks) . "</td>";

                      // 			// Determine and display subject grade based on total marks
                      echo "<td class='text-left'>";
                      echo $no_marks ? '&mdash;' : grade_label($total_marks, $GRADING);
                      echo "</td>";





                      // Highest total in the class for this subject (one query per class, see includes/result-highest.php).
                      $max_total_marks = result_highest_score($pdo, $RESULT_PAST ? 'subjects' : 'main', $class_id, $subject_id, $session, $term, $exams, (int) $GRADE_BEST_CA);
                      echo "<td>" . $max_total_marks . "</td>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <!--</div>-->

          <?php
          if (!empty($student['2ndClass_id'])) {

            if ($session === '2023/2024' && empty($RC['from_marks'])) {
              $currentClassId = $student['2ndClass_id'];
              // $currentClass = $student['class'];
              $currentSectionId = 3;

              // Initialize the previousClassId as the currentClassId (fallback)
              $islamiyyaClass_id = $currentClassId;

              // Define the general class order
              $classOrder = [
                1, 2, 19, 20, 3, 4, 5, 6, 7, 8, 9
              ];

              // Define the special order for section 3 classes
              $specialClassOrder = [10, 11, 12, 13, 14, 15, 16, 17, 22];

              // Determine the previous class ID based on the current section ID
              if ($currentSectionId == 3) {
                // Handle section 3 classes
                $currentIndex = array_search($currentClassId, $specialClassOrder);
                if ($currentIndex !== false && $currentIndex > 0) {
                  $islamiyyaClass_id = $specialClassOrder[$currentIndex - 1];
                }
              } else {
                // Handle general class order
                $currentIndex = array_search($currentClassId, $classOrder);
                if ($currentIndex !== false && $currentIndex > 0) {
                  $islamiyyaClass_id = $classOrder[$currentIndex - 1];
                }
              }
            } else {
              $islamiyyaClass_id = $student['2ndClass_id'];
            }

          ?>

            <!--<div class="row">-->
            <!-- Small table -->

            <div class="col-md-12">
              <div class="card shadow">
                <div class="card-body">

                  <table class="table table-borderless table-hover" data-sum="TOTAL MARKS,SUBJECT GRADE" data-sum-none="No marks yet">
                    <thead>
                      <tr>
                        <th>SUBJECTS</th>

                        <?php for ($ci = 1; $ci <= $GRADE_BEST_CA; $ci++): ?><th>CA <?= $ci ?></th><?php endfor; ?>
                        <?php
                        $exams = 'Exams';
                        $query_check_assessment_type = "SELECT * FROM assessment_types WHERE class_id = :class_id AND assessment_type = :exams";
                        $stmt_check_assessment_type = $pdo->prepare($query_check_assessment_type);
                        $stmt_check_assessment_type->bindParam(':class_id', $islamiyyaClass_id);
                        $stmt_check_assessment_type->bindParam(':exams', $exams);
                        $stmt_check_assessment_type->execute();
                        $assessment_type = $stmt_check_assessment_type->fetch(PDO::FETCH_ASSOC);
                        echo "<th>" . htmlspecialchars((string) ($assessment_type['assessment_type'] ?? $exams), ENT_QUOTES, 'UTF-8') . "</th>";

                        ?>
                        <th>TOTAL MARKS</th>
                        <th>SUBJECT GRADE</th>
                        <th>HIGHEST SCORE</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php

                      // Query to fetch subjects for the class
                      $subjects = result_subjects($pdo, $islamiyyaClass_id, $session, $term, $id);

                      // Loop through subjects
                      foreach ($subjects as $subject) {
                        $subject_id = $subject['id'];
                        echo "<tr class='text-center'>";
                        echo "<td class='text-left'>" . htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8') . "</td>";

                        // Query to fetch the best 4 CA marks for the subject and student
                        $query_ca_marks = "SELECT m.mark FROM assessment_marks m
                                               INNER JOIN assessment_types t ON m.assessment_id = t.assessment_id
                                               WHERE m.student_id = :student_id 
                                               AND m.subject_id = :subject_id 
                                               AND m.session = :session
                                               AND m.term = :term
                                               AND t.assessment_type != :exams
                                               ORDER BY m.mark DESC LIMIT " . (int) $GRADE_BEST_CA;
                        $stmt_ca_marks = $pdo->prepare($query_ca_marks);
                        $stmt_ca_marks->bindParam(':student_id', $id);
                        $stmt_ca_marks->bindParam(':subject_id', $subject_id);
                        $stmt_ca_marks->bindParam(':session', $session);
                        $stmt_ca_marks->bindParam(':term', $term);
                        $stmt_ca_marks->bindParam(':exams', $exams);
                        $stmt_ca_marks->execute();
                        $ca_marks = $stmt_ca_marks->fetchAll(PDO::FETCH_ASSOC);

                        // Display the best 4 CA marks
                        $total_ca_marks = 0;
                        foreach ($ca_marks as $ca_mark) {
                          echo "<td>" . $ca_mark['mark'] . "</td>";
                          $total_ca_marks += $ca_mark['mark'];
                        }

                        // Fill in empty cells if there are less than 4 CA marks
                        for ($i = count($ca_marks); $i < $GRADE_BEST_CA; $i++) {
                          echo "<td></td>";
                        }

                        // Query to fetch the exam mark for the subject and student
                        $query_exam_mark = "SELECT m.mark FROM assessment_marks m
                                                INNER JOIN assessment_types t ON m.assessment_id = t.assessment_id
                                                WHERE m.student_id = :student_id 
                                                AND m.subject_id = :subject_id 
                                                AND m.session = :session
                                                AND m.term = :term
                                                AND t.assessment_type = :exams";
                        $stmt_exam_mark = $pdo->prepare($query_exam_mark);
                        $stmt_exam_mark->bindParam(':student_id', $id);
                        $stmt_exam_mark->bindParam(':subject_id', $subject_id);
                        $stmt_exam_mark->bindParam(':session', $session);
                        $stmt_exam_mark->bindParam(':term', $term);
                        $stmt_exam_mark->bindParam(':exams', $exams);
                        $stmt_exam_mark->execute();
                        $exam_mark = $stmt_exam_mark->fetch(PDO::FETCH_ASSOC);

                        $exam_mark_value = $exam_mark ? $exam_mark['mark'] : 0;
                        // A subject with no marks yet is left blank, as on the broadsheet, not graded as zero.
                        $no_marks = !$ca_marks && !$exam_mark;
                        echo "<td>" . ($no_marks ? '' : $exam_mark_value) . "</td>";

                        // Calculate and display the total marks
                        $total_marks = $total_ca_marks + $exam_mark_value;
                        echo "<td>" . ($no_marks ? '' : $total_marks) . "</td>";

                        // 			// Determine and display subject grade based on total marks
                        echo "<td class='text-left'>";
                        echo $no_marks ? '&mdash;' : grade_label($total_marks, $GRADING);
                        echo "</td>";





                        // Initialize variables for tracking the highest total marks and the student with those marks
                        // Highest total in the class for this subject (one query per class, see includes/result-highest.php).
                      $max_total_marks = result_highest_score($pdo, $RESULT_PAST ? 'subjects' : 'second', $islamiyyaClass_id, $subject_id, $session, $term, $exams, (int) $GRADE_BEST_CA);
                      echo "<td>" . $max_total_marks . "</td>";
                      }
                      ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <!--</div>-->

          <?php  } ?>



          <?= $student ? result_print_remarks($result_info) : '' ?>
        </div> <!-- .col-12 -->
      </div> <!-- .row -->
  </div> <!-- .container-fluid -->


  <!-- GradingModal -->
  <div class="modal fade gradingModal modal-popup" id="gradingModal" tabindex="-1" role="dialog" aria-labelledby="Grading System" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="exampleModalLabel">Grading system</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body m2">
          <table class="table table-sm mb-0 no-stack grade-key"><thead><tr><th>Marks</th><th>Grade</th></tr></thead><tbody>
              <?php foreach ($GRADING as $gb): ?><tr><td><?= htmlspecialchars(grade_range_label($gb)) ?></td><td><strong><?= htmlspecialchars($gb['grade']) ?></strong><?= trim((string) $gb['remark']) !== '' ? ' (' . htmlspecialchars($gb['remark']) . ')' : '' ?></td></tr><?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary w-100" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Past Results -->
  <div class="modal fade pastResults modal-popup" id="pastResults" tabindex="-1" role="dialog" aria-labelledby="Past Results" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="exampleModalLabel">View Past Results</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="view-past-result" method="POST" action="">
          <div class="modal-body">
            <div class="row col-12">
              <div class="col-md-6">
                <div class="form-group mb-3">
                  <label for="sessions">Session</label>
                  <select class="form-control select1" required name="session">
                    <?php
                    $query = "SELECT session FROM sessions ORDER BY session DESC";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute();
                    $db_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (count($db_sessions) < 1) {
                      echo '<option value="" selected disabled>No Previous Session Exist</option>';
                    } else {
                      echo "<option value='' selected>Select Session</option>";
                      foreach ($db_sessions as $db_session) :
                        $past_sessions = $db_session['session'];
                        echo "<option value='" . htmlspecialchars((string) $past_sessions, ENT_QUOTES) . "'>" . htmlspecialchars((string) $past_sessions) . " Session</option>";
                      endforeach;
                    }
                    ?>
                  </select>
                </div>

              </div> <!-- /.col -->
              <div class="col-md-6">
                <div class="form-group mb-3">
                  <label for="award">Term</label>
                  <select class="form-control select1" required name="term">
                    <option value="" selected disabled>Select Term</option>
                    <option value="1">First Term</option>
                    <option value="2">Second Term</option>
                    <option value="3">Third Term</option>
                  </select>
                </div>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string) $id, ENT_QUOTES) ?>">

              </div> <!-- /.col -->
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn mb-2 btn-primary w-100">View results</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Comments -->
  <div class="modal fade resultComment modal-popup" id="resultComment" tabindex="-1" role="dialog" aria-labelledby="Past Results" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="exampleModalLabel">View Past Results</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label for="class_teacher">Class Teacher's Comment</label>
                <textarea id="class_teacher" name="class_teacher" class="form-control" disabled required><?= htmlspecialchars((string) ($result_info['class_teacher'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label for="islamiyya_teacher">Islamiyya Teacher's Comment</label>
                <textarea id="islamiyya_teacher" name="islamiyya_teacher" class="form-control" disabled required><?= htmlspecialchars((string) ($result_info['islamiyya_teacher'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label for="primary_head">Head Of Primary's Comment</label>
                <textarea id="primary_head" name="primary_head" class="form-control" disabled required><?= htmlspecialchars((string) ($result_info['primary_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label for="islamiyya_head">Head Of Islamiyya's Comment</label>
                <textarea id="islamiyya_head" name="islamiyya_head" class="form-control" disabled required><?= htmlspecialchars((string) ($result_info['islamiyya_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label for="school_head">Head Of School Comment</label>
                <textarea id="school_head" name="school_head" class="form-control" disabled required><?= htmlspecialchars((string) ($result_info['school_head'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>






  <!-- Notification Modal -->
  <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>

  <!-- Menu Modal -->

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
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/jquery.mask.min.js'></script>



  <script>
    //Function to display a popup message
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

      setTimeout(function() {
        popup.remove();
      }, 5000);
    }




  </script>
  <script>
    $('.select2').select2({
      theme: 'bootstrap4',
    });
    $('.select2-multi').select2({
      multiple: true,
      theme: 'bootstrap4',
    });
    $('.drgpicker').daterangepicker({
      singleDatePicker: true,
      timePicker: false,
      showDropdowns: true,
      locale: {
        format: 'MM/DD/YYYY'
      }
    });
    $('.time-input').timepicker({
      'scrollDefault': 'now',
      'zindex': '9999' /* fix modal open */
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
    var start = moment().subtract(29, 'days');
    var end = moment();

    function cb(start, end) {
      $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
    }
    $('#reportrange').daterangepicker({
      startDate: start,
      endDate: end,
      ranges: {
        'Today': [moment(), moment()],
        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
        'This Month': [moment().startOf('month'), moment().endOf('month')],
        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
      }
    }, cb);
    cb(start, end);
    $('.input-placeholder').mask("00/00/0000", {
      placeholder: "__/__/____"
    });
    $('.input-zip').mask('00000-000', {
      placeholder: "____-___"
    });
    $('.input-money').mask("#.##0,00", {
      reverse: true
    });
    $('.input-phoneus').mask('(000) 000-0000');
    $('.input-mixed').mask('AAA 000-S0S');
    $('.input-ip').mask('0ZZ.0ZZ.0ZZ.0ZZ', {
      translation: {
        'Z': {
          pattern: /[0-9]/,
          optional: true
        }
      },
      placeholder: "___.___.___.___"
    });
    // editor
    var editor = document.getElementById('editor');
    if (editor) {
      var toolbarOptions = [
        [{
          'font': []
        }],
        [{
          'header': [1, 2, 3, 4, 5, 6, false]
        }],
        ['bold', 'italic', 'underline', 'strike'],
        ['blockquote', 'code-block'],
        [{
            'header': 1
          },
          {
            'header': 2
          }
        ],
        [{
            'list': 'ordered'
          },
          {
            'list': 'bullet'
          }
        ],
        [{
            'script': 'sub'
          },
          {
            'script': 'super'
          }
        ],
        [{
            'indent': '-1'
          },
          {
            'indent': '+1'
          }
        ], // outdent/indent
        [{
          'direction': 'rtl'
        }], // text direction
        [{
            'color': []
          },
          {
            'background': []
          }
        ], // dropdown with defaults from theme
        [{
          'align': []
        }],
        ['clean'] // remove formatting button
      ];
      var quill = new Quill(editor, {
        modules: {
          toolbar: toolbarOptions
        },
        theme: 'snow'
      });
    }
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (function() {
      'use strict';
      window.addEventListener('load', function() {
        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        var forms = document.getElementsByClassName('needs-validation');
        // Loop over them and prevent submission
        var validation = Array.prototype.filter.call(forms, function(form) {
          form.addEventListener('submit', function(event) {
            if (form.checkValidity() === false) {
              event.preventDefault();
              event.stopPropagation();
            }
            form.classList.add('was-validated');
          }, false);
        });
      }, false);
    })();
  </script>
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