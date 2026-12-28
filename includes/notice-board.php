<?php
/**
 * Notice board for the portals: notices and calendar events the school marked
 * for a group of readers (Administration > Notice Board / Calendar, "Who can see it").
 *
 *   notice_board_for($pdo, 'staffs')   current and coming notices for staff
 *   notice_board_card($pdo, 'staffs')  the same as a dashboard card (HTML)
 *
 * Read-only: nothing here writes to the notices table.
 */

if (!function_exists('notice_board_for')) {
    /** Notices for one audience ('staffs', 'parents' or 'students') that are on now or start within 30 days. */
    function notice_board_for(PDO $pdo, string $audience, int $limit = 6): array
    {
        if (!in_array($audience, ['staffs', 'parents', 'students'], true)) {
            return [];
        }
        try {
            $st = $pdo->prepare("SELECT id, title, content, start_date, end_date, date_posted FROM notices
                                  WHERE `$audience` = 1
                                    AND (start_date IS NULL OR start_date <= CURDATE() + INTERVAL 30 DAY)
                                    AND (end_date IS NULL OR end_date >= CURDATE())
                                  ORDER BY COALESCE(start_date, DATE(date_posted)) ASC, id DESC
                                  LIMIT " . max(1, $limit));
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('notice_board_for: ' . $e->getMessage());
            return [];
        }
    }

    /** A dashboard card listing the notices; nothing is shown when there are none. */
    function notice_board_card(PDO $pdo, string $audience): string
    {
        $rows = notice_board_for($pdo, $audience);
        if (!$rows) {
            return '';
        }
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $day = fn($d) => $d ? date('D j M', strtotime((string) $d)) : '';
        $out = '<div class="card shadow mb-4" id="schoolNotices"><div class="card-header"><strong class="card-title">'
            . '<span class="fe fe-bell mr-2"></span>School notices</strong></div><div class="list-group list-group-flush">';
        foreach ($rows as $n) {
            $start = $n['start_date'] ?? null;
            $end = $n['end_date'] ?? null;
            $when = $start && $end && $end !== $start ? $day($start) . ' – ' . $day($end) : $day($start ?: $end);
            $soon = $start && strtotime((string) $start) > strtotime('today');
            $out .= '<div class="list-group-item">'
                . '<div class="d-flex justify-content-between align-items-start">'
                . '<strong>' . $h($n['title']) . '</strong>'
                . ($when !== '' ? '<small class="text-muted text-nowrap ml-3">' . ($soon ? 'From ' : '') . $h($when) . '</small>' : '')
                . '</div>';
            if (trim((string) $n['content']) !== '') {
                $out .= '<div class="small text-muted mt-1" style="white-space:pre-line">' . $h($n['content']) . '</div>';
            }
            $out .= '</div>';
        }
        return $out . '</div></div>';
    }
}
