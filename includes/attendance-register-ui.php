<?php
/**
 * The attendance register on screen, on paper and for Excel. Staff see the classes they are class teacher of;
 * the owner and admins see every class. It only reads. The page around it: sp_school_page() in includes/student-school.php.
 *
 *   ?class_id=7&period=2026-11           a month, a mark for each day
 *   ?class_id=7&period=2026/2027|1       a whole term, month by month
 *   &get=print or &get=excel             the same on paper or as a file
 */
declare(strict_types=1);

require_once __DIR__ . '/attendance-register.php';
require_once __DIR__ . '/result-lock.php';

/** The letter in a box; present is a tick. */
const AREG_LETTERS = ['Present' => '✓', 'Late' => 'L', 'Absent' => 'A', 'Excused' => 'E'];
const AREG_GROUPS = ['b' => 'Boys', 'g' => 'Girls', 'x' => 'Not stated', 'all' => 'All pupils'];

/** Classes this person may open: [id => name]. The office also finds classes no longer in use that have marks. */
function areg_classes(PDO $pdo, array $viewer): array
{
    if (!$viewer['office']) {
        $st = $pdo->prepare('SELECT DISTINCT c.id, TRIM(c.class) AS class, c.section_id + 0 AS sec FROM classes c INNER JOIN assigned_classes a ON a.class_id = c.id WHERE a.teacher_id = ? AND c.status = 1 ORDER BY sec, class, c.id');
        $st->execute([$viewer['id']]);
        return array_map('strval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'class', 'id'));
    }
    require_once __DIR__ . '/class-list.php';
    $names = class_list_names($pdo);
    $old = $pdo->query('SELECT c.id, TRIM(c.class) AS class FROM classes c WHERE c.status <> 1 AND EXISTS (SELECT 1 FROM attendance a WHERE a.class_id = c.id) ORDER BY c.class, c.id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($old as $c) {
        $names[(int) $c['id']] = $c['class'] . ' (no longer used)';
    }
    return $names;
}

/** The first and last day with marks, of one class or of the school (0). */
function areg_range(PDO $pdo, int $classId): array
{
    $st = $pdo->prepare('SELECT MIN(date), MAX(date) FROM attendance' . ($classId ? ' WHERE class_id = ?' : ''));
    $st->execute($classId ? [$classId] : []);
    return $st->fetch(PDO::FETCH_NUM) ?: [null, null];
}

/** What can be chosen: ['months' => [key => name], 'terms' => [key => name]], newest first. */
function areg_periods(array $terms, ?string $first): array
{
    $today = date('Y-m-d');
    $months = $names = [];
    $stop = substr((string) ($first && $first > '1990' ? min($first, $today) : $today), 0, 7);
    for ($m = date('Y-m'); $m >= $stop; $m = date('Y-m', strtotime($m . '-01 -1 month'))) {
        $months[$m] = date('F Y', strtotime($m . '-01'));
    }
    foreach (array_reverse($terms) as $t) {
        if ($t['start_date'] <= $today && $t['end_date'] >= $stop . '-01') {
            $names[$t['session'] . '|' . (int) $t['term_id']] = $t['name'];
        }
    }
    return ['months' => $months, 'terms' => $names];
}

/** The chosen period: ['key', 'name', 'from', 'to', 'term' => bool], or null when it is not one. */
function areg_period(array $terms, string $key): ?array
{
    if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $key, $m) && $m[1] > '1990' && $key <= date('Y-m')) {
        return ['key' => $key, 'name' => date('F Y', strtotime($key . '-01')), 'from' => $key . '-01', 'to' => date('Y-m-t', strtotime($key . '-01')), 'term' => false];
    }
    foreach ($terms as $t) {
        if ($key === $t['session'] . '|' . (int) $t['term_id'] && $t['start_date'] <= date('Y-m-d')) {
            return ['key' => $key, 'name' => $t['name'], 'from' => $t['start_date'], 'to' => $t['end_date'], 'term' => true];
        }
    }
    return null;
}

function areg_ui_post(PDO $pdo, array $viewer): void
{
    sp_back($viewer['self'], 'There is nothing to save on this page.', 'info');
}

