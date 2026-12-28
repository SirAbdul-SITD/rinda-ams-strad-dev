<?php
/**
 * Class lists, the same everywhere: only the classes in use (status 1) and in school order,
 * section by section, as on Academics > Promote Students. Also what happens when a class or a
 * subject is removed and added again: the old one comes back with everything kept under it.
 */
if (!function_exists('class_list')) {
    /** School order for ORDER BY. $a is the alias of the classes table in the query. */
    function class_order_sql(string $a = 'c'): string
    {
        return "$a.section_id + 0, $a.class, $a.id";
    }

    /** The classes in use: [['id' => 7, 'class' => 'Primary 5', 'section_id' => 2, 'section' => 'Primary'], ...]. */
    function class_list(PDO $pdo): array
    {
        return $pdo->query('SELECT c.id, TRIM(c.class) AS class, c.section_id, s.section FROM classes c LEFT JOIN sections s ON s.id = c.section_id
            WHERE c.status = 1 ORDER BY ' . class_order_sql())->fetchAll(PDO::FETCH_ASSOC);
    }

    /** The same as [id => name]. A class already chosen in an old record stays in the list when it is given as $keep. */
    function class_list_names(PDO $pdo, int $keep = 0): array
    {
        $names = array_map('strval', array_column(class_list($pdo), 'class', 'id'));
        if ($keep > 0 && !isset($names[$keep])) {
            $st = $pdo->prepare('SELECT TRIM(class) FROM classes WHERE id = ?');
            $st->execute([$keep]);
            if (($n = $st->fetchColumn()) !== false) {
                $names[$keep] = $n . ' (removed)';
            }
        }
        return $names;
    }

    /** A class in use with this name in the section, other than $except? */
    function class_name_taken(PDO $pdo, int $sectionId, string $name, int $except = 0): bool
    {
        $st = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE section_id = ? AND id <> ? AND status <> 3 AND LOWER(TRIM(class)) = LOWER(TRIM(?))');
        $st->execute([$sectionId, $except, $name]);
        return (int) $st->fetchColumn() > 0;
    }

    /** Brings back a removed class of this name and section (the latest one). Returns what to tell the person, or null when there is none. */
    function class_bring_back(PDO $pdo, int $sectionId, string $name, int $by): ?string
    {
        $st = $pdo->prepare('SELECT id, TRIM(class) AS class FROM classes WHERE section_id = ? AND status = 3 AND LOWER(TRIM(class)) = LOWER(TRIM(?)) ORDER BY id DESC LIMIT 1');
        $st->execute([$sectionId, $name]);
        if (!($old = $st->fetch(PDO::FETCH_ASSOC))) {
            return null;
        }
        $pdo->prepare('UPDATE classes SET status = 1, modified_by = ? WHERE id = ?')->execute([$by, $old['id']]);
        return $old['class'] . ' was removed before, so the old class is back, with its subjects and past records. Please check its teacher and timetable.';
    }

    /** What is kept under a subject: ['marks' => 182, 'students' => 16, 'notes' => 2, 'lessons' => 4]. */
    function subject_use(PDO $pdo, int $subjectId): array
    {
        $n = static function (string $sql) use ($pdo, $subjectId): int {
            try {
                $st = $pdo->prepare($sql);
                $st->execute([$subjectId]);
                return (int) $st->fetchColumn();
            } catch (PDOException $e) {
                return 0; // the table is not on this database yet
            }
        };
        return [
            'marks' => $n('SELECT COUNT(*) FROM assessment_marks WHERE subject_id = ?'),
            'students' => $n('SELECT COUNT(DISTINCT student_id) FROM assessment_marks WHERE subject_id = ?'),
            'notes' => $n('SELECT COUNT(*) FROM lesson_notes WHERE subject_id = ?'),
            'lessons' => $n('SELECT COUNT(*) FROM timetable_entries WHERE subject_id = ?'),
        ];
    }

    /** "182 marks for 16 students, 2 lesson notes and 4 timetable lessons", or ''. */
    function subject_use_text(array $use): string
    {
        $many = static fn(int $n, string $one, string $more): string => number_format($n) . ' ' . ($n === 1 ? $one : $more);
        $parts = [];
        if ($use['marks']) {
            $parts[] = $many($use['marks'], 'mark', 'marks') . ' for ' . $many($use['students'], 'student', 'students');
        }
        if ($use['notes']) {
            $parts[] = $many($use['notes'], 'lesson note', 'lesson notes');
        }
        if ($use['lessons']) {
            $parts[] = $many($use['lessons'], 'timetable lesson', 'timetable lessons');
        }
        $last = array_pop($parts);
        return $parts ? implode(', ', $parts) . ' and ' . $last : (string) $last;
    }

    /** The question asked before a subject is removed. Null when there is no such subject. */
    function subject_remove_question(PDO $pdo, int $subjectId): ?string
    {
        $st = $pdo->prepare('SELECT TRIM(s.subject) AS subject, TRIM(c.class) AS class FROM subjects s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ? AND s.status <> 3');
        $st->execute([$subjectId]);
        if (!($s = $st->fetch(PDO::FETCH_ASSOC))) {
            return null;
        }
        $use = subject_use($pdo, $subjectId);
        $has = subject_use_text($use);
        return "Remove {$s['subject']} from " . ($s['class'] ?: 'its class') . '?'
            . ($has === '' ? ' Nothing is recorded under it yet.'
                : " It has $has. These are kept" . ($use['marks'] ? ' and past marks stay on report cards' : '') . ', but teachers can no longer enter marks for it.')
            . ' To bring it back later, add a subject with the same name to the same class.';
    }

    /** Brings back a removed subject of this class and name (the one with the most marks). Returns what to tell the person, or null when there is none. */
    function subject_bring_back(PDO $pdo, int $classId, string $name, int $by): ?string
    {
        $st = $pdo->prepare('SELECT id, TRIM(subject) AS subject FROM subjects WHERE class_id = ? AND status = 3 AND LOWER(TRIM(subject)) = LOWER(TRIM(?)) ORDER BY id DESC');
        $st->execute([(string) $classId, $name]);
        $best = null;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $r['use'] = subject_use($pdo, (int) $r['id']);
            if ($best === null || $r['use']['marks'] > $best['use']['marks']) {
                $best = $r;
            }
        }
        if ($best === null) {
            return null;
        }
        $pdo->prepare('UPDATE subjects SET status = 1, modified_by = ? WHERE id = ?')->execute([$by, $best['id']]);
        $has = subject_use_text($best['use']);
        return $best['subject'] . ' was removed from this class before, so the old subject is back' . ($has !== '' ? ', with its ' . $has : '') . '. Please check its teacher.';
    }
}
