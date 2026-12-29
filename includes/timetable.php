<?php
/**
 * Class timetables, shared by super-admin (manage), staff ("My timetable")
 * and parent (child's class) pages.
 *
 *   timetable_periods  - the school's day: lessons and breaks, in order
 *   timetable_entries  - class + weekday + period -> subject, teacher, note
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('timetable_ensure')) {
    define('TIMETABLE_DAYS', [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday']);

    function timetable_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            table_make($pdo, "CREATE TABLE IF NOT EXISTS timetable_periods (
                id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(40) NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                is_break TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            table_make($pdo, "CREATE TABLE IF NOT EXISTS timetable_entries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                class_id INT NOT NULL,
                day TINYINT NOT NULL,
                period_id INT NOT NULL,
                subject_id INT NULL,
                teacher_id INT NULL,
                note VARCHAR(60) NULL,
                updated_by INT NULL,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_slot (class_id, day, period_id),
                KEY idx_teacher (teacher_id, day, period_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {
            error_log('timetable_ensure: ' . $e->getMessage());
        }
    }

    function timetable_periods(PDO $pdo): array
    {
        timetable_ensure($pdo);
        return $pdo->query('SELECT * FROM timetable_periods ORDER BY start_time, end_time, id')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** [day][period_id] => entry with subject, teacher and class names. */
    function timetable_grid(PDO $pdo, string $column, int $id): array
    {
        timetable_ensure($pdo);
        $col = $column === 'teacher' ? 'e.teacher_id' : 'e.class_id';
        $st = $pdo->prepare("SELECT e.*, TRIM(s.subject) AS subject, s.status AS subject_status, TRIM(c.class) AS class,
                TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS teacher
            FROM timetable_entries e
            LEFT JOIN subjects s ON s.id = e.subject_id
            LEFT JOIN classes c ON c.id = e.class_id
            LEFT JOIN staffs t ON t.id = e.teacher_id
            WHERE $col = ?" . ($column === 'teacher' ? ' AND c.status = 1' : ''));
        $st->execute([$id]);
        $grid = [];
        foreach ($st as $r) {
            $grid[(int) $r['day']][(int) $r['period_id']] = $r;
        }
        return $grid;
    }

    function timetable_time(string $t): string
    {
        return date('g:i', strtotime($t)) . strtolower(date('a', strtotime($t)));
    }

    /**
     * Prints the week grid. $show = 'class' (cells show subject + teacher) or 'teacher' (subject + class).
     * $editable adds data attributes the super-admin page uses to open its editor.
     */
    function timetable_render(array $periods, array $grid, string $show = 'class', bool $editable = false): void
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        if (!$periods) {
            echo '<p class="text-muted mb-0">No periods have been set up yet.</p>';
            return;
        }
        // On a laptop the whole day fits: the lessons share the width that the days and breaks leave.
        $lessons = count(array_filter($periods, static fn($p) => !$p['is_break']));
        echo '<div class="table-responsive"><table class="table table-bordered tt-table mb-0' . (count($periods) > 10 ? ' tt-many' : '') . ($lessons < 1 ? '' : ' tt-fit') . '"><thead><tr><th class="tt-day"></th>';
        foreach ($periods as $p) {
            echo '<th class="text-center' . ($p['is_break'] ? ' tt-break' : '') . '"><div>' . $h($p['label']) . '</div><small class="text-muted">'
                . $h(timetable_time($p['start_time'])) . '&ndash;' . $h(timetable_time($p['end_time'])) . '</small></th>';
        }
        echo '</tr></thead><tbody>';
        foreach (TIMETABLE_DAYS as $d => $day) {
            echo '<tr><th class="tt-day">' . $h($day) . '</th>';
            foreach ($periods as $p) {
                $pid = (int) $p['id'];
                // On a phone the rows become cards: each lesson has its times beside it.
                $time = ' data-label="' . $h($p['label'] . ' ' . timetable_time($p['start_time']) . ' – ' . timetable_time($p['end_time'])) . '"';
                if ($p['is_break']) {
                    echo '<td class="tt-break text-center text-muted small"' . $time . '>' . $h($p['label']) . '</td>';
                    continue;
                }
                $e = $grid[$d][$pid] ?? null;
                $attrs = '';
                if ($editable) {
                    $attrs = ' tabindex="0" role="button" data-day="' . $d . '" data-period="' . $pid . '" data-subject="' . (int) ($e['subject_id'] ?? 0)
                        . '" data-teacher="' . (int) ($e['teacher_id'] ?? 0) . '" data-teacher-name="' . $h($e['teacher'] ?? '') . '" data-note="' . $h($e['note'] ?? '') . '"'
                        . ' data-slot="' . $h($day . ', ' . $p['label']) . '"';
                }
                echo '<td class="tt-cell' . ($editable ? ' tt-edit' : '') . ($e ? ' tt-filled' : '') . '"' . $time . $attrs . '>';
                if ($e) {
                    $main = $e['subject'] ?: ($e['note'] ?: '');
                    echo '<div class="tt-subject">' . $h($main) . '</div>';
                    $sub = $show === 'teacher' ? $e['class'] : $e['teacher'];
                    if ($sub) {
                        echo '<div class="tt-sub small text-muted">' . $h($sub) . '</div>';
                    }
                    if ($e['subject'] && $e['note']) {
                        echo '<div class="tt-sub small text-muted">' . $h($e['note']) . '</div>';
                    }
                } elseif ($editable) {
                    echo '<span class="tt-add small text-muted">+ Add</span>';
                }
                echo '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    function timetable_css(): string
    {
        return '<style>
  .tt-table th, .tt-table td { vertical-align: middle; min-width: 96px; }
  .tt-table .tt-day { min-width: 96px; white-space: nowrap; }
  .tt-table .tt-break { background: rgba(108,117,125,.08); min-width: 56px; }
  .tt-table .tt-subject { font-weight: 600; line-height: 1.2; }
  .tt-table .tt-edit { cursor: pointer; }
  .tt-table .tt-edit:hover, .tt-table .tt-edit:focus { background: rgba(27,104,255,.08); outline: none; }
  .tt-table .tt-add { visibility: hidden; }
  .tt-table .tt-edit:hover .tt-add, .tt-table .tt-edit:focus .tt-add { visibility: visible; }
  @media (hover: none), (max-width: 767.98px) { .tt-table .tt-add { visibility: visible; } }
  @media screen and (min-width: 992px) {
    .table-responsive > .tt-fit { table-layout: fixed; width: 100%; }
    .main-content .tt-table.tt-fit th, .main-content .tt-table.tt-fit td { min-width: 0; padding: .5rem .25rem; white-space: normal; overflow-wrap: break-word; hyphens: auto; font-size: .75rem; line-height: 1.3; }
    .main-content .tt-table.tt-fit th small, .main-content .tt-table.tt-fit td .small { display: block; font-size: .6875rem; line-height: 1.3; }
    .main-content .container-fluid .tt-table.tt-fit tr > :last-child { padding-right: .25rem; } /* cards give the last column more room */
    .main-content .tt-table.tt-fit .tt-day { width: 5.25rem; padding-left: .5rem; hyphens: manual; }
    .main-content .tt-table.tt-fit .tt-break { width: 3.75rem; padding-left: 0; padding-right: 0; hyphens: manual; }
    .main-content .tt-table.tt-many th, .main-content .tt-table.tt-many td { padding: .5rem .125rem; font-size: .6875rem; }
    .main-content .tt-table.tt-many .tt-break { width: 3.25rem; }
  }
  @media screen and (min-width: 1500px) {
    .main-content .tt-table.tt-fit:not(.tt-many) th, .main-content .tt-table.tt-fit:not(.tt-many) td { padding: .625rem .5rem; font-size: .875rem; }
    .main-content .tt-table.tt-fit:not(.tt-many) th small, .main-content .tt-table.tt-fit:not(.tt-many) td .small { font-size: .75rem; }
    .main-content .tt-table.tt-fit:not(.tt-many) .tt-break { width: 5rem; padding-left: 0; padding-right: 0; }
    .main-content .tt-table.tt-fit:not(.tt-many) .tt-day { width: 7rem; }
  }
  @media print {
    .sidebar-left, .vertnav, .topnav, .no-print, nav.navbar { display: none !important; }
    .main-content, .wrapper main { margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 0 !important; }
    .tt-add { display: none !important; }
    @page { size: landscape; margin: 10mm; }
  }
</style>';
    }
}
