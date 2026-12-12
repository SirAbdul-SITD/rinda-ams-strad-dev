<?php
// Admin portal, E-learning module sidebar: lesson notes, scheme of work, curriculum,
// assignments (pages in ../academics/) and learning materials (this folder).
require_once __DIR__ . '/../includes/module-sidebar.php';

$elIn = basename(dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
$elAc = $elIn === 'academics' ? '' : '../academics/';
$elRs = $elIn === 'resources' ? '' : '../resources/';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => $elRs . 'index.php', 'icon' => 'grid', 'exact' => true],

    ['heading' => 'Teaching'],
    ['label' => 'Lesson notes', 'href' => $elAc . 'lesson-notes.php', 'icon' => 'book'],
    ['label' => 'Scheme of work', 'href' => $elAc . 'scheme.php', 'icon' => 'calendar'],
    ['label' => 'Curriculum', 'href' => $elAc . 'curriculum.php', 'icon' => 'layers',
     'match' => ['nigerian-curriculum.php', 'view-plan.php', 'view-content.php']],

    ['heading' => 'Materials'],
    ['label' => 'All materials', 'href' => $elRs . 'materials.php', 'icon' => 'folder', 'exact' => $elIn !== 'resources'],
    ['label' => 'Add material', 'href' => $elRs . 'upload.php', 'icon' => 'plus', 'exact' => $elIn !== 'resources'],

    ['heading' => 'Homework'],
    ['label' => 'Assignments', 'href' => $elAc . 'assignments.php', 'icon' => 'clipboard', 'match' => ['assignment-file.php']],
], $elRs . 'index.php');
