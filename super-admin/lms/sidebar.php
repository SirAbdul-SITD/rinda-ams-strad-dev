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
    ['label' => 'Audio', 'href' => 'audio.php', 'icon' => 'music'],
    ['label' => 'Video', 'href' => 'videos.php', 'icon' => 'film'],
    ['label' => 'Documents', 'href' => 'documents.php', 'icon' => 'file-text'],
    ['label' => 'Upload', 'href' => 'upload.php', 'icon' => 'upload'],
    ['label' => 'File Manager', 'href' => 'file-manager.php', 'icon' => 'folder'],
]);
