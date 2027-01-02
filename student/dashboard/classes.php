<?php
// My classes: a card for each subject with what is due and what is new (classroom style, Settings > Classroom).
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/classroom-view.php';
$subjects = cr_student_subjects($pdo, $student);
if (!cr_ready($pdo) || !array_filter(oc_student_classes($student), static fn($c) => cr_class_on($pdo, $c))) { // off, or not for this class
    header('Location: index.php');
    exit;
}
$items = cr_student_items($pdo, $student, $subjects);
$seen = cr_seen($pdo, $user_id);
$pageTitle = 'My classes';
$extraHead = cr_css();
require __DIR__ . '/../includes/page-top.php';
?>
<header class="phead"><div><h1 class="page-title">My classes</h1><p><?= sp_h(implode(' · ', array_filter([$student['class'], $term_name]))) ?></p></div></header>
<?php if (!$subjects): ?><section class="block"><?= ui_empty('No classes yet', 'Your subjects show here once the school has added them.', 'grid') ?></section><?php endif; ?>
<div class="k-grid"><?php foreach ($subjects as $id => $s) {
    echo cr_card($s, cr_teacher_names($s), cr_pressing($items[$id]), 'class.php?s=' . $id, cr_new($items[$id], $seen[$id] ?? null));
} ?></div>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
