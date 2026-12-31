<?php
/**
 * Lesson notes and scheme-of-work pages, shared by the staff portal and
 * super-admin. $viewer = ['kind' => 'staff'|'super-admin', 'id' => ..,
 * 'name' => .., 'self' => this page, 'scheme' => scheme page,
 * 'notes' => lesson notes page, 'reviewer' => bool (staff only)].
 */

require_once __DIR__ . '/lesson-notes.php';
require_once __DIR__ . '/ai-draft.php';
require_once __DIR__ . '/form-tools.php';
require_once __DIR__ . '/curriculum-arabic.php';
require_once __DIR__ . '/lesson-note-draft.php';
require_once __DIR__ . '/lesson-note-queue.php';
require_once __DIR__ . '/lesson-library-form.php';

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
            lnd_ui_before($pdo, $v);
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
                    ($st = $pdo->prepare('INSERT IGNORE INTO lesson_note_reviewers (staff_id, added_by) SELECT id, ? FROM staffs WHERE id = ?'))->execute([(int) $v['id'], $sid]);
                } else {
                    ($st = $pdo->prepare('DELETE FROM lesson_note_reviewers WHERE staff_id = ?'))->execute([$sid]);
                }
                if ($st->rowCount() && !($v['kind'] === 'admin' && $sid === (int) $v['id'])) {
                    ln_ui_tell_reviewer($pdo, $sid, $a === 'reviewer_add');
                }
                ln_ui_log($pdo, $v, 'update', ($a === 'reviewer_add' ? 'Added' : 'Removed') . " lesson-note reviewer (staff #$sid)");
                ln_ui_flash($a === 'reviewer_add' ? 'Reviewer added.' : 'Reviewer removed.');
                ln_ui_go($back);
            }
            if ($a === 'remind') {
                if (!ln_ui_admin($v)) {
                    throw new RuntimeException('Only management can send reminders.');
                }
                $term = (int) ($_POST['term'] ?? 0);
                $week = (int) ($_POST['week'] ?? 0);
                if ($term < 1 || $term > 3 || $week < 1 || $week > LN_WEEKS) {
                    throw new RuntimeException('Choose the term and week.');
                }
                [$session] = asg_current_term($pdo);
                [$n, $already] = ln_remind_week($pdo, $session, $term, $week, (string) ($v['name'] ?? ''), $v['kind'] === 'admin' ? (int) $v['id'] : 0);
                $done = $already ? "$already teacher" . ($already === 1 ? ' was' : 's were') . ' already reminded today.' : '';
                ln_ui_log($pdo, $v, 'update', "Reminded $n teacher(s) about lesson notes for term $term, week $week");
                ln_ui_flash($n ? "Reminder sent to $n teacher" . ($n === 1 ? '' : 's') . ' (in their staff inbox).' . ($done !== '' ? ' ' . $done : '') : ($done ?: 'Every teacher has submitted for that week; no reminders needed.'), $n || !$already ? 'success' : 'warning');
                ln_ui_go($self . "?tab=week&term=$term&week=$week");
            }
            if ($a === 'save' || $a === 'save_submit') {
                if ($v['kind'] !== 'staff') {
                    throw new RuntimeException('Lesson notes are written by teachers in the staff portal.');
                }
                $note = $id ? ln_get($pdo, $id) : null;
                if ($note && !ln_ui_owner($v, $note)) {
                    throw new RuntimeException('Lesson note not found.');
                }
                $back = $self . ($note ? '?edit=' . $id : '?new=1'); // a note deleted meanwhile: lnd_save() keeps the text and says so
                $before = $note['status'] ?? '';
                $newId = lnd_save($pdo, $_POST, (int) $v['id'], $id, $a === 'save_submit');
                if ($a === 'save_submit' && $before !== 'submitted') {
                    ln_tell_ask($pdo, $newId);
                }
                unset($_SESSION['ln_draft']);
                ln_ui_flash($a === 'save_submit' ? 'Saved and sent for approval.' : 'Saved as a draft. Submit it when it is ready.');
                ln_ui_go($self . '?id=' . $newId);
            }
            if ($a === 'draft_drop' && $v['kind'] === 'staff') {
                $gone = lnd_drop($pdo, is_string($_POST['draft_key'] ?? null) ? $_POST['draft_key'] : '', (int) $v['id']);
                ln_ui_flash($gone ? 'Thrown away.' : 'That text is not here any more. It was saved or thrown away.', $gone ? 'success' : 'warning');
                ln_ui_go($self . '?tab=mine');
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
                if ($a === 'submit') {
                    lib_may_send($pdo, $note, $id);
                }
                ln_set_status($pdo, $note, $a === 'submit' ? 'submitted' : 'draft');
                if ($a === 'submit') {
                    ln_tell_ask($pdo, $id);
                }
                ln_ui_flash($a === 'submit' ? 'Sent for approval.' : 'Withdrawn. It is a draft again.');
                ln_ui_go($back);
            }
            if ($a === 'figures_off' || $a === 'figures_on') {
                if (!ln_ui_owner($v, $note)) {
                    throw new RuntimeException('Only the teacher who wrote it can do that.');
                }
                if (!lib_figures_of($pdo, $id)['figures']) {
                    throw new RuntimeException('This note has no diagrams.');
                }
                lib_figures_set($pdo, $id, $a === 'figures_on');
                ln_ui_flash($a === 'figures_on' ? 'The diagrams are back.' : 'The diagrams are off this note. You can put them back here.');
                ln_ui_go($back);
            }
            if ($a === 'delete') {
                if (!ln_ui_owner($v, $note) && !ln_ui_admin($v)) {
                    throw new RuntimeException('You cannot delete this note.');
                }
                ln_delete($pdo, $note, ln_ui_admin($v));
                lib_origin_gone($pdo, $id);
                if (ln_ui_admin($v) && !($v['kind'] === 'admin' && (int) $note['teacher_id'] === (int) $v['id'])) {
                    ln_tell_deleted($pdo, $note, (string) ($v['name'] ?? ''));
                }
                ln_ui_log($pdo, $v, 'delete', "Deleted lesson note \"{$note['topic']}\" ({$note['subject']}, {$note['class']}, {$note['teacher']})");
                ln_ui_flash('Lesson note deleted.');
                ln_ui_go($self);
            }
            if ($a === 'approve' || $a === 'approve_next' || $a === 'return') {
                $order = lnq_ids($pdo, $v);
                $onward = $a === 'approve_next';
                $a = $onward ? 'approve' : $a;
                if (!ln_ui_can_review($v, $note)) {
                    throw new RuntimeException('You cannot review this note.');
                }
                if (is_string($_POST['seen'] ?? null) && $_POST['seen'] !== lnd_mark($note) . $note['status'] . (lib_figures_of($pdo, $id)['off'] ? '-plain' : '')) {
                    throw new RuntimeException($note['status'] === 'draft' ? 'The teacher took this note back. It is not waiting any more.' : ($note['status'] === 'submitted' ? 'The teacher changed this note after you opened it. Please read it again.'
                        : LN_STATUSES[$note['status']] . ' by ' . ($note['reviewer_name'] ?: 'someone else') . ' after you opened it. Nothing was changed.'));
                }
                ln_review($pdo, $note, $a, (string) ($_POST['comment'] ?? ''), (int) $v['id'], $v['kind'], (string) ($v['name'] ?? ''));
                ln_ui_log($pdo, $v, 'update', ($a === 'approve' ? 'Approved' : 'Returned') . " lesson note \"{$note['topic']}\" ({$note['subject']}, {$note['class']}, {$note['teacher']})");
                $now = lnq_ids($pdo, $v);
                $next = $onward ? lnq_next($order, $id, $now) : 0;
                ln_ui_flash($a === 'return' ? 'Returned to the teacher with your comment.' : ($onward ? 'Approved: ' . $note['topic'] . ' (' . trim((string) $note['class']) . '). The teacher has been told.' . ($now ? '' : ' No more notes are waiting.') : 'Approved. The teacher has been told.'));
                ln_ui_go($onward ? $self . ($next ? '?id=' . $next : '?tab=review') : $back);
            }
            throw new RuntimeException('Unknown action.');
        } catch (LndClash $e) { // the text is kept as a draft: the form opens again with it
            ln_ui_flash($e->getMessage(), 'danger');
            ln_ui_go($self . ($id && ln_get($pdo, $id) ? '?edit=' . $id : '?new=1') . '&draft=' . $e->key);
        } catch (PDOException $e) {
            error_log('lesson notes: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            if ($a === 'save' || $a === 'save_submit') {
                $_SESSION['ln_draft'] = array_intersect_key($_POST, array_flip(array_merge(['subject_id', 'term', 'week', 'topic', 'subtopic', 'duration', 'library_id'], array_keys(LN_SECTIONS))));
            }
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($back);
    }

    /** A teacher may now approve lesson notes, or no longer. */
    function ln_ui_tell_reviewer(PDO $pdo, int $staffId, bool $added): void
    {
        require_once __DIR__ . '/notices.php';
        $st = $pdo->prepare('SELECT id FROM staffs WHERE id = ? AND status = 1');
        $st->execute([$staffId]);
        notice($pdo, 'duty', 'staff', $st->fetchAll(PDO::FETCH_COLUMN), 'Lesson note approval', $added ? 'You can now approve lesson notes of other teachers.' : 'You no longer approve lesson notes of other teachers.',
            ['staffs' => 'academics/lesson-notes.php', 'admin' => 'academics/lesson-notes.php'], 'ln-reviewer');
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
            $fail('Choose a subject first.');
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
                'scheme' => cur_clean((string) ($st->fetchColumn() ?: '')),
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
            return $n && ln_ui_owner($v, $n) ? (lnd_ui_closed($pdo, $v, $n) ?: ln_ui_form_html($pdo, $v, $n)) : ln_ui_missing($v);
        }
        if (isset($_GET['id'])) {
            $n = ln_get($pdo, (int) $_GET['id']);
            return $n && ln_ui_can_see($v, $n) ? ln_ui_view_html($pdo, $v, $n) : ln_ui_missing($v);
        }
        if (($_GET['tab'] ?? '') === 'week' && ln_ui_admin($v)) {
            return ln_ui_week_html($pdo, $v);
        }
        if (($_GET['tab'] ?? '') === 'reviewers' && ln_ui_admin($v)) {
            return ln_ui_reviewers_html($pdo, $v);
        }
        return ln_ui_list_html($pdo, $v);
    }

    /** Management: who has (and has not) written the lesson note for a week. */
    function ln_ui_week_html(PDO $pdo, array $v): string
    {
        [$session, $curTerm] = asg_current_term($pdo);
        $term = (int) ($_GET['term'] ?? 0) ?: ($curTerm ?: 1);
        $term = max(1, min(3, $term));
        $week = (int) ($_GET['week'] ?? 0) ?: ln_current_week($pdo, $session, $term);
        $week = max(1, min(LN_WEEKS, $week));
        $only = ($_GET['only'] ?? '') === '1';
        $cls = trim((string) ($_GET['class'] ?? ''));
        $rows = ln_week_check($pdo, $session, $term, $week);
        $classes = array_values(array_unique(array_column($rows, 'class')));
        if ($cls !== '') {
            $rows = array_values(array_filter($rows, fn($r) => $r['class'] === $cls));
        }
        $count = array_count_values(array_column($rows, 'status'));
        $todo = count(array_filter($rows, fn($r) => $r['teacher_id'] && in_array($r['status'], ['missing', 'draft', 'returned'], true)));
        if ($only) {
            $rows = array_values(array_filter($rows, fn($r) => in_array($r['status'], ['missing', 'draft', 'returned'], true)));
        }
        $label = ['no_teacher' => ['No teacher assigned', 'light'], 'missing' => ['Not written', 'danger'], 'draft' => ['Draft, not submitted', 'secondary'], 'submitted' => [LN_STATUSES['submitted'], LN_STATUS_BADGE['submitted'] ?? 'warning'],
                  'approved' => [LN_STATUSES['approved'], LN_STATUS_BADGE['approved'] ?? 'success'], 'returned' => [LN_STATUSES['returned'], LN_STATUS_BADGE['returned'] ?? 'danger']];
        $csrf = ln_ui_csrf();
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
    <div class="my-3"><h2 class="page-title mb-0">Lesson notes</h2>
      <p class="text-muted small mb-0">Which subjects have their lesson note for the week<?= $session !== '' ? ' (' . asg_h($session) . ')' : '' ?>.</p></div>
    <?= ln_ui_flash() ?>
    <?= ln_ui_tabs($v, 'week', count(ln_list($pdo, ['status' => 'submitted'] + ($v['kind'] !== 'super-admin' ? ['not_teacher' => (int) $v['id']] : [])))) ?>
    <form method="get" class="form-row mb-3" id="lnWeekForm">
      <input type="hidden" name="tab" value="week">
      <div class="col-6 col-md-2 mb-2"><select name="term" class="custom-select custom-select-sm" aria-label="Term"><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= $term === $t ? ' selected' : '' ?>>Term <?= $t ?></option><?php endfor; ?></select></div>
      <div class="col-6 col-md-2 mb-2"><select name="week" class="custom-select custom-select-sm" aria-label="Week"><?php for ($w = 1; $w <= LN_WEEKS; $w++): ?><option value="<?= $w ?>"<?= $week === $w ? ' selected' : '' ?>>Week <?= $w ?></option><?php endfor; ?></select></div>
      <div class="col-12 col-md-3 mb-2"><select name="class" class="custom-select custom-select-sm" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option<?= $c === $cls ? ' selected' : '' ?>><?= asg_h($c) ?></option><?php endforeach; ?></select></div>
      <div class="col-8 col-md-3 mb-2 d-flex align-items-center"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="lnOnly" name="only" value="1"<?= $only ? ' checked' : '' ?>><label class="custom-control-label small" for="lnOnly">Only those still to do</label></div></div>
      <div class="col-4 col-md-2 mb-2"><button class="btn btn-sm btn-outline-primary btn-block">Show</button></div>
    </form>
    <div class="row mb-3">
      <?php foreach (['missing', 'draft', 'returned', 'submitted', 'approved'] + (!empty($count['no_teacher']) ? [5 => 'no_teacher'] : []) as $k): ?>
        <div class="col-6 col-md mb-2"><div class="card shadow-sm"><div class="card-body py-2 px-3">
          <div class="h4 mb-0"><?= (int) ($count[$k] ?? 0) ?></div><div class="small text-muted"><?= asg_h($label[$k][0]) ?></div></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($todo): ?>
      <form method="post" class="mb-3" onsubmit="return confirm('Send a reminder to the teachers who still have a lesson note to write or submit for term <?= $term ?>, week <?= $week ?>?')">
        <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="ln_action" value="remind">
        <input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="week" value="<?= $week ?>">
        <button class="btn btn-sm btn-outline-primary"><span class="fe fe-bell mr-1"></span>Remind teachers still to do (<?= $todo ?> subject<?= $todo === 1 ? '' : 's' ?>)</button>
      </form>
    <?php endif; ?>
    <div class="card shadow-sm mb-4"><div class="table-responsive"><table class="table table-sm mb-0" id="lnWeekTable">
      <thead><tr><th>Class</th><th>Subject</th><th>Teacher</th><th>Lesson note</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): [$txt, $cls] = $label[$r['status']]; ?>
          <tr>
            <td><?= asg_h($r['class']) ?></td>
            <td><?= asg_h($r['subject']) ?></td>
            <td><?= $r['teacher_id'] ? asg_h($r['teacher'] ?: 'Staff #' . $r['teacher_id']) : '<span class="text-muted">No teacher assigned</span>' ?></td>
            <td><span class="badge badge-<?= asg_h($cls) ?>"><?= asg_h($txt) ?></span>
              <?php if ($r['note_id']): ?> <a class="small ml-1" href="<?= asg_h($v['self'] . '?id=' . $r['note_id']) ?>"><?= asg_h($r['topic']) ?></a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4"><?= $only ? 'Every subject has its note for this week.' : 'No active subjects.' ?></td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    /** Are there curriculum lines with damaged Arabic letters in this text? */
    function ln_ui_broken(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) && array_filter(explode("\n", $text), 'cur_broken');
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
            $tabs['week'] = 'Weekly check';
            $tabs['reviewers'] = 'Who can approve';
        }
        if (lib_open($GLOBALS['pdo'] ?? null)) {
            $tabs = array_slice($tabs, 0, 1, true) + ['library' => 'Ready-made notes'] + $tabs;
        }
        if (count($tabs) < 2) {
            return '';
        }
        $h = '<ul class="nav nav-tabs mb-3">';
        foreach ($tabs as $k => $label) {
            $h .= '<li class="nav-item"><a class="nav-link' . ($k === $tab ? ' active' : '') . '" href="' . asg_h($k === 'library' ? 'lesson-library.php' : $v['notes'] . '?tab=' . $k) . '">' . asg_h($label) . '</a></li>';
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
        [$rows, $pager] = lnq_page(ln_list($pdo, $f));
        $showTeacher = $tab !== 'mine';
        $care = lib_care_which($pdo, array_column($rows, 'id'));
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
    <?= lnq_css() ?>
    <?php if ($tab === 'mine'): echo lnd_ui_list($pdo, $v); elseif ($tab === 'review' && $rows && $waiting > 1): ?>
      <div class="lnq"><span><strong><?= lnq_words($waiting) ?></strong></span><a class="btn btn-primary" href="<?= asg_h($v['self'] . '?id=' . (int) $rows[0]['id']) ?>">Start reading<span class="fe fe-arrow-right ml-2" aria-hidden="true"></span></a></div>
    <?php endif; ?>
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
    <?= $care ? lib_care_css() : '' ?><div class="card shadow-sm mb-4" id="lnList"><div class="list-group list-group-flush">
      <?php foreach ($rows as $r): ?>
        <a class="list-group-item list-group-item-action" href="<?= asg_h($v['self'] . '?id=' . (int) $r['id']) ?>">
          <div class="d-flex flex-wrap align-items-center">
            <span class="fe fe-file-text fe-24 text-muted mr-3"></span>
            <div class="mr-auto" style="min-width:0;flex:1 1 240px">
              <strong><?= asg_h($r['topic']) ?></strong><?= $r['subtopic'] && !cur_broken($r['subtopic']) ? ' <span class="text-muted">– ' . asg_h($r['subtopic']) . '</span>' : '' ?>
              <div class="small text-muted"><?= asg_h($r['subject'] . ' · ' . $r['class'] . ' · Term ' . (int) $r['term'] . ', week ' . (int) $r['week'] . ($r['session'] ? ' · ' . $r['session'] : '') . ($showTeacher ? ' · ' . ($r['teacher'] ?: 'Unknown teacher') : '')) ?></div><?= lib_care_sign(isset($care[(int) $r['id']])) ?>
            </div>
            <div class="mt-2 mt-md-0"><?= ln_ui_badge($r['status']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="list-group-item text-center text-muted py-5"><?= $tab === 'review' ? 'Nothing is waiting for approval.' : ($tab === 'mine' && !$term && !$status && $q === '' ? 'No lesson notes yet. Use "New lesson note" to write the first one.' : 'No lesson notes match.') ?></div><?php endif; ?>
    </div></div>
    <?= $pager . lnd_ui_script($v) ?>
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
        $open = lnd_ui_open($pdo, $v, $n);
        $val = $d + ($open['draft'] ? array_filter($open['draft']['fields'], fn($x) => $x !== 0) : []) + ($n ?? []) + ['term' => $curTerm ?: 1];
        if (!$n && !$d && !$open['draft']) {
            // From a curriculum page's "View Plan" link: start with its topic.
            foreach (['topic', 'subtopic'] as $k) {
                $g = trim((string) ($_GET[$k] ?? ''));
                if ($g !== '' && !cur_broken($g)) {
                    $val[$k] = mb_substr($g, 0, 255);
                }
            }
        }
        $subjects = asg_subjects($pdo, (int) $v['id']);
        $lib = lib_form_open($pdo, $v, $n, $d, $open['draft'], $subjects);
        $val = $lib['fields'] + $val;
        $figs = $n ? lib_figures_of($pdo, (int) $n['id']) : ['figures' => [], 'off' => false];
        $fixed = $figs['figures'] !== [];
        if (!$fixed && $lib['id'] !== '') {
            $figs['figures'] = lib_figures(lib_note($lib['id']));
        }
        $careId = ($n ? lib_origin_id($pdo, (int) $n['id']) : '') ?: $lib['id'];
        // Scheme topics for the teacher's subjects, so choosing a week fills the topic.
        $scheme = [];
        if ($subjects) {
            $ids = array_map(fn($s) => (int) $s['id'], $subjects);
            $st = $pdo->prepare('SELECT subject_id, term, week, topic, details FROM scheme_of_work WHERE subject_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $scheme[$r['subject_id'] . '-' . $r['term'] . '-' . $r['week']] = [$r['topic'], cur_clean((string) $r['details'])];
            }
        }
        $broken = array_filter(['subtopic', ...array_keys(LN_SECTIONS)], fn($k) => ln_ui_broken((string) ($val[$k] ?? '')));
        $back = $n ? $v['self'] . '?id=' . (int) $n['id'] : $v['self'];
        $aiOn = $subjects && ai_ready($pdo);
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-10">
    <div class="d-flex align-items-center my-3"><h2 class="page-title mb-0 mr-auto"><?= $n ? 'Edit lesson note' : 'New lesson note' ?></h2><a class="btn btn-outline-secondary" href="<?= asg_h($back) ?>">Cancel</a></div>
    <?= ln_ui_flash() ?>
    <?= $d ? '' : $open['banner'] ?>
    <?= $lib['banner'] ?>
    <?php if ($n && $n['status'] === 'returned' && $n['review_comment']): ?>
      <div class="alert alert-danger"><strong>Returned by <?= asg_h($n['reviewer_name'] ?: 'the school') ?>:</strong> <?= nl2br(asg_h($n['review_comment'])) ?></div>
    <?php endif; ?>
    <?php if (!$subjects): ?><div class="alert alert-warning">You have no subjects or class yet. Ask the school office to add you to a subject or a class.</div><?php endif; ?>
    <?php if ($broken): ?><div class="alert alert-info">Some Arabic lines below came from the curriculum with damaged letters. They are not shown when the note is read or printed. Please replace them with your own words.</div><?php endif; ?>
    <?= lib_care_form($careId, lib_note($careId)['care'] ?? '', $n !== null) ?>
    <form method="post" class="card shadow-sm" id="lnForm" data-guard="<?= $d ? 'unsaved' : '' ?>" action="<?= asg_h($v['self']) ?>">
      <input type="hidden" name="csrf_token" value="<?= asg_h(ln_ui_csrf()) ?>">
      <input type="hidden" name="id" value="<?= $n ? (int) $n['id'] : '' ?>"><?= lnd_ui_hidden($open) ?><input type="hidden" name="library_id" value="<?= asg_h($lib['id']) ?>">
      <div class="card-body">
        <div class="form-row">
          <div class="form-group col-md-6"><label for="lnSubject">Subject and class</label>
            <select class="custom-select" id="lnSubject" name="subject_id" required><option value="">Choose…</option>
              <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) ($val['subject_id'] ?? 0) === (int) $s['id'] || (empty($val['subject_id']) && count($subjects) === 1) ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-group col-6 col-md-3"><label for="lnTerm">Term</label>
            <select class="custom-select" id="lnTerm" name="term" required><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= (int) $val['term'] === $t ? ' selected' : '' ?>>Term <?= $t ?></option><?php endfor; ?></select></div>
          <div class="form-group col-6 col-md-3"><label for="lnWeek">Week</label>
            <select class="custom-select" id="lnWeek" name="week" required><option value="">Choose…</option><?php for ($w = 1; $w <= LN_WEEKS; $w++): ?><option value="<?= $w ?>"<?= (int) ($val['week'] ?? 0) === $w ? ' selected' : '' ?>>Week <?= $w ?></option><?php endfor; ?></select></div>
        </div>
        <div id="lnSchemeHint" class="small text-muted mb-2" hidden></div>
        <?= $n || !$subjects ? '' : lib_form_box($pdo) ?>
        <div class="form-row">
          <div class="form-group col-md-6"><label for="lnTopic">Topic</label><input class="form-control" dir="auto" id="lnTopic" name="topic" maxlength="255" required value="<?= asg_h($val['topic'] ?? '') ?>"></div>
          <div class="form-group col-md-4"><label for="lnSub">Sub-topic <span class="text-muted small">(optional)</span></label><input class="form-control" id="lnSub" name="subtopic" maxlength="255" value="<?= asg_h($val['subtopic'] ?? '') ?>"></div>
          <div class="form-group col-md-2"><label for="lnDur">Duration</label><input class="form-control" id="lnDur" name="duration" maxlength="50" value="<?= asg_h($val['duration'] ?? '') ?>" placeholder="40 minutes"></div>
        </div>
        <?php if ($aiOn): ?>
          <div class="alert alert-light border d-flex flex-wrap align-items-center mb-3" id="lnAiBox">
            <div class="mr-auto mb-2 mb-md-0" style="flex:1 1 260px"><span class="fe fe-zap text-primary mr-1"></span><strong>Draft with AI.</strong>
              <span class="small text-muted">Fills the sections below from the subject, class, topic and scheme of work. Read and correct it before you submit.</span></div>
            <button type="button" class="btn btn-sm btn-primary" id="lnAiBtn"><span class="fe fe-zap mr-1"></span>Draft with AI</button>
            <div class="w-100 small mt-2" id="lnAiMsg" role="status" hidden></div>
          </div>
        <?php endif; ?>
        <?php foreach (LN_SECTIONS as $k => [$label, $ph]): ?>
          <div class="form-group"><label for="ln_<?= $k ?>"><?= asg_h($label) ?><?= in_array($k, ['objectives', 'presentation'], true) ? '' : ' <span class="text-muted small">(optional)</span>' ?></label>
            <?php if ($k === 'presentation'): ?><div class="lib-figs-by<?= $figs['figures'] ? ' has-figs' : '' ?>"><?php endif; ?>
            <textarea class="form-control" style="unicode-bidi:plaintext;text-align:start" id="ln_<?= $k ?>" name="<?= $k ?>" rows="<?= $k === 'presentation' ? 8 : 3 ?>" placeholder="<?= asg_h($ph) ?>"><?= asg_h($val[$k] ?? '') ?></textarea><?php if ($k === 'presentation'): ?>
            <?= lib_fig_form($figs['figures'], $fixed && $figs['off'], $fixed) ?></div><?php endif; ?></div>
        <?php endforeach; ?>
      </div>
      <div class="card-footer form-actions is-sticky"><?= lnd_ui_sign() ?>
        <button class="btn btn-outline-primary" name="ln_action" value="save" formnovalidate onclick="return lnReady()"><span class="fe fe-save mr-1"></span>Save draft</button>
        <button class="btn btn-primary" name="ln_action" value="save_submit"<?= $subjects ? '' : ' disabled' ?>><span class="fe fe-send mr-1"></span>Save and submit<span class="d-none d-md-inline"> for approval</span></button>
      </div>
    </form>
  </div></div>
</div>
<?= form_script('form-guard') . lnd_ui_script($v) ?>
<script>
/* "Save draft": only the subject, week and topic are needed. Says what is missing and goes there. */
function lnReady() {
  var need = [['lnSubject', 'Choose the subject and class first.'], ['lnWeek', 'Choose the week first.'], ['lnTopic', 'Write the topic first.']];
  for (var i = 0; i < need.length; i++) {
    var el = document.getElementById(need[i][0]);
    if (el.value.trim()) continue;
    if (window.rindaToast) rindaToast(need[i][1], 'bad'); else alert(need[i][1]);
    el.scrollIntoView({block: 'center'});
    el.focus({preventScroll: true});
    return false;
  }
  return true;
}
(function () {
  var scheme = <?= json_encode($scheme, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
  var s = document.getElementById('lnSubject'), t = document.getElementById('lnTerm'), w = document.getElementById('lnWeek'),
      topic = document.getElementById('lnTopic'), hint = document.getElementById('lnSchemeHint');
  function look(fill) {
    var r = scheme[s.value + '-' + t.value + '-' + w.value];
    hint.hidden = !r;
    if (r) {
      hint.textContent = 'Scheme of work for this week: ' + r[0] + (r[1] ? ' – ' + r[1] : '');
      if (fill && !topic.value.trim()) topic.value = topic.dataset.auto = r[0];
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
        document.getElementById('lnForm').elements.library_id.value = '';
        keys.forEach(function (k) { if (typeof d.sections[k] === 'string') document.getElementById('ln_' + k).value = d.sections[k]; });
        document.getElementById('lnForm').dispatchEvent(new Event('input', {bubbles: true}));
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
        $mark = lnd_mark($n) . $n['status'];
        $left = $canReview ? lnq_ids($pdo, $v) : [];
        $changes = lnd_ui_on_note($pdo, $v, $n);
        $csrf = ln_ui_csrf();
        $hid = '<input type="hidden" name="csrf_token" value="' . asg_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '">';
        $from = $canReview && lib_on($pdo) ? lib_origin($pdo, $n) : '';
        $broken = false;
        foreach (['subtopic', ...array_keys(LN_SECTIONS)] as $k) { // only for reading; what is saved stays as it is
            if (ln_ui_broken((string) $n[$k])) {
                $broken = true;
                $n[$k] = cur_clean((string) $n[$k]);
            }
        }
        $figs = lib_figures_of($pdo, $id);
        $seen = $mark . ($figs['off'] ? '-plain' : ''); // the diagrams taken off or put back count as a change too
        $care = lib_care_of($pdo, $id);
        $places = $figs['off'] ? [] : lib_fig_places($n, $figs['figures']);
        ob_start(); ?>
<style>@media print{.sidebar-left,.topnav,.ln-noprint,.alert{display:none!important}.main-content{margin:0!important;padding:0!important}.card{box-shadow:none!important;border:0!important}}</style>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-lg-10">
    <div class="d-flex flex-wrap align-items-center my-3 ln-noprint">
      <a class="small mr-auto" href="<?= asg_h($v['self'] . ($canReview && !$owner ? '?tab=review' : '')) ?>"><span class="fe fe-arrow-left"></span> All lesson notes</a>
      <button type="button" class="btn btn-sm btn-outline-secondary mr-2" onclick="window.print()"><span class="fe fe-printer mr-1"></span>Print</button>
      <?php if ($owner && in_array($n['status'], ['draft', 'returned'], true)): ?>
        <a class="btn btn-sm btn-outline-primary mr-2" href="<?= asg_h($v['self'] . '?edit=' . $id) ?>"><span class="fe fe-edit-2 mr-1"></span>Edit</a>
        <form method="post" class="d-inline mr-2"<?= $changes !== '' ? ' onsubmit="return confirm(\'You typed changes that are not in this note yet. Submit the note without them?\')"' : '' ?>><?= $hid ?><button class="btn btn-sm btn-primary" name="ln_action" value="submit"><span class="fe fe-send mr-1"></span>Submit for approval</button></form>
      <?php endif; ?>
      <?php if ($owner && $n['status'] === 'submitted'): ?>
        <form method="post" class="d-inline mr-2"><?= $hid ?><button class="btn btn-sm btn-outline-secondary" name="ln_action" value="withdraw">Withdraw to edit</button></form>
      <?php endif; ?>
      <?php if (($owner && in_array($n['status'], ['draft', 'returned'], true)) || ln_ui_admin($v)): ?>
        <form method="post" class="d-inline" data-confirm="<?= asg_h('Delete the lesson note "' . ($n['topic'] ?? '') . '"? This cannot be undone.') ?>"><?= $hid ?><button class="btn btn-sm btn-outline-danger" name="ln_action" value="delete"><span class="fe fe-trash-2"></span><span class="sr-only">Delete</span></button></form>
      <?php endif; ?>
    </div>
    <?= ln_ui_flash() . $changes . lnd_ui_script($v) ?>
    <?= $canReview ? lnq_css() . lnq_strip($v, $n, $left) : '' ?>
    <?php if ($broken): ?><div class="alert alert-info">Arabic lines that came from the curriculum with damaged letters are not shown here.<?= $owner ? ' Edit the note to write them in your own words.' : '' ?></div><?php endif; ?>
    <?= $care !== '' ? lib_care_css() . lib_care_html($care) : '' ?>
    <div class="card shadow-sm mb-4"><div class="card-body">
      <div class="d-flex flex-wrap align-items-start mb-3">
        <div class="mr-auto"><h3 class="h4 mb-1" dir="auto"><?= asg_h($n['topic']) ?></h3>
          <?php if ($n['subtopic']): ?><div class="text-muted"><?= asg_h($n['subtopic']) ?></div><?php endif; ?>
          <?php if ($from !== ''): ?><div class="small text-muted ln-noprint" id="lnFrom"><span class="fe fe-copy mr-1" aria-hidden="true"></span>From Rinda's ready-made notes<?= ($which = lib_version(lib_id_parts(lib_origin_id($pdo, $id))[0] ?? '')) !== '' ? " ($which)" : '' ?>, <?= $from === 'same' ? 'not changed' : 'changed by the teacher' ?></div><?php endif; ?></div>
        <div class="ln-noprint"><?= ln_ui_badge($n['status']) ?></div>
      </div>
      <table class="table table-sm table-borderless small mb-3" style="max-width:640px">
        <tr><th class="pl-0" style="width:120px">Subject</th><td><?= asg_h($n['subject']) ?></td><th style="width:90px">Class</th><td><?= asg_h($n['class']) ?></td></tr>
        <tr><th class="pl-0">Term / week</th><td>Term <?= (int) $n['term'] ?>, week <?= (int) $n['week'] ?><?= $n['session'] ? ' (' . asg_h($n['session']) . ')' : '' ?></td><th>Duration</th><td><?= asg_h($n['duration'] ?: '–') ?></td></tr>
        <tr><th class="pl-0">Teacher</th><td colspan="3"><?= asg_h($n['teacher'] ?: '–') ?></td></tr>
      </table>
      <?= $owner && $figs['figures'] ? lib_fig_kit() . lib_fig_switch(count($figs['figures']), $figs['off'], $hid) : ($places ? lib_fig_kit() : '') ?>
      <?php foreach (LN_SECTIONS as $k => [$label]): if (trim((string) $n[$k]) === '' && empty($places[$k])) continue; ?>
        <h4 class="h6 text-uppercase text-muted mt-3 mb-1"><?= asg_h($label) ?></h4>
        <?= lib_fig_text((string) $n[$k], $places[$k] ?? []) . "\n" ?>
      <?php endforeach; ?>
      <?php if ($n['reviewed_at']): ?>
        <hr><div class="small"><strong><?= $n['status'] === 'approved' ? 'Approved' : ($n['status'] === 'returned' ? 'Returned' : 'Last reviewed') ?></strong> by <?= asg_h($n['reviewer_name'] ?: 'the school') ?> on <?= asg_h(date('j M Y', strtotime((string) $n['reviewed_at']))) ?>
          <?php if ($n['review_comment']): ?><div class="mt-1" style="white-space:pre-wrap"><?= asg_h($n['review_comment']) ?></div><?php endif; ?></div>
      <?php endif; ?>
    </div></div>
    <?php if ($canReview && in_array($n['status'], ['submitted', 'returned', 'approved'], true)): ?>
      <?= form_script('form-guard') ?>
      <form method="post" class="card shadow-sm mb-4 ln-noprint" id="lnReview" data-guard><?= $hid ?><input type="hidden" name="seen" value="<?= asg_h($seen) ?>">
        <div class="card-header"><strong>Review</strong></div>
        <div class="card-body">
          <label for="lnComment">Comment for the teacher <span class="text-muted small">(needed when returning)</span></label>
          <textarea class="form-control" id="lnComment" name="comment" rows="3"></textarea>
        </div>
        <div class="card-footer text-right">
          <?php $more = count(array_diff($left, [$id])); if ($n['status'] !== 'approved' && $more): ?><button class="btn btn-success is-first" name="ln_action" value="approve_next"><span class="fe fe-check mr-1"></span>Approve and next (<?= $more ?> more)</button><?php endif; ?>
          <?php if ($n['status'] !== 'approved'): ?><button class="btn btn-<?= $more ? 'outline-secondary' : 'success' ?>" name="ln_action" value="approve"><?= $more ? '' : '<span class="fe fe-check mr-1"></span>' ?>Approve</button><?php endif; ?>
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
            <?php require_once __DIR__ . '/teacher-pick.php'; echo teacher_options($pdo, array_diff_key($staff, array_flip(array_map('intval', $in)))); ?></select></div>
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
        require_once __DIR__ . '/scheme-form.php';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ln_action'] ?? '') === 'scheme_weeks') {
            scheme_answer($pdo, $v); // the page's own script
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ln_action'] ?? '') === 'scheme_library') {
            lib_scheme_post($pdo, $v);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($_POST['ln_action'] ?? '', ['scheme_save', 'scheme_copy'], true)) {
            return;
        }
        if ($_POST['ln_action'] === 'scheme_copy') {
            ln_scheme_copy_post($pdo, $v);
        }
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $term = (int) ($_POST['term'] ?? 0);
        $back = $v['self'] . '?subject_id=' . $subjectId . '&term=' . $term;
        try {
            if (!hash_equals(ln_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
                throw new RuntimeException('Your session expired. Please try again.');
            }
            $subject = ln_scheme_subject($pdo, $v, $subjectId, true);
            $seen = json_decode(is_string($_POST['seen'] ?? null) ? $_POST['seen'] : '', true); // the weeks as they were when the page was opened
            if (is_array($seen)) {
                $rows = [];
                for ($w = 1; $w <= LN_WEEKS; $w++) {
                    $new = [((array) ($_POST['topic'] ?? []))[$w] ?? '', ((array) ($_POST['details'] ?? []))[$w] ?? ''];
                    if (scheme_clean($new) !== scheme_clean($seen[$w] ?? null)) {
                        $rows[$w] = [$seen[$w] ?? null, $new];
                    }
                }
                $r = scheme_weeks_save($pdo, (int) $subject['class_id'], $subjectId, $term, $rows, (int) $v['id'], $v['kind']);
                scheme_log_saved($pdo, $v, $subject, $term, $r['log']);
                $no = array_map(static fn($w) => "Week $w was changed by somebody else meanwhile, so yours was not saved there.", array_keys($r['changed']));
                foreach ($r['wrong'] as $w => $why) {
                    $no[] = "Week $w: $why";
                }
                $n = count($r['saved']);
                ln_ui_flash(trim(($n ? "Saved $n week" . ($n === 1 ? '' : 's') . '. ' : ($no ? '' : 'Nothing was changed.')) . implode(' ', $no)), $no ? 'danger' : 'success');
            } else {
                $kept = ln_scheme_save($pdo, (int) $subject['class_id'], $subjectId, $term, (array) ($_POST['topic'] ?? []), (array) ($_POST['details'] ?? []), (int) $v['id'], $v['kind']);
                scheme_log($pdo, $v, 'Scheme of work saved', "{$subject['subject']} ({$subject['class']}), " . scheme_term_name($term) . ": $kept week(s)");
                ln_ui_flash('Scheme of work saved (' . $kept . ' week' . ($kept === 1 ? '' : 's') . ').');
            }
        } catch (PDOException $e) {
            error_log('scheme of work: ' . $e->getMessage());
            ln_ui_flash('Something went wrong. Please try again.', 'danger');
        } catch (RuntimeException $e) {
            ln_ui_flash($e->getMessage(), 'danger');
        }
        ln_ui_go($back);
    }

    /** Copy the scheme on screen into the ticked subjects (fill empty weeks, or replace). */
    function ln_scheme_copy_post(PDO $pdo, array $v): void
    {
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $term = (int) ($_POST['term'] ?? 0);
        $toTerm = (int) ($_POST['to_term'] ?? $term);
        $back = $v['self'] . '?subject_id=' . $subjectId . '&term=' . $term;
        try {
            if (!hash_equals(ln_ui_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
                throw new RuntimeException('Your session expired. Please try again.');
            }
            if ($term < 1 || $term > 3 || $toTerm < 1 || $toTerm > 3) {
                throw new RuntimeException('Choose a term.');
            }
            $from = ln_scheme_subject($pdo, $v, $subjectId, false);
            $targets = array_unique(array_map('intval', (array) ($_POST['targets'] ?? [])));
            if (!$targets) {
                throw new RuntimeException('Tick at least one class to copy to.');
            }
            $replace = ($_POST['mode'] ?? '') === 'replace';
            $done = [];
            $weeks = 0;
            foreach ($targets as $tid) {
                if ($tid === $subjectId && $toTerm === $term) {
                    continue;
                }
                $to = ln_scheme_subject($pdo, $v, $tid, true);
                $weeks += ln_scheme_copy($pdo, $from, $term, $to, $toTerm, $replace, (int) $v['id'], $v['kind']);
                $done[] = $to['subject'] . ' (' . $to['class'] . ')';
            }
            if (!$done) {
                throw new RuntimeException('Choose another class or term to copy to.');
            }
            scheme_log($pdo, $v, 'Scheme of work copied', "{$from['subject']} ({$from['class']}), " . scheme_term_name($term) . ' to ' . scheme_term_name($toTerm) . ' of ' . implode(', ', $done) . ($replace ? ', the whole term replaced' : ', only empty weeks'));
            ln_ui_flash('Copied to ' . implode(', ', $done) . ', term ' . $toTerm . ': ' . $weeks . ' week' . ($weeks === 1 ? '' : 's') . ' written' . ($replace ? '.' : '; weeks that already had a topic were kept.'));
        } catch (PDOException $e) {
            error_log('scheme copy: ' . $e->getMessage());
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
                if ($edit && $v['kind'] === 'staff' && !in_array($subjectId, array_map(fn($x) => (int) $x['id'], asg_subjects($pdo, (int) $v['id'], true)), true)) {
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
        $mine = $v['kind'] === 'staff' ? array_map(fn($x) => (int) $x['id'], asg_subjects($pdo, (int) $v['id'], true)) : null;
        [$session, $curTerm] = asg_current_term($pdo);
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        if (!isset($_GET['subject_id']) && $mine !== null && count($mine) === 1) {
            $subjectId = $mine[0]; // the only subject needs no choice; the box still offers the others to read
        }
        $term = (int) ($_GET['term'] ?? ($curTerm ?: 1));
        $term = $term >= 1 && $term <= 3 ? $term : 1;
        $subject = null;
        foreach ($all as $s) {
            if ((int) $s['id'] === $subjectId) {
                $subject = $s;
            }
        }
        $canEdit = $subject && ($mine === null || in_array($subjectId, $mine, true));
        try {
            $weeks = $subject ? ln_scheme($pdo, (int) $subject['class_id'], $subjectId, $term) : [];
        } catch (PDOException $e) { // a school that has not run the database update yet
            error_log('scheme of work: ' . $e->getMessage());
            return '<div class="container-fluid"><h2 class="page-title my-3">Scheme of work</h2><div class="alert alert-info">This is not switched on yet. Please ask the super admin to run Settings &gt; Database update.</div></div>';
        }
        $csrf = ln_ui_csrf();
        $broken = array_filter($weeks, fn($r) => ln_ui_broken((string) ($r['details'] ?? '')));
        require_once __DIR__ . '/scheme-form.php';
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12">
<style>@media print{.sidebar-left,.topnav,.ln-noprint,.alert{display:none!important}.main-content{margin:0!important;padding:0!important}.card{box-shadow:none!important;border:0!important}}</style>
    <div class="d-flex flex-wrap align-items-center my-3 ln-noprint"><div class="mr-auto"><h2 class="page-title mb-0">Scheme of work</h2>
      <p class="text-muted small mb-0">What is taught each week, per class, subject and term. Lesson notes take their topic from here. <a href="<?= asg_h($v['notes']) ?>">Lesson notes</a></p></div>
      <?php if ($subject && $weeks): ?><button type="button" class="btn btn-sm btn-outline-secondary mt-2 mt-md-0" onclick="window.print()"><span class="fe fe-printer mr-1"></span>Print</button><?php endif; ?></div>
    <?= ln_ui_flash() ?>
    <?php if ($subject): ?>
      <div class="d-none d-print-block">
        <h3 class="mb-1"><?= asg_h((string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '')) ?></h3>
        <h4 class="mb-3">Scheme of work: <?= asg_h($subject['subject'] . ' – ' . $subject['class'] . ', term ' . $term) ?><?= $session !== '' ? ' (' . asg_h($session) . ')' : '' ?></h4>
        <table class="table table-sm table-bordered"><thead><tr><th style="width:70px">Week</th><th>Topic</th><th>Details</th></tr></thead><tbody>
          <?php for ($w = 1; $w <= LN_WEEKS; $w++): $r = $weeks[$w] ?? null; ?><tr data-print-week="<?= $w ?>"><td>Week <?= $w ?></td><td><?= asg_h($r['topic'] ?? '–') ?></td><td style="white-space:pre-wrap"><?= asg_h(cur_clean((string) ($r['details'] ?? ''))) ?></td></tr><?php endfor; ?>
        </tbody></table>
      </div>
    <?php endif; ?>
    <div class="ln-noprint">
    <form method="get" class="form-row mb-3">
      <div class="col-md-6 mb-2"><select name="subject_id" class="custom-select" aria-label="Subject and class" onchange="if (!window.rindaGuard || rindaGuard.ok()) this.form.submit(); else this.form.reset()"><option value="">Choose a subject and class…</option>
        <?php if ($mine !== null): ?><optgroup label="My subjects"><?php foreach ($all as $s): if (!in_array((int) $s['id'], $mine, true)) continue; ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $subjectId ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?></optgroup><optgroup label="Other subjects (read only)"><?php endif; ?>
        <?php foreach ($all as $s): if ($mine !== null && in_array((int) $s['id'], $mine, true)) continue; ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $subjectId ? ' selected' : '' ?>><?= asg_h($s['subject'] . ' – ' . $s['class']) ?></option><?php endforeach; ?>
        <?php if ($mine !== null): ?></optgroup><?php endif; ?>
      </select></div>
      <div class="col-6 col-md-2 mb-2"><select name="term" class="custom-select" aria-label="Term" onchange="if (!window.rindaGuard || rindaGuard.ok()) this.form.submit(); else this.form.reset()"><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= $term === $t ? ' selected' : '' ?>><?= scheme_term_name($t) ?></option><?php endfor; ?></select></div>
      <noscript><div class="col-auto"><button class="btn btn-outline-primary">Show</button></div></noscript>
    </form>
    <?php if ($broken): ?><div class="alert alert-info">Some Arabic lines in this scheme came from the curriculum with damaged letters. They are not printed.<?= $canEdit ? ' Please replace them with your own words.' : '' ?></div><?php endif; ?>
    <?php if ($subject): ?>
      <?= $canEdit ? lib_scheme_html($pdo, $v, $subject, $term, $weeks) : '' ?>
      <div class="row">
        <div class="<?= $canEdit ? 'col-lg-8' : 'col-12' ?> mb-4">
          <?php if ($canEdit): ?><?= scheme_form_html($v, $subject, $term, $weeks, $term === (int) $curTerm ? ln_current_week($pdo, $session, $term) : 0) ?>
          <?php else: ?>
          <div class="card shadow-sm">
            <div class="card-header"><strong><?= asg_h($subject['subject'] . ' – ' . $subject['class'] . ', ' . scheme_term_name($term)) ?></strong> <span class="badge badge-secondary ml-2">Read only</span></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th style="width:70px">Week</th><th>Topic</th><th>Details</th></tr></thead>
              <tbody>
                <?php for ($w = 1; $w <= LN_WEEKS; $w++): $r = $weeks[$w] ?? null; ?>
                  <tr>
                    <td class="align-middle text-nowrap">Week <?= $w ?></td>
                    <td><?= asg_h($r['topic'] ?? '–') ?></td><td class="small" style="white-space:pre-wrap"><?= asg_h(cur_clean((string) ($r['details'] ?? ''))) ?></td>
                  </tr>
                <?php endfor; ?>
              </tbody>
            </table></div>
          </div>
          <?php endif; ?>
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
                <p class="small text-muted mb-2">Click a topic to put it in the next empty week. Nothing is saved until you press Save.</p>
                <div id="nerdcTopics" class="list-group list-group-flush small"></div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
      <?php
        $targets = array_values(array_filter($all, fn($s) => $mine === null || in_array((int) $s['id'], $mine, true)));
        $same = array_values(array_filter($targets, fn($s) => strcasecmp(trim($s['subject']), trim($subject['subject'])) === 0));
        $other = array_values(array_filter($targets, fn($s) => strcasecmp(trim($s['subject']), trim($subject['subject'])) !== 0));
      ?>
      <?php if ($weeks && $targets): ?>
        <form method="post" class="card shadow-sm mb-4" id="schemeCopy" onsubmit="if (!this.querySelector('input[name=&quot;targets[]&quot;]:checked')) { alert('Tick at least one class to copy to.'); return false; } return this.mode.value !== 'replace' || confirm('Replace the whole term in the ticked classes with this scheme?');">
          <input type="hidden" name="csrf_token" value="<?= asg_h($csrf) ?>"><input type="hidden" name="ln_action" value="scheme_copy">
          <input type="hidden" name="subject_id" value="<?= $subjectId ?>"><input type="hidden" name="term" value="<?= $term ?>">
          <div class="card-header"><strong>Copy this scheme</strong> <span class="small text-muted">to other classes taking <?= asg_h($subject['subject']) ?>, or to another term</span></div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-7 mb-2" style="max-height:220px;overflow:auto">
                <?php foreach ([[$same, ''], [$other, 'Other subjects']] as [$group, $title]): if (!$group) continue; ?>
                  <?php if ($title): ?><div class="small text-muted mt-2 mb-1"><?= asg_h($title) ?></div><?php endif; ?>
                  <?php foreach ($group as $s): ?>
                    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="cp<?= (int) $s['id'] ?>" name="targets[]" value="<?= (int) $s['id'] ?>">
                      <label class="custom-control-label small" for="cp<?= (int) $s['id'] ?>"><?= asg_h(trim($s['subject']) . ' – ' . trim($s['class'])) ?><?= (int) $s['id'] === $subjectId ? ' (this one, another term)' : '' ?></label></div>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </div>
              <div class="col-md-5 mb-2">
                <label class="small mb-1" for="cpTerm">Into term</label>
                <select class="custom-select custom-select-sm mb-2" id="cpTerm" name="to_term"><?php for ($t = 1; $t <= 3; $t++): ?><option value="<?= $t ?>"<?= $term === $t ? ' selected' : '' ?>><?= scheme_term_name($t) ?></option><?php endfor; ?></select>
                <div class="custom-control custom-radio"><input type="radio" class="custom-control-input" id="cpFill" name="mode" value="fill" checked><label class="custom-control-label small" for="cpFill">Only fill weeks that are empty there</label></div>
                <div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" id="cpReplace" name="mode" value="replace"><label class="custom-control-label small" for="cpReplace">Replace the whole term there</label></div>
                <button class="btn btn-sm btn-outline-primary"><span class="fe fe-copy mr-1"></span>Copy</button>
              </div>
            </div>
          </div>
        </form>
      <?php endif; ?>
    <?php elseif (!$all): ?>
      <div class="alert alert-info">There are no active subjects yet.</div>
    <?php endif; ?>
    </div>
  </div></div>
</div>
<?php if ($subject && $canEdit): ?>
<?= form_script('form-guard') ?>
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
    if ((data[sub.value] || []).some(function (t) { return t.left_out; })) {
      var note = document.createElement('p'); note.className = 'text-muted mb-2'; note.textContent = <?= json_encode(CUR_BROKEN_NOTE) ?>; list.appendChild(note);
    }
    (data[sub.value] || []).forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'list-group-item list-group-item-action px-2';
      b.textContent = t.topic || '(no title)';
      if (t.items && t.items.length) { var s = document.createElement('div'); s.className = 'text-muted'; s.textContent = t.items.join('; '); b.appendChild(s); }
      b.addEventListener('click', function () {
        if (schemePut(t.topic, (t.items || []).join('\n'))) b.classList.add('disabled');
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
