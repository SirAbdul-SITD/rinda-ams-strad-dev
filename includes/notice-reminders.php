<?php
/**
 * Notices that no click sets off: an online class about to start, voting that opens or ends by its own time,
 * and once a day books and homework due tomorrow, late books and tomorrow's events.
 *
 * notice_tick() runs from cron/send-scheduled-messages.php. Without a cron job it also runs after somebody's page
 * was sent, at most every four minutes for the whole school. Nothing is told twice (notice_once()).
 */
require_once __DIR__ . '/notices.php';

if (!function_exists('notice_tick')) {
    /** Is it this request's turn? One quick look for each page; the first one after four minutes wins. */
    function notice_tick_turn(PDO $pdo): bool
    {
        $now = time();
        $last = $pdo->query("SELECT value FROM app_settings WHERE name = 'notices_tick'")->fetchColumn();
        if ($last === false) {
            return $pdo->prepare("INSERT IGNORE INTO app_settings (name, value) VALUES ('notices_tick', ?)")->execute([(string) $now]);
        }
        if ((int) $last > $now - 240 && (int) $last <= $now) {
            return false;
        }
        $st = $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'notices_tick' AND value = ?");
        $st->execute([(string) $now, (string) $last]);
        return $st->rowCount() === 1;
    }

    function notice_tick_after_page(PDO $pdo): void
    {
        try {
            if ($pdo->inTransaction() || !notice_tick_turn($pdo)) {
                return;
            }
        } catch (Throwable $e) {
            return; // the settings table comes with the database update
        }
        register_shutdown_function(static function () use ($pdo): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                @litespeed_finish_request();
            }
            @ignore_user_abort(true);
            notice_tick($pdo);
        });
    }

    function notice_tick(PDO $pdo): void
    {
        require_once __DIR__ . '/online-classes.php';
        require_once __DIR__ . '/school-life.php';
        try { // the cron job and a page view at the same moment: only one of them
            if ((string) $pdo->query("SELECT GET_LOCK(LEFT(CONCAT('notices_', DATABASE()), 64), 0)")->fetchColumn() === '0') {
                return;
            }
        } catch (Throwable $e) {
            // no locks on this server: go on
        }
        $jobs = ['notice_tick_online'];
        $hour = (int) date('G');
        $day = $hour >= 7 && $hour < 21; // no phone rings at night
        if ($day) {
            $jobs[] = 'notice_tick_votes';
        }
        if ($day && notice_once($pdo, 'daily', date('Y-m-d'))) {
            array_push($jobs, 'notice_tick_books', 'notice_tick_homework', 'notice_tick_events');
        }
        foreach ($jobs as $job) {
            try {
                $job($pdo);
            } catch (Throwable $e) {
                error_log($job . ': ' . $e->getMessage()); // e.g. a part this school has no tables for
            }
        }
        try {
            $pdo->query("SELECT RELEASE_LOCK(LEFT(CONCAT('notices_', DATABASE()), 64))")->fetchColumn();
        } catch (Throwable $e) {
            // it goes with the connection
        }
    }

    function notice_tick_online(PDO $pdo): void
    {
        if (!oc_ready($pdo)) {
            return;
        }
        foreach (oc_select($pdo, "o.status = 'on' AND o.starts_at > ? AND o.starts_at <= ?", [time(), time() + 600]) as $r) {
            if (!notice_once($pdo, 'online_class_soon', $r['id'] . '-' . $r['starts_at'])) {
                continue;
            }
            $c = (int) $r['class_id'];
            $text = ($r['subject'] ?: 'Online class') . ', ' . $r['class'] . ': starts at ' . date('g:ia', (int) $r['starts_at']) . '. You can join now.';
            $kids = array_map('intval', array_column(oc_rows($pdo, 'SELECT id FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)', [$c, $c]), 'id'));
            $tag = 'online-class-' . (int) $r['id'];
            sp_push($pdo, $c, 'Online class soon', $text, 'dashboard/online-classes.php', 'online_class_soon', $tag);
            notice($pdo, 'online_class_soon', 'parent', notice_parents($pdo, $kids), 'Online class soon', $text, 'dashboard/online-classes.php', $tag);
            if ($r['teacher_id']) {
                $mine = ($r['subject'] ?: 'Online class') . ', ' . $r['class'] . ': starts at ' . date('g:ia', (int) $r['starts_at']) . '.';
                $page = ['staffs' => 'academics/online-classes.php', 'admin' => 'academics/online-classes.php'];
                notice($pdo, 'online_class_soon', 'staff', [(int) $r['teacher_id']], 'Your online class is soon', $mine, $page, $tag);
                notice_keep($pdo, 'staff', [(int) $r['teacher_id']], 'online_class_soon', $tag, 'Your online class is soon', $mine, (string) json_encode($page, JSON_UNESCAPED_SLASHES)); // the staff bell has no list of online classes
            }
        }
    }

    function notice_tick_votes(PDO $pdo): void
    {
        if (!sp_feature($pdo, 'elections')) {
            return;
        }
        $now = time();
        $st = $pdo->prepare("SELECT id, title, classes, opens_at, closes_at FROM elections WHERE status = 'open' AND opens_at <= ? AND opens_at > ? AND closes_at > ?");
        $st->execute([$now, $now - 86400, $now]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
            if (notice_once($pdo, 'vote_open', $e['id'] . '-' . $e['opens_at'])) {
                // By their own class, as the vote itself does, and not those who voted already.
                $in = array_map('intval', array_intersect(life_classes($e['classes']) ?? sp_classes($pdo), sp_classes($pdo))) ?: [0];
                $ids = $pdo->query('SELECT s.id FROM students s JOIN student_accounts a ON a.student_id = s.id AND a.blocked = 0 WHERE s.status = 1 AND s.class_id IN (' . implode(',', $in) . ')
                    AND NOT EXISTS (SELECT 1 FROM election_voters v WHERE v.election_id = ' . (int) $e['id'] . ' AND v.student_id = s.id)')->fetchAll(PDO::FETCH_COLUMN);
                sp_push($pdo, $ids, 'Voting is open', $e['title'] . ': vote before ' . life_when((int) $e['closes_at']) . '.', 'dashboard/elections.php?vote=' . (int) $e['id'], 'vote_open', 'e' . (int) $e['id']);
            }
        }
        $st = $pdo->prepare("SELECT id, title, closes_at FROM elections WHERE status = 'open' AND closes_at <= ? AND closes_at > ?");
        $st->execute([$now, $now - 172800]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
            if (notice_once($pdo, 'vote_over', $e['id'] . '-' . $e['closes_at'])) {
                $page = 'academics/elections.php?election=' . (int) $e['id'];
                notice_owners($pdo, 'vote_over', 'Voting is over', $e['title'] . ': look at the counts and publish the results.', $page, 'vote' . (int) $e['id']);
                notice($pdo, 'vote_over', 'staff', notice_admins($pdo), 'Voting is over', $e['title'] . ': look at the counts and publish the results.', ['admin' => $page], 'vote' . (int) $e['id']);
            }
        }
    }

    /** Due tomorrow, and late: the day after and then once a week. Parents hear about late books. */
    function notice_tick_books(PDO $pdo): void
    {
        if (!sp_feature($pdo, 'library')) {
            return;
        }
        $today = new DateTimeImmutable('today');
        $st = $pdo->prepare("SELECT l.student_id, l.due_on, b.title, s.firstName FROM library_loans l JOIN library_books b ON b.id = l.book_id JOIN students s ON s.id = l.student_id AND s.status = 1
            WHERE l.status = 'out' AND l.due_on <= ? ORDER BY l.due_on");
        $st->execute([$today->modify('+1 day')->format('Y-m-d')]);
        $soon = $late = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $days = (int) $today->diff(new DateTimeImmutable($l['due_on']))->format('%r%a');
            if ($days === 1) {
                $soon[(int) $l['student_id']][] = $l;
            } elseif ($days < 0 && (-$days) % 7 === 1) {
                $late[(int) $l['student_id']][] = $l;
            }
        }
        $what = static fn(array $books): string => count($books) === 1 ? $books[0]['title'] : count($books) . ' books';
        foreach ($soon as $id => $books) {
            sp_push($pdo, [$id], 'Library book due tomorrow', 'Bring back ' . $what($books) . '.', 'dashboard/library.php', 'library_due', 'soon');
        }
        foreach ($late as $id => $books) {
            sp_push($pdo, [$id], 'Library book is late', 'Please bring back ' . $what($books) . '.', 'dashboard/library.php', 'library_due', 'late');
            $body = [$books[0]['firstName'] . ' still has ' . $what($books) . ' from the school library. Please send ' . (count($books) === 1 ? 'it' : 'them') . ' back.', 'A library book has not come back to school. Open the app to see it.'];
            notice($pdo, 'library_late', 'parent', notice_parents($pdo, [$id]), 'Library book is late', $body, 'dashboard/students.php', 'kid' . $id);
        }
    }

    function notice_tick_homework(PDO $pdo): void
    {
        // The parents' bell lists homework by itself from 3 days before (parent-notify.php).
        $pdo->prepare("DELETE n FROM app_notices n JOIN assignments a ON n.ref = CONCAT('hw', a.id) WHERE n.kind = 'homework_parent' AND n.title = 'New homework' AND n.read_at IS NULL AND a.due_date <= ?")
            ->execute([date('Y-m-d', strtotime('+3 days'))]);
        if (!sp_ready($pdo)) {
            return;
        }
        $st = $pdo->prepare("SELECT a.id, a.title, s.id AS student FROM assignments a JOIN students s ON s.status = 1 AND a.class_id IN (s.class_id, s.`2ndClass_id`)
            LEFT JOIN assignment_submissions u ON u.assignment_id = a.id AND u.student_id = s.id LEFT JOIN assignment_scores x ON x.assignment_id = a.id AND x.student_id = s.id
            WHERE a.due_date = ? AND u.id IS NULL AND x.id IS NULL");
        $st->execute([date('Y-m-d', strtotime('+1 day'))]);
        $of = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $of[(int) $r['student']][] = $r;
        }
        $open = [];
        foreach (sp_classes($pdo) as $c) {
            $open = array_merge($open, sp_class_students($pdo, $c));
        }
        $same = []; // one notice for everybody with the same homework
        foreach (array_intersect_key($of, array_flip($open)) as $student => $list) {
            $same[implode(',', array_column($list, 'id'))]['who'][] = $student;
            $same[implode(',', array_column($list, 'id'))]['list'] = $list;
        }
        foreach ($same as ['who' => $who, 'list' => $list]) {
            sp_push($pdo, $who, 'Homework due tomorrow', count($list) === 1 ? $list[0]['title'] : count($list) . ' pieces of homework are due tomorrow.', 'dashboard/homework.php', 'homework_due', 'day');
        }
    }

    /** Tomorrow's events of the school calendar, for the people they are meant for. */
    function notice_tick_events(PDO $pdo): void
    {
        $st = $pdo->prepare('SELECT c.title, c.start_time, c.all_day, c.event_type, n.students, n.staffs, n.parents FROM academic_calendar c JOIN notices n ON n.event_id = c.id
            WHERE c.start_date = ? ORDER BY c.start_time');
        $st->execute([date('Y-m-d', strtotime('+1 day'))]);
        $for = ['students' => [], 'staffs' => [], 'parents' => []];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
            $line = $e['title'] . (!$e['all_day'] && $e['start_time'] ? ', ' . date('g:ia', strtotime($e['start_time'])) : '');
            foreach ($for as $k => $_) {
                if ((int) $e[$k] === 1) {
                    $for[$k][] = $line;
                }
            }
        }
        $day = date('D j M', strtotime('+1 day')) . ': '; // not "tomorrow": it may be read later
        if ($for['staffs']) {
            notice($pdo, 'school_event_soon', 'staff', $pdo->query('SELECT id FROM staffs WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN), 'Coming up at school', $day . implode('. ', $for['staffs']), ['staffs' => 'academics/index.php', 'admin' => 'academics/index.php'], 'day');
        }
        if ($for['parents']) {
            notice($pdo, 'school_event_soon', 'parent', $pdo->query('SELECT DISTINCT p.parent_id FROM parent_student p JOIN students s ON s.id = p.student_id AND s.status = 1 WHERE p.status = 1')->fetchAll(PDO::FETCH_COLUMN),
                'Coming up at school', $day . implode('. ', $for['parents']), 'dashboard/timeline.php', 'day');
        }
        if ($for['students'] && sp_ready($pdo)) {
            $ids = [];
            foreach (sp_classes($pdo) as $c) {
                $ids = array_merge($ids, sp_class_students($pdo, $c));
            }
            sp_push($pdo, array_values(array_unique($ids)), 'Coming up at school', $day . implode('. ', $for['students']), 'dashboard/events.php', 'school_event_soon', 'day');
        }
    }
}
