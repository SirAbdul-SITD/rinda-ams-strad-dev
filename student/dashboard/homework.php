<?php
// Homework: what is still to hand in, what was handed in, and what the teacher marked. A student hands in a photo, a file or a typed answer.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/daily-lib.php';
asg_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $id = (int) ($text('id') ?: (is_scalar($_GET['hw'] ?? null) ? $_GET['hw'] : 0)); // a file above the server's limit arrives as an empty form
    $typed = $text('how') === 'type' ? $text('answer') : '';
    $kind = 'danger';
    $say = 'Something went wrong. Please try again.';
    $limit = csrf_post_too_large();
    $row = daily_homework($pdo, $student, $id);
    // What was written stays in the form until it is handed in: also after an error, and when work is taken back.
    $keep = static function (array $new) use ($id): void {
        $_SESSION['hw_draft'][$id] = $new + ($_SESSION['hw_draft'][$id] ?? []);
    };
    if ($limit !== '') {
        $say = 'That file is too large: this server accepts at most ' . $limit . '. Please choose a smaller file. Nothing was handed in.';
    } elseif (!csrf_ok()) {
        $say = 'Your session expired. Please try again.';
    } elseif (!$row) {
        $say = 'That homework is not available.';
    } else {
        try {
            if ($text('action') === 'take-back') {
                $old = asg_submission($pdo, $id, $user_id);
                $oldText = $old ? asg_typed_text($old) : null; // read first: the file goes
                asg_unsubmit($pdo, $row, $user_id);
                if ($old) {
                    $keep(['how' => $oldText !== null ? 'type' : 'file', 'note' => (string) $old['note']] + ($oldText !== null ? ['answer' => $oldText] : []));
                }
                $say = 'You took your work back. ' . ($oldText !== null ? 'Your answer is still in the box below. ' : '') . 'Hand it in again before ' . ($row['due_date'] ? date('l j F', strtotime($row['due_date'])) . ' ends.' : 'your teacher marks it.');
                if ($row['due_date'] && $row['due_date'] < date('Y-m-d')) {
                    $say = 'You took your work back. ' . ($oldText !== null ? 'Your answer is still in the box below. ' : '') . 'The due date has passed, so hand it in again soon.';
                }
            } else {
                if ($text('how') === 'type' && trim($typed) === '') {
                    throw new RuntimeException('Type your answer first.');
                }
                if (($problem = asg_file_problem($_FILES['work'] ?? null)) !== null) {
                    throw new RuntimeException($problem);
                }
                asg_submit($pdo, $row, $user_id, null, $_FILES['work'] ?? null, $text('note'), $typed);
                unset($_SESSION['hw_draft'][$id]);
                $say = 'Handed in. Your teacher can see it now.';
            }
            $kind = 'success';
        } catch (PDOException $e) {
            error_log('student hand-in: ' . $e->getMessage());
        } catch (RuntimeException $e) {
            $say = $e->getMessage();
        } catch (Throwable $e) {
            error_log('student hand-in: ' . $e->getMessage());
        }
    }
    if ($row) { // shown at that homework
        if ($kind === 'danger' && $limit === '' && $text('action') !== 'take-back') {
            $keep($text('how') === 'type' ? ['how' => 'type', 'answer' => mb_substr($typed, 0, ASG_TYPED_MAX * 2)] : ['how' => 'file', 'note' => mb_substr($text('note'), 0, 500)]);
        }
        $_SESSION['hw_said'] = [$id, $say, $kind];
    } else {
        student_flash($say, $kind);
    }
    header('Location: homework.php' . ($row ? '#hw' . $id : ''));
    exit;
}

$said = $_SESSION['hw_said'] ?? null;
unset($_SESSION['hw_said']);
$groups = ['todo' => [], 'handed' => [], 'marked' => []];
foreach (asg_for_student($pdo, $student) as $a) {
    $groups[$a['my_score'] !== null ? 'marked' : ($a['sub_id'] || in_array($a['my_status'], ['done', 'late', 'excused'], true) ? 'handed' : 'todo')][] = $a;
}
$fmt = static fn($n): string => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$noFiles = demo_active(); // the demo refuses uploads: offer typing first
$limit = upload_words(upload_most(ASG_MAX_BYTES));

