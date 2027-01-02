<?php
/**
 * The Learning Materials library and "add material" form, shared by the
 * super-admin E-Learning module, the admin portal (management) and the staff
 * portal (teachers). Each page keeps its own header and sidebar and calls:
 *
 *   $viewer = ['kind' => 'staff'|'admin'|'super-admin', 'id' => (int) $user_id,
 *              'list' => 'index.php', 'add' => 'upload.php', 'file' => 'file.php'];
 *   lms_portal_post($pdo, $viewer);            // handles add / edit / delete, then redirects
 *   echo lms_portal_list_html($pdo, $viewer);  // or lms_portal_upload_html(...)
 *
 * Teachers see what lms_staff_condition() allows and can change or delete only
 * their own materials. Management (admin, super admin) sees and manages all.
 */

require_once __DIR__ . '/student-portal.php';
require_once __DIR__ . '/lms-materials.php';
require_once __DIR__ . '/upload-limit.php';

if (!function_exists('lms_portal_post')) {
    function lms_portal_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    function lms_portal_url(array $viewer, string $key): string
    {
        return (string) ($viewer[$key] ?? ['list' => 'index.php', 'add' => 'upload.php', 'file' => 'file.php'][$key]);
    }

    function lms_portal_csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** One material the viewer may see, or null. */
    function lms_portal_file(PDO $pdo, array $viewer, int $id): ?array
    {
        $st = $pdo->prepare('SELECT f.* FROM files f WHERE f.id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row && $viewer['kind'] === 'staff' && !lms_staff_can_see($row, (int) $viewer['id'])) {
            return null;
        }
        return $row;
    }

    function lms_portal_can_manage(array $viewer, array $row): bool
    {
        return $viewer['kind'] !== 'staff' || lms_staff_owns($row, (int) $viewer['id']);
    }

    /** Handles POSTed add / edit / delete. Redirects (PRG) when it handled one. */
    function lms_portal_post(PDO $pdo, array $viewer, ?string $back = null): void
    {
        lms_ensure($pdo);
        $tooLarge = upload_too_large((string) $viewer['kind']);
        if ($tooLarge !== '') {
            $_SESSION['lms_flash'] = ['type' => 'danger', 'message' => $tooLarge];
            header('Location: ' . lms_portal_url($viewer, 'add'));
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['lms_action'])) {
            return;
        }
        $back = $back ?? lms_portal_url($viewer, 'list');
        $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
        $action = (string) $_POST['lms_action'];
        if (hash_equals(lms_portal_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
            try {
                if ($action === 'upload') {
                    $new = lms_save_upload($pdo, $_FILES['file'] ?? null, $_POST, $viewer['kind'], (int) $viewer['id']);
                    lms_portal_tell($pdo, $new, null);
                    $flash = ['type' => 'success', 'message' => '"' . trim((string) $_POST['name']) . '" was added (' . lms_audience_label($_POST['audience'] ?? '') . ').'];
                    $back = lms_portal_url($viewer, 'list');
                    if (function_exists('activity_log') && $viewer['kind'] === 'super-admin') {
                        activity_log($pdo, 'super-admin', (int) $viewer['id'], (string) ($GLOBALS['full_name'] ?? ''), 'Material added', 'lms/materials.php', trim((string) $_POST['name']));
                    }
                } else {
                    $row = lms_portal_file($pdo, $viewer, (int) ($_POST['id'] ?? 0));
                    if (!$row || !lms_portal_can_manage($viewer, $row)) {
                        $flash = ['type' => 'danger', 'message' => 'You can only change materials you added.'];
                    } elseif ($action === 'edit') {
                        lms_update($pdo, (int) $row['id'], $_POST);
                        lms_portal_tell($pdo, (int) $row['id'], $row);
                        $flash = ['type' => 'success', 'message' => 'Saved.'];
                    } elseif ($action === 'delete') {
                        lms_delete($pdo, $row);
                        $flash = ['type' => 'success', 'message' => '"' . $row['title'] . '" was deleted.'];
                    }
                }
            } catch (RuntimeException $e) {
                $flash = ['type' => 'danger', 'message' => $e->getMessage()];
                if ($action === 'upload') {
                    $_SESSION['lms_draft'] = array_intersect_key($_POST, array_flip(['kind', 'name', 'class', 'subject', 'term', 'week', 'topic', 'description', 'url', 'content', 'audience']));
                    $back = lms_portal_url($viewer, 'add');
                }
            } catch (Throwable $e) {
                error_log('lms portal: ' . $e->getMessage());
                $flash = ['type' => 'danger', 'message' => 'Something went wrong. Please try again.'];
            }
        }
        $_SESSION['lms_flash'] = $flash;
        header('Location: ' . $back);
        exit;
    }

    /**
     * New material, or one that was not shown to them before ($old): the students and the parents who can see it.
     * One line for each class and day, however many files are added in a row.
     */
    function lms_portal_tell(PDO $pdo, int $id, ?array $old): void
    {
        try {
            $st = $pdo->prepare('SELECT * FROM files WHERE id = ?');
            $st->execute([$id]);
            if (!($f = $st->fetch(PDO::FETCH_ASSOC))) {
                return;
            }
            $class = trim((string) $f['class']);
            $in = $class !== '' ? ' AND TRIM(c.class) = ?' : '';
            $say = static function (string $shown) use ($pdo, $f, $class, $old): array {
                $n = 1;
                if (!$old) {
                    $st = $pdo->prepare("SELECT COUNT(*) FROM files f WHERE $shown AND TRIM(COALESCE(f.class, '')) = ? AND f.uploaded_at >= CURDATE()");
                    $st->execute([$class]);
                    $n = (int) $st->fetchColumn();
                }
                $what = (trim((string) $f['subject']) !== '' ? trim((string) $f['subject']) . ': ' : '') . $f['title'];
                return [($class !== '' ? $class . '. ' : '') . ($n > 1 ? "$n new today. Latest: " : '') . $what, $class !== '' ? "Something new was shared with $class." : 'Something new was shared.'];
            };
            $ref = date('ymd') . '-' . substr(md5($class), 0, 10);
            if ((int) $f['for_students'] && !(int) ($old['for_students'] ?? 0) && ($open = sp_classes($pdo))) {
                $st = $pdo->prepare('SELECT DISTINCT s.id FROM students s JOIN student_accounts a ON a.student_id = s.id AND a.blocked = 0 JOIN classes c ON c.id IN (s.class_id, s.`2ndClass_id`)
                    WHERE s.status = 1 AND s.class_id IN (' . implode(',', $open) . ')' . $in);
                $st->execute($class !== '' ? [$class] : []);
                sp_push($pdo, $st->fetchAll(PDO::FETCH_COLUMN), 'New learning material', $say('f.for_students = 1'), 'dashboard/materials.php', 'material_new', $ref);
            }
            if ($f['audience'] === 'parents' && ($old['audience'] ?? '') !== 'parents') {
                $st = $pdo->prepare('SELECT DISTINCT p.id FROM parents p JOIN parent_student ps ON ps.parent_id = p.id AND ps.status = 1 JOIN students s ON s.id = ps.student_id AND s.status = 1
                    JOIN classes c ON c.id = s.class_id WHERE COALESCE(p.status, 1) = 1' . $in);
                $st->execute($class !== '' ? [$class] : []);
                require_once __DIR__ . '/notices.php';
                notice($pdo, 'material_new', 'parent', $st->fetchAll(PDO::FETCH_COLUMN), 'New learning material', $say("f.audience = 'parents'"), 'dashboard/materials.php', $ref);
            }
        } catch (Throwable $e) {
            error_log('material notice: ' . $e->getMessage()); // the material itself is saved
        }
    }

    function lms_portal_flash(): string
    {
        $f = $_SESSION['lms_flash'] ?? null;
        unset($_SESSION['lms_flash']);
        return $f ? '<div class="alert alert-' . lms_portal_h($f['type']) . '">' . lms_portal_h($f['message']) . '</div>' : '';
    }

    function lms_portal_classes(PDO $pdo): array
    {
        return $pdo->query('SELECT TRIM(class) FROM classes WHERE status = 1 AND TRIM(class) <> "" GROUP BY TRIM(class) ORDER BY MIN(section_id + 0), TRIM(class)')->fetchAll(PDO::FETCH_COLUMN);
    }

    function lms_portal_subjects(PDO $pdo): array
    {
        return $pdo->query('SELECT DISTINCT TRIM(subject) FROM subjects WHERE TRIM(subject) <> "" ORDER BY TRIM(subject)')->fetchAll(PDO::FETCH_COLUMN);
    }

    function lms_portal_options(array $items, string $selected, string $blank): string
    {
        // A plain list uses each item as its value; a keyed array (terms, weeks:
        // keys "1".."15", which PHP stores as ints) uses the key.
        $list = $items === [] || array_keys($items) === range(0, count($items) - 1);
        $html = '<option value="">' . lms_portal_h($blank) . '</option>';
        foreach ($items as $k => $i) {
            $v = $list ? (string) $i : (string) $k;
            $html .= '<option value="' . lms_portal_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . lms_portal_h($i) . '</option>';
        }
        return $html;
    }

    function lms_portal_terms(): array
    {
        return ['1' => 'First term', '2' => 'Second term', '3' => 'Third term'];
    }

    function lms_portal_weeks(): array
    {
        $w = [];
        for ($i = 1; $i <= 15; $i++) {
            $w[(string) $i] = 'Week ' . $i;
        }
        return $w;
    }

    /** "JSS 1 · Maths · Term 1, week 3 · Fractions" */
    function lms_portal_where(array $r): string
    {
        $when = '';
        if ($r['term'] ?? null) {
            $when = 'Term ' . (int) $r['term'] . (($r['week'] ?? null) ? ', week ' . (int) $r['week'] : '');
        } elseif ($r['week'] ?? null) {
            $when = 'Week ' . (int) $r['week'];
        }
        $parts = array_filter([trim((string) ($r['class'] ?? '')) ?: 'All classes', trim((string) ($r['subject'] ?? '')), $when, trim((string) ($r['topic'] ?? ''))]);
        return implode(' · ', $parts);
    }

    /** Class / subject / term / week / topic / description fields (add and edit). */
    function lms_portal_detail_fields(PDO $pdo, array $v, string $p, array $classes, array $subjects): string
    {
        $h = 'lms_portal_h';
        $cls = trim((string) ($v['class'] ?? ''));
        $sub = trim((string) ($v['subject'] ?? ''));
        $classes = array_values(array_unique(array_merge($classes, array_filter([$cls]))));
        $subjects = array_values(array_unique(array_merge($subjects, array_filter([$sub]))));
        return '<div class="form-row">'
            . '<div class="form-group col-md-6"><label for="' . $p . 'Class">Class</label><select class="custom-select" id="' . $p . 'Class" name="class">' . lms_portal_options($classes, $cls, 'All classes') . '</select></div>'
            . '<div class="form-group col-md-6"><label for="' . $p . 'Subject">Subject</label><select class="custom-select" id="' . $p . 'Subject" name="subject">' . lms_portal_options($subjects, $sub, 'No particular subject') . '</select></div>'
            . '</div><div class="form-row">'
            . '<div class="form-group col-6 col-md-3"><label for="' . $p . 'Term">Term</label><select class="custom-select" id="' . $p . 'Term" name="term">' . lms_portal_options(lms_portal_terms(), (string) ($v['term'] ?? ''), 'Any term') . '</select></div>'
            . '<div class="form-group col-6 col-md-3"><label for="' . $p . 'Week">Week</label><select class="custom-select" id="' . $p . 'Week" name="week">' . lms_portal_options(lms_portal_weeks(), (string) ($v['week'] ?? ''), 'Any week') . '</select></div>'
            . '<div class="form-group col-md-6"><label for="' . $p . 'Topic">Topic <span class="text-muted small">(optional)</span></label><input class="form-control" id="' . $p . 'Topic" name="topic" maxlength="255" value="' . $h($v['topic'] ?? '') . '" placeholder="e.g. Fractions"></div>'
            . '</div>'
            . '<div class="form-group"><label for="' . $p . 'Desc">Description <span class="text-muted small">(optional)</span></label><textarea class="form-control" id="' . $p . 'Desc" name="description" rows="2" maxlength="2000" placeholder="What it is and how to use it">' . $h($v['description'] ?? '') . '</textarea></div>';
    }

    /** The materials list with filters. */
    function lms_portal_list_html(PDO $pdo, array $viewer): string
    {
        $h = 'lms_portal_h';
        $fileUrl = lms_portal_url($viewer, 'file');
        $listUrl = lms_portal_url($viewer, 'list');
        $type = (string) ($_GET['type'] ?? '');
        $type = isset(LMS_TYPE_NAMES[$type]) ? $type : '';
        $class = trim((string) ($_GET['class'] ?? ''));
        $subject = trim((string) ($_GET['subject'] ?? ''));
        $term = (string) ($_GET['term'] ?? '');
        $term = isset(lms_portal_terms()[$term]) ? $term : '';
        $aud = (string) ($_GET['audience'] ?? '');
        $aud = in_array($aud, LMS_AUDIENCES, true) ? $aud : '';
        $q = trim((string) ($_GET['q'] ?? ''));
        $mine = $viewer['kind'] === 'staff' && ($_GET['mine'] ?? '') === '1';

        $where = ["f.type <> 'other'"];
        $params = [];
        if ($viewer['kind'] === 'staff') {
            $where[] = lms_staff_condition();
            $params[] = (int) $viewer['id'];
        }
        if ($mine) {
            $where[] = "f.uploader_type = 'staff' AND f.uploaded_by = ?";
            $params[] = (int) $viewer['id'];
        }
        foreach (['type' => [$type, 'f.type = ?'], 'class' => [$class, 'TRIM(f.class) = ?'], 'subject' => [$subject, 'TRIM(f.subject) = ?'],
                  'term' => [$term, 'f.term = ?'], 'audience' => [$aud, "COALESCE(f.audience, 'teachers') = ?"]] as [$val, $sql]) {
            if ($val !== '') {
                $where[] = $sql;
                $params[] = $val;
            }
        }
        if ($q !== '') {
            $where[] = '(f.title LIKE ? OR f.topic LIKE ? OR f.description LIKE ? OR f.file_name LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $st = $pdo->prepare('SELECT f.* FROM files f WHERE ' . implode(' AND ', $where)
            . ' ORDER BY f.uploaded_at DESC, f.id DESC LIMIT 500');
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $classes = lms_portal_classes($pdo);
        $subjects = lms_portal_subjects($pdo);
        $csrf = lms_portal_csrf();
        $filtered = $type . $class . $subject . $term . $aud . $q !== '' || $mine;

        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="d-flex flex-wrap align-items-center my-3">
      <div class="mr-auto">
        <h2 class="page-title mb-0">Learning materials</h2>
        <p class="text-muted mb-0 small">Notes, worksheets, videos and links for each class and subject<?= $viewer['kind'] === 'staff' ? '' : '. Choose who can see each one: management, teachers, or parents of the class' ?>.</p>
      </div>
      <a class="btn btn-primary mt-2 mt-md-0" href="<?= $h(lms_portal_url($viewer, 'add')) ?>"><span class="fe fe-plus mr-1"></span>Add material</a>
    </div>
    <?= lms_portal_flash() ?>
    <form class="card shadow-sm mb-3" method="get" action="<?= $h($listUrl) ?>">
      <div class="card-body py-3">
        <div class="form-row align-items-end">
          <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsType">Type</label>
            <select class="custom-select custom-select-sm" id="lmsType" name="type"><?= lms_portal_options(LMS_TYPE_NAMES, $type, 'All types') ?></select></div>
          <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsClass">Class</label>
            <select class="custom-select custom-select-sm" id="lmsClass" name="class"><?= lms_portal_options(in_array($class, $classes, true) || $class === '' ? $classes : array_merge($classes, [$class]), $class, 'All classes') ?></select></div>
          <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsSubject">Subject</label>
            <select class="custom-select custom-select-sm" id="lmsSubject" name="subject"><?= lms_portal_options($subjects, $subject, 'All subjects') ?></select></div>
          <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsTerm">Term</label>
            <select class="custom-select custom-select-sm" id="lmsTerm" name="term"><?= lms_portal_options(lms_portal_terms(), $term, 'All terms') ?></select></div>
          <?php if ($viewer['kind'] !== 'staff'): ?>
            <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsAud">Who can see</label>
              <select class="custom-select custom-select-sm" id="lmsAud" name="audience"><?= lms_portal_options(['management' => 'Management only', 'teachers' => 'Teachers', 'parents' => 'Teachers & parents'], $aud, 'Anyone') ?></select></div>
          <?php endif; ?>
          <div class="col-6 col-md mb-2"><label class="small mb-1" for="lmsQ">Search</label>
            <input class="form-control form-control-sm" id="lmsQ" name="q" value="<?= $h($q) ?>" placeholder="Title or topic"></div>
          <div class="col-12 col-md-auto mb-2">
            <?php if ($viewer['kind'] === 'staff'): ?><div class="custom-control custom-checkbox small mb-1"><input type="checkbox" class="custom-control-input" id="lmsMine" name="mine" value="1"<?= $mine ? ' checked' : '' ?>><label class="custom-control-label" for="lmsMine">Only mine</label></div><?php endif; ?>
            <button class="btn btn-sm btn-outline-primary">Show</button>
            <?php if ($filtered): ?><a class="btn btn-sm btn-link" href="<?= $h($listUrl) ?>">Clear</a><?php endif; ?>
          </div>
        </div>
      </div>
    </form>

    <div class="card shadow-sm mb-4">
      <div class="list-group list-group-flush">
        <?php foreach ($rows as $r):
            $id = (int) $r['id'];
            $isFile = !in_array($r['type'], ['link', 'note'], true);
            $can = lms_portal_can_manage($viewer, $r);
            $open = $fileUrl . (strpos($fileUrl, '?') === false ? '?' : '&') . 'id=' . $id; ?>
          <div class="list-group-item">
            <div class="d-flex flex-wrap align-items-center">
              <span class="fe fe-<?= lms_type_icon($r['type']) ?> fe-24 text-muted mr-3"></span>
              <div class="mr-auto" style="min-width:0;flex:1 1 260px">
                <a class="font-weight-bold" href="<?= $h($open) ?>" target="_blank" rel="noopener"><?= $h($r['title']) ?></a>
                <div class="small text-muted"><?= $h(lms_portal_where($r)) ?></div>
                <?php if (trim((string) ($r['description'] ?? '')) !== ''): ?><div class="small"><?= $h($r['description']) ?></div><?php endif; ?>
                <div class="small text-muted"><?= $h(rtrim(LMS_TYPE_NAMES[$r['type']] ?? 'File', 's')) ?><?= $isFile && $r['size'] ? ' · ' . $h(lms_human_size($r['size'])) : '' ?> · <?= $h(date('j M Y', strtotime((string) $r['uploaded_at']))) ?><?= $viewer['kind'] === 'staff' && lms_staff_owns($r, (int) $viewer['id']) ? ' · added by you' : '' ?></div>
              </div>
              <div class="mt-2 mt-md-0 text-nowrap">
                <?= lms_audience_badge($r['audience'] ?? null) ?>
<?php if (!empty($r['for_students']) && sp_ready($pdo)): ?><span class="badge badge-success"><span class="fe fe-book-open mr-1"></span>Students</span><?php endif; ?>
                <a class="btn btn-sm btn-outline-secondary ml-2" href="<?= $h($open) ?>" target="_blank" rel="noopener"><?= $r['type'] === 'link' ? 'Visit' : 'Open' ?></a>
                <?php if ($isFile): ?><a class="btn btn-sm btn-outline-secondary" href="<?= $h($open) ?>&amp;download=1">Download</a><?php endif; ?>
                <?php if ($can): ?><button type="button" class="btn btn-sm btn-outline-primary" onclick="var e=document.getElementById('lmsEdit<?= $id ?>');e.hidden=!e.hidden">Edit</button><?php endif; ?>
              </div>
            </div>
            <?php if ($can): ?>
              <div id="lmsEdit<?= $id ?>" hidden class="border-top mt-3 pt-3">
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
                  <div class="form-group"><label for="t<?= $id ?>">Title</label><input class="form-control" id="t<?= $id ?>" name="title" value="<?= $h($r['title']) ?>" maxlength="255" required></div>
                  <?php if ($r['type'] === 'link'): ?>
                    <div class="form-group"><label for="u<?= $id ?>">Web address</label><input type="url" class="form-control" id="u<?= $id ?>" name="url" value="<?= $h($r['file_path']) ?>" required></div>
                  <?php elseif ($r['type'] === 'note'): ?>
                    <div class="form-group"><label for="n<?= $id ?>">Note</label><textarea class="form-control" id="n<?= $id ?>" name="content" rows="6" required><?= $h($r['content'] ?? '') ?></textarea></div>
                  <?php endif; ?>
                  <?= lms_portal_detail_fields($pdo, $r, 'e' . $id, $classes, $subjects) ?>
                  <?= lms_audience_field(lms_audience($r['audience'] ?? null), $viewer['kind'] === 'staff' ? 'staff' : 'management', 'audience') ?>
                  <button class="btn btn-sm btn-primary" name="lms_action" value="edit">Save</button>
                  <button class="btn btn-sm btn-outline-danger" name="lms_action" value="delete" formnovalidate data-confirm="<?= $h('Delete "' . $r['title'] . '"? Nobody can open it any more.') ?>">Delete</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$rows): ?><div class="list-group-item text-center text-muted py-5"><?= $filtered ? 'Nothing matches these filters.' : 'No materials yet. Use "Add material" to share the first one.' ?></div><?php endif; ?>
      </div>
    </div>
    <?php if ($viewer['kind'] === 'staff'): ?><p class="small text-muted">You see materials shared with teachers, plus your own. You can edit or delete only what you added.</p><?php endif; ?>
  </div></div>
</div>
<?php
        // Radio ids must be unique per edit form.
        $html = (string) ob_get_clean();
        $n = 0;
        return preg_replace_callback('/(id|for)="audience_(management|teachers|parents)"/', function ($m) use (&$n) {
            return $m[1] . '="audience_' . $m[2] . '_' . intdiv($n++, 2) . '"';
        }, $html);
    }

    /** The "add material" form: a file, a web link or a written note. */
    function lms_portal_upload_html(PDO $pdo, array $viewer): string
    {
        $h = 'lms_portal_h';
        $d = $_SESSION['lms_draft'] ?? [];
        unset($_SESSION['lms_draft']);
        $kind = in_array($d['kind'] ?? '', ['file', 'link', 'note'], true) ? $d['kind'] : 'file';
        $guard = $d ? 'unsaved' : '';
        if (!$d) { // opened from a class page: the class and subject are filled in
            $from = static fn(string $k): string => is_string($_GET[$k] ?? null) ? mb_substr(trim($_GET[$k]), 0, 100) : '';
            $d = array_filter(['class' => in_array($from('class'), lms_portal_classes($pdo), true) ? $from('class') : '', 'subject' => in_array($from('subject'), lms_portal_subjects($pdo), true) ? $from('subject') : '']);
            if ($d && $from('students') === '1') {
                $_SESSION['lms_draft_students'] = true;
            }
        }
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-9">
    <div class="d-flex align-items-center my-3"><h2 class="page-title mb-0 mr-auto">Add material</h2><a class="btn btn-outline-secondary" href="<?= $h(lms_portal_url($viewer, 'list')) ?>">Back to materials</a></div>
    <?= lms_portal_flash() ?>
    <form method="post" enctype="multipart/form-data" class="card shadow-sm" id="lmsAddForm" data-guard="<?= $guard ?>" action="<?= $h(lms_portal_url($viewer, 'add')) ?>">
      <input type="hidden" name="csrf_token" value="<?= $h(lms_portal_csrf()) ?>"><input type="hidden" name="lms_action" value="upload">
      <div class="card-body">
        <div class="form-group">
          <label class="d-block">What are you adding?</label>
          <div class="btn-group btn-group-toggle flex-wrap" data-toggle="buttons">
            <?php foreach (['file' => ['upload', 'A file'], 'link' => ['link', 'A link (e.g. YouTube)'], 'note' => ['edit-3', 'A written note']] as $k => [$icon, $label]): ?>
              <label class="btn btn-outline-primary<?= $kind === $k ? ' active' : '' ?>"><input type="radio" name="kind" value="<?= $k ?>" autocomplete="off"<?= $kind === $k ? ' checked' : '' ?>><span class="fe fe-<?= $icon ?> mr-1"></span><?= $h($label) ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-group"><label for="upTitle">Title</label><input class="form-control" id="upTitle" name="name" maxlength="255" required value="<?= $h($d['name'] ?? '') ?>" placeholder="e.g. Fractions – worksheet 2"></div>

        <div class="form-group lms-kind" data-kind="file"><label for="upFile">File</label><input type="file" class="form-control-file" id="upFile" name="file"<?= upload_attrs(LMS_MAX_BYTES) ?>
          accept="<?= $h('.' . implode(',.', array_merge(...array_values(LMS_EXTENSIONS)))) ?>">
          <small class="form-text text-muted">Document (PDF, Word, PowerPoint, Excel…), picture, audio or video. Up to <?= upload_words(upload_most(LMS_MAX_BYTES)) ?>. For a long video, use a link.</small></div>
        <div class="form-group lms-kind" data-kind="link"><label for="upUrl">Web address</label><input type="url" class="form-control" id="upUrl" name="url" value="<?= $h($d['url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=…">
          <small class="form-text text-muted">A YouTube video, a website or a shared document. People open it in a new tab.</small></div>
        <div class="form-group lms-kind" data-kind="note"><label for="upContent">Note</label><textarea class="form-control" id="upContent" name="content" rows="8" placeholder="Type or paste the note"><?= $h($d['content'] ?? '') ?></textarea></div>

        <?= lms_portal_detail_fields($pdo, $d, 'up', lms_portal_classes($pdo), lms_portal_subjects($pdo)) ?>
        <?= lms_audience_field((string) ($d['audience'] ?? 'teachers'), $viewer['kind'] === 'staff' ? 'staff' : 'management') ?>
      </div>
      <div class="card-footer text-right"><button class="btn btn-primary"><span class="fe fe-check mr-1"></span>Add</button></div>
    </form>
  </div></div>
</div>
<?= form_script('form-guard') . form_script('file-check') ?>
<script>
(function () {
  var form = document.getElementById('lmsAddForm');
  function show() {
    var k = (form.querySelector('input[name=kind]:checked') || {}).value || 'file';
    form.querySelectorAll('.lms-kind').forEach(function (el) {
      var on = el.getAttribute('data-kind') === k;
      el.style.display = on ? '' : 'none';
      el.querySelectorAll('input,textarea').forEach(function (i) { i.required = on; i.disabled = !on; });
    });
  }
  form.querySelectorAll('input[name=kind]').forEach(function (r) { r.addEventListener('change', show); });
  // Bootstrap's button toggles change the radio without a change event in some versions.
  form.querySelectorAll('.btn-group-toggle label').forEach(function (l) { l.addEventListener('click', function () { setTimeout(show, 0); }); });
  show();
})();
</script>
<?php
        return (string) ob_get_clean();
    }
}
