<?php
// One test: the rules and "Start", then the questions one at a time (quiz_page in includes/practice.php). Answers go to test-save.php.
require __DIR__ . '/../settings.php';
student_need('tests');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/practice.php';
require_once __DIR__ . '/../../includes/student-page.php';

$id = (int) (is_scalar($_GET['id'] ?? null) ? $_GET['id'] : 0);
$test = cbt_test_for($pdo, $student, $id);
if (!$test) {
    student_flash('That test was not found.', 'danger');
    header('Location: tests.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok()) {
            throw new CbtError('Your session expired. Please try again.');
        }
        cbt_start($pdo, $student, $id);
    } catch (CbtError $e) {
        student_flash($e->getMessage(), 'danger');
    }
    header('Location: test.php?id=' . $id);
    exit;
}
if ($a = cbt_resume($pdo, $student, $id)) {
    $paper = cbt_paper($pdo, $a);
    quiz_page(['title' => $paper['title'], 'sub' => $test['subject'] . ' · ' . $full_name, 'key' => 't' . (int) $a['id'] . '-' . $user_id . '-' . (int) $a['started_at'], 'id' => (int) $a['id'],
        'url' => 'test-save.php', 'page' => 'test.php?id=' . $id, 'left' => $paper['left'], 'questions' => $paper['questions'], 'count_leaving' => $test['kind'] !== 'practice', 'instructions' => $paper['instructions'],
        'words' => ['hand' => 'Hand in', 'ask' => 'Hand in your test?']]);
    exit;
}

$tries = cbt_attempts($pdo, $student, $id);
$why = cbt_can_take($pdo, $student, $test);
if ($why !== '' && $tries) {
    header('Location: test-result.php?id=' . (int) $tries[0]['id']);
    exit;
}
$questions = cbt_questions($pdo, $id);
$total = array_sum(array_column($questions, 'marks'));
$practice = $test['kind'] === 'practice';
$minutes = (int) $test['minutes'];
$left = $test['closes_at'] !== null ? (int) ceil(((int) $test['closes_at'] - time()) / 60) : $minutes;

$pageTitle = $practice ? 'Practice test' : 'Test';
$extraHead = QUIZ_REVIEW_CSS;
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title"><?= sp_h($test['title']) ?></h1><p><?= sp_h(implode(' · ', array_filter([$test['subject'], trim((string) $test['teacher'])]))) ?></p></div></header>
<div class="row"><div class="col-lg-8">
<?php if ($why !== ''): ?>
  <section class="block"><?= ui_empty($why, '', cbt_state($test) === 'upcoming' ? 'clock' : 'lock', '<a class="btn btn-secondary" href="tests.php">All tests</a>') ?></section>
<?php else: ?>
  <section class="block">
    <header class="block-head"><h2>Before you start</h2></header>
    <div class="block-body">
      <ul class="quiz-rules">
        <li><i class="fe fe-help-circle" aria-hidden="true"></i><span><strong><?= count($questions) . (count($questions) === 1 ? ' question' : ' questions') ?></strong>, <?= cbt_marks_text($total) ?> altogether.</span></li>
        <li><i class="fe fe-clock" aria-hidden="true"></i><span>You have <strong><?= quiz_minutes($left < $minutes ? max(1, $left) : $minutes) ?></strong><?= $left < $minutes ? ', because the test closes ' . sp_h(cbt_when($test['closes_at'])) : '' ?>. The time starts when you press Start and keeps running if you close the page.</span></li>
        <li><i class="fe fe-save" aria-hidden="true"></i><span>Your answers are saved as you go. If the page closes or the network fails, open the test again and go on.</span></li>
        <?php if (!$practice): ?><li><i class="fe fe-eye" aria-hidden="true"></i><span>Stay on the test page. Your teacher can see how often you leave it.</span></li><?php endif; ?>
        <li><i class="fe fe-check-circle" aria-hidden="true"></i><span>Press "Hand in" when you finish. When the time is over, the test is handed in by itself.</span></li>
      </ul>
      <?php if (trim((string) $test['instructions']) !== ''): ?><h3 class="h6">From your teacher</h3><p class="quiz-text"><?= sp_h($test['instructions']) ?></p><?php endif; ?>
      <form method="post" action="test.php?id=<?= $id ?>"><input type="hidden" name="csrf_token" value="<?= sp_h($_SESSION['csrf_token']) ?>"><button class="btn btn-primary btn-lg"><?= $tries ? 'Start again' : 'Start' ?></button> <a class="btn btn-lg btn-link" href="tests.php">Not now</a></form>
    </div>
  </section>
<?php endif; ?>
<?php if ($tries): ?>
  <section class="block">
    <header class="block-head"><h2><?= $practice ? 'Your earlier tries' : 'Your earlier try' ?></h2></header>
    <div class="rows"><?php foreach ($tries as $t) {
        $r = cbt_result($pdo, $t);
        echo student_row('check-circle', 'Try ' . (int) $t['number'], ucfirst(cbt_when($t['submitted_at'])), $r ? '<span class="row-end"><strong>' . cbt_num($r['score']) . ' of ' . cbt_num($r['max']) . '</strong></span>' : '', 'test-result.php?id=' . (int) $t['id']);
    } ?></div>
  </section>
<?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
