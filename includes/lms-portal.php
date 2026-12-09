<?php
/**
 * The Learning Materials list and upload form shared by the staff portal
 * (teachers) and the admin portal (management). Each portal page keeps its
 * own header and sidebar and calls:
 *
 *   $viewer = ['kind' => 'staff'|'admin', 'id' => (int) $user_id];
 *   lms_portal_post($pdo, $viewer);            // handles edit / delete / upload, then redirects
 *   echo lms_portal_list_html($pdo, $viewer);  // or lms_portal_upload_html(...)
 *
 * Teachers see what lms_staff_condition() allows and can change or delete only
 * their own uploads. Admins (management) see and manage everything.
 */

require_once __DIR__ . '/lms-materials.php';

if (!function_exists('lms_portal_post')) {
    function lms_portal_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    function lms_portal_csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** One file the viewer may see, or null. */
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

    /** Handles POSTed upload / edit / delete. Redirects (PRG) when it handled one. */
    function lms_portal_post(PDO $pdo, array $viewer, string $back = 'index.php'): void
    {
        lms_ensure($pdo);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['lms_action'])) {
            return;
        }
        $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
        if (hash_equals(lms_portal_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
            $action = (string) $_POST['lms_action'];
            try {
                if ($action === 'upload') {
                    lms_save_upload($pdo, $_FILES['file'] ?? null, $_POST, $viewer['kind'], (int) $viewer['id']);
                    $flash = ['type' => 'success', 'message' => '"' . trim((string) $_POST['name']) . '" was uploaded (' . lms_audience_label($_POST['audience'] ?? '') . ').'];
                    $back = 'index.php';
                } else {
                    $row = lms_portal_file($pdo, $viewer, (int) ($_POST['id'] ?? 0));
                    if (!$row || !lms_portal_can_manage($viewer, $row)) {
                        $flash = ['type' => 'danger', 'message' => 'You can only change files you uploaded.'];
                    } elseif ($action === 'edit') {
                        lms_update($pdo, (int) $row['id'], $_POST);
                        $flash = ['type' => 'success', 'message' => 'Saved.'];
                    } elseif ($action === 'delete') {
                        lms_delete($pdo, $row);
                        $flash = ['type' => 'success', 'message' => '"' . $row['title'] . '" was deleted.'];
                    }
                }
            } catch (RuntimeException $e) {
                $flash = ['type' => 'danger', 'message' => $e->getMessage()];
                if ($action === 'upload') {
                    $back = 'upload.php';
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

    function lms_portal_flash(): string
    {
        $f = $_SESSION['lms_flash'] ?? null;
        unset($_SESSION['lms_flash']);
        return $f ? '<div class="alert alert-' . lms_portal_h($f['type']) . '">' . lms_portal_h($f['message']) . '</div>' : '';
    }

    function lms_portal_classes(PDO $pdo): array
    {
        return $pdo->query('SELECT DISTINCT TRIM(class) FROM classes WHERE TRIM(class) <> "" ORDER BY TRIM(class)')->fetchAll(PDO::FETCH_COLUMN);
    }

    function lms_portal_subjects(PDO $pdo): array
    {
        return $pdo->query('SELECT DISTINCT TRIM(subject) FROM subjects WHERE TRIM(subject) <> "" ORDER BY TRIM(subject)')->fetchAll(PDO::FETCH_COLUMN);
    }

    function lms_portal_options(array $items, string $selected, string $blank): string
    {
        $html = '<option value="">' . lms_portal_h($blank) . '</option>';
        foreach ($items as $i) {
            $html .= '<option value="' . lms_portal_h($i) . '"' . ($i === $selected ? ' selected' : '') . '>' . lms_portal_h($i) . '</option>';
        }
        return $html;
    }

    /** The materials list with filters. $fileUrl is the page that streams a file (?id=). */
    function lms_portal_list_html(PDO $pdo, array $viewer, string $fileUrl = 'file.php'): string
    {
        $h = 'lms_portal_h';
        $type = (string) ($_GET['type'] ?? '');
        $type = in_array($type, ['video', 'audio', 'image', 'document'], true) ? $type : '';
        $class = trim((string) ($_GET['class'] ?? ''));
        $subject = trim((string) ($_GET['subject'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));
        $folder = (int) ($_GET['folder'] ?? 0);
        $mine = $viewer['kind'] === 'staff' && ($_GET['mine'] ?? '') === '1';

        $where = ['1 = 1'];
        $params = [];
        if ($viewer['kind'] === 'staff') {
            $where[] = lms_staff_condition();
            $params[] = (int) $viewer['id'];
        }
        if ($mine) {
            $where[] = "f.uploader_type = 'staff' AND f.uploaded_by = ?";
            $params[] = (int) $viewer['id'];
        }
        if ($type !== '') {
            $where[] = 'f.type = ?';
            $params[] = $type;
        }
        if ($class !== '') {
            $where[] = 'TRIM(f.class) = ?';
            $params[] = $class;
        }
        if ($subject !== '') {
            $where[] = 'TRIM(f.subject) = ?';
            $params[] = $subject;
        }
        if ($folder) {
            $where[] = 'f.folder = ?';
            $params[] = $folder;
        }
        if ($q !== '') {
            $where[] = '(f.title LIKE ? OR f.file_name LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $st = $pdo->prepare('SELECT f.* FROM files f WHERE ' . implode(' AND ', $where) . ' ORDER BY f.uploaded_at DESC, f.id DESC LIMIT 500');
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $classes = lms_portal_classes($pdo);
        $subjects = lms_portal_subjects($pdo);
        $folders = $pdo->query('SELECT id, name FROM folders ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
        $csrf = lms_portal_csrf();
        $typeNames = ['' => 'All files', 'video' => 'Videos', 'audio' => 'Audio', 'image' => 'Pictures', 'document' => 'Documents'];

        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="d-flex flex-wrap align-items-center my-3">
      <h2 class="page-title mb-0 mr-auto"><?= $h($typeNames[$type]) ?></h2>
      <a class="btn btn-primary" href="upload.php"><span class="fe fe-upload mr-1"></span>Upload</a>
    </div>
    <?= lms_portal_flash() ?>
    <form class="card shadow-sm mb-3" method="get">
      <div class="card-body py-3">
        <div class="form-row align-items-end">
          <div class="col-6 col-md-2 mb-2"><label class="small mb-1" for="lmsType">Type</label>
            <select class="custom-select custom-select-sm" id="lmsType" name="type"><?php foreach ($typeNames as $k => $v): ?><option value="<?= $k ?>"<?= $k === $type ? ' selected' : '' ?>><?= $h($v) ?></option><?php endforeach; ?></select></div>
          <div class="col-6 col-md-2 mb-2"><label class="small mb-1" for="lmsClass">Class</label>
            <select class="custom-select custom-select-sm" id="lmsClass" name="class"><?= lms_portal_options($classes, $class, 'All classes') ?></select></div>
          <div class="col-6 col-md-2 mb-2"><label class="small mb-1" for="lmsSubject">Subject</label>
            <select class="custom-select custom-select-sm" id="lmsSubject" name="subject"><?= lms_portal_options($subjects, $subject, 'All subjects') ?></select></div>
          <?php if ($folders): ?><div class="col-6 col-md-2 mb-2"><label class="small mb-1" for="lmsFolder">Folder</label>
            <select class="custom-select custom-select-sm" id="lmsFolder" name="folder"><option value="">All folders</option><?php foreach ($folders as $fid => $fname): ?><option value="<?= (int) $fid ?>"<?= $folder === (int) $fid ? ' selected' : '' ?>><?= $h($fname) ?></option><?php endforeach; ?></select></div><?php endif; ?>
          <div class="col-6 col-md-<?= $folders ? 2 : 3 ?> mb-2"><label class="small mb-1" for="lmsQ">Search</label>
            <input class="form-control form-control-sm" id="lmsQ" name="q" value="<?= $h($q) ?>" placeholder="Title"></div>
          <div class="col-12 col-md-2 mb-2">
            <?php if ($viewer['kind'] === 'staff'): ?><div class="custom-control custom-checkbox small mb-1"><input type="checkbox" class="custom-control-input" id="lmsMine" name="mine" value="1"<?= $mine ? ' checked' : '' ?>><label class="custom-control-label" for="lmsMine">Only my uploads</label></div><?php endif; ?>
            <button class="btn btn-sm btn-outline-primary btn-block">Show</button></div>
        </div>
      </div>
    </form>

    <div class="card shadow-sm mb-4">
      <div class="list-group list-group-flush">
        <?php foreach ($rows as $r):
            $id = (int) $r['id'];
            $can = lms_portal_can_manage($viewer, $r); ?>
          <div class="list-group-item">
            <div class="d-flex flex-wrap align-items-center">
              <span class="fe fe-<?= lms_type_icon($r['type']) ?> fe-24 text-muted mr-3"></span>
              <div class="mr-auto" style="min-width:0">
                <a class="font-weight-bold" href="<?= $h($fileUrl) ?>?id=<?= $id ?>" target="_blank" rel="noopener"><?= $h($r['title']) ?></a>
                <div class="small text-muted"><?= $h(trim(($r['class'] ?? '') . ' · ' . ($r['subject'] ?? ''), ' ·')) ?: 'No class' ?> · <?= $h(lms_human_size($r['size'])) ?> · <?= $h(date('j M Y', strtotime((string) $r['uploaded_at']))) ?><?= ($r['uploader_type'] ?? '') === 'staff' && (int) $r['uploaded_by'] === (int) $viewer['id'] && $viewer['kind'] === 'staff' ? ' · uploaded by you' : '' ?></div>
              </div>
              <div class="mt-2 mt-md-0 text-nowrap">
                <?= lms_audience_badge($r['audience'] ?? null) ?>
                <a class="btn btn-sm btn-outline-secondary ml-2" href="<?= $h($fileUrl) ?>?id=<?= $id ?>" target="_blank" rel="noopener">Open</a>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $h($fileUrl) ?>?id=<?= $id ?>&amp;download=1">Download</a>
                <?php if ($can): ?><button type="button" class="btn btn-sm btn-outline-primary" onclick="var e=document.getElementById('lmsEdit<?= $id ?>');e.hidden=!e.hidden">Edit</button><?php endif; ?>
              </div>
            </div>
            <?php if ($can): ?>
              <div id="lmsEdit<?= $id ?>" hidden class="border-top mt-3 pt-3">
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
                  <div class="form-row">
                    <div class="form-group col-md-4"><label class="small" for="t<?= $id ?>">Title</label><input class="form-control form-control-sm" id="t<?= $id ?>" name="title" value="<?= $h($r['title']) ?>" maxlength="255" required></div>
                    <div class="form-group col-md-4"><label class="small" for="c<?= $id ?>">Class</label><select class="custom-select custom-select-sm" id="c<?= $id ?>" name="class"><?= lms_portal_options(array_unique(array_merge($classes, array_filter([trim((string) $r['class'])]))), trim((string) $r['class']), 'No class') ?></select></div>
                    <div class="form-group col-md-4"><label class="small" for="s<?= $id ?>">Subject</label><select class="custom-select custom-select-sm" id="s<?= $id ?>" name="subject"><?= lms_portal_options(array_unique(array_merge($subjects, array_filter([trim((string) $r['subject'])]))), trim((string) $r['subject']), 'No subject') ?></select></div>
                  </div>
                  <?= lms_audience_field(lms_audience($r['audience'] ?? null), $viewer['kind'] === 'staff' ? 'staff' : 'management', 'audience') ?>
                  <button class="btn btn-sm btn-primary" name="lms_action" value="edit">Save</button>
                  <button class="btn btn-sm btn-outline-danger" name="lms_action" value="delete" formnovalidate onclick="return confirm('Delete this file for everyone?')">Delete</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$rows): ?><div class="list-group-item text-center text-muted py-5">No files here yet.</div><?php endif; ?>
      </div>
    </div>
    <?php if ($viewer['kind'] === 'staff'): ?><p class="small text-muted">You see files shared with teachers, plus your own. You can edit or delete only files you uploaded.</p><?php endif; ?>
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

    /** The upload form. */
    function lms_portal_upload_html(PDO $pdo, array $viewer): string
    {
        $h = 'lms_portal_h';
        $folders = $pdo->query('SELECT id, name FROM folders ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-8">
    <div class="d-flex align-items-center my-3"><h2 class="page-title mb-0 mr-auto">Upload a file</h2><a class="btn btn-outline-secondary" href="index.php">Back to files</a></div>
    <?= lms_portal_flash() ?>
    <form method="post" enctype="multipart/form-data" class="card shadow-sm">
      <input type="hidden" name="csrf_token" value="<?= $h(lms_portal_csrf()) ?>"><input type="hidden" name="lms_action" value="upload">
      <div class="card-body">
        <div class="form-group"><label for="upTitle">Title</label><input class="form-control" id="upTitle" name="name" maxlength="255" required placeholder="e.g. Fractions – week 3 notes"></div>
        <div class="form-row">
          <div class="form-group col-md-6"><label for="upClass">Class</label><select class="custom-select" id="upClass" name="class"><?= lms_portal_options(lms_portal_classes($pdo), '', 'Choose a class') ?></select></div>
          <div class="form-group col-md-6"><label for="upSubject">Subject</label><select class="custom-select" id="upSubject" name="subject"><?= lms_portal_options(lms_portal_subjects($pdo), '', 'Choose a subject') ?></select></div>
        </div>
        <?php if ($folders): ?>
          <div class="form-group"><label for="upFolder">Folder <span class="text-muted">(optional)</span></label><select class="custom-select" id="upFolder" name="folder"><option value="">No folder</option><?php foreach ($folders as $f): ?><option value="<?= (int) $f['id'] ?>"><?= $h($f['name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <?= lms_audience_field('teachers', $viewer['kind'] === 'staff' ? 'staff' : 'management') ?>
        <div class="form-group mb-0"><label for="upFile">File</label><input type="file" class="form-control-file" id="upFile" name="file" required
          accept="<?= $h('.' . implode(',.', array_merge(...array_values(LMS_EXTENSIONS)))) ?>">
          <small class="form-text text-muted">Video, audio, picture or document (PDF, Word, PowerPoint, Excel…). Up to 100MB, or the server's limit if lower.</small></div>
      </div>
      <div class="card-footer text-right"><button class="btn btn-primary"><span class="fe fe-upload mr-1"></span>Upload</button></div>
    </form>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }
}
