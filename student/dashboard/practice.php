<?php
// Exam practice for JSS and SS: choose a subject and start a round; best scores, topics to work on, past rounds, and the practice tests teachers set.
require __DIR__ . '/../settings.php';
student_need('practice');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/practice.php';
require_once __DIR__ . '/../../includes/student-page.php';

require_once __DIR__ . '/../../includes/entrance-practice.php';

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
        $id = pr_start($pdo, $student, $text('exam'), $text('subject'), $text('topic'), (int) $text('count'), $text('timed') === '1');
        header('Location: practice-round.php?id=' . $id);
    } catch (CbtError $e) {
        student_flash($e->getMessage(), 'danger');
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
$data = array_map(static fn($b) => ['exams' => $b['exams'], 'all' => count($b['questions']), 'topics' => $b['topics']], $banks);

$pageTitle = 'Exam practice';
$extraHead = <<<'CSS'
<style>
  .pr-form{max-width:640px}.pr-form fieldset{margin:0 0 1.25rem}.pr-form legend,.pr-form .form-group>label{margin-bottom:.375rem;font-size:.875rem;font-weight:500}
  .pr-pick{display:flex;flex-wrap:wrap;gap:.5rem}.pr-pick label{position:relative;flex:1 1 6rem;margin:0;cursor:pointer}.pr-pick input{position:absolute;opacity:0}
  .pr-pick span{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:48px;padding:.5rem;border:1px solid var(--border-2);border-radius:var(--r-md);font-weight:500;text-align:center}
  .pr-pick small{color:var(--text-2)}.pr-pick input:checked+span{border-color:var(--accent);background:var(--accent-subtle);color:var(--accent-text);box-shadow:inset 0 0 0 1px var(--accent)}
  .pr-pick input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
  .pr-sum{margin:0 0 1rem;color:var(--text-2)}.rows .row-end{white-space:nowrap}
</style>
CSS;
$extraScripts = '<script type="application/json" id="prData">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>' . <<<'JS'
<script>
(function () {
  var form = document.getElementById('prForm');
  if (!form) { return; }
  var data = JSON.parse(document.getElementById('prData').textContent), subject = form.elements.subject, topic = form.elements.topic, all = [].slice.call(subject.options), first = topic.value;
  function on(name) { var x = form.querySelector('[name=' + name + ']:checked'); return x ? x.value : ''; }
  function topics(keep) {
    var d = data[subject.value], t;
    topic.length = 0;
    if (!d) { return; }
    topic.add(new Option('Mixed: all topics', ''));
    for (t in d.topics) { topic.add(new Option(t + ' (' + d.topics[t] + ')', t, false, t === keep)); }
  }
  function subjects() { // only those of the chosen exam
    var exam = on('exam') || form.elements.exam.value, was = subject.value;
    subject.length = 0;
    all.forEach(function (o) { if (data[o.value].exams.indexOf(exam) >= 0) { subject.add(o); } });
    subject.value = was;
    if (subject.selectedIndex < 0) { subject.selectedIndex = 0; }
  }
  function sum() {
    var d = data[subject.value], have = d ? (topic.value ? d.topics[topic.value] : d.all) : 0, n = Math.min(have, +on('count'));
    document.getElementById('prSum').textContent = 'This round: ' + n + (n === 1 ? ' question' : ' questions') + (on('timed') === '1' ? ', ' + n + (n === 1 ? ' minute.' : ' minutes.') : ', no timer.')
      + (have < +on('count') ? ' There are no more questions on this topic yet.' : '');
    [].forEach.call(form.querySelectorAll('.pr-min'), function (x) { x.hidden = on('timed') !== '1'; });
  }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'exam') { subjects(); }
    if (e.target.name === 'exam' || e.target === subject) { topics(''); }
    sum();
  });
  subjects(); topics(first); sum();
  window.addEventListener('pageshow', sum);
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
      <div class="form-group"><label for="prSubject">Subject</label><select class="custom-select" id="prSubject" name="subject"><?php foreach ($banks as $key => $b): ?><option value="<?= sp_h($key) ?>"<?= $key === $file ? ' selected' : '' ?>><?= sp_h($b['subject']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="prTopic">Topic</label><select class="custom-select" id="prTopic" name="topic"><option value="">Mixed: all topics</option><?php if ($topic !== ''): ?><option selected value="<?= sp_h($topic) ?>"><?= sp_h($topic) ?></option><?php endif; ?></select></div>
      <fieldset><legend>How many questions</legend><div class="pr-pick"><?php foreach (PR_COUNTS as $n): ?><label><input type="radio" name="count" value="<?= $n ?>"<?= $n === PR_COUNTS[0] ? ' checked' : '' ?>><span><?= $n ?><small class="pr-min"><?= $n ?> minutes</small></span></label><?php endforeach; ?></div></fieldset>
      <fieldset><legend>Timer</legend><div class="pr-pick"><label><input type="radio" name="timed" value="1" checked><span>With a timer</span></label><label><input type="radio" name="timed" value="0"><span>No timer</span></label></div></fieldset>
      <p class="pr-sum" id="prSum" role="status"></p>
      <button class="btn btn-primary btn-lg">Start</button>
      <?php if ($open): ?><p class="text-muted mt-2 mb-0">A new round ends the one you have not finished.</p><?php endif; ?>
    </form>
  </div>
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
      echo student_row('check-circle', $r['subject'] . ($r['topic'] !== null ? ': ' . $r['topic'] : ''), $r['exam'] . ' style · ' . ucfirst(cbt_when($r['finished_at'])),
          '<span class="row-end"><strong>' . (int) $r['score'] . ' of ' . (int) $r['total'] . '</strong></span>', 'practice-round.php?id=' . (int) $r['id']);
  } ?></div>
</section>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
