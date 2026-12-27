<?php
// Homework: assignments set for each child's class, with the teacher's marking.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
require_once __DIR__ . '/../csrf-check.php'; // csrf_post_too_large()
asg_ensure($pdo);
$page_title = 'Homework | ' . ($SCH['name'] ?? 'Rinda');
$h = 'asg_h';
$csrf = $_SESSION['csrf_token'];

/**
 * Homework may only be a picture, a PDF or an office/text document (what the
 * form offers). The shared upload check only refuses web scripts, so a parent
 * could hand in a program (.scr, .vbs, .jar ...) which the teacher then
 * downloaded under the assignment's name. Returns the message to show, or null.
 */
function hw_file_problem(?array $f): ?string
{
    if ($f && in_array($f['error'] ?? -1, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        // Bigger than this server takes for one file (php.ini): say so, with the limit.
        $raw = trim((string) ini_get('upload_max_filesize'));
        $unit = strtoupper(substr($raw, -1));
        $bytes = (float) $raw * ($unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1)));
        return 'That file is too large: this server accepts files up to '
            . ($bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB')
            . '. Please choose a smaller file. Nothing was handed in.';
    }
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
        return null; // asg_submit() reports a missing or failed upload
    }
    $msg = 'Please hand in a photo, a PDF, or a Word, Excel, PowerPoint or text file.';
    $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
    $images = ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'avif'];
    if (!in_array($ext, $images, true) && !in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'], true)) {
        return $msg;
    }
    $mime = (string) ((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '');
    if (in_array($ext, $images, true)) {
        $isPicture = strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml';
        // Some servers do not recognise iPhone HEIC photos.
        return ($isPicture || (in_array($ext, ['heic', 'heif', 'avif'], true) && $mime === 'application/octet-stream')) ? null : $msg;
    }
    if ($ext === 'pdf') {
        return $mime === 'application/pdf' ? null : $msg;
    }
    // Office and text files: never a program under a document's name.
    return preg_match('#^application/(x-dosexec|x-executable|x-sharedlib|x-mach-binary|x-msdownload)#', $mime) ? $msg : null;
}

// Hand in (or take back) a child's work.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['danger', 'Something went wrong. Please try again.'];
    $row = asg_get($pdo, (int) ($_POST['id'] ?? 0));
    $child = $row ? asg_parent_child($pdo, (int) $user_id, (int) ($_POST['student_id'] ?? 0), $row) : null;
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
                $hwProblem = hw_file_problem($_FILES['work'] ?? null);
                if ($hwProblem !== null) {
                    throw new RuntimeException($hwProblem);
                }
                asg_submit($pdo, $row, (int) $child['id'], (int) $user_id, $_FILES['work'] ?? null, (string) ($_POST['note'] ?? ''));
                $flash = ['success', '"' . $row['title'] . '" handed in for ' . $child['firstName'] . '. The teacher can see it now.'];
            }
        } catch (RuntimeException $e) {
            $flash = ['danger', $e->getMessage()];
        } catch (Throwable $e) {
            error_log('parent hand-in: ' . $e->getMessage());
        }
    }
    $_SESSION['hw_flash'] = $flash;
    header('Location: assignments.php?show=' . rawurlencode((string) ($_POST['show'] ?? 'open')) . '#hw-' . (int) ($_POST['id'] ?? 0) . '-' . (int) ($_POST['student_id'] ?? 0));
    exit;
}
$flash = $_SESSION['hw_flash'] ?? null;
unset($_SESSION['hw_flash']);
$kids = asg_parent_children($pdo, (int) $user_id);
$show = (string) ($_GET['show'] ?? 'open');
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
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
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
        <?php if (!$kids): ?>
          <div class="card shadow"><div class="card-body text-muted">No children with a class are linked to your account yet.</div></div>
        <?php endif; ?>
        <?php foreach ($kids as $k):
          $today = date('Y-m-d');
          $items = $show === 'all' ? $k['assignments'] : array_values(array_filter($k['assignments'], fn($a) => !$a['due_date'] || $a['due_date'] >= $today)); ?>
          <div class="card shadow mb-4">
            <div class="card-header"><strong><?= $h($k['firstName'] . ' ' . $k['lastName']) ?></strong> <span class="text-muted">· <?= $h($k['class']) ?></span></div>
            <div class="list-group list-group-flush">
              <?php foreach ($items as $a):
                [$dueText, $dueClass] = asg_due($a['due_date']); ?>
                <div class="list-group-item" id="hw-<?= (int) $a['id'] ?>-<?= (int) $k['id'] ?>">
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
                            <form method="post" class="d-inline ml-2" onsubmit="return confirm('Remove what you handed in?')"><?= $hid ?><button class="btn btn-link btn-sm p-0 text-danger" name="action" value="unsubmit">Remove</button></form>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php if (!$locked): ?>
                        <details class="mt-2">
                          <summary class="small text-primary" style="cursor:pointer"><?= $a['sub_id'] ? 'Replace the file' : 'Hand in online' ?></summary>
                          <form method="post" enctype="multipart/form-data" class="mt-2">
                            <?= $hid ?><input type="hidden" name="action" value="submit">
                            <div class="form-group mb-2"><label class="small mb-1" for="w<?= (int) $a['id'] ?>_<?= (int) $k['id'] ?>">Photo or file of <?= $h($k['firstName']) ?>'s work</label>
                              <input type="file" class="form-control-file" id="w<?= (int) $a['id'] ?>_<?= (int) $k['id'] ?>" name="work" required accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"></div>
                            <div class="form-group mb-2"><input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Note for the teacher (optional)" aria-label="Note for the teacher"></div>
                            <button class="btn btn-sm btn-primary"><span class="fe fe-upload mr-1"></span>Hand in</button>
                            <span class="small text-muted ml-2">Up to 20MB. You can change it until it is marked.</span>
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
</body>
</html>
