<?php
// Exam practice for JSS and SS: choose a subject and start a round; best scores, topics to work on, past rounds, and the practice tests teachers set.
require __DIR__ . '/../settings.php';
student_need('practice');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/practice.php';
require_once __DIR__ . '/../../includes/student-page.php';
require_once __DIR__ . '/../../includes/practice-view.php';

$level = pr_level($student);
$entrance = ce_open($pdo, $student);
if ($level === '' && $entrance) {
    header('Location: entrance.php');
    exit;
}
$banks = pr_banks_for($student);
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$text = static fn(string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok()) {
            throw new CbtError('Your session expired. Please try again.');
        }
        if ($text('do') === 'subjects') { // which subjects come first
            $want = array_filter((array) ($_POST['mine'] ?? []), 'is_string');
            pr_choose($pdo, $user_id, array_intersect(array_keys($banks), $want));
            student_flash($want ? 'Saved. Your subjects come first now.' : 'Saved. No subject is chosen now.');
            header('Location: practice.php');
            exit;
        }
        $id = pr_start($pdo, $student, $text('exam'), $text('subject'), $text('topic'), (int) $text('count'), $text('timed') === '1', $text('hard'));
        header('Location: practice-round.php?id=' . $id);
    } catch (CbtError $e) {
        student_flash($e->getMessage(), 'danger');
        header('Location: practice.php');
    } catch (PDOException $e) {
        error_log('student practice: ' . $e->getMessage());
        student_flash('That could not be saved. Please try again.', 'danger');
        header('Location: practice.php');
    }
    exit;
}

$open = pr_open($pdo, $student);
$rounds = pr_history($pdo, $student);
if ($entrance) { // they have their own page
    $rounds = array_values(array_filter($rounds, static fn($r) => $r['exam'] !== CE_EXAM));
}
$best = [];
foreach ($rounds as $r) {
    $key = $r['exam'] . '|' . $r['subject'];
    $best[$key] = $best[$key] ?? ['exam' => $r['exam'], 'subject' => $r['subject'], 'best' => 0, 'rounds' => 0];
    $best[$key]['best'] = max($best[$key]['best'], pr_percent($r));
    $best[$key]['rounds']++;
}
$work = array_slice(array_filter(pr_topics(array_slice($rounds, 0, 20)), static fn($t) => $t['of'] >= 3 && $t['percent'] < 60 && isset($banks[$t['file']])), 0, 5);
$teacher = sp_feature($pdo, 'tests') ? array_filter(cbt_for_student($pdo, $student)['open'], static fn($t) => $t['kind'] === 'practice') : [];

$exams = $level !== '' ? PR_EXAMS[$level] : [];
$last = $rounds[0] ?? null;
$exam = in_array($text('exam'), $exams, true) ? $text('exam') : ($last && in_array($last['exam'], $exams, true) ? $last['exam'] : ($exams[0] ?? ''));
$file = isset($banks[$text('subject')]) ? $text('subject') : (string) (pr_items($last ?? ['questions' => '[]'])[0][0] ?? '');
$file = isset($banks[$file]) ? $file : (string) array_key_first($banks);
$topic = isset($banks[$file]['topics'][$text('topic')]) ? $text('topic') : '';
$hard = isset(PR_HARD[$text('hard')]) ? $text('hard') : '';
$chosen = pr_chosen($pdo, $user_id);
[$firsts, $others] = pr_subject_order($banks, array_values(array_filter($rounds, static fn($r) => $r['exam'] !== CE_EXAM)), $chosen);
if ($text('subject') === '' && $firsts && !in_array($file, $firsts, true)) {
    $file = $firsts[0];
}
$lastOf = []; // percent of the last round in each subject
foreach ($rounds as $r) {
    $lastOf[$r['subject']] = $lastOf[$r['subject']] ?? pr_percent($r);
}
$anyHard = (bool) array_filter($banks, static fn($b) => (bool) $b['hard']);
$data = array_map(static fn($b) => ['name' => $b['subject'], 'exams' => $b['exams'], 'topics' => $b['topics'], 'hard' => $b['hard'] ?: null], $banks);