function areg_ui_html(PDO $pdo, array $viewer): string
{
    require_once dirname(__DIR__) . '/super-admin/includes/dash.php';
    $classes = areg_classes($pdo, $viewer);
    $title = 'Attendance register';
    if (!$classes) {
        return dash_header($title, '') . '<section class="block">' . ($viewer['office']
            ? ui_empty('No classes yet', 'Add the classes of your school first.', 'home')
            : ui_empty('You are not a class teacher yet', 'The register is kept by the class teacher or assistant. Ask the school office to add you to your class.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>')) . '</section>';
    }
    $terms = areg_terms($pdo);
    $asked = is_string($_GET['period'] ?? null) ? $_GET['period'] : '';
    $wanted = is_scalar($_GET['class_id'] ?? null) ? (int) $_GET['class_id'] : 0;
    $not = '';
    if ($wanted && !isset($classes[$wanted])) {
        $not = '<div class="alert alert-danger">' . ($viewer['office'] ? 'This class was not found.' : 'You can only open the register of your own classes.') . '</div>';
        $wanted = 0;
    }
    if (!$wanted && !$viewer['office']) {
        $wanted = (int) array_key_first($classes);
    }
    if (!$wanted) {
        return dash_header($title, 'Choose a class to see its register.') . $not . areg_overview($pdo, $viewer, $terms, $classes, $asked);
    }
    $range = areg_range($pdo, $wanted);
    // Without a choice: this month, or the last month with marks when this one is still empty.
    $period = areg_period($terms, $asked) ?? areg_period($terms, substr((string) ($range[1] ?? ''), 0, 7)) ?? areg_period($terms, date('Y-m'));
    $r = areg_build($pdo, $wanted, $period['from'], $period['to']);
    $r['class'] = $classes[$wanted];
    $r['teacher'] = areg_teacher($pdo, $wanted, $period['from'], $period['to']);
    $get = $r['opened'] ? (string) (is_string($_GET['get'] ?? null) ? $_GET['get'] : '') : '';
    if ($get === 'excel') {
        areg_excel($pdo, $viewer, $r, $period);
    }
    if ($get === 'print') {
        areg_print($viewer, $r, $period, $wanted);
        exit;
    }

    $link = static fn(string $p, string $get = ''): string => sp_h($viewer['self'] . '?' . http_build_query(array_filter(['class_id' => $wanted, 'period' => $p, 'get' => $get], 'strlen')));
    $actions = $r['opened'] ? '<a class="btn btn-secondary" href="' . $link($period['key'], 'excel') . '"><i class="fe fe-download" aria-hidden="true"></i> Excel</a>'
        . '<a class="btn btn-primary" href="' . $link($period['key'], 'print') . '"><i class="fe fe-printer" aria-hidden="true"></i> Print</a>' : '';
    $html = areg_css() . dash_header($title, $r['class'] . ', ' . $period['name'] . ($r['teacher'] !== '' ? '. Class teacher: ' . $r['teacher'] : ''), $actions) . $not
        . areg_filter($viewer, $classes, areg_periods($terms, $range[0]), $wanted, $period);
    if (!$period['term']) {
        $step = static fn(string $by): string => date('Y-m', strtotime($period['key'] . '-01 ' . $by));
        $html .= '<nav class="chips" aria-label="Month"><a class="chip" href="' . $link($step('-1 month')) . '"><i class="fe fe-chevron-left" aria-hidden="true"></i>' . date('F', strtotime($step('-1 month') . '-01')) . '</a>'
            . ($period['key'] < date('Y-m') ? '<a class="chip" href="' . $link($step('+1 month')) . '">' . date('F', strtotime($step('+1 month') . '-01')) . '<i class="fe fe-chevron-right" aria-hidden="true"></i></a>' : '') . '</nav>';
    }
    if (!$r['opened']) {
        return $html . '<section class="block">' . ui_empty('No attendance marked in ' . $period['name'],
            $r['class'] . ' has no marks for ' . ($period['term'] ? 'this term' : 'this month') . '. ' . ($viewer['office'] ? 'The class teacher marks attendance in the staff portal.' : 'Mark the class and it shows here.'),
            'calendar', $viewer['office'] ? '' : '<a class="btn btn-primary" href="mark_attendance.php?class_id=' . $wanted . '">Mark attendance</a>') . '</section>';
    }

    $all = $r['groups']['all'];
    $open = count($r['opened']);
    $html .= '<div class="stats is-4">'
        . dash_kpi('School opened', (string) $open, ($open === 1 ? 'day' : 'days') . ' marked for this class', 'calendar', 'info')
        . dash_kpi('Attendance', areg_percent($all['n']), 'on average ' . areg_average($all['n'], $open) . ' of ' . dash_plural($all['pupils'], 'pupil') . ' a day', 'check-square', 'success')
        . dash_kpi('Absent', number_format(areg_away($all['n'])), 'times' . ($all['n']['Excused'] ? ', ' . number_format($all['n']['Excused']) . ' excused' : ''), 'x', 'danger')
        . dash_kpi('Late', number_format($all['n']['Late']), 'times, counted as present', 'clock', 'warning') . '</div>';
    if ($r['unmarked']) {
        $n = count($r['unmarked']);
        $some = array_slice($r['unmarked'], 0, 12);
        $year = array_column(array_filter($terms, static fn($t) => $t['session'] === (string) ($GLOBALS['curr_session'] ?? '')), 'start_date');
        $first = $year ? min($year) : ''; // days of an earlier academic year can no longer be marked
        $html .= '<div class="alert alert-warning">' . ($n === 1 ? 'One school day has no marks: ' : $n . ' school days have no marks: ')
            . implode(', ', array_map(static fn($d) => $viewer['office'] || $d < $first || attendance_lock_why($pdo, $wanted, $d) !== null ? date('D j M', strtotime($d)) : '<a class="alert-link" href="mark_attendance.php?class_id=' . $wanted . '&amp;attendance_date=' . $d . '">' . date('D j M', strtotime($d)) . '</a>', $some))
            . ($n > 12 ? ' and ' . ($n - 12) . ' more' : '') . '.</div>';
    }
    // On a phone first a list, a pupil a line; the wide table is below it and moves sideways inside its own frame.
    $html .= '<section class="block areg-list"><header class="block-head"><h2>Pupils</h2></header><div class="rows">';
    foreach ($r['pupils'] as $p) {
        $html .= '<div><span class="row-main"><strong>' . sp_h($p['name']) . '</strong><span class="areg-sub">'
            . ($p['marked'] ? sp_h(areg_line($p)) : 'Not marked yet') . ($p['note'] !== '' ? '<br>' . sp_h($p['note']) : '') . '</span></span><b class="areg-rate">' . areg_percent($p['n']) . '</b></div>';
    }
    $html .= '</div></section>';
    $html .= '<section class="block"><header class="block-head"><h2>' . ($period['term'] ? 'Month by month' : 'Day by day') . '</h2></header>'
        . '<div class="areg-box" tabindex="0" role="region" aria-label="Register, scrolls sideways">' . ($period['term'] ? areg_term_table($r) : areg_month_table($r)) . '</div>'
        . '<p class="areg-key">' . ($period['term'] ? 'Each month shows the days present out of the days marked.' : '<b class="is-p">✓</b> Present <b class="is-l">L</b> Late <b class="is-a">A</b> Absent <b class="is-e">E</b> Excused <b class="is-off"></b> Weekend or holiday. An empty box was not marked.')
        . ' Late pupils are counted as present and excused pupils as absent.</p></section>';
    $html .= '<section class="block"><header class="block-head"><h2>Boys and girls</h2></header><div class="areg-box">' . areg_group_table($r) . '</div></section>';
    $html .= areg_reasons_html($r);
    $GLOBALS['spScripts'] = '<script>document.querySelectorAll(".areg-pick select").forEach(function(s){s.addEventListener("change",function(){this.form.submit()})});'
        . '(function(){var b=document.querySelector(".areg-box"),t=b&&b.querySelector("thead .is-last");if(t&&b.scrollWidth>b.clientWidth)b.scrollLeft=Math.max(0,t.offsetLeft+t.offsetWidth-b.clientWidth)})()</script>';
    return $html;
}

