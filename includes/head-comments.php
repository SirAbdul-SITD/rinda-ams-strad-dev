<?php
/**
 * The comments on a report card: whose boxes a pupil has, and who may write the heads' comments.
 *
 * Settings > Results, "Heads' comments": class teachers write them too (how it always was, and is until the owner changes it),
 * or only the staff chosen for each comment. The owner and the admins can always write them.
 * Kept in app_settings: head_comments = {"mode": "chosen", "school_head": [staff ids], "primary_head": [...], "islamiyya_head": [...]}.
 */
if (!function_exists('head_comments')) {
    /** The heads' comments: column of result_info => who writes it. */
    define('HEAD_COMMENTS', ['school_head' => 'Head of School', 'primary_head' => 'Head of Primary', 'islamiyya_head' => 'Head of Islamiyya']);
    /** Every comment, in the order of the form for one pupil: column => its name there. */
    define('REMARK_FORM_BOXES', ['class_teacher' => "Class Teacher's Comment", 'islamiyya_teacher' => "Islamiyya Teacher's Comment", 'primary_head' => "Head Of Primary's Comment",
        'islamiyya_head' => "Head Of Islamiyya's Comment", 'school_head' => 'Head Of School Comment']);

    /** ['mode' => 'all' | 'chosen', 'school_head' => [ids], 'primary_head' => [ids], 'islamiyya_head' => [ids]] */
    function head_comments(PDO $pdo): array
    {
        static $kept = [];
        $key = spl_object_id($pdo);
        if (!isset($kept[$key])) {
            try {
                $v = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = 'head_comments'")->fetchColumn(), true);
            } catch (PDOException $e) {
                $v = null; // no settings yet
            }
            $out = ['mode' => ($v['mode'] ?? '') === 'chosen' ? 'chosen' : 'all'];
            foreach (HEAD_COMMENTS as $col => $_) {
                $out[$col] = array_values(array_unique(array_filter(array_map('intval', is_array($v[$col] ?? null) ? $v[$col] : []))));
            }
            $kept[$key] = $out;
        }
        return $kept[$key];
    }

    /** May this member of staff write this comment, as far as this setting goes? (Which pupils is asked elsewhere.) Not for the office, which always may. */
    function head_comment_may(PDO $pdo, int $staff, string $col): bool
    {
        static $admin = [];
        $s = head_comments($pdo);
        if (!isset(HEAD_COMMENTS[$col]) || $s['mode'] === 'all' || in_array($staff, $s[$col], true)) {
            return true;
        }
        if (!isset($admin[$staff])) { // an admin who is signed in as a teacher
            $st = $pdo->prepare('SELECT admin FROM staffs WHERE id = ?');
            $st->execute([$staff]);
            $admin[$staff] = (int) $st->fetchColumn() === 1;
        }
        return $admin[$staff];
    }

    /** "Written by A. Bello and the school office.": said where a teacher only reads the comment. */
    function head_comment_by(PDO $pdo, string $col): string
    {
        static $names = [];
        if (!isset($names[$col])) {
            $names[$col] = [];
            if ($ids = head_comments($pdo)[$col] ?? []) {
                $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE status = 1 AND id IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY first_name, last_name');
                $st->execute($ids);
                $names[$col] = $st->fetchAll(PDO::FETCH_COLUMN);
            }
        }
        return $names[$col] ? 'Written by ' . implode(', ', $names[$col]) . ' or the school office.' : 'Written by the school office.';
    }

    function head_comment_refused(string $col): string
    {
        return 'Not saved. Only the people chosen by the school can write the comment of the ' . HEAD_COMMENTS[$col] . '.';
    }

    /**
     * The classes in which this teacher was chosen to write a head's comment: class id => [columns]. Head of School: every class;
     * Head of Primary: nursery and primary; Head of Islamiyya: the Islamiyyah classes. Empty while class teachers write them.
     */
    function head_comment_classes(PDO $pdo, int $staff): array
    {
        $s = head_comments($pdo);
        $mine = array_filter(array_keys(HEAD_COMMENTS), static fn($c) => $s['mode'] === 'chosen' && in_array($staff, $s[$c], true));
        if (!$mine) {
            return [];
        }
        require_once __DIR__ . '/class-list.php';
        $out = [];
        foreach (class_list($pdo) as $c) {
            foreach ($mine as $col) {
                if ($col === 'school_head' || ($col === 'primary_head' ? remark_section_primary((string) $c['section']) : remark_section_islamiyya((string) $c['section']))) {
                    $out[(int) $c['id']][] = $col;
                }
            }
        }
        return $out;
    }

    /** Saves the setting. $was: head_comments_mark() of the page that was open; false when somebody else has changed it since. */
    function head_comments_set(PDO $pdo, array $new, string $was): bool
    {
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the settings table
        $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('head_comments', '')");
        $pdo->beginTransaction();
        try {
            $now = (string) $pdo->query("SELECT value FROM app_settings WHERE name = 'head_comments' FOR UPDATE")->fetchColumn();
            if (md5($now) !== $was) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare("UPDATE app_settings SET value = ? WHERE name = 'head_comments'")->execute([json_encode($new)]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    function head_comments_mark(PDO $pdo): string
    {
        try {
            return md5((string) $pdo->query("SELECT value FROM app_settings WHERE name = 'head_comments'")->fetchColumn());
        } catch (PDOException $e) {
            return md5('');
        }
    }

    // ---------- Whose boxes a pupil has

    /** A section with a Head of Primary: nursery and primary. */
    function remark_section_primary(string $section): bool
    {
        return preg_match('/nurs|prim|basic|kg|kinder|cr[eè]che|play|recept/iu', $section) && !preg_match('/second/i', $section);
    }

    function remark_section_islamiyya(string $section): bool
    {
        return stripos(trim($section), 'Islamiy') === 0;
    }

    /**
     * The comment boxes in the form of one pupil, in order: those of the pupil's own section (and second class), and any other
     * that has something in it. $student: with class_id and 2ndClass_id of that term.
     */
    function remark_form_boxes(PDO $pdo, array $student, ?array $info): array
    {
        $st = $pdo->prepare('SELECT s.section FROM classes c LEFT JOIN sections s ON s.id = c.section_id WHERE c.id = ?');
        $st->execute([(int) ($student['class_id'] ?? 0)]);
        $section = (string) $st->fetchColumn();
        $own = remark_section_islamiyya($section) ? ['islamiyya_teacher', 'islamiyya_head', 'school_head'] : ['class_teacher', 'school_head'];
        // A section whose name says nothing (not nursery, primary or secondary) keeps the Head of Primary too.
        if (remark_section_primary($section) || (!remark_section_islamiyya($section) && !preg_match('/second|junior|senior|college|high|jss|sss|\bs\.?s\b|\bj\.?s\b/i', $section))) {
            $own[] = 'primary_head';
        }
        if ((int) ($student['2ndClass_id'] ?? 0) > 0) {
            array_push($own, 'islamiyya_teacher', 'islamiyya_head');
        }
        return array_values(array_filter(array_keys(REMARK_FORM_BOXES), static fn($c) => in_array($c, $own, true) || trim((string) ($info[$c] ?? '')) !== ''));
    }

    /** The boxes of that form. $teacher: the staff id in the staff portal, null for the office. A comment a teacher may not write is shown as text. */
    function remark_form_html(PDO $pdo, array $student, ?array $info, ?int $teacher): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $was = $out = '';
        foreach (remark_form_boxes($pdo, $student, $info) as $col) {
            $text = (string) ($info[$col] ?? '');
            $name = $h(REMARK_FORM_BOXES[$col]);
            if ($teacher !== null && !head_comment_may($pdo, $teacher, $col)) {
                $out .= '<div class="col-md-12"><div class="form-group"><p class="mb-1"><strong>' . $name . '</strong></p>' . (trim($text) !== '' ? '<p class="mb-1">' . nl2br($h($text)) . '</p>' : '<p class="mb-1 text-muted">Not written yet.</p>')
                    . '<small class="text-muted">' . $h(head_comment_by($pdo, $col)) . '</small></div></div>';
                continue;
            }
            $was .= '<input type="hidden" name="was[' . $col . ']" value="' . $h($text) . '">'; // as opened, see result_remarks_merge()
            $out .= '<div class="col-md-12"><div class="form-group"><label for="' . $col . '">' . $name . '</label><textarea id="' . $col . '" name="' . $col . '" class="form-control">' . $h($text) . '</textarea></div></div>';
        }
        return $was . '<div class="modal-body"><div class="row">' . $out . '</div></div>';
    }

    /**
     * For the save pages of that form, with the pupil's lock taken: the comments that keep what is saved now, because their box was
     * not in the form or the teacher may not write them. The second value says why nothing is saved at all, or is null.
     * @return array{0: array<string, string>, 1: ?string}
     */
    function remark_form_kept(PDO $pdo, $studentId, $session, $term, array $post, ?int $teacher): array
    {
        $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ? ORDER BY id LIMIT 1');
        $st->execute([(int) $studentId, (string) $session, (string) $term]);
        $now = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $norm = static fn($v): string => is_scalar($v) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $v)) : '';
        $kept = [];
        foreach (REMARK_FORM_BOXES as $col => $_) {
            $sent = array_key_exists($col, $post);
            if ($teacher !== null && !head_comment_may($pdo, $teacher, $col)) {
                $as = $post['was'][$col] ?? null; // a form opened before the rule: a box that was not touched is no attempt to write
                if ($sent && $norm($post[$col]) !== $norm($now[$col] ?? '') && !(is_string($as) && $norm($as) === $norm($post[$col]))) {
                    return [[], head_comment_refused($col)];
                }
                $sent = false;
            }
            $as = $post['was'][$col] ?? null;
            if ($sent && is_string($as) && $norm($as) !== $norm($now[$col] ?? '') && $norm($post[$col]) !== $norm($as) && $norm($post[$col]) !== $norm($now[$col] ?? '')) {
                return [[], 'Not saved. Somebody else has changed "' . REMARK_FORM_BOXES[$col] . '" since you opened this page. Copy what you typed, open the page again and look at it first.'];
            }
            if (!$sent) {
                $kept[$col] = (string) ($now[$col] ?? '');
            }
        }
        return [$kept, null];
    }
}
