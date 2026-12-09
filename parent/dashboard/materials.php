<?php
// Learning Materials: files the school has shared with parents of the children's classes.
require('../settings.php');
require_once __DIR__ . '/../../includes/lms-materials.php';
lms_ensure($pdo);
$page_title = 'Learning Materials | ' . ($SCH['name'] ?? 'Rinda');

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$classes = lms_parent_classes($pdo, (int) $user_id);
$files = lms_parent_files($pdo, (int) $user_id);

$type = (string) ($_GET['type'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
if (isset(LMS_TYPE_NAMES[$type])) {
    $files = array_values(array_filter($files, fn($f) => $f['type'] === $type));
}
if ($q !== '') {
    $files = array_values(array_filter($files, fn($f) => stripos($f['title'] . ' ' . $f['subject'] . ' ' . $f['file_name'] . ' ' . ($f['topic'] ?? '') . ' ' . ($f['description'] ?? ''), $q) !== false));
}

// Group by class, then subject
$groups = [];
foreach ($files as $f) {
    $cls = trim((string) $f['class']) !== '' ? trim((string) $f['class']) : 'Whole school';
    $sub = trim((string) $f['subject']) !== '' ? trim((string) $f['subject']) : 'General';
    $groups[$cls][$sub][] = $f;
}
$typeNames = ['' => 'All types'] + LMS_TYPE_NAMES;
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
            <h2 class="page-title mb-0">Learning Materials</h2>
            <p class="text-muted mb-0">Notes, worksheets and videos the school has shared for your children's classes.</p>
          </div>
        </div>
        <?php if (!$classes): ?>
          <div class="card shadow"><div class="card-body text-muted">No children with a class are linked to your account yet.</div></div>
        <?php else: ?>
          <form class="form-row mb-3" method="get">
            <div class="col-md-3 mb-2">
              <select name="type" class="form-control" onchange="this.form.submit()">
                <?php foreach ($typeNames as $v => $label): ?>
                  <option value="<?= $h($v) ?>"<?= $v === $type ? ' selected' : '' ?>><?= $h($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5 mb-2">
              <input type="search" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Search by title, subject or topic">
            </div>
            <div class="col-auto mb-2"><button class="btn btn-primary" type="submit">Search</button></div>
          </form>
          <?php if (!$groups): ?>
            <div class="card shadow"><div class="card-body text-muted">
              <?= ($q !== '' || $type !== '') ? 'Nothing matches your search.' : 'The school has not shared any materials for ' . $h(implode(', ', $classes)) . ' yet.' ?>
            </div></div>
          <?php endif; ?>
          <?php foreach ($groups as $cls => $subjects): ?>
            <div class="card shadow mb-4">
              <div class="card-header"><strong><?= $h($cls) ?></strong></div>
              <div class="card-body">
                <?php foreach ($subjects as $sub => $items): ?>
                  <h6 class="text-muted text-uppercase small mt-2 mb-2"><?= $h($sub) ?></h6>
                  <div class="list-group list-group-flush mb-3">
                    <?php foreach ($items as $f):
                      $isLink = $f['type'] === 'link' || (bool) preg_match('#^https?://#i', (string) $f['file_path']);
                      $isNote = $f['type'] === 'note';
                      $when = [];
                      if (!empty($f['term'])) $when[] = 'Term ' . (int) $f['term'];
                      if (!empty($f['week'])) $when[] = 'week ' . (int) $f['week'];
                      $meta = array_filter([LMS_TYPE_NAMES[$f['type']] ?? ucfirst((string) $f['type']), implode(', ', $when), (string) ($f['topic'] ?? '')], fn($x) => $x !== ''); ?>
                      <div class="list-group-item px-0">
                        <div class="row align-items-center">
                          <div class="col-auto"><span class="fe fe-<?= lms_type_icon($f['type']) ?> fe-24 text-muted"></span></div>
                          <div class="col">
                            <strong><?= $h($f['title']) ?></strong>
                            <div class="small text-muted">
                              <?= $h(implode(' · ', $meta)) ?>
                              <?= $f['size'] ? ' &middot; ' . $h(lms_human_size($f['size'])) : '' ?>
                              &middot; <?= $h(date('j M Y', strtotime((string) $f['uploaded_at']))) ?>
                            </div>
                            <?php if (trim((string) ($f['description'] ?? '')) !== ''): ?>
                              <div class="small mt-1"><?= nl2br($h($f['description'])) ?></div>
                            <?php endif; ?>
                          </div>
                          <div class="col-auto">
                            <a class="btn btn-sm btn-outline-primary" href="material-file.php?id=<?= (int) $f['id'] ?>" target="_blank" rel="noopener">
                              <span class="fe fe-<?= $isLink ? 'external-link' : 'eye' ?> mr-1"></span><?= $isLink ? 'Visit' : ($isNote ? 'Read' : 'Open') ?></a>
                            <?php if (!$isLink && !$isNote): ?>
                              <a class="btn btn-sm btn-outline-secondary" href="material-file.php?id=<?= (int) $f['id'] ?>&amp;download=1">
                                <span class="fe fe-download mr-1"></span>Download</a>
                            <?php endif; ?>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>
