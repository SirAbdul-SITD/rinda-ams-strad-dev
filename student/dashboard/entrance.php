<?php
// Common Entrance practice for Primary 5 and 6: choose a part or a mixed mock and start; best scores, progress by topic and past rounds. A round itself is practice-round.php.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/entrance-practice.php';
require_once __DIR__ . '/../../includes/student-page.php';

$banks = ce_banks();
if (!ce_open($pdo, $student) || !$banks) {
    student_flash('Common Entrance practice is not open for your class.', 'info');
    header('Location: index.php');
    exit;
}
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$text = static fn(string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok()) {
            throw new CbtError('Your session expired. Please try again.');
        }
        $id = ce_start($pdo, $student, $text('subject'), $text('topic'), (int) $text('count'), $text('timed') === '1');
        header('Location: practice-round.php?id=' . $id);
    } catch (CbtError $e) {
        student_flash($e->getMessage(), 'danger');
        header('Location: entrance.php');
    }
    exit;
}

$open = pr_open($pdo, $student);
$rounds = ce_history($pdo, $user_id);
$sum = ce_summary($rounds);
$weak = ce_weak($sum);
$part = isset($banks[$text('subject')]) ? $text('subject') : 'mock';
$topic = $part !== 'mock' && isset($banks[$part]['topics'][$text('topic')]) ? $text('topic') : '';
$data = array_map(static fn($b) => ['all' => count($b['questions']), 'topics' => $b['topics']], $banks);

$pageTitle = 'Common Entrance practice';
$extraHead = <<<'CSS'
<style>
  .pr-form{max-width:640px}.pr-form fieldset{margin:0 0 1.25rem}.pr-form legend,.pr-form .form-group>label{margin-bottom:.375rem;font-size:.875rem;font-weight:500}
  .pr-pick{display:flex;flex-wrap:wrap;gap:.5rem}.pr-pick label{position:relative;flex:1 1 6rem;margin:0;cursor:pointer}.pr-pick input{position:absolute;opacity:0}
  .pr-pick span{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:48px;height:100%;padding:.5rem;border:1px solid var(--border-2);border-radius:var(--r-md);font-weight:500;text-align:center;overflow-wrap:anywhere}
  .pr-pick small{color:var(--text-2)}.pr-pick input:checked+span{border-color:var(--accent);background:var(--accent-subtle);color:var(--accent-text);box-shadow:inset 0 0 0 1px var(--accent)}
  .pr-pick input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
  .pr-parts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.pr-parts label:first-child,.pr-parts label:last-child:nth-child(even){grid-column:1/-1}
  .pr-sum{margin:0 0 1rem;color:var(--text-2)}.rows .row-end{white-space:nowrap}
</style>
CSS;
$extraScripts = '<script type="application/json" id="prData">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>' . <<<'JS'
<script>
(function () {
  var form = document.getElementById('prForm'), data = JSON.parse(document.getElementById('prData').textContent), topic = form.elements.topic, box = document.getElementById('prTopicBox'), first = topic.value;
  function on(name) { var x = form.querySelector('[name=' + name + ']:checked'); return x ? x.value : ''; }
  function topics(keep) {
    var d = data[on('subject')], t;
    topic.length = 0;
    topic.add(new Option('Mixed: all topics', ''));
    box.hidden = !d;
    if (d) { for (t in d.topics) { topic.add(new Option(t + ' (' + d.topics[t] + ')', t, false, t === keep)); } }
  }
  function sum() {
    var d = data[on('subject')], want = +on('count'), have = d ? (topic.value ? d.topics[topic.value] : d.all) : want, n = Math.min(have, want);
    document.getElementById('prSum').textContent = 'This round: ' + n + (n === 1 ? ' question' : ' questions') + (d ? '' : ' from all parts') + (on('timed') === '1' ? ', ' + n + (n === 1 ? ' minute.' : ' minutes.') : ', no timer.')
      + (have < want ? ' There are no more questions on this topic yet.' : '');
    [].forEach.call(form.querySelectorAll('.pr-min'), function (x) { x.hidden = on('timed') !== '1'; });
  }
  form.addEventListener('change', function (e) { if (e.target.name === 'subject') { topics(''); } sum(); });
  form.addEventListener('submit', function () { var b = form.querySelector('button'); setTimeout(function () { b.disabled = true; }, 0); });
  topics(first); sum();
  window.addEventListener('pageshow', function () { form.querySelector('button').disabled = false; if (box.hidden !== !data[on('subject')]) { topics(''); } sum(); });
})();
</script>
JS;
require __DIR__ . '/../includes/page-top.php';
$pick = static fn(string $name, string $value, bool $on, string $html): string => '<label><input type="radio" name="' . $name . '" value="' . sp_h($value) . '"' . ($on ? ' checked' : '') . '><span>' . $html . '</span></label>';
?>
<header class="phead"><div><h1 class="page-title">Common Entrance practice</h1><p>Practice questions written for Rinda, for the National Common Entrance. They are not past questions, and your score does not count for your report card.</p></div></header>
<?php if ($open): ?>
<section class="block">
  <header class="block-head"><h2>Not finished yet</h2></header>
  <div class="rows"><?= student_row('play-circle', $open['subject'] . ($open['topic'] !== null ? ': ' . $open['topic'] : ''), count(pr_answers($open)) . ' of ' . (int) $open['total'] . ' answered'
      . ($open['ends_at'] !== null ? ' · ' . quiz_minutes(max(1, (int) ceil(((int) $open['ends_at'] - time()) / 60))) . ' left' : ''), '<span class="btn btn-primary">Go on</span>', 'practice-round.php?id=' . (int) $open['id']) ?></div>
