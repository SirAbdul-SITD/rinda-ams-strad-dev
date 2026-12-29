<?php
// The class timetable: one day at a time on a phone, the whole week on a wide screen.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/timetable-print.php';

$periods = timetable_periods($pdo);
$grid = timetable_grid($pdo, 'class_id', (int) $student['class_id']);
$now = date('H:i:s');
$today = (int) date('N');

// Opens at today, or at the next school day once today's lessons are over.
$last = '';
foreach ($periods as $p) {
    if (!$p['is_break'] && isset($grid[$today][(int) $p['id']])) {
        $last = max($last, (string) $p['end_time']);
    }
}
$open = $today;
if ($last === '' || $now >= $last) {
    for ($i = 1; $i <= 7 && ($i === 1 || empty($grid[$open])); $i++) {
        $open = ($today + $i - 1) % 7 + 1;
    }
}
$asked = is_scalar($_GET['day'] ?? null) ? (int) $_GET['day'] : 0;
$open = isset(TIMETABLE_DAYS[$asked]) ? $asked : (isset(TIMETABLE_DAYS[$open]) ? $open : 1);

$pageTitle = 'Timetable';
$col = 0; // the column of the period that is on now
foreach ($periods as $i => $p) {
    if ($now >= $p['start_time'] && $now < $p['end_time']) {
        $col = $i + 2;
    }
}
$extraHead = timetable_css() . '<style>
  .tt-tabs{display:grid;grid-template-columns:repeat(5,1fr);gap:.375rem;margin-bottom:1rem}
  .tt-tabs a{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:52px;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text-2);font-weight:500;line-height:1.25;text-decoration:none}
  .tt-tabs a[aria-current]{background:var(--accent-subtle-2);border-color:var(--accent-line);color:var(--accent-text)}
  .tt-day-list .is-break{padding-top:.375rem;padding-bottom:.375rem;color:var(--text-2)}
  .block .tt-table th,.block .tt-table td{min-width:0;padding:.625rem .375rem;font-size:.8125rem}.tt-table small,.tt-table .small{font-size:.75rem}.block .tt-table .tt-day{min-width:0;padding-left:.75rem}.tt-table th small{display:block;white-space:normal}
  .tt-table tbody tr:nth-child(' . $today . ') .tt-day{color:var(--accent-text)}'
    . ($col && isset(TIMETABLE_DAYS[$today]) ? '.tt-table tbody tr:nth-child(' . $today . ')>:nth-child(' . $col . '){background:var(--accent-subtle);box-shadow:inset 0 0 0 2px var(--accent)}' : '') . '</style>';
$extraScripts = <<<'JS'
<script>
document.querySelectorAll('.tt-tabs a').forEach(function (a) {
  a.addEventListener('click', function (e) {
    e.preventDefault();
    document.querySelectorAll('.tt-tabs a').forEach(function (o) { if (o === a) { o.setAttribute('aria-current', 'true'); } else { o.removeAttribute('aria-current'); } });
    document.querySelectorAll('.tt-day-list').forEach(function (d) { d.hidden = d.getAttribute('data-day') !== a.getAttribute('data-day'); });
  });
});
</script>
JS;
require __DIR__ . '/../includes/page-top.php';
?>
<?php if ($grid) { timetable_sheets($pdo, $periods, [['title' => $student['class'], 'grid' => $grid, 'show' => 'class']]); } ?>
<div class="phead"><div><h1 class="page-title">Timetable</h1><p><?= sp_h($student['class']) ?></p></div>
  <?php if ($periods && $grid): ?><div class="phead-actions"><button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="fe fe-printer mr-2" aria-hidden="true"></i>Print</button></div><?php endif; ?></div>
<?php if (!$periods || !$grid): ?>
  <section class="block"><?= ui_empty('No timetable yet', 'Your timetable will be here once the school has made it.', 'clock') ?></section>
<?php else: ?>
  <div class="d-lg-none">
    <nav class="tt-tabs" aria-label="Day"><?php foreach (TIMETABLE_DAYS as $d => $name): ?>
      <a href="?day=<?= $d ?>" data-day="<?= $d ?>"<?= $d === $open ? ' aria-current="true"' : '' ?> aria-label="<?= $name ?>"><?= substr($name, 0, 3) ?><small><?= $d === $today ? 'Today' : '' ?></small></a>
    <?php endforeach; ?></nav>
    <?php foreach (TIMETABLE_DAYS as $d => $name): ?>
      <section class="block tt-day-list" data-day="<?= $d ?>"<?= $d === $open ? '' : ' hidden' ?>>
        <header class="block-head"><h2><?= $name ?></h2><?= $d === $today ? '<span class="text-muted">' . date('j F') . '</span>' : '' ?></header>
        <?php if (empty($grid[$d])): ?><?= ui_empty('No lessons', 'There is nothing on the timetable for this day.', 'sun') ?>
        <?php else: ?><div class="rows"><?php foreach ($periods as $p):
            $x = $grid[$d][(int) $p['id']] ?? null;
            $on = $d === $today && $now >= $p['start_time'] && $now < $p['end_time'];
            $time = '<span class="row-time">' . timetable_time($p['start_time']) . '<small>' . timetable_time($p['end_time']) . '</small></span>';
            $badge = $on ? '<span class="badge badge-success">Now</span>' : '';
            if ($p['is_break']): ?>
              <div class="is-break<?= $on ? ' is-now' : '' ?>"><?= $time ?><span class="row-main"><?= sp_h($p['label']) ?></span><?= $badge ?></div>
            <?php elseif ($x):
              $main = $x['subject'] ?: ($x['note'] ?: 'Lesson');
              $sub = implode(' · ', array_filter([(string) $x['teacher'], $x['subject'] ? (string) $x['note'] : ''])); ?>
              <div<?= $on ? ' class="is-now"' : '' ?>><?= $time ?><span class="row-main"><strong><?= sp_h($main) ?></strong><?= $sub !== '' ? '<small>' . sp_h($sub) . '</small>' : '' ?></span><?= $badge ?></div>
            <?php else: ?>
              <div class="is-break"><?= $time ?><span class="row-main">Free</span><?= $badge ?></div>
            <?php endif;
        endforeach; ?></div><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
  <section class="block d-none d-lg-block"><?php timetable_render($periods, $grid); ?></section>
<?php endif;
require __DIR__ . '/../includes/page-bottom.php';