/** "18 of 20 days present, 1 late, 2 absent (1 excused)" */
function areg_line(array $p): string
{
    $n = $p['n'];
    return areg_came($n) . ' of ' . $p['marked'] . ($p['marked'] === 1 ? ' day' : ' days') . ($n['Late'] ? ', ' . $n['Late'] . ' late' : '')
        . (areg_away($n) ? ', ' . areg_away($n) . ' absent' . ($n['Excused'] ? ' (' . $n['Excused'] . ' excused)' : '') : '');
}

function areg_css(): string
{
    return <<<'CSS'
<style>
  .areg-box{position:relative;overflow-x:auto;-webkit-overflow-scrolling:touch}
  .areg-t{width:100%;border-collapse:separate;border-spacing:0;font-size:.8125rem;font-variant-numeric:tabular-nums}
  .areg-t th,.areg-t td{height:36px;padding:0 .25rem;border:0 solid var(--border);border-width:0 1px 1px 0;text-align:center;white-space:nowrap;background:var(--surface)}
  .areg-t thead th{border-top-width:1px;color:var(--text-2);font-weight:500;line-height:1.2;height:44px;background:var(--surface-2)}
  .areg-t thead th b{display:block;color:var(--text)}
  .areg-t .is-name{position:sticky;left:0;z-index:1;min-width:11rem;max-width:16rem;padding:.25rem .75rem;text-align:left;white-space:normal;line-height:1.25;font-weight:500;color:var(--text);box-shadow:1px 0 0 var(--border-2)}
  .areg-t .is-name small{display:block;color:var(--text-2);font-size:.75rem}
  .areg-t .is-day{min-width:1.75rem}
  .areg-t .is-off{background:var(--surface-3)}
  .areg-t .is-l{background:var(--warn-bg);color:var(--warn-text);font-weight:700}
  .areg-t .is-a{background:var(--bad-bg);color:var(--bad-text);font-weight:700}
  .areg-t .is-e{background:var(--info-bg);color:var(--info-text);font-weight:700}
  .areg-t .is-p{color:var(--ok-text)}
  .areg-t .is-sum{min-width:3.25rem;font-weight:600}
  .areg-t tfoot th,.areg-t tfoot td{background:var(--surface-2);font-weight:600}
  .areg-key{margin:0;padding:.75rem 1.5rem;color:var(--text-2);line-height:2}
  .areg-key b{display:inline-flex;align-items:center;justify-content:center;width:1.5rem;height:1.5rem;margin:0 .125rem 0 .5rem;border-radius:4px;vertical-align:middle}
  .areg-key b:first-child{margin-left:0}
  .areg-key .is-p{background:var(--ok-bg);color:var(--ok-text)}.areg-key .is-l{background:var(--warn-bg);color:var(--warn-text)}
  .areg-key .is-a{background:var(--bad-bg);color:var(--bad-text)}.areg-key .is-e{background:var(--info-bg);color:var(--info-text)}.areg-key .is-off{background:var(--surface-3)}
  .areg-sub{display:block;color:var(--text-2)}.areg-rate{font-variant-numeric:tabular-nums}
  .areg-list{display:none}
  @media (max-width:767.98px){.areg-list{display:block}.areg-t .is-name{min-width:8.5rem;max-width:8.5rem;padding:.25rem .5rem}.areg-key{padding:.75rem 1rem}}
</style>
CSS;
}

