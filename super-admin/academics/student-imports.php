<?php
// Academics > Import Students > Past imports: who imported students, when and how many, and one button that takes a wrong
// import back. Students and parents with anything on record are kept and named. The rules are in includes/student-import.php.
//   student-imports.php          the list
//   student-imports.php?id=5     one import: who would go, who would stay and why
declare(strict_types=1);

$pageTitle  = 'Past Imports';
$activePage = 'import-students';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/student-import.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$h = 'dash_h';
$day = static fn(?string $d): string => $d ? date('j M Y, g:ia', strtotime($d)) : '';
$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = is_scalar($_POST['id'] ?? null) ? (int) $_POST['id'] : 0;
    $flash = ['danger', 'You were away for a while. Nothing was removed. Please try again.'];
    if (csrf_ok()) {
        try {
            $r = simport_undo($pdo, $id, is_string($_POST['key'] ?? null) ? $_POST['key'] : '', (string) $full_name);
            if ($r['state'] === 'done') {
                [$s, $p] = [$r['plan']['students']['go'], $r['plan']['parents']['go']];
                $n = dash_plural(count($s), 'student') . ' and ' . dash_plural(count($p), 'parent account');
                $stay = count($r['plan']['students']['stay']) + count($r['plan']['parents']['stay']);
                activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Student import undone', 'academics/student-imports.php',
                    "import $id, removed $n: " . implode(', ', array_map(static fn($x) => $x['name'] . ($x['info'] !== '' ? ' (' . $x['info'] . ')' : ''), array_merge($s, $p))));
                $flash = ['success', $n . ' removed.' . ($stay ? ' ' . dash_plural($stay, 'person', 'people') . ' stayed: see below.' : '')];
            } elseif ($r['state'] === 'changed') {
                $flash = ['warning', 'Something changed since you opened this page, so nothing was removed. Please look at the numbers again.'];
            } elseif ($r['state'] === 'nothing') {
                $flash = ['warning', 'There is nobody to remove. Nothing was changed.'];
            } else {
                $flash = ['danger', 'This import was not found.'];
            }
        } catch (Throwable $e) {
            error_log('student-imports: ' . $e->getMessage());
            $busy = $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1205, 1213], true);
            $flash = ['danger', $busy ? 'Someone else is saving something about these students right now. Nothing was removed. Please try again in a minute.'
                : 'The import could not be undone and nothing was removed. Please try again.'];
        }
    }
    $_SESSION['student_imports_flash'] = $flash;
    header('Location: student-imports.php' . ($id ? '?id=' . $id : ''));
    exit;
}

$flash = $_SESSION['student_imports_flash'] ?? null;
unset($_SESSION['student_imports_flash']);

$ready = simport_ready($pdo);
$import = $ready && $id ? simport_get($pdo, $id) : null;
$plan = null;
if ($import) {
    try {
        $plan = simport_plan($pdo, $import);
    } catch (Throwable $e) {
        error_log('student-imports plan: ' . $e->getMessage());
    }
}
$page = max(1, is_scalar($_GET['page'] ?? null) ? (int) $_GET['page'] : 1);
$list = $ready && !$import ? dash_rows($pdo, 'SELECT * FROM student_imports ORDER BY id DESC LIMIT 31 OFFSET ' . (($page - 1) * 30)) : [];
$more = count($list) > 30;
$list = array_slice($list, 0, 30);

