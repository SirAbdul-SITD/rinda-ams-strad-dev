<?php
// Progress: marks of the released terms, homework and online tests of the student who is signed in, and badges.
require __DIR__ . '/../settings.php';
student_need('progress');
require_once __DIR__ . '/../../includes/student-page.php';
require_once __DIR__ . '/../../includes/student-progress.php';
require_once __DIR__ . '/../../parent/includes/own-results.php';
require_once __DIR__ . '/../../super-admin/includes/dash.php';

$allowed = sp_results_allowed($pdo, $user_id); // false: nothing that comes from marks
$marks = $allowed ? sp_term_marks($pdo, $student, array_slice(parent_result_terms($pdo, $student), 0, 6)) : [];
$now = $marks[0] ?? null;
$before = $marks[1] ?? null;
$hw = sp_term_homework($pdo, $student, $session, $term);
$showTests = $allowed && sp_feature($pdo, 'tests');
$tests = $showTests ? sp_released_tests($pdo, $user_id) : [];
$badges = sp_badges($pdo, $student);
$earned = array_filter($badges, static fn($b) => $b['earned']);
$toEarn = array_filter($badges, static fn($b) => !$b['earned']);
$count = sp_badge_count($pdo, $student);

$num = static fn($v): string => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
$termText = static fn(array $m): string => release_term_name($m['term']) . ' ' . $m['session'];
/** "4 more than Second Term": an arrow and words, never the colour alone. */
$change = static function (?float $d, string $than) use ($num): string {
    if ($d === null) {
        return '';
    }
    $d = round($d, 1);
    [$icon, $tone, $text] = $d > 0 ? ['arrow-up', 'text-success', $num($d) . ' up'] : ($d < 0 ? ['arrow-down', 'text-warning', $num(-$d) . ' down'] : ['minus', 'text-muted', 'Same']);
    return '<small class="' . $tone . '" title="' . sp_h('Compared with ' . $than) . '"><i class="fe fe-' . $icon . '" aria-hidden="true"></i> ' . $text . '</small>';
};
$list = $strong = $work = [];
if ($now) {
    foreach ($now['subjects'] as $key => $s) {
        $list[$key] = $s + ['change' => isset($before['subjects'][$key]) ? $s['total'] - $before['subjects'][$key]['total'] : null];
    }
    uasort($list, static fn($a, $b) => [$b['total'], $a['name']] <=> [$a['total'], $b['name']]);
    $k = min(3, intdiv(count($list), 2));
    $strong = array_slice($list, 0, $k);
    $work = array_reverse(array_slice($list, count($list) - $k, $k)); // lowest first
}
$handed = $hw['time'] + $hw['late'];
$counted = $handed + $hw['missing'] + $hw['left']; // past its date and not handed in is not on time, once the teacher has recorded the class
$running = $now && !result_is_past_term($pdo, $now['session'], $now['term']);

$pageTitle = 'Progress and badges';
$extraHead = '<style>
.pg-cols{display:flex;align-items:flex-end;gap:.5rem;height:210px;margin:0;padding:0;list-style:none}
.pg-cols li{flex:1 1 0;min-width:0;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;text-align:center}
.pg-cols strong{font-variant-numeric:tabular-nums;margin-bottom:.25rem}
.pg-bar{flex:none;width:1.5rem;min-height:2px;border-radius:4px 4px 0 0;background:var(--accent)}
.pg-track{flex:1 1 0;min-height:0;width:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;border-bottom:1px solid var(--border)}
.pg-cols small{color:var(--text-2);line-height:1.3;padding-top:.375rem;height:2.6rem}
.rows>.pg-subj{display:grid;grid-template-columns:minmax(0,13rem) minmax(0,1fr) 6.5rem 6rem;align-items:center;gap:.25rem 1rem}
.pg-subj>*{min-width:0}.pg-subj .pg-mark{text-align:right;font-variant-numeric:tabular-nums}.pg-subj small{white-space:nowrap}
.pg-badge{align-items:flex-start!important}
.pg-badge .meter{display:block;max-width:14rem;margin-top:.5rem}
@media (max-width:767.98px){.rows>.pg-subj{grid-template-columns:minmax(0,1fr) 5.5rem}.pg-subj .meter{grid-area:2/1}.pg-subj .pg-mark{grid-area:1/2}.pg-subj .pg-change{grid-area:2/2;text-align:right}}
</style>';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead">
  <div><h1 class="page-title">Progress and badges</h1><p>Only you, your parents and your school see this.</p></div>
  <div class="phead-actions"><a class="btn btn-secondary" href="results.php"><i class="fe fe-award" aria-hidden="true"></i> Results</a></div>
