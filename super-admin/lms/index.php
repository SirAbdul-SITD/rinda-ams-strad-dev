<?php
// LMS dashboard: what learning content exists (lessons, videos, audio,
// documents), how much it is being used, and what is unfinished.
declare(strict_types=1);

$pageTitle  = 'LMS Dashboard';
$activePage = 'lms-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';

$h = 'dash_h';

// ---- Content
$courses = dash_rows($pdo,
    'SELECT c.course_id, c.course_name, c.level, c.class_level, c.created_at,
            (SELECT COUNT(*) FROM course_topics t WHERE t.course_id = c.course_id) AS topics,
            (SELECT COUNT(*) FROM lms_audio a WHERE a.course_id = c.course_id) AS audio
       FROM courses c ORDER BY c.created_at DESC');
$video = dash_rows($pdo, "SELECT COUNT(*) AS n, SUM(status = 'published') AS pub, COALESCE(SUM(views), 0) AS views FROM videos")[0] ?? ['n' => 0, 'pub' => 0, 'views' => 0];
$audio = dash_rows($pdo, "SELECT COUNT(*) AS n, SUM(status = 'published') AS pub FROM lms_audio")[0] ?? ['n' => 0, 'pub' => 0];
$docs = dash_int($pdo, 'SELECT COUNT(*) FROM lms_documents');
$notes = dash_int($pdo, 'SELECT COUNT(*) FROM lms_notes');

// ---- Use over the last 30 days (students watching / listening)
$watch30 = dash_int($pdo, 'SELECT COUNT(*) FROM lms_video_stats WHERE watched_at >= CURDATE() - INTERVAL 30 DAY');
$listen30 = dash_int($pdo, 'SELECT COUNT(*) FROM lms_audio_stats WHERE listened_at >= CURDATE() - INTERVAL 30 DAY');
$learners30 = dash_int($pdo,
    'SELECT COUNT(DISTINCT user_id) FROM (
        SELECT user_id FROM lms_video_stats WHERE watched_at >= CURDATE() - INTERVAL 30 DAY
        UNION ALL SELECT user_id FROM lms_audio_stats WHERE listened_at >= CURDATE() - INTERVAL 30 DAY) x');
$days = [];
for ($i = 29; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i days"))] = ['v' => 0, 'a' => 0];
}
foreach (dash_rows($pdo, 'SELECT DATE(watched_at) AS d, COUNT(*) AS n FROM lms_video_stats WHERE watched_at >= CURDATE() - INTERVAL 29 DAY GROUP BY DATE(watched_at)') as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['v'] = (int) $r['n'];
}
foreach (dash_rows($pdo, 'SELECT DATE(listened_at) AS d, COUNT(*) AS n FROM lms_audio_stats WHERE listened_at >= CURDATE() - INTERVAL 29 DAY GROUP BY DATE(listened_at)') as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['a'] = (int) $r['n'];
}

// ---- Most watched / listened (all time)
$topVideos = dash_rows($pdo,
    'SELECT v.title, v.subject, v.class, COUNT(s.id) + COALESCE(v.views, 0) AS plays
       FROM videos v LEFT JOIN lms_video_stats s ON s.video_id = v.id
      GROUP BY v.id ORDER BY plays DESC, v.id DESC LIMIT 5');
$topAudio = dash_rows($pdo,
    'SELECT a.title, a.subject, COUNT(s.id) AS plays
       FROM lms_audio a LEFT JOIN lms_audio_stats s ON s.audio_id = a.id
      GROUP BY a.id ORDER BY plays DESC, a.id DESC LIMIT 5');

// ---- Latest uploads across every kind of content
$recent = dash_rows($pdo,
    "SELECT * FROM (
        SELECT 'Video' AS kind, title, subject, class, COALESCE(created_at, date) AS added, 'videos.php' AS href FROM videos
        UNION ALL SELECT 'Audio', title, subject, NULL, created_at, 'audio.php' FROM lms_audio
        UNION ALL SELECT 'Document', title, subject, class, date, 'documents.php' FROM lms_documents
        UNION ALL SELECT 'Lesson', course_name, subject, class_level, created_at, CONCAT('course-details.php?id=', course_id) FROM courses
     ) x ORDER BY added DESC LIMIT 8");

$drafts = (int) $video['n'] - (int) $video['pub'] + (int) $audio['n'] - (int) $audio['pub'];
$emptyCourses = count(array_filter($courses, fn($c) => (int) $c['topics'] === 0));

$attention = [];
if ($drafts > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'eye-off', 'href' => 'videos.php', 'text' => dash_plural($drafts, 'video or audio item', 'video and audio items') . ' still in draft (students can\'t see them)'];
}
if ($emptyCourses > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'book-open', 'href' => 'courses.php', 'text' => dash_plural($emptyCourses, 'lesson') . ' with no topics yet'];
}
if (($video['n'] + $audio['n'] + $docs) > 0 && $watch30 + $listen30 === 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'activity', 'href' => 'videos.php', 'text' => 'No video or audio has been played in the last 30 days'];
}

