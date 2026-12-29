<?php
/**
 * Which marks are still missing in a term: per class, subject and teacher, who has no mark for which C.A. or exam.
 * Shown on Assessments > Missing marks and in the check of Release Results (marks-missing-ui.php). Marks are only read here;
 * the one thing written is the reminder to a teacher.
 *
 * An assessment is asked for once somebody in the class has a mark for it, or once the last week given to it is over.
 * A box with ABS (the pupil was absent, includes/mark-absent.php) is answered: it is not missing.
 * A pupil without a single mark in a subject that others have marks for is listed apart: not everybody takes every subject.
 */
require_once __DIR__ . '/result-marks.php';
require_once __DIR__ . '/class-list.php';

if (!function_exists('marks_missing')) {
    /** The week of the term it is today (1 = first), or 0 when the term's dates are not known or it has not begun. */
    function marks_missing_week(PDO $pdo, string $session, int $term): int
    {
        try {
            $st = $pdo->prepare('SELECT start_date FROM academic_terms WHERE session = ? AND term_id = ? LIMIT 1');
            $st->execute([$session, $term]);
            $from = strtotime((string) $st->fetchColumn());
        } catch (PDOException $e) {
            return 0; // no calendar yet
        }
        return $from && $from <= time() ? intdiv(strtotime('today') - $from, 7 * 86400) + 1 : 0;
    }

    /**
     * Everything that is missing in a term.
     * $only: subject ids to look at (a teacher's own), null = all. $all: also the assessments nobody has started.
     * @return array{classes: array, pupils: array, teachers: array}
     *  classes: class id => ['class', 'waits' => [names not started], 'total' => number of subjects,
     *           'subjects' => [subject id => ['subject', 'class_id', 'class', 'teachers' => [ids], 'stand_in' => bool, 'empty' => bool,
     *                          'boxes' => [assessment id => ['name', 'max', 'pupils' => [ids], 'everyone' => bool]], 'none' => [pupil ids]]]]
     *  pupils: id => name; teachers: id => name (active staff only)
     */
    function marks_missing(PDO $pdo, string $session, int $term, ?array $only = null, bool $all = false): array
    {
        $past = result_is_past_term($pdo, $session, $term);
        $week = $past ? 0 : marks_missing_week($pdo, $session, $term);
        $out = ['classes' => [], 'pupils' => [], 'teachers' => []];
        $only = $only === null ? null : array_flip(array_map('intval', $only));

        $classes = class_list_names($pdo);
        $types = $dueBy = $nameOf = [];
        foreach ($pdo->query('SELECT assessment_id, class_id, TRIM(assessment_type) AS name, marks, deadline FROM assessment_types WHERE assessment_type IS NOT NULL ORDER BY assessment_id') as $t) {
            $id = (int) $t['assessment_id'];
            $key = mb_strtolower($t['name']);
            $nameOf[$id] = $key; // a mark typed for another class's C.A. of the same name counts too (the pupil has moved)
            $types[(int) $t['class_id']][$key] ??= ['id' => $id, 'name' => $t['name'], 'max' => (float) $t['marks']];
            $dueBy[(int) $t['class_id']][$key] ??= (int) $t['deadline']; // "4 week"
        }

        // Who has which mark: subject => pupil => [name of the assessment => true]
        $have = $started = [];
        $st = $pdo->prepare('SELECT m.student_id, m.subject_id, m.assessment_id, b.class_id FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id WHERE m.session = ? AND m.term = ?');
        $st->execute([$session, $term]);
        $st->setFetchMode(PDO::FETCH_NUM);
        foreach ($st as [$stu, $sub, $ass, $cls]) {
            if (isset($nameOf[(int) $ass])) {
                $have[(int) $sub][(int) $stu][$nameOf[(int) $ass]] = true;
                $started[(int) $cls][$nameOf[(int) $ass]] = true;
            }
        }

        $away = []; // who was absent (ABS) for what: subject => pupil => [name of the assessment => true]
        foreach (absent_term($pdo, $session, $term) as $stu => $subjects) {
            foreach ($subjects as $sub => $a) {
                $away[$sub][$stu] = array_fill_keys(array_map('mb_strtolower', array_merge($a['exam'] ? ['exams'] : [], $a['ca'])), true);
            }
        }

        // The pupils of each class: today's, or for a past term those with marks in that class then.
        $in = [];
        if ($past) {
            $st = $pdo->prepare("SELECT DISTINCT b.class_id, s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.firstName, s.lastName FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id
                                  INNER JOIN students s ON s.id = m.student_id WHERE m.session = ? AND m.term = ? ORDER BY s.firstName, s.lastName, s.id");
            $st->execute([$session, $term]);
            foreach ($st as $s) {
                $in[(int) $s['class_id']][] = (int) $s['id'];
                $out['pupils'][(int) $s['id']] = $s['name'];
            }
        } else {
            foreach ($pdo->query("SELECT id, TRIM(CONCAT(firstName, ' ', lastName)) AS name, class_id, `2ndClass_id` AS second_id FROM students WHERE status = 1 ORDER BY firstName, lastName, id") as $s) {
                foreach (array_unique([(int) $s['class_id'], (int) $s['second_id']]) as $c) {
                    if ($c > 0) {
                        $in[$c][] = (int) $s['id'];
                    }
                }
                $out['pupils'][(int) $s['id']] = $s['name'];
            }
        }

        // Teachers: those of the subject (kept in two places), or the class teacher when it has none.
        foreach ($pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) AS name FROM staffs WHERE status = 1") as $t) {
            $out['teachers'][(int) $t['id']] = $t['name'];
        }
        $teach = $lead = [];
        foreach ($pdo->query('SELECT subject_id, teacher_id FROM assigned_subjects ORDER BY id') as $a) {
            $teach[(int) $a['subject_id']][] = (int) $a['teacher_id'];
        }
        foreach ($pdo->query('SELECT class_id, teacher_id FROM assigned_classes WHERE pos = 1') as $a) {
            $lead[(int) $a['class_id']][] = (int) $a['teacher_id'];
        }
        $living = static fn(array $ids): array => array_values(array_filter(array_unique($ids), static fn($t) => isset($out['teachers'][$t])));

        $noMarks = result_missing($pdo, $session, $term)['subjects'];
        foreach ($classes as $c => $name) {
            $out['classes'][$c] = ['class' => $name, 'waits' => [], 'total' => 0, 'subjects' => []];
        }
        foreach ($pdo->query('SELECT id, TRIM(subject) AS subject, class_id, assigned FROM subjects WHERE status = 1 ORDER BY subject, id')->fetchAll(PDO::FETCH_ASSOC) as $b) {
            [$id, $c] = [(int) $b['id'], (int) $b['class_id']];
            if (!isset($classes[$c]) || empty($types[$c]) || empty($in[$c]) || ($only !== null && !isset($only[$id]))) {
                continue;
            }
            $pupils = $in[$c];
            $with = array_values(array_filter($pupils, static fn($p) => isset($have[$id][$p])));
            if ($past && !$with && !isset($noMarks[$c][$id])) {
                continue; // not taught in that term
            }
            $out['classes'][$c]['total']++;
            if ($with && isset($away[$id])) { // the marks have begun: a pupil who only has ABS takes this subject too
                $with = array_values(array_filter($pupils, static fn($p) => isset($have[$id][$p]) || isset($away[$id][$p])));
            }
            $boxes = $waits = [];
            foreach ($types[$c] as $key => $t) {
                if (!$all && !isset($started[$c][$key]) && !($dueBy[$c][$key] && $week > $dueBy[$c][$key])) {
                    $waits[] = $t['name'];
                    continue;
                }
                $gone = array_values(array_filter($with ?: $pupils, static fn($p) => !isset($have[$id][$p][$key]) && !isset($away[$id][$p][$key])));
                if ($gone) {
                    $boxes[$t['id']] = ['name' => $t['name'], 'max' => $t['max'], 'pupils' => $gone, 'everyone' => count($gone) === count($with ?: $pupils)];
                }
            }
            $out['classes'][$c]['waits'] = $waits; // the same for every subject of the class
            $none = $with && count($waits) < count($types[$c]) ? array_values(array_diff($pupils, $with)) : [];
            if ($boxes || $none) {
                $mine = $living(array_merge([(int) $b['assigned']], $teach[$id] ?? []));
                $out['classes'][$c]['subjects'][$id] = ['subject' => $b['subject'], 'class_id' => $c, 'class' => $classes[$c],
                    'teachers' => $mine ?: $living($lead[$c] ?? []), 'stand_in' => !$mine, 'empty' => !$with, 'boxes' => $boxes, 'none' => $none];
            }
        }
        return $out;
    }

    /** "C.A 1 for 3 pupils", "Exams for everyone", "2 pupils without any mark": what one subject misses, in words. */
    function marks_missing_words(array $s): array
    {
        $n = static fn(int $k): string => $k === 1 ? '1 pupil' : "$k pupils";
        if ($s['empty']) {
            return ['no marks yet (' . implode(', ', array_column($s['boxes'], 'name')) . ')'];
        }
        $out = [];
        foreach ($s['boxes'] as $b) {
            $out[] = $b['name'] . ' for ' . ($b['everyone'] ? 'everyone' : $n(count($b['pupils'])));
        }
        if ($s['none']) {
            $out[] = $n(count($s['none'])) . ' without any mark';
        }
        return $out;
    }

    /**
     * The subjects a teacher is asked for: teacher id => [subject, ...]. A subject where some pupils have no mark at all and nothing
     * else is missing is not asked for, because those pupils may simply not take it.
     */
    function marks_missing_by_teacher(array $m): array
    {
        $out = [];
        foreach ($m['classes'] as $c) {
            foreach ($c['subjects'] as $id => $s) {
                if ($s['boxes']) {
                    foreach ($s['teachers'] as $t) {
                        $out[$t][$id] = $s;
                    }
                }
            }
        }
        uksort($out, static fn($a, $b) => strcasecmp($m['teachers'][$a], $m['teachers'][$b]));
        return $out;
    }

    /**
     * For Release Results: main class => subject id => ['subject', 'open' => link, 'boxes' => [name => [pupil names]]], the C.A.s that
     * pupils with other marks in the subject miss. Exams have their own list there. $main: pupil id => main class.
     */
    function marks_missing_cas(array $m, array $main): array
    {
        $out = [];
        foreach ($m['classes'] as $c => $class) {
            foreach ($class['subjects'] as $id => $s) {
                foreach ($s['empty'] ? [] : $s['boxes'] as $b) {
                    if (strcasecmp($b['name'], 'Exams') === 0) {
                        continue;
                    }
                    foreach ($b['pupils'] as $p) {
                        if ($to = $main[$p] ?? 0) {
                            $out[$to][$id] ??= ['subject' => $s['subject'] . ($to === $c ? '' : ' (' . $class['class'] . ')'), 'boxes' => []];
                            $out[$to][$id]['boxes'][$b['name']][$p] = $m['pupils'][$p];
                        }
                    }
                }
            }
        }
        return $out;
    }

    /** The same in a few words for the table: ["3 pupils without a C.A. mark"] or []. */
    function marks_missing_cas_text(array $cas): array
    {
        $pupils = [];
        foreach ($cas as $s) {
            foreach ($s['boxes'] as $list) {
                $pupils += $list;
            }
        }
        $n = count($pupils);
        return $n ? [$n === 1 ? '1 pupil without a C.A. mark' : "$n pupils without a C.A. mark"] : [];
    }

    // ---------- Reminding the teachers

    function marks_missing_title(string $session, int $term): string
    {
        return 'Missing marks, ' . ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? 'Term ' . $term) . ' ' . $session;
    }

    /** Teachers who already got today's reminder: staff id => time. */
    function marks_missing_reminded(PDO $pdo, string $session, int $term): array
    {
        try {
            $st = $pdo->prepare('SELECT staff_id, MAX(created_at) FROM staff_messages WHERE subject = ? AND created_at >= CURDATE() GROUP BY staff_id');
            $st->execute([marks_missing_title($session, $term)]);
            return $st->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            return []; // no inbox table
        }
    }

    /**
     * One message for each of these teachers (inbox, email and phone) with every subject they still have to finish, once a day.
     * $who: staff ids, null = everybody who misses something. $me: the admin who presses, who is left out.
     * @return array{sent: string[], before: string[], done: string[], failed: string[]} names
     */
    function marks_missing_remind(PDO $pdo, string $session, int $term, ?array $who, string $from, int $me, array $SCH): array
    {
        $out = ['sent' => [], 'before' => [], 'done' => [], 'failed' => []];
        // Two people pressing at the same moment: the second waits, and then sees who was told.
        $lock = 'marks_remind_' . substr(md5((string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 12);
        $st = $pdo->prepare('SELECT GET_LOCK(?, 15)');
        $st->execute([$lock]);
        if ((int) $st->fetchColumn() !== 1) {
            $out['failed'][] = 'Somebody else is sending reminders right now. Please try again in a minute.';
            return $out;
        }
        $told = [];
        try {
            $m = marks_missing($pdo, $session, $term);
            $by = marks_missing_by_teacher($m);
            $already = marks_missing_reminded($pdo, $session, $term);
            $title = marks_missing_title($session, $term);
            $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)');
            foreach ($who ?? array_keys($by) as $t) {
                $t = (int) $t;
                if (!isset($m['teachers'][$t]) || $t === $me) {
                    continue;
                }
                if (isset($already[$t])) {
                    $out['before'][] = $m['teachers'][$t];
                } elseif (empty($by[$t])) {
                    $out['done'][] = $m['teachers'][$t];
                } else {
                    $list = [];
                    foreach ($by[$t] as $s) {
                        $list[] = '- ' . $s['subject'] . ' (' . $s['class'] . '): ' . implode(', ', marks_missing_words($s));
                    }
                    $text = 'Some marks are still missing for ' . substr($title, strlen('Missing marks, ')) . ". Please type them:\n\n" . implode("\n", $list)
                        . "\n\nThe names are in the staff portal under Assessments, Missing marks. Type 0 for a pupil who scored 0, and press ABS for a pupil who was absent." . ($from !== '' ? "\n\n– $from" : '');
                    $ins->execute([$t, $title, $text]);
                    $told[(int) $pdo->lastInsertId()] = [$t, $text];
                    $out['sent'][] = $m['teachers'][$t];
                }
            }
        } finally {
            $pdo->prepare('DO RELEASE_LOCK(?)')->execute([$lock]);
        }
        if ($told) {
            require_once __DIR__ . '/push.php';
            push_staff_inbox($pdo, array_column($told, 0), 'marks_missing', 'Marks are missing', 'Some marks of your subjects are still missing. The list is in your inbox.');
            marks_missing_email($pdo, $told, $title, $SCH);
        }
        return $out;
    }

    /** The same reminder by email. $told: message id => [staff id, text]. */
    function marks_missing_email(PDO $pdo, array $told, string $title, array $SCH): void
    {
        require_once __DIR__ . '/message-send.php';
        require_once __DIR__ . '/smtp-mail.php';
        @set_time_limit(300);
        try {
            $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) AS name, TRIM(email) AS email FROM staffs WHERE id = ?");
            $set = $pdo->prepare('UPDATE staff_messages SET email_attempted = 1, email_sent = ? WHERE id = ?');
            foreach ($told as $id => [$t, $text]) {
                $st->execute([$t]);
                $p = $st->fetch(PDO::FETCH_ASSOC);
                if ($p && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
                    [$headers, $body] = msg_email_designed($SCH, 'staff', $title, $text, $p['name']);
                    $from = (string) ($SCH['mail_from'] ?? '');
                    $set->execute([(int) app_mail($p['email'], $title, $body, ($from !== '' ? 'From: ' . $from . "\r\n" : '') . $headers), $id]);
                }
            }
        } catch (Throwable $e) {
            error_log('marks_missing_email: ' . $e->getMessage()); // the inbox has it
        }
    }
}