$pageTitle = 'Exam practice';
$extraHead = <<<'CSS'
<style>
  .pr-form{max-width:640px}.pr-form fieldset{margin:0 0 1.25rem}.pr-form legend,.pr-form .form-group>label{margin-bottom:.375rem;font-size:.875rem;font-weight:500}
  .pr-pick{display:flex;flex-wrap:wrap;gap:.5rem}.pr-pick label{position:relative;flex:1 1 6rem;margin:0;cursor:pointer}.pr-pick input{position:absolute;opacity:0}
  .pr-pick span{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:48px;padding:.5rem;border:1px solid var(--border-2);border-radius:var(--r-md);font-weight:500;text-align:center}
  .pr-pick small{color:var(--text-2)}.pr-pick input:disabled+span{opacity:.55;cursor:default}.pr-pick input:checked+span{border-color:var(--accent);background:var(--accent-subtle);color:var(--accent-text);box-shadow:inset 0 0 0 1px var(--accent)}
  .pr-pick input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
  .pr-pick span{height:100%;overflow-wrap:anywhere}
  .pr-subjects{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:.75rem}.pr-subjects span{min-height:56px}.pr-form h3{margin:.75rem 0 .5rem;font-size:.8125rem;font-weight:500;color:var(--text-2)}
  .pr-levels{flex-wrap:nowrap}.pr-levels label{flex:1 1 auto;min-width:0}.pr-levels span{padding-left:.25rem;padding-right:.25rem}
  .block:has(.pr-go){overflow:visible}.pr-go{position:sticky;bottom:0;z-index:2;display:flex;align-items:center;gap:.75rem;margin:0 -1.5rem -1.5rem;padding:.75rem 1.5rem;border-top:1px solid var(--border);border-radius:0 0 var(--r-lg) var(--r-lg);background:var(--surface)}.pr-go .pr-sum{flex:1 1 0;min-width:0;margin:0}.pr-go .btn{flex:none}
  .pr-mine{border-top:1px solid var(--border);padding:0 1.5rem}.pr-mine .pr-boxes{display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));margin-bottom:1rem}.pr-mine label{display:flex;align-items:center;gap:.75rem;min-height:44px;margin:0;font-weight:400;cursor:pointer}.pr-mine input{flex:none;width:20px;height:20px}
  @media (max-width:767.98px){.pr-go{bottom:calc(var(--tabbar-h) + var(--safe-b));margin:0 -1rem -1rem;padding:.75rem 1rem}.pr-mine{padding:0 1rem}}
  .pr-sum{margin:0 0 1rem;color:var(--text-2)}.rows .row-end{white-space:nowrap}
</style>
CSS;
$extraScripts = '<script type="application/json" id="prData">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>' . <<<'JS'
<script>
(function () {
  var form = document.getElementById('prForm');
  if (!form) { return; }
  var data = JSON.parse(document.getElementById('prData').textContent), topic = form.elements.topic, cards = [].slice.call(form.querySelectorAll('[name=subject]')), levels = document.getElementById('prLevels'), first = topic.value;
  function on(name) { var x = form.querySelector('[name=' + name + ']:checked'); return x ? x.value : ''; }
  function count(d, t) { // questions of a topic, or of all topics, of the chosen level
    var level = d.hard ? on('hard') : '', n = 0, k;
    for (k in d.topics) { if (!t || k === t) { n += level ? d.hard[k][level] || 0 : d.topics[k]; } }
    return n;
  }
  function topics(keep) {
    var d = data[on('subject')], t, o;
    topic.length = 0;
    topic.add(new Option('Mixed: all topics', ''));
    if (!d) { return; }
    for (t in d.topics) { o = new Option(t + ' (' + count(d, t) + ')', t, false, t === keep && count(d, t) > 0); o.disabled = !count(d, t); topic.add(o); }
  }
  function subjects() { // those that are not in the chosen exam stay in sight but cannot be chosen
    var exam = on('exam') || form.elements.exam.value;
    cards.forEach(function (c) {
      var off = data[c.value].exams.indexOf(exam) < 0, small = c.parentNode.querySelector('small');
      c.disabled = off;
      if (!small.dataset.say) { small.dataset.say = small.textContent || ' '; }
      small.textContent = off ? 'Not in ' + exam : small.dataset.say.trim();
      small.hidden = !small.textContent;
      if (off) { c.checked = false; }
    });
    if (!on('subject')) { cards.filter(function (c) { return !c.disabled; })[0].checked = true; }
  }
  function level() { if (levels) { levels.hidden = !data[on('subject')].hard; } }
  function sum() {
    var d = data[on('subject')], have = count(d, topic.value), n = Math.min(have, +on('count'));
    document.getElementById('prSum').textContent = d.name + ': ' + n + (n === 1 ? ' question' : ' questions') + (on('timed') === '1' ? ', ' + n + (n === 1 ? ' minute' : ' minutes') : ', no timer')
      + (have < +on('count') ? '. There are no more like this yet.' : '');
    [].forEach.call(form.querySelectorAll('.pr-min'), function (x) { x.hidden = on('timed') !== '1'; });
  }
  function all(keep) { subjects(); level(); topics(keep); sum(); }
  form.addEventListener('change', function (e) {
    var name = e.target.name, was = on('subject');
    if (name === 'exam') { subjects(); if (on('subject') !== was) { topics(''); } level(); }
    if (name === 'subject') { level(); topics(''); }
    if (name === 'hard') { topics(topic.value); }
    sum();
  });
  form.addEventListener('submit', function () { var b = form.querySelector('.pr-go .btn'); setTimeout(function () { b.disabled = true; }, 0); });
  all(first);
  window.addEventListener('pageshow', function () { form.querySelector('.pr-go .btn').disabled = false; all(topic.value); });
})();
</script>
JS;
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title">Exam practice</h1><p>Practice questions written for Rinda in the style of these exams. They are not past questions.</p></div></header>
<?php if (!$banks): ?>
<section class="block"><?= $level === '' ? ui_empty('Exam practice starts in JSS 1', 'Your teachers may set practice tests for you under Tests.', 'target') : ui_empty('No practice questions yet', 'Questions for your class will show here.', 'target') ?></section>
<?php else: ?>
<?php if ($open): $answered = count(pr_answers($open)); ?>
<section class="block">
  <header class="block-head"><h2>Not finished yet</h2></header>
  <div class="rows"><?= student_row('play-circle', $open['subject'] . ($open['topic'] !== null ? ': ' . $open['topic'] : ''), $open['exam'] . ' style · ' . $answered . ' of ' . (int) $open['total'] . ' answered'
      . ($open['ends_at'] !== null ? ' · ' . quiz_minutes(max(1, (int) ceil(((int) $open['ends_at'] - time()) / 60))) . ' left' : ''), '<span class="btn btn-primary">Go on</span>', 'practice-round.php?id=' . (int) $open['id']) ?></div>
