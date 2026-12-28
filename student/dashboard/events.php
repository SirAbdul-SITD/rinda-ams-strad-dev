<?php
// School events and notices meant for students: what is coming, and what has been.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-page.php';

$today = date('Y-m-d');
$coming = student_events($pdo, $today, 60);
$past = student_events($pdo, $today, 20, true);
$notices = $old = [];
foreach (student_notices($pdo, false) as $n) {
    // The same week of grace as on the home page.
    if (($n['end_date'] ?: $n['start_date']) >= date('Y-m-d', strtotime('-7 days'))) {
        $notices[] = $n;
    } else {
        $old[] = $n;
    }
}
$icons = ['exam' => 'edit', 'holiday' => 'sun', 'online' => 'monitor', 'class' => 'book-open', 'notice' => 'bell'];
$list = static function (array $rows) use ($icons, $today): string {
    $html = '<ul class="rows ev">';
    foreach ($rows as $e) {
        $now = $e['event_type'] !== 'notice' && $e['start_date'] <= $today && ($e['end_date'] ?: $e['start_date']) >= $today;
        $html .= '<li><span class="row-ico"><i class="fe fe-' . ($icons[$e['event_type']] ?? 'calendar') . '" aria-hidden="true"></i></span><span class="row-main"><strong>' . sp_h($e['title']) . '</strong><small>'
            . sp_h(student_when($e) . (trim((string) $e['location']) !== '' ? ' · ' . trim((string) $e['location']) : '')) . '</small>'
            . (trim((string) $e['description']) !== '' ? '<span class="ev-text">' . sp_h(trim((string) $e['description'])) . '</span>' : '') . '</span>'
            . ($now ? '<span class="badge badge-success">' . ($e['start_date'] === ($e['end_date'] ?: $e['start_date']) ? 'Today' : 'Now') . '</span>' : '') . '</li>';
    }
    return $html . '</ul>';
};

$pageTitle = 'School events';
$extraHead = '<style>.rows.ev>li{align-items:flex-start}.ev-text{display:block;margin-top:.25rem;max-width:70ch;white-space:pre-line;overflow-wrap:anywhere}</style>';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead"><div><h1 class="page-title">School events</h1><p>Events, exams, holidays and notices.</p></div></div>
<?php if ($notices): ?>
  <section class="block"><header class="block-head"><h2>Notices</h2></header><?= $list($notices) ?></section>
<?php endif; ?>
<section class="block"><header class="block-head"><h2>Coming up</h2></header>
  <?= $coming ? $list($coming) : ui_empty('Nothing coming up', 'New events show here when the school adds them.', 'calendar') ?>
</section>
<?php if ($past || $old): ?>
  <section class="block"><div class="block-body pt-2"><details class="fold border-0 pb-0"><summary>Past events and notices</summary><?php
    $before = array_merge($past, $old);
    usort($before, static fn($a, $b) => $b['start_date'] <=> $a['start_date']);
    echo $list($before); ?></details></div></section>
<?php endif;
require __DIR__ . '/../includes/page-bottom.php';
