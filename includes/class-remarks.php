<?php
/**
 * One class's remarks and report card details for the CURRENT term (Assessments > Class remarks), read and saved.
 *
 * The same rows as "Remarks and results" (result_info), with the same checks (result-info.php), so every report card
 * shows what is typed here. Only the boxes a person changed are written: two people can work on one class together.
 */
require_once __DIR__ . '/result-info.php';
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/class-list.php';
require_once __DIR__ . '/head-comments.php';

if (!function_exists('class_remarks_read')) {
    /** Boxes of the page: column => [name, name of the same box in result_info_read() or null for a remark]. */
    define('CLASS_REMARK_BOXES', [
        'days_present' => ['Days present', 'daysPresent'],
        'start_height' => ['Height, start of term', 'startHeight'], 'end_height' => ['Height, end of term', 'endHeight'],
        'start_weight' => ['Weight, start of term', 'startWeight'], 'end_weight' => ['Weight, end of term', 'endWeight'],
        'class_teacher' => ["Class teacher's remark", null], 'islamiyya_teacher' => ["Islamiyya teacher's remark", null],
        'primary_head' => ["Head of Primary's remark", null], 'islamiyya_head' => ["Head of Islamiyya's remark", null],
        'school_head' => ["Head of School's remark", null],
    ]);
    /** The longest remark the table holds. */
    define('CLASS_REMARK_LONGEST', 2000);

    /** The current term: ['session', 'term', 'name'], or null when School & Term is not filled in. */
    function class_remarks_term(PDO $pdo): ?array
    {
        $g = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $names = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
        $t = (int) ($g['term_id'] ?? 0);
        $s = (string) ($g['curr_session'] ?? '');
        return trim($s) !== '' && isset($names[$t]) ? ['session' => $s, 'term' => $t, 'name' => $names[$t]] : null;
    }

    /** The classes this person may write remarks for: id => name. $teacher: class teacher or assistant only; null = the office, every class. */
    function class_remarks_classes(PDO $pdo, ?int $teacher): array
    {
        if ($teacher === null) {
            return array_map('strval', array_column(class_list($pdo), 'class', 'id'));
        }
        $st = $pdo->prepare('SELECT c.id, TRIM(c.class) FROM classes c WHERE c.id IN (SELECT a.class_id FROM assigned_classes a WHERE a.teacher_id = ?) ORDER BY ' . class_order_sql());
        $st->execute([$teacher]);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** The term's saved details: student id => row. An old second copy is never shown, as on the report card. */
    function class_remarks_saved(PDO $pdo, string $session, int $term): array
    {
        $st = $pdo->prepare('SELECT * FROM result_info WHERE session = ? AND term = ? ORDER BY id');
        $st->execute([$session, (string) $term]);
        $out = [];
        foreach ($st as $r) {
            $out[(int) $r['student_id']] ??= $r;
        }
        return $out;
    }

    /**
     * Whose remark goes in which column. A pupil's second class, and a main class of the Islamiyyah section, use the
     * Islamiyya boxes; a remark already written in the class teacher's box stays there.
     * @return array{teacher: string, head: string}
     */
    function class_remark_columns(bool $second, bool $islamiyya, ?array $info): array
    {
        if ($second) {
            return ['teacher' => 'islamiyya_teacher', 'head' => 'islamiyya_head'];
        }
        $has = static fn(string $k): bool => trim((string) ($info[$k] ?? '')) !== '';
        return $islamiyya && !($has('class_teacher') && !$has('islamiyya_teacher'))
            ? ['teacher' => 'islamiyya_teacher', 'head' => 'islamiyya_head'] : ['teacher' => 'class_teacher', 'head' => 'school_head'];
    }

    /** Is a teacher's remark there, and the days present? Days are typed with the main class, so a second class is not asked for them. */
    function class_remark_done(bool $second, bool $islamiyya, ?array $info): array
    {
        $col = class_remark_columns($second, $islamiyya, $info)['teacher'];
        return ['remark' => trim((string) ($info[$col] ?? '')) !== '', 'days' => $second || trim((string) ($info['days_present'] ?? '')) !== ''];
    }

    /** Section id of Islamiyyah ('' when the school has none). */
    function class_remarks_islamiyya(PDO $pdo): string
    {
        $v = $pdo->query("SELECT id FROM sections WHERE section LIKE 'Islamiy%' LIMIT 1")->fetchColumn();
        return $v === false ? '' : (string) $v;
    }

    /** How far each of these classes is: class id => ['pupils', 'remarks', 'no_days', 'heads', 'by' (head's column => written), 'main' (pupils without those of a second class)]. */
    function class_remarks_progress(PDO $pdo, array $classIds, string $session, int $term): array
    {
        $isl = class_remarks_islamiyya($pdo);
        $sectionOf = $pdo->query('SELECT id, section_id FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR);
        $info = class_remarks_saved($pdo, $session, $term);
        $out = array_fill_keys($classIds, ['pupils' => 0, 'remarks' => 0, 'no_days' => 0, 'heads' => 0, 'by' => array_fill_keys(array_keys(HEAD_COMMENTS), 0), 'main' => 0]);
        foreach ($pdo->query('SELECT id, class_id, `2ndClass_id` AS second_id FROM students WHERE status = 1') as $s) {
            foreach (array_unique([(int) $s['class_id'], (int) $s['second_id']]) as $c) {
                if (!isset($out[$c])) {
                    continue;
                }
                $second = $c !== (int) $s['class_id'];
                $row = $info[(int) $s['id']] ?? null;
                $islamiyya = $isl !== '' && (string) ($sectionOf[$c] ?? '') === $isl;
                $done = class_remark_done($second, $islamiyya, $row);
                $out[$c]['pupils']++;
                $out[$c]['remarks'] += (int) $done['remark'];
                $out[$c]['no_days'] += (int) !$done['days'];
                $out[$c]['main'] += (int) !$second;
                foreach (HEAD_COMMENTS as $col => $_) {
                    $out[$c]['by'][$col] += (int) (trim((string) ($row[$col] ?? '')) !== '' && (!$second || $col === 'islamiyya_head'));
                }
                $out[$c]['heads'] += (int) (trim((string) ($row[class_remark_columns($second, $islamiyya, $row)['head']] ?? '')) !== '');
            }
        }
        return $out;
    }

    /**
     * What the attendance register holds for these pupils this term, by the same rule as result_register_days() but for the whole
     * class at once: student id => ['present', 'marked'].
     */
    function class_remarks_register(PDO $pdo, array $ids, string $session, int $term): array
    {
        if (!$ids) {
            return [];
        }
        try {
            $st = $pdo->prepare("SELECT a.student_id, COUNT(DISTINCT IF(a.status = 'Present', a.date, NULL)) AS present, COUNT(DISTINCT a.date) AS marked
                                   FROM attendance a
                                  INNER JOIN academic_terms t ON a.date BETWEEN t.start_date AND t.end_date
                                  WHERE t.session = ? AND t.term_id = ? AND a.student_id IN (" . implode(',', array_map('intval', $ids)) . ')
                                  GROUP BY a.student_id');
            $st->execute([$session, $term]);
        } catch (PDOException $e) {
            return []; // no register or calendar yet
        }
        $out = [];
        foreach ($st as $r) {
            if ((int) $r['marked'] > 0) {
                $out[(int) $r['student_id']] = ['present' => (int) $r['present'], 'marked' => (int) $r['marked']];
            }
        }
        return $out;
    }

    /** The active pupils of a class with everything the page shows. */
    function class_remarks_read(PDO $pdo, int $classId, string $session, int $term): array
    {
        require_once dirname(__DIR__) . '/super-admin/assessments/broadsheet-data.php';
        require_once __DIR__ . '/report-card.php';
        $st = $pdo->prepare("SELECT s.id, s.admission_no, s.firstName, s.lastName, s.gender, s.photo, (s.class_id <> ?) AS second,
                    TRIM(m.class) AS main_class
               FROM students s LEFT JOIN classes m ON m.id = s.class_id
              WHERE s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?) ORDER BY s.firstName, s.lastName, s.id");
        $st->execute([$classId, $classId, $classId]);
        $pupils = $st->fetchAll(PDO::FETCH_ASSOC);

        $st = $pdo->prepare('SELECT c.section_id, s.section FROM classes c LEFT JOIN sections s ON s.id = c.section_id WHERE c.id = ?');
        $st->execute([$classId]);
        $class = $st->fetch(PDO::FETCH_ASSOC) ?: ['section_id' => '', 'section' => ''];
        $isl = class_remarks_islamiyya($pdo);
        $islamiyya = $isl !== '' && (string) $class['section_id'] === $isl;
        // The Head of Primary writes for the lower classes. Elsewhere the box shows only where something is in it.
        $primary = !$islamiyya && remark_section_primary((string) $class['section']);

        // Average and place are the broadsheet's.
        $sheet = broadsheet_build($pdo, $classId, $session, $term);
        $marks = array_column($sheet['students'], null, 'id');
        $placed = count(array_filter($sheet['students'], static fn($r) => $r['average'] !== null));
        $info = class_remarks_saved($pdo, $session, $term);
        $register = class_remarks_register($pdo, array_column($pupils, 'id'), $session, $term);

        foreach ($pupils as &$p) {
            $id = (int) $p['id'];
            $row = $info[$id] ?? null;
            $m = $marks[$id] ?? null;
            $second = (bool) $p['second'];
            $cols = class_remark_columns($second, $islamiyya, $row);
            $heads = [$cols['head']];
            if (!$second && $cols['head'] !== 'school_head') {
                $heads[] = 'school_head';
            }
            if (!$second && ($primary || trim((string) ($row['primary_head'] ?? '')) !== '')) {
                array_unshift($heads, 'primary_head');
            }
            $p = ['id' => $id, 'name' => trim(preg_replace('/\s+/', ' ', $p['firstName'] . ' ' . $p['lastName'])), 'first' => (string) $p['firstName'],
                'no' => (string) $p['admission_no'], 'gender' => (string) $p['gender'], 'photo' => (string) $p['photo'],
                'second' => $second, 'main_class' => (string) $p['main_class'],
                'average' => $m['average'] ?? null, 'position' => $m['position'] ?? null, 'placed' => $placed,
                'no_exam' => array_values(array_intersect_key($sheet['subjects'], $m['no_exam'] ?? [])),
                'register' => $register[$id] ?? null, 'teacher' => $cols['teacher'], 'head' => $cols['head'], 'heads' => $heads,
                'info' => array_map(static fn($k) => trim((string) ($row[$k] ?? '')), array_combine(array_keys(CLASS_REMARK_BOXES), array_keys(CLASS_REMARK_BOXES)))];
        }
        unset($p);
        return $pupils;
    }

    /**
     * Saves the boxes one pupil's row changed. $fields: column => [as it was when the page opened, as typed now].
     * A third value may list what this page has sent for the box before without hearing whether it was saved.
     * A box somebody else has changed meanwhile is not written over: it comes back in 'changed' with what is saved now.
     * @return array{saved: array, wrong: array, changed: array, before: array}  before = column => what was there, for each box really written
     */
    function class_remark_save(PDO $pdo, int $studentId, string $session, int $term, array $fields): array
    {
        $out = ['saved' => [], 'wrong' => [], 'changed' => [], 'before' => []];
        $norm = static function ($v): string { // every kind of space at the ends, as in the browser
            $v = str_replace(["\r\n", "\r"], "\n", is_scalar($v) ? (string) $v : '');
            return preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u', '', $v) ?? trim($v);
        };
        $lock = result_info_lock($pdo, $studentId, $session, $term);
        if ($lock === null) {
            return ['wrong' => array_fill_keys(array_keys($fields), 'The server is busy. Please press Save again.')] + $out;
        }
        try {
            $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ? ORDER BY id LIMIT 1');
            $st->execute([$studentId, $session, (string) $term]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            $set = [];
            foreach ($fields as $col => $f) {
                if (!isset(CLASS_REMARK_BOXES[$col]) || !is_array($f)) {
                    continue;
                }
                $was = $norm($f[0] ?? '');
                $new = $norm($f[1] ?? '');
                $now = $norm($row[$col] ?? '');
                if ($new === $now) {
                    $out['saved'][$col] = $now;
                    continue;
                }
                if ($was !== $now && !in_array($now, array_map($norm, is_array($f[2] ?? null) ? array_slice($f[2], -20) : []), true)) {
                    $out['changed'][$col] = $now;
                    continue;
                }
                $box = CLASS_REMARK_BOXES[$col][1];
                if ($box !== null) {
                    [$read, $why] = result_info_read($pdo, ['student_id' => $studentId, 'session' => $session, 'term' => (string) $term, $box => $new], false);
                    $new = $read[$box];
                } else {
                    $new = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $new));
                    $why = mb_strlen($new) > CLASS_REMARK_LONGEST ? 'This remark is too long. Please keep it under ' . number_format(CLASS_REMARK_LONGEST) . ' letters.' : null;
                }
                if ($why !== null) {
                    $out['wrong'][$col] = $why;
                    continue;
                }
                $set[$col] = $new;
                $out['before'][$col] = $now;
            }
            if ($set) {
                $cols = array_keys($set); // only names from CLASS_REMARK_BOXES
                if ($row) {
                    $pdo->prepare('UPDATE result_info SET ' . implode(', ', array_map(static fn($c) => "`$c` = ?", $cols)) . ' WHERE student_id = ? AND session = ? AND term = ?')
                        ->execute(array_merge(array_values($set), [$studentId, $session, (string) $term]));
                } else {
                    $pdo->prepare('INSERT INTO result_info (student_id, session, term, `' . implode('`, `', $cols) . '`) VALUES (?, ?, ?' . str_repeat(', ?', count($cols)) . ')')
                        ->execute(array_merge([$studentId, $session, (string) $term], array_values($set)));
                }
                $out['saved'] = $set + $out['saved'];
            }
        } catch (Throwable $e) {
            error_log('class_remark_save: ' . $e->getMessage());
            $out = ['saved' => [], 'changed' => [], 'before' => [], 'wrong' => array_fill_keys(array_keys($fields), 'This could not be saved. Please press Save again.')];
        } finally {
            result_info_unlock($pdo, $lock);
        }
        return $out;
    }

    /**
     * For Release Results: the pupils of each main class whose report card has no teacher's remark or no days present.
     * $reports: release_reports(). Only the current term is looked at; earlier terms are finished.
     * @return array<int, array{remark: string[], days: string[]}>
     */
    function class_remarks_missing(PDO $pdo, array $reports, string $session, int $term): array
    {
        if (result_is_past_term($pdo, $session, $term)) {
            return [];
        }
        $isl = class_remarks_islamiyya($pdo);
        $sectionOf = $pdo->query('SELECT id, section_id FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR);
        $info = class_remarks_saved($pdo, $session, $term);
        $out = [];
        foreach ($reports as $id => $s) {
            if ((int) $s['status'] !== 1) {
                continue;
            }
            $c = (int) $s['main'];
            $done = class_remark_done(false, $isl !== '' && (string) ($sectionOf[$c] ?? '') === $isl, $info[(int) $id] ?? null);
            foreach (['remark', 'days'] as $k) {
                if (!$done[$k]) {
                    $out[$c] ??= ['remark' => [], 'days' => []];
                    $out[$c][$k][] = trim($s['firstName'] . ' ' . $s['lastName']);
                }
            }
        }
        return $out;
    }
}