</section>
<?php endif; ?>
<div class="row">
<div class="col-lg-7">
<section class="block">
  <header class="block-head"><h2>Start a round</h2><?= count($exams) === 1 ? '<p>' . sp_h($exam) . ' style</p>' : '' ?></header>
  <div class="block-body">
    <form method="post" action="practice.php" id="prForm" class="pr-form" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= sp_h($_SESSION['csrf_token']) ?>">
      <?php if (count($exams) > 1): ?>
      <fieldset><legend>Exam style</legend><div class="pr-pick"><?php foreach ($exams as $x): ?><label><input type="radio" name="exam" value="<?= $x ?>"<?= $x === $exam ? ' checked' : '' ?>><span><?= $x ?></span></label><?php endforeach; ?></div></fieldset>
      <?php else: ?><input type="hidden" name="exam" value="<?= sp_h($exam) ?>"><?php endif; ?>
      <fieldset><legend>Subject</legend>
        <?php foreach ([[$chosen ? "My subjects and the last ones I practised" : "The last ones I practised", $firsts], [$firsts ? 'Other subjects' : '', $others]] as [$head, $list]): if ($list): ?>
          <?= $head !== '' ? '<h3>' . $head . '</h3>' : '' ?>
          <div class="pr-pick pr-subjects"><?php foreach ($list as $key): $b = $banks[$key]; ?><label><input type="radio" name="subject" value="<?= sp_h($key) ?>"<?= $key === $file ? ' checked' : '' ?>><span><?= sp_h($b['subject']) ?><small><?= isset($lastOf[$b['subject']]) ? 'Last time ' . $lastOf[$b['subject']] . '%' : '' ?></small></span></label><?php endforeach; ?></div>
        <?php endif; endforeach; ?>
      </fieldset>
      <?php if ($anyHard): ?>
      <fieldset id="prLevels"<?= $banks[$file]['hard'] ? '' : ' hidden' ?>><legend>How hard</legend><div class="pr-pick pr-levels"><?php foreach (['' => 'Mixed'] + PR_HARD as $k => $v): ?><label><input type="radio" name="hard" value="<?= $k ?>"<?= $k === $hard ? ' checked' : '' ?>><span><?= $v ?></span></label><?php endforeach; ?></div></fieldset>
      <?php endif; ?>
      <div class="form-group"><label for="prTopic">Topic</label><select class="custom-select" id="prTopic" name="topic"><option value="">Mixed: all topics</option><?php if ($topic !== ''): ?><option selected value="<?= sp_h($topic) ?>"><?= sp_h($topic) ?></option><?php endif; ?></select></div>
      <fieldset><legend>How many questions</legend><div class="pr-pick"><?php foreach (PR_COUNTS as $n): ?><label><input type="radio" name="count" value="<?= $n ?>"<?= $n === PR_COUNTS[0] ? ' checked' : '' ?>><span><?= $n ?><small class="pr-min"><?= $n ?> minutes</small></span></label><?php endforeach; ?></div></fieldset>
      <fieldset><legend>Timer</legend><div class="pr-pick"><label><input type="radio" name="timed" value="1" checked><span>With a timer</span></label><label><input type="radio" name="timed" value="0"><span>No timer</span></label></div></fieldset>
      <?php if ($open): ?><p class="text-muted">A new round ends the one you have not finished.</p><?php endif; ?>
      <div class="pr-go"><p class="pr-sum" id="prSum" role="status"></p><button class="btn btn-primary btn-lg">Start</button></div>
    </form>
  </div>
  <?php if (count($banks) > 8): ?>
  <details class="fold pr-mine"><summary>Choose my subjects<?= $chosen ? ' (' . count(array_intersect($chosen, array_keys($banks))) . ')' : '' ?></summary>
    <form method="post" action="practice.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= sp_h($_SESSION['csrf_token']) ?>"><input type="hidden" name="do" value="subjects">
      <p class="text-muted">Tick the subjects you are preparing for. They come first in the list above; all the others stay below.</p>
      <div class="pr-boxes"><?php foreach ($banks as $key => $b): ?><label><input type="checkbox" name="mine[]" value="<?= sp_h($key) ?>"<?= in_array($key, $chosen, true) ? ' checked' : '' ?>> <?= sp_h($b['subject']) ?></label><?php endforeach; ?></div>
      <button class="btn btn-secondary">Save my subjects</button>
    </form>
  </details>
  <?php endif; ?>
