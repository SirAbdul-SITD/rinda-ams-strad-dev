<?php
/**
 * Lesson notes and scheme-of-work pages, shared by the staff portal and
 * super-admin. $viewer = ['kind' => 'staff'|'super-admin', 'id' => ..,
 * 'name' => .., 'self' => this page, 'scheme' => scheme page,
 * 'notes' => lesson notes page, 'reviewer' => bool (staff only)].
 */

require_once __DIR__ . '/lesson-notes.php';
require_once __DIR__ . '/ai-draft.php';

if (!function_exists('ln_ui_post')) {
    function ln_ui_csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    function ln_ui_flash(?string $msg = null, string $kind = 'success'): string
    {
        if ($msg !== null) {
            $_SESSION['ln_flash'] = [$msg, $kind];
            return '';
        }
        $f = $_SESSION['ln_flash'] ?? null;
        unset($_SESSION['ln_flash']);
        return $f ? '<div class="alert alert-' . asg_h($f[1]) . '">' . asg_h($f[0]) . '</div>' : '';
    }

    function ln_ui_admin(array $v): bool
    {
        // Management: super-admin, and admin-portal users (staff with admin rights).
        return in_array($v['kind'], ['super-admin', 'admin'], true);
    }

    function ln_ui_can_review(array $v, array $n): bool
    {
        // Nobody approves their own note (admin-portal users are staff too).
        if ($v['kind'] !== 'super-admin' && (int) $n['teacher_id'] === (int) $v['id']) {
            return false;
        }
        return ln_ui_admin($v) || !empty($v['reviewer']);
    }

    function ln_ui_can_see(array $v, array $n): bool
    {
        return ln_ui_admin($v) || (int) $n['teacher_id'] === (int) $v['id'] || (!empty($v['reviewer']) && $n['status'] !== 'draft');
    }

    function ln_ui_owner(array $v, array $n): bool
    {
        return $v['kind'] === 'staff' && (int) $n['teacher_id'] === (int) $v['id'];
    }

    function ln_ui_log(PDO $pdo, array $v, string $action, string $summary): void
    {
        if (ln_ui_admin($v) && function_exists('activity_log')) {
            activity_log($pdo, $v['kind'], (int) $v['id'], (string) ($v['name'] ?? ''), $action, 'Lesson notes', $summary);
        }
    }

    function ln_ui_go(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    /** Every form on the lesson-notes page. */
    function ln_ui_post(PDO $pdo, array $v): void
    {
        ln_ensure($pdo);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['ln_action'])) {
            return;
        }
        $self = $v['self'];
        if ($_POST['ln_action'] === 'ai_draft') {
            ln_ui_ai_draft($pdo, $v);
        }
        if (!hash_equals(ln_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
            ln_ui_flash('Your session expired. Please try again.', 'danger');
            ln_ui_go($self);
        }
        $a = (string) $_POST['ln_action'];
        $id = (int) ($_POST['id'] ?? 0);
        $back = $self;
        try {
            if ($a === 'reviewer_add' || $a === 'reviewer_remove') {
                if (!ln_ui_admin($v)) {
                    throw new RuntimeException('Only management can choose reviewers.');
                }
                $sid = (int) ($_POST['staff_id'] ?? 0);
                $back = $self . '?tab=reviewers';
                if ($a === 'reviewer_add') {
                    $pdo->prepare('INSERT IGNORE INTO lesson_note_reviewers (staff_id, added_by) SELECT id, ? FROM staffs WHERE id = ?')->execute([(int) $v['id'], $sid]);
                } else {
                    $pdo->prepare('DELETE FROM lesson_note_reviewers WHERE staff_id = ?')->execute([$sid]);
                }
                ln_ui_log($pdo, $v, 'update', ($a === 'reviewer_add' ? 'Added' : 'Removed') . " lesson-note reviewer (staff #$sid)");
                ln_ui_flash($a === 'reviewer_add' ? 'Reviewer added.' : 'Reviewer removed.');
                ln_ui_go($back);
            }
            if ($a === 'save' || $a === 'save_submit') {
                if ($v['kind'] !== 'staff') {
                    throw new RuntimeException('Lesson notes are written by teachers in the staff portal.');
                }
                $note = $id ? ln_get($pdo, $id) : null;
                if ($id && (!$note || !ln_ui_owner($v, $note))) {
                    throw new RuntimeException('Lesson note not found.');
                }
                $back = $self . ($id ? '?edit=' . $id : '?new=1');
                $newId = ln_save($pdo, $_POST, (int) $v['id'], $note, $a === 'save_submit');
                unset($_SESSION['ln_draft']);
                ln_ui_flash($a === 'save_submit' ? 'Saved and sent for approval.' : 'Saved as a draft. Submit it when it is ready.');
                ln_ui_go($self . '?id=' . $newId);
            }
            $note = $id ? ln_get($pdo, $id) : null;
            if (!$note || !ln_ui_can_see($v, $note)) {
                throw new RuntimeException('Lesson note not found.');
            }
            $back = $self . '?id=' . $id;
            if ($a === 'submit' || $a === 'withdraw') {
                if (!ln_ui_owner($v, $note)) {
                    throw new RuntimeException('Only the teacher who wrote it can do that.');
                }
                ln_set_status($pdo, $note, $a === 'submit' ? 'submitted' : 'draft');
                ln_ui_flash($a === 'submit' ? 'Sent for approval.' : 'Withdrawn. It is a draft again.');
                ln_ui_go($back);
            }
            if ($a === 'delete') {
                if (!ln_ui_owner($v, $note) && !ln_ui_admin($v)) {
                    throw new RuntimeException('You cannot delete this note.');
                }
                ln_delete($pdo, $note, ln_ui_admin($v));
                ln_ui_log($pdo, $v, 'delete', "Deleted lesson note \"{$note['topic']}\" ({$note['subject']}, {$note['class']}, {$note['teacher']})");
                ln_ui_flash('Lesson note deleted.');
                ln_ui_go($self);
            }
            if ($a === 'approve' || $a === 'return') {
                if (!ln_ui_can_review($v, $note)) {
                    throw new RuntimeException('You cannot review this note.');
                }
                ln_review($pdo, $note, $a, (string) ($_POST['comment'] ?? ''), (int) $v['id'], $v['kind'], (string) ($v['name'] ?? ''));
                ln_ui_log($pdo, $v, 'update', ($a === 'approve' ? 'Approved' : 'Returned') . " lesson note \"{$note['topic']}\" ({$note['subject']}, {$note['class']}, {$note['teacher']})");
                ln_ui_flash($a === 'approve' ? 'Approved. The teacher has been told.' : 'Returned to the teacher with your comment.');
                ln_ui_go($back);
            }
            throw new RuntimeException('Unknown action.');
        } catch (PDOException $e) {
            error_log('lesson notes: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            if ($a === 'save' || $a === 'save_submit') {
                $_SESSION['ln_draft'] = array_intersect_key($_POST, array_flip(array_merge(['subject_id', 'term', 'week', 'topic', 'subtopic', 'duration'], array_keys(LN_SECTIONS))));
            }
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($back);
    }

    /**
     * "Draft with AI" on the lesson-note form: answers with JSON
     * {ok, sections} or {ok:false, error}. Saves nothing.
     */
    function ln_ui_ai_draft(PDO $pdo, array $v): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $fail = function (string $msg, int $code = 400): void {
            http_response_code($code);
            echo json_encode(['ok' => false, 'error' => $msg]);
            exit;
        };
        if (!hash_equals(ln_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
            $fail('Your session expired. Reload the page and try again.', 403);
        }
        if ($v['kind'] !== 'staff') {
            $fail('Lesson notes are written by teachers in the staff portal.', 403);
        }
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $subject = null;
        foreach (asg_subjects($pdo, (int) $v['id']) as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        $term = (int) ($_POST['term'] ?? 0);
        $week = (int) ($_POST['week'] ?? 0);
        $topic = trim((string) ($_POST['topic'] ?? ''));
        if (!$subject) {
            $fail('Choose one of your subjects first.');
        }
        if ($term < 1 || $term > 3 || $week < 1 || $week > LN_WEEKS || $topic === '') {
            $fail('Choose the term and week, and type the topic first.');
        }
        // At most 20 drafts an hour for each teacher, so the school's AI bill stays small.
        $recent = array_filter((array) ($_SESSION['ln_ai_times'] ?? []), fn($t) => $t > time() - 3600);
        if (count($recent) >= 20) {
            $fail('You have drafted 20 notes in the last hour. Please wait a while before drafting more.', 429);
        }
        $recent[] = time();
        $_SESSION['ln_ai_times'] = array_values($recent);
        $st = $pdo->prepare('SELECT details FROM scheme_of_work WHERE subject_id = ? AND term = ? AND week = ?');
        $st->execute([$subjectId, $term, $week]);
        // Let other pages of this teacher load while the AI service answers.
        session_write_close();
        try {
            $sections = ai_draft_lesson_note($pdo, [
                'subject' => $subject['subject'], 'class' => $subject['class'], 'term' => $term, 'week' => $week, 'topic' => mb_substr($topic, 0, 255),
                'subtopic' => mb_substr(trim((string) ($_POST['subtopic'] ?? '')), 0, 255), 'duration' => mb_substr(trim((string) ($_POST['duration'] ?? '')), 0, 50),
                'scheme' => (string) ($st->fetchColumn() ?: ''),
            ]);
        } catch (RuntimeException $e) {
            $fail($e->getMessage(), 502);
        } catch (Throwable $e) {
            error_log('lesson notes AI: ' . $e->getMessage());
            $fail('Something went wrong while drafting. Please try again.', 500);
        }
        ln_ui_log($pdo, $v, 'create', "Drafted a lesson note with AI: \"$topic\" ({$subject['subject']}, {$subject['class']})");
        echo json_encode(['ok' => true, 'sections' => $sections], JSON_UNESCAPED_UNICODE);
        exit;
    }

    function ln_ui_badge(string $status): string
    {
        return '<span class="badge badge-' . (LN_STATUS_BADGE[$status] ?? 'secondary') . '">' . asg_h(LN_STATUSES[$status] ?? $status) . '</span>';
    }

    function ln_ui_html(PDO $pdo, array $v): string
    {
        ln_ensure($pdo);
        if (isset($_GET['new']) && $v['kind'] === 'staff') {
            return ln_ui_form_html($pdo, $v, null);
        }
        if (isset($_GET['edit'])) {
            $n = ln_get($pdo, (int) $_GET['edit']);
            return $n && ln_ui_owner($v, $n) ? ln_ui_form_html($pdo, $v, $n) : ln_ui_missing($v);
        }
        if (isset($_GET['id'])) {
            $n = ln_get($pdo, (int) $_GET['id']);
            return $n && ln_ui_can_see($v, $n) ? ln_ui_view_html($pdo, $v, $n) : ln_ui_missing($v);
        }
        if (($_GET['tab'] ?? '') === 'reviewers' && ln_ui_admin($v)) {
            return ln_ui_reviewers_html($pdo, $v);
        }
        return ln_ui_list_html($pdo, $v);
    }

    function ln_ui_missing(array $v): string
    {
        return '<div class="container-fluid"><div class="alert alert-warning my-3">That lesson note was not found. <a href="' . asg_h($v['self']) . '">Back to lesson notes</a></div></div>';
    }

    function ln_ui_tabs(array $v, string $tab, int $waiting): string
    {
        $tabs = [];
        if ($v['kind'] === 'staff') {
            $tabs['mine'] = 'My lesson notes';
        }
        if (ln_ui_admin($v) || !empty($v['reviewer'])) {
            $tabs['review'] = 'Waiting for approval' . ($waiting ? " ($waiting)" : '');
            $tabs['all'] = ln_ui_admin($v) ? 'All notes' : 'Reviewed by anyone';
        }
        if (ln_ui_admin($v)) {
            $tabs['reviewers'] = 'Who can approve';
        }
        if (count($tabs) < 2) {
            return '';
        }
        $h = '<ul class="nav nav-tabs mb-3">';
        foreach ($tabs as $k => $label) {
            $h .= '<li class="nav-item"><a class="nav-link' . ($k === $tab ? ' active' : '') . '" href="' . asg_h($v['self'] . '?tab=' . $k) . '">' . asg_h($label) . '</a></li>';
        }
        return $h . '</ul>';
    }

    function ln_ui_list_html(PDO $pdo, array $v): string
    {
        $canReview = ln_ui_admin($v) || !empty($v['reviewer']);
        $tab = (string) ($_GET['tab'] ?? '');
        $tab = in_array($tab, ['mine', 'review', 'all'], true) ? $tab : ($v['kind'] === 'staff' ? 'mine' : 'review');
        if ($tab !== 'mine' && !$canReview) {
            $tab = 'mine';
        }
        $term = (int) ($_GET['term'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $waitF = ['status' => 'submitted'] + ($v['kind'] !== 'super-admin' ? ['not_teacher' => (int) $v['id']] : []);
        $waiting = $canReview ? count(ln_list($pdo, $waitF)) : 0;
        $f = ['term' => $term, 'q' => $q];
        if ($tab === 'mine') {
            $f['teacher_id'] = (int) $v['id'];
            $f['status'] = $status;
        } elseif ($tab === 'review') {
            $f = $waitF + $f;
        } else {
            $f['status'] = $status;
            if ($v['kind'] === 'staff') {
                $f['not_teacher'] = (int) $v['id'];
                $f['statuses'] = ['submitted', 'approved', 'returned'];
            }
        }
        $rows = ln_list($pdo, $f);
        $showTeacher = $tab !== 'mine';
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="d-flex flex-wrap align-items-center my-3">
      <div class="mr-auto"><h2 class="page-title mb-0">Lesson notes</h2>
        <p class="text-muted small mb-0"><?= $v['kind'] === 'staff' ? 'Write the note for each week, then submit it for approval.' : 'Teachers submit their lesson notes here for approval.' ?>
          <a href="<?= asg_h($v['scheme']) ?>">Scheme of work</a></p></div>
      <?php if ($v['kind'] === 'staff'): ?><a class="btn btn-primary mt-2 mt-md-0" href="<?= asg_h($v['self'] . '?new=1') ?>"><span class="fe fe-plus mr-1"></span>New lesson note</a><?php endif; ?>
    </div>
    <?= ln_ui_flash() ?>
    <?= ln_ui_tabs($v, $tab, $waiting) ?>
    <form method="get" class="form-row mb-3">
      <input type="hidden" name="tab" value="<?= asg_h($tab) ?>">
      <div class="col-6 col-md-2 mb-2"><select name="term" class="custom-select custom-select-sm" aria-label="Term"><option value="">All terms</option>
        <?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= $term === $t ? ' selected' : '' ?>>Term <?= $t ?></option><?php endfor; ?></select></div>
      <?php if ($tab !== 'review'): ?>
        <div class="col-6 col-md-3 mb-2"><select name="status" class="custom-select custom-select-sm" aria-label="Status"><option value="">Any status</option>
          <?php foreach (LN_STATUSES as $k => $l): if ($tab === 'all' && $v['kind'] === 'staff' && $k === 'draft') continue; ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= asg_h($l) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <div class="col-8 col-md-4 mb-2"><input name="q" value="<?= asg_h($q) ?>" class="form-control form-control-sm" placeholder="Search topic" aria-label="Search"></div>
      <div class="col-4 col-md-2 mb-2"><button class="btn btn-sm btn-outline-primary btn-block">Show</button></div>
    </form>
    <div class="card shadow-sm mb-4"><div class="list-group list-group-flush">
      <?php foreach ($rows as $r): ?>
        <a class="list-group-item list-group-item-action" href="<?= asg_h($v['self'] . '?id=' . (int) $r['id']) ?>">
          <div class="d-flex flex-wrap align-items-center">
            <span class="fe fe-file-text fe-24 text-muted mr-3"></span>
            <div class="mr-auto" style="min-width:0;flex:1 1 240px">
              <strong><?= asg_h($r['topic']) ?></strong><?= $r['subtopic'] ? ' <span class="text-muted">– ' . asg_h($r['subtopic']) . '</span>' : '' ?>
              <div class="small text-muted"><?= asg_h($r['subject'] . ' · ' . $r['class'] . ' · Term ' . (int) $r['term'] . ', week ' . (int) $r['week'] . ($r['session'] ? ' · ' . $r['session'] : '') . ($showTeacher ? ' · ' . ($r['teacher'] ?: 'Unknown teacher') : '')) ?></div>
            </div>
            <div class="mt-2 mt-md-0"><?= ln_ui_badge($r['status']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="list-group-item text-center text-muted py-5"><?= $tab === 'review' ? 'Nothing is waiting for approval.' : ($tab === 'mine' && !$term && !$status && $q === '' ? 'No lesson notes yet. Use "New lesson note" to write the first one.' : 'No lesson notes match.') ?></div><?php endif; ?>
    </div></div>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    function ln_ui_form_html(PDO $pdo, array $v, ?array $n): string
    {
        $d = $_SESSION['ln_draft'] ?? [];
        unset($_SESSION['ln_draft']);
        [, $curTerm] = asg_current_term($pdo);
        $val = $d + ($n ?? []) + ['term' => $curTerm ?: 1];
        if (!$n && !$d) {
            // From a curriculum page's "View Plan" link: start with its topic.
            foreach (['topic', 'subtopic'] as $k) {
                $g = trim((string) ($_GET[$k] ?? ''));
                if ($g !== '') {
                    $val[$k] = mb_substr($g, 0, 255);
                }
            }
        }
        $subjects = asg_subjects($pdo, (int) $v['id']);
        // Scheme topics for the teacher's subjects, so choosing a week fills the topic.
        $scheme = [];
        if ($subjects) {
            $ids = array_map(fn($s) => (int) $s['id'], $subjects);
            $st = $pdo->prepare('SELECT subject_id, term, week, topic, details FROM scheme_of_work WHERE subject_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $scheme[$r['subject_id'] . '-' . $r['term'] . '-' . $r['week']] = [$r['topic'], (string) $r['details']];
            }
        }
        $back = $n ? $v['self'] . '?id=' . (int) $n['id'] : $v['self'];
        $aiOn = $subjects && ai_ready($pdo);
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-10">
    <div class="d-flex align-items-center my-3"><h2 class="page-title mb-0 mr-auto"><?= $n ? 'Edit lesson note' : 'New lesson note' ?></h2><a class="btn btn-outline-secondary" href="<?= asg_h($back) ?>">Cancel</a></div>
    <?= ln_ui_flash() ?>
    <?php if ($n && $n['status'] === 'returned' && $n['review_comment']): ?>
      <div class="alert alert-danger"><strong>Returned by <?= asg_h($n['reviewer_name'] ?: 'the school') ?>:</strong> <?= nl2br(asg_h($n['review_comment'])) ?></div>
    <?php endif; ?>
    <?php if (!$subjects): ?><div class="alert alert-warning">You have no subjects assigned yet. Ask the school to assign your subjects (Academics > Subjects).</div><?php endif; ?>
    <form method="post" class="card shadow-sm" id="lnForm" action="<?= asg_h($v['self']) ?>">
      <input type="hidden" name="csrf_token" value="<?= asg_h(ln_ui_csrf()) ?>">
      <?php if ($n): ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><?php endif; ?>
      <div class="card-body">
        <div class="form-row">
          <div class="form-group col-md-6"><label for="lnSubject">Subject and class</label>
            <select class="custom-select" id="lnSubject" name="subject_id" required><option value="">Choose…</option>
              <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) ($val['subject_id'] ?? 0) === (int) $s['id'] ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group col-6 col-md-3"><label for="lnTerm">Term</label>
            <select class="custom-select" id="lnTerm" name="term" required><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= (int) $val['term'] === $t ? ' selected' : '' ?>>Term <?= $t ?></option><?php endfor; ?></select></div>
          <div class="form-group col-6 col-md-3"><label for="lnWeek">Week</label>
            <select class="custom-select" id="lnWeek" name="week" required><option value="">Choose…</option><?php for ($w = 1; $w <= LN_WEEKS; $w++): ?><option value="<?= $w ?>"<?= (int) ($val['week'] ?? 0) === $w ? ' selected' : '' ?>>Week <?= $w ?></option><?php endfor; ?></select></div>
        </div>
        <div id="lnSchemeHint" class="small text-muted mb-2" hidden></div>
        <div class="form-row">
          <div class="form-group col-md-6"><label for="lnTopic">Topic</label><input class="form-control" id="lnTopic" name="topic" maxlength="255" required value="<?= asg_h($val['topic'] ?? '') ?>"></div>
          <div class="form-group col-md-4"><label for="lnSub">Sub-topic <span class="text-muted small">(optional)</span></label><input class="form-control" id="lnSub" name="subtopic" maxlength="255" value="<?= asg_h($val['subtopic'] ?? '') ?>"></div>
          <div class="form-group col-md-2"><label for="lnDur">Duration</label><input class="form-control" id="lnDur" name="duration" maxlength="50" value="<?= asg_h($val['duration'] ?? '') ?>" placeholder="40 minutes"></div>
        </div>
        <?php if ($aiOn): ?>
          <div class="alert alert-light border d-flex flex-wrap align-items-center mb-3" id="lnAiBox">
            <div class="mr-auto mb-2 mb-md-0" style="flex:1 1 260px"><span class="fe fe-zap text-primary mr-1"></span><strong>Draft with AI.</strong>
              <span class="small text-muted">Fills the sections below from the subject, class, topic and scheme of work. Read and correct it before you submit; nothing is saved until you press Save.</span></div>
            <button type="button" class="btn btn-sm btn-primary" id="lnAiBtn"><span class="fe fe-zap mr-1"></span>Draft with AI</button>
            <div class="w-100 small mt-2" id="lnAiMsg" role="status" hidden></div>
          </div>
        <?php endif; ?>
        <?php foreach (LN_SECTIONS as $k => [$label, $ph]): ?>
          <div class="form-group"><label for="ln_<?= $k ?>"><?= asg_h($label) ?><?= in_array($k, ['objectives', 'presentation'], true) ? '' : ' <span class="text-muted small">(optional)</span>' ?></label>
            <textarea class="form-control" id="ln_<?= $k ?>" name="<?= $k ?>" rows="<?= $k === 'presentation' ? 8 : 3 ?>" placeholder="<?= asg_h($ph) ?>"><?= asg_h($val[$k] ?? '') ?></textarea></div>
        <?php endforeach; ?>
      </div>
      <div class="card-footer d-flex flex-wrap justify-content-end">
        <button class="btn btn-outline-primary mr-2 mb-1" name="ln_action" value="save" formnovalidate onclick="return document.getElementById('lnSubject').value && document.getElementById('lnWeek').value && document.getElementById('lnTopic').value.trim() ? true : (alert('Choose the subject, week and topic first.'), false)"><span class="fe fe-save mr-1"></span>Save draft</button>
        <button class="btn btn-primary mb-1" name="ln_action" value="save_submit"<?= $subjects ? '' : ' disabled' ?>><span class="fe fe-send mr-1"></span>Save and submit for approval</button>
      </div>
    </form>
  </div></div>
</div>
<script>
(function () {
  var scheme = <?= json_encode($scheme, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
  var s = document.getElementById('lnSubject'), t = document.getElementById('lnTerm'), w = document.getElementById('lnWeek'),
      topic = document.getElementById('lnTopic'), hint = document.getElementById('lnSchemeHint');
  function look(fill) {
    var r = scheme[s.value + '-' + t.value + '-' + w.value];
    hint.hidden = !r;
    if (r) {
      hint.textContent = 'Scheme of work for this week: ' + r[0] + (r[1] ? ' – ' + r[1] : '');
      if (fill && !topic.value.trim()) topic.value = r[0];
    }
  }
  [s, t, w].forEach(function (el) { el.addEventListener('change', function () { look(true); }); });
  look(false);

  var btn = document.getElementById('lnAiBtn'), msg = document.getElementById('lnAiMsg');
  if (!btn) return;
  var keys = <?= json_encode(array_keys(LN_SECTIONS)) ?>;
  function say(text, bad) { msg.hidden = false; msg.className = 'w-100 small mt-2 ' + (bad ? 'text-danger' : 'text-muted'); msg.textContent = text; }
  btn.addEventListener('click', function () {
    if (!s.value || !w.value || !topic.value.trim()) { say('Choose the subject and week, and type the topic first.', true); return; }
    var written = keys.some(function (k) { return document.getElementById('ln_' + k).value.trim() !== ''; });
    if (written && !confirm('Replace what you have written in the sections below with the AI draft?')) return;
    var fd = new FormData(document.getElementById('lnForm'));
    fd.set('ln_action', 'ai_draft');
    btn.disabled = true;
    say('Drafting… this can take up to a minute.');
    fetch(<?= json_encode($v['self']) ?>, {method: 'POST', body: fd, credentials: 'same-origin'})
      .then(function (r) { return r.json().catch(function () { return {ok: false, error: 'The server sent back something unexpected. Please try again.'}; }); })
      .then(function (d) {
        if (!d.ok) { say(d.error || 'Drafting failed. Please try again.', true); return; }
        keys.forEach(function (k) { if (typeof d.sections[k] === 'string') document.getElementById('ln_' + k).value = d.sections[k]; });
        say('Draft filled in. Read it through and correct anything before you save.');
      })
      .catch(function () { say('Could not reach the server. Check your connection and try again.', true); })
      .then(function () { btn.disabled = false; });
  });
})();
</script>
<?php
        return (string) ob_get_clean();
    }

    function ln_ui_view_html(PDO $pdo, array $v, array $n): string
    {
        $id = (int) $n['id'];
        $owner = ln_ui_owner($v, $n);
        $canReview = ln_ui_can_review($v, $n);
        $csrf = ln_ui_csrf();
        $hid = '<input type="hidden" name="csrf_token" value="' . asg_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '">';
        ob_start(); ?>
<style>@media print{.sidebar-left,.topnav,.ln-noprint,.alert{display:none!important}.main-content{margin:0!important;padding:0!important}.card{box-shadow:none!important;border:0!important}}</style>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-10">
    <div class="d-flex flex-wrap align-items-center my-3 ln-noprint">
      <a class="small mr-auto" href="<?= asg_h($v['self']) ?>"><span class="fe fe-arrow-left"></span> All lesson notes</a>
      <button type="button" class="btn btn-sm btn-outline-secondary mr-2" onclick="window.print()"><span class="fe fe-printer mr-1"></span>Print</button>
      <?php if ($owner && in_array($n['status'], ['draft', 'returned'], true)): ?>
        <a class="btn btn-sm btn-outline-primary mr-2" href="<?= asg_h($v['self'] . '?edit=' . $id) ?>"><span class="fe fe-edit-2 mr-1"></span>Edit</a>
        <form method="post" class="d-inline mr-2"><?= $hid ?><button class="btn btn-sm btn-primary" name="ln_action" value="submit"><span class="fe fe-send mr-1"></span>Submit for approval</button></form>
      <?php endif; ?>
      <?php if ($owner && $n['status'] === 'submitted'): ?>
        <form method="post" class="d-inline mr-2"><?= $hid ?><button class="btn btn-sm btn-outline-secondary" name="ln_action" value="withdraw">Withdraw to edit</button></form>
      <?php endif; ?>
      <?php if (($owner && in_array($n['status'], ['draft', 'returned'], true)) || ln_ui_admin($v)): ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete this lesson note?')"><?= $hid ?><button class="btn btn-sm btn-outline-danger" name="ln_action" value="delete"><span class="fe fe-trash-2"></span><span class="sr-only">Delete</span></button></form>
      <?php endif; ?>
    </div>
    <?= ln_ui_flash() ?>
    <div class="card shadow-sm mb-4"><div class="card-body">
      <div class="d-flex flex-wrap align-items-start mb-3">
        <div class="mr-auto"><h3 class="h4 mb-1"><?= asg_h($n['topic']) ?></h3>
          <?php if ($n['subtopic']): ?><div class="text-muted"><?= asg_h($n['subtopic']) ?></div><?php endif; ?></div>
        <div class="ln-noprint"><?= ln_ui_badge($n['status']) ?></div>
      </div>
      <table class="table table-sm table-borderless small mb-3" style="max-width:640px">
        <tr><th class="pl-0" style="width:120px">Subject</th><td><?= asg_h($n['subject']) ?></td><th style="width:90px">Class</th><td><?= asg_h($n['class']) ?></td></tr>
        <tr><th class="pl-0">Term / week</th><td>Term <?= (int) $n['term'] ?>, week <?= (int) $n['week'] ?><?= $n['session'] ? ' (' . asg_h($n['session']) . ')' : '' ?></td><th>Duration</th><td><?= asg_h($n['duration'] ?: '–') ?></td></tr>
        <tr><th class="pl-0">Teacher</th><td colspan="3"><?= asg_h($n['teacher'] ?: '–') ?></td></tr>
      </table>
      <?php foreach (LN_SECTIONS as $k => [$label]): if (trim((string) $n[$k]) === '') continue; ?>
        <h4 class="h6 text-uppercase text-muted mt-3 mb-1"><?= asg_h($label) ?></h4>
        <div style="white-space:pre-wrap"><?= asg_h($n[$k]) ?></div>
      <?php endforeach; ?>
      <?php if ($n['reviewed_at']): ?>
        <hr><div class="small"><strong><?= $n['status'] === 'approved' ? 'Approved' : ($n['status'] === 'returned' ? 'Returned' : 'Last reviewed') ?></strong> by <?= asg_h($n['reviewer_name'] ?: 'the school') ?> on <?= asg_h(date('j M Y', strtotime((string) $n['reviewed_at']))) ?>
          <?php if ($n['review_comment']): ?><div class="mt-1" style="white-space:pre-wrap"><?= asg_h($n['review_comment']) ?></div><?php endif; ?></div>
      <?php endif; ?>
    </div></div>
    <?php if ($canReview && in_array($n['status'], ['submitted', 'returned', 'approved'], true)): ?>
      <form method="post" class="card shadow-sm mb-4 ln-noprint" id="lnReview"><?= $hid ?>
        <div class="card-header"><strong>Review</strong></div>
        <div class="card-body">
          <label for="lnComment">Comment for the teacher <span class="text-muted small">(needed when returning)</span></label>
          <textarea class="form-control" id="lnComment" name="comment" rows="3"></textarea>
        </div>
        <div class="card-footer text-right">
          <?php if ($n['status'] !== 'approved'): ?><button class="btn btn-success mr-2" name="ln_action" value="approve"><span class="fe fe-check mr-1"></span>Approve</button><?php endif; ?>
          <?php if ($n['status'] !== 'returned'): ?><button class="btn btn-outline-danger" name="ln_action" value="return"><span class="fe fe-corner-up-left mr-1"></span>Return for changes</button><?php endif; ?>
        </div>
      </form>
    <?php endif; ?>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    function ln_ui_reviewers_html(PDO $pdo, array $v): string
    {
        $list = ln_reviewers($pdo);
        $in = array_column($list, 'staff_id');
        $staff = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs ORDER BY first_name")->fetchAll(PDO::FETCH_KEY_PAIR);
        $csrf = ln_ui_csrf();
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="my-3"><h2 class="page-title mb-0">Lesson notes</h2></div>
    <?= ln_ui_flash() ?>
    <?= ln_ui_tabs($v, 'reviewers', 0) ?>
    <div class="card shadow-sm mb-4" style="max-width:720px">
      <div class="card-body">
        <p class="text-muted small">Management can always approve lesson notes. You can also let some teachers approve them (for example heads of department or the vice principal academics). They see a "Waiting for approval" tab in the staff portal. Nobody can approve their own note.</p>
        <form method="post" class="form-row mb-3"><input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="ln_action" value="reviewer_add">
          <div class="col-8"><select name="staff_id" class="custom-select" required aria-label="Staff member"><option value="">Choose a staff member…</option>
            <?php foreach ($staff as $sid => $name): if (in_array((string) $sid, array_map('strval', $in), true)) continue; ?><option value="<?= (int) $sid ?>"><?= asg_h($name) ?></option><?php endforeach; ?></select></div>
          <div class="col-4"><button class="btn btn-primary btn-block">Add</button></div>
        </form>
        <ul class="list-group">
          <?php foreach ($list as $r): ?>
            <li class="list-group-item d-flex align-items-center"><span class="mr-auto"><?= asg_h($r['name']) ?></span>
              <form method="post"><input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="ln_action" value="reviewer_remove"><input type="hidden" name="staff_id" value="<?= (int) $r['staff_id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Remove</button></form></li>
          <?php endforeach; ?>
          <?php if (!$list): ?><li class="list-group-item text-muted">Only management approves lesson notes at the moment.</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    // ------------------------------------------------------ scheme page

    /** JSON of one NERDC level (?nerdc=Primary 1), and the save form. */
    function ln_scheme_post(PDO $pdo, array $v): void
    {
        ln_ensure($pdo);
        if (isset($_GET['nerdc'])) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(ln_nerdc((string) $_GET['nerdc']), JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['ln_action'] ?? '') !== 'scheme_save') {
            return;
        }
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $term = (int) ($_POST['term'] ?? 0);
        $back = $v['self'] . '?subject_id=' . $subjectId . '&term=' . $term;
        try {
            if (!hash_equals(ln_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
                throw new RuntimeException('Your session expired. Please try again.');
            }
            $subject = ln_scheme_subject($pdo, $v, $subjectId, true);
            $kept = ln_scheme_save($pdo, (int) $subject['class_id'], $subjectId, $term, (array) ($_POST['topic'] ?? []), (array) ($_POST['details'] ?? []), (int) $v['id'], $v['kind']);
            ln_ui_log($pdo, $v, 'update', "Saved scheme of work: {$subject['subject']} ({$subject['class']}), term $term, $kept week(s)");
            ln_ui_flash('Scheme of work saved (' . $kept . ' week' . ($kept === 1 ? '' : 's') . ').');
        } catch (PDOException $e) {
            error_log('scheme of work: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($back);
    }

    /** The subject row; with $edit, checks the viewer may change its scheme. */
    function ln_scheme_subject(PDO $pdo, array $v, int $subjectId, bool $edit): array
    {
        $all = asg_subjects($pdo, null);
        foreach ($all as $s) {
            if ((int) $s['id'] === $subjectId) {
                if ($edit && $v['kind'] === 'staff' && !in_array($subjectId, array_map(fn($x) => (int) $x['id'], asg_subjects($pdo, (int) $v['id'])), true)) {
                    throw new RuntimeException('Only the teacher of this subject, or management, can change its scheme of work.');
                }
                return $s;
            }
        }
        throw new RuntimeException('Choose a subject.');
    }

    function ln_scheme_html(PDO $pdo, array $v): string
    {
        $all = asg_subjects($pdo, null);
        $mine = $v['kind'] === 'staff' ? array_map(fn($x) => (int) $x['id'], asg_subjects($pdo, (int) $v['id'])) : null;
        [, $curTerm] = asg_current_term($pdo);
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $term = (int) ($_GET['term'] ?? ($curTerm ?: 1));
        $term = $term >= 1 && $term <= 3 ? $term : 1;
        $subject = null;
        foreach ($all as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        $canEdit = $subject && ($mine === null || in_array($subjectId, $mine, true));
        $weeks = $subject ? ln_scheme($pdo, (int) $subject['class_id'], $subjectId, $term) : [];
        $csrf = ln_ui_csrf();
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="my-3"><h2 class="page-title mb-0">Scheme of work</h2>
      <p class="text-muted small mb-0">What is taught each week, per class, subject and term. Lesson notes take their topic from here. <a href="<?= asg_h($v['notes']) ?>">Lesson notes</a></p></div>
    <?= ln_ui_flash() ?>
    <form method="get" class="form-row mb-3">
      <div class="col-md-6 mb-2"><select name="subject_id" class="custom-select" aria-label="Subject and class" onchange="this.form.submit()"><option value="">Choose a subject and class…</option>
        <?php if ($mine !== null): ?><optgroup label="My subjects"><?php foreach ($all as $s): if (!in_array((int) $s['id'], $mine, true)) continue; ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $subjectId ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?></optgroup><optgroup label="Other subjects (read only)"><?php endif; ?>
        <?php foreach ($all as $s): if ($mine !== null && in_array((int) $s['id'], $mine, true)) continue; ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $subjectId ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?>
        <?php if ($mine !== null): ?></optgroup><?php endif; ?>
      </select></div>
      <div class="col-6 col-md-2 mb-2"><select name="term" class="custom-select" aria-label="Term" onchange="this.form.submit()"><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= $term === $t ? ' selected' : '' ?>>Term <?= $t ?></option><?php endfor; ?></select></div>
      <noscript><div class="col-auto"><button class="btn btn-outline-primary">Show</button></div></noscript>
    </form>
    <?php if ($subject): ?>
      <div class="row">
        <div class="<?= $canEdit ? 'col-lg-8' : 'col-12' ?> mb-4">
          <form method="post" class="card shadow-sm" id="schemeForm">
            <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="ln_action" value="scheme_save">
            <input type="hidden" name="subject_id" value="<?= $subjectId ?>"><input type="hidden" name="term" value="<?= $term ?>">
            <div class="card-header"><strong><?= asg_h($subject['subject'] . ' – ' . $subject['class'] . ', term ' . $term) ?></strong><?= $canEdit ? '' : ' <span class="badge badge-secondary ml-2">Read only</span>' ?></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th style="width:70px">Week</th><th>Topic</th><th>Details</th></tr></thead>
              <tbody>
                <?php for ($w = 1; $w <= LN_WEEKS; $w++): $r = $weeks[$w] ?? null; ?>
                  <tr>
                    <td class="align-middle text-nowrap">Week <?= $w ?></td>
                    <?php if ($canEdit): ?>
                      <td style="min-width:200px"><input class="form-control form-control-sm sw-topic" name="topic[<?= $w ?>]" maxlength="255" value="<?= asg_h($r['topic'] ?? '') ?>" aria-label="Week <?= $w ?> topic"></td>
                      <td style="min-width:240px"><textarea class="form-control form-control-sm sw-details" name="details[<?= $w ?>]" rows="1" aria-label="Week <?= $w ?> details"><?= asg_h($r['details'] ?? '') ?></textarea></td>
                    <?php else: ?>
                      <td><?= asg_h($r['topic'] ?? '–') ?></td><td class="small" style="white-space:pre-wrap"><?= asg_h($r['details'] ?? '') ?></td>
                    <?php endif; ?>
                  </tr>
                <?php endfor; ?>
              </tbody>
            </table></div>
            <?php if ($canEdit): ?><div class="card-footer d-flex align-items-center"><span class="small text-muted mr-auto">Leave a topic empty for a week with no lesson (e.g. exams).</span><button class="btn btn-primary"><span class="fe fe-check mr-1"></span>Save scheme</button></div><?php endif; ?>
          </form>
        </div>
        <?php if ($canEdit): ?>
          <div class="col-lg-4 mb-4">
            <div class="card shadow-sm">
              <div class="card-header"><strong>Fill from the NERDC curriculum</strong></div>
              <div class="card-body">
                <div class="form-row">
                  <div class="col-6 mb-2"><select id="nerdcLevel" class="custom-select custom-select-sm" aria-label="NERDC class"><option value="">Class…</option><?php foreach (ln_nerdc() as $l): ?><option><?= asg_h($l) ?></option><?php endforeach; ?></select></div>
                  <div class="col-6 mb-2"><select id="nerdcSubject" class="custom-select custom-select-sm" aria-label="NERDC subject" disabled><option value="">Subject…</option></select></div>
                </div>
                <p class="small text-muted mb-2">Click a topic to put it in the next empty week. Nothing is saved until you press "Save scheme".</p>
                <div id="nerdcTopics" class="list-group list-group-flush small"></div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif (!$all): ?>
      <div class="alert alert-info">There are no active subjects yet.</div>
    <?php endif; ?>
  </div></div>
</div>
<?php if ($subject && $canEdit): ?>
<script>
(function () {
  var lvl = document.getElementById('nerdcLevel'), sub = document.getElementById('nerdcSubject'), list = document.getElementById('nerdcTopics'), data = {};
  lvl.addEventListener('change', function () {
    sub.length = 1; sub.disabled = true; list.innerHTML = '';
    if (!lvl.value) return;
    fetch(<?= json_encode($v['self']) ?> + '?nerdc=' + encodeURIComponent(lvl.value), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (d) {
      data = d || {};
      Object.keys(data).forEach(function (k) { sub.add(new Option(k, k)); });
      sub.disabled = false;
    });
  });
  sub.addEventListener('change', function () {
    list.innerHTML = '';
    (data[sub.value] || []).forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'list-group-item list-group-item-action px-2';
      b.textContent = t.topic || '(no title)';
      if (t.items && t.items.length) { var s = document.createElement('div'); s.className = 'text-muted'; s.textContent = t.items.join('; '); b.appendChild(s); }
      b.addEventListener('click', function () {
        var tops = document.querySelectorAll('#schemeForm .sw-topic'), dets = document.querySelectorAll('#schemeForm .sw-details');
        for (var i = 0; i < tops.length; i++) {
          if (!tops[i].value.trim()) { tops[i].value = t.topic; if (!dets[i].value.trim()) dets[i].value = (t.items || []).join('\n'); tops[i].focus(); b.classList.add('disabled'); return; }
        }
        alert('Every week already has a topic. Clear a week first.');
      });
      list.appendChild(b);
    });
  });
})();
</script>
<?php endif; ?>
<?php
        return (string) ob_get_clean();
    }
}
