<?php
// Settings > Student photos: convert student photos that were saved as
// iPhone HEIC/HEIF (which Chrome, Edge and ID cards can't show) to JPG.
// Each photo is converted on the server when the host can decode HEIC;
// otherwise this page converts it in the browser and uploads the JPG.
// The original HEIC file is kept in uploads/student-profiles/heic-originals/.
declare(strict_types=1);

$pageTitle  = 'Student photos';
$activePage = 'photos';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only
require_once __DIR__ . '/../../includes/student-photo.php';
require_once __DIR__ . '/../csrf-check.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$photoDir = student_photo_dir();
$keepDir = $photoDir . '/heic-originals';

/** Students whose saved photo is HEIC/HEIF. */
function photos_heic_rows(PDO $pdo): array
{
    return $pdo->query("SELECT s.id, s.admission_no, s.firstName, s.lastName, s.photo, s.status, c.class
        FROM students s LEFT JOIN classes c ON c.id = s.class_id
        WHERE LOWER(s.photo) LIKE '%.heic' OR LOWER(s.photo) LIKE '%.heif'
        ORDER BY s.status DESC, c.class, s.firstName, s.lastName")->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $reply = function (array $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data);
        exit;
    };
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $limit = csrf_post_too_large(); // above the server's upload limit the form arrives empty
        if ($limit !== '') {
            $reply(['ok' => false, 'message' => 'That photo is too large: this server accepts at most ' . $limit . ' at a time.'], 413);
        }
        $reply(['ok' => false, 'message' => 'Your session expired. Please refresh the page.'], 419);
    }
    $id = (int) ($_POST['student_id'] ?? 0);
    $st = $pdo->prepare('SELECT photo FROM students WHERE id = ?');
    $st->execute([$id]);
    $photo = (string) ($st->fetchColumn() ?: '');
    if (!preg_match('/^[A-Za-z0-9_.-]+\.(heic|heif)$/i', $photo)) {
        $reply(['ok' => true, 'message' => 'Already converted.', 'filename' => $photo, 'skipped' => true]);
    }
    $path = $photoDir . '/' . $photo;
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'server') {
        if (!is_file($path)) {
            $reply(['ok' => false, 'missing' => true, 'message' => 'The photo file is missing on the server. Please upload a new photo for this student.']);
        }
        // A file named .heic that is really a JPG/PNG is simply re-saved under the right name.
        $r = student_photo_save($pdo, $id, ['error' => UPLOAD_ERR_OK, 'tmp_name' => $path, 'size' => (int) filesize($path)],
            ['from_disk' => true, 'keep_old_in' => $keepDir]);
        if (!$r['ok']) {
            // Most often: this server can't decode HEIC. The page then converts it in the browser.
            $reply(['ok' => false, 'browser' => true, 'message' => $r['message']]);
        }
    } elseif ($action === 'upload') {
        $r = student_photo_save($pdo, $id, $_FILES['file'] ?? null, ['keep_old_in' => $keepDir]);
        if (!$r['ok']) {
            $reply(['ok' => false, 'message' => $r['message']], $r['status']);
        }
    } else {
        $reply(['ok' => false, 'message' => 'Unknown action.'], 400);
    }

    // Keep the original HEIC even if its name wasn't "<id>.heic".
    if (is_file($path) && $photo !== $r['filename']) {
        if (is_dir($keepDir) || @mkdir($keepDir, 0755, true)) {
            @rename($path, $keepDir . '/' . $photo);
        }
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Photo converted to JPG', 'settings/photos.php',
        'student_id=' . $id . ' ' . $photo . ' -> ' . $r['filename'] . ' (' . $action . ')');
    $reply(['ok' => true, 'message' => 'Converted.', 'filename' => $r['filename']]);
}

$rows = photos_heic_rows($pdo);
foreach ($rows as &$r) {
    $r['exists'] = is_file($photoDir . '/' . $r['photo']);
}
unset($r);
$missing = count(array_filter($rows, fn($r) => !$r['exists']));
$kept = is_dir($keepDir) ? count(glob($keepDir . '/*.{heic,HEIC,heif,HEIF}', GLOB_BRACE) ?: []) : 0;

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Student photos</h2>
            <p class="text-muted mb-0">Convert student photos saved in iPhone HEIC format to JPG, so they show in every browser and on ID cards.</p>
          </div>
        </div>

        <div class="card shadow mb-4">
          <div class="card-body">
            <?php if (!$rows): ?>
              <div class="text-center py-4">
                <span class="fe fe-check-circle fe-32 text-success"></span>
                <h5 class="mt-3 mb-1">All student photos are JPG or PNG</h5>
                <p class="text-muted mb-0">Nothing to convert. New iPhone photos are converted automatically when they are uploaded.</p>
              </div>
            <?php else: ?>
              <div class="d-flex flex-wrap align-items-center mb-3">
                <div class="mr-auto mb-2">
                  <strong id="pendingCount"><?= count($rows) - $missing ?></strong> HEIC photo<?= (count($rows) - $missing) === 1 ? '' : 's' ?> to convert<?php if ($missing): ?>,
                  <span class="text-danger"><?= $missing ?> with the file missing</span><?php endif; ?>.
                </div>
                <button type="button" class="btn btn-primary mb-2" id="convertAll" <?= count($rows) === $missing ? 'disabled' : '' ?>>
                  <span class="fe fe-refresh-cw mr-2"></span>Convert all to JPG
                </button>
              </div>
              <div class="progress mb-3 d-none" id="convertProgress" style="height: 6px;">
                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
              </div>
              <div id="convertDone" class="alert d-none"></div>
              <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                  <thead><tr><th>Student</th><th>Admission no.</th><th>Class</th><th>File</th><th>Status</th></tr></thead>
                  <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr data-id="<?= (int) $r['id'] ?>" data-photo="<?= $h($r['photo']) ?>" data-exists="<?= $r['exists'] ? 1 : 0 ?>">
                      <td><?= $h(trim($r['firstName'] . ' ' . $r['lastName'])) ?><?= (int) $r['status'] !== 1 ? ' <span class="badge badge-light">inactive</span>' : '' ?></td>
                      <td><?= $h($r['admission_no']) ?></td>
                      <td><?= $h($r['class'] ?? '') ?></td>
                      <td><code><?= $h($r['photo']) ?></code></td>
                      <td class="st">
                        <?php if ($r['exists']): ?><span class="badge badge-warning">HEIC</span>
                        <?php else: ?><span class="badge badge-danger">File missing</span>
                          <div class="small text-muted">Upload a new photo on the student's page.</div><?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card shadow mb-4">
          <div class="card-body small">
            <h5 class="card-title">Good to know</h5>
            <ul class="pl-3 mb-0">
              <li>Each photo is saved as a JPG with the same student, and the student's record is updated. Nothing else changes.</li>
              <li>The original HEIC files are kept in <code>uploads/student-profiles/heic-originals/</code><?= $kept ? ' (' . $kept . ' there now)' : '' ?>. You can delete that folder once you are happy with the new photos.</li>
              <li>If this server can't read HEIC, your browser converts the photos instead. Keep this page open until it finishes.</li>
              <li>New photos are converted automatically when they are uploaded, so this is only needed once.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
