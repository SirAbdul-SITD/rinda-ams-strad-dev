<?php
// Class pages of the parent's children, to read: ?child=<child> the subjects, ?s=<subject> one page. Comments of other children are never shown here.
require('../settings.php');
require_once __DIR__ . '/../../includes/classroom-view.php';
require_once __DIR__ . '/../includes/children.php';
if (!cr_ready($pdo) || !cr_option($pdo, 'parents')) {
    header('Location: index.php');
    exit;
}
$kids = array_filter(oc_children($pdo, (int) $user_id), static fn($k) => (bool) cr_student_subjects($pdo, $k));
$num = static fn(string $k): int => is_string($_GET[$k] ?? null) ? (int) $_GET[$k] : 0;
$sid = $num('s');
$kid = $kids[$num('child')] ?? null;
foreach ($kids as $k) { // a notice names only the subject
    if (!$kid && (!$sid || isset(cr_student_subjects($pdo, $k)[$sid]))) {
        $kid = $k;
    }
}
$subjects = $kid ? cr_student_subjects($pdo, $kid) : [];
if ($sid && !isset($subjects[$sid])) { // gone, or of another class
    header('Location: class-pages.php');
    exit;
}
$subject = $subjects[$sid] ?? null;
$items = $kid ? cr_student_items($pdo, $kid, $subject ? [$sid => $subject] : $subjects, (int) $user_id) : [];
$base = 'class-pages.php?child=' . (int) ($kid['id'] ?? 0);
$page_title = 'My classes | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= cr_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => $subject['subject'] ?? 'Class pages']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php if ($subject): $tab = ($_GET['tab'] ?? '') === 'work' ? 'work' : 'stream'; $url = $base . '&s=' . $sid; $items = $items[$sid]; ?>
          <div class="cr">
            <a class="cr-back" href="<?= sp_h($base) ?>"><i class="fe fe-chevron-left" aria-hidden="true"></i><?= sp_h(parent_child_name($kid)) ?></a>
            <?= cr_card($subject, cr_teacher_names($subject), cr_pressing($items)) ?>
            <?= cr_tabs(['stream' => 'Stream', 'work' => 'Classwork'], $tab, $url) ?>
            <?php if ($tab === 'work') {
                echo cr_classwork_html($pdo, $subject, $items, true, 'Homework, materials and online classes show here when the teacher gives them.');
            } else {
                $all = isset($_GET['all']);
                foreach ($all ? $items : array_slice($items, 0, CR_SHOWN) as $i) {
                    echo $i['post'] ? cr_post_html($i['post'], 'class-file.php?s=' . $sid . '&id=') : '<div class="cr-post">' . cr_work_html($i) . '</div>';
                }
                echo cr_more_html($items, $all, $url), $items ? '' : '<section class="block">' . ui_empty('Nothing here yet', 'What the teacher gives in ' . $subject['subject'] . ' shows here.', 'message-square') . '</section>';
            } ?>
          </div>
        <?php else: ?>
          <header class="phead"><div><h1 class="page-title">Class pages</h1><p>What the teachers give in each subject. You can read everything here; your child writes in the student portal.</p></div></header>
          <?php if (count($kids) > 1): ?><nav class="chips" aria-label="Children"><?php foreach ($kids as $id => $k): ?><a class="chip<?= $id === (int) $kid['id'] ? ' active' : '' ?>" href="class-pages.php?child=<?= (int) $id ?>"<?= $id === (int) $kid['id'] ? ' aria-current="true"' : '' ?>><?= sp_h(parent_child_name($k)) ?></a><?php endforeach; ?></nav>
          <?php elseif ($kid): ?><h2 class="h5 mb-3"><?= sp_h(parent_child_name($kid)) ?> <small class="text-muted"><?= sp_h($kid['class']) ?></small></h2><?php endif; ?>
          <?php if ($subjects): ?><div class="k-grid"><?php foreach ($subjects as $id => $s) {
              echo cr_card($s, cr_teacher_names($s), cr_pressing($items[$id]), $base . '&s=' . $id);
          } ?></div>
          <?php else: ?><section class="block"><?= ui_empty('No class pages yet', 'They show here when the school opens them for your child\'s class.', 'grid') ?></section><?php endif; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>
