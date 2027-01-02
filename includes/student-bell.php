<?php
/**
 * What is new for the signed-in student: the numbers on the menu, the bell and its panel.
 * Read once for each page. Each part fails quietly, so a missing table only leaves that part out.
 */
require_once __DIR__ . '/student-portal.php';
require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/notices.php';

if (!function_exists('student_news')) {
    /** ['online' => online classes on now or soon, 'homework' => rows to hand in, 'tests' => rows open now, 'messages' => [unread rows], 'items' => list for the bell] */
    function student_news(PDO $pdo, int $id): array
    {
        static $kept = [];
        if (isset($kept[$id])) {
            return $kept[$id];
        }
        $try = static function (callable $f): array {
            try {
                return $f();
            } catch (Throwable $e) {
                error_log('student_news: ' . $e->getMessage());
                return [];
            }
        };
        $me = $GLOBALS['student'] ?? sp_student($pdo, $id);
        $out = ['online' => [], 'homework' => [], 'tests' => [], 'messages' => [], 'items' => []];
        if (!$me) {
            return $out;
        }
        $today = date('Y-m-d');
        $out['homework'] = $try(static function () use ($pdo, $me, $today) {
            require_once __DIR__ . '/assignments.php';
            asg_ensure($pdo);
            $due = array_filter(asg_for_student($pdo, $me), static fn($a) => $a['due_date'] && !$a['sub_id'] && $a['my_score'] === null
                && !in_array($a['my_status'], ['done', 'late', 'excused'], true));
            usort($due, static fn($x, $y) => [$x['due_date'] < $today, $x['due_date']] <=> [$y['due_date'] < $today, $y['due_date']]); // late ones last
            return $due;
        });
        if (sp_feature($pdo, 'tests')) {
            $out['tests'] = $try(static function () use ($pdo, $me, $id) {
                $st = $pdo->prepare("SELECT t.id, t.title, t.minutes, t.closes_at, s.subject FROM cbt_tests t LEFT JOIN subjects s ON s.id = t.subject_id
                      WHERE t.status = 'open' AND t.kind = 'test' AND t.class_id IN (?, ?) AND (t.opens_at IS NULL OR t.opens_at <= ?) AND (t.closes_at IS NULL OR t.closes_at > ?)
                        AND NOT EXISTS (SELECT 1 FROM cbt_attempts a WHERE a.test_id = t.id AND a.student_id = ? AND a.submitted_at IS NOT NULL AND a.again = 0 AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number AND b.submitted_at IS NULL))
                      ORDER BY t.closes_at IS NULL, t.closes_at, t.id");
                $st->execute([(int) $me['class_id'], (int) ($me['2ndClass_id'] ?: $me['class_id']), time(), time(), $id]);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            });
        }
        if (sp_feature($pdo, 'messages')) {
            $out['messages'] = $try(static function () use ($pdo, $id) {
                $st = $pdo->prepare('SELECT id, staff_id, sender_name, body, created_at FROM student_messages WHERE student_id = ? AND from_student = 0 AND read_at IS NULL ORDER BY id DESC LIMIT 100');
                $st->execute([$id]);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            });
        }
        $out['online'] = $try(static fn() => oc_soon($pdo, $me));
        $out['items'] = oc_bell_lines($out['online']);
        foreach (array_slice($out['tests'], 0, 4) as $t) {
            $out['items'][] = ['edit-3', 'warning', 'Test: ' . $t['title'], trim($t['subject'] . ' · ' . (int) $t['minutes'] . ' minutes' . ($t['closes_at'] ? ' · closes ' . date('D j M, g:ia', (int) $t['closes_at']) : ''), ' ·'), 'tests.php'];
        }
        foreach (array_slice($out['homework'], 0, 5) as $a) {
            $out['items'][] = ['clipboard', $a['due_date'] <= date('Y-m-d', strtotime('+1 day')) ? 'danger' : 'info', $a['title'], $a['subject'] . ' · ' . asg_due($a['due_date'])[0], 'homework.php#hw' . (int) $a['id']];
        }
        foreach (array_slice($out['messages'], 0, 5) as $m) {
            $text = trim(preg_replace('/\s+/', ' ', (string) $m['body']));
            $out['items'][] = ['mail', 'info', $m['sender_name'] ?: 'Your teacher', mb_strlen($text) > 80 ? mb_substr($text, 0, 79) . '…' : $text, 'messages.php?teacher=' . (int) $m['staff_id']];
        }
        array_push($out['items'], ...$try(static function () use ($pdo, $me) {
            require_once __DIR__ . '/school-life.php';
            return life_news($pdo, $me);
        }));
        return $kept[$id] = $out;
    }

    /** Announcements in the class pages that the student has not seen (classroom style). */
    function student_new_posts(PDO $pdo, int $id): int
    {
        try {
            require_once __DIR__ . '/classroom.php';
            $me = cr_ready($pdo) ? ($GLOBALS['student'] ?? sp_student($pdo, $id)) : null;
            return $me ? cr_unseen_posts($pdo, $me) : 0;
        } catch (Throwable $e) {
            error_log('student_new_posts: ' . $e->getMessage());
            return 0;
        }
    }

    /** Numbers for the menu badges. */
    function student_counts(PDO $pdo, int $id): array
    {
        $n = student_news($pdo, $id);
        return ['classes' => count($n['tests']) + student_new_posts($pdo, $id), 'online' => count($n['online']), 'homework' => count($n['homework']), 'tests' => count($n['tests']), 'messages' => count($n['messages'])];
    }

    function student_bell_dot(PDO $pdo, int $id): string
    {
        return student_news($pdo, $id)['items'] || notice_unread($pdo, 'student', $id) ? '<span class="dot dot-md bg-danger"></span>' : '';
    }

    /** The lines of what waits for the student: in the bell and on the notifications page. */
    function student_bell_rows(PDO $pdo, int $id): string
    {
        $p = ui_here()['prefix'];
        $list = '';
        foreach (student_news($pdo, $id)['items'] as [$icon, $tone, $title, $text, $href]) {
            $list .= '<a class="list-group-item list-group-item-action bg-transparent" href="' . sp_h($p . 'dashboard/' . $href) . '"><div class="row align-items-center">'
                . '<div class="col-auto"><span class="fe fe-' . $icon . ' fe-20 text-' . ($tone === 'info' ? 'primary' : $tone) . '"></span></div>'
                . '<div class="col pl-0"><small><strong>' . sp_h($title) . '</strong></small><div class="my-0 text-muted small">' . sp_h($text) . '</div></div></div></a>';
        }
        return $list;
    }

    function student_bell_panel(PDO $pdo, int $id): string
    {
        $p = ui_here()['prefix'];
        $list = notice_bell_rows($pdo, 'student', $id) . student_bell_rows($pdo, $id);
        $list = $list ?: '<div class="list-group-item bg-transparent text-center"><span class="fe fe-check-circle fe-24 text-success d-block mb-2"></span>'
            . '<small><strong>You\'re all caught up</strong></small><div class="my-0 text-muted small">No homework, tests or messages waiting</div></div>';
        return '<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="studentNotifLabel" aria-hidden="true">'
            . '<div class="modal-dialog modal-sm" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="studentNotifLabel">Notifications</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
            . '<div class="modal-body"><div class="list-group list-group-flush my-n3">' . $list . '</div></div><div class="modal-footer"><a class="btn btn-secondary btn-block" href="' . sp_h($p . notice_page('student')) . '">All notifications</a></div></div></div></div>';
    }
}
