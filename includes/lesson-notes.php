<?php
/**
 * Scheme of work and lesson notes.
 *
 * Scheme of work: for each class + subject + term, what is taught in each
 * week (topic and details). It can be filled from the NERDC curriculum list
 * (includes/data/nerdc-curriculum.json). Management and the subject's
 * teacher can edit it; any teacher can read it.
 *
 * Lesson notes: a teacher writes the note for one week of one of their
 * subjects (topic taken from the scheme), then submits it. Management, or a
 * teacher named as a lesson-note reviewer, approves it or returns it with a
 * comment. The teacher gets a message in their staff inbox either way.
 *
 *   draft -> submitted -> approved
 *                      -> returned -> (edit) -> submitted ...
 *
 * Tables: scheme_of_work, lesson_notes, lesson_note_reviewers. Nothing here
 * touches result-sheet tables.
 */

require_once __DIR__ . '/assignments.php'; // asg_subjects, asg_current_term, asg_h
require_once __DIR__ . '/table-make.php';

if (!function_exists('ln_ensure')) {
    define('LN_STATUSES', ['draft' => 'Draft', 'submitted' => 'Waiting for approval', 'approved' => 'Approved', 'returned' => 'Returned for changes']);
    define('LN_STATUS_BADGE', ['draft' => 'secondary', 'submitted' => 'warning', 'approved' => 'success', 'returned' => 'danger']);
    // The parts of a lesson note, in the usual Nigerian lesson-note order.
    define('LN_SECTIONS', [
        'objectives' => ['Behavioural objectives', 'By the end of the lesson pupils should be able to…'],
        'materials' => ['Instructional materials', 'e.g. chart, flash cards, textbook page 12'],
        'previous_knowledge' => ['Previous knowledge', 'What pupils already know'],
        'introduction' => ['Introduction', 'How the lesson starts'],
        'presentation' => ['Presentation', 'Step 1… Step 2… Step 3…'],
        'evaluation' => ['Evaluation', 'Questions to check understanding'],
        'conclusion' => ['Conclusion', 'Summary of the lesson'],
        'assignment' => ['Assignment', 'Homework for the pupils'],
    ]);
    define('LN_WEEKS', 14);

    function ln_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['ln_schema_v'] ?? 0) === 1)) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS scheme_of_work (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_id INT NOT NULL,
            subject_id INT NOT NULL,
            term TINYINT NOT NULL,
            week TINYINT NOT NULL,
            topic VARCHAR(255) NOT NULL,
            details TEXT NULL,
            updated_by INT NULL,
            updated_by_type VARCHAR(20) NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_scheme_week (class_id, subject_id, term, week)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS lesson_notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_id INT NOT NULL,
            subject_id INT NOT NULL,
            teacher_id INT NOT NULL,
            session VARCHAR(16) NULL,
            term TINYINT NOT NULL,
            week TINYINT NOT NULL,
            topic VARCHAR(255) NOT NULL,
            subtopic VARCHAR(255) NULL,
            duration VARCHAR(50) NULL,
            objectives TEXT NULL, materials TEXT NULL, previous_knowledge TEXT NULL, introduction TEXT NULL,
            presentation MEDIUMTEXT NULL, evaluation TEXT NULL, conclusion TEXT NULL, assignment TEXT NULL,
            status ENUM('draft','submitted','approved','returned') NOT NULL DEFAULT 'draft',
            submitted_at DATETIME NULL,
            reviewed_by INT NULL,
            reviewer_type VARCHAR(20) NULL,
            reviewer_name VARCHAR(120) NULL,
            reviewed_at DATETIME NULL,
            review_comment TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_teacher (teacher_id),
            KEY idx_status (status),
            KEY idx_class_subject (class_id, subject_id, term, week)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS lesson_note_reviewers (
            staff_id INT NOT NULL PRIMARY KEY,
            added_by INT NULL,
            added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
        $_SESSION['ln_schema_v'] = 1;
    }

    // ---------------------------------------------------------------- scheme

    /** [week => row] for a class + subject + term. */
    function ln_scheme(PDO $pdo, int $classId, int $subjectId, int $term): array
    {
        $st = $pdo->prepare('SELECT * FROM scheme_of_work WHERE class_id = ? AND subject_id = ? AND term = ? ORDER BY week');
        $st->execute([$classId, $subjectId, $term]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['week']] = $r;
        }
        return $out;
    }

    /**
     * Save the weeks of one scheme: $topics[week] / $details[week]. A week
     * with an empty topic is removed. Returns the number of weeks kept.
     */
    function ln_scheme_save(PDO $pdo, int $classId, int $subjectId, int $term, array $topics, array $details, int $by, string $byType): int
    {
        if ($term < 1 || $term > 3) {
            throw new RuntimeException('Choose a term.');
        }
        $up = $pdo->prepare('INSERT INTO scheme_of_work (class_id, subject_id, term, week, topic, details, updated_by, updated_by_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE topic = VALUES(topic), details = VALUES(details), updated_by = VALUES(updated_by), updated_by_type = VALUES(updated_by_type)');
        $del = $pdo->prepare('DELETE FROM scheme_of_work WHERE class_id = ? AND subject_id = ? AND term = ? AND week = ?');
        $kept = 0;
        $pdo->beginTransaction();
        try {
            for ($w = 1; $w <= LN_WEEKS; $w++) {
                $topic = mb_substr(trim((string) ($topics[$w] ?? '')), 0, 255);
                $det = trim((string) ($details[$w] ?? ''));
                if ($topic === '') {
                    $del->execute([$classId, $subjectId, $term, $w]);
                    continue;
                }
                $up->execute([$classId, $subjectId, $term, $w, $topic, $det !== '' ? mb_substr($det, 0, 5000) : null, $by, $byType]);
                $kept++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $kept;
    }

    /**
     * Copy one term's scheme into another subject (and/or term). By default only
     * weeks that are empty in the target are filled; with $replace the target
     * term is made identical. Returns the number of weeks written.
     */
    function ln_scheme_copy(PDO $pdo, array $from, int $fromTerm, array $to, int $toTerm, bool $replace, int $by, string $byType): int
    {
        $src = ln_scheme($pdo, (int) $from['class_id'], (int) $from['id'], $fromTerm);
        if (!$src) {
            throw new RuntimeException('There is nothing in this scheme to copy yet.');
        }
        $dst = ln_scheme($pdo, (int) $to['class_id'], (int) $to['id'], $toTerm);
        $topics = $details = [];
        $written = 0;
        for ($w = 1; $w <= LN_WEEKS; $w++) {
            $keep = $dst[$w] ?? null;
            $new = $src[$w] ?? null;
            if ($replace || !$keep) {
                $pick = $replace ? $new : ($new ?? $keep);
                if ($new && ($replace || !$keep)) {
                    $written++;
                }
            } else {
                $pick = $keep;
            }
            $topics[$w] = $pick['topic'] ?? '';
            $details[$w] = $pick['details'] ?? '';
        }
        ln_scheme_save($pdo, (int) $to['class_id'], (int) $to['id'], $toTerm, $topics, $details, $by, $byType);
        return $written;
    }

    /** Topics from the NERDC list: levels, or [subject => [[topic, items[]], ...]] for one level. */
    function ln_nerdc(?string $level = null): array
    {
        static $data = null;
        if ($data === null) {
            require_once __DIR__ . '/curriculum-arabic.php';
            $raw = @file_get_contents(__DIR__ . '/data/nerdc-curriculum.json');
            $data = $raw ? (json_decode($raw, true) ?: []) : [];
            foreach ($data as &$subjects) { // damaged lines are left out; 'left_out' says how many
                foreach ($subjects['Arabic'] ?? [] as $i => $t) {
                    $items = array_values(array_filter($t['items'] ?? [], static fn($x) => !cur_broken((string) $x)));
                    $subjects['Arabic'][$i]['left_out'] = count($t['items'] ?? []) - count($items);
                    $subjects['Arabic'][$i]['items'] = $items;
                }
            }
            unset($subjects);
        }
        return $level === null ? array_keys($data) : ($data[$level] ?? []);
    }

    // ---------------------------------------------------------- reviewers

    function ln_is_reviewer(PDO $pdo, int $staffId): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM lesson_note_reviewers WHERE staff_id = ?');
        $st->execute([$staffId]);
        return (bool) $st->fetchColumn();
    }

    function ln_reviewers(PDO $pdo): array
    {
        return $pdo->query("SELECT r.staff_id, CONCAT(s.first_name, ' ', s.last_name) AS name
                              FROM lesson_note_reviewers r JOIN staffs s ON s.id = r.staff_id ORDER BY s.first_name")->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------- notes

    function ln_get(PDO $pdo, int $id): ?array
    {
        $st = $pdo->prepare("SELECT n.*, s.subject, c.class, CONCAT(t.first_name, ' ', t.last_name) AS teacher
                               FROM lesson_notes n JOIN subjects s ON s.id = n.subject_id JOIN classes c ON c.id = n.class_id
                               LEFT JOIN staffs t ON t.id = n.teacher_id WHERE n.id = ?");
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** Filters: teacher_id, not_teacher, status, statuses[], class_id, term, session, q. */
    function ln_list(PDO $pdo, array $f = []): array
    {
        $w = ['1 = 1'];
        $p = [];
        foreach (['teacher_id' => 'n.teacher_id', 'class_id' => 'n.class_id', 'term' => 'n.term', 'subject_id' => 'n.subject_id'] as $k => $col) {
            if (!empty($f[$k])) {
                $w[] = "$col = ?";
                $p[] = (int) $f[$k];
            }
        }
        if (!empty($f['not_teacher'])) {
            $w[] = 'n.teacher_id <> ?';
            $p[] = (int) $f['not_teacher'];
        }
        if (!empty($f['status']) && isset(LN_STATUSES[$f['status']])) {
            $w[] = 'n.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['statuses'])) {
            $w[] = 'n.status IN (' . implode(',', array_fill(0, count($f['statuses']), '?')) . ')';
            $p = array_merge($p, array_values($f['statuses']));
        }
        if (!empty($f['session'])) {
            $w[] = 'n.session = ?';
            $p[] = (string) $f['session'];
        }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(n.topic LIKE ? OR n.subtopic LIKE ?)';
            $p[] = '%' . $f['q'] . '%';
            $p[] = '%' . $f['q'] . '%';
        }
        $st = $pdo->prepare("SELECT n.id, n.class_id, n.subject_id, n.teacher_id, n.session, n.term, n.week, n.topic, n.subtopic, n.status,
                    n.submitted_at, n.reviewed_at, n.updated_at, s.subject, c.class, CONCAT(t.first_name, ' ', t.last_name) AS teacher
               FROM lesson_notes n JOIN subjects s ON s.id = n.subject_id JOIN classes c ON c.id = n.class_id
               LEFT JOIN staffs t ON t.id = n.teacher_id
              WHERE " . implode(' AND ', $w) . "
              ORDER BY FIELD(n.status, 'submitted', 'returned', 'draft', 'approved'), n.session DESC, n.term DESC, n.week DESC, n.id DESC");
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Create or update a teacher's note. $submit also submits it. Returns the id. */
    function ln_save(PDO $pdo, array $post, int $teacherId, ?array $existing, bool $submit): int
    {
        if ($existing && !in_array($existing['status'], ['draft', 'returned'], true)) {
            throw new RuntimeException($existing['status'] === 'approved' ? 'This note is approved and can no longer be changed.' : 'Withdraw the note from approval before changing it.');
        }
        $subjectId = (int) ($post['subject_id'] ?? 0);
        $subject = null;
        foreach (asg_subjects($pdo, $teacherId) as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        if (!$subject) {
            throw new RuntimeException('Choose one of your subjects, or a subject of your class.');
        }
        $term = (int) ($post['term'] ?? 0);
        $week = (int) ($post['week'] ?? 0);
        if ($term < 1 || $term > 3 || $week < 1 || $week > LN_WEEKS) {
            throw new RuntimeException('Choose the term and week.');
        }
        $topic = mb_substr(trim((string) ($post['topic'] ?? '')), 0, 255);
        if ($topic === '') {
            throw new RuntimeException('Please enter the topic.');
        }
        $vals = [];
        foreach (array_keys(LN_SECTIONS) as $k) {
            $v = trim((string) ($post[$k] ?? ''));
            $vals[$k] = $v !== '' ? mb_substr($v, 0, 60000) : null;
        }
        if ($submit && ($vals['objectives'] === null || $vals['presentation'] === null)) {
            throw new RuntimeException('Fill in at least the objectives and the presentation before submitting. You can save it as a draft for now.');
        }
        $sub = mb_substr(trim((string) ($post['subtopic'] ?? '')), 0, 255);
        $dur = mb_substr(trim((string) ($post['duration'] ?? '')), 0, 50);
        $cols = ['class_id' => (int) $subject['class_id'], 'subject_id' => $subjectId, 'term' => $term, 'week' => $week, 'topic' => $topic,
            'subtopic' => $sub !== '' ? $sub : null, 'duration' => $dur !== '' ? $dur : null] + $vals;
        if ($submit) {
            $cols['status'] = 'submitted';
        }
        if ($existing) {
            $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($cols)));
            $extra = $submit ? ', submitted_at = NOW()' : '';
            $pdo->prepare("UPDATE lesson_notes SET $set$extra WHERE id = ? AND teacher_id = ?")
                ->execute(array_merge(array_values($cols), [(int) $existing['id'], $teacherId]));
            return (int) $existing['id'];
        }
        [$session] = asg_current_term($pdo);
        $cols += ['teacher_id' => $teacherId, 'session' => $session !== '' ? $session : null];
        if ($submit) {
            $cols['submitted_at'] = date('Y-m-d H:i:s');
        }
        $pdo->prepare('INSERT INTO lesson_notes (`' . implode('`, `', array_keys($cols)) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
            ->execute(array_values($cols));
        return (int) $pdo->lastInsertId();
    }

    /** Teacher's own status changes: submit / withdraw. */
    function ln_set_status(PDO $pdo, array $note, string $to): void
    {
        $from = $note['status'];
        if ($to === 'submitted' && in_array($from, ['draft', 'returned'], true)) {
            if (trim((string) $note['objectives']) === '' || trim((string) $note['presentation']) === '') {
                throw new RuntimeException('Fill in at least the objectives and the presentation before submitting.');
            }
            $st = $pdo->prepare("UPDATE lesson_notes SET status = 'submitted', submitted_at = NOW() WHERE id = ? AND status = ?");
            $st->execute([(int) $note['id'], $from]);
            if (!$st->rowCount()) {
                throw new RuntimeException('That change is not possible now.');
            }
            return;
        }
        if ($to === 'draft' && $from === 'submitted') {
            $st = $pdo->prepare("UPDATE lesson_notes SET status = 'draft', submitted_at = NULL WHERE id = ? AND status = 'submitted'");
            $st->execute([(int) $note['id']]);
            if (!$st->rowCount()) { // approved or returned a moment ago
                throw new RuntimeException('That change is not possible now.');
            }
            ln_ask_done($pdo);
            return;
        }
        throw new RuntimeException('That change is not possible now.');
    }

    /** Reviewer decision: approve, or return with a comment; tells the teacher in their inbox. */
    function ln_review(PDO $pdo, array $note, string $decision, string $comment, int $reviewerId, string $reviewerType, string $reviewerName): void
    {
        if ($reviewerType !== 'super-admin' && (int) $note['teacher_id'] === $reviewerId) {
            throw new RuntimeException('You cannot approve your own lesson note.');
        }
        $comment = trim($comment);
        if ($decision === 'approve') {
            if (!in_array($note['status'], ['submitted', 'returned'], true)) {
                throw new RuntimeException('Only a submitted note can be approved.');
            }
            $to = 'approved';
        } elseif ($decision === 'return') {
            if (!in_array($note['status'], ['submitted', 'approved'], true)) {
                throw new RuntimeException('Only a submitted or approved note can be returned.');
            }
            if ($comment === '') {
                throw new RuntimeException('Say what should be changed, so the teacher knows.');
            }
            $to = 'returned';
        } else {
            throw new RuntimeException('Choose approve or return.');
        }
        // Only the note as it was read: two heads, or the teacher, may act on it at the same time.
        $st = $pdo->prepare('UPDATE lesson_notes SET status = ?, reviewed_by = ?, reviewer_type = ?, reviewer_name = ?, reviewed_at = NOW(), review_comment = ? WHERE id = ? AND status = ? AND updated_at = ?');
        $st->execute([$to, $reviewerId, $reviewerType, mb_substr($reviewerName, 0, 120), $comment !== '' ? mb_substr($comment, 0, 5000) : null, (int) $note['id'], $note['status'], $note['updated_at']]);
        if (!$st->rowCount()) {
            throw new RuntimeException('This note was changed a moment ago. Please read it again.');
        }
        $what = $note['subject'] . ' (' . $note['class'] . '), term ' . (int) $note['term'] . ' week ' . (int) $note['week'] . ': ' . $note['topic'];
        $subject = $to === 'approved' ? 'Lesson note approved' : 'Lesson note returned for changes';
        $msg = ($to === 'approved' ? 'Your lesson note was approved' : 'Your lesson note was returned for changes')
            . ' by ' . ($reviewerName ?: 'the school') . ".\n\n" . $what . ($comment !== '' ? "\n\nComment: " . $comment : '');
        try {
            $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)')
                ->execute([(int) $note['teacher_id'], $subject, $msg]);
            require_once __DIR__ . '/push.php';
            // The inbox has the line and the comment; the phone opens the note.
            push_note($pdo, 'staff', [(int) $note['teacher_id']], $to === 'approved' ? 'Lesson note approved' : 'Lesson note returned', trim((string) $note['subject']) . ', ' . trim((string) $note['class']) . ', week ' . (int) $note['week'] . '.',
                ['staffs' => 'academics/lesson-notes.php?id=' . (int) $note['id'], 'admin' => 'academics/lesson-notes.php?id=' . (int) $note['id']], 'lesson_answer-' . (int) $note['id'], 'lesson_answer');
        } catch (PDOException $e) {
            error_log('lesson notes inbox: ' . $e->getMessage());
        }
        ln_ask_done($pdo);
    }

    /** A note was sent for approval: tells the reviewers and the owners, or with no other reviewer the admins too. Never the writer. One line for all that wait. */
    function ln_tell_ask(PDO $pdo, int $noteId): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            if (!($note = ln_get($pdo, $noteId)) || $note['status'] !== 'submitted') {
                return;
            }
            $writer = [(int) $note['teacher_id']];
            $to = array_diff(array_map('intval', $pdo->query('SELECT r.staff_id FROM lesson_note_reviewers r JOIN staffs s ON s.id = r.staff_id AND s.status = 1')->fetchAll(PDO::FETCH_COLUMN)), $writer);
            $n = (int) $pdo->query("SELECT COUNT(*) FROM lesson_notes WHERE status = 'submitted'")->fetchColumn();
            $text = [trim((string) $note['teacher']) . ': ' . trim((string) $note['subject']) . ', ' . trim((string) $note['class']) . ', week ' . (int) $note['week'] . '.' . ($n > 1 ? " $n notes are waiting." : ''), 'A teacher sent a lesson note for approval.'];
            notice($pdo, 'lesson_ask', 'staff', $to ?: array_diff(notice_admins($pdo), $writer), 'Lesson note to approve', $text,
                ['staffs' => 'academics/lesson-notes.php?tab=review', 'admin' => 'academics/lesson-notes.php?tab=review'], 'notes');
            notice_owners($pdo, 'lesson_ask', 'Lesson note to approve', $text, 'lms/lesson-notes.php?tab=review', 'notes');
        } catch (Throwable $e) {
            error_log('lesson note notice: ' . $e->getMessage());
        }
    }

    /** Takes the unread "to approve" lines back once nothing waits any more. */
    function ln_ask_done(PDO $pdo): void
    {
        require_once __DIR__ . '/notices.php';
        if (!$pdo->query("SELECT 1 FROM lesson_notes WHERE status = 'submitted' LIMIT 1")->fetchColumn()) {
            notice_drop($pdo, 'lesson_ask', 'notes');
        }
    }

    /** The school deleted a teacher's note: a line in the inbox, and on the phone. */
    function ln_tell_deleted(PDO $pdo, array $note, string $by): void
    {
        try {
            $what = trim((string) $note['subject']) . ' (' . trim((string) $note['class']) . '), term ' . (int) $note['term'] . ' week ' . (int) $note['week'] . ': ' . $note['topic'];
            $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)')
                ->execute([(int) $note['teacher_id'], 'Lesson note deleted', 'Your lesson note was deleted by ' . ($by ?: 'the school') . ".\n\n" . $what]);
            require_once __DIR__ . '/push.php';
            push_staff_inbox($pdo, [(int) $note['teacher_id']], 'lesson_answer', 'Lesson note deleted', trim((string) $note['subject']) . ', ' . trim((string) $note['class']) . ', week ' . (int) $note['week'] . '.');
        } catch (Throwable $e) {
            error_log('lesson note deleted inbox: ' . $e->getMessage());
        }
    }

    /** Teachers delete their own unapproved notes; management ($any) can delete any note. */
    function ln_delete(PDO $pdo, array $note, bool $any = false): void
    {
        if (!$any && !in_array($note['status'], ['draft', 'returned'], true)) {
            throw new RuntimeException($note['status'] === 'approved' ? 'An approved note cannot be deleted.' : 'Withdraw the note from approval before deleting it.');
        }
        $pdo->prepare('DELETE FROM lesson_notes WHERE id = ?')->execute([(int) $note['id']]);
        ln_ask_done($pdo);
    }
    // ---------------------------------------------------------------- weekly check

    /** The week of the term today falls in (from Settings > Academic years), or 1. */
    function ln_current_week(PDO $pdo, string $session, int $term): int
    {
        try {
            $st = $pdo->prepare('SELECT start_date FROM academic_terms WHERE session = ? AND term_id = ?');
            $st->execute([$session, $term]);
            $start = $st->fetchColumn();
        } catch (PDOException $e) {
            $start = false;
        }
        if (!$start || ($t = strtotime((string) $start)) === false || $t > time()) {
            return 1;
        }
        return max(1, min(LN_WEEKS, intdiv((int) floor((time() - $t) / 86400), 7) + 1));
    }

    /**
     * Every active subject of an active class with its active teacher (teacher_ids: all of them) and the lesson note (if any) for one
     * term and week of a session: status is 'missing' when nothing was written.
     */
    function ln_week_check(PDO $pdo, string $session, int $term, int $week): array
    {
        $subs = $pdo->query("SELECT s.id AS subject_id, s.subject, c.class,
                    COALESCE((SELECT a.teacher_id FROM assigned_subjects a JOIN staffs t ON t.id = a.teacher_id AND t.status = 1 WHERE a.subject_id = s.id ORDER BY a.id LIMIT 1),
                             (SELECT t.id FROM staffs t WHERE t.id = s.assigned AND t.status = 1)) AS teacher_id,
                    (SELECT GROUP_CONCAT(t.id) FROM staffs t WHERE t.status = 1 AND (t.id = s.assigned OR t.id IN (SELECT a.teacher_id FROM assigned_subjects a WHERE a.subject_id = s.id))) AS teacher_ids
               FROM subjects s JOIN classes c ON c.id = s.class_id AND c.status = 1 WHERE s.status = 1 ORDER BY c.class, s.subject")->fetchAll(PDO::FETCH_ASSOC);
        $names = [];
        foreach ($pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) FROM staffs")->fetchAll(PDO::FETCH_NUM) as [$i, $n]) {
            $names[(int) $i] = $n;
        }
        $st = $pdo->prepare("SELECT id, subject_id, status, topic FROM lesson_notes
                              WHERE term = ? AND week = ? AND (session = ? OR session IS NULL OR session = '')
                              ORDER BY FIELD(status, 'approved', 'submitted', 'returned', 'draft'), id DESC");
        $st->execute([$term, $week, $session]);
        $notes = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $n) {
            $notes[(int) $n['subject_id']] ??= $n;
        }
        foreach ($subs as &$r) {
            $r['subject'] = trim((string) $r['subject']);
            $r['class'] = trim((string) $r['class']);
            $n = $notes[(int) $r['subject_id']] ?? null;
            $r['teacher_id'] = $r['teacher_id'] ? (int) $r['teacher_id'] : null;
            $r['teacher_ids'] = array_map('intval', array_filter(explode(',', (string) $r['teacher_ids'])));
            $r['teacher'] = $r['teacher_id'] ? ($names[$r['teacher_id']] ?? '') : '';
            $r['note_id'] = $n ? (int) $n['id'] : null;
            $r['status'] = $n ? $n['status'] : ($r['teacher_id'] ? 'missing' : 'no_teacher');
            $r['topic'] = $n['topic'] ?? '';
        }
        return $subs;
    }

    /**
     * Inbox reminder to each teacher whose note for the week is missing, a draft or returned, once a day for the same week.
     * $admin: staff id of the admin who sends it, who is left out. Returns [teachers reminded, teachers already reminded today].
     */
    function ln_remind_week(PDO $pdo, string $session, int $term, int $week, string $from, int $admin = 0): array
    {
        $by = [];
        foreach (ln_week_check($pdo, $session, $term, $week) as $r) {
            if (in_array($r['status'], ['missing', 'draft', 'returned'], true)) {
                foreach (array_diff($r['teacher_ids'], [$admin]) as $tid) {
                    $by[$tid][] = $r['subject'] . ' (' . $r['class'] . ')' . ($r['status'] === 'missing' ? '' : ' – ' . strtolower(LN_STATUSES[$r['status']]));
                }
            }
        }
        $title = "Lesson notes for term $term, week $week";
        $st = $pdo->prepare('SELECT DISTINCT staff_id FROM staff_messages WHERE subject = ? AND created_at >= CURDATE()');
        $st->execute([$title]);
        $new = array_diff_key($by, array_flip($st->fetchAll(PDO::FETCH_COLUMN)));
        $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)');
        foreach ($new as $tid => $list) {
            $ins->execute([$tid, $title,
                "Please write and submit your lesson notes for term $term, week $week:\n\n- " . implode("\n- ", $list) . "\n\n" . ($from !== '' ? "– $from" : '')]);
        }
        require_once __DIR__ . '/push.php';
        push_staff_inbox($pdo, array_keys($new), 'lesson_answer', 'Lesson notes due', "Your lesson notes for week $week are not in yet.");
        return [count($new), count($by) - count($new)];
    }
}
