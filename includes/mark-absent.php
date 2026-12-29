<?php
/**
 * "Absent" (ABS) for a test or exam, in a table of its own beside the marks.
 *
 * A mark always wins: when a mark and an ABS are both there for one box, the ABS is not used. An empty box without ABS
 * stays "not typed yet".
 *
 * What an exam with ABS does to the subject is a school setting (Settings > Grading), kept in app_settings as absent_rule:
 *  - counts as empty (the start): the subject has no grade and stays out of the total, average and position, as with an
 *    empty exam box today. For terms before that rule the C.A. alone is the total, also as today;
 *  - counts as 0: the exam is 0 and the subject counts.
 * An absent C.A. adds nothing either way. A change counts from the term it was made in, so older report cards stay.
 *
 * Pages that only read work without the table; it is made when the first ABS is saved.
 */
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('absent_ensure')) {
    /** Never call this inside a transaction: making a table would end it. */
    function absent_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS mark_absences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            subject_id INT NOT NULL,
            assessment_id INT NOT NULL,
            session VARCHAR(16) NOT NULL,
            term INT NOT NULL,
            marked_by VARCHAR(150) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            UNIQUE KEY uq_box (student_id, subject_id, assessment_id, session, term),
            KEY idx_term (session, term),
            KEY idx_type (assessment_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    /** Runs a read; $none when the table is not there yet. Any other problem is not hidden: a card must never show wrong totals. */
    function absent_read(PDO $pdo, string $sql, array $args, $none = [])
    {
        try {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return $none;
            }
            throw $e;
        }
    }

    /** Everybody marked absent in one term: pupil => subject => ['exam' => bool, 'ca' => [assessment id => its name]]. */
    function absent_term(PDO $pdo, $session, $term, bool $again = false): array
    {
        static $all = [];
        $key = mb_strtolower(rtrim((string) $session)) . '|' . (int) $term;
        if (!isset($all[$key]) || $again) {
            $all[$key] = [];
            foreach (absent_read($pdo, 'SELECT a.student_id, a.subject_id, a.assessment_id, TRIM(t.assessment_type) AS name FROM mark_absences a
                    INNER JOIN assessment_types t ON t.assessment_id = a.assessment_id AND t.assessment_type IS NOT NULL
                    WHERE a.session = ? AND a.term = ? ORDER BY a.assessment_id', [(string) $session, (int) $term]) as $r) {
                $box = &$all[$key][(int) $r['student_id']][(int) $r['subject_id']];
                $box ??= ['exam' => false, 'ca' => []];
                if (strcasecmp((string) $r['name'], 'Exams') === 0) {
                    $box['exam'] = true;
                } else {
                    $box['ca'][(int) $r['assessment_id']] = (string) $r['name'];
                }
                unset($box);
            }
        }
        return $all[$key];
    }

    /** One pupil and subject: ['exam' => bool, 'ca' => [assessment id => name]]. */
    function absent_of(PDO $pdo, $studentId, $subjectId, $session, $term): array
    {
        return absent_term($pdo, $session, $term)[(int) $studentId][(int) $subjectId] ?? ['exam' => false, 'ca' => []];
    }

    /** Was this pupil absent for the exam of this subject? Then its exam mark is not missing. (A typed mark comes first: ask only when there is none.) */
    function absent_exam(PDO $pdo, $studentId, $subjectId, $session, $term): bool
    {
        return absent_of($pdo, $studentId, $subjectId, $session, $term)['exam'];
    }

    /** How many pupils of the class have ABS and no mark, per subject and assessment, for "28 of 32 done": [['subject_id', 'assessment_id', 'n'], ...]. */
    function absent_counts(PDO $pdo, array $subjectIds, $session, $term): array
    {
        $ids = implode(',', array_map('intval', $subjectIds)) ?: '0';
        return absent_read($pdo, "SELECT a.subject_id, a.assessment_id, COUNT(*) AS n FROM mark_absences a INNER JOIN subjects sb ON sb.id = a.subject_id
            INNER JOIN students s ON s.id = a.student_id AND s.status = 1 AND (s.class_id = sb.class_id OR s.`2ndClass_id` = sb.class_id)
            WHERE a.session = ? AND a.term = ? AND a.subject_id IN ($ids) AND NOT EXISTS (SELECT 1 FROM assessment_marks m
                WHERE m.student_id = a.student_id AND m.subject_id = a.subject_id AND m.assessment_id = a.assessment_id AND m.session = ? AND m.term = ?)
            GROUP BY a.subject_id, a.assessment_id", [(string) $session, (int) $term, (string) $session, (int) $term]);
    }

    /** The pupils with ABS in one column of one subject, so that copying test or homework scores leaves them alone: [student id => true]. */
    function absent_pupils(PDO $pdo, $subjectId, $assessmentId, $session, $term): array
    {
        return array_fill_keys(array_map('intval', array_column(absent_read($pdo, 'SELECT student_id FROM mark_absences WHERE subject_id = ? AND assessment_id = ? AND session = ? AND term = ?',
            [(int) $subjectId, (int) $assessmentId, (string) $session, (int) $term]), 'student_id')), true);
    }

    // ------------------------------------------------------------------ the school's rule

    /** ['from' => [[session, term, zero], ...] oldest first, 'own' => [term key => zero]] */
    function absent_rule(PDO $pdo, bool $again = false): array
    {
        static $rule = null;
        if ($rule === null || $again) {
            $rule = ['from' => [], 'own' => []];
            $r = absent_read($pdo, "SELECT value FROM app_settings WHERE name = 'absent_rule'", []);
            $v = json_decode((string) ($r[0]['value'] ?? ''), true);
            foreach (is_array($v['from'] ?? null) ? $v['from'] : [] as $f) {
                if (is_array($f) && count($f) === 3) {
                    $rule['from'][] = [(string) $f[0], (int) $f[1], !empty($f[2])];
                }
            }
            foreach (is_array($v['own'] ?? null) ? $v['own'] : [] as $k => $zero) {
                $rule['own'][(string) $k] = !empty($zero);
            }
        }
        return $rule;
    }

    /** Does an absent exam count as 0 in this term? False: it counts as empty. */
    function absent_is_zero(PDO $pdo, $session, $term): bool
    {
        $rule = absent_rule($pdo);
        $key = mb_strtolower(rtrim((string) $session)) . '|' . (int) $term;
        if (isset($rule['own'][$key])) {
            return $rule['own'][$key];
        }
        $zero = false;
        foreach ($rule['from'] as [$s, $t, $z]) {
            $order = strcasecmp(rtrim((string) $session), rtrim($s)) ?: ((int) $term <=> $t);
            if ($order >= 0) {
                $zero = $z;
            }
        }
        return $zero;
    }

    /** Saves the rule: from the current term on, or for one earlier term ($one = ['session', 'term']). Returns the sentence for the person. */
    function absent_rule_save(PDO $pdo, bool $zero, ?array $one, string $portal, int $userId, string $by): string
    {
        require_once __DIR__ . '/activity-log.php';
        require_once __DIR__ . '/admin-permissions.php';
        require_once __DIR__ . '/term-grading.php';
        admin_perm_ensure($pdo); // the settings table
        $now = $pdo->query('SELECT curr_session, term_id FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        [$session, $term] = $one ? [$one['session'], (int) $one['term']] : [trim((string) ($now['curr_session'] ?? '')), (int) ($now['term_id'] ?? 0)];
        if ($session === '' || $term < 1) {
            throw new RuntimeException('Choose the current academic year and term in Settings first.');
        }
        $key = grading_term_key($session, $term);
        $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('absent_rule', '')");
        $pdo->beginTransaction();
        try {
            $pdo->query("SELECT value FROM app_settings WHERE name = 'absent_rule' FOR UPDATE")->fetchAll(); // one person at a time
            $rule = absent_rule($pdo, true);
            $was = absent_is_zero($pdo, $session, $term);
            if ($one) {
                $rule['own'][$key] = $zero;
            } else {
                unset($rule['own'][$key]);
                $rule['from'] = array_values(array_filter($rule['from'], static fn($f) => grading_term_key($f[0], $f[1]) !== $key));
                $rule['from'][] = [$session, $term, $zero];
                usort($rule['from'], static fn($a, $b) => strcasecmp($a[0], $b[0]) ?: ($a[1] <=> $b[1]));
            }
            $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'absent_rule'")->execute([json_encode(['from' => $rule['from'], 'own' => (object) $rule['own']], JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            throw $e;
        }
        absent_rule($pdo, true);
        if ($was === $zero) {
            return 'Saved. Nothing was different.';
        }
        $word = static fn(bool $z): string => $z ? 'counts as 0' : 'counts as empty';
        $when = $one ? 'only for ' . term_words($session, $term) : 'from ' . term_words($session, $term) . ' on';
        activity_log($pdo, $portal, $userId, $by, 'Rule for absent pupils changed', activity_log_page($portal), "An absent exam (ABS), $when. Was: {$word($was)}. Now: {$word($zero)}");
        return 'Saved. An absent exam ' . $word($zero) . ', ' . $when . '.';
    }

    /** The card in Settings > Grading (and Assessments > Grading of the admins). $one: the earlier term that is shown, or null. */
    function absent_rule_card(PDO $pdo, ?array $one, string $csrf): string
    {
        require_once __DIR__ . '/term-grading.php';
        require_once __DIR__ . '/result-marks.php';
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $now = $pdo->query('SELECT curr_session, term_id FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        [$session, $term] = $one ? [$one['session'], $one['term']] : [$now['curr_session'] ?? '', $now['term_id'] ?? 0];
        $zero = absent_is_zero($pdo, $session, $term);
        $n = count(array_filter(absent_term($pdo, $session, $term), static fn($subjects) => (bool) array_filter(array_column($subjects, 'exam'))));
        $ask = ($n ? ($n === 1 ? '1 pupil has' : "$n pupils have") . ' ABS for an exam in ' . term_words($session, $term) . '. Their totals, averages and positions change. ' : '')
            . ($one ? 'This is an earlier term: parents may already have its report cards. ' : '');
        $radio = static fn(string $v, bool $on, string $label, string $help): string => '<div class="custom-control custom-radio mb-3"><input type="radio" class="custom-control-input" id="abs' . $v
            . '" name="absent" value="' . $v . '"' . ($on ? ' checked' : '') . '><label class="custom-control-label" for="abs' . $v . '"><strong>' . $label . '</strong><small class="d-block text-muted">' . $help . '</small></label></div>';
        return '<form method="post" id="absentRule"' . ($ask === '' ? '' : ' data-question="' . $h($ask . 'Do you want to change it?') . '"') . '>'
            . ($one ? '<input type="hidden" name="for" value="' . $h($one['session'] . '|' . $one['term']) . '">' : '')
            . '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="action" value="absent">'
            . '<div class="card shadow mb-4"><div class="card-body"><h5 class="card-title mb-1">Pupils who were absent (ABS)</h5>'
            . '<p class="text-muted small">On the marks pages, press ABS for a pupil who was absent for a test or exam. The report card and the broadsheet then show ABS. What should an absent exam do to the total?</p>'
            . $radio('empty', !$zero, 'Count it as empty', result_blank_waits($pdo, $session, $term)
                ? 'The subject gets no grade and stays out of the total, average and position, the same as an exam that is not typed yet.'
                : 'The same as an empty exam box. In this term an empty box leaves the C.A. alone as the subject total, with its grade, so both choices give the same marks.')
            . $radio('zero', $zero, 'Count it as 0', 'The subject total is the C.A. alone, with its grade, and it counts in the average and position.')
            . '<p class="text-muted small">An absent C.A. adds nothing to the total either way.' . ($one ? '' : ' A change counts from this term on. Earlier terms stay as they are.') . '</p>'
            . '<button class="btn btn-primary"><span class="fe fe-save mr-2" aria-hidden="true"></span>' . ($one ? 'Save for this term only' : 'Save') . '</button></div></div></form>'
            . '<script>document.getElementById("absentRule").addEventListener("submit", function (e) { var q = this.dataset.question, r = this.querySelector("[name=absent]:checked"); if (q && r && !r.defaultChecked && !confirm(q)) e.preventDefault(); });</script>';
    }

    // ------------------------------------------------------------------ saving

    /** The five things that name one box. */
    function absent_key($studentId, $subjectId, $assessmentId, $session, $term): array
    {
        return [(int) $studentId, (int) $subjectId, (int) $assessmentId, (string) $session, (int) $term];
    }

    /** Is there an ABS in this one box now? Read fresh. */
    function absent_here(PDO $pdo, $studentId, $subjectId, $assessmentId, $session, $term): bool
    {
        return (bool) absent_read($pdo, 'SELECT id FROM mark_absences WHERE student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ? LIMIT 1',
            absent_key($studentId, $subjectId, $assessmentId, $session, $term));
    }

    /** Takes the ABS out of one box; true when there was one. */
    function absent_lift(PDO $pdo, $studentId, $subjectId, $assessmentId, $session, $term): bool
    {
        $key = absent_key($studentId, $subjectId, $assessmentId, $session, $term);
        if (!absent_here($pdo, ...$key)) {
            return false;
        }
        $st = $pdo->prepare('DELETE FROM mark_absences WHERE student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ?');
        $st->execute($key);
        return $st->rowCount() > 0;
    }

    /**
     * Saves ABS for one box when the page sent "ABS" as the mark; null when it sent anything else. The caller has already
     * checked who may change these marks and whether the term is open. A mark that is there is only taken away when the
     * person said yes to that (over = the mark they saw).
     */
    function absent_save(PDO $pdo, string $portal, $userId, $userName, $studentId, $subjectId, $assessmentId, $session, $term): ?array
    {
        if (!is_string($_POST['marks'] ?? null) || strcasecmp(trim($_POST['marks']), 'ABS') !== 0) {
            return null;
        }
        require_once __DIR__ . '/mark-limit.php';
        $no = static fn(string $m, array $more = []): array => $more + ['success' => false, 'message' => $m];
        $key = absent_key($studentId, $subjectId, $assessmentId, $session, $term);
        $st = $pdo->prepare('SELECT 1 FROM subjects b INNER JOIN assessment_types t ON t.class_id = b.class_id AND t.assessment_id = ? WHERE b.id = ? AND EXISTS (SELECT 1 FROM students s WHERE s.id = ?)');
        $st->execute([$key[2], $key[1], $key[0]]);
        if (!$st->fetchColumn() || trim($key[3]) === '' || $key[4] < 1 || $key[4] > 3) {
            return $no('Some details are missing. Reload the page and try again.');
        }
        try {
            absent_ensure($pdo); // before the transaction
        } catch (PDOException $e) {
            error_log('absent_ensure: ' . $e->getMessage());
            return $no('ABS cannot be saved yet: the database needs its update. The owner does this in Settings > Database update.');
        }
        $pdo->beginTransaction();
        try {
            // Every copy of this one box, the oldest first: that is the one the pages show.
            $st = $pdo->prepare('SELECT id, mark FROM assessment_marks WHERE student_id = ? AND subject_id = ? AND assessment_id = ? AND session = ? AND term = ? ORDER BY id FOR UPDATE');
            $st->execute($key);
            $old = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($old) {
                $over = $_POST['over'] ?? '';
                if (!is_numeric($over) || round((float) $over, 2) !== round((float) reset($old), 2)) {
                    $pdo->rollBack();
                    $n = mark_num((float) reset($old));
                    return $no("There is a mark of $n here. ABS was not saved: press ABS again if the pupil was absent.", ['changed' => $n]);
                }
                if (mark_is_only_link($pdo, ...$key)) {
                    $pdo->rollBack();
                    return $no("This is the pupil's only mark in this class for that term, so taking it away would take the pupil off this list. ABS was not saved.");
                }
                $del = $pdo->prepare('DELETE FROM assessment_marks WHERE id = ?');
                foreach (array_keys($old) as $id) {
                    $del->execute([$id]);
                }
            }
            $pdo->prepare('INSERT INTO mark_absences (student_id, subject_id, assessment_id, session, term, marked_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE id = id')->execute([$key[0], $key[1], $key[2], rtrim($key[3]), $key[4], mb_substr((string) $userName, 0, 150), date('Y-m-d H:i:s')]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            error_log('absent_save: ' . $e->getMessage());
            return $no('ABS could not be saved. Please try again.');
        }
        if ($old && function_exists('activity_log')) {
            activity_log($pdo, $portal, (int) $userId, (string) $userName, 'Mark replaced by ABS', 'assessments/' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')),
                vsprintf('Pupil #%d, subject #%d, assessment #%d, %s term %d: was ', $key) . implode(', ', $old));
        }
        require_once __DIR__ . '/result-lock.php';
        result_lock_log($pdo, $portal, $userId, $userName, $studentId, $subjectId, $assessmentId, $session, $term, $old ? reset($old) : null, 'ABS');
        return ['success' => true, 'message' => 'ABS saved.'];
    }
}
