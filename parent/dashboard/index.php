<?php 
require('../settings.php'); 
$page_title = "Dashboard | " . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php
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
        require_once __DIR__ . '/../includes/own-timeline.php';
        require_once __DIR__ . '/../includes/children.php';
        require_once __DIR__ . '/../../includes/online-classes-page.php';

        // Own, active children (parent_student link)
        try {
            $kids = parent_children($pdo, (int) $user_id);
        } catch (PDOException $e) {
            error_log('parent dashboard children: ' . $e->getMessage());
            $kids = [];
        }
        // What is still owed: fee invoices and this year's school services (includes/children.php)
        try {
            $owed = parent_owed($pdo, (int) $user_id, array_column($kids, 'id'), (string) ($curr_session ?? ''), (int) ($term ?? 0));
        } catch (Throwable $e) {
            error_log('parent dashboard fees: ' . $e->getMessage());
            $owed = [];
        }
        $owedSum = array_sum(array_column($owed, 'sum'));
        $laterSum = array_sum(array_column($owed, 'later')); // for terms that have not begun
        $owedCount = array_sum(array_column($owed, 'n'));
        $svcCount = array_sum(array_column($owed, 'services'));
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
        $unread = (int) (ui_counts()['messages'] ?? 0); // the same count as the menu and the bell
        $money = fn($v) => '₦' . number_format((float) $v, fmod(round((float) $v, 2), 1) != 0 ? 2 : 0);
        $first = trim(explode(' ', trim((string) $full_name))[0]);

        echo ui_hero(ui_greeting() . ', ' . $first, date('l, j F Y') . ' · ' . dash_term_label((int) ($term ?? 1), (string) ($curr_session ?? '')),
            $owedSum > 0
                ? '<a class="btn btn-primary" href="invoices.php"><i class="fe fe-credit-card" aria-hidden="true"></i> Pay fees</a>'
                  . '<a class="btn" href="past-results.php"><i class="fe fe-award" aria-hidden="true"></i> See results</a>'
                : '<a class="btn btn-primary" href="past-results.php"><i class="fe fe-award" aria-hidden="true"></i> See results</a>'
                  . '<a class="btn" href="messages.php"><i class="fe fe-mail" aria-hidden="true"></i> Messages</a>');
        $calendar = parent_calendar_events($pdo, date('Y-m-d'), 5);
        $next = $calendar[0] ?? null;
        // Today's online classes of each child, else the next one
        $online = [];
        try {
            foreach (oc_for_parent($pdo, (int) $user_id, false) as $k) {
                foreach (oc_page_home($k['classes']) as $r) {
                    $online[] = ['r' => $r, 'child' => $k['child']];
                }
            }
            usort($online, fn($a, $b) => $a['r']['starts_at'] <=> $b['r']['starts_at']);
        } catch (Throwable $e) {
            error_log('parent dashboard online classes: ' . $e->getMessage());
        }
        ?>

        <div class="stats has-phone-home">
          <?= $laterSum > 0 ? dash_kpi('Fees due now', $money($owedSum - $laterSum), 'Later terms: ' . $money($laterSum), 'credit-card', 'info', 'invoices.php') : dash_kpi('Fees to pay', $money($owedSum), implode(' · ', array_filter([$owedCount ? dash_plural($owedCount, 'open invoice') : '', $svcCount ? dash_plural($svcCount, 'school service') : ''])) ?: 'Everything is paid', 'credit-card', 'info', 'invoices.php') ?>
          <?= dash_kpi('Homework to hand in', number_format(count($homework)), $homework ? asg_due($homework[0]['due_date'])[0] : 'Nothing waiting', 'clipboard', 'info', 'assignments.php') ?>
          <?php if ($unread || !$next): ?>
            <?= dash_kpi('New messages', number_format($unread), $unread ? 'From the school' : 'All read', 'mail', 'info', 'messages.php') ?>
          <?php else: ?>
            <a class="stat is-text" href="timeline.php"><span class="stat-label"><i class="fe fe-calendar" aria-hidden="true"></i>Next at school</span><strong class="stat-value"><?= dash_h($next['title']) ?></strong><span class="stat-meta"><?= dash_h(parent_event_dates($next)) ?></span></a>
          <?php endif; ?>
        </div>
        <?= ui_phone_home([
            $laterSum > 0 ? ['Fees due now', $money($owedSum - $laterSum), 'Later terms: ' . $money($laterSum), $owedSum - $laterSum > 0 ? 'Pay fees' : 'See fees', 'invoices.php']
                : ['Fees to pay', $money($owedSum), implode(', ', array_filter([$owedCount ? dash_plural($owedCount, 'open invoice') : '', $svcCount ? dash_plural($svcCount, 'school service') : ''])) ?: 'Everything is paid', $owedSum > 0 ? 'Pay fees' : 'See fees', 'invoices.php'],
            ['Homework to hand in', number_format(count($homework)), $homework ? asg_due($homework[0]['due_date'])[0] : 'Nothing waiting', 'See homework', 'assignments.php'],
            ['New messages', number_format($unread), $unread ? 'From the school' : 'All read', 'Open messages', 'messages.php'],
        ], [
            ['invoices.php', 'credit-card', 'Fees'],
            ['past-results.php', 'award', 'Results'],
            ['assignments.php', 'clipboard', 'Homework'],
            ['timeline.php', 'calendar', 'Events'],
        ]) ?>

