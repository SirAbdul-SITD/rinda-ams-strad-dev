<?php
// Attendance: the days this student was marked present or absent this term.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons
require_once __DIR__ . '/../../super-admin/includes/dash.php';

// The dates of this term (Settings > School & Term); without them, every day marked in the last year.
$from = $to = '';
try {
    $st = $pdo->prepare('SELECT start_date, end_date FROM academic_terms WHERE session = ? AND term_id = ? AND start_date IS NOT NULL AND end_date IS NOT NULL');
    $st->execute([$session, $term]);
    [$from, $to] = $st->fetch(PDO::FETCH_NUM) ?: ['', ''];
} catch (PDOException $e) {
    // term dates are not set up on this database
}
$hasTerm = $from !== '';
if (!$hasTerm) {
    [$from, $to] = [date('Y-m-d', strtotime('-1 year')), date('Y-m-d')];
}

// One mark per day (the newest, should a day have been saved twice). A second class, such as Islamiyyah, is counted on its own.
$second = (int) $student['2ndClass_id'];
$sets = [];
$st = $pdo->prepare('SELECT a.date, a.status, a.class_id, TRIM(c.class) AS class FROM attendance a LEFT JOIN classes c ON c.id = a.class_id
    WHERE a.student_id = ? AND a.date BETWEEN ? AND ? ORDER BY a.date, a.id');
$st->execute([$user_id, $from, $to]);
$notes = att_notes($pdo, 'student', (int) $user_id, $from, $to)[(int) $user_id] ?? [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $k = $second && (int) $r['class_id'] === $second && $second !== (int) $student['class_id'] ? 1 : 0;
    $sets[$k]['name'] = $k ? (string) $r['class'] : (string) $student['class'];
    $sets[$k]['days'][$r['date']] = (string) $r['status'];
    $note = $notes[(int) $r['class_id']][$r['date']] ?? null;
    $sets[$k]['detail'][$r['date']] = [att_state((string) $r['status'], $note), att_reason((string) $r['status'], $note)];
}
ksort($sets);

$days = static fn(int $n): string => $n . ' day' . ($n === 1 ? '' : 's');
$pageTitle = 'Attendance';
$extraHead = <<<'CSS'
<style>
  .cal-months{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:1.5rem}
  .cal h3{margin:0 0 .5rem;font-size:.9375rem}
  .cal table{width:100%;table-layout:fixed;border-collapse:separate;border-spacing:3px}
  .cal th{padding:0;color:var(--text-2);font-size:.75rem;font-weight:500;text-align:center}
  .cal td{height:38px;padding:0;border-radius:8px;color:var(--text-3);text-align:center;font-variant-numeric:tabular-nums}
  .cal .is-present,.cal-key .is-present{background:var(--ok-bg);color:var(--ok-text)}
  .cal .is-absent,.cal-key .is-absent{background:var(--bad-bg);color:var(--bad-text);font-weight:600;text-decoration:underline;box-shadow:inset 0 0 0 1px var(--bad-line)}
  .cal .is-late,.cal-key .is-late{background:var(--warn-bg);color:var(--warn-text);font-weight:600;box-shadow:inset 0 0 0 1px var(--warn-line)}
  .cal .is-excused,.cal-key .is-excused{background:var(--info-bg);color:var(--info-text);font-weight:600;text-decoration:underline;box-shadow:inset 0 0 0 1px var(--info-line)}
  .cal .is-today{outline:2px solid var(--accent);outline-offset:-1px}
  .cal-key{display:flex;flex-wrap:wrap;gap:.5rem 1rem;margin:0 0 1rem;color:var(--text-2)}
  .cal-key i{display:inline-block;width:1.25rem;height:1.25rem;margin-right:.375rem;border-radius:5px;vertical-align:-.25rem}
</style>
CSS;
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead"><div><h1 class="page-title">Attendance</h1><p><?= $hasTerm ? sp_h($term_name . ' ' . $session) : 'The last 12 months' ?></p></div></div>
<?php if (!$sets): ?>
  <section class="block"><?= ui_empty('No attendance marked yet', 'The days your teacher marks this term show here.', 'check-square') ?></section>
<?php endif;
foreach ($sets as $k => $set):
    $total = count($set['days']);
    $absent = array_keys($set['days'], 'Absent', true);
    $here = $total - count($absent);
    $states = array_count_values(array_column($set['detail'], 0)) + ['Late' => 0, 'Excused' => 0];
    $listed = array_reverse(array_filter($set['detail'], static fn($x) => $x[0] !== 'Present'), true); // newest first
    $months = [];
    foreach ($set['days'] as $d => $s) {
        $months[substr($d, 0, 7)] = true;
    }
    krsort($months);
    if (count($sets) > 1 || $k): ?><h2 class="h5 mb-3"><?= sp_h($set['name']) ?></h2><?php endif; ?>
  <div class="stats">
    <?= dash_kpi('In school', round($here / $total * 100) . '%', $days($total) . ' marked', 'check-square', 'info', '', $here / $total * 100) ?>
    <?= dash_kpi('Present', (string) $here, ($here === 1 ? 'day' : 'days') . ($states['Late'] ? ', ' . $states['Late'] . ' of them late' : ''), 'check', 'success') ?>
    <?= dash_kpi('Absent', (string) count($absent), $absent ? 'Last on ' . date('D j M', strtotime(end($absent))) . ($states['Excused'] ? ', ' . $states['Excused'] . ' excused' : '') : 'Not one day missed', 'x', 'danger') ?>
  </div>
  <section class="block">
    <header class="block-head"><h2>Day by day</h2></header>
    <div class="block-body">
      <p class="cal-key"><span><i class="is-present"></i>Present</span><span><i class="is-absent"></i>Absent (underlined)</span><?php if ($states['Late']): ?><span><i class="is-late"></i>Late</span><?php endif; if ($states['Excused']): ?><span><i class="is-excused"></i>Excused (underlined)</span><?php endif; ?><span>No colour: not marked</span></p>
      <div class="cal-months"><?php foreach (array_keys($months) as $m):
          $first = strtotime($m . '-01'); ?>
        <div class="cal"><h3><?= date('F Y', $first) ?></h3><table><thead><tr><?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $w): ?><th scope="col"><abbr title="<?= $w ?>" class="text-decoration-none"><?= substr($w, 0, 2) ?></abbr></th><?php endforeach; ?></tr></thead><tbody><tr><?php
          $blank = (int) date('N', $first) - 1;
          echo str_repeat('<td></td>', $blank);
          for ($d = 1, $n = (int) date('t', $first); $d <= $n; $d++) {
              $date = $m . sprintf('-%02d', $d);
              $s = $set['days'][$date] ?? '';
              $class = trim(($s === '' ? '' : 'is-' . strtolower($set['detail'][$date][0])) . ($date === date('Y-m-d') ? ' is-today' : ''));
              echo '<td' . ($class !== '' ? ' class="' . $class . '"' : '') . '>' . $d . ($s !== '' ? '<span class="sr-only"> ' . sp_h($set['detail'][$date][0]) . '</span>' : '') . '</td>';
              if (($blank + $d) % 7 === 0 && $d < $n) {
                  echo '</tr><tr>';
              }
          } ?></tr></tbody></table></div>
      <?php endforeach; ?></div>
    </div>
  </section>
  <?php if ($listed): ?>
  <section class="block">
    <header class="block-head"><h2>Late and absent days</h2></header>
    <div class="rows"><?php foreach ($listed as $d => [$s, $why]): ?>
      <div><span class="row-main"><strong><?= date('D j M Y', strtotime($d)) ?></strong><?php if ($why !== ''): ?><small><?= sp_h($why) ?></small><?php endif; ?></span><span class="badge badge-<?= att_tone($s) ?>"><?= $s ?></span></div>
    <?php endforeach; ?></div>
  </section>
  <?php endif; ?>
<?php endforeach; ?>
<p class="text-muted">Something wrong? Tell your class teacher.</p>
<?php require __DIR__ . '/../includes/page-bottom.php';
