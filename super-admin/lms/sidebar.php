<?php
// E-Learning (LMS) module sidebar. Only LMS pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Teaching'],
    ['label' => 'Lesson notes', 'href' => 'lesson-notes.php', 'icon' => 'book',
     'match' => ['courses.php', 'course-details.php', 'chat.php']],
    ['label' => 'Scheme of work', 'href' => 'scheme.php', 'icon' => 'calendar'],
    ['label' => 'Curriculum', 'href' => 'nigerian-curriculum.php', 'icon' => 'layers',
     'match' => ['curriculum.php', 'view-plan.php', 'view-content.php']],

    ['heading' => 'Materials'],
    ['label' => 'All materials', 'href' => 'materials.php', 'icon' => 'folder',
     'match' => ['audio.php', 'videos.php', 'documents.php', 'file-manager.php']],
    ['label' => 'Add material', 'href' => 'upload.php', 'icon' => 'plus'],

    ['heading' => 'Homework'],
    ['label' => 'Assignments', 'href' => 'assignments.php', 'icon' => 'clipboard'],
]);
