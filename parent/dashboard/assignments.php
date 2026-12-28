<?php
// Homework: assignments set for each child's class, with the teacher's marking.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
require_once __DIR__ . '/../csrf-check.php'; // csrf_post_too_large()
asg_ensure($pdo);
$page_title = 'Homework | ' . ($SCH['name'] ?? 'Rinda');
$h = 'asg_h';
$csrf = $_SESSION['csrf_token'];

// Hand in (or take back) a child's work.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['danger', 'Something went wrong. Please try again.'];
    // The address says which homework it is too: a file above the server's limit arrives as an empty form.
    $num = fn(string $post, string $get) => (int) (is_scalar($_POST[$post] ?? null) ? $_POST[$post] : (is_scalar($_GET[$get] ?? null) ? $_GET[$get] : 0));
    $hwId = $num('id', 'hw');
    $kidId = $num('student_id', 'child');
    $note = is_string($_POST['note'] ?? null) ? $_POST['note'] : '';
    $row = asg_get($pdo, $hwId);
    $child = $row ? asg_parent_child($pdo, (int) $user_id, $kidId, $row) : null;
    $hwTooLarge = csrf_post_too_large(); // an upload above the server's limit arrives as an empty form
    if ($hwTooLarge !== '') {
        $flash = ['danger', 'That file is too large: this server accepts at most ' . $hwTooLarge . ' at a time. Please choose a smaller file. Nothing was handed in.'];
    } elseif (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['danger', 'Your session expired. Please try again.'];
    } elseif (!$row || !$child) {
        $flash = ['danger', 'That homework is not available.'];
    } else {
        try {
            if (($_POST['action'] ?? '') === 'unsubmit') {
                asg_unsubmit($pdo, $row, (int) $child['id']);
                $flash = ['success', 'Removed what you handed in for ' . $child['firstName'] . '.'];
            } else {
                $hwProblem = asg_file_problem($_FILES['work'] ?? null);
                if ($hwProblem !== null) {
                    throw new RuntimeException($hwProblem);
                }
                asg_submit($pdo, $row, (int) $child['id'], (int) $user_id, $_FILES['work'] ?? null, $note);
                $flash = ['success', '"' . $row['title'] . '" handed in for ' . $child['firstName'] . '. The teacher can see it now.'];
            }
        } catch (RuntimeException $e) {
            $flash = ['danger', $e->getMessage()];
        } catch (Throwable $e) {
            error_log('parent hand-in: ' . $e->getMessage());
        }
    }
    // Shown beside that homework, with the form still open when it was not handed in.
    $_SESSION['hw_flash'] = $flash + ['at' => $hwId . '-' . $kidId, 'note' => $flash[0] === 'danger' && ($_POST['action'] ?? '') === 'submit' ? mb_substr($note, 0, 500) : ''];
    header('Location: assignments.php?show=' . (($_POST['show'] ?? $_GET['show'] ?? 'open') === 'all' ? 'all' : 'open') . '#hw-' . $hwId . '-' . $kidId);
    exit;
}
$flash = $_SESSION['hw_flash'] ?? null;
unset($_SESSION['hw_flash']);
$kids = asg_parent_children($pdo, (int) $user_id);
$show = (string) ($_GET['show'] ?? 'open');
$listed = fn(array $k): array => $show === 'all' ? $k['assignments'] : array_values(array_filter($k['assignments'], fn($a) => !$a['due_date'] || $a['due_date'] >= date('Y-m-d')));
if ($flash) { // at the top only when that homework is not in the list
    foreach ($kids as $k) {
        foreach ($listed($k) as $a) {
            $flash['here'] = !empty($flash['here']) || $flash['at'] === (int) $a['id'] . '-' . (int) $k['id'];
        }
    }
}
$most = upload_words(upload_most(ASG_MAX_BYTES));
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-0">Homework</h2>
            <p class="text-muted mb-0">Assignments your children's teachers have set, and how they were marked.</p>
          </div>
          <div class="col-auto mt-2 mt-md-0">
            <div class="btn-group btn-group-sm">
              <a class="btn btn-<?= $show === 'open' ? 'primary' : 'outline-primary' ?>" href="?show=open">Still due</a>
              <a class="btn btn-<?= $show === 'all' ? 'primary' : 'outline-primary' ?>" href="?show=all">All</a>
            </div>
          </div>
        </div>
        <?php if ($flash && empty($flash['here'])): ?><div class="alert alert-<?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
        <?php if (!$kids): ?>
          <div class="card shadow"><div class="card-body text-muted">No children with a class are linked to your account yet.</div></div>
        <?php endif; ?>
        <?php foreach ($kids as $k):
          $seen = $seen ?? [];
          $items = $listed($k); ?>
          <div class="card shadow mb-4">
            <div class="card-header"><strong><?= $h($k['firstName'] . ' ' . $k['lastName']) ?></strong> <span class="text-muted">· <?= $h($k['class']) ?></span></div>
            <div class="list-group list-group-flush">
              <?php foreach ($items as $a):
                [$dueText, $dueClass] = asg_due($a['due_date']);
                $said = $flash && $flash['at'] === (int) $a['id'] . '-' . (int) $k['id'] ? $flash : null;
                $to = 'assignments.php?hw=' . (int) $a['id'] . '&amp;child=' . (int) $k['id'] . '&amp;show=' . ($show === 'all' ? 'all' : 'open');
                if (!isset($seen[$a['id']])): $seen[$a['id']] = true; // a notice opens #hw-12, whichever child has it ?><span id="hw-<?= (int) $a['id'] ?>"></span><?php endif; ?>
                <div class="list-group-item" id="hw-<?= (int) $a['id'] ?>-<?= (int) $k['id'] ?>">
                  <?php if ($said): ?><div class="alert alert-<?= $h($said[0]) ?>" role="status"><?= $h($said[1]) ?></div><?php endif; ?>
                  <div class="d-flex flex-wrap align-items-start">
                    <span class="fe fe-clipboard fe-24 text-muted mr-3 mt-1"></span>
                    <div class="mr-auto" style="min-width:0;flex:1 1 260px">
                      <strong><?= $h($a['title']) ?></strong>
                      <div class="small text-muted"><?= $h($a['subject']) ?><?= $a['teacher'] ? ' · ' . $h($a['teacher']) : '' ?> · out of <?= (int) $a['max_score'] ?></div>
                      <div class="small mt-1" style="white-space:pre-wrap"><?= $h($a['description']) ?></div>
                      <?php if ($a['my_status'] !== null || $a['my_score'] !== null || $a['my_comment']): ?>
                        <div class="small mt-2 p-2 bg-light rounded">
                          <?= $a['my_status'] ? '<span class="mr-2">' . $h(ASG_STATUSES[$a['my_status']] ?? '') . '</span>' : '' ?>
                          <?= $a['my_score'] !== null ? '<strong>Score: ' . $fmt($a['my_score']) . ' / ' . (int) $a['max_score'] . '</strong>' : '' ?>
                          <?= $a['my_comment'] ? '<div class="text-muted mt-1">Teacher: ' . $h($a['my_comment']) . '</div>' : '' ?>
                        </div>
                      <?php endif; ?>
                      <?php $locked = $a['my_score'] !== null; $hid = '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="id" value="' . (int) $a['id'] . '"><input type="hidden" name="student_id" value="' . (int) $k['id'] . '"><input type="hidden" name="show" value="' . $h($show) . '">'; ?>
                      <?php if ($a['sub_id']): ?>
                        <div class="small mt-2 p-2 border rounded">
                          <span class="fe fe-check-circle text-success mr-1"></span>Handed in <?= $h(date('j M Y, H:i', strtotime((string) $a['sub_at']))) ?>:
                          <a href="assignment-file.php?id=<?= (int) $a['id'] ?>&amp;student=<?= (int) $k['id'] ?>" target="_blank" rel="noopener"><?= $h($a['sub_name'] ?: 'your file') ?></a>
                          <?= $a['sub_note'] ? '<div class="text-muted mt-1">Your note: ' . $h($a['sub_note']) . '</div>' : '' ?>
                          <?php if (!$locked): ?>
                            <form method="post" action="<?= $to ?>" class="d-inline ml-2" onsubmit="return confirm('<?= $a['sub_name'] === 'Typed answer.txt' ? 'Remove this typed answer? It will be deleted and cannot be brought back.' : 'Remove what you handed in?' ?>')"><?= $hid ?><button class="btn btn-link btn-sm p-0 text-danger" name="action" value="unsubmit">Remove</button></form>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php if (!$locked): ?>
                        <details class="mt-2"<?= $said && $said[0] === 'danger' ? ' open' : '' ?>>
                          <summary class="small text-primary" style="cursor:pointer"><?= $a['sub_id'] ? 'Replace the file' : 'Hand in online' ?></summary>
                          <form method="post" action="<?= $to ?>" enctype="multipart/form-data" class="mt-2">
                            <?= $hid ?><input type="hidden" name="action" value="submit">
                            <div class="form-group mb-2"><label class="small mb-1" for="w<?= (int) $a['id'] ?>_<?= (int) $k['id'] ?>">Photo or file of <?= $h($k['firstName']) ?>'s work</label>
                              <input type="file" class="form-control-file" id="w<?= (int) $a['id'] ?>_<?= (int) $k['id'] ?>" name="work"<?= upload_attrs(ASG_MAX_BYTES) ?> required accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"></div>
                            <div class="form-group mb-2"><input class="form-control form-control-sm" name="note" maxlength="500" value="<?= $h($said['note'] ?? '') ?>" placeholder="Note for the teacher (optional)" aria-label="Note for the teacher"></div>
                            <button class="btn btn-sm btn-primary"><span class="fe fe-upload mr-1"></span>Hand in</button>
                            <span class="small text-muted ml-2">One file, up to <?= $most ?>. Big photos are made smaller by themselves. You can change it until it is marked.</span>
                          </form>
                        </details>
                      <?php endif; ?>
                    </div>
                    <div class="text-nowrap mt-2 mt-md-0 text-right">
                      <span class="badge badge-<?= $dueClass ?>"><?= $h($dueText) ?></span>
                      <?php if ($a['file_path']): ?>
                        <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="assignment-file.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener"><span class="fe fe-paperclip mr-1"></span>Attachment</a></div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if (!$items): ?><div class="list-group-item text-muted"><?= $show === 'all' ? 'No homework has been set for ' . $h($k['class']) . ' yet.' : 'Nothing due right now.' ?></div><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
  <?= form_script('file-check') ?>
</body>
</html>
