<?php
/**
 * How a student is doing: marks of the released terms, homework of this term, online tests and badges.
 * Everything is about the one student; nobody is compared with others. Marks are only read.
 *
 * A badge is stored in student_badges the first time it is found to be earned, and stays even if a record is corrected later.
 */
require_once __DIR__ . '/student-portal.php';

if (!function_exists('sp_badges')) {
    /** Marked days a month or term needs before it can earn an attendance badge. */
    define('SP_BADGE_DAYS', 10);

    /** key => [name, icon, how to earn it, number needed, what is counted, feature] */
    define('SP_BADGES', [
        'month_full' => ['Full month', 'calendar', 'Be in school every day of a month', 0, '', ''],
        'term_95' => ['Great attendance', 'check-square', 'Be in school 95% or more of the days in a term', 0, '', ''],
        'homework_5' => ['5 on time', 'clipboard', 'Hand in homework on time 5 times', 5, 'homework', ''],
        'homework_15' => ['15 on time', 'clipboard', 'Hand in homework on time 15 times', 15, 'homework', ''],
        'homework_30' => ['30 on time', 'clipboard', 'Hand in homework on time 30 times', 30, 'homework', ''],
        'test_1' => ['First online test', 'edit-3', 'Take an online test', 1, 'tests', 'tests'],
        'practice_5' => ['5 practice rounds', 'target', 'Finish 5 rounds of exam practice', 5, 'practice', 'practice'],
        'practice_10' => ['10 practice rounds', 'target', 'Finish 10 rounds of exam practice', 10, 'practice', 'practice'],
        'practice_90' => ['Sharp round', 'star', 'Score 90% or more in a practice round of 20 questions or more', 1, 'sharp', 'practice'],
        'reader_5' => ['Reader', 'book', 'Borrow and return 5 library books', 5, 'books', 'library'],
    ]);

    /**
     * Works out the badges, stores new ones and returns the list for the page:
     * key => ['name', 'icon', 'how', 'need', 'have', 'earned' => [[period, date], ...]], without parts the school switched off (unless earned).
     */
    function sp_badges(PDO $pdo, array $student): array
    {
        $id = (int) $student['id'];
        $try = static function (string $sql, array $args) use ($pdo): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchAll(PDO::FETCH_NUM);
            } catch (Throwable $e) {
                error_log('sp_badges: ' . $e->getMessage()); // one missing table leaves only its badges out
                return [];
            }
        };
        $n = static fn(string $sql, array $args): int => (int) ($try($sql, $args)[0][0] ?? 0);
        $days = "COUNT(DISTINCT a.date) AS marked, COUNT(DISTINCT IF(a.status = 'Present', a.date, NULL)) AS present";
        $found = [];
        // Only months and terms that are over: one more absence could still change this one.
        foreach ($try("SELECT DATE_FORMAT(a.date, '%Y-%m') AS ym, $days FROM attendance a WHERE a.student_id = ? AND a.date < ? GROUP BY ym HAVING marked >= " . SP_BADGE_DAYS . ' AND present = marked', [$id, date('Y-m-01')]) as $r) {
            $found[] = ['month_full', (string) $r[0]];
        }
        foreach ($try("SELECT CONCAT(t.session, ' ', t.term_id) AS term, $days FROM academic_terms t JOIN attendance a ON a.date BETWEEN t.start_date AND t.end_date
                WHERE a.student_id = ? AND t.end_date < ? GROUP BY t.id, t.session, t.term_id HAVING marked >= " . SP_BADGE_DAYS . ' AND present >= 0.95 * marked', [$id, date('Y-m-d')]) as $r) {
            $found[] = ['term_95', (string) $r[0]];
        }
        $have = [
            // The teacher's word counts; without it, the day the work came in.
            'homework' => $n("SELECT COUNT(*) FROM assignments a LEFT JOIN assignment_scores x ON x.assignment_id = a.id AND x.student_id = ? LEFT JOIN assignment_submissions u ON u.assignment_id = a.id AND u.student_id = ?
                WHERE x.status = 'done' OR (x.status IS NULL AND u.id IS NOT NULL AND (a.due_date IS NULL OR DATE(u.submitted_at) <= a.due_date))", [$id, $id]),
            'tests' => $n('SELECT COUNT(DISTINCT test_id) FROM cbt_attempts WHERE student_id = ? AND submitted_at IS NOT NULL', [$id]),
            'practice' => $n('SELECT COUNT(*) FROM practice_rounds WHERE student_id = ? AND finished_at IS NOT NULL', [$id]),
            'sharp' => $n('SELECT COUNT(*) FROM practice_rounds WHERE student_id = ? AND finished_at IS NOT NULL AND total >= 20 AND score >= 0.9 * total', [$id]),
            'books' => $n("SELECT COUNT(*) FROM library_loans WHERE student_id = ? AND status = 'returned'", [$id]),
        ];
        foreach (SP_BADGES as $key => $b) {
            if ($b[3] && $have[$b[4]] >= $b[3]) {
                $found[] = [$key, ''];
            }
        }
        $earned = [];
        try {
            $read = $pdo->prepare('SELECT badge, period, earned_at FROM student_badges WHERE student_id = ? ORDER BY period DESC, id');
            $read->execute([$id]);
            $rows = $read->fetchAll(PDO::FETCH_NUM);
            $new = array_filter($found, static function ($f) use ($rows) {
                foreach ($rows as $r) {
                    if ($r[0] === $f[0] && $r[1] === $f[1]) {
                        return false;
                    }
                }
                return true;
            });
            if ($new) {
                $add = $pdo->prepare('INSERT IGNORE INTO student_badges (student_id, badge, period, earned_at) VALUES (?, ?, ?, ?)');
                foreach ($new as [$key, $period]) {
                    $add->execute([$id, $key, $period, date('Y-m-d H:i:s')]);
                }
                $read->execute([$id]);
                $rows = $read->fetchAll(PDO::FETCH_NUM);
            }
            foreach ($rows as [$key, $period, $at]) {
                $earned[$key][] = [$period, (string) $at];
            }
        } catch (Throwable $e) {
            error_log('sp_badges: ' . $e->getMessage());
        }
        $out = [];
        $level = sp_level((string) ($student['class'] ?? '')) ?? 0;
        require_once __DIR__ . '/entrance-practice.php';
        $entrance = ce_open($pdo, $student); // its rounds count too
        foreach (SP_BADGES as $key => [$name, $icon, $how, $need, $what, $feature]) {
            $open = $feature === '' || (sp_feature($pdo, $feature) && ($feature !== 'practice' || $level >= 7)) || ($feature === 'practice' && $entrance); // exam practice starts in JSS 1
            if ($open || isset($earned[$key])) {
                $out[$key] = ['name' => $name, 'icon' => $icon, 'how' => $how, 'need' => $need, 'have' => $need ? min($need, $have[$what]) : 0, 'earned' => $earned[$key] ?? []];
            }
        }
        $_SESSION['sp_badge_count'] = [$id, time(), array_sum(array_map(static fn($b) => count($b['earned']), $out))];
        return $out;
    }

    /** How many badges the student has; worked out again after 5 minutes. */
    function sp_badge_count(PDO $pdo, array $student): int
    {
        $c = $_SESSION['sp_badge_count'] ?? null;
        if (!is_array($c) || $c[0] !== (int) $student['id'] || time() - $c[1] > 300) {
            sp_badges($pdo, $student);
            $c = $_SESSION['sp_badge_count'];
        }
        return (int) $c[2];
    }

    /** "October 2026", "Third Term 2025/2026", or '' for a badge that is earned once. */
    function sp_badge_period(string $p): string
    {
        if (preg_match('/^\d{4}-\d{2}$/', $p)) {
            return date('F Y', strtotime($p . '-01'));
        }
        return preg_match('/^(.+) ([123])$/', $p, $m) ? ['', 'First Term ', 'Second Term ', 'Third Term '][(int) $m[2]] . $m[1] : $p;
    }

    /**
     * Marks by subject for some terms, with the same sums as the report card (best C.A.s + exam). The caller passes released terms only
     * (parent_result_terms). Returns the terms in the same order; those without marks (or with C.A. marks only) are left out:
     * ['session', 'term', 'class', 'average', 'subjects' => [name in small letters => ['name', 'total', 'grade', 'second' => class name of an Islamiyyah subject or '']]]
     * The average is of the main class, as on the school's own report card.
     */
    function sp_term_marks(PDO $pdo, array $student, array $terms): array
    {
        require_once __DIR__ . '/grading.php';
        require_once __DIR__ . '/result-class.php';
        require_once __DIR__ . '/result-marks.php';
        $st = $pdo->prepare('SELECT m.subject_id, m.mark, t.assessment_type FROM assessment_marks m JOIN assessment_types t ON t.assessment_id = m.assessment_id
                              WHERE m.student_id = ? AND m.session = ? AND m.term = ? AND t.assessment_type IS NOT NULL ORDER BY m.id');
        $name = $pdo->prepare('SELECT TRIM(class) FROM classes WHERE id = ?');
        $out = [];
        foreach ($terms as ['session' => $session, 'term' => $term]) {
            $scale = grading_scale($pdo, $session, $term);
            $best = grading_best_ca($pdo, $session, $term);
            $st->execute([(int) $student['id'], $session, $term]);
            $ca = $exam = $subjects = $main = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) {
                $sid = (int) $m['subject_id'];
                if (strcasecmp(trim($m['assessment_type']), 'Exams') === 0) {
                    $exam[$sid] ??= (float) $m['mark'];
                } else {
                    $ca[$sid][] = (float) $m['mark'];
                }
            }
            $rc = result_term_classes($pdo, $student, $session, $term);
            foreach (array_unique(array_filter([(int) $rc['class_id'], (int) $rc['second_id']])) as $class) {
                $second = '';
                if ($class !== (int) $rc['class_id']) {
                    $name->execute([$class]);
                    $second = (string) $name->fetchColumn();
                }
                $waits = result_exam_waits($pdo, $class, $session, $term);
                foreach (result_subjects($pdo, $class, $session, $term, (int) $student['id']) as $s) {
                    $sid = (int) $s['id'];
                    $zero = absent_is_zero($pdo, $session, $term) ? absent_of($pdo, $student['id'], $sid, $session, $term) : ['exam' => false, 'ca' => []];
                    if (!isset($exam[$sid]) && $zero['exam']) {
                        $exam[$sid] = 0.0; // the school counts an absent exam as 0
                    }
                    if (!isset($exam[$sid]) && ($waits || (!isset($ca[$sid]) && !$zero['ca']))) { // no marks, or not finished yet
                        continue;
                    }
                    $c = $ca[$sid] ?? [];
                    rsort($c, SORT_NUMERIC);
                    $total = array_sum(array_slice($c, 0, $best)) + ($exam[$sid] ?? 0);
                    $label = trim((string) $s['subject']);
                    $subjects[mb_strtolower($label) . '|' . ($second !== '' ? 2 : 1)] = ['name' => $label, 'total' => $total, 'grade' => (string) (grade_for($total, $scale)['grade'] ?? ''), 'second' => $second];
                    if ($second === '') {
                        $main[] = $total;
                    }
                }
            }
            if ($subjects) {
                $of = $main ?: array_column($subjects, 'total');
                $out[] = ['session' => $session, 'term' => $term, 'class' => trim((string) $rc['class']), 'average' => array_sum($of) / count($of), 'subjects' => $subjects];
            }
        }
        return $out;
    }

    /** This term's homework in numbers: 'time' handed in on time, 'late', 'missing' (the teacher marked it so), 'unknown' (past its date, nothing recorded), 'due' still to come. */
    function sp_term_homework(PDO $pdo, array $student, string $session, int $term): array
    {
        require_once __DIR__ . '/assignments.php';
        $n = ['time' => 0, 'late' => 0, 'missing' => 0, 'unknown' => 0, 'due' => 0, 'left' => 0]; // left: of the unknown, those where the teacher has recorded the class
        try {
            asg_ensure($pdo);
            foreach (asg_for_student($pdo, $student) as $a) {
                if ((string) $a['session'] !== $session || (int) $a['term'] !== $term || $a['my_status'] === 'excused') {
                    continue;
                }
                if ($a['my_status'] !== null && $a['my_status'] !== '') {
                    $n[['done' => 'time', 'late' => 'late'][$a['my_status']] ?? 'missing']++;
                } elseif ($a['sub_id']) {
                    $n[$a['due_date'] && substr((string) $a['sub_at'], 0, 10) > $a['due_date'] ? 'late' : 'time']++;
                } else {
                    $over = $a['due_date'] && $a['due_date'] < date('Y-m-d');
                    $n[$over ? 'unknown' : 'due']++;
                    $n['left'] += $over && $a['recorded'] ? 1 : 0;
                }
            }
        } catch (Throwable $e) {
            error_log('sp_term_homework: ' . $e->getMessage());
        }
        return $n;
    }

    /** Online tests whose marks the teacher has released, newest first; the last attempt of each. */
    function sp_released_tests(PDO $pdo, int $studentId, int $limit = 6): array
    {
        try {
            $st = $pdo->prepare('SELECT a.id, a.score, a.max_score, a.submitted_at, t.title, s.subject FROM cbt_attempts a JOIN cbt_tests t ON t.id = a.test_id LEFT JOIN subjects s ON s.id = t.subject_id
                WHERE a.student_id = ? AND a.submitted_at IS NOT NULL AND t.released_at IS NOT NULL AND a.score IS NOT NULL AND a.max_score > 0
                  AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number AND b.submitted_at IS NOT NULL)
                ORDER BY a.submitted_at DESC LIMIT ' . max(1, $limit));
            $st->execute([$studentId]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('sp_released_tests: ' . $e->getMessage());
            return [];
        }
    }
}
