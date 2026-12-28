<?php
/**
 * The bell on every parent page: unread school messages, help requests the
 * school has answered, fee news (payments, discounts, extra charges, new
 * invoices; cleared when the parent opens that child's invoices), online classes on now or soon, and homework due in the next few days that hasn't been
 * handed in. Each check fails quietly (a missing table just skips it) and the
 * result is cached in the session for a minute.
 *
 * Item: ['level' => 'danger'|'warning'|'info', 'icon' => feather name,
 *        'title' => short line, 'text' => detail, 'href' => page in parent/dashboard/, 'when' => datetime|null]
 */

require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/notices.php';

if (!function_exists('parent_notif_items')) {
    function parent_notif_items(PDO $pdo, int $parentId, bool $fresh = false): array
    {
        if ($parentId <= 0) {
            return [];
        }
        $cache = $_SESSION['parent_notif_cache'] ?? null;
        if (!$fresh && is_array($cache) && ($cache['pid'] ?? 0) === $parentId && ($cache['at'] ?? 0) > time() - 60) {
            return $cache['items'];
        }
        $rows = static function (string $sql, array $args) use ($pdo): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                return [];
            }
        };
        $cut = static fn(string $s, int $n) => mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s;
        $items = [];

        // Unread messages from the school.
        $msgs = $rows('SELECT id, subject, body, sender_name, created_at FROM parent_messages
                        WHERE parent_id = ? AND read_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 6', [$parentId]);
        foreach ($msgs as $m) {
            $from = trim((string) $m['sender_name']);
            $body = trim(preg_replace('/\s+/', ' ', strip_tags((string) $m['body'])));
            $items[] = ['level' => 'warning', 'icon' => 'mail', 'href' => 'messages.php?id=' . (int) $m['id'], 'when' => $m['created_at'],
                'title' => $cut(trim((string) $m['subject']) ?: 'Message from the school', 70),
                'text' => ($from !== '' ? $from . ': ' : '') . $cut($body, 90)];
        }
        $feeMore = $rows('SELECT COUNT(*) AS n FROM parent_fee_notices WHERE parent_id = ? AND read_at IS NULL', [$parentId]);
        $feeUnread = (int) ($feeMore[0]['n'] ?? 0);
        $more = $rows('SELECT COUNT(*) AS n FROM parent_messages WHERE parent_id = ? AND read_at IS NULL', [$parentId]);
        $unread = (int) ($more[0]['n'] ?? 0);

        // Help requests the school has replied to.
        foreach ($rows("SELECT id, subject, updated_at FROM support_tickets
                         WHERE requester_type = 'parent' AND requester_id = ? AND last_reply_by = 'school'
                           AND (status IN ('open','in_progress') OR (status IN ('resolved','closed') AND updated_at > NOW() - INTERVAL 7 DAY))
                         ORDER BY updated_at DESC LIMIT 5", [$parentId]) as $t) {
            if (($_SESSION['parent_seen_tickets'][(int) $t['id']] ?? '') === (string) $t['updated_at']) {
                continue;
            }
            $items[] = ['level' => 'warning', 'icon' => 'life-buoy', 'href' => 'support.php?id=' . (int) $t['id'], 'when' => $t['updated_at'],
                'title' => 'The school replied to your help request', 'text' => $cut((string) $t['subject'], 90)];
        }

        // Fee news: payment received or cancelled, discount, extra charge, status, new invoice.
        $feeIcon = ['payment' => 'check-circle', 'void' => 'alert-triangle', 'discount' => 'percent', 'charge' => 'plus-circle',
            'status' => 'file-text', 'invoice' => 'file-plus', 'reminder' => 'clock', 'order' => 'shopping-bag',
            'breakfast' => 'coffee', 'lunch' => 'coffee', 'shuttle' => 'truck', 'iep' => 'book', 'shadow' => 'users'];
        foreach ($rows('SELECT id, kind, title, body, created_at FROM parent_fee_notices
                         WHERE parent_id = ? AND read_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 8', [$parentId]) as $f) {
            $items[] = ['level' => in_array($f['kind'], ['void', 'charge'], true) ? 'danger' : 'info',
                'icon' => $feeIcon[$f['kind']] ?? 'credit-card', 'href' => 'invoice.php?notice=' . (int) $f['id'], 'when' => $f['created_at'],
                'title' => $cut((string) $f['title'], 70), 'text' => $cut((string) $f['body'], 120)];
        }

        // Homework due today to 3 days ahead, not yet handed in or marked.
        $hw = $rows("SELECT a.id, a.title, a.due_date, s.id AS sid, s.firstName, sb.subject
                       FROM parent_student ps JOIN students s ON s.id = ps.student_id
                       JOIN assignments a ON a.class_id IN (s.class_id, s.`2ndClass_id`)
                       LEFT JOIN subjects sb ON sb.id = a.subject_id
                       LEFT JOIN assignment_submissions u ON u.assignment_id = a.id AND u.student_id = s.id
                       LEFT JOIN assignment_scores x ON x.assignment_id = a.id AND x.student_id = s.id
                      WHERE ps.parent_id = ? AND ps.status = 1 AND s.status = 1
                        AND a.due_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 3 DAY
                        AND u.id IS NULL AND x.status IS NULL
                      ORDER BY a.due_date, a.id LIMIT 6", [$parentId]);
        foreach ($hw as $a) {
            $days = (int) floor((strtotime((string) $a['due_date']) - strtotime(date('Y-m-d'))) / 86400);
            $due = $days <= 0 ? 'due today' : ($days === 1 ? 'due tomorrow' : 'due ' . date('D j M', strtotime((string) $a['due_date'])));
            $items[] = ['level' => $days <= 0 ? 'danger' : 'info', 'icon' => 'book-open', 'when' => null,
                'href' => 'assignments.php#hw-' . (int) $a['id'] . '-' . (int) $a['sid'],
                'title' => $cut(trim($a['firstName'] . ': ' . $a['title']), 70),
                'text' => trim(($a['subject'] ? $a['subject'] . ' homework ' : 'Homework ') . $due)];
        }

        try {
            array_push($items, ...oc_bell_parent($pdo, $parentId)); // online classes on now or starting soon
        } catch (Throwable $e) {
            error_log('parent bell, online classes: ' . $e->getMessage());
        }

        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($items, fn($a, $b) => [$order[$a['level']], -strtotime((string) ($a['when'] ?? '1970-01-01'))]
            <=> [$order[$b['level']], -strtotime((string) ($b['when'] ?? '1970-01-01'))]);
        $result = ['items' => $items, 'unread' => $unread, 'fee_unread' => $feeUnread];
        $_SESSION['parent_notif_cache'] = ['at' => time(), 'pid' => $parentId, 'items' => $result];
        return $result;
    }

    /** Red dot (with a count) inside the bell link. */
    function parent_notif_dot_html($pdo, $parentId): string
    {
        $n = $pdo instanceof PDO ? count(parent_notif_items($pdo, (int) $parentId)['items']) + count(notice_unread($pdo, 'parent', (int) $parentId)) : 0;
        if ($n <= 0) {
            return '';
        }
        return '<span class="dot dot-md bg-danger" title="' . $n . ' new notification' . ($n === 1 ? '' : 's') . '"></span>';
    }

    /** The notifications modal the bell opens. Printed once per page. */
    function parent_notif_modal_html($pdo, $parentId): string
    {
        static $printed = false;
        if ($printed) {
            return '';
        }
        $printed = true;
        $data = $pdo instanceof PDO ? parent_notif_items($pdo, (int) $parentId) : ['items' => [], 'unread' => 0];
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $colour = ['danger' => 'text-danger', 'warning' => 'text-warning', 'info' => 'text-primary'];
        $list = notice_bell_rows($pdo, 'parent', (int) $parentId);
        foreach ($data['items'] as $i) {
            $when = $i['when'] ? '<small class="text-muted d-block">' . $h(date('j M, g:ia', strtotime((string) $i['when']))) . '</small>' : '';
            $list .= '<a class="list-group-item list-group-item-action bg-transparent" href="' . $h($i['href']) . '">'
                . '<div class="row align-items-center"><div class="col-auto"><span class="fe fe-' . $h($i['icon']) . ' fe-20 '
                . ($colour[$i['level']] ?? 'text-muted') . '"></span></div>'
                . '<div class="col pl-0"><small><strong>' . $h($i['title']) . '</strong></small>'
                . '<div class="my-0 text-muted small">' . $h($i['text']) . '</div>' . $when . '</div></div></a>';
        }
        $extra = $data['unread'] - count(array_filter($data['items'], fn($i) => $i['icon'] === 'mail'));
        if ($extra > 0) {
            $list .= '<a class="list-group-item list-group-item-action bg-transparent text-center" href="messages.php"><small>'
                . $extra . ' more unread message' . ($extra === 1 ? '' : 's') . '</small></a>';
        }
        $feeExtra = ($data['fee_unread'] ?? 0) - count(array_filter($data['items'], fn($i) => strpos($i['href'], 'invoice.php?notice=') === 0));
        if ($feeExtra > 0) {
            $list .= '<a class="list-group-item list-group-item-action bg-transparent text-center" href="invoices.php"><small>'
                . $feeExtra . ' more fee update' . ($feeExtra === 1 ? '' : 's') . '</small></a>';
        }
        if ($list === '') {
            $list = '<div class="list-group-item bg-transparent"><div class="row align-items-center"><div class="col text-center">'
                . '<span class="fe fe-check-circle fe-24 text-success d-block mb-2"></span>'
                . '<small><strong>You\'re all caught up</strong></small>'
                . '<div class="my-0 text-muted small">No new messages, fee updates or replies from the school</div></div></div></div>';
        }
        return '<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="parentNotifLabel" aria-hidden="true">'
            . '<div class="modal-dialog modal-sm" role="document"><div class="modal-content">'
            . '<div class="modal-header"><h5 class="modal-title" id="parentNotifLabel">Notifications</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
            . '<div class="modal-body"><div class="list-group list-group-flush my-n3">' . $list . '</div></div>'
            . '<div class="modal-footer"><a class="btn btn-secondary btn-block" href="' . $h(ui_here()['prefix'] . 'dashboard/messages.php') . '">All messages</a><a class="btn btn-link btn-block" href="' . $h(ui_here()['prefix'] . notice_page('parent')) . '">All notifications</a></div>'
            . '</div></div></div>';
    }
}
