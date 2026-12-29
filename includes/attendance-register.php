<?php
/**
 * Late and Excused, and the attendance register of a class.
 *
 * The attendance table only knows Present and Absent, and every count in Rinda is made from it. So a late pupil is kept there
 * as Present and an excused pupil as Absent; attendance_notes says that it was late or excused, and why. Nothing else changes.
 *
 * A note counts only while it agrees with the mark beside it. Pages that read work without the table: then nobody is late or excused.
 */
declare(strict_types=1);

if (!function_exists('att_notes_ready')) {
    /** What a teacher can choose => how the attendance table keeps it. */
    define('ATT_STATES', ['Present' => 'Present', 'Late' => 'Present', 'Absent' => 'Absent', 'Excused' => 'Absent']);
    /** Longest reason, in letters. */
    define('ATT_REASON_MAX', 120);

    /** Is the table there? Asked once for each page. */
    function att_notes_ready(PDO $pdo, bool $again = false): bool
    {
        static $ok = null;
        if ($ok === null || $again) {
            try {
                $pdo->query('SELECT 1 FROM attendance_notes LIMIT 1');
                $ok = true;
            } catch (PDOException $e) {
                $ok = false; // nobody was marked late or excused yet
            }
        }
        return $ok;
    }

    /** Makes the table. Call it before a transaction begins: making a table ends one. */
    function att_notes_ensure(PDO $pdo): void
    {
        if (att_notes_ready($pdo)) {
            return;
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            class_id INT NOT NULL,
            `date` DATE NOT NULL,
            kind VARCHAR(10) NOT NULL,
            reason VARCHAR(200) NOT NULL DEFAULT '',
            marked_by INT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uq_mark (student_id, class_id, `date`),
            KEY idx_class (class_id, `date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        att_notes_ready($pdo, true);
    }

    /** Notes of one pupil or one class between two days: [student id][class id][date] => ['kind' => 'late', 'reason' => '...']. */
    function att_notes(PDO $pdo, string $of, int $id, string $from, string $to): array
    {
        if (!att_notes_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT student_id, class_id, `date`, kind, reason FROM attendance_notes WHERE ' . ($of === 'class' ? 'class_id' : 'student_id') . ' = ? AND `date` BETWEEN ? AND ?');
        $st->execute([$id, $from, $to]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['student_id']][(int) $r['class_id']][$r['date']] = ['kind' => (string) $r['kind'], 'reason' => (string) $r['reason']];
        }
        return $out;
    }

    /** Does the note belong to this mark? (A mark changed in another way leaves its note behind.) */
    function att_note_fits(string $status, ?array $note): bool
    {
        return $note !== null && (ATT_STATES[ucfirst($note['kind'])] ?? '') === $status;
    }

    /** Present, Late, Absent or Excused. */
    function att_state(string $status, ?array $note): string
    {
        return att_note_fits($status, $note) ? ucfirst($note['kind']) : $status;
    }

    function att_reason(string $status, ?array $note): string
    {
        return att_note_fits($status, $note) ? $note['reason'] : '';
    }

    /** A typed reason as one short line. */
    function att_reason_clean($v): string
    {
        $v = is_string($v) ? (string) preg_replace('/[\s\p{C}]+/u', ' ', $v) : ''; // '' as well when it is not proper text
        return rtrim(mb_substr(trim($v), 0, ATT_REASON_MAX));
    }

    /** Keeps what goes with a mark, or takes away what no longer belongs to it. Inside the transaction that saves the mark. */
    function att_note_save(PDO $pdo, int $studentId, int $classId, string $date, string $state, string $reason, int $by): void
    {
        static $put = null, $drop = null;
        if ($state === 'Present' || ($state === 'Absent' && $reason === '')) {
            if (att_notes_ready($pdo)) {
                $drop = $drop ?? $pdo->prepare('DELETE FROM attendance_notes WHERE student_id = ? AND class_id = ? AND `date` = ?');
                $drop->execute([$studentId, $classId, $date]);
            }
            return;
        }
        $put = $put ?? $pdo->prepare('INSERT INTO attendance_notes (student_id, class_id, `date`, kind, reason, marked_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE kind = VALUES(kind), reason = VALUES(reason), marked_by = VALUES(marked_by), created_at = VALUES(created_at)');
        $put->execute([$studentId, $classId, $date, strtolower($state), $reason, $by, date('Y-m-d H:i:s')]);
    }

    /** With a cleared day its notes go too. Inside the same transaction. */
    function att_notes_clear(PDO $pdo, int $classId, string $date): void
    {
        if (att_notes_ready($pdo)) {
            $pdo->prepare('DELETE FROM attendance_notes WHERE class_id = ? AND `date` = ?')->execute([$classId, $date]);
        }
    }

    /** The colour of a badge or a word: success, warning, danger, info. */
    function att_tone(string $state): string
    {
        return ['Present' => 'success', 'Late' => 'warning', 'Absent' => 'danger', 'Excused' => 'info'][$state] ?? 'secondary';
    }

    /** "30 present (2 late), 4 absent (1 excused)". $n: how many of each state. */
    function att_count_text(array $n): string
    {
        $late = $n['Late'] ?? 0;
        $excused = $n['Excused'] ?? 0;
        return (($n['Present'] ?? 0) + $late) . ' present' . ($late ? " ($late late)" : '') . ', ' . (($n['Absent'] ?? 0) + $excused) . ' absent' . ($excused ? " ($excused excused)" : '');
    }

    // ---------- The register ----------

    /** Terms with dates, oldest first: [['session', 'term_id', 'start_date', 'end_date', 'name'], ...]. */
    function areg_terms(PDO $pdo): array
    {
        try {
            $rows = $pdo->query("SELECT session, term_id, start_date, end_date FROM academic_terms WHERE start_date > '1000-01-01' AND end_date >= start_date ORDER BY start_date")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return []; // the dates are not set up on this database
        }
        foreach ($rows as $i => $t) {
            $rows[$i]['name'] = ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][(int) $t['term_id']] ?? 'Term ' . (int) $t['term_id']) . ' ' . $t['session'];
        }
        return $rows;
    }

    /** The term most of these days belong to, or null. */
    function areg_term_of(array $terms, string $from, string $to): ?array
    {
        $best = null;
        $most = 0;
        foreach ($terms as $t) {
            $days = (strtotime(min($to, $t['end_date'])) - strtotime(max($from, $t['start_date']))) / 86400 + 1;
            if ($days > $most) {
                $most = $days;
                $best = $t;
            }
        }
        return $best;
    }

    /**
     * Every day between two dates: [date => why the school is closed, '' on a school day, null when no term covers the day and it is not known].
     * Closed: Saturday and Sunday, a holiday in the school calendar, and the days between two terms.
     */
    function areg_days(PDO $pdo, array $terms, string $from, string $to): array
    {
        $holidays = [];
        try {
            $st = $pdo->prepare("SELECT title, start_date, COALESCE(end_date, start_date) AS end_date FROM academic_calendar
                WHERE event_type = 'holiday' AND start_date <= ? AND COALESCE(end_date, start_date) >= ? ORDER BY start_date");
            $st->execute([$to, $from]);
            $holidays = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // no calendar on this database
        }
        $out = [];
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $n = (int) date('N', strtotime($d));
            $why = $n > 5 ? ($n === 6 ? 'Saturday' : 'Sunday') : '';
            foreach ($holidays as $h) {
                if ($d >= $h['start_date'] && $d <= $h['end_date']) {
                    $why = trim((string) $h['title']) ?: 'Holiday';
                }
            }
            if ($why === '') {
                $before = $after = $in = false;
                foreach ($terms as $t) {
                    $in = $in || ($d >= $t['start_date'] && $d <= $t['end_date']);
                    $before = $before || $t['end_date'] < $d;
                    $after = $after || $t['start_date'] > $d;
                }
                $why = $in ? '' : ($before && $after ? 'Between two terms' : null);
            }
            $out[$d] = $why;
        }
        return $out;
    }

    /** b = boys, g = girls, x = not written on the pupil's record. */
    function areg_sex(?string $gender): string
    {
        return ['m' => 'b', 'b' => 'b', 'f' => 'g', 'g' => 'g'][strtolower(substr(trim((string) $gender), 0, 1))] ?? 'x';
    }

    /**
     * The register of one class. The marks are those made in this class, so a pupil who moved or left still stands in the months
     * spent here. Pupils of the class who have no mark yet are listed when the period is still running.
     *
     * 'days' => areg_days(), 'pupils' => [id => name, admission_no, sex, note, marks [date => state], reasons [date => text], n [state => days]],
     * 'opened' => dates with marks, 'unmarked' => school days of the term without marks, 'groups' => [b|g|x|all => pupils, marks, n, days [date => n]]
     */
    function areg_build(PDO $pdo, int $classId, string $from, string $to): array
    {
        $today = date('Y-m-d');
        $zero = ['Present' => 0, 'Late' => 0, 'Absent' => 0, 'Excused' => 0];
        $st = $pdo->prepare('SELECT student_id, date, status FROM attendance WHERE class_id = ? AND date BETWEEN ? AND ? ORDER BY id');
        $st->execute([$classId, $from, $to]);
        $marks = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $marks[(int) $r['student_id']][$r['date']] = (string) $r['status']; // the newest, should a day have been saved twice
        }
        $notes = $marks ? att_notes($pdo, 'class', $classId, $from, $to) : [];

        $people = [];
        $cols = "SELECT s.id, TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, ''))) AS name, s.admission_no, s.gender, s.status, s.class_id, s.`2ndClass_id` AS second, TRIM(c.class) AS class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE ";
        foreach (array_chunk(array_keys($marks), 500) as $ids) {
            $st = $pdo->prepare($cols . 's.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            $people += array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        }
        if ($today >= $from && $today <= $to) {
            $st = $pdo->prepare($cols . 's.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)');
            $st->execute([$classId, $classId]);
            $people += array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        }
        foreach (array_diff_key($marks, $people) as $id => $x) {
            $people[$id] = ['id' => $id, 'name' => 'Pupil no longer on record', 'admission_no' => '', 'gender' => '', 'status' => 1, 'class_id' => $classId, 'second' => 0, 'class' => ''];
        }
        uasort($people, static fn($a, $b) => strcasecmp($a['name'], $b['name']) ?: $a['id'] <=> $b['id']);

        $pupils = $opened = [];
        $groups = [];
        foreach (['b', 'g', 'x', 'all'] as $g) {
            $groups[$g] = ['pupils' => 0, 'marks' => 0, 'n' => $zero, 'days' => []];
        }
        foreach ($people as $id => $p) {
            $id = (int) $id;
            $here = (int) $p['class_id'] === $classId || (int) $p['second'] === $classId;
            $one = ['name' => $p['name'], 'admission_no' => trim((string) $p['admission_no']), 'sex' => areg_sex($p['gender']),
                'note' => (int) $p['status'] !== 1 ? 'No longer active' : ($here ? '' : ((string) $p['class'] !== '' ? 'Now in ' . $p['class'] : 'No longer in this class')),
                'marks' => [], 'reasons' => [], 'n' => $zero, 'marked' => count($marks[$id] ?? [])];
            foreach ([$one['sex'], 'all'] as $g) {
                $groups[$g]['pupils']++;
                $groups[$g]['marks'] += $one['marked'];
            }
            $mine = $marks[$id] ?? [];
            ksort($mine);
            foreach ($mine as $d => $status) {
                $note = $notes[$id][$classId][$d] ?? null;
                $state = att_state($status, $note);
                $one['marks'][$d] = $state;
                if (($why = att_reason($status, $note)) !== '') {
                    $one['reasons'][$d] = $why;
                }
                $one['n'][$state]++;
                $opened[$d] = true;
                foreach ([$one['sex'], 'all'] as $g) {
                    $groups[$g]['n'][$state]++;
                    $groups[$g]['days'][$d] = $groups[$g]['days'][$d] ?? $zero;
                    $groups[$g]['days'][$d][$state]++;
                }
            }
            $pupils[$id] = $one;
        }
        ksort($opened);
        if (!$groups['x']['pupils']) {
            unset($groups['x']);
        }
        $terms = areg_terms($pdo);
        $days = areg_days($pdo, $terms, $from, $to);
        $inTerm = static function (string $d) use ($terms): bool {
            foreach ($terms as $t) {
                if ($d >= $t['start_date'] && $d <= $t['end_date']) {
                    return true;
                }
            }
            return false;
        };
        return ['days' => $days, 'pupils' => $pupils, 'opened' => array_keys($opened), 'groups' => $groups,
            'unmarked' => array_values(array_filter(array_keys($days), static fn($d) => $days[$d] === '' && $d < $today && !isset($opened[$d]) && $inTerm($d)))];
    }

    /** Came to school, late or not. */
    function areg_came(array $n): int
    {
        return $n['Present'] + $n['Late'];
    }

    function areg_away(array $n): int
    {
        return $n['Absent'] + $n['Excused'];
    }

    /** "95%", or '' without marks. */
    function areg_percent(array $n): string
    {
        $all = array_sum($n);
        return $all ? round(areg_came($n) / $all * 100) . '%' : '';
    }

    /** Pupils in school on an ordinary day: "31.5". */
    function areg_average(array $n, int $opened): string
    {
        return $opened ? rtrim(rtrim(number_format(areg_came($n) / $opened, 1, '.', ''), '0'), '.') : '';
    }

    /** The class teacher at that time: the name kept with a past term, else today's. */
    function areg_teacher(PDO $pdo, int $classId, string $from, string $to): string
    {
        require_once __DIR__ . '/result-class.php';
        require_once __DIR__ . '/result-teacher.php';
        $t = areg_term_of(areg_terms($pdo), $from, $to);
        $past = $t && $t['end_date'] < date('Y-m-d');
        try {
            $now = class_teacher_live($pdo, [$classId])[$classId][1]['name'] ?? '';
            return $past || $now === '' ? result_class_teacher_name($pdo, $classId, 1, $t['session'] ?? '', $t['term_id'] ?? 0, true) : $now;
        } catch (PDOException $e) {
            return '';
        }
    }
}