</div>
<div class="stats">
  <?php if ($now): ?><?= dash_kpi('Average', $num($now['average']), $termText($now), 'trending-up', 'info', '#subjects') ?><?php endif; ?>
  <?= dash_kpi('Homework on time', $counted ? $hw['time'] . ' of ' . $counted : '–', $counted ? 'This term' : 'Nothing recorded this term', 'clipboard', 'info', 'homework.php') ?>
  <?= dash_kpi('Badges', (string) $count, $count ? 'See what you have earned' : 'See how to earn one', 'award', 'info', '#badges') ?>
</div>

<?php if (!$allowed): ?>
  <section class="block"><?= ui_empty('Your results are not available here yet', 'Please ask your parent to contact the school office.', 'award') ?></section>
<?php elseif (!$now): ?>
  <section class="block"><?= ui_empty('No marks to show yet', 'Your averages and subjects show here when the school has released your results.', 'trending-up') ?></section>
<?php else: ?>
  <div class="row">
    <div class="col-lg-6">
      <section class="block">
        <header class="block-head"><h2>Average by term</h2></header>
        <div class="block-body">
          <ol class="pg-cols"><?php foreach (array_reverse($marks) as $m): ?>
            <li><div class="pg-track"><strong><?= $num($m['average']) ?></strong><span class="pg-bar" style="height:<?= max(0, min(80, $m['average'] * 0.8)) ?>%"></span></div>
              <small><span class="sr-only"><?= sp_h($termText($m)) ?></span><span aria-hidden="true">Term <?= $m['term'] ?><br><?= sp_h(preg_replace('#^(\d{4})/\d\d(\d\d)$#', '$1/$2', $m['session'])) ?></span></small></li>
          <?php endforeach; ?></ol>
          <p class="text-muted mt-3 mb-0"><?php
            if (!$before) {
                echo 'Your next released term will show beside this one.';
            } else {
                $d = round($now['average'] - $before['average'], 1);
                echo 'Your average is ' . ($d > 0 ? $num($d) . ' higher than in ' : ($d < 0 ? $num(-$d) . ' lower than in ' : 'the same as in ')) . sp_h($termText($before)) . '.'
                    . ($d < 0 ? ' Look at the subjects below to see where to start.' : ($d > 0 ? ' Well done.' : ''));
            }
            echo $running ? ' This term is not over, so its marks may still change.' : ''; ?></p>
        </div>
      </section>
    </div>
    <div class="col-lg-6">
      <?php if ($strong): ?>
      <section class="block">
        <header class="block-head"><h2>Your strongest subjects</h2></header>
        <div class="rows"><?php foreach ($strong as $s) {
            echo student_row('star', $s['name'], $s['second'], '<strong>' . $num($s['total']) . '</strong>');
        } ?></div>
      </section>
      <section class="block">
        <header class="block-head"><h2>Subjects to work on</h2></header>
        <div class="rows"><?php foreach ($work as $s) {
            echo student_row('target', $s['name'], $s['second'], '<strong>' . $num($s['total']) . '</strong>');
        } ?></div>
        <div class="block-body pt-3 text-muted">These are your lowest marks in <?= sp_h($termText($now)) ?>. Ask your teacher what to practise first.</div>
      </section>
      <?php endif; ?>
    </div>
  </div>
  <section class="block" id="subjects">
    <header class="block-head"><h2>Subject by subject</h2><a href="result.php?<?= sp_h(http_build_query(['session' => $now['session'], 'term' => $now['term']])) ?>">Report card</a></header>
    <div class="block-body pb-2 text-muted"><?= sp_h($termText($now)) ?>, marks out of 100<?= $before ? ', and the change from ' . sp_h($termText($before)) : '' ?>.</div>
    <div class="rows"><?php foreach ($list as $s): ?>
      <div class="pg-subj"><span><?= sp_h($s['name']) ?><?= $s['second'] !== '' ? '<small class="text-muted d-block">' . sp_h($s['second']) . '</small>' : '' ?></span>
        <span class="meter" aria-hidden="true"><span style="width:<?= max(0, min(100, $s['total'])) ?>%"></span></span>
        <span class="pg-mark"><strong><?= $num($s['total']) ?></strong><?= $s['grade'] !== '' ? ' <small class="text-muted">' . sp_h($s['grade']) . '</small>' : '' ?></span>
        <span class="pg-change"><?= $before ? ($s['change'] === null ? '<small class="text-muted">New</small>' : $change($s['change'], $termText($before))) : '' ?></span></div>
    <?php endforeach; ?></div>
  </section>
