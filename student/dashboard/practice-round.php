<?php
// One round of exam practice: the questions, and after "Finish" the score, the right answers and the topics to work on. The page's script posts answers here too.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/entrance-practice.php';
if (!ce_open($pdo, $student)) {
    student_need('practice');
}
require_once __DIR__ . '/../../includes/student-page.php';
// The school has closed Common Entrance practice for this class: a round that is still open ends with what was answered.
$closed = static fn(array $r): bool => $r['exam'] === CE_EXAM && $r['finished_at'] === null && !ce_open($pdo, $student);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$do, $answers] = quiz_request();
    try {
        $id = (int) (is_scalar($_POST['id'] ?? null) ? $_POST['id'] : 0);
        $mine = cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE id = ? AND student_id = ?', [$id, $user_id])[0] ?? null;
        if (!$mine) { // also a round without any answer, which is not kept when it ends
            quiz_answer(['ok' => true, 'done' => true, 'lost' => 0, 'to' => ce_open($pdo, $student) ? 'entrance.php' : 'practice.php']);
        }
        if ($closed($mine)) {
            pr_finish($pdo, $mine);
        }
        $refused = [];
        $lost = 0;
        try {
            $refused = pr_save($pdo, $mine, $answers, preg_match('/^p[a-z0-9]{1,12}$/', $p = is_string($_POST['page'] ?? null) ? $_POST['page'] : '') ? $p : '', (int) (is_scalar($_POST['n'] ?? null) ? $_POST['n'] : 0));
        } catch (CbtError $e) {
            $have = pr_answers($mine);
            foreach ($answers as $n => $v) {
                $lost += (string) ($have[$n] ?? '') !== (is_string($v) ? $v : '') ? 1 : 0;
            }
            $do = 'submit';
        }
        $left = $mine['ends_at'] !== null ? max(0, (int) $mine['ends_at'] - time()) : null;
        if ($do === 'submit' || ($do === 'time' && $left === 0)) {
            $done = pr_finish($pdo, $mine);
            if (!$done) {
                session_start();
                student_flash('You did not answer any question, so that round was not kept.', 'info');
            }
            quiz_answer(['ok' => true, 'done' => true, 'lost' => $lost, 'message' => 'This round is over', 'to' => $done ? 'practice-round.php?id=' . $id : ($mine['exam'] === CE_EXAM ? 'entrance.php' : 'practice.php')]);
        }
        $out = ['ok' => true, 'left' => $left, 'refused' => array_map('strval', $refused)];
        if (!empty($_POST['full'])) {
            $out['values'] = (object) array_column(pr_paper(pr_round($pdo, $student, $id) ?? $mine), 'value', 'id');
        }
        quiz_answer($out);
    } catch (Throwable $e) {
        error_log('student practice-round: ' . $e->getMessage());
        quiz_answer(['ok' => false, 'message' => 'Please try again.'], 500);
    }
}

$round = pr_round($pdo, $student, (int) (is_scalar($_GET['id'] ?? null) ? $_GET['id'] : 0));
if ($round && $closed($round)) {
    $round = pr_finish($pdo, $round);
}
if (!$round) {
    student_flash('That round was not found. A round without any answer is not kept.', 'danger');
    header('Location: ' . (ce_open($pdo, $student) ? 'entrance.php' : 'practice.php'));
    exit;
}
$home = $round['exam'] === CE_EXAM ? 'entrance.php' : 'practice.php';
$mixed = $round['subject'] === CE_MOCK;
$name = $round['subject'] . ($round['topic'] !== null ? ': ' . $round['topic'] : '');
if ($round['finished_at'] === null) {
    $id = (int) $round['id'];
    quiz_page(['title' => $name, 'sub' => $round['exam'] . ' style practice', 'key' => 'p' . $id . '-' . $user_id . '-' . (int) $round['started_at'], 'id' => $id, 'url' => 'practice-round.php', 'page' => 'practice-round.php?id=' . $id,
        'left' => $round['ends_at'] !== null ? max(0, (int) $round['ends_at'] - time()) : null, 'questions' => pr_paper($round), 'count_leaving' => false, 'instructions' => '',
        'words' => ['hand' => 'Finish', 'ask' => 'Finish this round?']]);
    exit;
}
$review = pr_review($round);
$topics = pr_topics([$round]);
$file = (string) (pr_items($round)[0][0] ?? '');
$best = $rounds = 0;
foreach (pr_history($pdo, $student) as $r) {
    if ($r['exam'] === $round['exam'] && $r['subject'] === $round['subject']) {
        $best = max($best, pr_percent($r));
        $rounds++;
    }
}
$again = ['exam' => $round['exam'], 'subject' => $mixed ? 'mock' : $file] + (($hard = $round['exam'] !== CE_EXAM ? pr_hardness($round) : '') !== '' ? ['hard' => $hard] : []);

$pageTitle = 'Practice result';
$extraHead = QUIZ_REVIEW_CSS;
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title"><?= sp_h($name) ?></h1><p><?= sp_h($round['exam']) ?> style practice · <?= $hard !== '' ? PR_HARD[$hard] . ' · ' : '' ?><?= sp_h(ucfirst(cbt_when($round['finished_at']))) ?></p></div>
  <div class="phead-actions"><a class="btn btn-secondary" href="<?= $home ?>">All practice</a><a class="btn btn-primary" href="<?= $home ?>?<?= sp_h(http_build_query($again + ['topic' => (string) $round['topic']])) ?>#prForm">Practise again</a></div></header>
<section class="block"><div class="quiz-score"><p>Your score</p><strong><?= (int) $round['score'] ?> of <?= (int) $round['total'] ?></strong><p><?= pr_percent($round) ?>%<?= $rounds > 1 ? ' · Your best in ' . sp_h($round['subject']) . ': ' . $best . '%' : '' ?></p>
  <progress max="100" value="<?= pr_percent($round) ?>" aria-label="Your score"></progress>
  <p>Time used: <?= quiz_minutes(max(1, (int) round(((int) $round['finished_at'] - (int) $round['started_at']) / 60))) ?></p></div></section>
<?php if (count($topics) > 1): ?>
<section class="block">
  <header class="block-head"><h2>By topic</h2><p>Work on the first ones.</p></header>
  <div class="rows"><?php foreach ($topics as $t) {
      $weak = $t['percent'] < 60;
      echo student_row($weak ? 'trending-up' : 'check', $t['topic'], ($mixed ? $t['subject'] . ' · ' : '') . $t['right'] . ' of ' . $t['of'] . ' right', $weak ? '<span class="btn btn-secondary">Practise</span>' : '', $weak ? $home . '?' . http_build_query(['exam' => $round['exam'], 'subject' => $t['file'], 'topic' => $t['topic']]) . '#prForm' : '');
  } ?></div>
</section>
<?php endif; ?>
<section class="block"><header class="block-head"><h2>Questions and answers</h2></header><?= $review ? quiz_review_html($review, false) : ui_empty('These questions have been changed since', '', 'file-text') ?></section>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
