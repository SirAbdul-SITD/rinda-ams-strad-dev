<?php 
require('../settings.php'); 
$page_title = "Dashboard | " . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php
        require_once __DIR__ . '/../../super-admin/includes/dash.php';
        require_once __DIR__ . '/../../includes/notice-board.php';
        require_once __DIR__ . '/../../includes/assignments.php';
        require_once __DIR__ . '/../../includes/student-photo.php';
        require_once __DIR__ . '/../includes/own-timeline.php';

        // Own, active children (parent_student link)
        $kids = dash_rows($pdo, "SELECT DISTINCT s.id, s.firstName, s.lastName, s.admission_no, s.photo, s.gender, c.class
                                   FROM students s JOIN parent_student p ON p.student_id = s.id LEFT JOIN classes c ON c.id = s.class_id
                                  WHERE p.parent_id = ? AND p.status = 1 AND s.status = 1 ORDER BY s.firstName", [(int) $user_id]);
        // What is still owed: the same rule as the school's own finance pages
        $bills = dash_rows($pdo, "SELECT i.student_id, i.amount, i.paid_amount, i.status
                                    FROM fees_invoices i JOIN students s ON s.id = i.student_id AND s.status = 1
                                   WHERE i.amount != 0 AND i.student_id IN (SELECT ps.student_id FROM parent_student ps WHERE ps.parent_id = ? AND ps.status = 1)", [(int) $user_id]);
        $owed = [];
        foreach ($bills as $b) {
            if ($b['status'] === 'Paid' || $b['status'] === 'Paid (Discounted)') continue;
            $left = max(0.0, (float) $b['amount'] - (float) $b['paid_amount']);
            if ($left > 0) {
                $owed[(int) $b['student_id']]['sum'] = ($owed[(int) $b['student_id']]['sum'] ?? 0) + $left;
                $owed[(int) $b['student_id']]['n'] = ($owed[(int) $b['student_id']]['n'] ?? 0) + 1;
            }
        }
        // plus this year's unpaid school services (meals, shuttle, IEP, shadow teacher), which are not invoices
        require_once __DIR__ . '/../../includes/service-plans.php';
        $svcCount = 0;
        foreach (service_charges($pdo, ['students' => array_column($kids, 'id'), 'session' => (string) ($curr_session ?? '')]) as $c) {
            if ($c['owed'] > 0) {
                $owed[$c['student_id']]['sum'] = ($owed[$c['student_id']]['sum'] ?? 0) + $c['owed'];
                $svcCount++;
            }
        }
        $owedSum = array_sum(array_column($owed, 'sum'));
        $owedCount = array_sum(array_column($owed, 'n'));
        // Homework not handed in yet and not past its date
        $homework = [];
        try {
            asg_ensure($pdo);
            foreach (asg_parent_children($pdo, (int) $user_id) as $k) {
                foreach ($k['assignments'] as $a) {
                    if ($a['due_date'] && $a['due_date'] >= date('Y-m-d') && !$a['sub_id'] && $a['my_score'] === null) {
                        $homework[] = $a + ['child' => $k['firstName']];
                    }
                }
            }
            usort($homework, fn($x, $y) => strcmp((string) $x['due_date'], (string) $y['due_date']));
        } catch (Throwable $e) {
            error_log('parent dashboard homework: ' . $e->getMessage());
        }
        require_once __DIR__ . '/../../includes/messages.php';
        $unread = (int) msg_parent_unread($pdo, (int) $user_id); // the same count as the menu and the bell
        $money = fn($v) => '₦' . number_format((float) $v, 0);
        $first = trim(explode(' ', trim((string) $full_name))[0]);

        echo ui_hero(ui_greeting() . ', ' . $first, date('l, j F Y') . ' · ' . dash_term_label((int) ($term ?? 1), (string) ($curr_session ?? '')),
            '<a class="btn btn-primary" href="results.php"><i class="fe fe-award" aria-hidden="true"></i> See results</a>'
            . '<a class="btn" href="messages.php"><i class="fe fe-mail" aria-hidden="true"></i> Messages</a>');
        ?>

        <div class="stats">
          <?= dash_kpi('Fees to pay', $money($owedSum), implode(' · ', array_filter([$owedCount ? dash_plural($owedCount, 'open invoice') : '', $svcCount ? dash_plural($svcCount, 'school service') : ''])) ?: 'Everything is paid', 'credit-card', 'info', 'invoices.php') ?>
          <?= dash_kpi('Homework to hand in', number_format(count($homework)), $homework ? asg_due($homework[0]['due_date'])[0] : 'Nothing waiting', 'clipboard', 'info', 'assignments.php') ?>
          <?= dash_kpi('New messages', number_format($unread), $unread ? 'From the school' : 'All read', 'mail', 'info', 'messages.php') ?>
        </div>

        <h2 class="h5 mb-3">My children</h2>
        <?php if (!$kids): ?>
          <section class="block"><?= ui_empty('No child linked yet', 'The school links your children to your account. If yours are missing, send the school a message.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
        <?php endif; ?>
        <div class="kids">
          <?php foreach ($kids as $k): $adm = rawurlencode((string) $k['admission_no']); $due = $owed[(int) $k['id']]['sum'] ?? 0; ?>
            <article class="kid">
              <a class="kid-top" href="student.php?admission_no=<?= $adm ?>">
                <?= ui_avatar($k['firstName'] . ' ' . $k['lastName'], trim((string) $k['photo']) !== '' ? ($SCH['site_url'] ?? '') . '/uploads/student-profiles/' . rawurlencode((string) $k['photo']) : '', 'lg') ?>
                <span class="kid-name"><strong><?= dash_h($k['firstName'] . ' ' . $k['lastName']) ?></strong><small><?= dash_h(trim(($k['class'] ?? 'No class') . ' · ' . $k['admission_no'], ' ·')) ?></small></span>
                <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
              </a>
              <nav class="kid-links" aria-label="<?= dash_h($k['firstName']) ?>">
                <a href="results.php"><i class="fe fe-award" aria-hidden="true"></i> Results</a>
                <a href="assignments.php"><i class="fe fe-clipboard" aria-hidden="true"></i> Homework</a>
                <a href="timetable.php"><i class="fe fe-clock" aria-hidden="true"></i> Timetable</a>
              </nav>
              <?php if ($due > 0): ?><a class="kid-due" href="invoices.php"><span>Fees to pay</span><strong><?= dash_h($money($due)) ?></strong></a><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>

        <div class="row">
          <?= dash_card_open('Homework to hand in', 'col-lg-6', 'assignments.php', 'All homework') ?>
            <div class="rows">
              <?php if (!$homework): ?>
                <div><span class="row-ico is-ok"><i class="fe fe-check" aria-hidden="true"></i></span><span class="row-main">Nothing to hand in right now.</span></div>
              <?php endif; ?>
              <?php foreach (array_slice($homework, 0, 5) as $a): [$dueText, $dueTone] = asg_due($a['due_date']); ?>
                <a href="assignments.php">
                  <span class="row-ico is-accent"><i class="fe fe-clipboard" aria-hidden="true"></i></span>
                  <span class="row-main"><strong><?= dash_h($a['title']) ?></strong><small><?= dash_h($a['child'] . ' · ' . $a['subject']) ?></small></span>
                  <span class="badge badge-<?= dash_h($dueTone) ?>"><?= dash_h($dueText) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?= dash_card_close() ?>

          <?= dash_card_open('Coming up at school', 'col-lg-6', 'timeline.php', 'All events') ?>
            <div class="rows">
              <?php
              // Notices for parents, then the exams, holidays and events of the school calendar
              $events = notice_board_for($pdo, 'parents', 5);
              $seen = array_map(fn($n) => $n['title'] . '|' . $n['start_date'], $events);
              foreach (parent_calendar_events($pdo, date('Y-m-d'), 5) as $e) {
                  if (!in_array($e['title'] . '|' . $e['start_date'], $seen, true)) $events[] = $e + ['content' => $e['description'], 'date_posted' => $e['start_date']];
              }
              $events = array_slice($events, 0, 6);
              if (!$events): ?>
                <div><span class="row-ico"><i class="fe fe-calendar" aria-hidden="true"></i></span><span class="row-main">Nothing planned yet.</span></div>
              <?php endif; ?>
              <?php foreach ($events as $n): $from = $n['start_date'] ?: $n['date_posted']; $to = $n['end_date']; ?>
                <a href="timeline.php">
                  <?= dash_date_badge((string) $from) ?>
                  <span class="row-main"><strong><?= dash_h($n['title']) ?></strong><small><?= $to && $to !== $n['start_date'] ? 'Until ' . date('D j M', strtotime((string) $to)) : dash_h(mb_strimwidth(trim((string) $n['content']), 0, 80, '…')) ?></small></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>
      </div>
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  
  <?php include('../includes/footer.php'); ?>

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

    // Check for login success session flag
    <?php if (isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
      displayPopup('Welcome back, <?php echo htmlspecialchars($full_name); ?>! You have successfully logged in.', true);
      <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>
  </script>


</body>

</html>