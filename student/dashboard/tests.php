<?php
// Online tests of the student's class: open now, coming, and done.
require __DIR__ . '/../settings.php';
student_need('tests');
require_once __DIR__ . '/../../includes/practice.php';
require_once __DIR__ . '/../../includes/student-page.php';

$tests = cbt_for_student($pdo, $student);
$allowed = sp_results_allowed($pdo, $user_id);
$isPractice = static fn($t) => $t['kind'] === 'practice';
$open = array_filter($tests['open'], static fn($t) => !$isPractice($t));
$practice = array_filter($tests['open'], $isPractice);
usort($open, static fn($a, $b) => $b['running'] <=> $a['running']);

$about = static fn(array $t): string => implode(' · ', array_filter([$t['subject'], (int) $t['questions'] . ((int) $t['questions'] === 1 ? ' question' : ' questions'), quiz_minutes((int) $t['minutes'])]));
$row = static function (array $t) use ($about): string {
    $right = $t['running'] ? '<span class="badge badge-warning">Go on: ' . quiz_minutes(max(1, (int) ceil(((int) $t['attempt']['ends_at'] - time()) / 60))) . ' left</span>' : '<span class="btn btn-primary test-open">Open</span>';
    return student_row($t['running'] ? 'clock' : ($t['kind'] === 'practice' ? 'target' : 'edit-3'), $t['title'], $about($t) . ($t['closes_at'] !== null ? ' · Closes ' . cbt_when($t['closes_at']) : ''), $right, 'test.php?id=' . (int) $t['id']);
};

$pageTitle = 'Tests';
$extraHead = '<style>.rows>a>.badge{flex:none}@media (max-width:420px){.rows>a .test-open{padding:.25rem .75rem}}</style>';
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title">Tests</h1><p>Tests your teachers set for <?= sp_h($student['class']) ?>.</p></div></header>
<section class="block">
  <header class="block-head"><h2>Open now</h2></header>
  <?php if ($open): ?><div class="rows"><?= implode('', array_map($row, $open)) ?></div>
  <?php else: ?><?= ui_empty('No test is open', $tests['upcoming'] ? 'The next one opens ' . cbt_when($tests['upcoming'][0]['opens_at']) . '.' : 'A test shows here as soon as a teacher opens it.', 'edit-3') ?><?php endif; ?>
</section>
<?php if ($tests['upcoming']): ?>
<section class="block">
  <header class="block-head"><h2>Coming</h2></header>
  <div class="rows"><?php foreach ($tests['upcoming'] as $t) {
      echo student_row('calendar', $t['title'], $about($t), '<span class="row-end">' . sp_h(ucfirst(cbt_when($t['opens_at']))) . '</span>');
  } ?></div>
</section>
<?php endif; ?>
<?php if ($practice): ?>
<section class="block">
  <header class="block-head"><h2>Practice tests</h2><p>Take them as often as you like. They do not count.</p></header>
  <div class="rows"><?= implode('', array_map($row, $practice)) ?></div>
</section>
<?php endif; ?>
<section class="block">
  <header class="block-head"><h2>Done</h2></header>
  <?php if ($tests['done']): ?><div class="rows"><?php foreach ($tests['done'] as $t) {
      if ($t['missed']) {
          echo student_row('minus-circle', $t['title'], $t['subject'] . ($t['closes_at'] !== null ? ' · Closed ' . cbt_when($t['closes_at']) : ''), '<span class="badge badge-secondary">Not taken</span>');
          continue;
      }
      $r = $allowed || $isPractice($t) ? cbt_result($pdo, $t['attempt']) : null;
      echo student_row('check-circle', $t['title'], $t['subject'] . ' · ' . ($r ? 'Handed in ' . cbt_when($t['attempt']['submitted_at'])
          : ($t['released_at'] !== null ? 'Handed in' : 'Handed in, your teacher will release the scores')), $r ? '<span class="row-end"><strong>' . cbt_num($r['score']) . ' of ' . cbt_num($r['max']) . '</strong><br>' . $r['percent'] . '%</span>' : '', 'test-result.php?id=' . (int) $t['attempt']['id']);
  } ?></div>
  <?php else: ?><?= ui_empty('Nothing here yet', 'Tests you have handed in show here, with your score once your teacher releases it.', 'check-circle') ?><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
