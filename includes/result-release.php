<?php
/**
 * Releasing results to parents, class by class (Assessments > Release Results).
 *
 * Until the school switches "hold" on, parents see results as marks are typed, as always.
 * With hold on, results of the term it was switched on in, and of later terms, are shown to
 * parents only after the child's class is released. Earlier terms always stay visible.
 *
 * Kept in result_releases (Settings > Database update adds it) and one app_settings row,
 * results_hold = {"session": "2026/2027", "term": 1}. Marks are only read here, never changed.
 */
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/result-marks.php';

if (!function_exists('release_hold')) {
    /** The table is there (false until the school runs Settings > Database update). */
    function release_ready(PDO $pdo): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $pdo->query('SELECT 1 FROM result_releases LIMIT 1');
                $ok = true;
            } catch (PDOException $e) {
                $ok = false;
            }
        }
        return $ok;
    }

    function release_term_name(int $term): string
    {
        return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? 'Term ' . $term;
    }

    /** ['session' => ..., 'term' => ...] results are held from, or null when parents see results straight away. */
    function release_hold(PDO $pdo): ?array
    {
        try {
            $v = $pdo->query("SELECT value FROM app_settings WHERE name = 'results_hold'")->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return null; // no settings table yet, so it was never switched on
            }
            throw $e; // never show held results because of a database problem
        }
        $h = is_string($v) && $v !== '' ? json_decode($v, true) : null;
        return is_array($h) && !empty($h['session']) && !empty($h['term']) ? ['session' => (string) $h['session'], 'term' => (int) $h['term']] : null;
    }

    function release_hold_set(PDO $pdo, ?string $session, int $term = 0): void
    {
        $v = $session === null ? '' : json_encode(['session' => $session, 'term' => $term]);
        $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('results_hold', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$v]);
    }

    /** Must this term be released before parents see it? */
    function release_needed(PDO $pdo, string $session, int $term, ?array $hold = null): bool
    {
        $hold = $hold ?? release_hold($pdo);
        if ($hold === null) {
            return false;
        }
        $year = strcmp(trim($session), trim($hold['session'])); // "2025/2026" < "2026/2027"
        return $year > 0 || ($year === 0 && $term >= $hold['term']);
    }

    /** May parents see this class's results for the term? $session must be spelled as in the sessions table. */
    function release_open(PDO $pdo, $classId, string $session, int $term): bool
    {
        if (!release_needed($pdo, $session, $term)) {
            return true;
        }
        $st = $pdo->prepare('SELECT 1 FROM result_releases WHERE class_id = ? AND session = ? AND term = ? AND released_at IS NOT NULL');
        $st->execute([(int) $classId, $session, $term]);
        return (bool) $st->fetchColumn();
    }

    /** Section id of Islamiyyah, the same way the result pages find it. */
    function release_islamiyyah(PDO $pdo): string
    {
        $v = $pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn();
        return (string) ($v === false ? 3 : $v);
    }

    /**
     * Every pupil with something on the report card for the term (marks, or remarks such as
     * height and teacher's comment) => the class it is released with. The same answer as
     * result_term_classes()['class_id'], which the parent's page uses, but for all pupils at once.
     * @return array<int, array> the pupil's row + 'main'
     */
    function release_reports(PDO $pdo, string $session, int $term): array
    {
        $past = result_is_past_term($pdo, $session, $term);
        $isl = release_islamiyyah($pdo);
        $sectionOf = $pdo->query('SELECT id, section_id FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR);
        $by = [];
        $st = $pdo->prepare('SELECT m.student_id, b.class_id, c.section_id
                               FROM assessment_marks m
                               LEFT JOIN subjects b ON b.id = m.subject_id
                               LEFT JOIN classes c ON c.id = b.class_id
                              WHERE m.session = ? AND m.term = ?
                              GROUP BY m.student_id, b.class_id, c.section_id
                              ORDER BY COUNT(*) DESC, b.class_id');
        $st->execute([$session, $term]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $by[(int) $m['student_id']][] = $m;
        }
        $st = $pdo->prepare('SELECT DISTINCT student_id FROM result_info WHERE session = ? AND term = ?');
        $st->execute([$session, $term]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $by[(int) $id] = $by[(int) $id] ?? [];
        }
        $out = [];
        foreach ($pdo->query('SELECT * FROM students ORDER BY firstName, lastName')->fetchAll(PDO::FETCH_ASSOC) as $s) {
            if (!isset($by[(int) $s['id']])) {
                continue;
            }
            $main = (int) $s['class_id'];
            $rows = array_filter($by[(int) $s['id']], fn($m) => $m['section_id'] !== null);
            if ($past && $rows) {
                if (!empty($s['2ndClass_id'])) {
                    $second = isset($sectionOf[$s['2ndClass_id']]) ? (string) $sectionOf[$s['2ndClass_id']] : null;
                } else {
                    $own = (string) ($sectionOf[(int) $s['class_id']] ?? '');
                    $second = $own !== $isl || count(array_unique(array_column($rows, 'section_id'))) > 1 ? $isl : null;
                }
                foreach ($rows as $m) {
                    if ($second === null || (string) $m['section_id'] !== $second) {
                        $main = (int) $m['class_id'];
                        break;
                    }
                }
            }
            $out[(int) $s['id']] = $s + ['main' => $main];
        }
        return $out;
    }

    /**
     * The classes to show for one term. A child's Islamiyyah part is on the same report card as
     * the main class, so it goes out with the main class; an Islamiyyah class is only listed
     * when it is some pupil's main class.
     */
    function release_classes(PDO $pdo, string $session, int $term): array
    {
        $isl = release_islamiyyah($pdo);
        $rows = [];
        foreach ($pdo->query("SELECT c.id, TRIM(c.class) AS class, c.section_id, c.status,
                    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 1) AS pupils,
                    (SELECT COUNT(*) FROM subjects b WHERE b.class_id = c.id AND b.status = 1) AS subjects
                FROM classes c ORDER BY c.section_id, c.class") as $c) {
            $rows[(int) $c['id']] = $c + ['reports' => 0, 'marked' => 0, 'marked_subjects' => 0, 'over' => 0, 'released_at' => null, 'released_by' => '', 'told_at' => null];
        }
        $st = $pdo->prepare('SELECT b.class_id, COUNT(DISTINCT m.subject_id) AS marked_subjects,
                    SUM(t.marks > 0 AND m.mark > t.marks) AS over_max
               FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id
               LEFT JOIN assessment_types t ON t.assessment_id = m.assessment_id
              WHERE m.session = ? AND m.term = ? GROUP BY b.class_id');
        $st->execute([$session, $term]);
        foreach ($st as $m) {
            if (isset($rows[(int) $m['class_id']])) {
                $r = &$rows[(int) $m['class_id']];
                [$r['marked_subjects'], $r['over']] = [(int) $m['marked_subjects'], (int) $m['over_max']];
                unset($r);
            }
        }
        // reports: everyone with something to show; marked: the number on the page (this term, active pupils only).
        $past = result_is_past_term($pdo, $session, $term);
        foreach (release_reports($pdo, $session, $term) as $s) {
            if (isset($rows[$s['main']])) {
                $rows[$s['main']]['reports']++;
                $rows[$s['main']]['marked'] += $past || (int) $s['status'] === 1 ? 1 : 0;
            }
        }
        $st = $pdo->prepare('SELECT * FROM result_releases WHERE session = ? AND term = ?');
        $st->execute([$session, $term]);
        foreach ($st as $x) {
            if (isset($rows[(int) $x['class_id']])) {
                $rows[(int) $x['class_id']] = array_merge($rows[(int) $x['class_id']], ['released_at' => $x['released_at'], 'released_by' => $x['released_by'], 'told_at' => $x['told_at']]);
            }
        }
        return array_filter($rows, fn($r) => $r['released_at'] !== null
            || $r['reports'] > 0
            || ((int) $r['status'] === 1 && ((string) $r['section_id'] !== $isl || (int) $r['pupils'] > 0)));
    }

    /**
     * Release classes, and tell the parents when asked; students hear it as soon as the class is out. Pressing twice releases and tells once.
     * When results are not held there is nothing to release: parents are only told, so switching
     * hold on later still hides the class.
     * @return array{released: string[], empty: string[], unknown: int, tell: string[], told: int, tell_failed: bool}
     */
    function release_classes_now(PDO $pdo, array $classIds, string $session, int $term, bool $tell, string $by, string $sender): array
    {
        $all = release_classes($pdo, $session, $term);
        $out = ['released' => [], 'empty' => [], 'unknown' => 0, 'tell' => [], 'told' => 0, 'tell_failed' => false];
        $held = release_needed($pdo, $session, $term);
        $tellFor = $outNow = [];
        foreach (array_unique(array_map('intval', $classIds)) as $cid) {
            if (!isset($all[$cid])) {
                $out['unknown']++;
                continue;
            }
            if (!$all[$cid]['reports']) {
                $out['empty'][] = $all[$cid]['class']; // nothing to show yet
                continue;
            }
            $pdo->prepare('INSERT IGNORE INTO result_releases (class_id, session, term) VALUES (?, ?, ?)')->execute([$cid, $session, $term]);
            $won = false;
            if ($held) {
                $up = $pdo->prepare('UPDATE result_releases SET released_at = NOW(), released_by = ? WHERE class_id = ? AND session = ? AND term = ? AND released_at IS NULL');
                $up->execute([mb_substr($by, 0, 150), $cid, $session, $term]);
                $won = $up->rowCount() > 0;
                if ($won) {
                    $out['released'][] = $outNow[$cid] = $all[$cid]['class'];
                }
            }
            if ($tell) {
                $up = $pdo->prepare('UPDATE result_releases SET told_at = NOW() WHERE class_id = ? AND session = ? AND term = ?' . ($won ? '' : ' AND told_at IS NULL'));
                $up->execute([$cid, $session, $term]);
                if ($up->rowCount() > 0) {
                    $tellFor[$cid] = $all[$cid]['class'];
                    if (!$held) {
                        $outNow[$cid] = $all[$cid]['class'];
                    }
                }
            }
        }
        $out['tell'] = array_values($tellFor);
        release_tell_students($pdo, $outNow, $session, $term);
        if ($tellFor) {
            try {
                $out['told'] = release_tell($pdo, $tellFor, $session, $term, $sender);
            } catch (Throwable $e) {
                error_log('release_tell: ' . $e->getMessage()); // the results are out all the same
                $out['tell_failed'] = true;
            }
        }
        return $out;
    }

    function release_take_back(PDO $pdo, int $classId, string $session, int $term): bool
    {
        $st = $pdo->prepare('UPDATE result_releases SET released_at = NULL WHERE class_id = ? AND session = ? AND term = ? AND released_at IS NOT NULL');
        $st->execute([$classId, $session, $term]);
        if (!$st->rowCount()) {
            return false;
        }
        require_once __DIR__ . '/notices.php';
        $kids = $pdo->prepare('SELECT id FROM students WHERE class_id = ?');
        $kids->execute([$classId]);
        notice_drop($pdo, 'results_student', $session . '-' . $term, 'student', $kids->fetchAll(PDO::FETCH_COLUMN));
        return true;
    }

    /**
     * A notice to the students of these classes whose own portal shows the report card now. One whose results are held back
     * is left out without a word.
     */
    function release_tell_students(PDO $pdo, array $classes, string $session, int $term): void
    {
        try {
            require_once __DIR__ . '/student-portal.php';
            if (!$classes || !($open = sp_classes($pdo))) {
                return;
            }
            require_once __DIR__ . '/../parent/includes/own-results.php'; // the rules of student/dashboard/results.php
            $can = array_flip($pdo->query('SELECT student_id FROM student_accounts WHERE blocked = 0')->fetchAll(PDO::FETCH_COLUMN));
            $to = [];
            foreach (release_reports($pdo, $session, $term) as $id => $s) {
                if ((int) $s['status'] === 1 && isset($classes[$s['main']], $can[$id]) && in_array((int) $s['class_id'], $open, true)
                    && parent_term_has_results($pdo, $id, $session, $term) && sp_results_allowed($pdo, $id)) {
                    $to[] = $id;
                }
            }
            sp_push($pdo, $to, 'Results are out', release_term_name($term) . ' ' . $session . '. Open Results to see your report card.', 'dashboard/results.php', 'results_student', $session . '-' . $term);
        } catch (Throwable $e) {
            error_log('release_tell_students: ' . $e->getMessage()); // the results are out all the same
        }
    }

    /** One portal message (and phone notice) for each parent, naming their children. Returns how many parents. */
    function release_tell(PDO $pdo, array $classes, string $session, int $term, string $sender): int
    {
        require_once __DIR__ . '/messages.php';
        $children = [];
        $par = $pdo->prepare('SELECT DISTINCT ps.parent_id FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
                               WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1');
        foreach (release_reports($pdo, $session, $term) as $s) {
            if ((int) $s['status'] !== 1 || !isset($classes[$s['main']])) {
                continue;
            }
            $par->execute([$s['id']]);
            foreach ($par->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                $children[(int) $pid][] = trim($s['firstName'] . ' ' . $s['lastName']) . ' (' . $classes[$s['main']] . ')';
            }
        }
        $when = release_term_name($term) . ' ' . $session;
        $n = 0;
        foreach ($children as $pid => $names) {
            $n += msg_to_parent_inbox($pdo, [$pid], $when . ' results are ready',
                $when . " results are ready for:\n\n" . implode("\n", array_unique($names)) . "\n\nTo see them, open Results in the menu, choose the child, then the year and the term.",
                $sender, 0, ['Results are ready', 'Open the app to see them.', 'dashboard/past-results.php', 'results_parent']);
        }
        return $n;
    }

    /**
     * What is still to be typed for each class of release_classes(): subjects without marks, and pupils with C.A. marks
     * but no exam mark. Islamiyyah goes out with the main class, so what is missing there counts there.
     * For the current term also 'remark' and 'days': the names of pupils without a teacher's remark or days present.
     * @return array<int, array{subjects: array<int, string>, pupils: int, exam: array<int, array>}> exam: subject id => [subject, names]
     */
    function release_missing(PDO $pdo, string $session, int $term): array
    {
        $gone = result_missing($pdo, $session, $term);
        $past = result_is_past_term($pdo, $session, $term);
        $name = $gone['subjects'] ? $pdo->query('SELECT id, TRIM(class) FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $out = [];
        $reports = release_reports($pdo, $session, $term);
        foreach ($reports as $id => $s) {
            $m = (int) $s['main'];
            $out[$m] ??= ['subjects' => $gone['subjects'][$m] ?? [], 'pupils' => 0, 'exam' => []];
            $second = $past ? 0 : (int) $s['2ndClass_id'];
            if ($second && $second !== $m) {
                foreach ($gone['subjects'][$second] ?? [] as $sid => $subject) {
                    $out[$m]['subjects'][$sid] = $subject . ' (' . ($name[$second] ?? '') . ')';
                }
            }
            if (isset($gone['exam'][$id])) {
                $out[$m]['pupils']++;
                foreach ($gone['exam'][$id] as $sid => $x) {
                    $out[$m]['exam'][$sid] ??= ['subject' => $x['subject'] . ($x['class_id'] === $m ? '' : ' (' . $x['class'] . ')'), 'names' => []];
                    $out[$m]['exam'][$sid]['names'][] = $x['name'];
                }
            }
        }
        require_once __DIR__ . '/class-remarks.php';
        foreach (class_remarks_missing($pdo, $reports, $session, $term) as $c => $m) {
            $out[$c] = ($out[$c] ?? ['subjects' => [], 'pupils' => 0, 'exam' => []]) + $m;
        }
        foreach ($out as &$o) {
            uasort($o['exam'], fn($a, $b) => strcasecmp($a['subject'], $b['subject']));
        }
        return $out;
    }

    /** "2 subjects without marks", "1 pupil without an exam mark": what is missing in one class, in words. */
    function release_missing_text(?array $m): array
    {
        $out = [];
        if ($n = count($m['subjects'] ?? [])) {
            $out[] = $n === 1 ? '1 subject without marks' : "$n subjects without marks";
        }
        if ($n = (int) ($m['pupils'] ?? 0)) {
            $out[] = $n === 1 ? '1 pupil without an exam mark' : "$n pupils without an exam mark";
        }
        foreach (['remark' => "a teacher's remark", 'days' => 'days present'] as $k => $what) {
            if ($n = count($m[$k] ?? [])) {
                $out[] = ($n === 1 ? '1 pupil' : "$n pupils") . ' without ' . $what;
            }
        }
        return $out;
    }

    /** Marks above their assessment's maximum in one class and term (saved before the limit existed). */
    function release_over_max(PDO $pdo, int $classId, string $session, int $term, int $limit = 300): array
    {
        $st = $pdo->prepare("SELECT TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS pupil, b.id AS subject_id, b.subject, t.assessment_type, t.marks, m.mark
               FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id
              INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id
               LEFT JOIN students s ON s.id = m.student_id
              WHERE b.class_id = ? AND m.session = ? AND m.term = ? AND t.marks > 0 AND m.mark > t.marks
              ORDER BY b.subject, pupil, t.assessment_id LIMIT " . max(1, $limit));
        $st->execute([$classId, $session, $term]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Other held terms with classes nobody released yet: [[session, term, classes], ...]. */
    function release_waiting(PDO $pdo, string $session, int $term): array
    {
        $hold = release_hold($pdo);
        if ($hold === null) {
            return [];
        }
        $out = [];
        foreach ($pdo->query('SELECT session, term FROM assessment_marks UNION SELECT session, term FROM result_info WHERE session IS NOT NULL ORDER BY session, term')->fetchAll(PDO::FETCH_ASSOC) as $t) {
            if (((string) $t['session'] === $session && (int) $t['term'] === $term) || !release_needed($pdo, (string) $t['session'], (int) $t['term'], $hold)) {
                continue;
            }
            $n = count(array_filter(release_classes($pdo, (string) $t['session'], (int) $t['term']), fn($r) => $r['reports'] > 0 && $r['released_at'] === null));
            if ($n) {
                $out[] = [(string) $t['session'], (int) $t['term'], $n];
            }
        }
        return $out;
    }
}
