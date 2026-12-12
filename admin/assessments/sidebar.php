<?php
// Admin portal, Assessments module sidebar. Only Assessments pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Assessments'],
    ['label' => 'Mark by Subject', 'href' => 'subjects.php', 'icon' => 'check-circle', 'match' => ['subject-assessment.php']],
    ['label' => 'Mark by Student', 'href' => 'students.php', 'icon' => 'user-check', 'match' => ['student-assessment.php']],

    ['label' => 'Assessment Types', 'href' => 'assessment-types.php', 'icon' => 'sliders'],
    ['label' => 'Grading', 'href' => 'grading.php', 'icon' => 'award'],

    ['heading' => 'Results'],
    ['label' => 'Process Results', 'href' => 'add-remarks.php', 'icon' => 'edit-3',
     'match' => ['student-remark.php', 'compile.php', 'print.php', 'view.php']],
    ['label' => 'Broadsheet', 'href' => 'broadsheet.php', 'icon' => 'grid'],
    ['label' => 'Edit Past Results', 'href' => 'past-results.php', 'icon' => 'tool',
     'match' => ['past-students.php', 'past-subjects.php', 'past-student-assessment.php', 'past-subject-assessment.php']],
]);
