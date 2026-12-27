<?php
// Calendar items a parent may see, for the dashboard's Academic Timeline and
// timeline.php. The school's calendar (Administration > Calendar) also holds
// staff meetings, so an event is shown when the school marked it for parents,
// or when it is an exam or holiday that was not marked for a particular group.

if (!function_exists('parent_calendar_events')) {
    /** Events ending on or after $from (Y-m-d), soonest first; $past = true gives events that ended before it, newest first. */
    function parent_calendar_events(PDO $pdo, string $from, int $limit = 5, bool $past = false): array
    {
        try {
            $st = $pdo->prepare("SELECT e.title, e.event_type, e.start_date, e.end_date, e.all_day, e.start_time, e.location, e.description
                FROM academic_calendar e
                WHERE COALESCE(e.end_date, e.start_date) " . ($past ? '<' : '>=') . " ?
                  AND (EXISTS (SELECT 1 FROM notices n WHERE n.event_id = e.id AND n.parents = 1)
                    OR (e.event_type IN ('exam', 'holiday') AND NOT EXISTS (SELECT 1 FROM notices n WHERE n.event_id = e.id)))
                ORDER BY e.start_date " . ($past ? 'DESC' : 'ASC') . ', e.id LIMIT ' . max(1, $limit));
            $st->execute([$from]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('parent calendar: ' . $e->getMessage());
            return [];
        }
    }

    /** Notices written on the Notice Board for parents (those made from a calendar event are above already):
     *  coming and current first, then the last 90 days. */
    function parent_board_notices(PDO $pdo): array
    {
        $day = 'COALESCE(end_date, start_date, DATE(date_posted))';
        $sql = "SELECT title, 'notice' AS event_type, COALESCE(start_date, DATE(date_posted)) AS start_date, end_date, 1 AS all_day,
                       NULL AS start_time, '' AS location, content AS description, ($day < CURDATE()) AS past
                  FROM notices WHERE parents = 1 AND $day >= CURDATE() - INTERVAL 90 DAY %s
                 ORDER BY past, IF($day < CURDATE(), -TO_DAYS(COALESCE(start_date, DATE(date_posted))), TO_DAYS(COALESCE(start_date, DATE(date_posted)))), id DESC LIMIT 100";
        foreach (['AND event_id IS NULL', ''] as $only) { // the second form is for a database without that column
            try {
                return $pdo->query(sprintf($sql, $only))->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log('parent notices: ' . $e->getMessage());
            }
        }
        return [];
    }

    /** "Mon 5 Jan" or "Mon 5 Jan – Fri 9 Jan", with the year when it is not this one. */
    function parent_event_dates(array $e): string
    {
        $day = fn(string $d): string => date(substr($d, 0, 4) === date('Y') ? 'D j M' : 'D j M Y', strtotime($d));
        $start = (string) $e['start_date'];
        $end = (string) ($e['end_date'] ?? '');
        $out = $day($start) . ($end !== '' && $end !== $start ? ' – ' . $day($end) : '');
        if (empty($e['all_day']) && !empty($e['start_time']) && $e['start_time'] !== '00:00:00') {
            $out .= ', ' . date('g:i a', strtotime((string) $e['start_time']));
        }
        return $out;
    }

    /** The items as timeline entries (theme markup). */
    function parent_timeline_html(array $events): string
    {
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $out = '';
        foreach ($events as $e) {
            $item = ['exam' => 'item-warning', 'holiday' => 'item-success'][$e['event_type']] ?? 'item-primary';
            $text = trim((string) $e['description']);
            $out .= '<div class="pb-3 timeline-item ' . $item . '"><div class="pl-5">'
                . '<div class="mb-1 small"><strong>' . $h($e['title']) . '</strong></div>'
                . ($text !== '' ? '<div class="small mb-1" style="white-space:pre-line;overflow-wrap:anywhere">' . $h($text) . '</div>' : '')
                . '<p class="small text-muted mb-0">' . $h(parent_event_dates($e))
                . (trim((string) $e['location']) !== '' ? ' &middot; ' . $h($e['location']) : '') . '</p>'
                . '</div></div>';
        }
        return $out;
    }
}