/** One homework: the line to tap, and under it the instructions, the mark and the form to hand in. */
$item = static function (array $a, string $group) use ($pdo, $user_id, $said, $fmt, $noFiles, $limit): string {
    $id = (int) $a['id'];
    $late = $a['due_date'] && $a['due_date'] < date('Y-m-d');
    [$due, $tone] = asg_due($a['due_date']);
    if ($group === 'marked') {
        [$due, $tone] = [$fmt($a['my_score']) . ' / ' . (int) $a['max_score'], 'success'];
    } elseif ($group === 'handed') {
        [$due, $tone] = [ASG_STATUSES[$a['my_status'] ?: 'done'], $a['my_status'] === 'late' ? 'warning' : 'success'];
    } elseif ($late) {
        $tone = 'danger';
    }
    $mine = $said && $said[0] === $id ? $said : null;
    $sub = $a['sub_id'] ? asg_submission($pdo, $id, $user_id) : null;
    $typed = $sub ? asg_typed_text($sub) : null;
    $byMe = $sub && !$sub['parent_id'];
    $kept = $_SESSION['hw_draft'][$id] ?? [];
    $draft = (string) ($kept['answer'] ?? $typed);
    $type = isset($kept['how']) ? $kept['how'] === 'type' : $draft !== '' || $noFiles;
    $hidden = '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token']) . '"><input type="hidden" name="id" value="' . $id . '">';
    ob_start(); ?>
<details class="fold hw" id="hw<?= $id ?>"<?= $mine ? ' open' : '' ?>>
  <summary><span class="row-main"><strong><?= sp_h($a['title']) ?></strong><small><?= sp_h(trim((string) $a['subject'])) ?></small></span><span class="badge badge-<?= $tone ?>"><?= sp_h($due) ?></span></summary>
  <?php if ($mine): ?><div class="alert alert-<?= sp_h($mine[2]) ?>" role="status"><?= sp_h($mine[1]) ?></div><?php endif; ?>
  <p class="text-muted small mb-2"><?= sp_h(implode(' · ', array_filter([trim((string) $a['teacher']), $a['due_date'] ? 'Due ' . date('l j F', strtotime($a['due_date'])) : 'No due date', 'Marked out of ' . (int) $a['max_score']]))) ?></p>
  <div class="hw-text"><?= sp_h($a['description']) ?></div>
  <?php if ($a['file_path']): ?>
    <p class="mt-3 mb-0"><a class="btn btn-secondary hw-file" href="homework-file.php?id=<?= $id ?>" target="_blank" rel="noopener"><i class="fe fe-paperclip" aria-hidden="true"></i> <span><?= sp_h($a['attachment_name'] ?: 'Open the attachment') ?></span></a></p>
  <?php endif; ?>
  <?php if ($a['my_score'] !== null || (string) $a['my_comment'] !== '' || $a['my_status'] === 'missing'): ?>
    <div class="hw-box">
      <?php if ($a['my_score'] !== null): ?><div>Your score: <strong><?= $fmt($a['my_score']) ?> out of <?= (int) $a['max_score'] ?></strong></div><?php endif; ?>
      <?php if ($a['my_score'] === null && $a['my_status'] === 'missing'): ?><div>Your teacher marked this as not handed in.</div><?php endif; ?>
      <?php if ((string) $a['my_comment'] !== ''): ?><div class="hw-text">Your teacher wrote: <?= sp_h($a['my_comment']) ?></div><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($sub): ?>
    <div class="hw-box">
      <div><i class="fe fe-check-circle" aria-hidden="true"></i> <?= $byMe ? 'You handed this in' : 'Your parent handed this in' ?> on <?= sp_h(date('D j M, g:ia', strtotime((string) $sub['submitted_at']))) ?></div>
      <?php if ($typed !== null): ?><div class="hw-text hw-typed"><?= sp_h($typed) ?></div>
      <?php else: ?><a class="hw-open" href="homework-file.php?id=<?= $id ?>&amp;mine=1" target="_blank" rel="noopener"><?= sp_h($sub['file_name'] ?: 'Open the file') ?></a><?php endif; ?>
      <?php if ((string) $sub['note'] !== ''): ?><div class="text-muted hw-text">Note: <?= sp_h($sub['note']) ?></div><?php endif; ?>
      <?php if ($group !== 'marked'): ?>
        <form method="post" action="homework.php?hw=<?= $id ?>" autocomplete="off" class="mt-2" onsubmit="return confirm('<?= $typed !== null ? 'Take this work back? Your teacher will no longer see it. Your answer stays in the box until you sign out, so change it and hand it in again now.' : 'Take this file back? Your teacher will no longer see it, and it is removed from here. You will need to choose it again.' ?>')"><?= $hidden ?><button class="btn btn-secondary" name="action" value="take-back">Take back</button></form>
      <?php endif; ?>
    </div>
  <?php elseif ($group === 'handed'): ?>
    <p class="text-muted mt-3 mb-0"><?= $a['my_status'] === 'excused' ? 'Your teacher excused you from this homework.' : 'Your teacher has your work.' ?></p>
  <?php endif; ?>
  <?php if ($group !== 'marked' && $a['my_status'] !== 'excused'): ?>
    <?php if ($group === 'todo' && $late): ?><p class="mt-3 mb-0">The due date has passed. You can still hand it in, and your teacher will see that it is late.</p><?php endif; ?>
    <?php if ($group === 'handed'): ?><details class="fold mt-3"<?= $kept || ($mine && $mine[2] === 'danger') ? ' open' : '' ?>><summary><?= $sub ? 'Change what you handed in' : 'Hand in online too' ?></summary><?php endif; ?>
    <form method="post" action="homework.php?hw=<?= $id ?>" enctype="multipart/form-data" autocomplete="off" class="hw-form" data-guard="links">
      <?= $hidden ?>
      <div class="hw-how" role="radiogroup" aria-label="How do you want to hand in?">
        <label><input type="radio" name="how" value="file"<?= $type ? '' : ' checked' ?>><span><i class="fe fe-camera" aria-hidden="true"></i> Photo or file</span></label>
        <label><input type="radio" name="how" value="type"<?= $type ? ' checked' : '' ?>><span><i class="fe fe-type" aria-hidden="true"></i> Type answer</span></label>
      </div>
      <div data-how="file">
        <?php if ($noFiles): ?><p class="text-muted">Files cannot be uploaded in the demo. Type an answer to try it.</p><?php endif; ?>
        <div class="hw-pick">
          <label class="btn btn-secondary hw-camera" hidden><i class="fe fe-camera" aria-hidden="true"></i> Take a photo<input type="file" class="sr-only" accept="image/*" capture="environment"></label>
          <label class="btn btn-secondary"><i class="fe fe-upload" aria-hidden="true"></i> Choose a file<input type="file" class="sr-only" name="work" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"></label>
        </div>
        <p class="hw-chosen" aria-live="polite"<?= upload_attrs(ASG_MAX_BYTES) ?>>No file chosen. One photo, PDF or document, up to <?= sp_h($limit) ?>.</p>
        <div class="form-group"><label for="note<?= $id ?>">Note for your teacher <span class="text-muted">(optional)</span></label><input class="form-control" id="note<?= $id ?>" name="note" maxlength="500" value="<?= sp_h($kept['note'] ?? '') ?>"></div>
      </div>
      <div class="form-group" data-how="type"><label for="answer<?= $id ?>">Your answer</label>
        <textarea class="form-control" id="answer<?= $id ?>" name="answer" rows="8" maxlength="<?= ASG_TYPED_MAX ?>"><?= "\n" . sp_h($draft) ?></textarea></div>
      <button class="btn btn-primary" name="action" value="hand-in"><i class="fe fe-check" aria-hidden="true"></i> Hand in</button>
      <p class="text-muted small mt-2 mb-0">You can change it until your teacher marks it.</p>
    </form>
    <?php if ($group === 'handed'): ?></details><?php endif; ?>
  <?php endif; ?>