/** The two boxes above the register. */
function areg_filter(array $viewer, array $classes, array $periods, int $classId, array $period): string
{
    if (!isset($periods['months'][$period['key']]) && !isset($periods['terms'][$period['key']])) { // older than the first mark
        $periods[$period['term'] ? 'terms' : 'months'][$period['key']] = $period['name'];
    }
    $html = '<form method="get" class="areg-pick"><div class="form-row align-items-end"><div class="form-group col-md-4"><label for="class_id">Class</label><select class="form-control" id="class_id" name="class_id">'
        . ($viewer['office'] ? '<option value="">All classes</option>' : '');
    foreach ($classes as $id => $name) {
        $html .= '<option value="' . (int) $id . '"' . ($id === $classId ? ' selected' : '') . '>' . sp_h($name) . '</option>';
    }
    $html .= '</select></div><div class="form-group col-md-4"><label for="period">Month or term</label><select class="form-control" id="period" name="period">';
    foreach (['terms' => 'Whole term', 'months' => 'Month'] as $k => $label) {
        if ($periods[$k]) {
            $html .= '<optgroup label="' . $label . '">';
            foreach ($periods[$k] as $key => $name) {
                $html .= '<option value="' . sp_h($key) . '"' . ((string) $key === $period['key'] ? ' selected' : '') . '>' . sp_h($name) . '</option>';
            }
            $html .= '</optgroup>';
        }
    }
    return $html . '</select></div><noscript><div class="form-group col-md-2"><button class="btn btn-primary">Show</button></div></noscript></div></form>';
}

/** Every class with the days marked in the period: where the owner and admins begin. */
function areg_overview(PDO $pdo, array $viewer, array $terms, array $classes, string $asked): string
{
    $range = areg_range($pdo, 0);
    $period = areg_period($terms, $asked) ?? areg_period($terms, substr((string) ($range[1] ?? ''), 0, 7)) ?? areg_period($terms, date('Y-m'));
    $st = $pdo->prepare('SELECT class_id, COUNT(DISTINCT date) AS days, MAX(date) AS last FROM attendance WHERE date BETWEEN ? AND ? GROUP BY class_id');
    $st->execute([$period['from'], $period['to']]);
    $have = array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'class_id');
    $html = areg_css() . areg_filter($viewer, $classes, areg_periods($terms, $range[0]), 0, $period)
        . '<section class="block"><header class="block-head"><h2>' . sp_h($period['name']) . '</h2></header><div class="rows">';
    foreach ($classes as $id => $name) {
        $h = $have[$id] ?? null;
        $html .= '<a href="' . sp_h($viewer['self'] . '?' . http_build_query(['class_id' => $id, 'period' => $period['key']])) . '"><span class="row-main"><strong>' . sp_h($name) . '</strong><span class="areg-sub">'
            . ($h ? dash_plural((int) $h['days'], 'day') . ' marked, last on ' . date('D j M Y', strtotime($h['last'])) : 'Not marked in this ' . ($period['term'] ? 'term' : 'month')) . '</span></span><i class="fe fe-chevron-right" aria-hidden="true"></i></a>';
    }
    $GLOBALS['spScripts'] = '<script>document.querySelectorAll(".areg-pick select").forEach(function(s){s.addEventListener("change",function(){this.form.submit()})})</script>';
    return $html . '</div></section>';
}

/** Is this column grey: closed, and nobody marked it? */
function areg_off(array $r, string $day): bool
{
    return (string) $r['days'][$day] !== '' && !in_array($day, $r['opened'], true);
}

/** The five figures behind a row: present, late, absent, excused, percent. */
function areg_sums(array $n, bool $any): array
{
    return $any ? [areg_came($n), $n['Late'], areg_away($n), $n['Excused'], areg_percent($n)] : ['', '', '', '', ''];
}

function areg_name_cell(array $p): string
{
    return '<th scope="row" class="is-name">' . sp_h($p['name']) . ($p['admission_no'] !== '' || $p['note'] !== '' ? '<small>' . sp_h(implode(' · ', array_filter([$p['admission_no'], $p['note']], 'strlen'))) . '</small>' : '') . '</th>';
}

function areg_sum_heads(): string
{
    return implode('', array_map(static fn($t) => '<th scope="col" class="is-sum">' . $t . '</th>', ['Present', 'Late', 'Absent', 'Excused', '%']));
}

