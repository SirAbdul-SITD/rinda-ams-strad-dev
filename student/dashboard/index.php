<?php
// Student home: today's lessons, homework due, tests open now and what is new at school.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-bell.php';
require_once __DIR__ . '/../../includes/student-page.php';
require_once __DIR__ . '/../../includes/assignments.php';
require_once __DIR__ . '/../../includes/timetable.php';
require_once __DIR__ . '/../../includes/student-progress.php';
require_once __DIR__ . '/../../includes/entrance-practice.php';
require_once __DIR__ . '/../../includes/online-classes-page.php';
require_once __DIR__ . '/../../super-admin/includes/dash.php';

$news = student_news($pdo, $user_id);

// Today's lessons; after the last one, or on a free day, the next school day.
$lessons = [];
$lessonDay = '';
try {
    timetable_ensure($pdo);
    $periods = timetable_periods($pdo);
    $grid = timetable_grid($pdo, 'class_id', (int) $student['class_id']);
    $last = '';
    foreach ($periods as $p) {
        $last = max($last, (string) $p['end_time']);
    }
    for ($i = 0; $i < 7 && !$lessons; $i++) {
        $at = strtotime("+$i day");
        $d = (int) date('N', $at);
        if (empty($grid[$d]) || ($i === 0 && date('H:i:s') > $last)) {
            continue;
        }
        foreach ($periods as $p) {
            $x = $grid[$d][(int) $p['id']] ?? null;
            if ($p['is_break'] || !$x) {
                continue;
            }
            $lessons[] = ['title' => $x['subject'] ?: ($x['note'] ?: 'Lesson'), 'teacher' => (string) $x['teacher'], 'from' => $p['start_time'], 'to' => $p['end_time'],
                'now' => $i === 0 && date('H:i:s') >= $p['start_time'] && date('H:i:s') < $p['end_time'], 'over' => $i === 0 && date('H:i:s') >= $p['end_time']];
        }
        $lessonDay = $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('l', $at));
    }
} catch (Throwable $e) {
    error_log('student home timetable: ' . $e->getMessage());
}
$att = dash_rows($pdo, "SELECT SUM(status = 'Present') AS present, COUNT(*) AS days FROM attendance WHERE student_id = ? AND date >= CURDATE() - INTERVAL 60 DAY", [$user_id])[0] ?? [];
$notices = student_notices($pdo);
$events = student_events($pdo, date('Y-m-d'), 4);
$tests = sp_feature($pdo, 'tests');
$online = [];
try {
    $online = oc_page_home(oc_for_student($pdo, $student));
} catch (Throwable $e) {
    error_log('student home online classes: ' . $e->getMessage());
}

// So a student notices when someone else has been in: the sign-in before this one, or a newer one elsewhere.
$mine = (string) ($_SESSION['student_login'] ?? '');
$elsewhere = $mine !== '' && (string) $student['last_login'] > $mine && !demo_active(); // visitors share the demo student
$before = $elsewhere ? (string) $student['last_login'] : (string) ($_SESSION['student_login_before'] ?? '');

$pageTitle = 'Home';
if ($online) {
    $extraHead = oc_page_css();
    $extraScripts = oc_page_script();
}
require __DIR__ . '/../includes/page-top.php';
$hw = $news['homework'];
echo ui_hero(ui_greeting() . ', ' . trim((string) $student['firstName']), date('l, j F Y') . ' · ' . $student['class'],
    $news['tests'] ? '<a class="btn btn-primary" href="tests.php"><i class="fe fe-edit-3" aria-hidden="true"></i> ' . (count($news['tests']) === 1 ? 'A test is open' : count($news['tests']) . ' tests are open') . '</a><a class="btn" href="homework.php">Homework</a>'
        : '<a class="btn btn-primary" href="homework.php"><i class="fe fe-clipboard" aria-hidden="true"></i> Homework</a><a class="btn" href="results.php"><i class="fe fe-award" aria-hidden="true"></i> Results</a>');
?>
<div class="stats has-phone-home">
  <?= dash_kpi('Homework to hand in', (string) count($hw), $hw ? asg_due($hw[0]['due_date'])[0] : 'Nothing waiting', 'clipboard', 'info', 'homework.php') ?>
  <?php if ($tests): ?><?= dash_kpi('Tests open now', (string) count($news['tests']), $news['tests'] ? $news['tests'][0]['title'] : 'None at the moment', 'edit-3', 'info', 'tests.php') ?><?php endif; ?>
  <?= dash_kpi('In school', ($att['days'] ?? 0) ? round($att['present'] / $att['days'] * 100) . '%' : '–', ($att['days'] ?? 0) ? (int) $att['present'] . ' of the last ' . (int) $att['days'] . ' days marked' : 'No attendance marked yet', 'check-square', 'info', 'attendance.php') ?>
  <?php if (sp_feature($pdo, 'progress')): $badges = sp_badge_count($pdo, $student); ?><?= dash_kpi('Badges', (string) $badges, $badges ? 'See what you have earned' : 'See how to earn one', 'award', 'info', 'progress.php#badges') ?><?php endif; ?>