/** People in a list that opens: name, admission number and, when they stay, why. */
$people = static function (string $title, array $rows, bool $open) use ($h): string {
    if (!$rows) {
        return '';
    }
    $out = '<details class="block mb-4"' . ($open ? ' open' : '') . '><summary class="si-sum"><strong>' . $h($title) . '</strong><i class="fe fe-chevron-down text-muted" aria-hidden="true"></i></summary><div class="rows">';
    foreach ($rows as $r) {
        $out .= '<div><span class="row-main"><strong>' . $h($r['name']) . '</strong>' . ($r['info'] !== '' ? ' <span class="text-muted">' . $h($r['info']) . '</span>' : '')
            . ($r['why'] ? '<small class="d-block text-muted">Has ' . $h(implode(', ', $r['why'])) . '</small>' : '') . '</span></div>';
    }
    return $out . '</div></details>';
};

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  .si-sum{display:flex;align-items:center;justify-content:space-between;gap:1rem;min-height:48px;padding:.75rem 1.5rem;cursor:pointer;list-style:none}
  .si-sum::-webkit-details-marker{display:none}
  details[open]>.si-sum .fe{transform:rotate(180deg)}
  .si-go .btn{min-height:44px}
  @media (max-width:767.98px){.si-sum{padding:.75rem 1rem}.si-go .btn{width:100%}}
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
<?php if ($flash): $flashHtml = '<div class="alert alert-' . $h($flash[0]) . '" role="status">' . $h($flash[1]) . '</div>'; endif; ?>
<?php if ($import): ?>
        <?= dash_header('Import of ' . date('j M Y', strtotime($import['made_at'])), $import['file_name'], '<a class="btn btn-secondary" href="student-imports.php">All past imports</a>') ?>
        <?= $flashHtml ?? '' ?>
        <section class="block mb-4"><div class="rows">
          <div><span class="row-main"><small class="d-block text-muted">Imported</small><strong><?= $h($day($import['made_at'])) ?></strong><?= $import['made_by_name'] !== '' ? ' by ' . $h($import['made_by_name']) : '' ?></span></div>
          <div><span class="row-main"><small class="d-block text-muted">Added</small><strong><?= $h(dash_plural((int) $import['students'], 'student') . ' and ' . dash_plural((int) $import['parents'], 'new parent account')) ?></strong></span></div>
          <?php if ($import['undone_at']): ?>
          <div><span class="row-main"><small class="d-block text-muted">Undone</small><strong><?= $h(dash_plural((int) $import['undone_students'], 'student') . ' and ' . dash_plural((int) $import['undone_parents'], 'parent account')) ?> removed</strong><?= $h($day($import['undone_at'])) ?> by <?= $h($import['undone_by_name']) ?></span></div>
          <?php endif; ?>
        </div></section>
  <?php if (!$plan): ?>
        <div class="alert alert-danger">This import could not be checked right now, so it cannot be undone. Please try again later.</div>
  <?php else:
        [$goS, $goP, $stayS, $stayP] = [$plan['students']['go'], $plan['parents']['go'], $plan['students']['stay'], $plan['parents']['stay']];
        $n = array_filter([$goS ? dash_plural(count($goS), 'student') : '', $goP ? dash_plural(count($goP), 'parent account') : '']);
        $what = implode(' and ', $n);
        $keep = array_filter([$stayS ? dash_plural(count($stayS), 'student') : '', $stayP ? dash_plural(count($stayP), 'parent account') : '']);
        ?>
        <section class="block mb-4"><header class="block-head"><h2>Undo this import</h2></header><div class="block-body">
          <?php if ($n): ?>
            <p><strong><?= $h($what) ?></strong> will be removed for good. <?= $keep ? '<strong>' . $h(implode(' and ', $keep)) . '</strong> will stay, because the school already has something on record for them.' : 'Nothing is on record for them.' ?></p>
            <p class="text-muted">Parents who were on the list before this import always stay.</p>
            <form method="post" class="si-go" onsubmit="if(!confirm(this.dataset.ask))return false;var b=this.querySelector('button');setTimeout(function(){b.disabled=true;b.textContent='Removing…'},0)" data-ask="<?= $h("Remove $what for good? This cannot be taken back.") ?>">
              <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="id" value="<?= (int) $import['id'] ?>">
              <input type="hidden" name="key" value="<?= $h($plan['key']) ?>">
              <button class="btn btn-danger">Remove <?= $h($what) ?></button>
            </form>
          <?php elseif ($keep): ?>
            <p class="mb-0"><?= $h(implode(' and ', $keep)) ?> stay, because the school already has something on record for them. There is nobody to remove. You can switch a student off in <a href="disable-student.php">Disable Students</a>.</p>
          <?php else: ?>
            <p class="mb-0">Nobody from this import is on the list any more. There is nothing to undo.</p>
          <?php endif; ?>
          <?php if ($plan['gone']): ?><p class="text-muted mt-3 mb-0"><?= $h(dash_plural($plan['gone'], 'student')) ?> of this import <?= $plan['gone'] === 1 ? 'was' : 'were' ?> already deleted one by one.</p><?php endif; ?>
        </div></section>
        <?= $people(count($stayS) === 1 ? '1 student stays' : count($stayS) . ' students stay', $stayS, count($stayS) <= 10) ?>
        <?= $people(count($stayP) === 1 ? '1 parent account stays' : count($stayP) . ' parent accounts stay', $stayP, count($stayP) <= 10) ?>
        <?= $people(dash_plural(count($goS), 'student') . ' to remove', $goS, count($goS) <= 10) ?>
        <?= $people(dash_plural(count($goP), 'parent account') . ' to remove', $goP, count($goP) <= 10) ?>
  <?php endif; ?>
<?php else: ?>
        <?= dash_header('Past imports', 'See who imported students and take a wrong import back.', '<a class="btn btn-secondary" href="import-students.php">Import students</a>') ?>
        <?= $flashHtml ?? '' ?>
        <?php if ($id && !$flash): ?><div class="alert alert-warning">This import was not found.</div><?php endif; ?>
        <section class="block mb-3">
          <?php if (!$list): ?>
            <?= ui_empty('No imports yet', 'When you import students, the import shows here and can be undone.', 'upload', '<a class="btn btn-primary" href="import-students.php">Import students</a>') ?>
          <?php else: ?>
          <div class="rows">
            <?php foreach ($list as $r): ?>
            <a href="student-imports.php?id=<?= (int) $r['id'] ?>"><span class="row-main"><strong><?= $h(dash_plural((int) $r['students'], 'student') . ((int) $r['parents'] ? ', ' . dash_plural((int) $r['parents'], 'new parent') : '')) ?></strong>
              <small class="d-block text-muted"><?= $h($day($r['made_at']) . ($r['made_by_name'] !== '' ? ' by ' . $r['made_by_name'] : '')) ?></small>
              <small class="d-block text-muted"><?= $h($r['file_name']) ?></small></span>
              <?php if ($r['undone_at']): ?><span class="badge badge-secondary"><?= (int) $r['undone_students'] >= (int) $r['students'] ? 'Undone' : 'Partly undone' ?></span><?php endif; ?>
              <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </section>
        <?php if ($page > 1 || $more): ?>
        <p class="d-flex" style="gap:.5rem"><?php if ($page > 1): ?><a class="btn btn-secondary" href="?page=<?= $page - 1 ?>">Newer</a><?php endif; ?><?php if ($more): ?><a class="btn btn-secondary" href="?page=<?= $page + 1 ?>">Older</a><?php endif; ?></p>
        <?php endif; ?>
        <p class="text-muted">Imports from before this page existed are not on the list and cannot be undone here. For those, use <a href="delete-student.php">Delete Students</a>, one student at a time.</p>
<?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