/** Pupils down, days across. The same table on screen and on paper. $paper: the heading rows above the days, repeated on each page. */
function areg_month_table(array $r, string $paper = ''): string
{
    $opened = array_flip($r['opened']);
    $last = end($r['opened']);
    $off = $cols = [];
    foreach ($r['days'] as $d => $why) {
        $off[$d] = areg_off($r, $d);
        $cols[] = '<th scope="col" class="is-day' . ($off[$d] ? ' is-off' : '') . ($d === $last ? ' is-last' : '') . '" title="' . sp_h(date('D j M Y', strtotime($d)) . ((string) $why !== '' ? ': ' . $why : '')) . '">'
            . substr(date('D', strtotime($d)), 0, $paper === '' ? 2 : 1) . '<b>' . (int) substr($d, 8) . '</b></th>';
    }
    $sums = static fn(array $v): string => '<td class="is-sum">' . implode('</td><td class="is-sum">', $v) . '</td>';
    $html = '<table class="areg-t no-stack">';
    if ($paper !== '') {
        $html .= '<colgroup><col class="c-no"><col class="c-name"><col class="c-ad">'
            . implode('', array_map(static fn($o) => '<col class="' . ($o ? 'c-off' : 'c-day') . '">', $off)) . str_repeat('<col class="c-sum">', 5) . '</colgroup>';
    }
    $html .= '<thead>' . $paper . '<tr>' . ($paper !== '' ? '<th scope="col">No.</th>' : '') . '<th scope="col" class="is-name">Name</th>' . ($paper !== '' ? '<th scope="col">Admission number</th>' : '') . implode('', $cols) . areg_sum_heads() . '</tr></thead><tbody>';
    $i = 0;
    foreach ($r['pupils'] as $p) {
        $i++;
        $html .= '<tr>' . ($paper !== '' ? '<td>' . $i . '</td><th scope="row" class="is-name">' . sp_h($p['name']) . ($p['note'] !== '' ? ' <small>(' . sp_h($p['note']) . ')</small>' : '') . '</th><td>' . sp_h($p['admission_no']) . '</td>' : areg_name_cell($p));
        foreach ($r['days'] as $d => $why) {
            $s = $p['marks'][$d] ?? '';
            if ($s === '') {
                $html .= $off[$d] ? '<td class="is-off"></td>' : '<td></td>';
            } else {
                $title = $paper !== '' ? '' : ' title="' . sp_h(date('D j M', strtotime($d)) . ': ' . $s . (isset($p['reasons'][$d]) ? ', ' . $p['reasons'][$d] : '')) . '"';
                $html .= '<td class="is-' . strtolower($s[0]) . '"' . $title . '><span aria-hidden="true">' . AREG_LETTERS[$s] . '</span>' . ($paper !== '' ? '' : '<span class="sr-only">' . $s . '</span>') . '</td>';
            }
        }
        $html .= $sums(areg_sums($p['n'], $p['marked'] > 0)) . '</tr>';
    }
    $html .= '</tbody><tfoot>';
    foreach ($r['groups'] as $g => $x) {
        $html .= areg_foot_row($r, $off, $opened, AREG_GROUPS[$g] . ' present', $x, static fn(array $n): int => areg_came($n), $paper !== '', areg_sums($x['n'], $x['marks'] > 0));
    }
    foreach (['Late' => static fn(array $n): int => $n['Late'], 'Absent' => static fn(array $n): int => areg_away($n), 'Excused' => static fn(array $n): int => $n['Excused']] as $label => $f) {
        $html .= areg_foot_row($r, $off, $opened, $label, $r['groups']['all'], $f, $paper !== '', ['', '', '', '', '']);
    }
    return $html . '</tfoot></table>';
}

function areg_foot_row(array $r, array $off, array $opened, string $label, array $group, callable $f, bool $paper, array $sums): string
{
    $html = '<tr><th scope="row" class="is-name"' . ($paper ? ' colspan="3"' : '') . '>' . $label . '</th>';
    foreach ($r['days'] as $d => $why) {
        $html .= $off[$d] ? '<td class="is-off"></td>' : '<td>' . (isset($opened[$d]) ? (isset($group['days'][$d]) ? $f($group['days'][$d]) : 0) : '') . '</td>';
    }
    return $html . '<td class="is-sum">' . implode('</td><td class="is-sum">', $sums) . '</td></tr>';
}

/** Months of the period: [Y-m => days with marks]. */
function areg_months(array $r): array
{
    $m = [];
    foreach ($r['days'] as $d => $why) {
        $m[substr($d, 0, 7)] = $m[substr($d, 0, 7)] ?? 0;
    }
    foreach ($r['opened'] as $d) {
        $m[substr($d, 0, 7)]++;
    }
    return array_filter($m, static fn($n, $k) => $n > 0 || $k <= date('Y-m'), ARRAY_FILTER_USE_BOTH);
}

