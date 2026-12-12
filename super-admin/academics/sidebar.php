<?php
// Academics module sidebar. Only Academics pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Academics'],
    ['label' => 'Students', 'href' => 'students.php', 'icon' => 'users',
     'match' => ['student.php', 'edit_student.php', 'select-student.php', 'link-student.php']],
    ['label' => 'Classes', 'href' => 'classes.php', 'icon' => 'home'],
    ['label' => 'Sections', 'href' => 'section.php', 'icon' => 'copy'],
    ['label' => 'Subjects', 'href' => 'subjects.php', 'icon' => 'server'],
    ['label' => 'Timetable', 'href' => 'timetable.php', 'icon' => 'clock'],
    ['label' => 'Student Groups', 'href' => 'groups.php', 'icon' => 'layers'],
    ['label' => 'Class Management', 'href' => 'class_management.php', 'icon' => 'fast-forward',
     'match' => ['update_students_class.php']],
    ['label' => 'Promote Students', 'href' => 'promotion.php', 'icon' => 'trending-up'],
    ['label' => 'Import Students', 'href' => 'import-students.php', 'icon' => 'upload'],
    ['label' => 'ID Cards', 'href' => 'id-cards.php', 'icon' => 'credit-card'],
    ['label' => 'Parents', 'href' => 'parents.php', 'icon' => 'user-check',
     'match' => ['parent.php', 'add_parent.php', 'edit_parent.php', 'manage_parents.php', 'add_student_parent.php', 'message-parent.php']],
    ['label' => 'Disable Students', 'href' => 'disable-student.php', 'icon' => 'slash'],
    ['label' => 'Delete Students', 'href' => 'delete-student.php', 'icon' => 'trash-2'],

    ['heading' => 'Admissions'],
    ['label' => 'Applications', 'href' => 'applications.php', 'icon' => 'file-plus',
     'match' => ['process.php', 'application-status.php', 'update-application-status.php', 'blank-page.php']],
    ['label' => 'Admitted Students', 'href' => 'admissions.php', 'icon' => 'file-text'],
    ['label' => 'Admit New Student', 'href' => 'admit_student.php', 'icon' => 'user-plus'],
    ['label' => 'Enroll into Islamiyyah', 'href' => 'enroll_student.php', 'icon' => 'book-open'],
]);