</details>
<?php
    return (string) ob_get_clean();
};

$pageTitle = 'Homework';
$extraHead = <<<'CSS'
<style>
  .hw-list>.hw:first-child{border-top:0}
  .hw>summary{min-height:60px}.hw>summary .badge{flex:none}
  .hw-text{white-space:pre-wrap;overflow-wrap:anywhere;max-width:70ch}
  .hw-box{margin-top:1rem;padding:.75rem 1rem;border-radius:var(--r-md);background:var(--surface-2)}
  .hw-box .fe-check-circle{color:var(--ok-text)}
  .hw-typed{margin-top:.5rem;max-height:24rem;overflow:auto}
  .hw-open{display:inline-flex;align-items:center;min-height:44px;overflow-wrap:anywhere}
  .hw-file{max-width:100%}.hw-file span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .hw-form{margin-top:1rem;max-width:560px}
  .hw-how{display:grid;grid-template-columns:1fr 1fr;gap:.25rem;margin-bottom:1rem;padding:.25rem;border-radius:var(--r-md);background:var(--surface-2)}
  .hw-how label{position:relative;margin:0;cursor:pointer}.hw-how input{position:absolute;opacity:0}
  .hw-how span{display:flex;align-items:center;justify-content:center;gap:.5rem;min-height:44px;padding:0 .5rem;border-radius:6px;color:var(--text-2);font-weight:500}
  .hw-how input:checked+span{background:var(--surface);color:var(--accent-text);box-shadow:var(--shadow-1),0 0 0 1px var(--border)}
  .hw-how input:focus-visible+span,.hw-pick label:focus-within{outline:2px solid var(--accent);outline-offset:2px}
  .hw-pick{display:flex;flex-wrap:wrap;gap:.5rem}.hw-pick label{position:relative;margin:0;min-height:44px;display:inline-flex;align-items:center;gap:.5rem}
  .hw-pick label[hidden]{display:none}
  .hw-chosen{margin:.75rem 0 1rem;color:var(--text-2);overflow-wrap:anywhere}.hw-chosen img{display:block;max-width:160px;max-height:160px;margin-top:.5rem;border-radius:var(--r-md)}
