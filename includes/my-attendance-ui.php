<?php
/**
 * "My Attendance" by month, for the staff and the admin portal (a person sees only their own days).
 * The figures come from hr_self_attendance(), as on the dashboards.
 */
require_once __DIR__ . '/hr-self.php';

if (!function_exists('my_att_html')) {
    /** Totals of some days, counted as hr_self_attendance() counts them. */
    function my_att_totals(array $days): array
    {
        $t = ['present' => 0, 'late' => 0, 'half' => 0, 'absent' => 0, 'leave' => 0];
        foreach ($days as $r) {
            if ($r['leave']) {
                $t['leave']++;
            } elseif ($r['status'] === 'absent') {
                $t['absent']++;
            } else {
                $t['present']++; // late and half days are days at school
                $t['late'] += $r['status'] === 'late' ? 1 : 0;
                $t['half'] += $r['status'] === 'half-day' ? 1 : 0;
            }
        }
        return $t;
    }

    function my_att_html(PDO $pdo, int $staffId): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $n = static fn(int $n, string $w): string => $n . ' ' . $w . ($n === 1 ? '' : 's');
        $att = hr_self_attendance($pdo, $staffId);
        $months = [date('Y-m') => []];
        foreach ($att['days'] as $r) {
            $months[substr((string) $r['date'], 0, 7)][] = $r;
        }
        krsort($months);
        $m = is_string($_GET['month'] ?? null) && isset($months[$_GET['month']]) ? $_GET['month'] : date('Y-m');
        $days = $months[$m];
        $t = my_att_totals($days);
        $keys = array_keys($months);
        $at = (int) array_search($m, $keys, true);
        $name = static fn(string $k): string => date('F Y', strtotime($k . '-01'));
        $go = static fn(?string $k, string $icon, string $say): string => $k === null ? '<span class="btn btn-secondary disabled" aria-hidden="true"><span class="fe fe-chevron-' . $icon . '"></span></span>'
            : '<a class="btn btn-secondary" href="?month=' . $k . '" aria-label="' . $say . ': ' . $name($k) . '"><span class="fe fe-chevron-' . $icon . '" aria-hidden="true"></span></a>';
        $look = ['present' => ['success', 'Present'], 'late' => ['warning', 'Late'], 'half-day' => ['warning', 'Half day'], 'absent' => ['danger', 'Absent']];
        $clock = static fn($v): string => $v ? my_att_time((string) $v) : '';
        ob_start(); ?>
<style>
  .att-month{display:flex;gap:.5rem;align-items:center}.att-month .btn{min-width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center}.att-month select{min-height:44px;width:auto;min-width:11rem}
  .att-mine .row-time{width:5.5rem}
  @media (max-width:767.98px){.att-month{width:100%}.att-month select{flex:1 1 0;min-width:0}}
</style>
<div class="container-fluid">
  <div class="phead"><h1 class="page-title">My Attendance</h1>
    <form method="get" class="att-month"><?= $go($keys[$at + 1] ?? null, 'left', 'Earlier month') ?>
      <select class="custom-select" name="month" aria-label="Month" onchange="this.form.submit()"><?php foreach ($keys as $k): ?><option value="<?= $k ?>"<?= $k === $m ? ' selected' : '' ?>><?= $name($k) ?></option><?php endforeach; ?></select>
      <?= $go($at > 0 ? $keys[$at - 1] : null, 'right', 'Later month') ?><noscript><button class="btn btn-primary">Show</button></noscript></form></div>
  <div class="stats is-4">
    <div class="stat"><span class="stat-label">Present</span><span class="stat-value"><?= $t['present'] ?></span><span class="stat-meta"><?= $t['half'] ? 'with ' . $n($t['half'], 'half day') : 'days at school' ?></span></div>
    <div class="stat"><span class="stat-label">Late</span><span class="stat-value"><?= $t['late'] ?></span><span class="stat-meta">of the days present</span></div>
    <div class="stat"><span class="stat-label">Absent</span><span class="stat-value"><?= $t['absent'] ?></span><span class="stat-meta">without approved leave</span></div>
    <div class="stat"><span class="stat-label">On leave</span><span class="stat-value"><?= $t['leave'] ?></span><span class="stat-meta">approved by the school</span></div>
  </div>
  <section class="block"><header class="block-head"><h2><?= $name($m) ?></h2><p><?= $n(count($days), 'day') ?> on record</p></header>
    <?php if (!$days): ?><?= ui_empty($att['days'] ? 'Nothing for this month yet' : 'No attendance yet', $att['days'] ? 'Choose another month above.' : 'Your days will be here once the school marks them.', 'calendar') ?>
    <?php else: ?><div class="rows att-mine"><?php foreach ($days as $r):
        [$tone, $word] = $r['leave'] ? ['info', 'On leave'] : ($look[$r['status']] ?? ['secondary', ucfirst((string) $r['status'])]);
        $in = $clock($r['check_in']);
        $out = $clock($r['check_out']);
        $hours = (float) $r['working_hours'] > 0 ? rtrim(rtrim(number_format((float) $r['working_hours'], 2), '0'), '.') . ' hours' : '';
        $when = implode(' · ', array_filter([$in !== '' && $out !== '' ? "$in to $out" : ($in !== '' ? "In at $in" : ($out !== '' ? "Out at $out" : '')), $hours]));
        $ts = strtotime((string) $r['date']); ?>
      <div><span class="row-time"><?= date('j M', $ts) ?><small><?= date('l', $ts) ?></small></span>
        <span class="row-main"><?= $when !== '' ? $h($when) : '<span class="text-muted">' . ($r['leave'] || $r['status'] === 'absent' ? 'Not at school' : 'No times written') . '</span>' ?><?= trim((string) $r['notes']) !== '' ? '<small>' . $h($r['notes']) . '</small>' : '' ?></span>
        <span class="badge badge-<?= $tone ?>"><?= $h($word) ?></span></div>
    <?php endforeach; ?></div><?php endif; ?>
  </section>
  <?php if ($att['days']): ?><p class="text-muted small">Days without a record, such as weekends and holidays, are not shown. Since <?= date('j M Y', strtotime((string) end($att['days'])['date'])) ?>: present <?= $att['attended'] ?> (<?= $att['late'] ?> late), absent <?= $att['absent'] ?>, on leave <?= $att['leave'] ?>, attendance <?= $h($att['percentage']) ?>%.</p><?php endif; ?>
</div>
<?php
        return (string) ob_get_clean();
    }

    function my_att_time(string $t): string
    {
        return date('g:ia', strtotime($t));
    }
}
