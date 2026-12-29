<?php
// Academics > Timetable > Make my day: Rinda works out all lesson times. First the plan, then Save. Rules: includes/timetable-day.php.
declare(strict_types=1);

$pageTitle  = 'Make my day';
$activePage = 'timetable';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/timetable-day.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$many = static fn(int $n, string $one, string $more = ''): string => number_format($n) . ' ' . ($n === 1 ? $one : ($more ?: $one . 's'));
$csrf = (string) $_SESSION['csrf_token'];
$bad = '';
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$plan = null;
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
            throw new RuntimeException('This page was open too long. Please press Save once more.');
        }
        $want = tt_day_read($_POST);
        $who = tt_day_save($pdo, $want, is_string($_POST['mark'] ?? null) ? $_POST['mark'] : '', !empty($_POST['move_ok']), !empty($_POST['lose_ok']));
        require_once __DIR__ . '/../../includes/activity-log.php';
        $who === null || activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'update', 'academics/timetable-day.php', 'Made the school day: ' . $many($want['lessons'], 'lesson') . ' of ' . $want['minutes']
            . ' minutes from ' . timetable_time($want['start']) . ($want['breaks'] ? ', breaks: ' . implode(', ', array_column($want['breaks'], 0)) : ''));
        if ($who) {
            require_once __DIR__ . '/../../includes/notices.php';
            notice($pdo, 'timetable', 'staff', $who, 'Timetable changed', 'The lesson times have changed. Open your timetable to see them.', ['staffs' => 'academics/timetable.php', 'admin' => 'academics/timetable.php'], 'tt');
        }
        $_SESSION['tt_flash'] = ['type' => 'success', 'message' => 'Your school day is saved.' . (array_sum(array_column(tt_day_use($pdo), 0)) ? '' : ' Now fill in the week of each class.')];
        header('Location: timetable.php?view=periods');
        exit;
    } catch (PDOException $e) {
        error_log('timetable day: ' . $e->getMessage());
        $bad = 'Could not save the periods. Please try again.';
    } catch (RuntimeException $e) {
        $bad = $e->getMessage();
    }
}

