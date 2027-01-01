<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
require('../settings.php');
$user_id = $_SESSION['user_id'];

set_exception_handler(function ($e) {
  error_log($e->getMessage());
  exit;
});

// --- Enhanced Dashboard Data Queries ---
$staff_id = $_SESSION['user_id'];

// My Students Count - Simplified query
try {
  $my_students_query = "SELECT COUNT(DISTINCT s.id) as count 
                         FROM students s
                         INNER JOIN classes c ON c.id IN (s.class_id, s.`2ndClass_id`)
                         LEFT JOIN assigned_classes a ON c.id = a.class_id
                         WHERE s.status = 1 AND a.teacher_id = :user_id";
  $stmt = $pdo->prepare($my_students_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $my_students_count = $stmt->fetchColumn();
} catch (Exception $e) {
  $my_students_count = 0;
}

// My Subjects Count - Simplified query
try {
  // Same subjects as the My Subjects list (subjects.php): the teacher set on the
  // subject itself or in assigned_subjects.
  $my_subjects_query = "SELECT COUNT(*) as count
                         FROM subjects s
                         INNER JOIN classes c ON s.class_id = c.id
                         WHERE s.status = 1 AND c.status = 1
                           AND (s.assigned = :user_id OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = :user_id2))";
  $stmt = $pdo->prepare($my_subjects_query);
  $stmt->bindValue(':user_id', $user_id);
  $stmt->bindValue(':user_id2', $user_id);
  $stmt->execute();
  $my_subjects_count = $stmt->fetchColumn();
} catch (Exception $e) {
  $my_subjects_count = 0;
}