/** Days present and days marked in each month: [Y-m => [18, 20]]. */
function areg_by_month(array $marks): array
{
    $out = [];
    foreach ($marks as $d => $s) {
        $k = substr($d, 0, 7);
        $out[$k] = $out[$k] ?? [0, 0];
        $out[$k][0] += ATT_STATES[$s] === 'Present' ? 1 : 0;
        $out[$k][1]++;
    }
    return $out;
}

function areg_term_table(array $r, string $paper = ''): string
{
    $months = areg_months($r);
    $html = '<table class="areg-t is-term no-stack"><thead>' . $paper . '<tr>' . ($paper !== '' ? '<th scope="col">No.</th>' : '') . '<th scope="col" class="is-name">Name</th>' . ($paper !== '' ? '<th scope="col">Admission number</th>' : '');
    foreach ($months as $m => $n) {
        $html .= '<th scope="col" class="is-sum">' . date('M', strtotime($m . '-01')) . '<b>' . $n . '</b></th>';
    }
    $html .= '<th scope="col" class="is-sum">Marked</th>' . areg_sum_heads() . '</tr></thead><tbody>';
    $i = 0;
    foreach ($r['pupils'] as $p) {
        $i++;
        $by = areg_by_month($p['marks']);
        $html .= '<tr>' . ($paper !== '' ? '<td>' . $i . '</td><th scope="row" class="is-name">' . sp_h($p['name']) . ($p['note'] !== '' ? ' <small>(' . sp_h($p['note']) . ')</small>' : '') . '</th><td>' . sp_h($p['admission_no']) . '</td>' : areg_name_cell($p));
        foreach ($months as $m => $n) {
            $html .= '<td>' . (isset($by[$m]) ? $by[$m][0] . ' / ' . $by[$m][1] : '') . '</td>';
        }
        $html .= '<td>' . ($p['marked'] ?: '') . '</td><td class="is-sum">' . implode('</td><td class="is-sum">', areg_sums($p['n'], $p['marked'] > 0)) . '</td></tr>';
    }
    $html .= '</tbody><tfoot>';
    foreach ($r['groups'] as $g => $x) {
        $by = [];
        foreach ($x['days'] as $d => $n) {
            $k = substr($d, 0, 7);
            $by[$k] = ($by[$k] ?? 0) + areg_came($n);
        }
        $html .= '<tr><th scope="row" class="is-name"' . ($paper !== '' ? ' colspan="3"' : '') . '>' . AREG_GROUPS[$g] . ' present</th>';
        foreach ($months as $m => $n) {
            $html .= '<td>' . ($n ? $by[$m] ?? 0 : '') . '</td>';
        }
        $html .= '<td>' . ($x['marks'] ?: '') . '</td><td class="is-sum">' . implode('</td><td class="is-sum">', areg_sums($x['n'], $x['marks'] > 0)) . '</td></tr>';
    }
    return $html . '</tfoot></table>';
}

/** The figures of boys, girls and all: heading => value for each group. */
function areg_group_rows(array $r): array
{
    $open = count($r['opened']);
    $out = [];
    foreach ($r['groups'] as $g => $x) {
        $out[AREG_GROUPS[$g]] = [$x['pupils'], areg_came($x['n']), $x['n']['Late'], areg_away($x['n']), $x['n']['Excused'], areg_average($x['n'], $open), areg_percent($x['n'])];
    }
    return $out;
}

const AREG_GROUP_HEADS = ['Pupils', 'Present', 'Late', 'Absent', 'Excused', 'Average a day', '%'];

function areg_group_table(array $r): string
{
    $html = '<table class="areg-t no-stack"><thead><tr><th scope="col" class="is-name"></th><th scope="col" class="is-sum">' . implode('</th><th scope="col" class="is-sum">', AREG_GROUP_HEADS) . '</th></tr></thead><tbody>';
    foreach (areg_group_rows($r) as $label => $v) {
        $html .= '<tr><th scope="row" class="is-name">' . $label . '</th><td>' . implode('</td><td>', $v) . '</td></tr>';
    }
    return $html . '</tbody></table>';
}