</div>
<?php
$cards = [];
if ($tests && $news['tests']) {
    $cards[] = [count($news['tests']) === 1 ? 'A test is open' : 'Tests open now', (string) count($news['tests']), (string) $news['tests'][0]['title'], 'Go to tests', 'tests.php'];
}
$cards[] = ['Homework to hand in', (string) count($hw), $hw ? asg_due($hw[0]['due_date'])[0] : 'Nothing waiting', 'See homework', 'homework.php'];
$cards[] = ['In school', ($att['days'] ?? 0) ? round($att['present'] / $att['days'] * 100) . '%' : '–', ($att['days'] ?? 0) ? (int) $att['present'] . ' of the last ' . (int) $att['days'] . ' days' : 'No attendance marked yet', 'See my days', 'attendance.php'];
if (isset($badges)) {
    $cards[] = ['Badges', (string) $badges, $badges ? 'See what you have earned' : 'See how to earn one', 'My progress', 'progress.php#badges'];
}
echo ui_phone_home($cards, [
    ['homework.php', 'clipboard', 'Homework'],
    ['results.php', 'award', 'Results'],
    ['timetable.php', 'clock', 'Timetable'],
    ['messages.php', 'mail', 'Messages'],
]); ?>
<?php if (ce_open($pdo, $student)): ?>
<section class="block"><div class="rows"><?= student_row('target', 'Common Entrance practice', 'Ready questions, marked at once', '<span class="btn btn-secondary">Practise</span>', 'entrance.php') ?></div></section>
<?php endif; ?>
<?php if ($online): ?>
<section class="block">
  <header class="block-head"><h2>Online classes</h2><a href="online-classes.php">All online classes</a></header>
  <ul class="rows"><?php foreach ($online as $r) { echo oc_page_row($r, $student); } ?></ul>
</section>
<?php endif; ?>
<?php if ($elsewhere): ?>
  <div class="alert alert-warning" role="status">Someone also signed in to this account on another device: <strong><?= sp_h(date('l j F, g:ia', strtotime($before))) ?></strong>. Not you? <a href="../change-pin.php">Change your PIN</a> and tell your teacher.</div>
<?php endif; ?>
<div class="row">
  <div class="col-lg-6">
    <section class="block">
      <header class="block-head"><h2><?= $lessonDay ? sp_h($lessonDay) . "'s lessons" : 'Lessons' ?></h2><a href="timetable.php">Timetable</a></header>
      <?php if ($lessons): ?>
        <div class="rows"><?php foreach ($lessons as $l) {
            echo student_row('book-open', $l['title'], timetable_time($l['from']) . ' – ' . timetable_time($l['to']) . ($l['teacher'] !== '' ? ' · ' . $l['teacher'] : ''),
                $l['now'] ? '<span class="badge badge-success">Now</span>' : ($l['over'] ? '<small class="text-muted">Done</small>' : ''));
        } ?></div>
      <?php else: ?><?= ui_empty('No lessons to show', 'Your timetable will be here once the school has made it.', 'clock') ?><?php endif; ?>
    </section>
  </div>
  <div class="col-lg-6">
    <section class="block">
      <header class="block-head"><h2>Homework due</h2><a href="homework.php">All homework</a></header>
      <?php if ($hw): ?>
        <div class="rows"><?php foreach (array_slice($hw, 0, 5) as $a) {
            [$text, $tone] = asg_due($a['due_date']);
            echo student_row('clipboard', $a['title'], (string) $a['subject'], '<span class="badge badge-' . $tone . '">' . sp_h($text) . '</span>', 'homework.php#hw' . (int) $a['id']);
        } ?></div>
      <?php else: ?><?= ui_empty('Nothing to hand in', 'New homework shows here as soon as a teacher sets it.', 'check-circle') ?><?php endif; ?>
    </section>
    <?php if ($news['messages']): ?>
      <section class="block">
        <header class="block-head"><h2>New messages</h2><a href="messages.php">All messages</a></header>
        <div class="rows"><?php foreach (array_slice($news['messages'], 0, 3) as $m) {
            echo student_row('mail', $m['sender_name'] ?: 'Your teacher', mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string) $m['body'])), 0, 90, '…'), '', 'messages.php?teacher=' . (int) $m['staff_id']);
        } ?></div>
      </section>
    <?php endif; ?>
    <?php if ($notices || $events): ?>
      <section class="block">
        <header class="block-head"><h2>At school</h2><a href="events.php">All events</a></header>
        <div class="rows"><?php
          foreach ($notices as $n) {
              echo student_row('bell', $n['title'], mb_strimwidth(trim((string) $n['description']), 0, 140, '…'), '', 'events.php');
          }
          foreach ($events as $e) {
              echo student_row(['exam' => 'edit', 'holiday' => 'sun'][$e['event_type']] ?? 'calendar', $e['title'], student_when($e), '', 'events.php');
          } ?></div>
      </section>
    <?php endif; ?>
  </div>
</div>
<?php if ($before !== '' && !$elsewhere): ?>
  <p class="text-muted">Last signed in: <strong><?= sp_h(date('l j F, g:ia', strtotime($before))) ?></strong>. Not you? <a href="../change-pin.php">Change your PIN</a> and tell your teacher.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
