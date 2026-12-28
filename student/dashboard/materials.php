<?php
// Learning materials the school chose to show to this student's class, by subject.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lms-materials.php';
lms_ensure($pdo);

$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$files = lms_student_files($pdo, $student);
$any = (bool) $files;
if ($q !== '') {
    $files = array_filter($files, static fn($f) => mb_stripos(implode(' ', [$f['title'], $f['subject'], $f['topic'], $f['description']]), $q) !== false);
}
$subjects = [];
foreach ($files as $f) {
    $subjects[trim((string) $f['subject'])][] = $f;
}
uksort($subjects, static fn($a, $b) => [$a === '', mb_strtolower($a)] <=> [$b === '', mb_strtolower($b)]); // those of no subject last

$one = ['document' => 'Document', 'video' => 'Video', 'audio' => 'Audio', 'image' => 'Picture', 'link' => 'Website', 'note' => 'Note'];
$pageTitle = 'Learning materials';
$extraHead = '<style>.mat-find{display:flex;gap:.5rem;max-width:480px;margin-bottom:1.5rem}.mat-find .form-control{min-width:0}.mat .row-main small{overflow-wrap:anywhere}.mat>a{min-height:64px}</style>';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead"><div><h1 class="page-title">Learning materials</h1><p>Notes, worksheets and videos from your teachers.</p></div></div>
<?php if ($any): ?>
  <form class="mat-find" method="get" role="search"><input type="search" class="form-control" name="q" value="<?= sp_h($q) ?>" maxlength="100" placeholder="Title, topic or subject" aria-label="Search materials"><button class="btn btn-secondary">Search</button></form>
<?php endif; ?>
<?php foreach ($subjects as $subject => $list): ?>
  <section class="block">
    <header class="block-head"><h2><?= sp_h($subject !== '' ? $subject : 'For every subject') ?></h2><span class="text-muted"><?= count($list) ?></span></header>
    <div class="rows mat"><?php foreach ($list as $f):
      $sub = implode(' · ', array_filter([$one[$f['type']] ?? 'File', (string) $f['topic'], $f['week'] ? 'Week ' . (int) $f['week'] : '', in_array($f['type'], ['link', 'note'], true) || !$f['size'] ? '' : lms_human_size($f['size'])]));
      $away = !in_array($f['type'], ['note', 'video', 'audio', 'image'], true); // a file or a website opens beside the portal ?>
      <a href="material.php?id=<?= (int) $f['id'] ?>"<?= $away ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><span class="row-ico"><i class="fe fe-<?= lms_type_icon($f['type']) ?>" aria-hidden="true"></i></span>
        <span class="row-main"><strong><?= sp_h($f['title']) ?></strong><small><?= sp_h($sub) ?></small><?php if (trim((string) $f['description']) !== ''): ?><small><?= sp_h(mb_strimwidth(trim($f['description']), 0, 160, '…')) ?></small><?php endif; ?></span></a>
    <?php endforeach; ?></div>
  </section>
<?php endforeach; ?>
<?php if (!$files): ?>
  <section class="block"><?= $any ? ui_empty('Nothing found', 'Try another word, or look through all the materials.', 'search', '<a class="btn btn-secondary" href="materials.php">Show all</a>')
      : ui_empty('No materials yet', 'Notes, worksheets and videos show here when your teachers share them.', 'folder') ?></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php';
