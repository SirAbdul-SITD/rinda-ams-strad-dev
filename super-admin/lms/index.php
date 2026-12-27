<?php
// LMS dashboard: what is in the materials library, who it is for, the
// latest additions, and lesson notes waiting for approval.
declare(strict_types=1);

$pageTitle  = 'LMS Dashboard';
$activePage = 'lms-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';

$h = 'dash_h';

// ---- Content
require_once __DIR__ . '/../../includes/lms-materials.php';
lms_ensure($pdo);

require_once __DIR__ . '/../../includes/lesson-notes.php';
ln_ensure($pdo);
$waitingNotes = ln_list($pdo, ['status' => 'submitted']);
$noteCounts = ['draft' => 0, 'submitted' => 0, 'approved' => 0, 'returned' => 0];
foreach (dash_rows($pdo, 'SELECT status, COUNT(*) AS n FROM lesson_notes GROUP BY status') as $r) {
    $noteCounts[(string) $r['status']] = (int) $r['n'];
}

// ---- Materials (one library: the files table)
$byType = [];
foreach (dash_rows($pdo, 'SELECT type, COUNT(*) AS n FROM files WHERE type <> \'other\' GROUP BY type') as $r) {
    $byType[(string) $r['type']] = (int) $r['n'];
}
$total = array_sum($byType);
$byAudience = ['management' => 0, 'teachers' => 0, 'parents' => 0];
foreach (dash_rows($pdo, "SELECT COALESCE(audience, 'teachers') AS a, COUNT(*) AS n FROM files WHERE type <> 'other' GROUP BY a") as $r) {
    $byAudience[(string) $r['a']] = (int) $r['n'];
}
$new30 = dash_int($pdo, "SELECT COUNT(*) FROM files WHERE type <> 'other' AND uploaded_at >= CURDATE() - INTERVAL 30 DAY");
$noClass = dash_int($pdo, "SELECT COUNT(*) FROM files WHERE type <> 'other' AND audience = 'parents' AND (class IS NULL OR class = '')");

$recent = dash_rows($pdo, 'SELECT id, title, type, class, subject, topic, audience, uploaded_at FROM files WHERE type <> \'other\' ORDER BY uploaded_at DESC, id DESC LIMIT 8');


$attention = [];
if ($noClass > 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'users', 'href' => 'materials.php?audience=parents', 'text' => dash_plural($noClass, 'parent material') . ' with no class set (every parent can see them)'];
}
if ($waitingNotes) {
    $attention[] = ['level' => 'warning', 'icon' => 'book-open', 'href' => 'lesson-notes.php?tab=review', 'text' => dash_plural(count($waitingNotes), 'lesson note') . ' waiting for approval'];
}

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Learning (LMS)', date('l, j F Y')) ?>

        <div class="row">
          <?= dash_kpi('Materials', number_format($total), dash_plural($new30, 'new item') . ' in 30 days', 'folder', 'primary', 'materials.php') ?>
          <?= dash_kpi('For parents', number_format($byAudience['parents']), 'Shown to parents of the class', 'users', 'success', 'materials.php?audience=parents') ?>
          <?= dash_kpi('For teachers', number_format($byAudience['teachers']), number_format($byAudience['management']) . ' management only', 'briefcase', 'info', 'materials.php?audience=teachers') ?>
          <?= dash_kpi('Lesson notes', number_format(array_sum($noteCounts)), number_format($noteCounts['approved']) . ' approved · ' . number_format($noteCounts['submitted']) . ' waiting', 'book-open', 'warning', 'lesson-notes.php') ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick([
              ['materials.php', 'folder', 'Materials', 'text-primary'],
              ['upload.php', 'plus', 'Add material', 'text-success'],
              ['materials.php?type=video', 'video', 'Videos', 'text-danger'],
              ['materials.php?type=audio', 'headphones', 'Audio', 'text-success'],
              ['materials.php?type=document', 'file-text', 'Documents', 'text-warning'],
              ['lesson-notes.php', 'book-open', 'Lesson notes', 'text-primary'],
              ['scheme.php', 'calendar', 'Scheme of work', 'text-info'],
              ['curriculum.php', 'map', 'Curriculum', 'text-success'],
          ]) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Materials by kind', 'col-lg-6', 'materials.php', 'Open library') ?>
            <div class="list-group list-group-flush">
              <?php if (!$total) echo dash_empty('No materials yet.'); ?>
              <?php foreach (LMS_TYPE_NAMES as $t => $label):
                  if (empty($byType[$t])) continue;
                  echo dash_row($label, '', '<small class="text-muted">' . $h(number_format($byType[$t])) . '</small>',
                      'materials.php?type=' . urlencode($t), '<span class="fe fe-' . $h(lms_type_icon($t)) . ' text-muted mr-3"></span>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Latest materials', 'col-lg-6', 'materials.php', 'All') ?>
            <div class="list-group list-group-flush">
              <?php if (!$recent) echo dash_empty('Nothing added yet.'); ?>
              <?php foreach ($recent as $r):
                  $sub = implode(' · ', array_filter([lms_audience_label($r['audience']), (string) $r['class'], (string) $r['subject'], (string) $r['topic']], fn($x) => $x !== ''));
                  echo dash_row((string) $r['title'], $sub,
                      $r['uploaded_at'] ? '<small class="text-muted">' . $h(date('j M Y', strtotime((string) $r['uploaded_at']))) . '</small>' : '',
                      'file.php?id=' . (int) $r['id'],
                      '<span class="fe fe-' . $h(lms_type_icon($r['type'])) . ' text-muted mr-3"></span>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Lesson notes waiting for approval', 'col-lg-12', 'lesson-notes.php?tab=review', 'Review') ?>
            <div class="list-group list-group-flush">
              <?php if (!$waitingNotes) echo dash_empty('Nothing is waiting for approval.'); ?>
              <?php foreach (array_slice($waitingNotes, 0, 6) as $n):
                  echo dash_row((string) $n['topic'], implode(' · ', [(string) $n['subject'], (string) $n['class'], 'Term ' . (int) $n['term'] . ', week ' . (int) $n['week'], (string) $n['teacher']]),
                      $n['submitted_at'] ? '<small class="text-muted">' . $h(date('j M', strtotime((string) $n['submitted_at']))) . '</small>' : '',
                      'lesson-notes.php?id=' . (int) $n['id']);
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
