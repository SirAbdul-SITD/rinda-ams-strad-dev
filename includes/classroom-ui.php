<?php
/**
 * Class pages on the school's side (see student-school.php for how it is called).
 * Teachers: ?s=<subject> one page, &tab=work|students, &post=<announcement>, &new=1, &edit=<announcement>. Their list of pages is in My Classes.
 * Owner and admins: the list of every class, all pages to read, and taking away an announcement or a comment. They also see what was removed, and by whom.
 */
declare(strict_types=1);

require_once __DIR__ . '/classroom-view.php';

if (!function_exists('cr_ui_html')) {
    function cr_ui_num(string $k): int
    {
        return is_string($_GET[$k] ?? null) ? (int) $_GET[$k] : 0;
    }

    /** Pages this viewer may open: [subject id => row]. */
    function cr_ui_subjects(PDO $pdo, array $viewer): array
    {
        static $s = null;
        return $s ??= $viewer['office'] ? cr_subjects($pdo, $pdo->query('SELECT id FROM classes WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN)) : cr_staff_subjects($pdo, $viewer['id']);
    }

    function cr_ui_post(PDO $pdo, array $viewer): void
    {
        $sid = cr_ui_num('s');
        $subject = cr_ui_subjects($pdo, $viewer)[$sid] ?? null;
        $url = $viewer['self'] . '?s=' . $sid;
        $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
        if (!$subject) {
            sp_back($viewer['self'], 'You cannot open that class page.', 'danger');
        }
        $id = is_string($_POST['post'] ?? null) ? (int) $_POST['post'] : 0;
        $post = $id ? cr_post($pdo, $sid, $id, true) : null;
        if (($id || $do !== 'save') && !$post) {
            sp_back($url, 'That announcement is no longer there.', 'warning');
        }
        $where = $subject['subject'] . ', ' . $subject['class'];
        $at = $url . '&post=' . $id;
        $form = $post ? '&edit=' . $id : '&new=1';
        try {
            if ($do === 'remove') {
                cr_remove_post($pdo, $post, $viewer['name']);
                sp_log($pdo, $viewer, 'Announcement removed from a class page', $where . ': ' . mb_strimwidth($post['body'], 0, 120, '…'));
                sp_back($url, 'The announcement was removed.');
            }
            if ($do === 'uncomment') {
                $cid = is_string($_POST['comment'] ?? null) ? (int) $_POST['comment'] : 0;
                if (cr_remove_comment($pdo, $id, $cid, $viewer['name'])) {
                    sp_log($pdo, $viewer, 'Comment removed from a class page', $where . ', comment ' . $cid);
                }
                sp_back($at, 'The comment was removed. Students no longer see it.');
            }
            if ($do === 'comments') {
                $off = empty($_POST['on']) ? 1 : 0;
                $pdo->prepare('UPDATE class_posts SET comments_off = ? WHERE id = ?')->execute([$off, $id]);
                sp_back($at, $off ? 'Comments are closed here. Students no longer see them.' : 'Comments are open here.');
            }
            if ($viewer['office']) {
                sp_back($url, 'Only the teachers of this class write here.', 'warning');
            }
            if ($do === 'comment') {
                require_once __DIR__ . '/keep-message.php';
                keep_message_guard();
                cr_add_comment($pdo, $subject, $post, $_POST['body'] ?? '', $viewer['name'], null, $viewer['id']);
                keep_message_sent();
                sp_back($at, 'Your comment is there.');
            }
            if ($do === 'save') {
                if ($post && (int) $post['staff_id'] !== $viewer['id']) {
                    sp_back($at, 'Only the teacher who wrote it can change it.', 'warning');
                }
                require_once __DIR__ . '/keep-message.php';
                keep_message_guard();
                cr_save_post($pdo, $subject, $viewer['id'], $viewer['name'], $_POST, is_array($_FILES['file'] ?? null) && is_string($_FILES['file']['name'] ?? null) ? $_FILES['file'] : null, $post);
                keep_message_sent();
                sp_back($url, $post ? 'Your changes are saved.' : 'Posted to ' . $where . '.');
            }
            sp_back($url, 'Nothing was changed.', 'warning');
        } catch (CrError $e) {
            $_SESSION['cr_draft'] = is_string($_POST['body'] ?? null) && mb_check_encoding($_POST['body'], 'UTF-8') ? mb_substr($_POST['body'], 0, CR_POST_MAX * 2) : '';
            sp_back($do === 'comment' ? $at : $url . $form, $e->getMessage(), 'danger');
        } catch (PDOException $e) {
            error_log('class page: ' . $e->getMessage());
            sp_back($do === 'comment' ? $at : $url, 'That could not be saved. Please try again.', 'danger');
        }
    }

    function cr_ui_html(PDO $pdo, array $viewer): string
    {
        $subjects = cr_ui_subjects($pdo, $viewer);
        $sid = cr_ui_num('s');
        $subject = $subjects[$sid] ?? null;
        $url = $viewer['self'] . '?s=' . $sid;
        if (!$subject) {
            if ($sid) {
                sp_back($viewer['self'], 'You cannot open that class page.', 'warning');
            }
            if (!$viewer['office']) {
                header('Location: classes.php');
                exit;
            }
            return cr_css() . cr_ui_office_list($pdo, $viewer, $subjects);
        }
        if ($file = cr_ui_num('file')) {
            $p = cr_post($pdo, $sid, $file, true);
            if (!$p || !$p['file_path']) {
                http_response_code(404);
                exit('This file is not available.');
            }
            session_write_close();
            asg_stream(['file_path' => $p['file_path'], 'attachment_name' => $p['file_name'], 'title' => 'File'], !empty($_GET['download']));
        }
        $back = static fn(string $to, string $label): string => '<a class="cr-back" href="' . sp_h($to) . '"><i class="fe fe-chevron-left" aria-hidden="true"></i>' . sp_h($label) . '</a>';
        $draft = (string) ($_SESSION['cr_draft'] ?? '');
        unset($_SESSION['cr_draft']);
        $where = $subject['subject'] . ', ' . $subject['class'];
        $out = cr_css() . '<div class="cr">';
        $edit = cr_ui_num('edit');
        if (!$viewer['office'] && ($edit || isset($_GET['new']))) {
            $p = $edit ? cr_post($pdo, $sid, $edit, true) : null;
            if ($edit && (!$p || (int) $p['staff_id'] !== $viewer['id'])) {
                sp_back($url, $p ? 'Only the teacher who wrote it can change it.' : 'That announcement is no longer there.', 'warning');
            }
            return $out . $back($url, $where) . cr_ui_form($pdo, $p, $where, $draft) . '</div>';
        }
        if ($id = cr_ui_num('post')) {
            $p = cr_post($pdo, $sid, $id, true, $viewer['office']);
            if (!$p) {
                sp_back($url, 'That announcement is no longer there.', 'warning');
            }
            return $out . $back($url, $where) . cr_ui_one($pdo, $viewer, $p, $url, $draft) . '</div>';
        }

        $all = isset($_GET['all']);
        $items = cr_school_items($pdo, $viewer, $subject, $all);
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)');
        $st->execute([$subject['class_id'], $subject['class_id']]);
        $n = (int) $st->fetchColumn();
        $tabs = ['stream' => 'Stream', 'work' => 'Classwork', 'students' => 'Students'];
        $tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'stream';
        $out .= $back($viewer['office'] ? $viewer['self'] : 'classes.php', $viewer['office'] ? 'Class pages' : 'My classes')
            . cr_card($subject, $subject['class'] . ' · ' . $n . ($n === 1 ? ' student' : ' students'), cr_ui_line($pdo, $items)) . cr_tabs($tabs, $tab, $url);
        if (!in_array($subject['class_id'], sp_classes($pdo), true)) {
            $out .= '<div class="alert alert-info">Students of ' . sp_h($subject['class']) . ' cannot sign in to the student portal yet, so they do not see this page.</div>';
        }
        if ($tab === 'work') {
            return $out . cr_classwork_html($pdo, $subject, $items, false, $viewer['office'] ? 'Homework, materials, tests and online classes show here once the teacher gives them.' : 'Open the stream and press + to give the class something.') . '</div>';
        }
        if ($tab === 'students') {
            return $out . cr_ui_students($pdo, $subject) . '</div>';
        }
        $modal = '';
        if (!$viewer['office']) {
            $out .= '<div class="cr-ask"><a href="' . sp_h($url . '&new=1') . '">' . cr_av($viewer['name'], 'is-s') . 'Tell your class something…</a>'
                . '<button type="button" class="cr-plus" data-toggle="modal" data-target="#crAdd" aria-label="Add to this class"><i class="fe fe-plus-circle" aria-hidden="true"></i></button></div>';
            $modal = cr_ui_add($pdo, $subject, $url);
        }
        $asked = [];
        $st = $pdo->prepare('SELECT item, COUNT(*) FROM class_questions WHERE subject_id = ? GROUP BY item');
        $st->execute([$sid]);
        $asked = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        $seen = [];
        $st = $pdo->prepare('SELECT v.seen_at FROM class_visits v JOIN students s ON s.id = v.student_id AND s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?) WHERE v.subject_id = ?');
        $st->execute([$subject['class_id'], $subject['class_id'], $sid]);
        $seen = $st->fetchAll(PDO::FETCH_COLUMN);
        $inbox = $viewer['kind'] === 'super-admin' ? '../academics/student-messages.php' : 'student-messages.php';
        foreach ($all ? $items : array_slice($items, 0, CR_SHOWN) as $i) {
            $q = (int) ($asked[$i['key']] ?? 0);
            $ask = $q && sp_feature($pdo, 'messages') ? '<a href="' . $inbox . '"><i class="fe fe-help-circle" aria-hidden="true"></i>' . $q . ($q === 1 ? ' question' : ' questions') . '</a>' : '';
            if ($p = $i['post']) {
                $c = (int) $p['comments'];
                $m = count(array_filter($seen, static fn($t) => $t >= $p['created_at']));
                $foot = ['<span><i class="fe fe-eye" aria-hidden="true"></i>Seen by ' . $m . '</span>'];
                if ($c || cr_comments_open($pdo, $p)) {
                    $foot[] = '<a href="' . sp_h($url . '&post=' . (int) $p['id']) . '"><i class="fe fe-message-circle" aria-hidden="true"></i>' . ($c ? $c . ($c === 1 ? ' comment' : ' comments') : 'Comment') . '</a>';
                }
                $foot[] = $ask;
                $more = '<a class="cr-x d-inline-flex align-items-center justify-content-center" href="' . sp_h($url . '&post=' . (int) $p['id']) . '" aria-label="Open this announcement"><i class="fe fe-more-horizontal" aria-hidden="true"></i></a>';
                $out .= cr_post_html($p, $url . '&file=', array_filter($foot), $more, !$viewer['office'] && (int) $p['staff_id'] === $viewer['id'] ? 'You' : '');
            } else {
                $out .= '<div class="cr-post">' . cr_work_html($i) . (isset($i['part']) ? '<span class="cr-bar" aria-hidden="true"><i style="width:' . $i['part'] . '%"></i></span>' : '') . ($ask !== '' ? '<div class="cr-foot">' . $ask . '</div>' : '') . '</div>';
            }
        }
        if (!$items) {
            $out .= '<section class="block">' . ui_empty('Nothing here yet', $viewer['office'] ? 'What the teacher gives in this subject shows here.' : 'Tell your class something, or press + to give homework, a material or a test.', 'message-square') . '</section>';
        }
        return $out . (!$all ? '<p class="text-center"><a class="btn btn-secondary" href="' . sp_h($url . '&all=1') . '">Show earlier</a></p>' : '') . '</div>' . $modal;
    }

    /** The banner's line: who has not handed in the homework that is due next. */
    function cr_ui_line(PDO $pdo, array $items): array
    {
        $open = array_filter($items, static fn($i) => $i['kind'] === 'homework' && $i['due'] !== null && $i['due'] >= time());
        usort($open, static fn($a, $b) => $a['due'] <=> $b['due']);
        if (!$open) {
            return ['check', 'No homework waiting'];
        }
        $row = asg_get($pdo, (int) substr($open[0]['key'], 2));
        $n = $row ? count(asg_not_handed_in($pdo, $row)) : 0;
        return $n ? ['users', $n . ($n === 1 ? ' has' : ' have') . ' not handed in'] : ['check', 'Everybody has handed in'];
    }

    /** What the + offers. Each opens the form teachers already use, with the class filled in. */
    function cr_ui_add(PDO $pdo, array $subject, string $url): string
    {
        $q = '&subject_id=' . $subject['id'];
        $list = [[$url . '&new=1', 'message-square', 'Announcement', 'Tell the class something, with a file if you like'],
            ['../assessments/assignments.php?new=1' . $q, 'clipboard', 'Homework', 'Typed answers or photos, with a due date'],
            ['../resources/upload.php?class=' . rawurlencode($subject['class']) . '&subject=' . rawurlencode($subject['subject']) . '&students=1', 'file-text', 'Material', 'Notes, a PDF, a picture or a video link']];
        if (sp_feature($pdo, 'tests') && in_array($subject['class_id'], sp_classes($pdo), true)) {
            $list[] = ['../assessments/tests.php?new=1' . $q, 'edit-3', 'Test', 'Rinda marks it'];
        }
        if (oc_ready($pdo)) {
            $list[] = ['online-classes.php?new=1' . $q, 'video', 'Online class', 'Google Meet, Zoom or Teams'];
        }
        $rows = '';
        foreach ($list as [$href, $icon, $name, $help]) {
            $rows .= '<a href="' . sp_h($href) . '"><span class="row-ico is-accent"><i class="fe fe-' . $icon . '" aria-hidden="true"></i></span><span class="row-main"><strong>' . $name . '</strong><small>' . $help . '</small></span><i class="fe fe-chevron-right" aria-hidden="true"></i></a>';
        }
        return '<div class="modal fade cr-modal" id="crAdd" tabindex="-1" role="dialog" aria-labelledby="crAddT" aria-hidden="true"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">'
            . '<div class="modal-header"><h5 class="modal-title" id="crAddT">Add to ' . sp_h($subject['subject']) . '</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="rows">' . $rows . '</div></div></div></div>';
    }

    function cr_ui_form(PDO $pdo, ?array $p, string $where, string $draft): string
    {
        require_once __DIR__ . '/keep-message.php';
        return '<header class="phead"><div><h1 class="page-title">' . ($p ? 'Change the announcement' : 'New announcement') . '</h1><p>' . sp_h($where) . '</p></div></header>'
            . '<form method="post" enctype="multipart/form-data" class="cr-post">' . sp_token() . '<input type="hidden" name="do" value="save">' . ($p ? '<input type="hidden" name="post" value="' . (int) $p['id'] . '">' : '')
            . '<div class="form-group"><label for="crBody">What do you want to tell the class?</label><textarea class="form-control" id="crBody" name="body" rows="6" maxlength="' . CR_POST_MAX . '" required data-keep="' . ($p ? 'post-' . (int) $p['id'] : 'new-' . cr_ui_num('s')) . '">'
            . sp_h($draft !== '' ? $draft : ($p['body'] ?? '')) . '</textarea><small class="form-text text-muted">Every student of the class can read it' . (cr_option($pdo, 'parents') ? ', and so can their parents' : '') . '.</small></div>'
            . '<div class="form-group"><label for="crFile">File <span class="text-muted small">(optional)</span></label>'
            . (!empty($p['file_path']) ? '<div class="small mb-1">Now: ' . sp_h($p['file_name']) . ' <label class="ml-3 mb-0"><input type="checkbox" name="remove_file" value="1"> Remove</label></div>' : '')
            . '<input type="file" class="form-control-file" id="crFile" name="file"' . upload_attrs(ASG_MAX_BYTES) . '><small class="form-text text-muted">Up to ' . upload_words(upload_most(ASG_MAX_BYTES)) . '.</small></div>'
            . (cr_option($pdo, 'comments') ? '<input type="hidden" name="comments_asked" value="1"><div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="crOpen" name="comments" value="1"' . (empty($p['comments_off']) ? ' checked' : '')
                . '><label class="custom-control-label" for="crOpen">Students can comment <small class="text-muted d-block">The whole class sees the comments. You can remove any of them.</small></label></div>' : '')
            . '<button class="btn btn-primary" type="submit">' . ($p ? 'Save' : 'Post') . '</button></form>' . form_script('file-check') . keep_message();
    }

    /** One announcement with its comments and what can be done with it. */
    function cr_ui_one(PDO $pdo, array $viewer, array $p, string $url, string $draft): string
    {
        $id = (int) $p['id'];
        $hidden = sp_token() . '<input type="hidden" name="post" value="' . $id . '">';
        $foot = [];
        if (!$p['deleted_at']) {
            if (!$viewer['office'] && (int) $p['staff_id'] === $viewer['id']) {
                $foot[] = '<a href="' . sp_h($url . '&edit=' . $id) . '"><i class="fe fe-edit-3" aria-hidden="true"></i>Change</a>';
            }
            $foot[] = '<form method="post" onsubmit="return confirm(\'Remove this announcement for everybody?\')">' . $hidden . '<input type="hidden" name="do" value="remove"><button class="btn btn-sm btn-outline-danger">Remove</button></form>';
            if (cr_option($pdo, 'comments')) {
                $foot[] = '<form method="post">' . $hidden . '<input type="hidden" name="do" value="comments">' . ($p['comments_off'] ? '<input type="hidden" name="on" value="1"><button class="btn btn-sm btn-secondary">Open comments</button>' : '<button class="btn btn-sm btn-secondary">Close comments</button>') . '</form>';
            }
        }
        $out = cr_post_html($p, $url . '&file=', $foot);
        $list = cr_comments($pdo, $id, $viewer['office']);
        $open = cr_comments_open($pdo, $p);
        if ($list || $open) {
            $out .= '<section class="cr-post"><h2 class="mt-0">Comments</h2>' . ($open || $p['deleted_at'] ? '' : '<p class="text-muted">Students do not see these: comments are closed.</p>')
                . ($list ? cr_comments_html($list, static fn($c) => !$p['deleted_at'], $hidden) : '<p class="text-muted mb-0">No comments yet.</p>')
                . ($open && !$viewer['office'] ? cr_say_html($hidden, 'comment', 'Write a comment', 'Send', CR_COMMENT_MAX, 'post-' . $id, $draft, 'The whole class can see this.') : '') . '</section>';
        }
        return $out;
    }

    /** The class: how much of this term's homework each student handed in, and when they last opened the page. */
    function cr_ui_students(PDO $pdo, array $subject): string
    {
        [$session, $term] = asg_current_term($pdo);
        $c = $subject['class_id'];
        $st = $pdo->prepare("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, (SELECT v.seen_at FROM class_visits v WHERE v.student_id = s.id AND v.subject_id = ?) AS seen
            FROM students s WHERE s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?) ORDER BY s.firstName, s.lastName, s.id");
        $st->execute([$subject['id'], $c, $c]);
        $kids = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$kids) {
            return '<section class="block">' . ui_empty('No students in this class', '', 'users') . '</section>';
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE subject_id = ? AND session = ? AND term = ?');
        $st->execute([$subject['id'], $session, $term]);
        $all = (int) $st->fetchColumn();
        $st = $pdo->prepare("SELECT who, COUNT(DISTINCT hw) FROM (
              SELECT u.student_id AS who, u.assignment_id AS hw FROM assignment_submissions u JOIN assignments a ON a.id = u.assignment_id WHERE a.subject_id = ? AND a.session = ? AND a.term = ?
              UNION SELECT x.student_id, x.assignment_id FROM assignment_scores x JOIN assignments a ON a.id = x.assignment_id WHERE a.subject_id = ? AND a.session = ? AND a.term = ? AND (x.score IS NOT NULL OR x.status IN ('done', 'late', 'excused'))) t GROUP BY who");
        $st->execute([$subject['id'], $session, $term, $subject['id'], $session, $term]);
        $in = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        $rows = '';
        foreach ($kids as $k) {
            $n = min($all, (int) ($in[$k['id']] ?? 0));
            $rows .= '<div>' . cr_av($k['name'], 'is-kid') . '<span class="row-main"><strong>' . sp_h($k['name']) . '</strong><small>' . ($k['seen'] ? 'Last opened this page ' . sp_h(oc_when(strtotime($k['seen']))) : 'Has not opened this page yet') . '</small></span>'
                . ($all ? '<span class="badge badge-' . ($n === $all ? 'success' : ($n * 2 >= $all ? 'secondary' : 'warning')) . '">' . $n . ' of ' . $all . '</span>' : '') . '</div>';
        }
        return ($all ? '<p class="text-muted">The number is homework handed in this term.</p>' : '') . '<section class="block"><div class="rows">' . $rows . '</div></section>';
    }

    /** Owner and admins: every class with its subjects. */
    function cr_ui_office_list(PDO $pdo, array $viewer, array $subjects): string
    {
        $out = '<header class="phead"><div><h1 class="page-title">Class pages</h1><p>One page for each subject, with everything the teacher gives. You can read all of them.</p></div>'
            . ($viewer['kind'] === 'super-admin' ? '<div class="phead-actions"><a class="btn btn-secondary" href="../settings/classroom.php">Settings</a></div>' : '') . '</header>';
        if (!$subjects) {
            return $out . '<section class="block">' . ui_empty('No class pages yet', 'They show here once the chosen classes have subjects.', 'grid') . '</section>';
        }
        $n = [];
        $st = $pdo->prepare("SELECT p.subject_id, COUNT(DISTINCT p.id) AS posts, COUNT(c.id) AS comments FROM class_posts p LEFT JOIN class_comments c ON c.post_id = p.id AND c.deleted_at IS NULL
            WHERE p.deleted_at IS NULL AND (p.session IS NULL OR p.session = '' OR p.session = ?) GROUP BY p.subject_id");
        $st->execute([asg_current_term($pdo)[0]]);
        foreach ($st as $r) {
            $n[(int) $r['subject_id']] = [(int) $r['posts'], (int) $r['comments']];
        }
        $by = [];
        foreach ($subjects as $id => $s) {
            $by[$s['class']][$id] = $s;
        }
        foreach ($by as $class => $list) {
            $posts = array_sum(array_map(static fn($id) => $n[$id][0] ?? 0, array_keys($list)));
            $out .= '<details class="fold"><summary>' . sp_h($class) . ' <small class="text-muted ml-2">' . count($list) . (count($list) === 1 ? ' subject' : ' subjects') . ($posts ? ' · ' . $posts . ($posts === 1 ? ' announcement' : ' announcements') : '') . '</small></summary><div class="rows">';
            foreach ($list as $id => $s) {
                [$p, $c] = [$n[$id][0] ?? 0, $n[$id][1] ?? 0];
                $out .= '<a href="' . sp_h($viewer['self'] . '?s=' . $id) . '"><span class="row-main"><strong>' . sp_h($s['subject']) . '</strong><small>' . sp_h(implode(' · ', array_filter([implode(', ', $s['teachers']) ?: 'No teacher yet',
                    $p ? $p . ($p === 1 ? ' announcement' : ' announcements') : '', $c ? $c . ($c === 1 ? ' comment' : ' comments') : '']))) . '</small></span><i class="fe fe-chevron-right" aria-hidden="true"></i></a>';
            }
            $out .= '</div></details>';
        }
        return $out;
    }

    /** At the top of a teacher's My Classes: a card for each subject they teach. */
    function cr_ui_staff_cards(PDO $pdo, int $staffId): string
    {
        if (!cr_ready($pdo)) {
            return '';
        }
        try {
            $all = cr_staff_subjects($pdo, $staffId);
            if (!$all) {
                return '';
            }
            $mine = array_filter($all, static fn($s) => $s['mine']) ?: $all;
            $kids = $pdo->query('SELECT c.id, COUNT(s.id) FROM classes c LEFT JOIN students s ON s.status = 1 AND (s.class_id = c.id OR s.`2ndClass_id` = c.id) GROUP BY c.id')->fetchAll(PDO::FETCH_KEY_PAIR);
            $out = cr_css() . '<h2 class="h5 mb-3">Class pages</h2><div class="k-grid">';
            foreach ($mine as $id => $s) {
                $n = (int) ($kids[$s['class_id']] ?? 0);
                $out .= cr_card($s, $s['class'], ['users', $n . ($n === 1 ? ' student' : ' students')], 'class-pages.php?s=' . $id);
            }
            $out .= '</div>';
            if ($rest = array_diff_key($all, $mine)) {
                $out .= '<details class="fold mb-4"><summary>Other subjects of my class</summary><div class="rows">';
                foreach ($rest as $id => $s) {
                    $out .= '<a href="class-pages.php?s=' . $id . '"><span class="row-main"><strong>' . sp_h($s['subject'] . ', ' . $s['class']) . '</strong><small>' . sp_h(implode(', ', $s['teachers']) ?: 'No teacher yet') . '</small></span><i class="fe fe-chevron-right" aria-hidden="true"></i></a>';
                }
                $out .= '</div></details>';
            }
            return $out . '<h2 class="h5 mb-3">Classes I am class teacher of</h2>';
        } catch (Throwable $e) {
            error_log('class pages of a teacher: ' . $e->getMessage());
            return ''; // the page itself goes on
        }
    }
}
