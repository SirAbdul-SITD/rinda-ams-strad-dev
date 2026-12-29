<?php
/**
 * Assignments (homework): a teacher sets work for one of their subjects,
 * parents of that class see it (and are emailed), the teacher records each
 * pupil's score, and can copy the scores into one C.A. column of the result
 * sheet (assessment_marks), scaled to that column's marks. The copy is opt-in
 * and only fills empty marks; replacing an existing mark is a separate,
 * per-pupil choice (asg_ca_replace). assessment_types is only read.
 *
 * Tables
 *   assignments        the work: class, subject, teacher, due date, max score,
 *                      session + term it belongs to, optional attachment,
 *                      optional C.A. column (assessment_types.assessment_id)
 *   assignment_scores  one row per pupil: status (done/late/missing/excused),
 *                      score, comment
 *   assignment_submissions  work a parent or the student handed in online: one
 *                      file (and note) per pupil, replaceable until it is marked;
 *                      an answer typed on the page is kept as a .txt file
 *
 * Attachments are stored under super-admin/lms/uploads/assignments/ and are
 * only served through pages that check who is asking (asg_stream).
 */

require_once __DIR__ . '/lms-materials.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('asg_ensure')) {
    /** Longest answer a student may type, in letters. */
    define('ASG_TYPED_MAX', 20000);
    define('ASG_MAX_BYTES', 20 * 1024 * 1024);
    define('ASG_STATUSES', ['done' => 'Handed in', 'late' => 'Handed in late', 'missing' => 'Not handed in', 'excused' => 'Excused']);

    function asg_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['asg_schema_v'] ?? 0) === 2)) {
            return;
        }
        $has = function (string $col) use ($pdo): bool {
            $st = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assignments' AND COLUMN_NAME = ?");
            $st->execute([$col]);
            return (bool) $st->fetchColumn();
        };
        foreach ([
            'session' => 'VARCHAR(16) NULL', 'term' => 'INT NULL', 'ca_assessment_id' => 'INT NULL',
            'attachment_name' => 'VARCHAR(255) NULL', 'notified_at' => 'DATETIME NULL',
        ] as $col => $def) {
            if (!$has($col)) {
                $pdo->exec("ALTER TABLE assignments ADD COLUMN `$col` $def");
            }
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS assignment_scores (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            status ENUM('done','late','missing','excused') NULL,
            score DECIMAL(6,2) NULL,
            comment VARCHAR(500) NULL,
            marked_by INT NULL,
            marked_at DATETIME NULL,
            UNIQUE KEY uq_asg_student (assignment_id, student_id),
            KEY idx_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS assignment_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            parent_id INT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_name VARCHAR(255) NULL,
            note VARCHAR(500) NULL,
            submitted_at DATETIME NOT NULL,
            UNIQUE KEY uq_asg_sub (assignment_id, student_id),
            KEY idx_sub_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
        $_SESSION['asg_schema_v'] = 2;
    }

    function asg_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** The current session ("2024/2025") and term number from Settings. */
    function asg_current_term(PDO $pdo): array
    {
        try {
            $r = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $r = null;
        }
        return [(string) ($r['curr_session'] ?? ''), (int) ($r['term_id'] ?? 0)];
    }

    /**
     * Subjects (with their class) a teacher teaches; all subjects when $staffId
     * is null. A teacher is linked either in assigned_subjects (staff portal)
     * or as subjects.assigned (Academics > Subjects); either counts. Class teachers
     * also get every subject of their class, as on the marks pages; $taughtOnly leaves those out.
     */
    function asg_subjects(PDO $pdo, ?int $staffId, bool $taughtOnly = false): array
    {
        $sql = 'SELECT s.id, s.subject, s.class_id, c.class FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.status = 1';
        $p = [];
        if ($staffId !== null) {
            $sql .= ' AND (s.assigned = ? OR EXISTS (SELECT 1 FROM assigned_subjects a WHERE a.subject_id = s.id AND a.teacher_id = ?)'
                . ($taughtOnly ? ')' : ' OR EXISTS (SELECT 1 FROM assigned_classes ac WHERE ac.class_id = s.class_id AND ac.teacher_id = ?))');
            $p = $taughtOnly ? [$staffId, $staffId] : [$staffId, $staffId, $staffId];
        }
        $st = $pdo->prepare($sql . ' ORDER BY c.class, s.subject');
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** The teacher of a subject (assigned_subjects first, then subjects.assigned), or null. */
    function asg_subject_teacher(PDO $pdo, int $subjectId): ?int
    {
        $st = $pdo->prepare('SELECT COALESCE((SELECT a.teacher_id FROM assigned_subjects a JOIN staffs t ON t.id = a.teacher_id WHERE a.subject_id = s.id ORDER BY a.id LIMIT 1),
                                             (SELECT t.id FROM staffs t WHERE t.id = s.assigned)) FROM subjects s WHERE s.id = ?');
        $st->execute([$subjectId]);
        $t = $st->fetchColumn();
        return $t ? (int) $t : null;
    }

    /** C.A. columns (not exams) of a class: [assessment_id => "C.A 1 (10 marks)"]. */
    function asg_ca_columns(PDO $pdo, int $classId): array
    {
        $st = $pdo->prepare("SELECT assessment_id, assessment_type, marks FROM assessment_types
                              WHERE class_id = ? AND assessment_type NOT LIKE '%exam%' ORDER BY assessment_id");
        $st->execute([$classId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['assessment_id']] = ['name' => (string) $r['assessment_type'], 'marks' => (float) $r['marks']];
        }
        return $out;
    }

    /** One assignment with subject, class and teacher names. */
    function asg_get(PDO $pdo, int $id): ?array
    {
        $st = $pdo->prepare("SELECT a.*, s.subject, c.class, CONCAT(t.first_name, ' ', t.last_name) AS teacher
                               FROM assignments a JOIN subjects s ON s.id = a.subject_id JOIN classes c ON c.id = a.class_id
                               LEFT JOIN staffs t ON t.id = a.teacher_id WHERE a.id = ?");
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** Assignments with marking progress. Filters: teacher_id, class_id, subject_id, q, for_teacher (set by them, or in a subject they teach now). */
    function asg_list(PDO $pdo, array $f = []): array
    {
        $where = ['1 = 1'];
        $p = [];
        foreach (['teacher_id' => 'a.teacher_id', 'class_id' => 'a.class_id', 'subject_id' => 'a.subject_id'] as $k => $col) {
            if (!empty($f[$k])) {
                $where[] = "$col = ?";
                $p[] = (int) $f[$k];
            }
        }
        if (!empty($f['for_teacher'])) {
            $where[] = '(a.teacher_id = ? OR s.assigned = ? OR EXISTS (SELECT 1 FROM assigned_subjects x WHERE x.subject_id = s.id AND x.teacher_id = ?))';
            array_push($p, (int) $f['for_teacher'], (int) $f['for_teacher'], (int) $f['for_teacher']);
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = 'a.title LIKE ?';
            $p[] = '%' . $f['q'] . '%';
        }
        $st = $pdo->prepare("SELECT a.*, s.subject, c.class, CONCAT(t.first_name, ' ', t.last_name) AS teacher,
                    (SELECT COUNT(*) FROM students st WHERE (st.class_id = a.class_id OR st.`2ndClass_id` = a.class_id) AND st.status = 1) AS pupils,
                    (SELECT COUNT(*) FROM assignment_scores x WHERE x.assignment_id = a.id AND (x.score IS NOT NULL OR (x.marked_at IS NOT NULL AND (x.status IS NOT NULL OR x.comment IS NOT NULL)))) AS marked,
                    (SELECT COUNT(*) FROM assignment_submissions u WHERE u.assignment_id = a.id) AS handed_in
               FROM assignments a JOIN subjects s ON s.id = a.subject_id JOIN classes c ON c.id = a.class_id
               LEFT JOIN staffs t ON t.id = a.teacher_id
              WHERE " . implode(' AND ', $where) . ' ORDER BY a.due_date IS NULL, a.due_date DESC, a.id DESC');
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** "Due tomorrow", "Overdue by 3 days"... and a badge colour. */
    function asg_due(?string $due): array
    {
        if (!$due) {
            return ['No due date', 'secondary'];
        }
        $days = (int) floor((strtotime($due) - strtotime(date('Y-m-d'))) / 86400);
        $date = date('D j M', strtotime($due));
        if ($days < 0) {
            return ["Was due $date", 'secondary'];
        }
        if ($days === 0) {
            return ['Due today', 'danger'];
        }
        if ($days === 1) {
            return ['Due tomorrow', 'warning'];
        }
        return ["Due $date", $days <= 3 ? 'warning' : 'info'];
    }

    /**
     * Create or update an assignment. $staffId is the teacher (their subjects
     * only), or null for management (any subject; the teacher is kept, or set
     * to the subject's teacher on create). Returns the id.
     */
    function asg_save(PDO $pdo, array $post, ?array $file, ?int $staffId, ?array $existing = null): int
    {
        asg_ensure($pdo);
        $title = mb_substr(trim((string) ($post['title'] ?? '')), 0, 255);
        $desc = trim((string) ($post['description'] ?? ''));
        $subjectId = (int) ($post['subject_id'] ?? 0);
        $due = (string) ($post['due_date'] ?? '');
        $max = (int) ($post['max_score'] ?? 0);
        if ($title === '') {
            throw new RuntimeException('Please enter a title.');
        }
        if ($desc === '') {
            throw new RuntimeException('Please write what the pupils should do.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) || !strtotime($due)) {
            throw new RuntimeException('Please choose the due date.');
        }
        // Parents are emailed at once. An old assignment keeps its own date when only something else is changed.
        if ($due < date('Y-m-d') && $due !== substr((string) ($existing['due_date'] ?? ''), 0, 10)) {
            throw new RuntimeException('The due date, ' . date('j M Y', strtotime($due)) . ', has passed. Please choose today or a later date. Nothing was saved.');
        }
        if ($max < 1 || $max > 1000) {
            throw new RuntimeException('Maximum score must be between 1 and 1000.');
        }
        $subject = null;
        foreach (asg_subjects($pdo, $staffId) as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$subject) {
            throw new RuntimeException($staffId !== null ? 'Choose one of your subjects, or a subject of your class.' : 'Choose a subject.');
        }
        $classId = (int) $subject['class_id'];
        if ($existing) {
            $st = $pdo->prepare('SELECT MAX(score) AS top, COUNT(score) AS marked, (SELECT COUNT(*) FROM assignment_submissions u WHERE u.assignment_id = ?) AS handed
                                   FROM assignment_scores WHERE assignment_id = ?');
            $st->execute([(int) $existing['id'], (int) $existing['id']]);
            $work = $st->fetch(PDO::FETCH_ASSOC);
            // Moving it to another class would hide work and scores the pupils already have.
            if ($classId !== (int) $existing['class_id'] && ((int) $work['marked'] || (int) $work['handed'])) {
                throw new RuntimeException('Pupils have already handed in work or been marked for this, so its class cannot be changed. Set a new assignment for ' . $subject['class'] . ' instead.');
            }
            if ($work['top'] !== null && (float) $work['top'] > $max) {
                throw new RuntimeException('A pupil already has ' . (float) $work['top'] . ' for this, so "Marked out of" cannot be lower than that.');
            }
        }
        $ca = (int) ($post['ca_assessment_id'] ?? 0);
        if ($ca && !isset(asg_ca_columns($pdo, $classId)[$ca])) {
            throw new RuntimeException('That C.A. column does not belong to ' . $subject['class'] . '.');
        }

        $path = $existing['file_path'] ?? null;
        $name = $existing['attachment_name'] ?? null;
        $newFile = null;
        if (!empty($post['remove_attachment']) && $path) {
            $path = $name = null;
        }
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if (($problem = upload_problem($file, ASG_MAX_BYTES)) !== null) {
                throw new RuntimeException($problem);
            }
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('The file could not be uploaded. Please try again.');
            }
            try {
                $ext = lms_check_upload_name((string) $file['name']);
                $dir = lms_ensure_dir('assignments');
            } catch (Exception $e) {
                throw new RuntimeException($e->getMessage());
            }
            $newFile = 'assignments/' . uniqid('asg_', true) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . basename($newFile))) {
                throw new RuntimeException('Failed to save the attachment on the server.');
            }
            $path = $newFile;
            $name = mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
        }

        try {
            if ($existing) {
                $pdo->prepare('UPDATE assignments SET title = ?, description = ?, subject_id = ?, class_id = ?, due_date = ?, max_score = ?,
                        ca_assessment_id = ?, file_path = ?, attachment_name = ? WHERE id = ?')
                    ->execute([$title, $desc, $subjectId, $classId, $due, $max, $ca ?: null, $path, $name, (int) $existing['id']]);
                $id = (int) $existing['id'];
            } else {
                $teacher = $staffId;
                if ($teacher === null) {
                    $teacher = asg_subject_teacher($pdo, $subjectId);
                    if (!$teacher) {
                        throw new RuntimeException('No teacher is assigned to ' . $subject['subject'] . ' (' . $subject['class'] . ') yet. Assign one in Academics > Subjects first.');
                    }
                }
                [$session, $term] = asg_current_term($pdo);
                $pdo->prepare('INSERT INTO assignments (title, description, class_id, subject_id, teacher_id, due_date, max_score, session, term,
                        ca_assessment_id, file_path, attachment_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$title, $desc, $classId, $subjectId, $teacher, $due, $max, $session ?: null, $term ?: null, $ca ?: null, $path, $name]);
                $id = (int) $pdo->lastInsertId();
            }
        } catch (Throwable $e) {
            if ($newFile) {
                lms_delete_file($newFile);
            }
            throw $e;
        }
        // The old attachment is no longer used.
        if (!empty($existing['file_path']) && $existing['file_path'] !== $path) {
            lms_delete_file($existing['file_path']);
        }
        return $id;
    }

    function asg_delete(PDO $pdo, array $row): void
    {
        foreach (asg_submissions($pdo, (int) $row['id']) as $sub) {
            lms_delete_file($sub['file_path']);
        }
        $pdo->prepare('DELETE FROM assignment_submissions WHERE assignment_id = ?')->execute([(int) $row['id']]);
        $pdo->prepare('DELETE FROM assignment_scores WHERE assignment_id = ?')->execute([(int) $row['id']]);
        $pdo->prepare('DELETE FROM assignments WHERE id = ?')->execute([(int) $row['id']]);
        if (!empty($row['file_path'])) {
            lms_delete_file($row['file_path']);
        }
    }

    /** Active pupils of a class, with any score already recorded for $assignmentId. */
    function asg_sheet(PDO $pdo, array $row): array
    {
        $st = $pdo->prepare("SELECT st.id, st.admission_no, CONCAT(st.firstName, ' ', st.lastName) AS name,
                    x.status, x.score, x.comment, x.marked_at
               FROM students st LEFT JOIN assignment_scores x ON x.student_id = st.id AND x.assignment_id = ?
              WHERE (st.class_id = ? OR st.`2ndClass_id` = ?) AND st.status = 1 ORDER BY st.firstName, st.lastName");
        $st->execute([(int) $row['id'], (int) $row['class_id'], (int) $row['class_id']]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Save the score sheet. $post['score'][student], ['status'][student],
     * ['comment'][student]. With $toCa, scores are also written (scaled) into
     * the assignment's C.A. column for its session and term, but only for
     * pupils with no mark there yet. Returns [saved, copied, skipped, changed, first, missing]:
     * first = ids of pupils who had no score before, missing = ids now recorded as not handed in.
     */
    function asg_save_scores(PDO $pdo, array $row, array $post, int $markedBy, bool $toCa): array
    {
        $max = (float) $row['max_score'];
        $pupils = [];
        foreach (asg_sheet($pdo, $row) as $p) {
            $pupils[(int) $p['id']] = true;
        }
        $ca = null;
        if ($toCa) {
            $cols = asg_ca_columns($pdo, (int) $row['class_id']);
            $ca = $cols[(int) ($row['ca_assessment_id'] ?? 0)] ?? null;
            if (!$ca) {
                throw new RuntimeException('Choose a C.A. column for this assignment first (Edit).');
            }
            if (empty($row['session']) || empty($row['term'])) {
                throw new RuntimeException('This assignment has no session and term, so its scores cannot go into C.A.');
            }
            if ($why = asg_ca_closed($pdo, $row)) {
                throw new RuntimeException($why . ' Nothing was saved: untick the box about C.A. to save the homework scores only.');
            }
        }
        $up = $pdo->prepare('INSERT INTO assignment_scores (assignment_id, student_id, status, score, comment, marked_by, marked_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE status = VALUES(status), score = VALUES(score), comment = VALUES(comment),
                    marked_by = VALUES(marked_by), marked_at = VALUES(marked_at)');
        // Check every row first, so one bad score saves nothing.
        $rows = [];
        foreach (array_keys($pupils) as $sid) {
            $raw = trim(str_replace(',', '.', (string) ($post['score'][$sid] ?? '')));
            $status = (string) ($post['status'][$sid] ?? '');
            $status = isset(ASG_STATUSES[$status]) ? $status : null;
            $comment = mb_substr(trim((string) ($post['comment'][$sid] ?? '')), 0, 500);
            $score = null;
            if ($raw !== '') {
                if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > $max) {
                    throw new RuntimeException('Scores must be between 0 and ' . rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.') . '. Nothing was saved.');
                }
                $score = round((float) $raw, 2);
                $status = $status ?? 'done';
            }
            $rows[$sid] = [$status, $score, $comment];
        }
        $before = [];
        $st = $pdo->prepare('SELECT student_id, status, score, comment, marked_by FROM assignment_scores WHERE assignment_id = ?');
        $st->execute([(int) $row['id']]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $b) {
            $before[(int) $b['student_id']] = $b;
        }
        // Pupils with a new or changed score (or a new comment on a score): their parents can be told.
        $changed = $first = $missing = [];
        foreach ($rows as $sid => [$status, $score, $comment]) {
            $b = $before[$sid] ?? null;
            if ($score !== null && ($b['score'] ?? null) === null) {
                $first[] = $sid;
            } elseif ($score === null && $status === 'missing' && ($b['status'] ?? null) !== 'missing') {
                $missing[] = $sid;
            }
            $oldScore = ($b && $b['score'] !== null) ? round((float) $b['score'], 2) : null;
            if ($score !== null && ($oldScore === null || $oldScore != $score || (string) ($b['comment'] ?? '') !== $comment)) {
                $changed[$sid] = [$score, $comment];
            }
        }
        $saved = $copied = $skipped = 0;
        $caRows = $log = [];
        $pdo->beginTransaction();
        try {
            foreach ($rows as $sid => [$status, $score, $comment]) {
                // A row nobody touched stays as it is: it must not count as marked, and a pupil
                // whose work came in after this page was opened keeps their "Handed in".
                $b = $before[$sid] ?? null;
                $sameScore = $score === null ? ($b['score'] ?? null) === null : (($b['score'] ?? null) !== null && round((float) $b['score'], 2) == $score);
                $untouched = $sameScore && (string) ($b['comment'] ?? '') === $comment
                    && ($status === ($b['status'] ?? null) || ($status === null && !empty($b) && $b['marked_by'] === null));
                if (!$untouched) {
                    $up->execute([(int) $row['id'], $sid, $status, $score, $comment !== '' ? $comment : null, $markedBy]);
                }
                if ($status !== null || $score !== null || $comment !== '') {
                    $saved++;
                }
                if ($ca && $score !== null) {
                    $caRows[$sid] = round($score / $max * $ca['marks'], 2);
                }
            }
            // Fill empty only: a pupil who already has a mark in this C.A.
            // column is left alone (see asg_ca_replace to change it on purpose).
            if ($ca && $caRows) {
                $have = asg_ca_existing($pdo, $row);
                require_once __DIR__ . '/mark-absent.php';
                $have += absent_pupils($pdo, $row['subject_id'], $row['ca_assessment_id'], $row['session'], $row['term']); // ABS stays too
                $ins = $pdo->prepare('INSERT INTO assessment_marks (student_id, subject_id, class_id, session, term, assessment_id, mark) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($caRows as $sid => $mark) {
                    if (array_key_exists($sid, $have)) {
                        $skipped++;
                        continue;
                    }
                    $ins->execute([$sid, (int) $row['subject_id'], (int) $row['class_id'], (string) $row['session'], (int) $row['term'], (string) (int) $row['ca_assessment_id'], $mark]);
                    $copied++;
                    $log[] = [$sid, null, $mark];
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        asg_ca_log($pdo, $row, $log);
        return [$saved, $copied, $skipped, $changed, $first, $missing];
    }

    /** Why this person may not change C.A. marks of the assignment's (or online test's) term, or null: past terms are closed for teachers. */
    function asg_ca_closed(PDO $pdo, array $row): ?string
    {
        require_once __DIR__ . '/result-lock.php';
        return empty($row['session']) || empty($row['term']) ? null : result_lock_here($pdo, $row['class_id'], $row['session'], $row['term']);
    }

    /** "First Term 2025/2026 is a past term: ..." for the question before such marks are changed by the office; '' for the current term. */
    function asg_ca_past(PDO $pdo, array $row): string
    {
        require_once __DIR__ . '/result-lock.php';
        return !empty($row['session']) && !empty($row['term']) && result_term_past($pdo, $row['session'], $row['term'])
            ? term_words($row['session'], $row['term']) . ' is a past term: this also changes the report cards that parents already have.' : '';
    }

    /** C.A. marks of a past term changed from homework or an online test, in the activity log. $changes: [[student id, old or null, new], ...] */
    function asg_ca_log(PDO $pdo, array $row, array $changes): void
    {
        require_once __DIR__ . '/result-lock.php';
        $name = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
        foreach ($changes as [$student, $old, $new]) {
            result_lock_log($pdo, (string) ($_SESSION['portal'] ?? ''), $_SESSION['user_id'] ?? 0, $name, $student, $row['subject_id'], $row['ca_assessment_id'], $row['session'], $row['term'], $old, $new);
        }
    }

    /** [student_id => mark] already in the assignment's C.A. column for its session and term. */
    function asg_ca_existing(PDO $pdo, array $row): array
    {
        if (empty($row['ca_assessment_id']) || empty($row['session']) || empty($row['term'])) {
            return [];
        }
        $st = $pdo->prepare('SELECT student_id, MAX(mark) FROM assessment_marks
                              WHERE subject_id = ? AND session = ? AND term = ? AND assessment_id = ? GROUP BY student_id');
        $st->execute([(int) $row['subject_id'], (string) $row['session'], (int) $row['term'], (string) (int) $row['ca_assessment_id']]);
        return array_map('floatval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Pupils with a homework score whose C.A. column already holds a
     * different mark: [[id, name, score, scaled, current], ...].
     */
    function asg_ca_conflicts(PDO $pdo, array $row): array
    {
        $ca = asg_ca_columns($pdo, (int) $row['class_id'])[(int) ($row['ca_assessment_id'] ?? 0)] ?? null;
        if (!$ca || (float) $row['max_score'] <= 0) {
            return [];
        }
        $have = asg_ca_existing($pdo, $row);
        $out = [];
        foreach (asg_sheet($pdo, $row) as $p) {
            $sid = (int) $p['id'];
            if ($p['score'] === null || !array_key_exists($sid, $have)) {
                continue;
            }
            $scaled = round((float) $p['score'] / (float) $row['max_score'] * $ca['marks'], 2);
            if ($ca['marks'] > 0 && $scaled > $ca['marks']) {
                continue; // scored before "Marked out of" was lowered: it would go above the C.A.'s maximum
            }
            if (abs($scaled - $have[$sid]) >= 0.005) {
                $out[] = ['id' => $sid, 'name' => $p['name'], 'score' => (float) $p['score'], 'scaled' => $scaled, 'current' => $have[$sid]];
            }
        }
        return $out;
    }

    /**
     * Replace the C.A. mark of the chosen pupils with their (scaled) homework
     * score. Only pupils listed by asg_ca_conflicts can be changed. Returns
     * [[name, old, new], ...] for the log.
     */
    function asg_ca_replace(PDO $pdo, array $row, array $studentIds): array
    {
        if ($why = asg_ca_closed($pdo, $row)) {
            throw new RuntimeException($why);
        }
        $want = array_flip(array_map('intval', $studentIds));
        $upd = $pdo->prepare('UPDATE assessment_marks SET mark = ? WHERE student_id = ? AND subject_id = ? AND session = ? AND term = ? AND assessment_id = ?');
        $done = $log = [];
        $pdo->beginTransaction();
        try {
            foreach (asg_ca_conflicts($pdo, $row) as $c) {
                if (!isset($want[$c['id']])) {
                    continue;
                }
                $upd->execute([$c['scaled'], $c['id'], (int) $row['subject_id'], (string) $row['session'], (int) $row['term'], (string) (int) $row['ca_assessment_id']]);
                $done[] = [$c['name'], $c['current'], $c['scaled']];
                $log[] = [$c['id'], $c['current'], $c['scaled']];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        asg_ca_log($pdo, $row, $log);
        return $done;
    }

    /** Email parents of the class about a new assignment. Returns [emailed, failed, without email]. */
    function asg_email_parents(PDO $pdo, array $row, string $school): array
    {
        $st = $pdo->prepare("SELECT DISTINCT p.id, p.email, CONCAT(p.firstName, ' ', p.lastName) AS name,
                    GROUP_CONCAT(DISTINCT s.firstName ORDER BY s.firstName SEPARATOR ', ') AS kids
               FROM parent_student ps JOIN parents p ON p.id = ps.parent_id JOIN students s ON s.id = ps.student_id
              WHERE (s.class_id = ? OR s.`2ndClass_id` = ?) AND s.status = 1 AND ps.status = 1 AND COALESCE(p.status, 1) = 1 GROUP BY p.id");
        $st->execute([(int) $row['class_id'], (int) $row['class_id']]);
        $ok = $fail = $none = 0;
        $subject = 'Homework: ' . $row['title'] . ' (' . $row['subject'] . ')';
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        [$dueText] = asg_due($row['due_date'] ?? null);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
            if (!filter_var((string) $p['email'], FILTER_VALIDATE_EMAIL)) {
                $none++;
                continue;
            }
            $html = "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;color:#333'>"
                . "<div style='max-width:600px;margin:20px auto;padding:20px;border:1px solid #eee;border-radius:8px'>"
                . '<p>Dear ' . asg_h($p['name']) . ',</p>'
                . '<p>' . asg_h($row['teacher'] ?: 'The teacher') . ' has set new ' . asg_h($row['subject']) . ' homework for '
                . asg_h($row['class']) . ' (' . asg_h($p['kids']) . ').</p>'
                . '<h3 style="margin-bottom:4px">' . asg_h($row['title']) . '</h3>'
                . '<p style="color:#666;margin-top:0">' . asg_h($dueText) . ' · out of ' . (int) $row['max_score'] . '</p>'
                . '<p>' . nl2br(asg_h($row['description'])) . '</p>'
                . '<p>You can see it, and the score once it is marked, under <b>Homework</b> in the parent portal.</p>'
                . "<p style='color:#888;border-top:1px solid #eee;padding-top:10px'>" . asg_h($school) . '</p></div></body></html>';
            if (app_mail((string) $p['email'], $subject, $html, $headers)) {
                $ok++;
            } else {
                $fail++;
            }
        }
        $pdo->prepare('UPDATE assignments SET notified_at = NOW() WHERE id = ?')->execute([(int) $row['id']]);
        return [$ok, $fail, $none];
    }

    /**
     * Email each parent the new scores of their children on this assignment.
     * $changed = [student_id => [score, comment]]. Returns [sent, failed, no address].
     */
    function asg_email_marks(PDO $pdo, array $row, array $changed, string $school): array
    {
        if (!$changed) {
            return [0, 0, 0];
        }
        $ids = array_map('intval', array_keys($changed));
        $st = $pdo->prepare("SELECT p.id AS pid, p.email, CONCAT(p.firstName, ' ', p.lastName) AS name, s.id AS sid, s.firstName AS kid
               FROM parent_student ps JOIN parents p ON p.id = ps.parent_id JOIN students s ON s.id = ps.student_id
              WHERE ps.status = 1 AND COALESCE(p.status, 1) = 1 AND s.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY p.id, s.firstName');
        $st->execute($ids);
        $by = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $by[(int) $r['pid']]['p'] = $r;
            $by[(int) $r['pid']]['kids'][] = $r;
        }
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $subject = 'Homework marked: ' . trim((string) $row['title']) . ' (' . trim((string) $row['subject']) . ')';
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        $ok = $fail = $none = 0;
        foreach ($by as $x) {
            $p = $x['p'];
            if (!filter_var((string) $p['email'], FILTER_VALIDATE_EMAIL)) {
                $none++;
                continue;
            }
            $lines = '';
            foreach ($x['kids'] as $k) {
                [$score, $comment] = $changed[(int) $k['sid']];
                $lines .= '<p style="margin:8px 0"><b>' . asg_h($k['kid']) . ':</b> ' . $fmt($score) . ' / ' . (int) $row['max_score']
                    . ($comment !== '' ? '<br><span style="color:#666">Teacher: ' . asg_h($comment) . '</span>' : '') . '</p>';
            }
            $html = "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;color:#333'>"
                . "<div style='max-width:600px;margin:20px auto;padding:20px;border:1px solid #eee;border-radius:8px'>"
                . '<p>Dear ' . asg_h($p['name']) . ',</p>'
                . '<p>' . asg_h($row['teacher'] ?: 'The teacher') . ' has marked the ' . asg_h($row['subject']) . ' homework <b>' . asg_h($row['title']) . '</b> (' . asg_h($row['class']) . ').</p>'
                . $lines
                . '<p>You can see it under <b>Homework</b> in the parent portal.</p>'
                . "<p style='color:#888;border-top:1px solid #eee;padding-top:10px'>" . asg_h($school) . '</p></div></body></html>';
            if (app_mail((string) $p['email'], $subject, $html, $headers)) {
                $ok++;
            } else {
                $fail++;
            }
        }
        return [$ok, $fail, $none];
    }

    // ------------------------------------------------------------ notices

    /** "Mathematics, JSS 2" */
    function asg_where(array $row): string
    {
        return trim((string) $row['subject']) . ', ' . trim((string) $row['class']);
    }

    /** Active teachers of the homework's subject now, and who set it while they are its class teacher (or when the subject has nobody). */
    function asg_teachers(PDO $pdo, array $row): array
    {
        $st = $pdo->prepare('SELECT t.id FROM staffs t JOIN subjects s ON s.id = ? WHERE t.status = 1
                AND (t.id = s.assigned OR EXISTS (SELECT 1 FROM assigned_subjects x WHERE x.subject_id = s.id AND x.teacher_id = t.id)
                  OR (t.id = ? AND EXISTS (SELECT 1 FROM assigned_classes c WHERE c.class_id = s.class_id AND c.teacher_id = t.id)))');
        $st->execute([(int) $row['subject_id'], (int) $row['teacher_id']]);
        if (!($ids = $st->fetchAll(PDO::FETCH_COLUMN))) {
            $st = $pdo->prepare('SELECT id FROM staffs WHERE status = 1 AND id = ?');
            $st->execute([(int) $row['teacher_id']]);
            $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        return array_map('intval', $ids);
    }

    /** May this teacher see and mark it? Who set it, and the subject's present teachers. */
    function asg_teacher_can(PDO $pdo, array $row, int $staffId): bool
    {
        return (int) $row['teacher_id'] === $staffId || in_array($staffId, asg_teachers($pdo, $row), true);
    }

    /** A notice to the homework's teachers, without the admin $by who did it. */
    function asg_tell_teachers(PDO $pdo, array $row, string $kind, string $title, $body, bool $open = true, int $by = 0): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            $q = $open ? '?id=' . (int) $row['id'] : '';
            notice($pdo, $kind, 'staff', array_diff(asg_teachers($pdo, $row), [$by]), $title, $body,
                ['staffs' => 'assessments/assignments.php' . $q, 'admin' => 'academics/assignments.php' . $q], 'hw' . (int) $row['id']);
        } catch (Throwable $e) {
            error_log('homework notice to teachers: ' . $e->getMessage());
        }
    }

    /** Work came in: one line for each homework, with the number so far. */
    function asg_tell_handed_in(PDO $pdo, array $row, int $studentId): void
    {
        try {
            $st = $pdo->prepare("SELECT COUNT(*), COUNT(u.id), MAX(CASE WHEN s.id = ? THEN CONCAT(TRIM(s.firstName), ' ', TRIM(s.lastName)) END) FROM students s
                LEFT JOIN assignment_submissions u ON u.student_id = s.id AND u.assignment_id = ? WHERE s.status = 1 AND ? IN (s.class_id, s.`2ndClass_id`)");
            $st->execute([$studentId, (int) $row['id'], (int) $row['class_id']]);
            [$all, $in, $kid] = $st->fetch(PDO::FETCH_NUM);
            asg_tell_teachers($pdo, $row, 'homework_in', 'Homework handed in',
                [$row['title'] . ' (' . asg_where($row) . "): $in of $all handed in" . ($kid ? ', last ' . $kid : '') . '.', asg_where($row) . ": $in handed in so far."]);
        } catch (Throwable $e) {
            error_log('homework hand-in notice: ' . $e->getMessage()); // the work itself is saved
        }
    }

    /** Active parents of these active pupils, or of the whole class. */
    function asg_parents(PDO $pdo, array $row, ?array $ids = null): array
    {
        $st = $pdo->prepare('SELECT ps.student_id, ps.parent_id FROM parent_student ps JOIN students s ON s.id = ps.student_id JOIN parents p ON p.id = ps.parent_id
                              WHERE ps.status = 1 AND s.status = 1 AND COALESCE(p.status, 1) = 1 AND ? IN (s.class_id, s.`2ndClass_id`)');
        $st->execute([(int) $row['class_id']]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_NUM) as [$kid, $parent]) {
            if ($ids === null || in_array((int) $kid, $ids, true)) {
                $out[(int) $parent] = (int) $parent;
            }
        }
        return array_values($out);
    }

    /** The parents: a line in the bell, and on the phone when the school switched that on. */
    function asg_tell_parents(PDO $pdo, array $row, array $parents, string $title, array $body, bool $all = false): void
    {
        require_once __DIR__ . '/notices.php';
        $url = 'dashboard/assignments.php' . ($all ? '?show=all' : '') . '#hw-' . (int) $row['id'];
        $ref = 'hw' . (int) $row['id'];
        if (!$all && $row['due_date'] >= date('Y-m-d') && $row['due_date'] <= date('Y-m-d', strtotime('+3 days'))) {
            // Their bell already lists homework due in 3 days or less (parent-notify.php), so only the phone.
            notice_drop($pdo, 'homework_parent', $ref);
            push_note($pdo, 'parent', $parents, $title, $body[1], $url, 'homework_parent-' . $ref, 'homework_parent');
            return;
        }
        notice($pdo, 'homework_parent', 'parent', $parents, $title, $body, $url, $ref);
    }

    /** New homework: students and parents, and the teacher when the office set it ($byOffice: the admin's staff id, 0 for the owner). */
    function asg_tell_new(PDO $pdo, array $row, ?int $byOffice = null): void
    {
        try {
            $due = asg_due($row['due_date'])[0];
            asg_push_students($pdo, $row, 'New homework: ' . trim((string) $row['subject']), $due . ': ' . $row['title'], null, 'homework_new');
            asg_tell_parents($pdo, $row, asg_parents($pdo, $row), 'New homework', [asg_where($row) . '. ' . $due . ': ' . $row['title'], asg_where($row) . '. ' . $due . '.']);
            if ($byOffice !== null) {
                asg_tell_teachers($pdo, $row, 'duty', 'Homework set by the school', asg_where($row) . ': ' . $row['title'] . '. The school set it for you to mark.', true, $byOffice);
            }
        } catch (Throwable $e) {
            error_log('homework notice: ' . $e->getMessage());
        }
    }

    /** Homework was edited: only another due date or a new file is news, not a corrected spelling. */
    function asg_tell_changed(PDO $pdo, array $old, array $new, ?int $byOffice = null): void
    {
        try {
            if ((int) $old['class_id'] !== (int) $new['class_id']) { // now for another class
                asg_tell_cancelled($pdo, $old, asg_not_handed_in($pdo, $old));
                asg_tell_new($pdo, $new, $byOffice);
                return;
            }
            $moved = (string) $old['due_date'] !== (string) $new['due_date'];
            if ((!$moved && (!$new['file_path'] || $old['file_path'] === $new['file_path'])) || ($new['due_date'] && $new['due_date'] < date('Y-m-d'))) {
                return;
            }
            $to = asg_not_handed_in($pdo, $new);
            $due = 'due ' . date('D j M', (int) strtotime((string) $new['due_date']));
            $what = $moved ? $new['title'] . ' is now ' . $due . '.' : $new['title'] . ' has a new file.';
            $title = $moved ? 'Homework: new date' : 'Homework: new file';
            asg_push_students($pdo, $new, $title, trim((string) $new['subject']) . ': ' . $what, $to, 'homework_change');
            if ($moved) {
                asg_tell_parents($pdo, $new, asg_parents($pdo, $new, $to), $title, [asg_where($new) . ': ' . $what, asg_where($new) . ': now ' . $due . '.']);
                if ($byOffice !== null) {
                    asg_tell_teachers($pdo, $new, 'duty', $title, asg_where($new) . ': ' . $what . ' The school changed it.', true, $byOffice);
                }
            }
        } catch (Throwable $e) {
            error_log('homework change notice: ' . $e->getMessage());
        }
    }

    /** Homework was deleted. $to: the students who still had to do it, read before. Old homework goes without a word. */
    function asg_tell_cancelled(PDO $pdo, array $row, array $to, ?int $byOffice = null): void
    {
        require_once __DIR__ . '/notices.php';
        foreach (['homework_in', 'homework_change', 'homework_marked', 'homework_parent', 'duty'] as $kind) {
            notice_drop($pdo, $kind, 'hw' . (int) $row['id']); // they would open homework that is gone
        }
        if ($row['due_date'] && $row['due_date'] < date('Y-m-d')) {
            return;
        }
        asg_push_students($pdo, $row, 'Homework cancelled', trim((string) $row['subject']) . ': you do not need to do "' . $row['title'] . '".', $to, 'homework_change', false);
        if ($byOffice !== null) {
            asg_tell_teachers($pdo, $row, 'duty', 'Homework cancelled', asg_where($row) . ': the school deleted "' . $row['title'] . '".', false, $byOffice);
        }
    }

    /** Ids of the class's active pupils who have not handed it in and have no score. */
    function asg_not_handed_in(PDO $pdo, array $row): array
    {
        $in = asg_submissions($pdo, (int) $row['id']);
        $out = [];
        foreach (asg_sheet($pdo, $row) as $p) {
            if (!isset($in[(int) $p['id']]) && $p['score'] === null && !in_array($p['status'], ['done', 'late', 'excused'], true)) {
                $out[] = (int) $p['id'];
            }
        }
        return $out;
    }

    /** Marked for the first time: the students and their parents, never with the mark. Recorded as not handed in: the parents, in neutral words. */
    function asg_tell_marked(PDO $pdo, array $row, array $first, array $missing): void
    {
        try {
            if ($first) {
                asg_push_students($pdo, $row, 'Homework marked', trim((string) $row['subject']) . ': ' . $row['title'], $first, 'homework_marked');
            }
            $told = $first ? asg_parents($pdo, $row, $first) : [];
            asg_tell_parents($pdo, $row, $told, 'Homework marked', [asg_where($row) . ': ' . $row['title'], asg_where($row) . '. Open the app to see it.'], true);
            if ($missing) {
                asg_tell_parents($pdo, $row, array_diff(asg_parents($pdo, $row, $missing), $told), 'News about homework', [asg_where($row) . ': ' . $row['title'], asg_where($row) . '. Open the app to see it.'], true);
            }
        } catch (Throwable $e) {
            error_log('homework marked notice: ' . $e->getMessage());
        }
    }

    /**
     * A notice to the students who have this homework, or only to those in $ids. Nothing happens while the student portal is off.
     * Never put a mark in it. $open: the notice opens this homework, else the list.
     */
    function asg_push_students(PDO $pdo, array $row, string $title, string $body, ?array $ids, string $kind, bool $open = true): void
    {
        try {
            require_once __DIR__ . '/student-portal.php';
            if (!($classes = sp_classes($pdo))) {
                return;
            }
            $st = $pdo->prepare('SELECT s.id, s.class_id FROM students s JOIN student_accounts a ON a.student_id = s.id AND a.blocked = 0
                                  WHERE s.status = 1 AND ? IN (s.class_id, s.`2ndClass_id`)');
            $st->execute([(int) $row['class_id']]);
            $to = [];
            foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $class) {
                if (in_array((int) $class, $classes, true) && ($ids === null || in_array((int) $id, $ids, true))) {
                    $to[] = (int) $id;
                }
            }
            sp_push($pdo, $to, $title, $body, 'dashboard/homework.php' . ($open ? '#hw' . (int) $row['id'] : ''), $kind, 'hw' . (int) $row['id']);
        } catch (Throwable $e) {
            error_log('homework notice to students: ' . $e->getMessage()); // the homework itself is saved
        }
    }

    /** A parent's children (active, with a class), each with their assignments and scores. */
    function asg_parent_children(PDO $pdo, int $parentId): array
    {
        $st = $pdo->prepare("SELECT s.id, s.firstName, s.lastName, s.class_id, s.`2ndClass_id`, c.class
               FROM parent_student ps JOIN students s ON s.id = ps.student_id JOIN classes c ON c.id = s.class_id
              WHERE ps.parent_id = ? AND ps.status = 1 AND s.status = 1 ORDER BY s.firstName");
        $st->execute([$parentId]);
        $kids = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($kids as &$k) {
            $k['assignments'] = asg_for_student($pdo, $k);
        }
        return $kids;
    }

    /** The homework of one pupil ($k: id, class_id, 2ndClass_id), with their mark and what they handed in. */
    function asg_for_student(PDO $pdo, array $k): array
    {
        $q = $pdo->prepare("SELECT a.*, sb.subject, CONCAT(t.first_name, ' ', t.last_name) AS teacher, x.status AS my_status, x.score AS my_score, x.comment AS my_comment,
                    u.id AS sub_id, u.file_name AS sub_name, u.note AS sub_note, u.submitted_at AS sub_at,
                    EXISTS (SELECT 1 FROM assignment_scores z WHERE z.assignment_id = a.id AND z.marked_by IS NOT NULL) AS recorded
               FROM assignments a JOIN subjects sb ON sb.id = a.subject_id LEFT JOIN staffs t ON t.id = a.teacher_id
               LEFT JOIN assignment_scores x ON x.assignment_id = a.id AND x.student_id = ?
               LEFT JOIN assignment_submissions u ON u.assignment_id = a.id AND u.student_id = ?
              WHERE a.class_id IN (?, ?) AND (a.session IS NULL OR a.session = '' OR a.session = ? OR a.due_date >= CURDATE() OR x.id IS NOT NULL OR u.id IS NOT NULL)
              ORDER BY a.due_date < CURDATE(), CASE WHEN a.due_date < CURDATE() THEN NULL ELSE a.due_date END, a.due_date DESC, a.id DESC");
        // Homework set in an earlier year for last year's pupils of the class is not this child's.
        static $now = null; // asked once for all children
        [$session] = $now ??= asg_current_term($pdo);
        $q->execute([(int) $k['id'], (int) $k['id'], (int) $k['class_id'], (int) $k['2ndClass_id'], $session]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** True if the parent has an active child in the assignment's class. */
    function asg_parent_can_see(PDO $pdo, int $parentId, array $row): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM parent_student ps JOIN students s ON s.id = ps.student_id
                              WHERE ps.parent_id = ? AND ps.status = 1 AND s.status = 1 AND ? IN (s.class_id, s.`2ndClass_id`) LIMIT 1');
        $st->execute([$parentId, (int) $row['class_id']]);
        return (bool) $st->fetchColumn();
    }

    /** Send the attachment (caller has checked access). */
    function asg_stream(array $row, bool $download = false): void
    {
        if (empty($row['file_path'])) {
            http_response_code(404);
            echo 'This assignment has no attachment.';
            exit;
        }
        lms_stream(['file_path' => $row['file_path'], 'file_name' => $row['attachment_name'] ?: basename((string) $row['file_path']),
            'title' => $row['title'], 'type' => 'document'], $download);
    }
    // ------------------------------------------------------------ handed in online

    /** [student_id => submission row] for an assignment. */
    function asg_submissions(PDO $pdo, int $assignmentId): array
    {
        $st = $pdo->prepare('SELECT * FROM assignment_submissions WHERE assignment_id = ?');
        $st->execute([$assignmentId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['student_id']] = $r;
        }
        return $out;
    }

    function asg_submission(PDO $pdo, int $assignmentId, int $studentId): ?array
    {
        $st = $pdo->prepare('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?');
        $st->execute([$assignmentId, $studentId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** The parent's active child, if that child is in the assignment's class. */
    function asg_parent_child(PDO $pdo, int $parentId, int $studentId, array $row): ?array
    {
        $st = $pdo->prepare('SELECT s.id, s.firstName, s.lastName FROM parent_student ps JOIN students s ON s.id = ps.student_id
                              WHERE ps.parent_id = ? AND ps.status = 1 AND s.status = 1 AND s.id = ? AND ? IN (s.class_id, s.`2ndClass_id`)');
        $st->execute([$parentId, $studentId, (int) $row['class_id']]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** True once the teacher has given a score; the family can no longer change what was handed in. */
    function asg_is_marked(PDO $pdo, int $assignmentId, int $studentId): bool
    {
        $st = $pdo->prepare('SELECT score FROM assignment_scores WHERE assignment_id = ? AND student_id = ?');
        $st->execute([$assignmentId, $studentId]);
        $v = $st->fetchColumn();
        return $v !== false && $v !== null;
    }

    /**
     * Homework may only be a picture, a PDF or an office/text document (what the
     * forms offer). The shared upload check only refuses web scripts, so a family
     * could hand in a program (.scr, .vbs, .jar ...) which the teacher then
     * downloaded under the assignment's name. Returns the message to show, or null.
     */
    function asg_file_problem(?array $f): ?string
    {
        if ($f && in_array($f['error'] ?? -1, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            // Bigger than this server takes for one file (php.ini): say so, with the limit.
            return 'That file is too large. The limit is ' . upload_words(upload_most(ASG_MAX_BYTES)) . '. Please choose a smaller file. Nothing was handed in.';
        }
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
            return null; // asg_submit() reports a missing or failed upload
        }
        if ((int) $f['size'] === 0) {
            return 'This file is empty. Please choose another one. Nothing was handed in.';
        }
        $msg = 'Please hand in a photo, a PDF, or a Word, Excel, PowerPoint or text file.';
        $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
        $images = ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'avif'];
        if (!in_array($ext, $images, true) && !in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'], true)) {
            return $msg;
        }
        $mime = (string) (@(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '');
        if ($mime === '') { // the web host's open_basedir leaves out the folder where uploads arrive
            $msg = 'The server of the school cannot read photos and PDF files at the moment. Please tell the school. Nothing was handed in.';
        }
        if (in_array($ext, $images, true)) {
            $isPicture = strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml';
            // Some servers do not recognise iPhone HEIC photos.
            return ($isPicture || (in_array($ext, ['heic', 'heif', 'avif'], true) && $mime === 'application/octet-stream')) ? null : $msg;
        }
        if ($ext === 'pdf') {
            return $mime === 'application/pdf' ? null : $msg;
        }
        // Office and text files: never a program under a document's name.
        return preg_match('#^application/(x-dosexec|x-executable|x-sharedlib|x-mach-binary|x-msdownload)#', $mime) ? $msg : null;
    }

    /** A written answer (.txt) as text to show on the page, or null when the work is another kind of file. */
    function asg_typed_text(array $sub): ?string
    {
        $path = (string) ($sub['file_path'] ?? '');
        if (!preg_match('/\.txt$/i', $path) || ($abs = lms_file_abs(['file_path' => $path])) === '' || filesize($abs) > ASG_TYPED_MAX * 4) {
            return null;
        }
        $text = (string) file_get_contents($abs);
        return mb_check_encoding($text, 'UTF-8') ? $text : null;
    }

    /**
     * A parent (or the student: $parentId null) hands in or replaces a pupil's work: a file, or with $typed an
     * answer written on the page. Ticks "Handed in" (or "late") on the marking sheet when the teacher has not
     * set a status yet.
     */
    function asg_submit(PDO $pdo, array $row, int $studentId, ?int $parentId, ?array $file, string $note, string $typed = ''): void
    {
        $typed = trim(str_replace(["\r\n", "\r"], "\n", $typed));
        if (asg_is_marked($pdo, (int) $row['id'], $studentId)) {
            throw new RuntimeException('This has already been marked, so it can no longer be changed.');
        }
        $noFile = !$file || $file['error'] === UPLOAD_ERR_NO_FILE;
        if ($typed !== '') {
            if (!$noFile) {
                throw new RuntimeException('Choose a file or type the answer, not both.');
            }
            if (!mb_check_encoding($typed, 'UTF-8') || mb_strlen($typed) > ASG_TYPED_MAX) {
                throw new RuntimeException('The answer is too long. Use ' . number_format(ASG_TYPED_MAX) . ' letters at most.');
            }
        } elseif ($noFile) {
            throw new RuntimeException('Choose the file to hand in (a photo of the work, a PDF or a document).');
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The file could not be uploaded. Please try again.');
        } elseif ($file['size'] > ASG_MAX_BYTES) {
            throw new RuntimeException('The file is too large. The limit is ' . upload_words(upload_most(ASG_MAX_BYTES)) . '.');
        }
        try {
            $ext = $typed !== '' ? 'txt' : lms_check_upload_name((string) $file['name']);
            $dir = lms_ensure_dir('assignments/handed-in');
            // Pupils' work is only served through pages that check who is asking.
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "# Handed-in homework: no direct web access.\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
            }
        } catch (Exception $e) {
            throw new RuntimeException($e->getMessage());
        }
        $path = 'assignments/handed-in/' . uniqid('hw_', true) . '.' . $ext;
        $saved = $typed !== '' ? file_put_contents($dir . basename($path), $typed) === strlen($typed) : move_uploaded_file($file['tmp_name'], $dir . basename($path));
        if (!$saved) {
            lms_delete_file($path); // half a file, when the disk is full
            throw new RuntimeException('Failed to save the file on the server.');
        }
        $name = $typed !== '' ? 'Typed answer.txt' : mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
        $note = mb_substr(trim($note), 0, 500);
        $old = asg_submission($pdo, (int) $row['id'], $studentId);
        if ($note === '' && $old) {
            $note = (string) ($old['note'] ?? ''); // replacing only the file keeps the earlier note
        }
        try {
            if ($old) {
                $pdo->prepare('UPDATE assignment_submissions SET parent_id = ?, file_path = ?, file_name = ?, note = ?, submitted_at = NOW() WHERE id = ?')
                    ->execute([$parentId, $path, $name, $note !== '' ? $note : null, (int) $old['id']]);
            } else {
                $pdo->prepare('INSERT INTO assignment_submissions (assignment_id, student_id, parent_id, file_path, file_name, note, submitted_at)
                               VALUES (?, ?, ?, ?, ?, ?, NOW())')
                    ->execute([(int) $row['id'], $studentId, $parentId, $path, $name, $note !== '' ? $note : null]);
            }
        } catch (Throwable $e) {
            lms_delete_file($path);
            throw $e;
        }
        if ($old) {
            lms_delete_file($old['file_path']);
        }
        $late = $row['due_date'] && date('Y-m-d') > $row['due_date'];
        $st = $pdo->prepare('SELECT id, status FROM assignment_scores WHERE assignment_id = ? AND student_id = ?');
        $st->execute([(int) $row['id'], $studentId]);
        $sc = $st->fetch(PDO::FETCH_ASSOC);
        if (!$sc) {
            $pdo->prepare('INSERT INTO assignment_scores (assignment_id, student_id, status) VALUES (?, ?, ?)')
                ->execute([(int) $row['id'], $studentId, $late ? 'late' : 'done']);
        } elseif ($sc['status'] === null || $sc['status'] === 'missing') {
            $pdo->prepare('UPDATE assignment_scores SET status = ? WHERE id = ?')->execute([$late ? 'late' : 'done', (int) $sc['id']]);
        }
        if (!$old) { // another file for the same work is no news
            asg_tell_handed_in($pdo, $row, $studentId);
        }
    }

    /** Takes back what was handed in (only before it is marked). */
    function asg_unsubmit(PDO $pdo, array $row, int $studentId): void
    {
        if (asg_is_marked($pdo, (int) $row['id'], $studentId)) {
            throw new RuntimeException('This has already been marked, so it can no longer be removed.');
        }
        $old = asg_submission($pdo, (int) $row['id'], $studentId);
        if (!$old) {
            return;
        }
        $pdo->prepare('DELETE FROM assignment_submissions WHERE id = ?')->execute([(int) $old['id']]);
        lms_delete_file($old['file_path']);
        if (!asg_submissions($pdo, (int) $row['id'])) {
            require_once __DIR__ . '/notices.php';
            notice_drop($pdo, 'homework_in', 'hw' . (int) $row['id']);
        }
        // Undo the automatic tick only if nothing else was recorded.
        $pdo->prepare("UPDATE assignment_scores SET status = NULL WHERE assignment_id = ? AND student_id = ? AND status IN ('done','late')
                         AND score IS NULL AND (comment IS NULL OR comment = '') AND marked_by IS NULL")
            ->execute([(int) $row['id'], $studentId]);
    }

    /**
     * Send the assignment's attachment, or with ?student=ID the work handed in for that
     * pupil. The caller has already checked that the viewer may see this assignment.
     */
    function asg_stream_request(PDO $pdo, array $row): void
    {
        $sid = (int) ($_GET['student'] ?? 0);
        $download = ($_GET['download'] ?? '') === '1';
        if ($sid) {
            $sub = asg_submission($pdo, (int) $row['id'], $sid);
            if (!$sub) {
                http_response_code(404);
                echo 'Nothing was handed in for this pupil.';
                exit;
            }
            lms_stream(['file_path' => $sub['file_path'], 'file_name' => $sub['file_name'] ?: basename((string) $sub['file_path']),
                'title' => $row['title'], 'type' => 'document'], $download, true);
            return;
        }
        asg_stream($row, $download);
    }
}