</section>
</div>
<div class="col-lg-5">
<?php if ($teacher): ?>
<section class="block">
  <header class="block-head"><h2>From your teachers</h2></header>
  <div class="rows"><?php foreach ($teacher as $t) {
      echo student_row('target', $t['title'], $t['subject'] . ' · ' . (int) $t['questions'] . ((int) $t['questions'] === 1 ? ' question' : ' questions') . ' · ' . quiz_minutes((int) $t['minutes']), $t['running'] ? '<span class="badge badge-warning">Go on</span>' : '', 'test.php?id=' . (int) $t['id']);
  } ?></div>
</section>
<?php endif; ?>
<?php if ($work): ?>
<section class="block">
  <header class="block-head"><h2>Topics to work on</h2></header>
  <div class="rows"><?php foreach ($work as $t) {
      echo student_row('trending-up', $t['topic'], $t['subject'] . ' · ' . $t['right'] . ' of ' . $t['of'] . ' right', '<span class="btn btn-secondary">Practise</span>',
          'practice.php?' . http_build_query(['exam' => $t['exam'], 'subject' => $t['file'], 'topic' => $t['topic']]) . '#prForm');
  } ?></div>
</section>
<?php endif; ?>
<section class="block">
  <header class="block-head"><h2>Best scores</h2></header>
  <?php if ($best): ?><div class="rows"><?php foreach ($best as $b) {
      echo student_row('award', $b['subject'], $b['exam'] . ' style · ' . $b['rounds'] . ($b['rounds'] === 1 ? ' round' : ' rounds'), '<span class="row-end"><strong>' . $b['best'] . '%</strong></span>');
  } ?></div>
  <?php else: ?><?= ui_empty('No rounds yet', 'Your best score in each subject shows here after your first round.', 'award') ?><?php endif; ?>
</section>
</div>
</div>
<?php if ($rounds): ?>
<section class="block">
  <header class="block-head"><h2>Past rounds</h2></header>
  <div class="rows"><?php foreach (array_slice($rounds, 0, 20) as $r) {
      echo student_row('check-circle', $r['subject'] . ($r['topic'] !== null ? ': ' . $r['topic'] : ''), $r['exam'] . ' style · ' . (($h = pr_hardness($r)) !== '' ? PR_HARD[$h] . ' · ' : '') . ucfirst(cbt_when($r['finished_at'])),
          '<span class="row-end"><strong>' . (int) $r['score'] . ' of ' . (int) $r['total'] . '</strong></span>', 'practice-round.php?id=' . (int) $r['id']);
  } ?></div>
</section>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
