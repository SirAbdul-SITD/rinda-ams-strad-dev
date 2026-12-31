<?php
/**
 * The pages of the ready-made lesson notes, the same in the staff, admin and super-admin portals (lesson-library.php there).
 * $v: the viewer of lesson-notes-ui.php, with 'self' => 'lesson-library.php'. Teachers read and use; management reads, and chooses which
 * notes fit a subject of the school. Data and rules: lesson-library.php.
 */
require_once __DIR__ . '/lesson-notes-ui.php';

if (!function_exists('lib_ui_post')) {
    function lib_ui_int(array $in, string $k): int
    {
        return is_scalar($in[$k] ?? null) ? max(0, (int) $in[$k]) : 0;
    }

    /** The subjects this person may use the notes for: a teacher's own ones, for management all. */
    function lib_ui_subjects(PDO $pdo, array $v): array
    {
        static $all = null;
        return $all ??= array_column(array_map(static fn($s) => ['id' => (int) $s['id'], 'subject' => trim((string) $s['subject']), 'class' => trim((string) $s['class'])] + $s,
            asg_subjects($pdo, $v['kind'] === 'staff' ? (int) $v['id'] : null)), null, 'id');
    }

    function lib_ui_files(PDO $pdo, array $v): array
    {
        return lib_files_for($pdo, lib_ui_subjects($pdo, $v), $v['kind'] === 'staff' ? (int) $v['id'] : 0);
    }

    function lib_ui_url(array $q): string
    {
        $q = array_filter($q, static fn($x) => $x !== '' && $x !== 0 && $x !== null);
        return 'lesson-library.php' . ($q ? '?' . http_build_query($q) : '');
    }

    /** What the New lesson note form asks for: ?find=<own subject> (which notes there are), ?note=<id> (one in full) and ?care=<id> (its sentence to read first). */
    function lib_ui_answer(PDO $pdo, array $v): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $say = static function (array $a, int $code = 200): void {
            http_response_code($code);
            echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };
        if (isset($_GET['care'])) { // also while the library is off: the teacher may still have the text
            $say(['ok' => true, 'care' => lib_care_html(lib_note($_GET['care'])['care'] ?? '')]);
        }
        if (!lib_open($pdo)) {
            $say(['ok' => false, 'error' => 'The ready-made notes are switched off at your school.'], 403);
        }
        if (isset($_GET['note'])) {
            $n = lib_note($_GET['note']);
            $n ? $say(['ok' => true, 'id' => $n['id'], 'term' => $n['term'], 'week' => $n['week'], 'fields' => lib_fields($n), 'figures' => lib_fig_small(lib_figures($n)), 'care' => lib_care_html($n['care'])])
                : $say(['ok' => false, 'error' => 'This ready-made note cannot be opened. Take another one, or write your own.'], 404);
        }
        $id = lib_ui_int($_GET, 'find');
        if (!isset(lib_ui_subjects($pdo, $v)[$id])) {
            $say(['ok' => false, 'error' => 'Choose one of your subjects.'], 403);
        }
        $file = lib_ui_files($pdo, $v)[$id];
        $notes = [];
        foreach (lib_index()[$file]['notes'] ?? [] as $nid => $n) {
            $notes[] = [$nid, ...$n];
        }
        $say(['ok' => true, 'label' => lib_label($file), 'version' => lib_version($file), 'notes' => $notes]);
    }

    /** Every form of these pages. */
    function lib_ui_post(PDO $pdo, array $v): void
    {
        ln_ensure($pdo);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if (isset($_GET['find']) || isset($_GET['note']) || isset($_GET['care'])) {
                lib_ui_answer($pdo, $v);
            }
            return;
        }
        $a = is_string($_POST['ln_action'] ?? null) ? $_POST['ln_action'] : '';
        $subjectId = lib_ui_int($_POST, 'subject_id');
        $back = lib_ui_url(['subject' => $subjectId]);
        try {
            if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(ln_ui_csrf(), $_POST['csrf_token'])) {
                throw new RuntimeException('Your session expired. Please try again.');
            }
            if (!lib_open($pdo)) {
                throw new RuntimeException('The ready-made notes are switched off at your school.');
            }
            $subject = lib_ui_subjects($pdo, $v)[$subjectId] ?? null;
            if ($a === 'lib_choose') {
                $file = is_string($_POST['file'] ?? null) ? $_POST['file'] : '';
                if (!$subject || ($file !== '' && !isset(lib_index()[$file]))) {
                    throw new RuntimeException($subject ? 'Choose the notes from the list.' : 'Choose one of your subjects, or a subject of your class.');
                }
                $kept = lib_choose($pdo, $v['kind'] === 'staff' ? (int) $v['id'] : 0, $subjectId, $file, (int) $v['id']);
                ln_ui_log($pdo, $v, 'update', "Ready-made notes for {$subject['subject']} ({$subject['class']}): " . ($file !== '' ? lib_label($file) : 'found by the name again'));
                ln_ui_flash($file === '' ? 'Rinda looks for the notes by the names again.' : ($kept ? 'Remembered: ' . lib_label($file) . ' for ' . $subject['subject'] . ', ' . $subject['class'] . '.' : 'This choice could not be remembered, but you can use the notes now.'));
                ln_ui_go(lib_ui_url(['subject' => $subjectId, 'file' => $kept ? '' : $file]));
            }
            if ($v['kind'] !== 'staff') {
                throw new RuntimeException('Lesson notes are written by teachers in the staff portal.');
            }
            if ($a === 'lib_use') {
                $back = lib_ui_url(['id' => lib_id($_POST['id'] ?? ''), 'subject' => $subjectId]);
                $go = lib_ui_use($pdo, $v, $subject);
            } elseif ($a === 'lib_term') {
                $file = is_string($_POST['file'] ?? null) ? $_POST['file'] : '';
                $back = lib_ui_url(['subject' => $subjectId, 'file' => $file, 'term' => lib_ui_int($_POST, 'term'), 'whole' => 1]);
                $go = lib_ui_use_term($pdo, $v, $subject, $file);
            } else {
                throw new RuntimeException('Unknown action.');
            }
            ln_ui_go($go);
        } catch (PDOException $e) {
            error_log('ready-made lesson notes: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please look at your lesson notes before you try again.', 'danger');
        } catch (RuntimeException $e) {
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($back);
    }

    function lib_ui_key(): string
    {
        $k = is_string($_POST['key'] ?? null) ? $_POST['key'] : '';
        if (!preg_match('/^[a-f0-9]{32}$/D', $k)) {
            throw new RuntimeException('This page is too old. Please open it again.');
        }
        return $k;
    }

    /** "Use as it is". Returns the page to go to. */
    function lib_ui_use(PDO $pdo, array $v, ?array $subject): string
    {
        if (!lib_setting($pdo, 'lib_as_is')) {
            throw new RuntimeException('Your school asks you to change a ready-made note before you use it. Press Use and edit. Nothing was saved.');
        }
        $note = lib_note($_POST['id'] ?? '');
        if (!$note) {
            throw new RuntimeException('That ready-made note is not here any more. Nothing was saved.');
        }
        [$term, $week, $send, $sure, $me] = [lib_ui_int($_POST, 'term'), lib_ui_int($_POST, 'week'), ($_POST['send'] ?? '') === '1', ($_POST['sure'] ?? '') === '1', (int) $v['id']];
        if (!$subject) {
            throw new RuntimeException('Choose one of your subjects, or a subject of your class.');
        }
        if ($term < 1 || $term > 3 || $week < 1 || $week > LN_WEEKS) {
            throw new RuntimeException('Choose the term and week.');
        }
        $press = lib_press(lib_ui_key(), $note['id'], $subject['id'], $term, $week, (int) $send, (int) $sure);
        [$id, $new] = lib_one_at_a_time($pdo, $me, static function () use ($pdo, $note, $subject, $term, $week, $send, $sure, $me, $press): array {
            if ($id = lnd_saved_in($pdo, $press, $me)) {
                return [$id, false]; // pressed twice
            }
            if (!$sure && ($h = lib_have($pdo, $me)[$subject['id']][$term][$week] ?? null)) {
                throw new RuntimeException("You already have a note for {$subject['subject']}, {$subject['class']}, term $term, week $week: “{$h['topic']}” (" . (LN_STATUSES[$h['status']] ?? $h['status']) . '). Nothing was saved. If you want a second one, press Use as it is again.');
            }
            return [lib_save($pdo, $note, $subject['id'], $term, $week, $me, $send, $press), true];
        });
        if ($new && $send) {
            ln_tell_ask($pdo, $id);
        }
        ln_ui_flash($send ? 'Saved and sent for approval.' : 'Saved as a draft. Submit it when it is ready.');
        return $v['notes'] . '?id=' . $id;
    }

    /** "Add the whole term": a draft for each ticked week, each one once. */
    function lib_ui_use_term(PDO $pdo, array $v, ?array $subject, string $file): string
    {
        $f = isset(lib_index()[$file]) ? lib_file($file) : null;
        $term = lib_ui_int($_POST, 'term');
        $ids = array_filter(is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [], 'is_string');
        $known = array_map('intval', array_filter(is_array($_POST['known'] ?? null) ? $_POST['known'] : [], 'is_scalar')); // notes the page named beside the ticks
        $me = (int) $v['id'];
        if (!$subject || !$f) {
            throw new RuntimeException($subject ? 'These ready-made notes cannot be opened now. Nothing was saved.' : 'Choose one of your subjects, or a subject of your class.');
        }
        $notes = array_filter($f['notes'], static fn($n) => $n['term'] === $term && in_array($n['id'], $ids, true));
        if (!$notes) {
            throw new RuntimeException('Tick at least one week. Nothing was saved.');
        }
        $key = lib_ui_key();
        [$made, $left] = lib_one_at_a_time($pdo, $me, static function () use ($pdo, $notes, $subject, $term, $known, $me, $key): array {
            $have = lib_have($pdo, $me)[$subject['id']][$term] ?? [];
            $made = $left = [];
            foreach ($notes as $n) {
                $press = lib_press($key, 'term', $n['id'], $subject['id']);
                if (!lnd_saved_in($pdo, $press, $me)) {
                    if (isset($have[$n['week']]) && !in_array($have[$n['week']]['id'], $known, true)) { // written since the page was opened
                        $left[] = $n['week'];
                        continue;
                    }
                    lib_save($pdo, $n, $subject['id'], $term, $n['week'], $me, false, $press);
                }
                $made[] = $n['week'];
            }
            return [$made, $left];
        });
        $c = count($made);
        ln_ui_flash(trim(($c ? "$c draft" . ($c === 1 ? '' : 's') . " made for {$subject['subject']}, {$subject['class']}, " . LIB_TERMS[$term] . '. Read each one through and submit it when it is ready.' : 'Nothing was saved.')
            . ($left ? ' Left out, because you have a note there by now: week ' . implode(', ', $left) . '.' : '')), $left ? 'warning' : 'success');
        return $v['notes'] . '?tab=mine&term=' . $term;
    }

    // ------------------------------------------------------------ pages

    function lib_ui_html(PDO $pdo, array $v): string
    {
        $waiting = count(lnq_ids($pdo, $v));
        if (!lib_open($pdo)) {
            $off = !lib_on($pdo);
            return '<div class="container-fluid"><div class="phead"><h2 class="page-title">Ready-made notes</h2></div>' . ln_ui_flash() . '<section class="block">'
                . ui_empty($off ? 'Switched off at your school' : 'No ready-made notes yet', $off ? 'The school does not use the ready-made lesson notes.' : 'They are not on this website yet.', 'book',
                    '<a class="btn btn-primary" href="' . asg_h($v['notes']) . '">Lesson notes</a>') . '</section></div>';
        }
        $subjects = lib_ui_subjects($pdo, $v);
        $subject = $subjects[lib_ui_int($_GET, 'subject')] ?? null;
        if (isset($_GET['id'])) {
            $n = lib_note($_GET['id']);
            $body = $n ? lib_ui_read($pdo, $v, $n, $subject) : null;
        } else {
            $body = lib_ui_browse($pdo, $v, $subject);
        }
        return '<div class="container-fluid lib">' . lib_ui_css() . lib_care_css()
            . (isset($_GET['id']) && $body !== null ? ln_ui_flash() . $body
                : '<div class="phead"><div><h2 class="page-title">Ready-made notes</h2><p>' . ($v['kind'] === 'staff' ? 'Full lesson notes, week by week. Change one to fit your class, use it as it is, or write your own as always.'
                    : 'Full lesson notes, week by week, that your teachers can change or use. Here you can read them.') . '</p></div></div>' . ln_ui_flash() . ln_ui_tabs($v, 'library', $waiting)
                    . ($body ?? '<div class="alert alert-warning">This ready-made note is not here any more, or it cannot be opened. <a href="lesson-library.php">See all ready-made notes</a></div>'))
            . '</div>';
    }

    /** The search box and, below it, results, one subject, or the choice of a subject. */
    function lib_ui_browse(PDO $pdo, array $v, ?array $subject): string
    {
        $files = lib_ui_files($pdo, $v);
        $file = is_string($_GET['file'] ?? null) && isset(lib_index()[$_GET['file']]) ? $_GET['file'] : ($subject ? $files[$subject['id']] : '');
        $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
        $keep = ['subject' => $subject['id'] ?? 0, 'file' => $subject && $file === $files[$subject['id']] ? '' : $file];
        $h = '<form method="get" class="lib-find" role="search">';
        foreach (array_filter($keep) as $k => $x) {
            $h .= '<input type="hidden" name="' . $k . '" value="' . asg_h($x) . '">';
        }
        $h .= '<input type="search" name="q" class="form-control" value="' . asg_h($q) . '" placeholder="Search a topic, like fractions" aria-label="Search a topic"><button class="btn btn-secondary">Search</button></form>';
        if ($q !== '') {
            return $h . lib_ui_results($v, $q, $file, $files, $subject, lib_ui_url($keep));
        }
        if ($subject || $file !== '') {
            return $h . lib_ui_subject($pdo, $v, $subject, $file, $keep);
        }
        return $h . lib_ui_start($v, lib_ui_subjects($pdo, $v), $files);
    }

    function lib_ui_row(string $url, string $title, string $sub, string $end = ''): string
    {
        return '<a href="' . asg_h($url) . '"><span class="row-main"><strong>' . asg_h($title) . '</strong>' . ($sub !== '' ? '<small>' . asg_h($sub) . '</small>' : '') . '</span>' . $end . '<span class="fe fe-chevron-right" aria-hidden="true"></span></a>';
    }

    function lib_ui_notes(int $n): string
    {
        return $n . ' note' . ($n === 1 ? '' : 's');
    }

    /** "30 notes", and where there are two versions "2025 curriculum · 33 notes" */
    function lib_ui_count(string $file): string
    {
        $which = lib_version($file);
        return ($which !== '' ? "$which · " : '') . lib_ui_notes(count(lib_index()[$file]['notes']));
    }

    /** Both versions side by side, where there are two; the other one is one tap away. $to: [address, words behind the name] for a file. Nothing is remembered by it (lib_ui_chooser does that). */
    function lib_ui_versions(string $file, callable $to): string
    {
        $both = array_filter([$file, lib_other($file)]);
        if (count($both) < 2) {
            return '';
        }
        rsort($both); // 2025 first
        $h = '<nav class="chips lib-chips lib-noprint" aria-label="Curriculum">';
        foreach ($both as $key) {
            [$url, $more] = $to($key);
            $h .= '<a class="chip"' . ($key === $file ? ' aria-current="true"' : '') . ' href="' . asg_h($url) . '">' . lib_version($key) . $more . '</a>';
        }
        return $h . '</nav>';
    }

    /** First the teacher's own subjects, then every class. Management: every class, then the subjects without notes. */
    function lib_ui_start(array $v, array $subjects, array $files): string
    {
        $all = lib_index();
        $staff = $v['kind'] === 'staff';
        $h = $own = $without = '';
        $none = 0;
        foreach ($subjects as $id => $s) {
            if (($files[$id] ?? '') !== '') {
                $own .= lib_ui_row(lib_ui_url(['subject' => $id]), $s['subject'], $s['class'] . ' · ' . lib_ui_count($files[$id]));
            } else {
                $none++;
                $without .= lib_ui_row(lib_ui_url(['subject' => $id]), $s['subject'], $s['class'] . ' · choose which notes fit');
            }
        }
        if ($staff) {
            $h .= '<section class="block"><header class="block-head"><h2>My subjects</h2></header>' . ($own !== '' ? '<div class="rows">' . $own . '</div>'
                : '<div class="block-body"><p class="mb-0">' . ($subjects ? 'We found no ready-made notes by the names of your subjects. Choose them below.' : 'You have no subjects or class yet. You can still read the notes.') . '</p></div>') . '</section>';
        }
        $levels = array_values(array_unique(array_column($all, 'level')));
        $level = is_string($_GET['level'] ?? null) && in_array($_GET['level'], $levels, true) ? $_GET['level'] : ($staff ? '' : $levels[0] ?? '');
        $h .= '<section class="block" id="classes"><header class="block-head"><h2>' . ($staff ? 'Look in other classes' : 'By class') . '</h2></header><div class="block-body"><div class="chips lib-chips">';
        foreach ($levels as $l) {
            $h .= '<a class="chip"' . ($l === $level ? ' aria-current="true"' : '') . ' href="' . asg_h(lib_ui_url(['level' => $l])) . '#classes">' . LIB_LEVELS[$l] . '</a>';
        }
        $h .= '</div>' . ($levels ? '' : '<p class="mb-0">There are no ready-made notes yet.</p>') . '</div>';
        if ($level !== '') {
            $h .= '<div class="rows">';
            foreach ($all as $key => $f) {
                $h .= $f['level'] === $level ? lib_ui_row(lib_ui_url(['file' => $key]), $f['subject'], lib_ui_count($key)) : '';
            }
            $h .= '</div>';
        }
        $h .= '</section>';
        return $without === '' ? $h : $h . '<details class="block lib-more"><summary>' . ($staff ? 'My subjects' : 'Subjects of your school') . ' without ready-made notes (' . $none . ')</summary><p>We did not find notes by the name of the class and subject. Open one to choose the notes yourself. For some subjects there are none yet.</p><div class="rows">' . $without . '</div></details>';
    }

    /** One subject: its three terms, the weeks of one of them, and "Add the whole term". */
    function lib_ui_subject(PDO $pdo, array $v, ?array $subject, string $file, array $keep): string
    {
        $f = lib_index()[$file] ?? null;
        $name = $subject ? $subject['subject'] . ', ' . $subject['class'] : '';
        $h = '<p class="lib-back"><a href="lesson-library.php"><span class="fe fe-arrow-left mr-1" aria-hidden="true"></span>All subjects</a></p>';
        if (!$f) {
            return $h . '<section class="block"><header class="block-head"><h2>' . asg_h($name) . '</h2></header><div class="block-body"><p>We do not know which ready-made notes fit this subject. Choose the class and subject. If yours is not in the list, there are no notes for it yet.</p>'
                . lib_ui_chooser($pdo, $v, $subject, '') . '</div></section>';
        }
        [, $now] = asg_current_term($pdo);
        $terms = array_values(array_unique(array_column($f['notes'], 0)));
        $term = lib_ui_int($_GET, 'term') ?: (int) $now;
        $term = in_array($term, $terms, true) ? $term : $terms[0];
        $have = $subject && $v['kind'] === 'staff' ? lib_have($pdo, (int) $v['id'])[$subject['id']][$term] ?? [] : [];
        $notes = array_filter($f['notes'], static fn($n) => $n[0] === $term);
        $whole = !empty($_GET['whole']) && $subject && $v['kind'] === 'staff';
        $h .= '<section class="block"><header class="block-head"><div><h2>' . asg_h(lib_label($file)) . '</h2>' . ($subject && $name !== lib_label($file, false) ? '<p>For ' . asg_h($name) . '</p>' : '') . '</div>'
            . ($subject && $v['kind'] === 'staff' && !$whole ? '<a class="btn btn-secondary" href="' . asg_h(lib_ui_url($keep + ['term' => $term, 'whole' => 1])) . '"><span class="fe fe-plus mr-1" aria-hidden="true"></span>Add the whole term</a>' : '') . '</header>'
            . '<div class="block-body">' . lib_ui_versions($file, static fn($k) => [lib_ui_url(['file' => $k, 'term' => $term, 'whole' => $whole ? 1 : 0] + $keep), '']) . '<nav class="chips lib-chips" aria-label="Term">';
        foreach ($terms as $t) {
            $h .= '<a class="chip"' . ($t === $term ? ' aria-current="true"' : '') . ' href="' . asg_h(lib_ui_url($keep + ['term' => $t, 'whole' => $whole ? 1 : 0])) . '">' . LIB_TERMS[$t] . '</a>';
        }
        $h .= '</nav></div>';
        if ($whole) {
            return $h . lib_ui_whole($subject, $file, $term, $notes, $have, lib_ui_url($keep + ['term' => $term])) . '</section>';
        }
        $h .= '<div class="rows">';
        foreach ($notes as $id => [, $week, $topic, $sub, $figs, $care]) {
            $h .= '<a href="' . asg_h(lib_ui_url(['id' => $id, 'subject' => $keep['subject']])) . '"><b class="lib-week">Week ' . $week . '</b><span class="row-main"><strong>' . asg_h($topic) . '</strong>' . ($sub !== '' ? '<small>' . asg_h($sub) . '</small>' : '')
                . ($figs ? '<small><span class="fe fe-image mr-1" aria-hidden="true"></span>' . $figs . ' diagram' . ($figs === 1 ? '' : 's') . '</small>' : '')
                . lib_care_sign($care) . (isset($have[$week]) ? '<small class="lib-has"><span class="fe fe-check mr-1" aria-hidden="true"></span>You have a note for this week</small>' : '') . '</span><span class="fe fe-chevron-right" aria-hidden="true"></span></a>';
        }
        $h .= '</div></section>';
        return $h . ($subject ? '<details class="block lib-more"><summary>Not the right notes for ' . asg_h($name) . '?</summary><div class="block-body">' . lib_ui_chooser($pdo, $v, $subject, $file) . '</div></details>' : '');
    }

    /** Class and subject by hand, remembered for this teacher, or by management for the school. */
    function lib_ui_chooser(PDO $pdo, array $v, array $subject, string $file): string
    {
        $by = [];
        foreach (lib_index() as $key => $f) {
            $by[$f['level']][$key] = lib_label($key);
        }
        $mine = lib_level($subject['class']);
        if (isset($by[$mine])) { // the class is known: its subjects first
            $by = [$mine => $by[$mine]] + $by;
        }
        $h = '<form method="post" class="lib-choose"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '"><input type="hidden" name="ln_action" value="lib_choose"><input type="hidden" name="subject_id" value="' . $subject['id'] . '">'
            . '<label for="libFile">Ready-made notes for this subject</label><select class="custom-select" id="libFile" name="file" required><option value="">Choose the class and subject…</option>';
        foreach ($by as $level => $list) {
            $h .= '<optgroup label="' . LIB_LEVELS[$level] . '">';
            foreach ($list as $key => $name) {
                $h .= '<option value="' . $key . '"' . ($key === $file ? ' selected' : '') . '>' . asg_h($name) . '</option>';
            }
            $h .= '</optgroup>';
        }
        $h .= '</select><button class="btn btn-primary">Use these</button></form><p class="lib-small">' . ($v['kind'] === 'staff' ? 'Remembered for you, until you choose others.' : 'Remembered for all teachers of this subject. A teacher can choose others.') . '</p>';
        $by = lib_ready($pdo) ? $pdo->prepare('SELECT 1 FROM lesson_library_choices WHERE teacher_id = ? AND subject_id = ?') : null;
        $by && $by->execute([$v['kind'] === 'staff' ? (int) $v['id'] : 0, $subject['id']]);
        return $h . ($by && $by->fetchColumn() ? '<form method="post"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '"><input type="hidden" name="ln_action" value="lib_choose"><input type="hidden" name="subject_id" value="' . $subject['id'] . '"><input type="hidden" name="file" value=""><button class="btn btn-link px-0">Forget this choice</button></form>' : '');
    }

    /** The weeks of a term with ticks. Weeks the teacher wrote already are named and not ticked. */
    function lib_ui_whole(array $subject, string $file, int $term, array $notes, array $have, string $back): string
    {
        $h = '<form method="post" id="libTerm"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '"><input type="hidden" name="ln_action" value="lib_term"><input type="hidden" name="key" value="' . lnd_key() . '">'
            . '<input type="hidden" name="subject_id" value="' . $subject['id'] . '"><input type="hidden" name="file" value="' . asg_h($file) . '"><input type="hidden" name="term" value="' . $term . '">'
            . '<p class="lib-lead">Tick the weeks you want. They become drafts in your lesson notes. You read, change and submit each one yourself.</p><div class="rows">';
        foreach ($notes as $id => [, $week, $topic, $sub, , $care]) {
            $x = $have[$week] ?? null;
            $h .= '<label class="lib-tick"><input type="checkbox" name="ids[]" value="' . asg_h($id) . '"' . ($x ? '' : ' checked') . ($care ? ' data-care' : '') . '><b class="lib-week">Week ' . $week . '</b><span class="row-main"><strong>' . asg_h($topic) . '</strong>' . ($sub !== '' ? '<small>' . asg_h($sub) . '</small>' : '')
                . lib_care_sign($care) . ($x ? '<small class="lib-has">You already have: ' . asg_h($x['topic']) . ' (' . asg_h(LN_STATUSES[$x['status']] ?? $x['status']) . ')</small><input type="hidden" name="known[]" value="' . $x['id'] . '">' : '') . '</span></label>';
        }
        $where = $subject['subject'] . ', ' . $subject['class'] . ', ' . LIB_TERMS[$term];
        return $h . '</div><div class="lib-do"><button class="btn btn-primary" id="libTermGo">Make drafts</button><a class="btn btn-secondary" href="' . asg_h($back) . '">Cancel</a></div></form><script>
(function () {
  var f = document.getElementById("libTerm"), b = document.getElementById("libTermGo"), sure = false;
  function n() { return f.querySelectorAll("input[type=checkbox]:checked").length; }
  function care() { var c = f.querySelectorAll("input[data-care]:checked").length; return c ? " " + c + (c === 1 ? " note has a sentence to read first. It stands above the note." : " notes have a sentence to read first. It stands above each of them.") : ""; }
  function say(c) { return c + (c === 1 ? " draft" : " drafts"); }
  function paint() { b.textContent = n() ? "Make " + say(n()) : "Make drafts"; }
  f.addEventListener("change", paint); window.addEventListener("pageshow", paint); paint();
  f.addEventListener("submit", function (e) {
    if (sure) { sure = false; return; }
    e.preventDefault();
    if (!n()) { if (window.rindaToast) rindaToast("Tick at least one week.", "bad"); else alert("Tick at least one week."); return; }
    rindaAsk({ title: "Make " + say(n()) + "?", text: ' . json_encode($where . '. Nothing is sent for approval.', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ' + care(), yes: "Make " + say(n()), bad: false }).then(function (yes) { if (yes) { sure = true; if (f.requestSubmit) f.requestSubmit(b); else f.submit(); } });
  });
})();
</script>';
    }

    /** Topics that have all words of the search: this subject first, then the teacher's other ones, then all classes. */
    function lib_ui_results(array $v, string $q, string $file, array $files, ?array $subject, string $back): string
    {
        $words = preg_split('/\s+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY);
        $subjectOf = array_flip(array_reverse(array_filter($files), true)); // the first subject that has this file
        if ($subject && $file !== '') {
            $subjectOf[$file] = $subject['id'];
        }
        $mine = $other = [];
        $all = lib_index();
        foreach ($file !== '' ? [$file => $all[$file]] + $all : $all as $key => $f) {
            foreach ($f['notes'] as $id => [$term, $week, $topic, $sub, , $care]) {
                $in = mb_strtolower("$topic $sub");
                foreach ($words as $w) {
                    if (mb_strpos($in, $w) === false) {
                        continue 2;
                    }
                }
                $own = $v['kind'] === 'staff' && isset($subjectOf[$key]);
                $row = lib_ui_row(lib_ui_url(['id' => $id, 'subject' => $own ? $subjectOf[$key] : 0]), $topic, ($sub !== '' ? $sub . ' · ' : '') . lib_label($key) . ' · term ' . $term . ', week ' . $week, lib_care_sign($care));
                if ($own || $key === $file) {
                    $mine[] = $row;
                } else {
                    $other[] = $row;
                }
            }
        }
        $n = count($mine) + count($other);
        $rows = array_slice(array_merge($mine, $other), 0, 60);
        return '<p class="lib-back"><a href="' . asg_h($back) . '"><span class="fe fe-arrow-left mr-1" aria-hidden="true"></span>Back</a></p><section class="block"><header class="block-head"><h2>'
            . ($n ? number_format($n) . ' note' . ($n === 1 ? '' : 's') . ' about “' . asg_h($q) . '”' : 'Nothing found for “' . asg_h($q) . '”') . '</h2>' . ($n > 60 ? '<p>These are the first 60. Add a word to find fewer.</p>' : '') . '</header>'
            . ($n ? '<div class="rows">' . implode('', $rows) . '</div>' : '<div class="block-body"><p class="mb-0">Try one word of the topic, or look under the class.</p></div>') . '</section>';
    }

    /** The text of one part as HTML: steps (bold: the number and its title, when it has a short one), numbered lines, the board summary in a frame. $figs: what stands after a line (lib_fig_places). */
    function lib_ui_text(string $text, array $figs = []): string
    {
        $h = $board = '';
        $in = false;
        foreach (explode("\n", $text) as $i => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(Board (?:summary|work)):\s*(.*)$/iu', $line, $m)) {
                $h .= $in ? '</div>' : '';
                $h .= '<div class="lib-board"><h4>' . asg_h($m[1]) . '</h4>' . ($m[2] !== '' ? '<p>' . asg_h($m[2]) . '</p>' : '');
                $in = true;
            } elseif (preg_match('/^(Step \d+:(?:.{1,75}?(?:(?<=\p{L}{3})[.?!](?=\s)|[.?!][\")”]?(?=\s+[^\s\p{Ll}]|\s*$)|$))?)\s*(.*)$/u', $line, $m)) {
                $h .= ($in ? '</div>' : '') . '<p class="lib-step"><strong>' . asg_h($m[1]) . '</strong> ' . asg_h($m[2]) . '</p>';
                $in = false;
            } elseif (preg_match('/^Answers?:\s*(.*)$/iu', $line, $m)) {
                $h .= '<p class="lib-ans"><strong>Answers</strong>' . ($m[1] !== '' ? ' ' . asg_h($m[1]) : '') . '</p>';
            } elseif (preg_match('/^(\d{1,2}[.)]|\([a-z]\)|[a-z]\)|[-•])\s+(.*)$/u', $line, $m)) {
                $h .= '<p class="lib-li"><span>' . asg_h($m[1]) . '</span><span>' . asg_h($m[2]) . '</span></p>';
            } else {
                $h .= '<p>' . asg_h($line) . '</p>';
            }
            $h .= $figs[$i] ?? '';
        }
        return $h . ($in ? '</div>' : '') . ($figs['end'] ?? '');
    }

    /** One note in full. */
    function lib_ui_read(PDO $pdo, array $v, array $n, ?array $subject): string
    {
        $staff = $v['kind'] === 'staff';
        $subjects = $staff ? lib_ui_subjects($pdo, $v) : [];
        if ($staff && !$subject) {
            $fits = lib_fits(lib_ui_files($pdo, $v), $n['file']);
            $subject = count($fits) === 1 ? $subjects[$fits[0]] : null;
        }
        $sid = $subject['id'] ?? 0;
        $all = lib_index()[$n['file']]['notes'] ?? [];
        $ids = array_keys($all);
        $at = array_search($n['id'], $ids, true);
        $near = static function (int $i, string $icon, string $label) use ($ids, $all, $sid, $at): string {
            $id = $at === false ? null : $ids[$at + $i] ?? null;
            return $id === null ? '<span></span>' : '<a class="btn btn-secondary" href="' . asg_h(lib_ui_url(['id' => $id, 'subject' => $sid])) . '" aria-label="' . $label . ' note">' . ($i < 0 ? '<span class="fe fe-' . $icon . ' mr-1" aria-hidden="true"></span>' : '')
                . 'Term ' . $all[$id][0] . ', week ' . $all[$id][1] . ($i > 0 ? '<span class="fe fe-' . $icon . ' ml-1" aria-hidden="true"></span>' : '') . '</a>';
        };
        $back = lib_ui_url(($sid && lib_ui_files($pdo, $v)[$sid] === $n['file'] ? ['subject' => $sid] : ['subject' => $sid, 'file' => $n['file']]) + ['term' => $n['term']]);
        $asIs = lib_setting($pdo, 'lib_as_is');
        $h = '<p class="lib-back lib-noprint"><a href="' . asg_h($back) . '"><span class="fe fe-arrow-left mr-1" aria-hidden="true"></span>' . asg_h(lib_label($n['file'])) . '</a></p>'
            . lib_ui_versions($n['file'], static function (string $k) use ($n, $sid): array { // the same week, or all weeks when it has no such week
                $id = $k . substr($n['id'], strlen($n['file']));
                return isset(lib_index()[$k]['notes'][$id]) ? [lib_ui_url(['id' => $id, 'subject' => $sid]), ''] : [lib_ui_url(['subject' => $sid, 'file' => $k, 'term' => $n['term']]), ': all weeks'];
            }) . '<div class="lib-bar lib-noprint">';
        if ($staff && $subjects) {
            $h .= '<a class="btn btn-primary" href="' . asg_h($v['notes'] . '?' . http_build_query(['new' => 1, 'library' => $n['id']] + ($sid ? ['subject_id' => $sid] : []))) . '"><span class="fe fe-edit-2 mr-1" aria-hidden="true"></span>Use and edit</a>'
                . ($asIs ? '<button type="button" class="btn btn-secondary" id="libUseOpen">Use as it is</button>' : '');
        }
        $h .= '<button type="button" class="btn btn-secondary" onclick="window.print()"><span class="fe fe-printer mr-1" aria-hidden="true"></span>Print</button></div>';
        if ($staff && !$subjects) {
            $h .= '<div class="alert alert-info lib-noprint">You can read this note. To use it, ask the school office to add you to a subject or a class.</div>';
        }
        $h .= '<article class="block lib-note"><header><p class="lib-over">' . asg_h(lib_label($n['file'])) . ' · ' . LIB_TERMS[$n['term']] . ', week ' . $n['week'] . ($n['duration'] !== '' ? ' · ' . asg_h($n['duration']) : '') . '</p><h2>' . asg_h($n['topic']) . '</h2>'
            . ($n['subtopic'] !== '' ? '<p class="lib-sub">' . asg_h($n['subtopic']) . '</p>' : '') . '</header>' . lib_care_html($n['care']);
        $figs = lib_fig_places($n, lib_figures($n));
        foreach (LN_SECTIONS as $k => [$label]) {
            $h .= $n[$k] !== '' ? '<section><h3>' . asg_h($label) . '</h3>' . lib_ui_text($n[$k], $figs[$k] ?? []) . '</section>' : '';
        }
        $h .= '<p class="lib-foot">Read it through and make it fit your class.</p></article><nav class="lib-near lib-noprint" aria-label="Other weeks">' . $near(-1, 'arrow-left', 'Earlier') . $near(1, 'arrow-right', 'Next') . '</nav>';
        return $h . ($figs ? lib_fig_kit() : '') . ($staff && $subjects && $asIs ? lib_ui_window($pdo, $v, $n, $subjects, $sid) : '');
    }

    /** "Use as it is": class and subject, term, week, and two buttons. */
    function lib_ui_window(PDO $pdo, array $v, array $n, array $subjects, int $sid): string
    {
        $have = [];
        foreach (lib_have($pdo, (int) $v['id']) as $s => $terms) {
            foreach ($terms as $t => $weeks) {
                foreach ($weeks as $w => $x) {
                    $have["$s-$t-$w"] = $x['topic'] . ' (' . (LN_STATUSES[$x['status']] ?? $x['status']) . ')';
                }
            }
        }
        $h = '<dialog class="lib-win" id="libWin" aria-labelledby="libWinT"><form method="post" id="libUse"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '"><input type="hidden" name="ln_action" value="lib_use"><input type="hidden" name="id" value="' . asg_h($n['id']) . '">'
            . '<input type="hidden" name="key" value="' . lnd_key() . '"><input type="hidden" name="sure" value=""><h2 id="libWinT">Use as it is</h2><p>' . asg_h($n['topic']) . '</p>'
            . '<label for="libS">Subject and class</label><select class="custom-select" id="libS" name="subject_id" required><option value="">Choose…</option>';
        foreach ($subjects as $id => $s) {
            $h .= '<option value="' . $id . '"' . ($id === $sid ? ' selected' : '') . '>' . asg_h($s['subject'] . ', ' . $s['class']) . '</option>';
        }
        $h .= '</select><div class="lib-two"><div><label for="libT">Term</label><select class="custom-select" id="libT" name="term">';
        for ($t = 1; $t <= 3; $t++) {
            $h .= '<option value="' . $t . '"' . ($t === $n['term'] ? ' selected' : '') . '>' . LIB_TERMS[$t] . '</option>';
        }
        $h .= '</select></div><div><label for="libW">Week</label><select class="custom-select" id="libW" name="week">';
        for ($w = 1; $w <= LN_WEEKS; $w++) {
            $h .= '<option value="' . $w . '"' . ($w === $n['week'] ? ' selected' : '') . '>Week ' . $w . '</option>';
        }
        return $h . '</select></div></div><p class="lib-warn" id="libHave" role="status" hidden></p><div class="lib-win-do"><button class="btn btn-primary" name="send" value="1">Send for approval</button><button class="btn btn-secondary" name="send" value="0">Save as draft</button><button type="button" class="btn btn-link" id="libNo">Cancel</button></div></form></dialog><script>
(function () {
  var win = document.getElementById("libWin"), f = document.getElementById("libUse"), have = ' . json_encode((object) $have, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . ', say = document.getElementById("libHave"), go = false, last = null;
  function el(n) { return f.elements[n]; }
  function now() { return have[el("subject_id").value + "-" + el("term").value + "-" + el("week").value]; }
  function paint() { var x = now(); say.hidden = !x; say.textContent = x ? "You already have a note for this week: " + x : ""; }
  document.getElementById("libUseOpen").addEventListener("click", function () { paint(); if (win.showModal) win.showModal(); else win.setAttribute("open", ""); });
  document.getElementById("libNo").addEventListener("click", function () { if (win.close) win.close(); else win.removeAttribute("open"); });
  win.addEventListener("click", function (e) { if (e.target === win) win.close(); });
  f.addEventListener("change", paint);
  f.addEventListener("click", function (e) { if (e.target.name === "send") last = e.target; });
  f.addEventListener("submit", function (e) {
    var x = now(), b = e.submitter || last;
    if (go || !x) { el("sure").value = go ? "1" : ""; go = false; return; }
    e.preventDefault();
    rindaAsk({ title: "Make a second note for this week?", text: "You already have: " + x + ". That one stays as it is.", yes: "Make a second one", bad: false }).then(function (yes) { if (yes) { go = true; if (f.requestSubmit) f.requestSubmit(b); else b.click(); } });
  });
})();
</script>';
    }

    function lib_ui_css(): string
    {
        return <<<'HTML'
<style>
.lib{max-width:1040px}
.lib-find{display:flex;gap:.5rem;margin:0 0 1rem}.lib-find input[type=search]{flex:1 1 0;min-width:0;max-width:28rem;min-height:44px}.lib .btn{min-height:44px;display:inline-flex;align-items:center;justify-content:center}
.lib-back{margin:0 0 .5rem}.lib-back a{display:inline-flex;align-items:center;min-height:44px}
.lib .rows small{display:block;color:var(--text-2);font-size:.875rem}.lib .rows>*{min-height:52px;flex-wrap:nowrap}.lib .row-main{flex:1 1 0;min-width:0;overflow-wrap:anywhere}.lib .rows .fe-chevron-right{color:var(--text-3)}
.lib-chips{flex-wrap:wrap!important;margin:0 0 .25rem!important;padding:0!important;overflow:visible!important}.lib-chips .chip{min-height:44px}.lib-chips+.lib-chips,.lib-chips+.lib-bar{margin-top:.75rem!important}
.lib-week{flex:0 0 4.25rem;font-weight:500;color:var(--text-2)}.lib .rows .lib-has{color:var(--ok-text)}
.lib-tick{display:flex;align-items:flex-start;gap:.75rem;margin:0;padding:.75rem 1.5rem;border-top:1px solid var(--border);cursor:pointer}.lib-tick input[type=checkbox]{flex:none;width:22px;height:22px;margin:.0625rem 0 0;accent-color:var(--accent)}.lib .lib-tick .lib-has{color:var(--warn-text)}
.lib-lead{margin:0;padding:.25rem 1.5rem 1rem;color:var(--text-2)}
.lib-do{display:flex;flex-wrap:wrap;gap:.5rem;padding:1rem 1.5rem;border-top:1px solid var(--border)}
.lib-more>summary{padding:.75rem 1.5rem;min-height:44px;cursor:pointer;font-weight:500}.lib-more>p{margin:0;padding:0 1.5rem 1rem;color:var(--text-2)}
.lib-choose{display:flex;flex-wrap:wrap;gap:.5rem}.lib-choose label{flex:1 1 100%;margin:0;font-weight:500}.lib-choose select{flex:1 1 16rem;min-width:0;max-width:28rem;min-height:44px}.lib-small{margin:.5rem 0 0;color:var(--text-2);font-size:.875rem}
.lib-bar{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}
.lib-note{max-width:780px;padding:1.5rem 2rem 1.25rem}.lib-note h2{margin:.25rem 0 0;font-size:1.5rem;line-height:1.3;overflow-wrap:anywhere}.lib-over{margin:0;color:var(--text-2);font-size:.875rem}.lib-sub{margin:.25rem 0 0;color:var(--text-2);font-size:1.0625rem}
.lib-note section{margin-top:1.5rem}.lib-note h3{margin:0 0 .5rem;font-size:1.0625rem;line-height:1.4}.lib-note section p{margin:0 0 .5rem;line-height:1.6;overflow-wrap:anywhere}
.lib-note .lib-step{margin-top:.875rem}.lib-note .lib-li{display:flex;gap:.5rem}.lib-li>span:first-child{flex:0 0 auto;min-width:1.75rem;white-space:nowrap}.lib-li>span:last-child{flex:1 1 0;min-width:0}
.lib-board{margin:1rem 0;padding:1rem 1.25rem .625rem;border:1px solid var(--border-2);border-radius:var(--r-lg);background:var(--surface-2)}.lib-board h4{margin:0 0 .5rem;font-size:1rem}
/* a line that begins in Arabic runs from the right, every other line from the left */
.lib-note h2,.lib-note section p,.lib-note .lib-li>span,.lib-note figcaption{unicode-bidi:plaintext;text-align:start}
.lib-foot{margin:1.5rem 0 0;padding-top:.75rem;border-top:1px solid var(--border);color:var(--text-2);font-size:.875rem}
.lib-near{display:flex;justify-content:space-between;gap:.5rem;max-width:780px;margin-bottom:1.5rem}
.lib-win{width:min(28rem,calc(100vw - 2rem));padding:1.5rem;border:1px solid var(--border);border-radius:var(--r-xl);background:var(--surface);color:var(--text)}.lib-win::backdrop{background:var(--scrim,rgba(10,12,16,.5))}
.lib-win h2{margin:0;font-size:1.1875rem}.lib-win p{margin:.25rem 0 1rem;color:var(--text-2);overflow-wrap:anywhere}.lib-win label{display:block;margin:0 0 .25rem;font-weight:500}.lib-win select{min-height:44px;margin-bottom:1rem}
.lib-two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:.75rem}.lib-win .lib-warn{color:var(--warn-text)}.lib-win-do{display:flex;flex-wrap:wrap;gap:.5rem}.lib-win-do .btn{flex:1 1 auto}
@media (max-width:767.98px){.lib-tick,.lib-lead,.lib-do,.lib-more>summary,.lib-more>p{padding-left:1rem;padding-right:1rem}.lib-note{padding:1.25rem 1rem 1rem}.lib-note h2{font-size:1.3125rem}.lib-bar .btn,.lib-do .btn{flex:1 1 auto}.lib-win-do .btn{flex:1 1 100%}}
@media print{.lib-noprint,.alert{display:none!important}.lib{max-width:none;padding:0}.lib-note{max-width:none;padding:0;overflow:visible}.lib-board{background:none;break-inside:avoid}.lib-note h3{break-after:avoid}.lib-note *{color:#000!important}}
</style>
HTML;
    }
}
