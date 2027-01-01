<?php
/**
 * The bell on every parent page: unread school messages, help requests the
 * school has answered, fee news (payments, discounts, extra charges, new
 * invoices; cleared when the parent opens that child's invoices), online classes on now or soon, and homework due in the next few days that hasn't been
 * handed in. Each check fails quietly (a missing table just skips it) and the
 * result is cached in the session for a minute.
 * Also here: news about one child for all their parents (child_for_notice, child_notice).
 *
 * Item: ['level' => 'danger'|'warning'|'info', 'icon' => feather name,
 *        'title' => short line, 'text' => detail, 'href' => page in parent/dashboard/, 'when' => datetime|null]
 */

require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/notices.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('parent_notif_items')) {
    /** An active child with the parents who may open their pages: name, admission_no, class, second (class), parents (ids). Null: nobody to tell. */
    function child_for_notice(PDO $pdo, int $studentId): ?array
    {
        $st = $pdo->prepare("SELECT TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, TRIM(c.class) AS class, TRIM(c2.class) AS second
            FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id` WHERE s.id = ? AND s.status = 1");
        $st->execute([$studentId]);
        $child = $st->fetch(PDO::FETCH_ASSOC);
        if (!$child) {
            return null;
        }
        $st = $pdo->prepare('SELECT DISTINCT p.id FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
            WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1');
        $st->execute([$studentId]);
        $child['parents'] = $st->fetchAll(PDO::FETCH_COLUMN);
        return $child['parents'] ? $child : null;
    }

    /** Tells a child's parents. In $text and $url {name}, {class}, {second} and {no} are filled in; $phone is read on locked phones, so it names nobody. $only: these parents. */
    function child_notice(PDO $pdo, string $kind, int $studentId, string $title, string $text, string $phone, string $url, string $ref = '', ?array $only = null): void
    {
        try {
            if ($child = child_for_notice($pdo, $studentId)) {
                $put = ['{name}' => $child['name'], '{class}' => (string) $child['class'], '{second}' => (string) $child['second']];
                notice($pdo, $kind, 'parent', $only === null ? $child['parents'] : array_intersect($child['parents'], $only), $title, [strtr($text, $put), $phone],
                    strtr($url, ['{no}' => rawurlencode((string) $child['admission_no'])]), $ref);
            }
        } catch (Throwable $e) {
            error_log('child_notice: ' . $e->getMessage());
        }
    }

    /** A child's two classes, read before they are changed. */
    function child_old_classes(PDO $pdo, int $studentId): ?array
    {
        $st = $pdo->prepare('SELECT class_id, `2ndClass_id` FROM students WHERE id = ?');
        $st->execute([$studentId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** A parent was linked to a child just now. */
    function child_linked_notice(PDO $pdo, int $studentId, int $parentId): void
    {
        child_notice($pdo, 'child_linked', $studentId, 'Your account', '{name} is now on your account.', 'The school added a child to your account.',
            'dashboard/student.php?admission_no={no}', 'child' . $studentId, [$parentId]);
    }

    /** A link was taken away: the child's page no longer opens, so it goes to Help & Support. */
    function child_unlinked_notice(PDO $pdo, int $studentId, int $parentId): void
    {
        try { // what the bell still says about the child
            $no = $pdo->prepare('SELECT admission_no FROM students WHERE id = ?');
            $no->execute([$studentId]);
            $pdo->prepare("DELETE FROM app_notices WHERE who = 'parent' AND user_id = ? AND (url IN (?, ?) OR (kind = 'library_late' AND ref = ?))")
                ->execute([$parentId, 'dashboard/student.php?admission_no=' . rawurlencode((string) $no->fetchColumn()), 'dashboard/attendance.php?child=' . $studentId, 'kid' . $studentId]);
        } catch (Throwable $e) {
            // no notice was ever made here
        }
        try {
            $st = $pdo->prepare('SELECT 1 FROM parents WHERE id = ? AND COALESCE(status, 1) = 1');
            $st->execute([$parentId]);
            if ($st->fetchColumn()) {
                notice($pdo, 'child_linked', 'parent', [$parentId], 'Your account', ['A child was removed from your account. If you did not expect this, ask the school.', 'The school changed your account. Open the app to see it.'],
                    'dashboard/support.php', 'child' . $studentId);
            }
        } catch (Throwable $e) {
            error_log('child_unlinked_notice: ' . $e->getMessage());
        }
    }

    /**
     * Help requests are marked as seen in app_notices: a read line for the school's latest reply,
     * so signing in again does not bring an old answer back.
     */
    function parent_ticket_seen(PDO $pdo, int $parentId, int $ticketId): void
    {
        try {
            $st = $pdo->prepare("SELECT MAX(id) FROM support_ticket_replies WHERE ticket_id = ? AND author_type = 'school'");
            $st->execute([$ticketId]);
            $ref = 't' . $ticketId . '-' . (int) $st->fetchColumn();
            if (substr($ref, -2) === '-0') {
                return; // no answer yet
            }
            $_SESSION['parent_seen_tickets'][$ref] = true;
            unset($_SESSION['parent_notif_cache']);
            table_make($pdo, NOTICE_TABLE);
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO app_notices (who, user_id, kind, ref, title, body, url, created_at, read_at)
                SELECT 'parent', ?, 'help_answer', ?, 'Help request answered', LEFT(subject, 160), ?, ?, ? FROM support_tickets
                WHERE id = ? AND NOT EXISTS (SELECT 1 FROM app_notices n WHERE n.who = 'parent' AND n.user_id = ? AND n.kind = 'help_answer' AND n.ref = ?)")
                ->execute([$parentId, $ref, 'dashboard/support.php?id=' . $ticketId, $now, $now, $ticketId, $parentId, $ref]);
        } catch (Throwable $e) {
            error_log('parent_ticket_seen: ' . $e->getMessage());
        }
    }

    /** The page of a school service, My orders or a child (hostel news) was opened: its lines are read. */
    function parent_notif_here(PDO $pdo, int $parentId): void
    {
        $path = function_exists('ui_here') ? (string) ui_here()['path'] : '';
        $kind = ['dashboard/breakfast.php' => 'breakfast', 'dashboard/lunch.php' => 'lunch', 'dashboard/shuttle.php' => 'shuttle', 'dashboard/iep.php' => 'iep',
            'dashboard/shadow.php' => 'shadow', 'dashboard/orders.php' => 'order'][$path] ?? '';
        if ($kind === '' && !in_array($path, ['dashboard/students.php', 'dashboard/student.php'], true)) {
            return;
        }
        try {
            if ($path === 'dashboard/student.php') {
                $st = $pdo->prepare("UPDATE parent_fee_notices SET read_at = NOW() WHERE parent_id = ? AND kind = 'hostel' AND read_at IS NULL AND student_id = ?");
                require_once __DIR__ . '/student-number.php';
                $st->execute([$parentId, student_id_by_number($pdo, $_GET['admission_no'] ?? '')]);
                if ($st->rowCount()) {
                    unset($_SESSION['parent_notif_cache']);
                }
                return;
            }
            if ($kind === '') {
                // A line about a child who left or was taken off the account leads here instead of to the child's page: it is read too.
                $st = $pdo->prepare("UPDATE app_notices SET read_at = ? WHERE who = 'parent' AND user_id = ? AND read_at IS NULL AND url LIKE 'dashboard/student.php?admission\\_no=%'
                    AND NOT EXISTS (SELECT 1 FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id AND s.status = 1 WHERE ps.parent_id = app_notices.user_id AND ps.status = 1
                        AND app_notices.url = CONCAT('dashboard/student.php?admission_no=', REPLACE(REPLACE(REPLACE(REPLACE(s.admission_no, '%', '%25'), '/', '%2F'), ' ', '%20'), '&', '%26')))");
                $st->execute([date('Y-m-d H:i:s'), $parentId]);
                return;
            }
            $st = $pdo->prepare('UPDATE parent_fee_notices SET read_at = NOW() WHERE parent_id = ? AND kind = ? AND read_at IS NULL');
            $st->execute([$parentId, $kind]);
            if ($st->rowCount()) {
                unset($_SESSION['parent_notif_cache']);
            }
        } catch (Throwable $e) {
            // no fee notices were ever made here
        }
    }

    function parent_notif_items(PDO $pdo, int $parentId, bool $fresh = false): array
    {
        if ($parentId <= 0) {
            return [];
        }
        parent_notif_here($pdo, $parentId);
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
        // Not for a child who left or was taken off the account: that page no longer opens. A shop order belongs to no child.
        $feeShown = 'parent_id = ? AND read_at IS NULL AND (student_id = 0 OR EXISTS (SELECT 1 FROM parent_student ps INNER JOIN students s ON s.id = ps.student_id AND s.status = 1
            WHERE ps.parent_id = parent_fee_notices.parent_id AND ps.student_id = parent_fee_notices.student_id AND ps.status = 1))';
        $feeMore = $rows("SELECT COUNT(*) AS n FROM parent_fee_notices WHERE $feeShown", [$parentId]);
        $feeUnread = (int) ($feeMore[0]['n'] ?? 0);
        $more = $rows('SELECT COUNT(*) AS n FROM parent_messages WHERE parent_id = ? AND read_at IS NULL', [$parentId]);
        $unread = (int) ($more[0]['n'] ?? 0);

        // Help requests the school has replied to. The time is that of the reply itself: a new status or priority is no answer.
        // What was seen is kept as long as app_notices keeps its lines, so older answers are not shown.
        $seen = ($_SESSION['parent_seen_tickets'] ?? [])
            + array_column($rows("SELECT ref FROM app_notices WHERE who = 'parent' AND user_id = ? AND kind = 'help_answer'", [$parentId]), 'ref', 'ref');
        $shown = 0;
        foreach ($rows("SELECT t.id, t.subject, r.id AS reply, r.created_at FROM support_tickets t
                         INNER JOIN support_ticket_replies r ON r.id = (SELECT MAX(x.id) FROM support_ticket_replies x WHERE x.ticket_id = t.id AND x.author_type = 'school')
                         WHERE t.requester_type = 'parent' AND t.requester_id = ? AND t.last_reply_by = 'school'
                           AND r.created_at > NOW() - INTERVAL IF(t.status IN ('open','in_progress'), " . (NOTICE_KEEP_DAYS - 1) . ", 7) DAY
                         ORDER BY r.id DESC LIMIT 50", [$parentId]) as $t) {
            if (isset($seen['t' . $t['id'] . '-' . $t['reply']]) || ++$shown > 5) {
                continue;
            }
            $items[] = ['level' => 'warning', 'icon' => 'life-buoy', 'href' => 'support.php?id=' . (int) $t['id'], 'when' => $t['created_at'],
                'title' => 'The school replied to your help request', 'text' => $cut((string) $t['subject'], 90)];
        }

        // Fee news: payment received or cancelled, discount, extra charge, status, new invoice.
        $feeIcon = ['payment' => 'check-circle', 'void' => 'alert-triangle', 'discount' => 'percent', 'charge' => 'plus-circle',
            'status' => 'file-text', 'invoice' => 'file-plus', 'reminder' => 'clock', 'order' => 'shopping-bag',
            'breakfast' => 'coffee', 'lunch' => 'coffee', 'shuttle' => 'truck', 'iep' => 'book', 'shadow' => 'users', 'hostel' => 'home'];
        foreach ($rows("SELECT id, kind, title, body, created_at FROM parent_fee_notices
                         WHERE $feeShown ORDER BY created_at DESC, id DESC LIMIT 8", [$parentId]) as $f) {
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

    /** The lines of what is new or waiting: in the bell and on the notifications page. */
    function parent_notif_rows($pdo, $parentId): string
    {
        $data = $pdo instanceof PDO ? parent_notif_items($pdo, (int) $parentId) : ['items' => [], 'unread' => 0];
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $colour = ['danger' => 'text-danger', 'warning' => 'text-warning', 'info' => 'text-primary'];
        $list = '';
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
        return $list;
    }

    /** The notifications modal the bell opens. Printed once per page. */
    function parent_notif_modal_html($pdo, $parentId): string
    {
        static $printed = false;
        if ($printed) {
            return '';
        }
        $printed = true;
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $list = notice_bell_rows($pdo, 'parent', (int) $parentId) . parent_notif_rows($pdo, $parentId);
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
