<?php
/**
 * The printed timetable: one A4 page (landscape) for each class or teacher, black on white, with the school's name on top.
 *
 *   timetable_sheets($pdo, $periods, [['title' => 'JSS 1', 'grid' => $grid, 'show' => 'class']]);
 *
 * Put it first inside the page's container: it cannot be seen on the screen, and on paper everything after it is left out.
 */
require_once __DIR__ . '/timetable.php';
require_once __DIR__ . '/school-info.php';

if (!function_exists('timetable_sheets')) {
    /** Every class with at least one lesson: sheets for timetable_sheets(). $classes: id => name. */
    function timetable_class_sheets(PDO $pdo, array $classes): array
    {
        $sheets = [];
        foreach ($classes as $id => $name) {
            if ($grid = timetable_grid($pdo, 'class', (int) $id)) {
                $sheets[] = ['title' => (string) $name, 'grid' => $grid, 'show' => 'class'];
            }
        }
        return $sheets;
    }

    /** What a lesson shows: ['Mathematics', 'Mr Bello', 'Hall']. $show: 'class' (its teacher) or 'teacher' (the class). */
    function timetable_print_lines(array $e, string $show): array
    {
        $main = (string) ($e['subject'] ?: $e['note']);
        return array_values(array_filter([$main, (string) ($show === 'teacher' ? $e['class'] : $e['teacher']), $e['subject'] ? (string) $e['note'] : ''], static fn($t) => trim($t) !== ''));
    }

    /** The page "Print all classes": how many pages come out, which classes have no lessons yet, and the button. */
    function timetable_print_all(array $periods, array $classes, array $sheets): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        if (!$periods || !$sheets) {
            return '<section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-calendar" aria-hidden="true"></i></span><h3>Nothing to print yet</h3><p>No class has lessons on its timetable.</p></div></section>';
        }
        $have = array_column($sheets, 'title');
        $none = array_values(array_diff(array_map('strval', $classes), $have));
        $n = count($sheets);
        return '<section class="block"><header class="block-head"><h2>Print all classes</h2></header><div class="block-body"><p>' . ($n === 1 ? '1 class has' : "$n classes have") . ' lessons on the timetable. Each class gets its own page, on A4 paper lying on its side.</p>'
            . '<p class="text-muted">' . $h(implode(', ', $have)) . '</p>'
            . ($none ? '<p class="text-muted">Left out, because they have no lessons yet: ' . $h(implode(', ', $none)) . '.</p>' : '')
            . '<button type="button" class="btn btn-primary" onclick="window.print()"><span class="fe fe-printer mr-2" aria-hidden="true"></span>Print ' . ($n === 1 ? '1 page' : "$n pages") . '</button></div></section>';
    }

    function timetable_sheets(PDO $pdo, array $periods, array $sheets): void
    {
        if (!$periods || !$sheets) {
            return;
        }
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $school = (string) (school_info($pdo)['name'] ?? '');
        $now = $pdo->query('SELECT curr_session, curr_term FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $when = trim(($now['curr_term'] ?? '') . ' ' . ($now['curr_session'] ?? ''));

        // The width of a page is 277 mm. The letters become smaller where the longest word would not fit in its column.
        $lessons = max(1, count(array_filter($periods, static fn($p) => !$p['is_break'])));
        $breaks = count($periods) - $lessons;
        $day = 24;
        $break = min(14, 60 / max(1, $breaks));
        $col = (277 - $day - $breaks * $break) / $lessons;
        $fit = static function (int $letters, float $mm, float $most): float { // points
            return max(5.5, min($most, ($mm - 2.4) / max(1, $letters) / 0.62 / 0.3528));
        };
        $longest = static fn(string $t): int => max([1, ...array_map('mb_strlen', preg_split('/[\s\-\/]+/u', $t) ?: [''])]);
        $head = $fit(max([11, ...array_map(static fn($p) => $longest((string) $p['label']), $periods)]), $col, 9);

        echo '<style>.tt-sheets{display:none}
@media print{
  @page{size:A4 landscape;margin:10mm}
  html,body,.wrapper,body .main-content,.container-fluid{background:#fff!important;color:#000!important;margin:0!important;padding:0!important;max-width:none!important;box-shadow:none!important}
  html{color-scheme:light}
  .tt-sheets{display:block;font-family:Arial,Helvetica,sans-serif}
  .tt-sheets~*,.sidebar-left,.topnav{display:none!important}
  .tt-sheet{break-inside:avoid;page-break-inside:avoid}
  .tt-sheet+.tt-sheet{break-before:page;page-break-before:always}
  .tt-sheet table{width:calc(100% - 1px);table-layout:fixed;border-collapse:collapse;color:#000!important;background:#fff!important}
  .tt-sheet thead{display:table-header-group}
  .tt-sheet tr{break-inside:avoid;page-break-inside:avoid}
  .tt-sheet th,.tt-sheet td{border:1px solid #000;padding:1mm;text-align:center;vertical-align:middle;color:#000!important;background:#fff!important;overflow-wrap:break-word;line-height:1.2;font-weight:400}
  .tt-sheet .tt-top{border:0;padding:0 0 4mm;text-align:left}
  .tt-top div{display:flex;justify-content:space-between;align-items:flex-end;gap:8mm;font-size:11pt}
  .tt-top strong{display:block;font-size:17pt;line-height:1.15}
  .tt-top b{font-size:12pt}.tt-top span:last-child{text-align:right;flex:none}
  .tt-sheet .tt-hd{font-size:' . round($head, 1) . 'pt;font-weight:700}.tt-hd small{display:block;font-size:.85em;font-weight:400;color:#000!important}
  .tt-sheet .tt-dy{font-size:10pt;font-weight:700;white-space:nowrap}
  .tt-sheet tbody tr{height:29mm}
  .tt-sheet .tt-pause{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;font-size:9pt}
  .tt-pause span{writing-mode:vertical-rl;transform:rotate(180deg);display:inline-block;letter-spacing:.06em;white-space:nowrap}
  .tt-sheet td b,.tt-sheet td i{display:block;font-style:normal}.tt-sheet td i{font-size:.85em;margin-top:.6mm}
}</style><div class="tt-sheets" aria-hidden="true">';
        foreach ($sheets as $s) {
            $letters = 1;
            foreach ($s['grid'] as $row) {
                foreach ($row as $e) {
                    foreach (timetable_print_lines($e, $s['show']) as $i => $t) {
                        $letters = max($letters, (int) ceil($longest($t) * ($i ? .8 : 1)));
                    }
                }
            }
            echo '<section class="tt-sheet"><table><colgroup><col style="width:' . $day . 'mm">';
            foreach ($periods as $p) {
                echo '<col style="width:' . round($p['is_break'] ? $break : $col, 2) . 'mm">';
            }
            echo '</colgroup><thead><tr><th class="tt-top" colspan="' . (count($periods) + 1) . '"><div><span><b>' . $h($school) . '</b><strong>' . $h($s['title']) . '</strong></span><span>Timetable<br>' . $h($when) . '</span></div></th></tr><tr><th class="tt-hd"></th>';
            foreach ($periods as $p) {
                [$from, $to] = [date('g:i', strtotime($p['start_time'])), date('g:i', strtotime($p['end_time']))];
                echo '<th class="tt-hd">' . ($p['is_break'] ? '<small>' . $from . '&ndash;<br>' . $to . '</small>' : $h($p['label']) . '<small>' . $from . '&ndash;' . $to . '</small>') . '</th>';
            }
            echo '</tr></thead><tbody>';
            $first = true;
            foreach (TIMETABLE_DAYS as $d => $name) {
                echo '<tr><th class="tt-dy">' . $h($name) . '</th>';
                foreach ($periods as $p) {
                    if ($p['is_break']) {
                        echo $first ? '<td class="tt-pause" rowspan="' . count(TIMETABLE_DAYS) . '"><span>' . $h($p['label']) . '</span></td>' : '';
                        continue;
                    }
                    $e = $s['grid'][$d][(int) $p['id']] ?? null;
                    echo '<td style="font-size:' . round($fit($letters, $col, 11), 1) . 'pt">';
                    foreach ($e ? timetable_print_lines($e, $s['show']) : [] as $i => $t) {
                        echo $i ? '<i>' . $h($t) . '</i>' : '<b>' . $h($t) . '</b>';
                    }
                    echo '</td>';
                }
                echo '</tr>';
                $first = false;
            }
            echo '</tbody></table></section>';
        }
        echo '</div>';
    }
}