</style>
CSS;
$extraScripts = form_script('form-guard') . form_script('file-check', false) . <<<'JS'
<script>
(function () {
  function show() { // a link to one homework opens it
    var d = /^#hw\d+$/.test(location.hash) && document.getElementById(location.hash.slice(1));
    if (d) { d.open = true; d.scrollIntoView(); }
  }
  window.addEventListener('hashchange', show);
  show();

  document.querySelectorAll('.hw-form').forEach(function (form) {
    var files = form.querySelectorAll('input[type=file]'), answer = form.querySelector('textarea'), said = form.querySelector('.hw-chosen'),
      none = said.textContent, button = form.querySelector('button'), busy = 0;
    if (window.matchMedia('(pointer:coarse)').matches) { form.querySelector('.hw-camera').hidden = false; }
    function mode() {
      var how = form.querySelector('[name=how]:checked').value;
      form.querySelectorAll('[data-how]').forEach(function (p) {
        p.hidden = p.getAttribute('data-how') !== how;
        p.querySelectorAll('input,textarea').forEach(function (i) { i.disabled = p.hidden; });
      });
      answer.required = how === 'type';
      button.disabled = how === 'file' && busy > 0;
    }
    form.querySelectorAll('[name=how]').forEach(function (r) { r.addEventListener('change', mode); });
    window.addEventListener('pageshow', mode);
    mode();
    files.forEach(function (input) {
      input.addEventListener('change', function () {
        var file = input.files[0];
        files.forEach(function (o) { if (o !== input) { o.value = ''; o.removeAttribute('name'); } }); // only the last choice is sent
        input.name = 'work';
        said.textContent = none;
        if (!file) { return; }
        said.textContent = 'Getting it ready…';
        busy++; mode();
        rindaFile.shrink(file, +said.dataset.max).then(function (f) {
          busy--; mode();
          if (input.files[0] !== file) { return; } // another one was chosen meanwhile
          if (f !== file && !rindaFile.put(input, f)) { f = file; }
          var why = rindaFile.problem(f, +said.dataset.max, said.dataset.most);
          said.classList.toggle('text-danger', !!why);
          if (why) { said.textContent = why; input.value = ''; return; } // refused here, before minutes of sending
          said.textContent = f.name + ' (' + rindaFile.words(f.size) + ')';
          if (/^image\/(jpeg|png|webp|gif)$/.test(f.type)) {
            var i = new Image(); i.alt = 'The photo you chose'; i.src = URL.createObjectURL(f); said.appendChild(i);
          }
        });
      });
    });
    form.addEventListener('submit', function (e) {
      if (form.querySelector('[name=how]:checked').value === 'file' && !form.querySelector('[name=work]').value) {
        e.preventDefault(); e.stopImmediatePropagation();
        said.textContent = 'Take a photo or choose a file first.'; said.classList.add('text-danger'); said.setAttribute('role', 'alert');
      }
    });
  });
})();
</script>
JS;
require __DIR__ . '/../includes/page-top.php';
$n = count($groups['todo']);
?>
<div class="phead"><div><h1 class="page-title">Homework</h1><p><?= $n ? $n . ' to hand in.' : 'Nothing to hand in at the moment.' ?></p></div></div>
<?php
$show = ['todo' => ['To hand in', 'Nothing to hand in', 'New homework shows here as soon as a teacher sets it.', 'check-circle'],
    'handed' => ['Handed in', 'Nothing waiting to be marked', 'Work you hand in stays here until your teacher marks it.', 'upload'],
    'marked' => ['Marked', 'No marked homework yet', 'Your score and what your teacher wrote show here.', 'award']];
foreach ($show as $group => [$title, $none, $noneText, $icon]): ?>
  <section class="block">
    <header class="block-head"><h2><?= $title ?></h2><?php if ($groups[$group]): ?><span class="text-muted"><?= count($groups[$group]) ?></span><?php endif; ?></header>
    <?php if ($groups[$group]): ?><div class="block-body hw-list"><?php foreach ($groups[$group] as $a) {
        echo $item($a, $group);
    } ?></div>
    <?php else: ?><?= ui_empty($none, $noneText, $icon) ?><?php endif; ?>
  </section>
<?php endforeach;
require __DIR__ . '/../includes/page-bottom.php';