$csrfJs = json_encode($csrf);
$extraScripts = <<<JS
<script>
window.PHOTO_CSRF = {$csrfJs};
</script>
<script>
(function () {
  var base = '../../includes/js/heic2any.min.js';
  var loading = null;
  function loadHeic2any() {
    if (window.heic2any) return Promise.resolve(window.heic2any);
    if (!loading) {
      loading = new Promise(function (res, rej) {
        var s = document.createElement('script'); s.src = base;
        s.onload = function () { window.heic2any ? res(window.heic2any) : rej(new Error('not loaded')); };
        s.onerror = function () { rej(new Error('could not load the converter')); };
        document.head.appendChild(s);
      });
    }
    return loading;
  }
  function post(fd) {
    fd.append('csrf_token', window.PHOTO_CSRF);
    return fetch('photos.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Server error (' + r.status + ')' }; }); });
  }
  function setStatus(tr, cls, text, note) {
    tr.querySelector('.st').innerHTML = '<span class="badge badge-' + cls + '"></span>' + (note ? '<div class="small text-muted"></div>' : '');
    tr.querySelector('.st .badge').textContent = text;
    if (note) tr.querySelector('.st div').textContent = note;
  }
  function viaBrowser(tr) {
    var id = tr.dataset.id, photo = tr.dataset.photo;
    return loadHeic2any().then(function (heic2any) {
      return fetch('../../uploads/student-profiles/' + encodeURIComponent(photo) + '?v=' + Date.now(), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('Could not open the photo file.'); return r.blob(); })
        .then(function (b) { return heic2any({ blob: b, toType: 'image/jpeg', quality: 0.9 }); })
        .then(function (out) {
          var fd = new FormData();
          fd.append('action', 'upload'); fd.append('student_id', id);
          fd.append('file', Array.isArray(out) ? out[0] : out, id + '.jpg');
          return post(fd);
        });
    });
  }
  function convertOne(tr) {
    setStatus(tr, 'info', 'Converting…');
    var fd = new FormData();
    fd.append('action', 'server'); fd.append('student_id', tr.dataset.id);
    return post(fd).then(function (r) {
      if (r.ok || r.missing || !r.browser) return r;
      return viaBrowser(tr);
    }).catch(function (e) { return { ok: false, message: e && e.message ? e.message : 'Conversion failed.' }; })
      .then(function (r) {
        if (r.ok) { setStatus(tr, 'success', 'Done', r.filename ? 'Now ' + r.filename : ''); tr.dataset.done = '1'; }
        else if (r.missing) setStatus(tr, 'danger', 'File missing', r.message);
        else setStatus(tr, 'danger', 'Failed', r.message || 'Conversion failed.');
        return !!r.ok;
      });
  }
  $(function () {
    $('#convertAll').on('click', function () {
      var btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span>Converting…');
      var rows = Array.prototype.slice.call(document.querySelectorAll('tr[data-id]'))
        .filter(function (tr) { return tr.dataset.exists === '1' && tr.dataset.done !== '1'; });
      var bar = $('#convertProgress').removeClass('d-none').find('.progress-bar');
      var done = 0, good = 0;
      rows.reduce(function (p, tr) {
        return p.then(function () { return convertOne(tr); }).then(function (ok) {
          done++; if (ok) good++;
          bar.css('width', Math.round(done * 100 / rows.length) + '%');
          $('#pendingCount').text(rows.length - good);
        });
      }, Promise.resolve()).then(function () {
        var bad = rows.length - good;
        $('#convertDone').removeClass('d-none').addClass(bad ? 'alert-warning' : 'alert-success')
          .text(good + ' photo' + (good === 1 ? '' : 's') + ' converted to JPG.' + (bad ? ' ' + bad + ' could not be converted; see the list below.' : ''));
        btn.html('<span class="fe fe-refresh-cw mr-2"></span>Convert all to JPG').prop('disabled', bad === 0);
      });
    });
  });
})();
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
