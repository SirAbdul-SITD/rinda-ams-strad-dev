<?php
/**
 * Staff photo block and Documents card, shared by the super-admin HR staff page and
 * the admin portal staff page. $manage = may upload/replace/delete; otherwise read-only.
 * Forms post to staff-files.php in the same folder as the page.
 */
require_once __DIR__ . '/staff-files.php';

function staff_photo_block(array $staff, bool $manage): string
{
    $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $hasPhoto = !empty($staff['profile_image']) && is_file(staff_files_root() . '/staff-profiles/' . basename((string) $staff['profile_image']));
    ob_start(); ?>
<div id="photo">
  <img src="<?= $h(staff_photo_src($staff)) ?>" alt="Photo of <?= $h($staff['first_name']) ?>" class="rounded-circle mb-2" style="width:96px;height:96px;object-fit:cover">
  <?php if ($manage): ?>
  <form method="post" action="staff-files.php" enctype="multipart/form-data" class="mb-3">
    <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
    <input type="hidden" name="action" value="photo">
    <label class="btn btn-sm btn-outline-primary mb-0">
      <span class="fe fe-camera mr-1"></span><?= $hasPhoto ? 'Change photo' : 'Upload photo' ?>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" onchange="if (this.files.length) this.form.submit()">
    </label>
    <?php if ($hasPhoto): ?>
      <button type="submit" name="action" value="photo_remove" class="btn btn-sm btn-link text-danger" onclick="return confirm('Remove this photo?')">Remove</button>
    <?php endif; ?>
  </form>
  <?php else: ?><div class="mb-3"></div><?php endif; ?>
</div>
<?php return (string) ob_get_clean();
}

function staff_docs_card(PDO $pdo, array $staff, bool $manage): string
{
    $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $docs = staff_docs_list($pdo, (int) $staff['id']);
    ob_start(); ?>
<div class="card shadow mb-4" id="documents">
  <div class="card-header d-flex align-items-center">
    <strong>Documents</strong>
    <span class="badge badge-light ml-2"><?= count($docs) ?></span>
  </div>
  <div class="card-body">
    <?php if ($docs): ?>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-3">
          <thead><tr><th>Document</th><th class="d-none d-xl-table-cell">File</th><th class="text-nowrap">Added</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($docs as $d): $canView = in_array($d['mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true); ?>
              <tr>
                <td style="overflow-wrap:anywhere;min-width:7rem"><span class="fe fe-file-text text-muted mr-1"></span><?= $h($d['title']) ?><div class="small text-muted d-xl-none"><?= $h(staff_doc_size((int) $d['size'])) ?></div></td>
                <td class="d-none d-xl-table-cell small text-muted" style="overflow-wrap:anywhere;min-width:6rem"><?= $h($d['original_name']) ?> &middot; <?= $h(staff_doc_size((int) $d['size'])) ?></td>
                <td class="small text-nowrap"><?= $h(date('j M Y', strtotime((string) $d['created_at']))) ?></td>
                <td class="text-right" style="min-width:4.5rem">
                  <?php if ($canView): ?><a class="btn btn-sm btn-link px-1" href="staff-files.php?doc=<?= (int) $d['id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a><?php endif; ?>
                  <a class="btn btn-sm btn-link px-1" href="staff-files.php?doc=<?= (int) $d['id'] ?>">Download</a>
                  <?php if ($manage): ?>
                  <form method="post" action="staff-files.php" class="d-inline" onsubmit="return confirm('Delete <?= $h(addslashes((string) $d['title'])) ?>? This cannot be undone.')">
                    <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
                    <input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" name="action" value="doc_delete" class="btn btn-sm btn-link text-danger px-1">Delete</button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted"><?= $manage ? 'No documents yet. Add the CV, application letter, certificates, ID or anything else HR keeps on file.' : 'No documents on file.' ?></p>
    <?php endif; ?>
    <?php if ($manage): ?>
    <form method="post" action="staff-files.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="staff_id" value="<?= (int) $staff['id'] ?>">
      <input type="hidden" name="action" value="docs">
      <div class="form-row align-items-end">
        <div class="form-group col-sm-6 mb-2">
          <label for="doc-title" class="small mb-1">Name (optional)</label>
          <input type="text" id="doc-title" name="title" maxlength="150" class="form-control form-control-sm" placeholder="e.g. CV, NYSC certificate">
        </div>
        <div class="form-group col-sm-6 mb-2">
          <label for="doc-files" class="small mb-1">Files</label>
          <input type="file" id="doc-files" name="documents[]" multiple required class="form-control-file form-control-sm"
            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp">
        </div>
        <div class="form-group col-12 mb-2">
          <button type="submit" class="btn btn-sm btn-primary text-nowrap"><span class="fe fe-upload mr-1"></span>Upload</button>
        </div>
      </div>
      <small class="text-muted">PDF, Word, Excel or pictures, up to 10MB each. When several files are chosen, each is named after its file.</small>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php return (string) ob_get_clean();
}

/** The message left by staff-files.php after an upload or delete, as an alert (or ''). */
function staff_files_flash_html(): string
{
    $f = $_SESSION['staff_files_flash'] ?? null;
    unset($_SESSION['staff_files_flash']);
    if (!is_array($f)) {
        return '';
    }
    return '<div class="alert alert-' . htmlspecialchars((string) $f[0], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string) $f[1], ENT_QUOTES, 'UTF-8') . '</div>';
}