</section>
<?php endif; ?>
<div class="row">
<div class="col-lg-7">
<section class="block">
  <header class="block-head"><h2>Start a round</h2></header>
  <div class="block-body">
    <form method="post" action="entrance.php" id="prForm" class="pr-form" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= sp_h($_SESSION['csrf_token']) ?>">
      <fieldset><legend>What to practise</legend><div class="pr-pick pr-parts"><?= $pick('subject', 'mock', $part === 'mock', CE_MOCK . '<small>Questions from all parts</small>') ?><?php foreach ($banks as $file => $b) { echo $pick('subject', $file, $file === $part, sp_h($b['subject'])); } ?></div></fieldset>
      <div class="form-group" id="prTopicBox"<?= $part === 'mock' ? ' hidden' : '' ?>><label for="prTopic">Topic</label><select class="custom-select" id="prTopic" name="topic"><option value="">Mixed: all topics</option><?php if ($topic !== ''): ?><option selected value="<?= sp_h($topic) ?>"><?= sp_h($topic) ?></option><?php endif; ?></select></div>
      <fieldset><legend>How many questions</legend><div class="pr-pick"><?php foreach (CE_COUNTS as $n) { echo $pick('count', (string) $n, $n === CE_COUNTS[0], $n . '<small class="pr-min">' . $n . ' minutes</small>'); } ?></div></fieldset>
      <fieldset><legend>Timer</legend><div class="pr-pick"><?= $pick('timed', '1', true, 'With a timer') . $pick('timed', '0', false, 'No timer') ?></div></fieldset>
      <p class="pr-sum" id="prSum" role="status"></p>
      <button class="btn btn-primary btn-lg">Start</button>
      <?php if ($open): ?><p class="text-muted mt-2 mb-0">A new round ends the one you have not finished.</p><?php endif; ?>
    </form>
  </div>
</section>
</div>
<div class="col-lg-5">
<?php if ($weak): ?>
<section class="block">
  <header class="block-head"><h2>Topics to work on</h2></header>
  <div class="rows"><?php foreach ($weak as $t) {
      echo student_row('trending-up', $t['topic'], $t['subject'] . ' · ' . $t['right'] . ' of ' . $t['of'] . ' right', '<span class="btn btn-secondary">Practise</span>',
          'entrance.php?' . http_build_query(['subject' => $t['file'], 'topic' => $t['topic']]) . '#prForm');
  } ?></div>
</section>
<?php endif; ?>
<section class="block">
  <header class="block-head"><h2>Best scores</h2></header>
  <?php if ($sum['parts']): ?><div class="rows"><?php foreach ($sum['parts'] as $name => $p) {
      echo student_row('award', (string) $name, ce_n($p['rounds'], 'round') . ' · last time ' . $p['last'] . '%', '<span class="row-end"><strong>' . $p['best'] . '%</strong></span>');
  } ?></div>
  <?php else: ?><?= ui_empty('No rounds yet', 'Your best score in each part shows here after your first round.', 'award') ?><?php endif; ?>
</section>
</div>
</div>
<?php if ($rounds): ?>
<div class="row">
<div class="col-lg-7"><?= ce_topics_html($sum) ?></div>
<div class="col-lg-5">
<section class="block">
  <header class="block-head"><h2>Past rounds</h2></header>
  <div class="rows"><?php foreach (array_slice($rounds, 0, 20) as $r) {
      echo student_row('check-circle', $r['subject'] . ($r['topic'] !== null ? ': ' . $r['topic'] : ''), ucfirst(cbt_when($r['finished_at'])),
          '<span class="row-end"><strong>' . (int) $r['score'] . ' of ' . (int) $r['total'] . '</strong></span>', 'practice-round.php?id=' . (int) $r['id']);
  } ?></div>
</section>
</div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