$periods = timetable_periods($pdo);
$use = tt_day_use($pdo);
$now = tt_day_now($periods);
if (isset($in['start'])) {
    try {
        $form = tt_day_read($in);
        $plan = tt_day_plan($form, $periods, $use);
    } catch (RuntimeException $e) {
        $bad = $bad ?: $e->getMessage();
        // what was typed stays in the boxes
        $t = static fn(string $k): string => is_scalar($in[$k] ?? null) ? (string) $in[$k] : '';
        $form = ['start' => $t('start'), 'minutes' => $t('minutes'), 'lessons' => $t('lessons'), 'breaks' => []];
        foreach (is_array($in['break_name'] ?? null) ? $in['break_name'] : [] as $i => $name) {
            $one = static fn(string $k) => is_scalar($in[$k][$i] ?? null) ? (string) $in[$k][$i] : '';
            if (is_scalar($name) && ($name !== '' || $one('break_minutes') !== '')) {
                $form['breaks'][] = [(string) $name, (int) $one('break_after'), $one('break_minutes')];
            }
        }
    }
}
$form = $form ?? $now;
$inUse = array_sum(array_column($use, 0));
$row = static function (int $i, array $b, int $lessons) use ($h): string {
    $opts = '<option value="0"' . ((int) $b[1] === 0 ? ' selected' : '') . '>Before the first lesson</option>';
    for ($n = 1; $n <= 15; $n++) {
        $opts .= '<option value="' . $n . '"' . ((int) $b[1] === $n ? ' selected' : '') . ($n > $lessons ? ' hidden disabled' : '') . '>After lesson ' . $n . '</option>';
    }
    return '<div class="day-break"><div><label for="bn' . $i . '">Name</label><input class="form-control" id="bn' . $i . '" name="break_name[]" maxlength="40" value="' . $h($b[0]) . '" placeholder="Break"></div>'
        . '<div><label for="ba' . $i . '">When</label><select class="custom-select" id="ba' . $i . '" name="break_after[]">' . $opts . '</select></div>'
        . '<div><label for="bm' . $i . '">Minutes</label><input class="form-control" type="number" inputmode="numeric" id="bm' . $i . '" name="break_minutes[]" min="5" max="180" value="' . $h($b[2]) . '"></div>'
        . '<button type="button" class="btn btn-outline-secondary day-off" aria-label="Take this break out"><span class="fe fe-x" aria-hidden="true"></span></button></div>';
};

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  .day-three{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;max-width:44rem;margin-bottom:1rem}
  .day-break{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) 6.5rem 44px;gap:.75rem;align-items:end;max-width:44rem;margin-bottom:.75rem}
  .day-off{min-height:44px;padding:0;width:44px}
  .day-plan .row-time{width:9.5rem}.day-plan .is-break{color:var(--text-2)}
  .alert .day-q{display:flex;gap:.75rem;align-items:flex-start;min-height:44px;margin:.5rem 0 0!important;padding:.25rem 0;font-weight:500;cursor:pointer}.day-q input{flex:none;width:22px;height:22px;margin:0}
  @media (max-width:767.98px){.day-three{grid-template-columns:1fr 1fr}.day-three>:first-child{grid-column:1/-1}.day-break{grid-template-columns:minmax(0,1fr) 5.5rem 44px;padding-bottom:.75rem;border-bottom:1px solid var(--border)}.day-break>:first-child{grid-column:1/-1}.day-plan .row-time{width:5.25rem;white-space:normal}}
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead"><div><h1 class="page-title">Make my day</h1><p>Type how your school day goes. Rinda works out all the times, and you see them before anything is saved.</p></div>
      <div class="phead-actions"><a class="btn btn-secondary" href="timetable.php?view=periods">Back</a></div></div>
    <?php if ($bad !== ''): ?><div class="alert alert-danger" role="alert"><?= $h($bad) ?></div><?php endif; ?>

    <form method="get" class="block" id="dayForm">
      <header class="block-head"><h2>Your day</h2><?php if ($periods): ?><p>Filled in from the periods you have now.</p><?php endif; ?></header>
      <div class="block-body">
        <div class="day-three">
          <div><label for="d_start">The day starts at</label><input type="time" class="form-control" id="d_start" name="start" required value="<?= $h($form['start']) ?>"></div>
          <div><label for="d_min">Minutes in a lesson</label><input type="number" inputmode="numeric" class="form-control" id="d_min" name="minutes" min="10" max="180" required value="<?= $h($form['minutes']) ?>"></div>
          <div><label for="d_num">Lessons in a day</label><input type="number" inputmode="numeric" class="form-control" id="d_num" name="lessons" min="1" max="15" required value="<?= $h($form['lessons']) ?>"></div>
        </div>
        <h3 class="h6">Breaks, assembly and other times without lessons</h3>
        <div id="dayBreaks"><?php foreach (array_values($form['breaks']) as $i => $b) { echo $row($i, $b, (int) $form['lessons']); } ?></div>
        <button type="button" class="btn btn-outline-secondary" id="dayAdd"><span class="fe fe-plus mr-1" aria-hidden="true"></span>Add a break</button>
        <div class="mt-3"><button class="btn btn-<?= $plan ? 'outline-primary' : 'primary' ?>">Show me the day</button></div>
      </div>
    </form>
    <template id="dayRow"><?= $row(99, ['', max(1, (int) ceil((int) $form['lessons'] / 2)), ''], (int) $form['lessons']) ?></template>

    <?php if ($plan): ?>
    <form method="post" class="block" id="dayPlan">
      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="mark" value="<?= $h($plan['mark']) ?>">
      <input type="hidden" name="start" value="<?= $h($form['start']) ?>"><input type="hidden" name="minutes" value="<?= $h($form['minutes']) ?>"><input type="hidden" name="lessons" value="<?= $h($form['lessons']) ?>">
      <?php foreach ($form['breaks'] as $b): ?><input type="hidden" name="break_name[]" value="<?= $h($b[0]) ?>"><input type="hidden" name="break_after[]" value="<?= $h($b[1]) ?>"><input type="hidden" name="break_minutes[]" value="<?= $h($b[2]) ?>"><?php endforeach; ?>
      <header class="block-head"><h2>This is the day</h2><p><?= $h(timetable_time($plan['rows'][0]['start_time']) . ' to ' . timetable_time(end($plan['rows'])['end_time'])) ?></p></header>
      <div class="rows day-plan">
        <?php foreach ($plan['rows'] as $r): $w = $r['was'];
            $same = $w && $w['start_time'] === $r['start_time'] && $w['end_time'] === $r['end_time'];
            $n = $w ? ($use[(int) $w['id']][0] ?? 0) : 0; ?>
          <div<?= $r['is_break'] ? ' class="is-break"' : '' ?>><span class="row-time"><?= $h(timetable_time($r['start_time']) . ' – ' . timetable_time($r['end_time'])) ?></span>
            <span class="row-main"><?= $r['is_break'] ? $h($r['label']) : '<strong>' . $h($r['label']) . '</strong>' ?><?php if ($periods && $w && !$same): ?><small>Now <?= $h(timetable_time($w['start_time']) . ' – ' . timetable_time($w['end_time'])) ?><?= $n && !$r['is_break'] ? ' · ' . $many($n, 'lesson') . ' on the timetables' : '' ?></small><?php endif; ?></span>
            <?php if ($periods): ?><span class="badge badge-<?= !$w ? 'success' : ($same ? 'secondary' : 'warning') ?>"><?= !$w ? 'New' : ($same ? 'Same' : 'New times') ?></span><?php endif; ?></div>
        <?php endforeach; ?>
        <?php foreach ($plan['gone'] as $p): [$n, $c] = $use[(int) $p['id']] ?? [0, 0]; ?>
          <div><span class="row-time"><s><?= $h(timetable_time($p['start_time']) . ' – ' . timetable_time($p['end_time'])) ?></s></span>
            <span class="row-main"><?= $h($p['label']) ?><small><?= $n ? $many($n, 'lesson') . ' in ' . $many($c, 'class', 'classes') . ' stand in it' : 'Nothing stands in it' ?></small></span><span class="badge badge-danger">Goes away</span></div>
        <?php endforeach; ?>
      </div>
      <div class="block-body">
        <?php if ($plan['moved'] || $plan['lost']): ?>
          <div class="alert alert-<?= $plan['lost'] ? 'danger' : 'warning' ?> mt-3"><strong>Your timetables are in use.</strong>
            <?php if ($plan['moved']): ?><label class="day-q"><input type="checkbox" name="move_ok" value="1" required><span>Yes, change the times of <?= $many($plan['moved'], 'lesson') ?>. Every subject and teacher stays in the same period.</span></label><?php endif; ?>
            <?php if ($plan['lost']): ?><label class="day-q"><input type="checkbox" name="lose_ok" value="1" required><span>Yes, delete the <?= $many($plan['lost'], 'lesson') ?> in the period<?= count($plan['gone']) === 1 ? '' : 's' ?> that go<?= count($plan['gone']) === 1 ? 'es' : '' ?> away. They cannot be brought back.</span></label><?php endif; ?>
          </div>
        <?php elseif ($inUse && $plan['change']): ?><p class="text-muted mt-3 mb-0">No lesson on your timetables changes.</p><?php endif; ?>
        <?php if ($plan['change']): ?><div class="mt-3"><button class="btn btn-primary">Save this day</button> <a class="btn btn-secondary" href="timetable.php?view=periods">Cancel</a></div>
        <?php else: ?><p class="text-muted mt-3 mb-0">This is how your day is now. There is nothing to save.</p><?php endif; ?>
      </div>
    </form>
    <?php endif; ?>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
