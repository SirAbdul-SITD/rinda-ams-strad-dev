<?php
/**
 * A class's week on a phone: one day at a time, every lesson with its times. For the parent portal, where one page can
 * hold several children (the student portal has its own page of the same look). Wide screens get timetable_render().
 */
require_once __DIR__ . '/timetable.php';

if (!function_exists('timetable_phone')) {
    /** The day to open: today, or the next school day once today's lessons are over. */
    function timetable_open_day(array $periods, array $grid): int
    {
        $today = (int) date('N');
        $last = '';
        foreach ($periods as $p) {
            if (!$p['is_break'] && isset($grid[$today][(int) $p['id']])) {
                $last = max($last, (string) $p['end_time']);
            }
        }
        if ($last !== '' && date('H:i:s') < $last) {
            return $today;
        }
        for ($i = 1; $i <= 7; $i++) {
            $d = ($today + $i - 1) % 7 + 1;
            if (!empty($grid[$d])) {
                return $d;
            }
        }
        return 1;
    }

    /** Both views of one class. $key: letters and numbers, another one for each class on the page. */
    function timetable_both(array $periods, array $grid, string $key): string
    {
        if (!$grid) {
            return '<p class="text-muted mb-0">The timetable of this class is not ready yet.</p>';
        }
        ob_start();
        timetable_render($periods, $grid, 'class');
        return '<div class="tt-phone">' . timetable_phone($periods, $grid, $key) . '</div><div class="tt-wide">' . ob_get_clean() . '</div>';
    }

    function timetable_phone(array $periods, array $grid, string $key): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $open = timetable_open_day($periods, $grid);
        $today = (int) date('N');
        $now = date('H:i:s');
        $tabs = $days = '';
        foreach (TIMETABLE_DAYS as $d => $name) {
            $id = 'tt-' . $h($key) . '-' . $d;
            $tabs .= '<button type="button" role="tab" id="' . $id . '-t" aria-controls="' . $id . '" aria-selected="' . ($d === $open ? 'true' : 'false') . '" aria-label="' . $name . '">' . substr($name, 0, 3) . '<small>' . ($d === $today ? 'Today' : '') . '</small></button>';
            $rows = '';
            foreach (empty($grid[$d]) ? [] : $periods as $p) {
                $x = $p['is_break'] ? null : ($grid[$d][(int) $p['id']] ?? null);
                $on = $d === $today && $now >= $p['start_time'] && $now < $p['end_time'];
                $main = $p['is_break'] ? $h($p['label']) : ($x ? '<strong>' . $h($x['subject'] ?: ($x['note'] ?: 'Lesson')) . '</strong>' : 'Free');
                $sub = $x ? implode(' · ', array_filter([(string) $x['teacher'], $x['subject'] ? (string) $x['note'] : ''])) : '';
                $class = trim(($x ? '' : 'is-break') . ($on ? ' is-now' : ''));
                $rows .= '<div' . ($class !== '' ? ' class="' . $class . '"' : '') . '><span class="row-time">' . $h(timetable_time($p['start_time'])) . '<small>' . $h(timetable_time($p['end_time'])) . '</small></span>'
                    . '<span class="row-main">' . $main . ($sub !== '' ? '<small>' . $h($sub) . '</small>' : '') . '</span>' . ($on ? '<span class="badge badge-success">Now</span>' : '') . '</div>';
            }
            $days .= '<div class="rows" role="tabpanel" id="' . $id . '" aria-labelledby="' . $id . '-t"' . ($d === $open ? '' : ' hidden') . '>' . ($rows ?: '<div><span class="row-main">No lessons on ' . $name . '</span></div>') . '</div>';
        }
        return '<div class="tt-days" role="tablist" aria-label="Day">' . $tabs . '</div>' . $days;
    }

    /** Once on the page. */
    function timetable_phone_css(): string
    {
        return '<style>
  .tt-phone{display:none}
  @media screen and (max-width:991.98px){.tt-phone{display:block}.tt-wide{display:none}}
  .tt-days{display:grid;grid-template-columns:repeat(5,1fr);gap:.375rem;margin-bottom:.5rem}
  .tt-days button{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:52px;padding:0;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text-2);font:inherit;font-weight:500;line-height:1.25}
  .tt-days button[aria-selected="true"]{background:var(--accent-subtle-2);border-color:var(--accent-line);color:var(--accent-text)}
  .tt-phone .rows>div{padding-left:.5rem;padding-right:.5rem}.tt-phone .rows>div:first-child{border-top-color:transparent}
  .tt-phone .rows[hidden]{display:none}
  .tt-phone .is-break{padding-top:.375rem;padding-bottom:.375rem;color:var(--text-2)}
</style>';
    }

    function timetable_phone_script(): string
    {
        return '<script>
document.addEventListener("click", function (e) {
  var b = e.target.closest && e.target.closest(".tt-days button");
  if (!b) return;
  b.parentNode.querySelectorAll("button").forEach(function (o) { o.setAttribute("aria-selected", o === b ? "true" : "false"); document.getElementById(o.getAttribute("aria-controls")).hidden = o !== b; });
});
</script>';
    }
}
