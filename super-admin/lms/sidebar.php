<?php
// E-Learning (LMS) module sidebar. Only LMS pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Teaching'],
    ['label' => 'Lessons', 'href' => 'courses.php', 'icon' => 'book',
     'match' => ['course-details.php', 'view-content.php']],
    ['label' => 'Curriculum', 'href' => 'nigerian-curriculum.php', 'icon' => 'layers',
     'match' => ['curriculum.php', 'view-plan.php']],
    ['label' => 'Generate', 'href' => 'chat.php', 'icon' => 'refresh-cw'],

    ['heading' => 'Materials'],
    ['label' => 'All materials', 'href' => 'materials.php', 'icon' => 'folder',
     'match' => ['audio.php', 'videos.php', 'documents.php', 'file-manager.php']],
    ['label' => 'Add material', 'href' => 'upload.php', 'icon' => 'plus'],

    ['heading' => 'Homework'],
    ['label' => 'Assignments', 'href' => 'assignments.php', 'icon' => 'clipboard'],
]);