(function () {
  var list = document.getElementById('dayBreaks'), add = document.getElementById('dayAdd'), tpl = document.getElementById('dayRow'), num = document.getElementById('d_num'), n = 100, plan = document.getElementById('dayPlan');
  function full() { add.hidden = list.children.length >= 6; }
  function fit() {
    var most = parseInt(num.value, 10) || 1;
    list.querySelectorAll('select').forEach(function (s) {
      Array.prototype.forEach.call(s.options, function (o) { var off = +o.value > most; o.hidden = off; o.disabled = off; });
      if (+s.value > most || !s.value) s.value = String(most);
    });
  }
  add.addEventListener('click', function () {
    var row = tpl.content.firstElementChild.cloneNode(true);
    n++;
    row.querySelectorAll('[id]').forEach(function (e) { var id = e.id.slice(0, 2) + n; row.querySelector('label[for="' + e.id + '"]').htmlFor = id; e.id = id; });
    list.appendChild(row); fit(); full(); row.querySelector('input').focus();
  });
  list.addEventListener('click', function (e) { var b = e.target.closest('.day-off'); if (b) { b.closest('.day-break').remove(); full(); stale(); } });
  /* the plan below belongs to what was typed when it was made */
  function stale() { if (plan) plan.hidden = true; }
  document.getElementById('dayForm').addEventListener('input', stale);
  add.addEventListener('click', stale);
  num.addEventListener('change', fit);
  full();
  if (plan) plan.scrollIntoView({ block: 'start' });
})();
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
