<?php
/**
 * Assignment pages shared by the staff portal (a teacher's own assignments)
 * and super-admin (every assignment). One page, three views:
 *   (default)   the list
 *   ?new=1      add form          ?edit=ID   edit form
 *   ?id=ID      the assignment, with the score sheet
 *
 * $viewer = ['kind' => 'staff'|'super-admin', 'id' => staff/user id,
 *            'self' => this page, 'file' => attachment page, 'name' => full name]
 */

require_once __DIR__ . '/assignments.php';
require_once __DIR__ . '/upload-limit.php';
require_once __DIR__ . '/student-portal.php';

if (!function_exists('asg_ui_post')) {
    function asg_ui_csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    function asg_ui_flash(?string $msg = null, string $kind = 'success'): string
    {
        if ($msg !== null) {
            $_SESSION['asg_flash'] = [$msg, $kind];
            return '';
        }
        $f = $_SESSION['asg_flash'] ?? null;
        unset($_SESSION['asg_flash']);
        return $f ? '<div class="alert alert-' . asg_h($f[1]) . '">' . asg_h($f[0]) . '</div>' : '';
    }

    /** May this viewer change this assignment? */
    function asg_ui_can(PDO $pdo, array $viewer, array $row): bool
    {
        return in_array($viewer['kind'], ['super-admin', 'admin'], true) || asg_teacher_can($pdo, $row, (int) $viewer['id']);
    }

    /** Load an assignment the viewer may see (teachers: what they set, and their present subjects). */
    function asg_ui_row(PDO $pdo, array $viewer, int $id): ?array
    {
        $row = $id > 0 ? asg_get($pdo, $id) : null;
        return $row && asg_ui_can($pdo, $viewer, $row) ? $row : null;
    }

    function asg_ui_log(PDO $pdo, array $viewer, string $action, string $summary): void
    {
        if (in_array($viewer['kind'], ['super-admin', 'admin'], true) && function_exists('activity_log')) {
            activity_log($pdo, $viewer['kind'], (int) $viewer['id'], (string) ($viewer['name'] ?? ''), $action, 'Assignments', $summary);
        }
    }

    /** Handles every form on the page, then redirects (POST/redirect/GET). */
    function asg_ui_post(PDO $pdo, array $viewer): void
    {
        asg_ensure($pdo);
        $tooLarge = upload_too_large((string) $viewer['kind']);
        if ($tooLarge !== '') {
            asg_ui_flash($tooLarge, 'danger');
            $from = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
            header('Location: ' . $viewer['self'] . (preg_match('/^(new=1|edit=\d+)$/', $from) ? '?' . $from : ''));
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['asg_action'])) {
            return;
        }
        $self = $viewer['self'];
        if (!hash_equals(asg_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
            asg_ui_flash('Your session expired. Please try again.', 'danger');
            header('Location: ' . $self);
            exit;
        }
        $action = (string) $_POST['asg_action'];
        $id = (int) ($_POST['id'] ?? 0);
        $staffId = $viewer['kind'] === 'staff' ? (int) $viewer['id'] : null;
        $office = $viewer['kind'] === 'staff' ? null : ($viewer['kind'] === 'admin' ? (int) $viewer['id'] : 0); // who acts for a teacher
        $back = $self;
        try {
            if ($action === 'save') {
                $row = $id ? asg_ui_row($pdo, $viewer, $id) : null;
                if ($id && !$row) {
                    throw new RuntimeException('Assignment not found.');
                }
                $back = $self . ($id ? '?edit=' . $id : '?new=1');
                $newId = asg_save($pdo, $_POST, $_FILES['attachment'] ?? null, $staffId, $row);
                $saved = asg_get($pdo, $newId);
                $row ? asg_tell_changed($pdo, $row, $saved, $office) : asg_tell_new($pdo, $saved, $office);
                $msg = '"' . $saved['title'] . '" was ' . ($row ? 'saved.' : 'set for ' . $saved['class'] . '.');
                if (!$row && !empty($_POST['email_parents'])) {
                    $msg .= ' ' . asg_ui_email_summary(asg_email_parents($pdo, $saved, (string) ($GLOBALS['school_name'] ?? '') ?: 'The school'));
                }
                asg_ui_log($pdo, $viewer, $row ? 'update' : 'create', ($row ? 'Edited' : 'Set') . " assignment \"{$saved['title']}\" ({$saved['subject']}, {$saved['class']})");
                asg_ui_flash($msg);
                unset($_SESSION['asg_draft']);
                header('Location: ' . $self . '?id=' . $newId);
                exit;
            }
            $row = asg_ui_row($pdo, $viewer, $id);
            if (!$row) {
                throw new RuntimeException('Assignment not found.');
            }
            $back = $self . '?id=' . $id;
            if ($action === 'delete') {
                $todo = asg_not_handed_in($pdo, $row);
                asg_delete($pdo, $row);
                asg_tell_cancelled($pdo, $row, $todo, $office);
                asg_ui_log($pdo, $viewer, 'delete', "Deleted assignment \"{$row['title']}\" ({$row['subject']}, {$row['class']})");
                asg_ui_flash('"' . $row['title'] . '" was deleted.');
                header('Location: ' . $self);
                exit;
            }
            if ($action === 'scores') {
                [$saved, $copied, $skipped, $changed, $first, $missing] = asg_save_scores($pdo, $row, $_POST, (int) $viewer['id'], !empty($_POST['to_ca']));
                asg_tell_marked($pdo, $row, $first, $missing);
                $msg = 'Saved marking for ' . $saved . ' pupil' . ($saved === 1 ? '' : 's') . '.';
                if (!empty($_POST['email_marks']) && $changed) {
                    $msg .= ' New scores for ' . count($changed) . ' pupil' . (count($changed) === 1 ? '' : 's') . ': '
                        . asg_ui_email_summary(asg_email_marks($pdo, $row, $changed, (string) ($GLOBALS['school_name'] ?? '') ?: 'The school'));
                }
                if (!empty($_POST['to_ca'])) {
                    $caName = asg_ca_columns($pdo, (int) $row['class_id'])[(int) $row['ca_assessment_id']]['name'] ?? 'C.A.';
                    $msg .= ' ' . $copied . ' score' . ($copied === 1 ? '' : 's') . ' copied into empty ' . $caName . ' marks.';
                    if ($skipped) {
                        $diff = count(asg_ca_conflicts($pdo, $row));
                        $msg .= ' ' . $skipped . ' pupil' . ($skipped === 1 ? '' : 's') . ' already had a ' . $caName . ' mark (or ABS) and ' . ($skipped === 1 ? 'was' : 'were') . ' left as they are'
                            . ($diff ? '; ' . $diff . ' of them ' . ($diff === 1 ? 'has' : 'have') . ' a different mark, listed below.' : ' (same mark as the homework).');
                    }
                }
                asg_ui_log($pdo, $viewer, 'update', "Marked assignment \"{$row['title']}\"" . (!empty($_POST['to_ca']) ? ' and copied scores to C.A.' : ''));
                asg_ui_flash($msg);
                header('Location: ' . $back);
                exit;
            }
            if ($action === 'ca_replace') {
                $ids = (array) ($_POST['replace'] ?? []);
                if (!$ids) {
                    throw new RuntimeException('Tick the pupils whose C.A. mark you want to replace.');
                }
                $done = asg_ca_replace($pdo, $row, $ids);
                if (!$done) {
                    throw new RuntimeException('Nothing was replaced: those marks no longer differ from the homework.');
                }
                $list = implode(', ', array_map(fn($d) => $d[0] . ' ' . $d[1] . ' → ' . $d[2], $done));
                asg_ui_log($pdo, $viewer, 'update', "Replaced C.A. marks from assignment \"{$row['title']}\": $list");
                if ($viewer['kind'] === 'staff') {
                    error_log("assignments: staff {$viewer['id']} replaced C.A. marks from assignment {$row['id']}: $list");
                }
                asg_ui_flash('Replaced the C.A. mark of ' . count($done) . ' pupil' . (count($done) === 1 ? '' : 's') . '.');
                header('Location: ' . $back);
                exit;
            }
            if ($action === 'email') {
                asg_ui_flash(asg_ui_email_summary(asg_email_parents($pdo, $row, (string) ($GLOBALS['school_name'] ?? '') ?: 'The school')));
                header('Location: ' . $back);
                exit;
            }
            throw new RuntimeException('Unknown action.');
        } catch (PDOException $e) {
            // A database error: log it, never show it.
            error_log('assignments: ' . $e->getMessage());
            asg_ui_flash('Something went wrong saving this. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            if ($action === 'save') {
                $_SESSION['asg_draft'] = array_intersect_key($_POST, array_flip(['title', 'description', 'subject_id', 'due_date', 'max_score', 'ca_assessment_id', 'email_parents']));
            }
            asg_ui_flash($e->getMessage(), 'danger');
        } catch (Throwable $e) {
            error_log('assignments: ' . $e->getMessage());
            asg_ui_flash('Something went wrong. Please try again.', 'danger');
        }
        header('Location: ' . $back);
        exit;
    }

    function asg_ui_email_summary(array $r): string
    {
        [$ok, $fail, $none] = $r;
        $parts = [$ok . ' parent' . ($ok === 1 ? '' : 's') . ' emailed'];
        if ($fail) {
            $parts[] = $fail . ' email' . ($fail === 1 ? '' : 's') . ' failed (check Settings > Email sending)';
        }
        if ($none) {
            $parts[] = $none . ' without an email address';
        }
        return implode(', ', $parts) . '.';
    }

    function asg_ui_url(array $viewer, string $query = ''): string
    {
        return $viewer['self'] . ($query !== '' ? '?' . $query : '');
    }

    /** Whichever view the query string asks for. */
    function asg_ui_html(PDO $pdo, array $viewer): string
    {
        asg_ensure($pdo);
        if (isset($_GET['new'])) {
            return asg_ui_form_html($pdo, $viewer, null);
        }
        if (isset($_GET['edit'])) {
            $row = asg_ui_row($pdo, $viewer, (int) $_GET['edit']);
            return $row ? asg_ui_form_html($pdo, $viewer, $row) : asg_ui_missing($viewer);
        }
        if (isset($_GET['id'])) {
            $row = asg_ui_row($pdo, $viewer, (int) $_GET['id']);
            return $row ? asg_ui_detail_html($pdo, $viewer, $row) : asg_ui_missing($viewer);
        }
        return asg_ui_list_html($pdo, $viewer);
    }

    function asg_ui_missing(array $viewer): string
    {
        return '<div class="container-fluid"><div class="alert alert-warning my-3">That assignment was not found. <a href="' . asg_h($viewer['self']) . '">Back to assignments</a></div></div>';
    }

    function asg_ui_list_html(PDO $pdo, array $viewer): string
    {
        $admin = in_array($viewer['kind'], ['super-admin', 'admin'], true);
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        if ($admin) {
            $f['class_id'] = (int) ($_GET['class_id'] ?? 0);
            $f['teacher_id'] = (int) ($_GET['teacher_id'] ?? 0);
        } else {
            $f['for_teacher'] = (int) $viewer['id'];
        }
        $list = null; // a teacher's own list: filters, and what waits for marking first
        if (!$admin) {
            require_once __DIR__ . '/homework-list.php';
            $f['q'] = '';
            $list = hwl_apply($pdo, asg_list($pdo, $f), hwl_choice((int) $viewer['id']));
        }
        $rows = $list ? $list['rows'] : asg_list($pdo, $f);
        $classes = [];
        if ($admin) {
            require_once __DIR__ . '/class-list.php';
            $classes = class_list_names($pdo, $f['class_id']);
        }
        $teachers = $admin ? $pdo->query("SELECT DISTINCT t.id, CONCAT(t.first_name, ' ', t.last_name) FROM assignments a JOIN staffs t ON t.id = a.teacher_id ORDER BY 2")->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $opt = function (array $items, int $sel, string $blank): string {
            $h = '<option value="">' . asg_h($blank) . '</option>';
            foreach ($items as $k => $v) {
                $h .= '<option value="' . (int) $k . '"' . ((int) $k === $sel ? ' selected' : '') . '>' . asg_h($v) . '</option>';
            }
            return $h;
        };
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="d-flex flex-wrap align-items-center my-3">
      <div class="mr-auto"><h2 class="page-title mb-0">Assignments</h2>
        <p class="text-muted mb-0 small"><?= $admin ? (sp_ready($pdo) ? 'Homework set by every teacher. Students and parents see it in their portals.' : 'Homework set by every teacher. Parents see these in the parent portal.') : (sp_ready($pdo) ? 'Homework you have set. Students and parents of the class see it in their portals.' : 'Homework you have set. Parents of the class see it in the parent portal.') ?></p></div>
      <a class="btn btn-primary mt-2 mt-md-0" href="<?= asg_h(asg_ui_url($viewer, 'new=1')) ?>"><span class="fe fe-plus mr-1"></span>New assignment</a>
    </div>
    <?= asg_ui_flash() ?>
    <?php if ($list): echo hwl_filters($list); else: ?>
    <form method="get" class="form-row mb-3">
      <?php if ($admin): ?>
        <div class="col-6 col-md-3 mb-2"><select name="class_id" class="custom-select custom-select-sm" aria-label="Class"><?= $opt($classes, $f['class_id'], 'All classes') ?></select></div>
        <div class="col-6 col-md-3 mb-2"><select name="teacher_id" class="custom-select custom-select-sm" aria-label="Teacher"><?= $opt($teachers, $f['teacher_id'], 'All teachers') ?></select></div>
      <?php endif; ?>
      <div class="col-8 col-md-4 mb-2"><input name="q" value="<?= asg_h($f['q']) ?>" class="form-control form-control-sm" placeholder="Search by title" aria-label="Search"></div>
      <div class="col-4 col-md-2 mb-2"><button class="btn btn-sm btn-outline-primary btn-block">Show</button></div>
    </form>
    <?php endif; ?>
    <div class="card shadow-sm mb-4"><div class="list-group list-group-flush">
      <?php foreach ($rows as $i => $r):
          echo $list ? hwl_head($list, $i) : '';
          [$dueText, $dueClass] = asg_due($r['due_date']);
          $pupils = (int) $r['pupils'];
          $marked = (int) $r['marked']; ?>
        <a class="list-group-item list-group-item-action" href="<?= asg_h(asg_ui_url($viewer, 'id=' . (int) $r['id'])) ?>">
          <div class="d-flex flex-wrap align-items-center">
            <span class="fe fe-clipboard fe-24 text-muted mr-3"></span>
            <div class="mr-auto" style="min-width:0;flex:1 1 240px">
              <strong><?= asg_h($r['title']) ?></strong>
              <div class="small text-muted"><?= asg_h($r['subject'] . ' · ' . $r['class'] . ($admin || (int) $r['teacher_id'] !== (int) $viewer['id'] ? ' · ' . ($r['teacher'] ?: 'No teacher') : '')) ?><?= $r['file_path'] ? ' · <span class="fe fe-paperclip"></span>' : '' ?></div>
            </div>
            <div class="mt-2 mt-md-0">
              <span class="badge badge-<?= $dueClass ?>"><?= asg_h($dueText) ?></span>
              <?php if (!empty($r['waiting'])): ?><span class="badge badge-warning"><?= (int) $r['waiting'] ?> to mark</span><?php endif; ?>
              <?php if ((int) ($r['handed_in'] ?? 0)): ?><span class="small text-primary ml-2"><span class="fe fe-upload"></span> <?= (int) $r['handed_in'] ?> handed in</span><?php endif; ?>
              <span class="small text-muted ml-2"><?= $marked ?>/<?= $pupils ?> marked</span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="list-group-item text-center text-muted py-5"><?= ($list && $list['on']) || $f['q'] !== '' || !empty($f['class_id']) || ($admin && $f['teacher_id']) ? 'No assignments match.' : 'No assignments yet. Use "New assignment" to set the first one.' ?></div><?php endif; ?>
    </div></div>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    function asg_ui_form_html(PDO $pdo, array $viewer, ?array $row): string
    {
        $staffId = $viewer['kind'] === 'staff' ? (int) $viewer['id'] : null;
        $d = $_SESSION['asg_draft'] ?? [];
        unset($_SESSION['asg_draft']);
        $v = $d + ($d ? ['email_parents' => ''] : []) + ($row ?? []) + (is_string($_GET['subject_id'] ?? null) ? ['subject_id' => (int) $_GET['subject_id']] : []) + ['max_score' => 10, 'email_parents' => $row ? '' : '1'];
        $subjects = asg_subjects($pdo, $staffId);
        if (!$row && $staffId !== null && count($subjects) === 1) {
            $v += ['subject_id' => $subjects[0]['id']]; // the only subject needs no choice
        }
        // C.A. columns for every class in the subject list, so the picker can follow the subject.
        $ca = [];
        foreach (array_unique(array_column($subjects, 'class_id')) as $cid) {
            foreach (asg_ca_columns($pdo, (int) $cid) as $aid => $c) {
                $ca[(int) $cid][] = [$aid, $c['name'] . ' (' . rtrim(rtrim(number_format($c['marks'], 2, '.', ''), '0'), '.') . ' marks)'];
            }
        }
        $back = $row ? asg_ui_url($viewer, 'id=' . (int) $row['id']) : $viewer['self'];
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-9">
    <div class="d-flex align-items-center my-3"><h2 class="page-title mb-0 mr-auto"><?= $row ? 'Edit assignment' : 'New assignment' ?></h2><a class="btn btn-outline-secondary" href="<?= asg_h($back) ?>">Cancel</a></div>
    <?= asg_ui_flash() ?>
    <?php if (!$subjects): ?>
      <div class="alert alert-warning"><?= $staffId !== null ? 'You have no subjects or class yet. Ask the school office to add you to a subject or a class.' : 'There are no active subjects yet.' ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card shadow-sm" id="asgForm" data-guard="<?= $d ? 'unsaved' : '' ?>" action="<?= asg_h($viewer['self']) ?>">
      <input type="hidden" name="csrf_token" value="<?= asg_h(asg_ui_csrf()) ?>"><input type="hidden" name="asg_action" value="save">
      <?php if ($row): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
      <div class="card-body">
        <div class="form-group"><label for="asgTitle">Title</label><input class="form-control" id="asgTitle" name="title" maxlength="255" required value="<?= asg_h($v['title'] ?? '') ?>" placeholder="e.g. Fractions – exercise 3"></div>
        <div class="form-group"><label for="asgDesc">What pupils should do</label><textarea class="form-control" id="asgDesc" name="description" rows="5" required placeholder="Instructions, page numbers, what to hand in"><?= asg_h($v['description'] ?? '') ?></textarea></div>
        <div class="form-row">
          <div class="form-group col-md-6"><label for="asgSubject">Subject and class</label>
            <select class="custom-select" id="asgSubject" name="subject_id" required>
              <option value="">Choose…</option>
              <?php foreach ($subjects as $s): ?>
                <option value="<?= (int) $s['id'] ?>" data-class="<?= (int) $s['class_id'] ?>"<?= (int) ($v['subject_id'] ?? 0) === (int) $s['id'] ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="form-group col-6 col-md-3"><label for="asgDue">Due date</label><input type="date" class="form-control" id="asgDue" name="due_date" required min="<?= min(date('Y-m-d'), substr((string) ($row['due_date'] ?? ''), 0, 10) ?: date('Y-m-d')) ?>" value="<?= asg_h($v['due_date'] ?? '') ?>"></div>
          <div class="form-group col-6 col-md-3"><label for="asgMax">Marked out of</label><input type="number" class="form-control" id="asgMax" name="max_score" min="1" max="1000" required value="<?= (int) $v['max_score'] ?>"></div>
        </div>
        <div class="form-group"><label for="asgCa">Count towards C.A. <span class="text-muted small">(optional)</span></label>
          <select class="custom-select" id="asgCa" name="ca_assessment_id" data-selected="<?= (int) ($v['ca_assessment_id'] ?? 0) ?>"><option value="">No – just homework</option></select>
          <small class="form-text text-muted">When you mark it you can copy the scores into this C.A. column of the result sheet, scaled to its marks. Nothing is copied until you choose to.</small></div>
        <div class="form-group"><label for="asgFile">Attachment <span class="text-muted small">(optional: worksheet, picture…)</span></label>
          <?php if (!empty($row['file_path'])): ?>
            <div class="small mb-1">Current: <a href="<?= asg_h($viewer['file'] . '?id=' . (int) $row['id']) ?>" target="_blank" rel="noopener"><?= asg_h($row['attachment_name'] ?: 'attachment') ?></a>
              <label class="ml-3 mb-0"><input type="checkbox" name="remove_attachment" value="1"> Remove</label></div>
          <?php endif; ?>
          <input type="file" class="form-control-file" id="asgFile" name="attachment"<?= upload_attrs(ASG_MAX_BYTES) ?>><small class="form-text text-muted">Up to <?= upload_words(upload_most(ASG_MAX_BYTES)) ?><?= !empty($row['file_path']) ? '. Choosing a file replaces the current one.' : '.' ?></small></div>
        <?php if (!$row): ?>
          <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="asgEmail" name="email_parents" value="1"<?= !empty($v['email_parents']) ? ' checked' : '' ?>><label class="custom-control-label" for="asgEmail">Email the parents of this class</label></div>
        <?php endif; ?>
      </div>
      <div class="card-footer text-right"><button class="btn btn-primary"<?= $subjects ? '' : ' disabled' ?>><span class="fe fe-check mr-1"></span><?= $row ? 'Save' : 'Set assignment' ?></button></div>
    </form>
  </div></div>
</div>
<?= form_script('form-guard') . form_script('file-check') ?>
<script>
(function () {
  var ca = <?= json_encode($ca, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var subj = document.getElementById('asgSubject'), sel = document.getElementById('asgCa');
  function fill() {
    var opt = subj.options[subj.selectedIndex], cls = opt ? opt.getAttribute('data-class') : '';
    var keep = sel.value || sel.getAttribute('data-selected');
    sel.length = 1;
    (ca[cls] || []).forEach(function (c) { var o = new Option(c[1], c[0]); if (String(c[0]) === String(keep)) o.selected = true; sel.add(o); });
    sel.setAttribute('data-selected', '');
  }
  subj.addEventListener('change', fill);
  fill();
})();
</script>
<?php
        return (string) ob_get_clean();
    }

    function asg_ui_detail_html(PDO $pdo, array $viewer, array $row): string
    {
        $id = (int) $row['id'];
        $sheet = asg_sheet($pdo, $row);
        $subs = asg_submissions($pdo, $id);
        $handed = hw_files_of($pdo, $subs); // several photos of one pupil are shown together, under the row
        $caCols = asg_ca_columns($pdo, (int) $row['class_id']);
        $ca = $caCols[(int) ($row['ca_assessment_id'] ?? 0)] ?? null;
        [$dueText, $dueClass] = asg_due($row['due_date']);
        $max = (float) $row['max_score'];
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        $scores = array_filter(array_column($sheet, 'score'), fn($s) => $s !== null);
        $marked = count(array_filter($sheet, fn($p) => $p['score'] !== null || ($p['marked_at'] !== null && ($p['status'] !== null || (string) $p['comment'] !== ''))));
        $csrf = asg_ui_csrf();
        $closed = $ca ? asg_ca_closed($pdo, $row) : null; // C.A. marks of a past term, for a teacher
        $past = $ca ? asg_ca_past($pdo, $row) : '';
        $forWhom = in_array((int) $row['class_id'], sp_classes($pdo), true) ? 'Comment for parents and student' : 'Comment for parents';
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
<?= HW_CSS ?><style>@media(max-width:767px){#asgSheet .mark-cards{padding:0 1rem}}.asg-answer>td{border-top:0!important;padding-top:0}.asg-answer summary{padding:.5rem 0;color:var(--accent-text);cursor:pointer}.asg-answer div{max-width:80ch;max-height:60vh;overflow:auto;padding:.75rem 1rem;border-radius:var(--r-md);background:var(--surface-2);white-space:pre-wrap;overflow-wrap:anywhere}
@media print{.sidebar-left,.topnav,.asg-noprint,.alert{display:none!important}.main-content{margin:0!important;padding:0!important}}</style>
    <div class="d-flex flex-wrap align-items-center my-3 asg-noprint">
      <div class="mr-auto"><a class="small" href="<?= asg_h($viewer['self']) ?>"><span class="fe fe-arrow-left"></span> All assignments</a>
        <h2 class="page-title mb-0"><?= asg_h($row['title']) ?></h2>
        <div class="text-muted small"><?= asg_h($row['subject'] . ' · ' . $row['class'] . ' · ' . ($row['teacher'] ?: 'No teacher')) ?><?= $row['session'] ? ' · ' . asg_h($row['session']) . ($row['term'] ? ', term ' . (int) $row['term'] : '') : '' ?></div></div>
      <div class="mt-2 mt-md-0">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><span class="fe fe-printer mr-1"></span>Print</button>
        <a class="btn btn-outline-primary" href="<?= asg_h(asg_ui_url($viewer, 'edit=' . $id)) ?>"><span class="fe fe-edit-2 mr-1"></span>Edit</a>
        <form method="post" class="d-inline" data-confirm="<?= asg_h('Delete the assignment "' . $row['title'] . '"? Its marking is deleted too. Scores already copied into C.A. stay on the result sheet.') ?>">
          <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn btn-outline-danger" name="asg_action" value="delete"><span class="fe fe-trash-2 mr-1"></span>Delete</button></form>
      </div>
    </div>
    <?= asg_ui_flash() ?>
    <div class="d-none d-print-block">
      <h3 class="mb-1"><?= asg_h((string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '')) ?></h3>
      <h4 class="mb-1"><?= asg_h($row['title']) ?></h4>
      <p class="mb-2"><?= asg_h($row['subject'] . ' · ' . $row['class'] . ' · ' . ($row['teacher'] ?: '')) ?> · Due <?= asg_h($row['due_date'] ? date('j M Y', strtotime((string) $row['due_date'])) : '–') ?> · Out of <?= $fmt($max) ?></p>
      <p style="white-space:pre-wrap"><?= asg_h($row['description']) ?></p>
      <table class="table table-sm table-bordered"><thead><tr><th style="width:36px">#</th><th>Pupil</th><th style="width:140px">Status</th><th style="width:90px">Score</th><th>Comment</th></tr></thead><tbody>
        <?php foreach ($sheet as $i => $p): ?><tr><td><?= $i + 1 ?></td><td><?= asg_h($p['name']) ?></td><td><?= asg_h($p['status'] ? (ASG_STATUSES[$p['status']] ?? '') : '') ?><?= isset($subs[(int) $p['id']]) ? ' (online)' : '' ?></td><td><?= $p['score'] !== null ? $fmt($p['score']) : '' ?></td><td><?= asg_h($p['comment'] ?? '') ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="row asg-noprint">
      <div class="col-lg-4 mb-4"><div class="card shadow-sm h-100"><div class="card-body">
        <span class="badge badge-<?= $dueClass ?>"><?= asg_h($dueText) ?></span>
        <span class="small text-muted ml-2">Out of <?= $fmt($max) ?></span>
        <p class="mt-3 mb-3" style="white-space:pre-wrap"><?= asg_h($row['description']) ?></p>
        <?php if ($row['file_path']): ?>
          <p><a class="btn btn-sm btn-outline-secondary" href="<?= asg_h($viewer['file'] . '?id=' . $id) ?>" target="_blank" rel="noopener"><span class="fe fe-paperclip mr-1"></span><?= asg_h($row['attachment_name'] ?: 'Attachment') ?></a></p>
        <?php endif; ?>
        <p class="small text-muted mb-1">C.A.: <?= $ca ? asg_h($ca['name']) . ' (' . $fmt($ca['marks']) . ' marks)' : 'not linked' ?></p>
        <p class="small text-muted mb-3">Parents: <?= $row['notified_at'] ? 'emailed ' . asg_h(date('j M Y, H:i', strtotime((string) $row['notified_at']))) : 'not emailed (they still see it in the portal)' ?></p>
        <form method="post"><input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn btn-sm btn-outline-primary" name="asg_action" value="email" onclick="return confirm('Email the parents of <?= asg_h(addslashes((string) $row['class'])) ?> about this assignment?')"><span class="fe fe-mail mr-1"></span><?= $row['notified_at'] ? 'Email parents again' : 'Email parents' ?></button></form>
        <hr>
        <div class="small text-muted">Handed in online: <?= count($subs) ?></div>
        <div class="small text-muted">Marked: <?= $marked ?> of <?= count($sheet) ?><?= $scores ? ' · average ' . $fmt(array_sum($scores) / count($scores)) . ' / ' . $fmt($max) : '' ?></div>
      </div></div></div>
      <div class="col-lg-8 mb-4">
        <form method="post" class="card shadow-sm" id="asgSheet" data-guard>
          <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="asg_action" value="scores">
          <div class="card-header d-flex align-items-center"><strong class="mr-auto">Marking</strong>
            <button type="button" class="btn btn-sm btn-link" id="asgAllDone">Mark all blank as handed in</button></div>
          <div class="table-responsive"><table class="table table-sm mb-0 mark-cards no-stack">
            <thead><tr><th>Pupil</th><th style="width:170px">Status</th><th style="width:110px">Score /<?= $fmt($max) ?></th><th><?= $forWhom ?></th></tr></thead>
            <tbody>
              <?php foreach ($sheet as $p): $sid = (int) $p['id']; ?>
                <tr>
                  <td class="align-middle"><?= asg_h($p['name']) ?><div class="small text-muted"><?= asg_h($p['admission_no']) ?></div>
                    <?php if (isset($subs[$sid])): $u = $subs[$sid]; ?>
                      <div class="small mt-1"><a href="<?= asg_h($viewer['file'] . '?id=' . $id . '&student=' . $sid) ?>" target="_blank" rel="noopener" class="d-inline-block py-2"><span class="fe fe-paperclip mr-1"></span>Handed in online<?= count($handed[(int) $u['id']]) > 1 ? ' (' . count($handed[(int) $u['id']]) . ' photos)' : '' ?></a>
                        <span class="text-muted"><?= asg_h(date('j M, H:i', strtotime((string) $u['submitted_at']))) ?></span>
                        <?= $u['note'] ? '<div class="text-muted" style="white-space:pre-wrap">"' . asg_h($u['note']) . '"</div>' : '' ?></div>
                    <?php endif; ?></td>
                  <td><select class="custom-select custom-select-sm asg-status" name="status[<?= $sid ?>]" aria-label="Status for <?= asg_h($p['name']) ?>"><option value="">–</option>
                    <?php foreach (ASG_STATUSES as $k => $label): ?><option value="<?= $k ?>"<?= $p['status'] === $k ? ' selected' : '' ?>><?= asg_h($label) ?></option><?php endforeach; ?></select></td>
                  <td><input class="form-control form-control-sm" name="score[<?= $sid ?>]" placeholder="Score" inputmode="decimal" oninput="var v=this.value.trim().replace(',','.');this.setCustomValidity(v===''||/^\d*\.?\d*$/.test(v)&&v<=<?= $fmt($max) ?>?'':'Type a score from 0 to <?= $fmt($max) ?>.')" value="<?= $p['score'] !== null ? $fmt($p['score']) : '' ?>" aria-label="Score for <?= asg_h($p['name']) ?>"></td>
                  <td style="min-width:180px"><input class="form-control form-control-sm" name="comment[<?= $sid ?>]" placeholder="<?= $forWhom ?>" maxlength="500" value="<?= asg_h($p['comment'] ?? '') ?>" aria-label="Comment for <?= asg_h($p['name']) ?>"></td>
                </tr>
                <?php if (isset($subs[$sid]) && count($handed[(int) $subs[$sid]['id']]) > 1): ?>
                  <tr class="asg-answer"><td colspan="4"><details><summary>See <?= asg_h($p['name']) ?>'s <?= count($handed[(int) $subs[$sid]['id']]) ?> photos</summary><?= hw_photos_html($handed[(int) $subs[$sid]['id']], $viewer['file'] . '?id=' . $id . '&student=' . $sid . '&photo=') ?></details></td></tr>
                <?php endif; ?>
                <?php if (sp_ready($pdo) && isset($subs[$sid]) && ($typed = asg_typed_text($subs[$sid])) !== null): ?>
                  <tr class="asg-answer"><td colspan="4"><details><summary>Read <?= asg_h($p['name']) ?>'s answer</summary><div><?= asg_h($typed) ?></div></details></td></tr>
                <?php endif; ?>
              <?php endforeach; ?>
              <?php if (!$sheet): ?><tr><td colspan="4" class="text-center text-muted py-4">No active pupils in <?= asg_h($row['class']) ?>.</td></tr><?php endif; ?>
            </tbody>
          </table></div>
          <div class="card-footer d-flex flex-wrap align-items-center">
            <?php if ($closed): ?><span class="small text-muted mr-auto mb-2"><?= asg_h($closed) ?></span>
            <?php elseif ($ca): ?>
              <div class="custom-control custom-checkbox mr-auto mb-2 mb-md-0"><input type="checkbox" class="custom-control-input" id="asgToCa" name="to_ca" value="1">
                <label class="custom-control-label" for="asgToCa">Also copy scores into <?= asg_h($ca['name']) ?> (scaled to <?= $fmt($ca['marks']) ?> marks), only for pupils with no <?= asg_h($ca['name']) ?> mark yet. Existing marks are never changed here.</label></div>
            <?php else: ?><span class="small text-muted mr-auto">Link a C.A. column (Edit) to copy scores into the result sheet.</span><?php endif; ?>
            <div class="custom-control custom-checkbox mr-3 mb-2 mb-md-0"><input type="checkbox" class="custom-control-input" id="asgEmailMarks" name="email_marks" value="1" checked>
              <label class="custom-control-label small" for="asgEmailMarks">Email parents new or changed scores</label></div>
            <button class="btn btn-primary"<?= $sheet ? '' : ' disabled' ?>><span class="fe fe-check mr-1"></span>Save marking</button>
          </div>
        </form>
        <?php $conf = $ca && !$closed ? asg_ca_conflicts($pdo, $row) : []; if ($conf): ?>
          <form method="post" class="card shadow-sm mt-4 border-warning" id="asgConflicts" onsubmit="return confirm('Replace the existing <?= asg_h(addslashes($ca['name'])) ?> mark of the ticked pupils on the result sheet?<?= $past !== '' ? ' ' . asg_h(addslashes($past)) : '' ?>')">
            <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="asg_action" value="ca_replace">
            <div class="card-header"><strong><?= count($conf) ?> pupil<?= count($conf) === 1 ? '' : 's' ?> already <?= count($conf) === 1 ? 'has' : 'have' ?> a different <?= asg_h($ca['name']) ?> mark</strong>
              <div class="small text-muted">These were not changed. Only replace a mark if you are sure, for example when this homework is meant to be that C.A.</div></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th style="width:40px"></th><th>Pupil</th><th>Homework</th><th><?= asg_h($ca['name']) ?> now</th><th>Would become</th></tr></thead>
              <tbody>
                <?php foreach ($conf as $c): ?>
                  <tr><td><input type="checkbox" name="replace[]" value="<?= (int) $c['id'] ?>" aria-label="Replace for <?= asg_h($c['name']) ?>"></td>
                    <td><?= asg_h($c['name']) ?></td><td><?= $fmt($c['score']) ?> / <?= $fmt($max) ?></td>
                    <td><strong><?= $fmt($c['current']) ?></strong></td><td><?= $fmt($c['scaled']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
            <div class="card-footer text-right"><button class="btn btn-outline-warning"><span class="fe fe-alert-triangle mr-1"></span>Replace ticked C.A. marks</button></div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div></div>
</div>
<?= form_script('form-guard') ?>
<script>
document.getElementById('asgAllDone').addEventListener('click', function () {
  document.querySelectorAll('#asgSheet .asg-status').forEach(function (s) { if (!s.value) s.value = 'done'; });
});
</script>
<?php
        return (string) ob_get_clean();
    }
}
