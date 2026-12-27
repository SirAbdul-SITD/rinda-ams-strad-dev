<?php
// Admin portal, Academics module sidebar. Only Academics pages belong here;
// lesson notes, scheme, curriculum and assignments use ../resources/sidebar.php (E-learning).
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'My teaching'],
    ['label' => 'My Students', 'href' => 'students.php', 'icon' => 'users'],
    ['label' => 'My Subjects', 'href' => 'subjects.php', 'icon' => 'server'],
    ['label' => 'My Classes', 'href' => 'classes.php', 'icon' => 'home', 'match' => ['message-class.php']],

    ['heading' => 'General'],
    ['label' => 'All Students', 'href' => 'all-students.php', 'icon' => 'users',
     'match' => ['student.php', 'edit_student.php', 'select-student.php', 'attendance.php']],
    ['label' => 'All Subjects', 'href' => 'all-subjects.php', 'icon' => 'server'],
    ['label' => 'All Classes', 'href' => 'all-classes.php', 'icon' => 'home', 'match' => ['section.php', 'groups.php']],
    ['label' => 'Class Management', 'href' => 'class_management.php', 'icon' => 'fast-forward'],
    ['label' => 'Timetable', 'href' => 'timetable.php', 'icon' => 'calendar'],
    ['label' => 'Staff', 'href' => 'staffs.php', 'icon' => 'briefcase', 'match' => ['staff.php']],

    ['heading' => 'Extra'],
    ['label' => 'Disable Students', 'href' => 'disable-student.php', 'icon' => 'slash'],
    ['label' => 'Manage Parents', 'href' => 'parents.php', 'icon' => 'user-plus',
     'match' => ['parent.php', 'add_parent.php', 'edit_parent.php', 'link-student.php', 'manage_parents.php',
                 'message-parent.php', 'register_parent.php', 'add_student_parent.php']],
]);
