<?php
/** Small helpers for the student pages: school events and notices a student may see, one row of a list. */
if (!function_exists('student_events')) {
    /** Calendar events from $from on, soonest first ($past: before it, newest first): those marked for students, and exams and holidays marked for nobody. */
    function student_events(PDO $pdo, string $from, int $limit = 5, bool $past = false): array
    {
        try {
            $st = $pdo->prepare('SELECT e.title, e.event_type, e.start_date, e.end_date, e.all_day, e.start_time, e.location, e.description FROM academic_calendar e
                WHERE COALESCE(e.end_date, e.start_date) ' . ($past ? '<' : '>=') . " ?
                  AND (EXISTS (SELECT 1 FROM notices n WHERE n.event_id = e.id AND n.students = 1)
                    OR (e.event_type IN ('exam', 'holiday') AND NOT EXISTS (SELECT 1 FROM notices n WHERE n.event_id = e.id AND (n.parents = 0 AND n.students = 0))))
                ORDER BY e.start_date " . ($past ? 'DESC' : 'ASC') . ', e.id LIMIT ' . max(1, $limit));
            $st->execute([$from]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('student_events: ' . $e->getMessage());
            return [];
        }
    }

    /** Notices the school wrote for students (not those made from a calendar event). $current: only those on now or soon. */
    function student_notices(PDO $pdo, bool $current = true): array
    {
        $day = 'COALESCE(end_date, start_date, DATE(date_posted))';
        try {
            return $pdo->query("SELECT title, content AS description, COALESCE(start_date, DATE(date_posted)) AS start_date, end_date, 1 AS all_day, 'notice' AS event_type, '' AS location, NULL AS start_time
                FROM notices WHERE students = 1 AND event_id IS NULL AND $day >= CURDATE() - INTERVAL " . ($current ? 7 : 120) . ' DAY
                ORDER BY COALESCE(start_date, DATE(date_posted)) DESC, id DESC LIMIT ' . ($current ? 5 : 60))->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('student_notices: ' . $e->getMessage());
            return [];
        }
    }

    /** "Mon 5 Jan – Fri 9 Jan, 9:00 am" */
    function student_when(array $e): string
    {
        $day = static fn(string $d): string => date(substr($d, 0, 4) === date('Y') ? 'D j M' : 'D j M Y', strtotime($d));
        $end = (string) ($e['end_date'] ?? '');
        return $day((string) $e['start_date']) . ($end !== '' && $end !== $e['start_date'] ? ' – ' . $day($end) : '')
            . (empty($e['all_day']) && !empty($e['start_time']) && $e['start_time'] !== '00:00:00' ? ', ' . date('g:i a', strtotime((string) $e['start_time'])) : '');
    }

    /** One line of a <div class="rows">: icon, title, small text, and ready-made HTML on the right. */
    function student_row(string $icon, string $title, string $sub = '', string $right = '', string $href = ''): string
    {
        $in = '<span class="row-ico"><i class="fe fe-' . sp_h($icon) . '" aria-hidden="true"></i></span><span class="row-main"><strong>' . sp_h($title) . '</strong>'
            . ($sub !== '' ? '<small>' . sp_h($sub) . '</small>' : '') . '</span>' . $right;
        return $href !== '' ? '<a href="' . sp_h($href) . '">' . $in . '</a>' : '<div>' . $in . '</div>';
    }
}
