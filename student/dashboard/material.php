<?php
// Opens one learning material shown to this student's class: a note, picture, audio or video on this page, anything else as it is.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lms-materials.php';
lms_ensure($pdo);

$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$f = lms_student_files($pdo, $student, $id)[0] ?? null;
$download = !empty($_GET['download']);
$file = $download || !empty($_GET['file']);
if ($f && ($file || !in_array($f['type'], ['note', 'video', 'audio', 'image'], true))) {
    session_write_close(); // other pages do not wait while a video plays
    lms_stream($f, $download);
}
if (!$f) {
    http_response_code(404);
    if ($file) {
        header('Content-Type: text/plain; charset=utf-8');
        exit('This file is not available.');
    }
}

$pageTitle = $f ? $f['title'] : 'Learning materials';
$extraHead = '<style>.mat-note{max-width:70ch;overflow-wrap:anywhere}.mat-note table{display:block;overflow-x:auto;border-collapse:collapse}.mat-note td,.mat-note th{border:1px solid var(--border);padding:.375rem .625rem}'
    . '.mat-show{display:block;max-width:100%;max-height:75vh;border-radius:var(--r-md)}audio.mat-show{width:100%;max-width:560px}video.mat-show{width:100%;background:#000}</style>';
require __DIR__ . '/../includes/page-top.php';
if ($f):
    $src = 'material.php?id=' . $id . '&amp;file=1'; ?>
<div class="phead"><div><h1 class="page-title"><?= sp_h($f['title']) ?></h1><p><?= sp_h(implode(' · ', array_filter([trim((string) $f['subject']), (string) $f['topic']])) ?: 'Learning material') ?></p></div>
  <div class="phead-actions"><a class="btn btn-secondary" href="materials.php"><i class="fe fe-arrow-left" aria-hidden="true"></i> All materials</a></div></div>
<section class="block"><div class="block-body pt-4">
  <?php if (trim((string) $f['description']) !== ''): ?><p class="text-muted"><?= nl2br(sp_h($f['description'])) ?></p><?php endif; ?>
  <?php if ($f['type'] === 'note'): ?><div class="mat-note"><?= lms_safe_html($f['content']) ?></div>
  <?php else: ?>
    <?php if ($f['type'] === 'video'): ?><video class="mat-show" controls preload="metadata" playsinline src="<?= $src ?>">Your browser cannot play this video. Download it below.</video>
    <?php elseif ($f['type'] === 'audio'): ?><audio class="mat-show" controls preload="metadata" src="<?= $src ?>">Your browser cannot play this. Download it below.</audio>
    <?php else: ?><a href="<?= $src ?>" target="_blank" rel="noopener"><img class="mat-show" src="<?= $src ?>" alt="<?= sp_h($f['title']) ?>"></a><?php endif; ?>
    <p class="mt-3 mb-0"><a class="btn btn-secondary" href="material.php?id=<?= $id ?>&amp;download=1"><i class="fe fe-download" aria-hidden="true"></i> Download<?= $f['size'] ? ' (' . sp_h(lms_human_size($f['size'])) . ')' : '' ?></a></p>
  <?php endif; ?>
</div></section>
<?php else: ?>
<section class="block"><?= ui_empty('This is not available', 'It may have been taken away, or it is for another class.', 'folder', '<a class="btn btn-secondary" href="materials.php">All materials</a>') ?></section>
<?php endif;
require __DIR__ . '/../includes/page-bottom.php';