<?php endif; ?>

<div class="row">
  <div class="<?= $showTests ? 'col-lg-6' : 'col-12' ?>">
    <section class="block">
      <header class="block-head"><h2>Homework this term</h2><a href="homework.php">All homework</a></header>
      <?php if (array_sum($hw)): ?>
        <div class="rows"><?php
          foreach ([['time', 'check-circle', 'Handed in on time'], ['late', 'clock', 'Handed in late'], ['missing', 'x-circle', 'Not handed in'], ['unknown', 'help-circle', 'Past its date, nothing recorded yet'], ['due', 'clipboard', 'Still to hand in']] as [$k, $icon, $label]) {
              if ($hw[$k] || $k === 'time') {
                  echo student_row($icon, $label, '', '<strong>' . $hw[$k] . '</strong>');
              }
          } ?></div>
      <?php else: ?><?= ui_empty('No homework this term yet', 'What you hand in on time is counted here.', 'clipboard') ?><?php endif; ?>
    </section>
  </div>
  <?php if ($showTests): ?>
  <div class="col-lg-6">
    <section class="block">
      <header class="block-head"><h2>Online tests</h2><a href="tests.php">All tests</a></header>
      <?php if ($tests): ?>
        <div class="rows"><?php foreach ($tests as $t) {
            echo student_row('edit-3', $t['title'], trim($t['subject'] . ' · ' . date('j M Y', (int) $t['submitted_at']), ' ·'),
                '<span class="text-right"><strong>' . round($t['score'] / $t['max_score'] * 100) . '%</strong><small class="d-block text-muted">' . $num($t['score']) . ' of ' . $num($t['max_score']) . '</small></span>', 'test-result.php?attempt=' . (int) $t['id']);
        } ?></div>
      <?php else: ?><?= ui_empty('No test results yet', 'A test shows here when your teacher has released the marks.', 'edit-3') ?><?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</div>

<section class="block" id="badges">
  <header class="block-head"><h2>Your badges</h2></header>
  <?php if ($earned): ?>
    <div class="rows"><?php foreach ($earned as $b):
        $when = array_filter(array_map(static fn($e) => sp_badge_period($e[0]), $b['earned'])); ?>
      <div><span class="row-ico is-ok"><i class="fe fe-<?= $b['icon'] ?>" aria-hidden="true"></i></span>
        <span class="row-main"><strong><?= sp_h($b['name']) ?></strong><small><?= sp_h($b['how']) ?></small><small><?= sp_h($when ? implode(', ', array_slice($when, 0, 3)) . (count($when) > 3 ? ' and ' . (count($when) - 3) . ' more' : '') : 'Earned ' . date('j F Y', strtotime($b['earned'][0][1]))) ?></small></span>
        <?= count($b['earned']) > 1 ? '<span class="badge badge-success">' . count($b['earned']) . ' times</span>' : '' ?></div>
    <?php endforeach; ?></div>
  <?php else: ?><?= ui_empty('No badges yet', 'The list below shows how to earn your first one.', 'award') ?><?php endif; ?>
</section>
<?php if ($toEarn): ?>
<section class="block">
  <header class="block-head"><h2>Badges to earn</h2></header>
  <div class="rows"><?php foreach ($toEarn as $key => $b): ?>
    <div class="pg-badge"><span class="row-ico"><i class="fe fe-<?= $b['icon'] ?>" aria-hidden="true"></i></span>
      <span class="row-main"><strong><?= sp_h($b['name']) ?></strong><small><?= sp_h($b['how']) ?></small>
        <?php if ($b['need'] > 1): ?><span class="meter" aria-hidden="true"><span style="width:<?= round($b['have'] / $b['need'] * 100) ?>%"></span></span><?php endif; ?></span>
      <?php if ($b['need'] > 1): ?><small class="text-muted text-nowrap"><?= $b['have'] ?> of <?= $b['need'] ?></small><?php endif; ?></div>
  <?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
