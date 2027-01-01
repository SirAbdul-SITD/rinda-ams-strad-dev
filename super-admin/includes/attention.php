<?php
/**
 * Things the school should look at, shown on the Administration dashboard and
 * in the bell on every super-admin page. Each check is cheap and fails quietly
 * (a missing table just means that check is skipped). Results are cached in
 * the session for a minute so the bell doesn't query on every click.
 *
 * Each item: ['level' => 'danger'|'warning'|'info', 'icon' => feather name,
 *             'text' => sentence, 'href' => path from super-admin/, 'count' => int]
 */

require_once __DIR__ . '/../../includes/notices.php';
require_once __DIR__ . '/../../includes/next-term.php';
require_once __DIR__ . '/../../includes/setup-guide.php';

if (!function_exists('attention_items')) {
    function attention_items(PDO $pdo, bool $fresh = false): array
    {
        $cache = $_SESSION['attention_cache'] ?? null;
        if (!$fresh && is_array($cache) && ($cache['at'] ?? 0) > time() - 60) {
            return bursar_attention($pdo, $cache['items']);
        }
        $items = [];
        $one = static function (string $sql, array $args = []) use ($pdo) {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchColumn();
            } catch (Throwable $e) {
                return null;
            }
        };

        $n = (int) $one("SELECT COUNT(*) FROM applications WHERE status = 'Submitted'");
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'file-plus', 'count' => $n, 'href' => 'academics/applications.php?status=Submitted',
                'text' => "$n admission application" . ($n === 1 ? ' is' : 's are') . ' waiting for review'];
        }

        $n = (int) $one("SELECT COUNT(*) FROM fee_payment_slips WHERE status = 'waiting'");
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'credit-card', 'count' => $n, 'href' => 'administration/payment-slips.php',
                'text' => "$n payment slip" . ($n === 1 ? '' : 's') . ' from parents waiting for you'];
        }

        $n = (int) $one("SELECT COUNT(*) FROM parent_child_requests r INNER JOIN parents p ON p.id = r.parent_id AND COALESCE(p.status, 1) = 1 WHERE r.status = 'waiting'");
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'user-plus', 'count' => $n, 'href' => 'academics/parent-requests.php',
                'text' => "$n parent" . ($n === 1 ? ' asks' : 's ask') . ' to link a child'];
        }

        $n = (int) $one("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress') AND last_reply_by = 'requester'");
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'life-buoy', 'count' => $n, 'href' => 'messages/support-tickets.php?status=waiting',
                'text' => "$n help request" . ($n === 1 ? '' : 's') . ' from parents or staff awaiting a reply'];
        }

        $n = (int) $one("SELECT COUNT(*) FROM leave_applications la JOIN staffs s ON s.id = la.staff_id WHERE LOWER(la.status) = 'pending'");
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'clock', 'count' => $n, 'href' => 'hr/pending-leave.php',
                'text' => "$n staff leave request" . ($n === 1 ? ' is' : 's are') . ' waiting for a decision'];
        }

        // With a librarian chosen, the request goes to them; the office still sees that something waits.
        require_once __DIR__ . '/../../includes/student-portal.php';
        $n = sp_feature($pdo, 'library') && sp_list($pdo, 'sp_librarians') ? (int) $one("SELECT COUNT(*) FROM library_loans WHERE status = 'asked'") : 0;
        if ($n > 0) {
            $items[] = ['level' => 'warning', 'icon' => 'book', 'count' => $n, 'href' => 'lms/library.php?view=asked',
                'text' => "$n library request" . ($n === 1 ? ' is' : 's are') . ' waiting for an answer'];
        }

        $n = (int) $one("SELECT COUNT(*) FROM activity_log WHERE action = 'Sign-in failed' AND created_at > NOW() - INTERVAL 1 DAY");
        if ($n >= 5 && !demo_active()) { // demo visitors cannot open the activity log
            $items[] = ['level' => 'danger', 'icon' => 'alert-triangle', 'count' => $n, 'href' => 'settings/activity-log.php?kind=failed24',
                'text' => "$n failed sign-in attempts in the last 24 hours"];
        }

        // A new school first needs its set-up; a backup, term dates and timetables come later (they are steps of the guide).
        if ($new = setup_guide_on($pdo)) {
            $items[] = ['level' => 'info', 'icon' => 'check-square', 'count' => 1, 'href' => 'settings/setup-guide.php', 'text' => 'Set up your school, step by step'];
        }

        try {
            if ($ends = next_term_attention($pdo)) {
                $items[] = $ends;
            }
        } catch (Throwable $e) {
            // no term dates table yet
        }

        // Only once the activity log exists, so a fresh install isn't nagged before it can record anything.
        // Backup is a main-super-admin-only page, so only that account is reminded.
        if (!($new && !setup_has($pdo, 'students')) && !empty($GLOBALS['is_owner']) && $one('SELECT COUNT(*) FROM activity_log') !== null) {
            $last = $one("SELECT MAX(created_at) FROM activity_log WHERE action = 'Backup downloaded'");
            $days = $last ? (int) floor((time() - strtotime((string) $last)) / 86400) : null;
            if ($days === null || $days >= 7) {
                $items[] = ['level' => $days === null || $days >= 30 ? 'danger' : 'warning', 'icon' => 'database', 'count' => 1,
                    'href' => 'settings/backup.php',
                    'text' => $days === null ? 'No database backup has been downloaded yet' : "Last database backup was $days days ago"];
            }
        }

        $n = (int) $one('SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.id IS NULL');
        if ($n > 0) {
            $items[] = ['level' => 'info', 'icon' => 'users', 'count' => $n, 'href' => 'academics/class_management.php?no_class=1',
                'text' => "$n active student" . ($n === 1 ? ' has' : 's have') . ' no class'];
        }

        $termSet = $one('SELECT COUNT(*) FROM academic_terms t JOIN general_settings g ON g.curr_session = t.session AND g.term_id = t.term_id');
        if (!$new && $termSet !== null && (int) $termSet === 0) {
            $items[] = ['level' => 'info', 'icon' => 'calendar', 'count' => 1, 'href' => 'settings/index.php',
                'text' => "The current term's start and end dates are not set"];
        }

        $periods = $one('SELECT COUNT(*) FROM timetable_periods');
        if (!$new && $periods !== null && (int) $periods === 0) {
            $items[] = ['level' => 'info', 'icon' => 'clock', 'count' => 1, 'href' => 'academics/timetable.php?view=periods',
                'text' => 'Class timetables have not been set up'];
        }

        $items = bursar_attention($pdo, $items);
        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($items, fn($a, $b) => $order[$a['level']] <=> $order[$b['level']]);
        $_SESSION['attention_cache'] = ['at' => time(), 'items' => $items];
        return $items;
    }

    /** Number shown on the bell: everything except "info" setup hints. */
    function attention_badge(array $items): int
    {
        return count(array_filter($items, fn($i) => $i['level'] !== 'info'));
    }

    /** Prefix from the current page back to super-admin/ ('' or '../'). */
    function attention_prefix(): string
    {
        $dir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
        $modules = ['academics', 'assessments', 'administration', 'hr', 'lms', 'messages', 'shop', 'profile', 'settings'];
        return in_array($dir, $modules, true) ? '../' : '';
    }

    /** Red dot on the bell when something needs attention. */
    function attention_dot_html($pdo): string
    {
        $n = $pdo instanceof PDO ? attention_badge(attention_items($pdo)) + count(notice_unread($pdo, 'super-admin', (int) ($GLOBALS['user_id'] ?? 0))) : 0;
        return $n > 0
            ? '<span class="dot dot-md bg-danger" title="' . $n . ' item' . ($n === 1 ? '' : 's') . ' need attention"></span>'
            : '';
    }

    /** The lines of what needs attention: in the bell and on the notifications page. */
    function attention_rows($pdo): string
    {
        $pre = attention_prefix();
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $colour = ['danger' => 'text-danger', 'warning' => 'text-warning', 'info' => 'text-primary'];
        $rows = '';
        foreach ($pdo instanceof PDO ? attention_items($pdo) : [] as $i) {
            $rows .= '<a class="list-group-item list-group-item-action bg-transparent" href="' . $h($pre . $i['href']) . '">'
                . '<div class="row align-items-center"><div class="col-auto"><span class="fe fe-' . $h($i['icon']) . ' fe-20 '
                . ($colour[$i['level']] ?? 'text-muted') . '"></span></div>'
                . '<div class="col pl-0"><small>' . $h($i['text']) . '</small></div></div></a>';
        }
        return $rows;
    }

    /** The notifications modal the bell opens. */
    function attention_modal_html($pdo): string
    {
        // the menu already prints it on every page; older pages ask for it once more
        static $printed = false;
        if ($printed) {
            return '';
        }
        $printed = true;
        $pre = attention_prefix();
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $rows = notice_bell_rows($pdo, 'super-admin', (int) ($GLOBALS['user_id'] ?? 0)) . attention_rows($pdo);
        if ($rows === '') {
            $rows = '<div class="list-group-item bg-transparent"><div class="row align-items-center"><div class="col text-center">'
                . '<small><strong>You\'re all up to date</strong></small>'
                . '<div class="my-0 text-muted small">Nothing needs your attention right now</div></div></div></div>';
        }
        return '<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="notifModalLabel" aria-hidden="true">'
            . '<div class="modal-dialog modal-sm" role="document"><div class="modal-content">'
            . '<div class="modal-header"><h5 class="modal-title" id="notifModalLabel">Needs attention</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
            . '<div class="modal-body"><div class="list-group list-group-flush my-n3">' . $rows . '</div></div>'
            . '<div class="modal-footer"><a class="btn btn-secondary btn-block" href="' . $h($pre . 'administration/index.php') . '">Open dashboard</a><a class="btn btn-link btn-block" href="' . $h($pre . notice_page('super-admin')) . '">All notifications</a></div>'
            . '</div></div></div>';
    }
}