/** [date, name, state, reason] for every mark with a reason, by day. */
function areg_reasons(array $r): array
{
    $out = [];
    foreach ($r['pupils'] as $p) {
        foreach ($p['reasons'] as $d => $why) {
            $out[] = [$d, $p['name'], $p['marks'][$d], $why];
        }
    }
    usort($out, static fn($a, $b) => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
    return $out;
}

function areg_reasons_html(array $r): string
{
    $list = areg_reasons($r);
    if (!$list) {
        return '';
    }
    $html = '<section class="block"><header class="block-head"><h2>Reasons</h2></header><div class="rows">';
    foreach ($list as $i => [$d, $name, $state, $why]) {
        if ($i === 10 && count($list) > 12) {
            $html .= '</div><details class="areg-more"><summary>Show ' . (count($list) - 10) . ' more</summary><div class="rows">';
        }
        $html .= '<div><span class="row-main"><strong>' . sp_h($name) . '</strong><span class="areg-sub">' . date('D j M Y', strtotime($d)) . ': ' . sp_h($why) . '</span></span><span class="badge badge-' . att_tone($state) . '">' . $state . '</span></div>';
    }
    return $html . (count($list) > 12 ? '</div></details>' : '</div>') . '</section><style>.areg-more summary{padding:.75rem 1.5rem;min-height:44px;border-top:1px solid var(--border);cursor:pointer;color:var(--accent-text)}</style>';
}

/** A file that opens in Excel. */
function areg_excel(PDO $pdo, array $viewer, array $r, array $period): void
{
    require_once __DIR__ . '/sheet-excel.php';
    $school = (string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '');
    $sums = ['Present', 'Late', 'Absent', 'Excused', 'Percent'];
    $months = $period['term'] ? areg_months($r) : [];
    $days = $period['term'] ? [] : array_keys($r['days']);
    $rows = [[$r['class'], $period['name']], ['Class teacher', $r['teacher']], ['Times school opened', count($r['opened'])], []];
    $rows[] = array_merge(['No.', 'Name', 'Admission number', 'Boy or girl'], $period['term']
        ? array_merge(array_map(static fn($m) => date('M Y', strtotime($m . '-01')) . ' present', array_keys($months)), ['Days marked'])
        : array_map(static fn($d) => date('D j', strtotime($d)), $days), $sums, ['Note']);
    $i = 0;
    foreach ($r['pupils'] as $p) {
        $line = [++$i, $p['name'], $p['admission_no'], ['b' => 'Boy', 'g' => 'Girl', 'x' => ''][$p['sex']]];
        if ($period['term']) {
            $by = areg_by_month($p['marks']);
            foreach ($months as $m => $n) {
                $line[] = $by[$m][0] ?? '';
            }
            $line[] = $p['marked'] ?: '';
        } else {
            foreach ($days as $d) {
                $line[] = isset($p['marks'][$d]) ? $p['marks'][$d][0] : (areg_off($r, $d) ? '–' : '');
            }
        }
        $rows[] = array_merge($line, areg_sums($p['n'], $p['marked'] > 0), [$p['note']]);
    }
    if (!$period['term']) {
        $opened = array_flip($r['opened']);
        $foot = static function (string $label, array $x, callable $f, array $sums) use ($days, $opened): array {
            $line = ['', $label, '', ''];
            foreach ($days as $d) {
                $line[] = isset($opened[$d]) ? (isset($x['days'][$d]) ? $f($x['days'][$d]) : 0) : '';
            }
            return array_merge($line, $sums);
        };
        foreach ($r['groups'] as $g => $x) {
            $rows[] = $foot(AREG_GROUPS[$g] . ' present', $x, 'areg_came', areg_sums($x['n'], $x['marks'] > 0));
        }
        $all = $r['groups']['all'];
        $rows[] = $foot('Late', $all, static fn(array $n): int => $n['Late'], []);
        $rows[] = $foot('Absent', $all, 'areg_away', []);
        $rows[] = $foot('Excused', $all, static fn(array $n): int => $n['Excused'], []);
        $rows[] = [];
        $rows[] = ['', 'P is present, L late, A absent, E excused. A dash is a weekend or holiday.'];
    }
    $rows[] = ['', 'Late pupils are counted as present and excused pupils as absent.'];
    $rows[] = [];
    $rows[] = array_merge(['', ''], AREG_GROUP_HEADS);
    foreach (areg_group_rows($r) as $label => $v) {
        $rows[] = array_merge(['', $label], $v);
    }
    if ($list = areg_reasons($r)) {
        $rows[] = [];
        $rows[] = ['', 'Reasons', 'Date', 'Mark', 'Reason'];
        foreach ($list as [$d, $name, $state, $why]) {
            $rows[] = ['', $name, sheet_day((string) $d), $state, $why];
        }
    }
    sp_log($pdo, $viewer, 'Attendance register downloaded', $r['class'] . ', ' . $period['name']);
    sheet_excel('Attendance register ' . $r['class'] . ' ' . $period['name'] . '.xlsx', $rows[4], array_slice($rows, 5),
        array_merge([[$school !== '' ? $school : 'Attendance register']], array_slice($rows, 0, 4))); // the class, the teacher and the days above the heading
}

/** The register on paper: A4 on its side, with the heading on every page. */
function areg_print(array $viewer, array $r, array $period, int $classId): void
{
    $school = (string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '');
    $address = (string) ($GLOBALS['SCH']['address'] ?? '');
    $open = count($r['opened']);
    $wide = $period['term'] ? 3 + count(areg_months($r)) + 6 : 3 + count($r['days']) + 5;
    $head = '<tr class="head"><th colspan="' . $wide . '"><div><span><b>' . sp_h($school) . '</b><small>' . sp_h($address) . '</small></span><span class="mid"><b>Attendance register</b><small>' . sp_h($r['class'] . ', ' . $period['name']) . '</small></span>'
        . '<span class="end"><small>Class teacher: ' . sp_h($r['teacher'] !== '' ? $r['teacher'] : '____________________') . '</small><small>Times school opened: ' . $open . '</small></span></div></th></tr>';
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= sp_h('Attendance register ' . $r['class'] . ' ' . $period['name']) ?></title>
<style>
  *{box-sizing:border-box}
  body{margin:0;font:11px/1.3 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#111827;background:#eef0f3;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .bar{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 16px;background:#fff;border-bottom:1px solid #d1d5db;font-size:14px}
  .bar button,.bar a{display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border:1px solid #2456d3;border-radius:8px;background:#2456d3;color:#fff;font:inherit;text-decoration:none;cursor:pointer}
  .bar a{background:#fff;color:#2456d3}
  .page{margin:16px;overflow-x:auto}
  .sheet{width:277mm;margin:0 auto;padding:4mm;background:#fff;box-sizing:content-box}
  .areg-t{width:100%;border-collapse:collapse;table-layout:fixed;font-variant-numeric:tabular-nums}
  .areg-t.is-term{table-layout:auto}
  .areg-t th,.areg-t td{height:5.6mm;padding:0 .5mm;border:1px solid #6b7280;text-align:center;font-weight:400;overflow:hidden}
  .areg-t thead th{background:#f3f4f6;font-size:9px;line-height:1.1}.areg-t thead .is-sum{padding:.4mm 0;font-size:8.5px}
  .areg-t thead th b{display:block;font-size:10px}
  .areg-t thead .head th{padding:0 0 2mm;border:0;background:#fff;text-align:left;font-size:11px}
  .head div{display:flex;justify-content:space-between;align-items:flex-end;gap:8mm}
  .head span{flex:1 1 0}.head .mid{text-align:center}.head .end{text-align:right}
  .head b,.areg-t thead .head b{display:block;font-size:15px;line-height:1.25}.head small{display:block;font-size:11px;line-height:1.35}
  .areg-t .is-name{padding:0 1mm;text-align:left;font-size:10px;line-height:1.1}
  .areg-t .is-name small{font-size:8px;color:#4b5563}
  .areg-t td{font-size:10px}
  .areg-t .is-off{background:#dfe2e7}
  .areg-t .is-l,.areg-t .is-a,.areg-t .is-e{font-weight:700}
  .areg-t .is-a{background:#fde4e1}.areg-t .is-l{background:#fdf0d9}.areg-t .is-e{background:#e0f0fb}
  .areg-t tfoot{display:table-row-group}
  .areg-t tfoot th,.areg-t tfoot td{background:#f3f4f6;font-weight:600}
  .areg-t tfoot .is-off{background:#dfe2e7}
  .c-no{width:7mm}.c-name{width:44mm}.c-ad{width:23mm}.c-off{width:3.8mm}.c-sum{width:10.4mm}
  thead{display:table-header-group}tr{break-inside:avoid}
  .end-part{break-inside:avoid;margin-top:4mm;font-size:11px}
  .end-part table{border-collapse:collapse}.end-part th,.end-part td{padding:1mm 3mm;border:1px solid #6b7280;text-align:center}.end-part th{background:#f3f4f6}.end-part td:first-child{text-align:left}
  .cols{display:flex;gap:10mm;align-items:flex-end;justify-content:space-between}
  .sign{display:grid;grid-template-columns:auto 62mm;gap:5mm 3mm;align-items:end}.sign i{display:block;border-bottom:1px solid #111827;font-style:normal}
  @page{size:A4 landscape;margin:10mm}
  @media print{body{background:#fff}.bar{display:none}.page{margin:0;overflow:visible}.sheet{width:auto;margin:0;padding:0}}
</style>
<?php require_once __DIR__ . '/paper-script.php'; echo paper_script(); ?>
</head>
<body>
<div class="bar"><button type="button" onclick="print()">Print</button><a href="<?= sp_h($viewer['self'] . '?' . http_build_query(['class_id' => $classId, 'period' => $period['key']])) ?>">Back</a><span>Paper: A4, on its side (landscape).</span></div>
<div class="page"><div class="sheet">
<?= $period['term'] ? areg_term_table($r, $head) : areg_month_table($r, $head) ?>
<div class="end-part">
  <p><?= $period['term'] ? 'Each month shows the days present out of the days marked.' : '✓ present, L late, A absent, E excused. Grey: weekend or holiday. Empty: not marked.' ?> Late pupils are counted as present and excused pupils as absent.</p>
  <div class="cols">
    <table><tr><th></th><?php foreach (AREG_GROUP_HEADS as $t): ?><th><?= $t ?></th><?php endforeach; ?></tr>
    <?php foreach (areg_group_rows($r) as $label => $v): ?><tr><td><?= $label ?></td><td><?= implode('</td><td>', $v) ?></td></tr><?php endforeach; ?></table>
    <div class="sign"><span>Class teacher</span><i><?= sp_h($r['teacher']) ?></i><span>Signature and date</span><i>&nbsp;</i><span>Head teacher</span><i>&nbsp;</i></div>
  </div>
</div>
</div></div>
</body>
</html>
    <?php
}