<?php if ($online): ?>
        <?= oc_page_css() ?>
        <section class="block">
          <header class="block-head"><h2>Online classes</h2><a href="online-classes.php">All online classes</a></header>
          <ul class="rows"><?php foreach (array_slice($online, 0, 6) as $o) { echo oc_page_row($o['r'], $o['child'], true, trim((string) $o['child']['firstName'])); } ?></ul>
        </section>
<?php endif; ?>
        <h2 class="h5 mb-3">My children</h2>
        <?php if (!$kids): ?>
          <section class="block"><?= ui_empty('No child linked yet', 'Type the name and admission number of your child, and the school links them to your account.', 'users', '<a class="btn btn-primary" href="link-child.php">Link my child</a>') ?></section>
        <?php endif; ?>
        <div class="kids">
          <?php foreach ($kids as $k): $adm = rawurlencode((string) $k['admission_no']); $later = $owed[(int) $k['id']]['later'] ?? 0; $due = ($owed[(int) $k['id']]['sum'] ?? 0) - $later; ?>
            <article class="kid">
              <a class="kid-top" href="student.php?admission_no=<?= $adm ?>">
                <?= parent_child_avatar($k, 'lg') ?>
                <span class="kid-name"><strong><?= dash_h($k['firstName'] . ' ' . $k['lastName']) ?></strong><small><?= dash_h(trim(($k['class'] ?? 'No class') . ' · ' . $k['admission_no'], ' ·')) ?></small></span>
                <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
              </a>
              <nav class="kid-links" aria-label="<?= dash_h($k['firstName']) ?>">
                <a href="past-results.php?child=<?= (int) $k['id'] ?>"><i class="fe fe-award" aria-hidden="true"></i> Results</a>
                <a href="assignments.php"><i class="fe fe-clipboard" aria-hidden="true"></i> Homework</a>
                <a href="timetable.php"><i class="fe fe-clock" aria-hidden="true"></i> Timetable</a>
              </nav>
              <?php if ($due > 0): ?><a class="kid-due" href="invoice.php?child=<?= (int) $k['id'] ?>"><span><?= $later > 0 ? 'Fees due now' : 'Fees to pay' ?></span><strong><?= dash_h($money($due)) ?></strong></a><?php endif; ?>
              <?php if ($later > 0): ?><a class="kid-due" style="background:transparent;color:var(--text-2)" href="invoice.php?child=<?= (int) $k['id'] ?>"><span>Later terms</span><strong><?= dash_h($money($later)) ?></strong></a><?php endif; ?>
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
              foreach ($calendar as $e) {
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
<?php if ($online) { echo oc_page_script(); } ?>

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
      displayPopup(<?= json_encode('Welcome, ' . $full_name . '.', JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>, true);
      <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>
  </script>


</body>

</html>