$kindIcon = ['Video' => 'video', 'Audio' => 'headphones', 'Document' => 'file-text', 'Lesson' => 'book-open'];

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
          <?= dash_kpi('Lessons', number_format(count($courses)), dash_plural((int) array_sum(array_column($courses, 'topics')), 'topic'), 'book-open', 'primary', 'courses.php') ?>
          <?= dash_kpi('Videos', number_format((int) $video['n']), number_format((int) $video['pub']) . ' published · ' . dash_plural($watch30, 'view') . ' in 30 days', 'video', 'danger', 'videos.php') ?>
          <?= dash_kpi('Audio', number_format((int) $audio['n']), number_format((int) $audio['pub']) . ' published · ' . dash_plural($listen30, 'play') . ' in 30 days', 'headphones', 'success', 'audio.php') ?>
          <?= dash_kpi('Documents', number_format($docs), dash_plural($notes, 'note') . ' as well', 'file-text', 'info', 'documents.php') ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick([
              ['courses.php', 'book-open', 'Lessons', 'text-primary'],
              ['nigerian-curriculum.php', 'map', 'Curriculum', 'text-success'],
              ['chat.php', 'cpu', 'Generate', 'text-info'],
              ['videos.php', 'video', 'Videos', 'text-danger'],
              ['audio.php', 'headphones', 'Audio', 'text-success'],
              ['documents.php', 'file-text', 'Documents', 'text-warning'],
              ['upload.php', 'upload', 'Upload', 'text-primary'],
              ['file-manager.php', 'folder', 'File manager', 'text-secondary'],
          ]) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Plays in the last 30 days', 'col-lg-8', '', '', dash_plural($learners30, 'learner')) ?>
            <div class="card-body"><div class="chart-box"><canvas id="useChart"></canvas></div></div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Latest uploads', 'col-lg-4') ?>
            <div class="list-group list-group-flush">
              <?php if (!$recent) echo dash_empty('Nothing uploaded yet.'); ?>
              <?php foreach ($recent as $r):
                  $sub = implode(' · ', array_filter([$r['kind'], $r['subject'], $r['class']], fn($x) => (string) $x !== ''));
                  echo dash_row((string) $r['title'], $sub,
                      $r['added'] ? '<small class="text-muted">' . $h(date('j M Y', strtotime((string) $r['added']))) . '</small>' : '',
                      (string) $r['href'],
                      '<span class="fe fe-' . $h($kindIcon[$r['kind']] ?? 'file') . ' text-muted mr-3"></span>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Lessons', 'col-lg-6', 'courses.php', 'All lessons') ?>
            <div class="list-group list-group-flush">
              <?php if (!$courses) echo dash_empty('No lessons yet.'); ?>
              <?php foreach (array_slice($courses, 0, 6) as $c):
                  echo dash_row((string) $c['course_name'], implode(' · ', array_filter([(string) $c['class_level'], (string) $c['level']])),
                      '<small class="' . ((int) $c['topics'] ? 'text-muted' : 'text-warning') . '">' . $h(dash_plural((int) $c['topics'], 'topic')) . '</small>',
                      'course-details.php?id=' . (int) $c['course_id']);
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Most played', 'col-lg-6') ?>
            <div class="list-group list-group-flush">
              <?php if (!$topVideos && !$topAudio) echo dash_empty('No videos or audio yet.'); ?>
              <?php foreach ($topVideos as $v):
                  echo dash_row((string) $v['title'], implode(' · ', array_filter(['Video', (string) $v['subject'], (string) $v['class']])),
                      '<small class="text-muted">' . $h(dash_plural((int) $v['plays'], 'view')) . '</small>', 'videos.php',
                      '<span class="fe fe-video text-danger mr-3"></span>');
              endforeach; ?>
              <?php foreach ($topAudio as $a):
                  echo dash_row((string) $a['title'], implode(' · ', array_filter(['Audio', (string) $a['subject']])),
                      '<small class="text-muted">' . $h(dash_plural((int) $a['plays'], 'play')) . '</small>', 'audio.php',
                      '<span class="fe fe-headphones text-success mr-3"></span>');
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
$chart = [
    'labels' => array_map(fn($d) => date('j M', strtotime($d)), array_keys($days)),
    'video' => array_column(array_values($days), 'v'),
    'audio' => array_column(array_values($days), 'a'),
];
$extraScripts = dash_chart_js() . '<script>(function(){var d=' . dash_json($chart) . ';'
    . "DashChart.bar('useChart', d.labels, [{label:'Video views', data:d.video, backgroundColor:'#dc3545'},{label:'Audio plays', data:d.audio, backgroundColor:'#3ad29f'}], {stacked:true});"
    . '})();</script>';
require_once __DIR__ . '/../includes/foot.php';
