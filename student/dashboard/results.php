<?php
// Results: the terms the school has released with something on this student's report card, newest first.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-page.php';
require_once __DIR__ . '/../../parent/includes/own-results.php';

$allowed = sp_results_allowed($pdo, $user_id);
$years = [];
if ($allowed) {
    foreach (parent_result_terms($pdo, $student) as $t) {
        $years[$t['session']][] = $t['term'];
    }
}
$progress = sp_feature($pdo, 'progress');

$pageTitle = 'Results';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead">
  <div><h1 class="page-title">Results</h1><?php if ($years): ?><p>Choose a term to see your report card.</p><?php endif; ?></div>
  <?php if ($progress): ?><div class="phead-actions"><a class="btn btn-secondary" href="progress.php"><i class="fe fe-trending-up" aria-hidden="true"></i> Progress and badges</a></div><?php endif; ?>
</div>
<?php if (!$allowed): ?>
  <section class="block"><?= ui_empty('Your results are not available here yet', 'Please ask your parent to contact the school office.', 'award') ?></section>
<?php elseif (!$years): ?>
  <section class="block"><?= ui_empty('No results to show yet', 'Each term shows here when the school has released its results.', 'award') ?></section>
<?php endif; ?>
<?php foreach ($years as $year => $terms): ?>
  <section class="block">
    <header class="block-head"><h2><?= sp_h($year) ?></h2></header>
    <div class="rows"><?php foreach ($terms as $t) {
        echo student_row('award', release_term_name($t), 'Report card', '<i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>', 'result.php?' . http_build_query(['session' => $year, 'term' => $t]));
    } ?></div>
  </section>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
