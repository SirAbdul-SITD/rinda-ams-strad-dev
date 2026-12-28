<?php
/**
 * The report card on screen and on plain paper: details, marks, remarks. Shared by parent/dashboard/results.php and student/dashboard/result.php.
 * The page has already checked who is asking and that the term is released, and sets:
 * $resultViewer 'parent' | 'student', $id (that student), $session, $term, $term_name, $school_name, $days_opened, $SCH, $pdo.
 * A student does not see height and weight.
 */
if (!isset($resultViewer, $id)) {
  http_response_code(404);
  exit;
}
require_once __DIR__ . '/../../includes/grading.php';
require_once __DIR__ . '/../../includes/result-highest.php';
require_once __DIR__ . '/../../includes/result-class.php';
require_once __DIR__ . '/../../includes/result-teacher.php';
require_once __DIR__ . '/../../includes/result-print.php';
require_once __DIR__ . '/../../includes/report-card.php';
$GRADING = grading_scale($pdo);
$GRADE_BEST_CA = grading_best_ca($pdo);
$isStudent = $resultViewer !== 'parent';
// A grade as this page shows it: A+ (EXCELLENT), without the quote marks of the shared label.
$gradeText = fn($total) => preg_replace('/^&#0?39;(.*?)&#0?39;/', '$1', grade_label($total, $GRADING));
?>
        <?= result_print_heading($school_name, $term_name, $session) ?>
        <div class="row justify-content-center">
          <div class="col-12">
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
        LEFT JOIN classes c ON s.class_id = c.id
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

            // The details of the report card, for phones: they come after the marks, without the empty ones.
            $details = [];
            if ($student) {
              $class_id = $student['class_id'];
              $details = array_filter([
                'Admission No.' => $student['admission_no'],
                'Total School Days' => $days_opened ?: '',
                'Class Teacher' => result_class_teacher_name($pdo, $class_id, 1, $session, $term, $RESULT_PAST),
                'Class Teacher Assistant' => result_class_teacher_name($pdo, $class_id, 2, $session, $term, $RESULT_PAST),
                'Number In Class' => result_class_size($pdo, $class_id, $session, $term, $RESULT_PAST),
                'Office Held' => $result_info['office_held'] ?? '',
                'Award' => $result_info['award'] ?? '',
                'Significant Contribution' => $result_info['contributions'] ?? '',
                'Height At The Beginning Of Term' => $result_info['start_height'] ?? '',
                'Height At The End Of Term' => $result_info['end_height'] ?? '',
                'Weight At The Beginning Of Term' => $result_info['start_weight'] ?? '',
                'Weight At The End Of Term' => $result_info['end_weight'] ?? '',
              ], fn($v) => trim((string) $v) !== '');
              if ($isStudent) {
                $details = array_filter($details, fn($k) => !preg_match('/^(Height|Weight) /', $k), ARRAY_FILTER_USE_KEY);
              }
            }
            // Check if student data exists
            if ($student) {
              // Output the student data in the form
            ?>
              <div class="phead no-print">
                <div>
                  <h1 class="page-title"><?= ui_e($student['firstName'] . ' ' . $student['lastName']) ?></h1>
                  <p><?= ui_e(implode(' · ', array_filter([trim((string) $student['class']), "$term_name $session"]))) ?>
                    <?php if (!empty($result_info['days_present'])): ?><span class="d-block d-md-none">Days present: <?= ui_e($result_info['days_present']) ?></span><?php endif; ?></p>
                </div>
                <div class="phead-actions">
                  <button type="button" data-toggle="modal" data-target=".resultComment" class="btn btn-primary">Teacher's remarks</button>
                  <?php echo rc_print_button($pdo, $student, $session, $term, '<i class="fe fe-printer" aria-hidden="true"></i> ', $isStudent ? 'result.php' : 'report-card.php', $isStudent ? 'print' : 'child'); ?>
                  <a href="<?= $isStudent ? 'results.php' : "past-results.php?child=$id" ?>" class="btn btn-secondary">Another term</a>
                  <button type="button" data-toggle="modal" data-target=".gradingModal" class="btn btn-secondary">Grading</button>
                </div>
              </div>
              <div class="row d-none d-md-flex d-print-flex">
                <div class="col-md-12" id="studentInfoWindow">
                  <div class="card profile shadow">
                    <div class="card-body">

                      <div class="row align-items-center">
                        <div class="col-12 col-md-3 text-center mb-5">
                          <?php if (($_SESSION['portal'] ?? '') === 'student'): ?>
                          <?= ui_avatar($student['firstName'] . ' ' . $student['lastName'], sp_photo($student), 'xl') ?>
                          <?php else: ?>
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
                          <?php endif; ?>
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
<?php if (!$isStudent): ?>
                              <div class="row">
                                <p class="text-muted">Height At The Beginning Of Term </p>
                                <p class="student-religion">
                                  <?= displayIfEmpty($result_info['start_height'] ?? ''); ?>
                                </p>
                              </div>
                              <div class="row">
                                <p class="text-muted">Weight At The Beginning Of Term </p>
                                <p class="student-blood-group">
                                  <?= displayIfEmpty($result_info['start_weight'] ?? ''); ?>
                                </p>
                              </div>
<?php endif; ?>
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
<?php if (!$isStudent): ?>
                              <div class="row">
                                <p class="text-muted">Height At The End Of Term </p>
                                <p class="student-admitted-session">
                                  <?= displayIfEmpty($result_info['end_height'] ?? ''); ?>
                                </p>
                              </div>
<?php endif; ?>

<?php if (!$isStudent): ?>
                              <div class="row">
                                <p class="text-muted">Weight At The End Of Term </p>
                                <p class="student-address">
                                  <?= displayIfEmpty($result_info['end_weight'] ?? ''); ?>
                                </p>
                              </div>
<?php endif; ?>
                              <div class="row">
                                <p class="text-muted">Class Teacher Assistant </p>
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
                      echo $no_marks ? '&mdash;' : $gradeText($total_marks);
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
                        echo $no_marks ? '&mdash;' : $gradeText($total_marks);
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



          <?php if ($details): ?>
            <div class="col-md-12 d-md-none no-print mt-3">
              <section class="block px-3"><details class="fold border-0">
                <summary>More details</summary>
                <dl class="kv">
                  <?php foreach ($details as $label => $value): ?>
                    <dt><?= ui_e($label) ?></dt><dd><?= ui_e($value) ?></dd>
                  <?php endforeach; ?>
                </dl>
              </details></section>
            </div>
          <?php endif; ?>
          <?= $student ? result_print_remarks($result_info) : '' ?>
        </div> <!-- .col-12 -->
      </div> <!-- .row -->
<?php if (!$isStudent): ?>
  </div> <!-- .container-fluid -->
<?php endif; ?>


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

  <!-- Comments -->
  <div class="modal fade resultComment modal-popup" id="resultComment" tabindex="-1" role="dialog" aria-labelledby="resultCommentTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="resultCommentTitle">Teacher's remarks</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <?php
          $remarks = array_filter([
            "Class Teacher's Comment" => $result_info['class_teacher'] ?? '',
            "Islamiyya Teacher's Comment" => $result_info['islamiyya_teacher'] ?? '',
            "Head Of Primary's Comment" => $result_info['primary_head'] ?? '',
            "Head Of Islamiyya's Comment" => $result_info['islamiyya_head'] ?? '',
            'Head Of School Comment' => $result_info['school_head'] ?? '',
          ], fn($v) => trim((string) $v) !== '');
          foreach ($remarks as $label => $text): ?>
            <p class="text-muted mb-1"><?= ui_e($label) ?></p>
            <p><?= nl2br(ui_e($text)) ?></p>
          <?php endforeach; ?>
          <?php if (!$remarks): ?><p class="mb-0">There are no remarks for this term yet.</p><?php endif; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
