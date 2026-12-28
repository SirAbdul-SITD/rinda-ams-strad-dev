<?php
// One own test after it was handed in: "your teacher will release the scores", then the score, and the answers when the teacher shows them.
require __DIR__ . '/../settings.php';
student_need('tests');
require_once __DIR__ . '/../../includes/practice.php';
require_once __DIR__ . '/../../includes/student-page.php';

$a = cbt_attempt($pdo, $student, (int) (is_scalar($_GET['id'] ?? null) ? $_GET['id'] : 0));
$test = $a ? cbt_get($pdo, (int) $a['test_id']) : null;
if (!$test) {
    student_flash('That test was not found.', 'danger');
    header('Location: tests.php');
    exit;
}
if ($a['submitted_at'] === null) {
    header('Location: test.php?id=' . (int) $test['id']);
    exit;
}
$practice = $test['kind'] === 'practice';
$allowed = $practice || sp_results_allowed($pdo, $user_id); // the same rule as for results and progress
$result = $allowed ? cbt_result($pdo, $a) : null;
$review = $allowed ? cbt_review($pdo, $a) : null;
$asked = count(cbt_layout_of($a)['q']);
$answered = count(array_filter(cbt_stored($pdo, (int) $a['id']), static fn($x) => $x !== null));
$again = cbt_can_take($pdo, $student, $test) === '';

$pageTitle = 'Test result';
$extraHead = QUIZ_REVIEW_CSS;
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title"><?= sp_h($test['title']) ?></h1><p><?= sp_h($test['subject']) ?> · Handed in <?= sp_h(cbt_when($a['submitted_at'])) ?></p></div>
  <?php if ($again): ?><div class="phead-actions"><a class="btn btn-primary" href="test.php?id=<?= (int) $test['id'] ?>"><?= $practice ? 'Try again' : 'Take it again' ?></a></div><?php endif; ?></header>
<?php if ($a['how'] === 'time' || $a['how'] === 'teacher'): ?><div class="alert alert-info"><?= $a['how'] === 'time' ? 'The time was over, so the test was handed in by itself with the answers you had saved.' : 'Your teacher closed the test, so it was handed in with the answers you had saved.' ?></div><?php endif; ?>
<section class="block">
<?php if ($result): ?>
  <div class="quiz-score"><p>Your score</p><strong><?= cbt_num($result['score']) ?> of <?= cbt_num($result['max']) ?></strong><p><?= $result['percent'] ?>%</p>
    <progress max="100" value="<?= min(100, $result['percent']) ?>" aria-label="Your score"></progress>
    <?php if ($result['to_mark']): ?><p><?= $practice ? 'This does not count ' . ($result['to_mark'] === 1 ? '1 written answer: compare it' : $result['to_mark'] . ' written answers: compare them') . ' with the good answer below.' : ($result['to_mark'] === 1 ? '1 answer is' : $result['to_mark'] . ' answers are') . ' not marked yet, so your score may go up.' ?></p><?php endif; ?>
  </div>
<?php elseif (!$allowed && $test['released_at'] !== null): ?>
  <?= ui_empty('Your score is not shown here', 'Please ask your parent to contact the school office.', 'lock') ?>
<?php else: ?>
  <?= ui_empty('Handed in', "You answered $answered of $asked " . ($asked === 1 ? 'question' : 'questions') . '. Your teacher will release the scores.', 'check-circle', '<a class="btn btn-secondary" href="tests.php">All tests</a>') ?>
<?php endif; ?>
</section>
<?php if ($review): ?>
<section class="block"><header class="block-head"><h2>Questions and answers</h2></header><?= quiz_review_html($review, true) ?></section>
<?php elseif ($result): ?>
<p class="text-muted">Your teacher has not shown the questions and answers of this test.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