// My Classes Count
try {
  $my_classes_query = "SELECT COUNT(*) as count FROM assigned_classes WHERE teacher_id = :user_id";
  $stmt = $pdo->prepare($my_classes_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $my_classes_count = $stmt->fetchColumn();
} catch (Exception $e) {
  $my_classes_count = 0;
}

// Today's Attendance - Simplified
try {
  $today = date('Y-m-d');
  $today_attendance_query = "SELECT status FROM staffs_attendance WHERE staff_id = :user_id AND date = :today ORDER BY id DESC LIMIT 1";
  $stmt = $pdo->prepare($today_attendance_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->bindParam(':today', $today);
  $stmt->execute();
  $today_attendance = trim((string) $stmt->fetchColumn()); // '' until the office marks it
} catch (Exception $e) {
  $today_attendance = '';
}

// This Month's Attendance - Simplified
try {
  $current_month = date('Y-m');
  $month_attendance_query = "SELECT COUNT(*) as total, 
                              SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                              SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
                              FROM staffs_attendance 
                              WHERE staff_id = :user_id AND date LIKE :month";
  $stmt = $pdo->prepare($month_attendance_query);
  $stmt->bindParam(':user_id', $user_id);
  $month_param = $current_month . '%';
  $stmt->bindParam(':month', $month_param);
  $stmt->execute();
  $month_attendance = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $month_attendance = ['total' => 0, 'present' => 0, 'absent' => 0];
}

// Pending Assignments - Simplified
try {
  $pending_assignments_query = "SELECT COUNT(*) as count FROM assignments WHERE teacher_id = :user_id AND due_date >= CURDATE()";
  $stmt = $pdo->prepare($pending_assignments_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $pending_assignments = $stmt->fetchColumn();
} catch (Exception $e) {
  $pending_assignments = 0;
}

// Today's lessons, or those of the next day that has any (Super Admin > Timetable)
$lessons = [];
$lessonDay = 0;
try {
  require_once __DIR__ . '/../../includes/timetable.php';
  $grid = timetable_grid($pdo, 'teacher', (int) $user_id);
  for ($i = 0; $i < 7 && !$lessons; $i++) {
    $lessonDay = (int) date('N', strtotime("+$i day"));
    foreach (timetable_periods($pdo) as $p) {
      if (isset($grid[$lessonDay][(int) $p['id']])) {
        $lessons[] = $p + ['entry' => $grid[$lessonDay][(int) $p['id']]];
      }
    }
  }
} catch (Throwable $e) {
  error_log('staff dashboard lessons: ' . $e->getMessage());
}

// My classes: pupils, and whether today's attendance has been marked
$my_classes = [];
try {
  $stmt = $pdo->prepare("SELECT c.id, c.class,
                                (SELECT COUNT(*) FROM students s WHERE c.id IN (s.class_id, s.`2ndClass_id`) AND s.status = 1) AS pupils,
                                (SELECT COUNT(DISTINCT a.student_id) FROM attendance a WHERE a.class_id = c.id AND a.date = ?) AS marked,
                                (SELECT COUNT(DISTINCT a.student_id) FROM attendance a WHERE a.class_id = c.id AND a.date = ? AND a.status = 'Present') AS present
                           FROM classes c
                          WHERE c.status = 1 AND c.id IN (SELECT ac.class_id FROM assigned_classes ac WHERE ac.teacher_id = ?)
                          ORDER BY c.section_id + 0, c.class");
  $stmt->execute([date('Y-m-d'), date('Y-m-d'), (int) $user_id]);
  $my_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  error_log('staff dashboard classes: ' . $e->getMessage());
}

// Homework that came in and still waits for a mark
$to_mark = [];
try {
  require_once __DIR__ . '/../../includes/assignments.php';
  asg_ensure($pdo);
  $stmt = $pdo->prepare("SELECT a.id, a.title, c.class, COUNT(u.id) AS waiting
                           FROM assignments a
                           JOIN assignment_submissions u ON u.assignment_id = a.id
                           JOIN students st ON st.id = u.student_id AND st.status = 1 AND a.class_id IN (st.class_id, st.`2ndClass_id`)
                           LEFT JOIN classes c ON c.id = a.class_id
                           LEFT JOIN assignment_scores x ON x.assignment_id = a.id AND x.student_id = u.student_id
                          WHERE a.teacher_id = ? AND x.score IS NULL AND x.marked_at IS NULL
                          GROUP BY a.id, a.title, c.class ORDER BY a.id DESC LIMIT 5");
  $stmt->execute([(int) $user_id]);
  $to_mark = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  error_log('staff dashboard homework: ' . $e->getMessage());
}

// Pupils who joined this teacher's classes in the last 30 days
try {
  $recent_activities_query = $pdo->prepare("SELECT DISTINCT 'student' as type, s.id, s.admission_no, s.firstName, s.lastName, s.join_date, DATE_FORMAT(s.join_date, '%e %b %Y') as activity_date
                               FROM students s
                               INNER JOIN assigned_classes a ON a.class_id IN (s.class_id, s.`2ndClass_id`)
                               WHERE s.status = 1 AND a.teacher_id = ? AND s.join_date BETWEEN ? AND ?
                               ORDER BY s.join_date DESC, s.id DESC LIMIT 5");
  $recent_activities_query->execute([$user_id, date('Y-m-d', strtotime('-30 days')), date('Y-m-d')]);
  $recent_activities = $recent_activities_query->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $recent_activities = [];
}

// Top performers: marks scored out of the marks possible, for what has been entered this term
// in this teacher's classes. (It used to print a made-up 85% beside the first five names.)
try {
  $performance_query = "SELECT s.id, s.admission_no, s.firstName, s.lastName, c.class, LEAST(100, SUM(m.mark) / SUM(t.marks) * 100) as avg_marks
                         FROM assessment_marks m
                         INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id AND t.marks > 0
                         INNER JOIN students s ON s.id = m.student_id
                         INNER JOIN classes c ON c.id = m.class_id AND c.id IN (s.class_id, s.`2ndClass_id`)
                         WHERE s.status = 1 AND m.session = :session AND m.term = :term
                           AND m.class_id IN (SELECT class_id FROM assigned_classes WHERE teacher_id = :user_id)
                         GROUP BY s.id, s.admission_no, s.firstName, s.lastName, c.id, c.class
                         ORDER BY avg_marks DESC
                         LIMIT 5";
  $stmt = $pdo->prepare($performance_query);
  $stmt->execute([':session' => (string) $curr_session, ':term' => (int) $term, ':user_id' => (int) $user_id]);
  $top_performers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $top_performers = [];
}

// Recent Leave Requests - Simplified
try {
  $leave_requests_query = "SELECT la.*, lc.category AS leave_type FROM leave_applications la
                            LEFT JOIN leave_categories lc ON lc.id = la.category_id
                            WHERE la.staff_id = :user_id
                            ORDER BY la.id DESC LIMIT 5";
  $stmt = $pdo->prepare($leave_requests_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $recent_leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $recent_leaves = [];
}

// Notifications Count - Simplified
try {
  $notifications_query = "SELECT COUNT(*) as count FROM staff_messages
                           WHERE staff_id = :user_id AND is_read = 0";
  $stmt = $pdo->prepare($notifications_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $unread_notifications = $stmt->fetchColumn();
} catch (Exception $e) {
  $unread_notifications = 0;
}

// Latest messages from the school (Super Admin > Messages / HR) for the bell panel
try {
  require_once __DIR__ . '/../../includes/message-send.php';
  msg_ensure($pdo);
  $stmt = $pdo->prepare("SELECT id, subject, message, is_read, created_at, log_id FROM staff_messages
                         WHERE staff_id = ? ORDER BY created_at DESC, id DESC LIMIT 15");
  $stmt->execute([$user_id]);
  $staff_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $staff_messages = [];
}

// --- End Enhanced Dashboard Data Queries ---
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Home - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php
        require_once __DIR__ . '/../../super-admin/includes/dash.php';
        require_once __DIR__ . '/../../includes/notice-board.php';
        $first = trim(explode(' ', trim((string) $full_name))[0]);
        $termName = dash_term_label((int) ($term ?? 1), (string) ($curr_session ?? ''));
        $days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $isToday = $lessonDay === (int) date('N');
        $now = date('H:i:s');
        echo ui_hero(ui_greeting() . ', ' . $first, date('l, j F Y') . ' · ' . $termName,
            '<a class="btn btn-primary" href="mark_attendance.php"><i class="fe fe-check-square" aria-hidden="true"></i> Mark attendance</a>'
            . '<a class="btn" href="../assessments/index.php"><i class="fe fe-edit-3" aria-hidden="true"></i> Enter marks</a>');
        ?>

        <div class="stats is-4 has-phone-home">
          <?= dash_kpi('My students', number_format((int) $my_students_count), 'In my classes', 'users', 'info', 'students.php') ?>
          <?= dash_kpi('My subjects', number_format((int) $my_subjects_count), 'Teaching this term', 'book', 'info', 'subjects.php') ?>
          <?= dash_kpi('My classes', number_format((int) $my_classes_count), 'Class teacher or assistant', 'home', 'info', 'classes.php') ?>
          <?= dash_kpi('Open homework', number_format((int) $pending_assignments), 'Not due yet', 'edit', 'info', '../assessments/assignments.php') ?>
        </div>
        <?php
        // On a phone: the class still to be marked (else the first one), the next lesson, and the homework to mark
        $cards = [];
        $unmarked = array_values(array_filter($my_classes, fn($c) => !(int) $c['marked']));
        if ($c = $unmarked[0] ?? $my_classes[0] ?? null) {
            $more = count($my_classes) > 1 ? ($unmarked ? dash_plural(count($unmarked), 'class', 'classes') . ' to mark' : 'All ' . count($my_classes) . ' classes marked') : '';
            $cards[] = (int) $c['marked']
                ? [$c['class'] . ' today', (int) $c['present'] . ' of ' . (int) $c['marked'], $more ?: dash_plural((int) $c['marked'] - (int) $c['present'], 'student') . ' absent', 'See attendance', 'view_attendance.php']
                : [$c['class'] . ' today', 'Not marked', $more ?: dash_plural((int) $c['pupils'], 'student'), 'Mark attendance', 'mark_attendance.php?class_id=' . (int) $c['id']];
        }
        $coming = $isToday ? array_values(array_filter($lessons, fn($l) => $l['end_time'] > $now)) : $lessons;
        if ($l = $coming[0] ?? null) {
            $cards[] = [$isToday ? ($now >= $l['start_time'] ? 'On now' : 'Next lesson') : 'First lesson on ' . $days[$lessonDay], timetable_time((string) $l['start_time']),
                trim(($l['entry']['subject'] ?: ($l['entry']['note'] ?: 'Lesson')) . ', ' . $l['entry']['class'], ', '), 'My timetable', 'timetable.php'];
        }
        $waiting = (int) array_sum(array_column($to_mark, 'waiting'));
        $cards[] = $waiting ? ['Homework to mark', number_format($waiting), 'Handed in, no mark yet', 'Open homework', '../assessments/assignments.php']
            : ['Open homework', number_format((int) $pending_assignments), 'Not due yet', 'Open homework', '../assessments/assignments.php'];
        if (count($cards) < 3) {
            $cards[] = ['My students', number_format((int) $my_students_count), 'In my classes', 'See students', 'students.php'];
        }
        echo ui_phone_home($cards, [
            ['mark_attendance.php', 'check-square', 'Attendance'],
            ['../assessments/index.php', 'edit-3', 'Marks'],
            ['../assessments/assignments.php', 'edit', 'Homework'],
            ['message-class.php', 'send', 'Message'],
        ]); ?>

        <div class="row">
          <?= dash_card_open($isToday || !$lessons ? "Today's lessons" : "Lessons on {$days[$lessonDay]}", 'col-lg-7', 'timetable.php', 'My timetable') ?>
            <div class="rows">
              <?php if (!$lessons): ?>
                <div><span class="row-ico"><i class="fe fe-clock" aria-hidden="true"></i></span><span class="row-main">No lessons on your timetable yet.</span></div>
              <?php endif; ?>
              <?php foreach ($lessons as $l): $onNow = $isToday && $now >= $l['start_time'] && $now < $l['end_time']; ?>
                <div<?= $onNow ? ' class="is-now"' : '' ?>>
                  <span class="row-time"><?= dash_h(timetable_time((string) $l['start_time'])) ?><small><?= dash_h(timetable_time((string) $l['end_time'])) ?></small></span>
                  <span class="row-main"><strong><?= dash_h($l['entry']['subject'] ?: ($l['entry']['note'] ?: 'Lesson')) ?></strong><small><?= dash_h($l['entry']['class']) ?></small></span>
                  <?php if ($onNow): ?><span class="badge badge-success">Now</span><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?= dash_card_close() ?>

          <?= dash_card_open('Class attendance today', 'col-lg-5', 'view_attendance.php', 'All attendance') ?>
            <div class="rows">
              <?php if (!$my_classes): ?>
                <div><span class="row-ico"><i class="fe fe-home" aria-hidden="true"></i></span><span class="row-main">You are not a class teacher yet.</span></div>
              <?php endif; ?>
              <?php foreach ($my_classes as $c): $done = (int) $c['marked'] > 0; ?>
                <a href="mark_attendance.php?class_id=<?= (int) $c['id'] ?>">
                  <span class="row-ico <?= $done ? 'is-ok' : 'is-warn' ?>"><i class="fe fe-<?= $done ? 'check' : 'clock' ?>" aria-hidden="true"></i></span>
                  <span class="row-main"><strong><?= dash_h($c['class']) ?></strong><small><?= $done ? (int) $c['present'] . ' present of ' . (int) $c['marked'] . ' marked' : dash_plural((int) $c['pupils'], 'pupil') . ', not marked yet' ?></small></span>
                  <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
                </a>
              <?php endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_quick([
              ['../assessments/assignments.php', 'edit', 'Set homework'],
              ['lesson-notes.php', 'book', 'Lesson note'],
              ['message-class.php', 'send', 'Message a class'],
              ['../resources/index.php', 'file-text', 'Share materials'],
              ['../profile/request_leave.php', 'sun', 'Request leave'],
              ['../profile/payslips.php', 'credit-card', 'My payslips'],
          ], 'col-12') ?>
        </div>

        <?php if ($to_mark): ?>
          <section class="block">
            <header class="block-head"><h2>Homework to mark</h2><a href="../assessments/assignments.php">All homework</a></header>
            <div class="rows">
              <?php foreach ($to_mark as $m): ?>
                <a href="../assessments/assignments.php?id=<?= (int) $m['id'] ?>">
                  <span class="row-ico is-accent"><i class="fe fe-inbox" aria-hidden="true"></i></span>
                  <span class="row-main"><strong><?= dash_h($m['title']) ?></strong><small><?= dash_h($m['class']) ?></small></span>
                  <span class="row-end"><strong><?= (int) $m['waiting'] ?></strong> handed in</span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <div class="row">
            <?php if ($top_performers): ?>
              <?= dash_card_open('Best marks so far this term', 'col-lg-7', '../assessments/students.php', 'All results') ?>
                <div class="rows">
                  <?php foreach ($top_performers as $p): ?>
                    <a href="student.php?admission_no=<?= rawurlencode((string) $p['admission_no']) ?>">
                      <?= ui_avatar($p['firstName'] . ' ' . $p['lastName']) ?>
                      <span class="row-main"><strong><?= dash_h($p['firstName'] . ' ' . $p['lastName']) ?></strong><small><?= dash_h($p['class']) ?></small></span>
                      <span class="row-end"><strong><?= round((float) $p['avg_marks']) ?>%</strong></span>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?= dash_card_close() ?>
            <?php endif; ?>
          <?= dash_card_open('My attendance this month', $top_performers ? 'col-lg-5' : 'col-12', '../profile/my_attendance.php', 'Details') ?>
            <div class="block-body">
              <?php $monthTotal = (int) ($month_attendance['total'] ?? 0); $absent = (int) ($month_attendance['absent'] ?? 0); $in = $monthTotal - $absent; ?>
              <?php if ($monthTotal): ?>
                <p class="mb-2"><span class="stat-value d-inline"><?= $in ?></span> of <?= dash_plural($monthTotal, 'day') ?> at work<?= $absent ? ', ' . $absent . ' absent' : '' ?></p>
                <span class="meter d-block"><span style="width:<?= round($in / $monthTotal * 100) ?>%"></span></span>
              <?php else: ?>
                <p class="text-muted mb-0">Nothing marked for you this month yet.</p>
              <?php endif; ?>
              <p class="text-muted small mt-3 mb-0">Today: <?= $today_attendance !== '' ? dash_h(strtolower($today_attendance)) : 'not marked yet' ?></p>
            </div>
          <?= dash_card_close() ?>
        </div>

        <?= notice_board_card($pdo, 'staffs') ?>

        <?php if ($recent_leaves): ?>
          <section class="block">
            <header class="block-head"><h2>My leave requests</h2><a href="../profile/request_leave.php">New request</a></header>
            <div class="rows">
              <?php foreach ($recent_leaves as $leave): $st = strtolower((string) $leave['status']); $d1 = strtotime((string) $leave['start_date']); $d2 = strtotime((string) ($leave['end_date'] ?? '')); ?>
                <div>
                  <span class="row-ico"><i class="fe fe-sun" aria-hidden="true"></i></span>
                  <span class="row-main"><strong><?= dash_h(ucfirst((string) ($leave['leave_type'] ?: 'Leave'))) ?></strong><small><?= $d1 ? date('j M Y', $d1) : '' ?><?= $d2 && $d2 !== $d1 ? ' to ' . date('j M Y', $d2) : '' ?></small></span>
                  <span class="badge badge-<?= $st === 'approved' ? 'success' : ($st === 'pending' ? 'warning' : 'danger') ?>"><?= dash_h(ucfirst((string) $leave['status'])) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($recent_activities): ?>
          <section class="block">
            <header class="block-head"><h2>New pupils in my classes</h2><a href="students.php">All students</a></header>
            <div class="rows">
              <?php foreach ($recent_activities as $p): ?>
                <a href="student.php?admission_no=<?= rawurlencode((string) $p['admission_no']) ?>">
                  <?= ui_avatar($p['firstName'] . ' ' . $p['lastName']) ?>
                  <span class="row-main"><strong><?= dash_h($p['firstName'] . ' ' . $p['lastName']) ?></strong><small><?= $p['activity_date'] ? 'Joined ' . dash_h($p['activity_date']) : '' ?></small></span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Notifications modal -->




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
    $(document).ready(function () {
      // (The 5-minute auto-refresh was removed: it called get_dashboard_data.php,
      // which does not exist in this folder. The figures load with the page.)

      // Initialize tooltips
      $('[data-toggle="tooltip"]').tooltip();

      // Display popup notification function
      window.displayPopup = function (message, success) {
        var popup = $('<div class="popup ' + (success ? 'success' : 'error') + '"><i class="fe ' + (success ? 'fe-check-circle' : 'fe-alert-circle') + '"></i><span>' + message + '</span></div>');
        $('body').append(popup);
        setTimeout(function () {
          popup.fadeOut(500, function () {
            $(this).remove();
          });
        }, 5000);
      };

      // Opening the bell marks the messages as read (staffs/panels.php)

    });
  </script>

  <script src="../js/apps.js"></script>

</body>

</html>