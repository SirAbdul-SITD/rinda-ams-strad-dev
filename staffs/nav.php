<?php
/**
 * The whole menu of the staff (teacher) portal, in one place (see includes/ui.php).
 * Addresses are written from the staffs/ folder.
 */
require_once __DIR__ . '/../includes/online-classes.php';
require_once __DIR__ . '/../includes/lesson-library-on.php';
return [
    'home' => 'academics/index.php',

    'tabs' => [
        ['label' => 'Today', 'icon' => 'home', 'href' => 'academics/index.php'],
        ['label' => 'Classes', 'icon' => 'users', 'href' => 'academics/classes.php',
         'match' => ['academics/class-pages.php', 'academics/students.php', 'academics/student.php', 'academics/subjects.php', 'academics/mark_attendance.php', 'academics/view_attendance.php', 'academics/attendance-register.php', 'academics/timetable.php']],
        ['label' => 'Marks', 'icon' => 'check-circle', 'href' => 'assessments/index.php', 'match' => ['assessments/']],
        ['label' => 'Messages', 'icon' => 'mail', 'href' => 'academics/messages.php', 'badge' => 'all_messages', 'match' => ['academics/message-class.php']],
    ],

    // The Control Panel (the grid button in the top bar): name, icon, address, section it stands for.
    'panel' => [
        ['Academics', 'award', 'academics/index.php', 'academics'],
        ['Assessments', 'check-square', 'assessments/index.php', 'assessments'],
        ['E-learning', 'book-open', 'resources/index.php', 'learning'],
        ['Messages', 'mail', 'academics/messages.php', 'messages'],
        ['Profile', 'user', 'profile/index.php', 'profile'],
    ],

    'modules' => [
        'academics' => ['label' => 'Academics', 'icon' => 'award', 'menu' => [
            ['label' => 'Dashboard', 'href' => 'academics/index.php', 'icon' => 'grid'],
            ['heading' => 'My teaching'],
            ['label' => 'My Students', 'href' => 'academics/students.php', 'icon' => 'users',
             'match' => ['academics/student.php', 'academics/manage_parents.php', 'academics/message-parent.php']],
            ['label' => 'My Subjects', 'href' => 'academics/subjects.php', 'icon' => 'server'],
            ['label' => 'My Classes', 'href' => 'academics/classes.php', 'icon' => 'home', 'match' => ['academics/class-pages.php']],
            ['label' => 'My Timetable', 'href' => 'academics/timetable.php', 'icon' => 'clock'],
            ['label' => 'Mark Student Attendance', 'href' => 'academics/mark_attendance.php', 'icon' => 'calendar', 'match' => ['academics/view_attendance.php']],
            ['label' => 'Attendance register', 'href' => 'academics/attendance-register.php', 'icon' => 'file-text'],
            ...sp_school_menu($GLOBALS['pdo'] ?? null, 'staffs', 'academics', (int) ($GLOBALS['user_id'] ?? 0)),
            ['heading' => 'Whole school'],
            ['label' => 'All Students', 'href' => 'academics/all-students.php', 'icon' => 'users'],
            ['label' => 'All Subjects', 'href' => 'academics/all-subjects.php', 'icon' => 'server'],
            ['label' => 'All Classes', 'href' => 'academics/all-classes.php', 'icon' => 'home'],
        ]],

        'assessments' => ['label' => 'Assessments', 'icon' => 'check-circle', 'menu' => [
            ['heading' => 'Marks'],
            ['label' => 'Enter marks by subject', 'href' => 'assessments/index.php', 'icon' => 'check-circle',
             'match' => ['assessments/subjects.php', 'assessments/subject-assessment.php']],
            ['label' => 'Enter marks by pupil', 'href' => 'assessments/classes.php', 'icon' => 'user-check',
             'match' => ['assessments/students.php', 'assessments/student-assessment.php']],
            ['label' => 'Missing marks', 'href' => 'assessments/missing-marks.php', 'icon' => 'alert-circle'],
            ['heading' => 'Results'],
            ['label' => 'Class remarks', 'href' => 'assessments/class-remarks.php', 'icon' => 'message-square'],
            ['label' => 'Remarks and results', 'href' => 'assessments/add-remarks.php', 'icon' => 'edit-3',
             'match' => ['assessments/student-remark.php', 'assessments/compile.php', 'assessments/print.php']],
            ['label' => 'Behaviour and skills', 'href' => 'assessments/ratings.php', 'icon' => 'star'],
            ['label' => 'Print results', 'href' => 'assessments/print-results.php', 'icon' => 'printer'],
            ['label' => 'Past Results', 'href' => 'assessments/past-results.php', 'icon' => 'tool',
             'match' => ['assessments/past-students.php', 'assessments/past-subjects.php', 'assessments/past-student-assessment.php', 'assessments/past-subject-assessment.php']],
        ]],

        'learning' => ['label' => 'E-learning', 'icon' => 'book-open', 'menu' => [
            ['heading' => 'Teaching'],
            ['label' => 'Lesson notes', 'href' => 'academics/lesson-notes.php', 'icon' => 'book'],
            ...lib_menu($GLOBALS['pdo'] ?? null, 'academics/lesson-library.php'),
            ['label' => 'Scheme of work', 'href' => 'academics/scheme.php', 'icon' => 'calendar'],
            ['label' => 'Curriculum', 'href' => 'academics/curriculum.php', 'icon' => 'layers',
             'match' => ['academics/nigerian-curriculum.php', 'academics/view-plan.php', 'academics/view-content.php', 'curriculum/',
                         'resources/curriculum.php', 'resources/nigerian-curriculum.php', 'resources/view-plan.php', 'resources/view-content.php']],
            ...oc_menu($GLOBALS['pdo'] ?? null, 'academics/online-classes.php'),
            ['heading' => 'Materials'],
            ['label' => 'Learning materials', 'href' => 'resources/index.php', 'icon' => 'folder', 'match' => ['assessments/materials.php', 'resources/file.php']],
            ['label' => 'Add material', 'href' => 'resources/upload.php', 'icon' => 'plus'],
            ['heading' => 'Homework'],
            ['label' => 'Assignments', 'href' => 'assessments/assignments.php', 'icon' => 'clipboard'],
            ...sp_school_menu($GLOBALS['pdo'] ?? null, 'staffs', 'learning', (int) ($GLOBALS['user_id'] ?? 0)),
        ]],

        'messages' => ['label' => 'Messages', 'icon' => 'mail', 'badge' => 'all_messages', 'menu' => [
            ['label' => 'Inbox', 'href' => 'academics/messages.php', 'icon' => 'inbox']
                + (($GLOBALS['pdo'] ?? null) instanceof PDO && sp_feature($GLOBALS['pdo'], 'messages') ? ['badge' => 'messages'] : []),
            ['label' => 'Message a class', 'href' => 'academics/message-class.php', 'icon' => 'send'],
            ...sp_school_menu($GLOBALS['pdo'] ?? null, 'staffs', 'messages'),
            ['label' => 'Help Requests', 'href' => 'academics/support.php', 'icon' => 'life-buoy'],
        ]],

        'profile' => ['label' => 'My account', 'short' => 'Account', 'icon' => 'user', 'foot' => true, 'menu' => [
            ['label' => 'Overview', 'href' => 'profile/index.php', 'icon' => 'grid'],
            ['label' => 'My Profile', 'href' => 'profile/profile.php', 'icon' => 'user'],
            ['label' => 'Edit Profile', 'href' => 'profile/edit_profile.php', 'icon' => 'edit-3'],
            ['label' => 'Change Password', 'href' => 'change-password.php', 'icon' => 'lock'],
            ['heading' => 'Work'],
            ['label' => 'My Attendance', 'href' => 'profile/my_attendance.php', 'icon' => 'calendar'],
            ['label' => 'Request Leave', 'href' => 'profile/request_leave.php', 'icon' => 'sun'],
            ['label' => 'My Penalties', 'href' => 'profile/penalties.php', 'icon' => 'alert-triangle'],
            ['label' => 'My Payslips', 'href' => 'profile/payslips.php', 'icon' => 'credit-card', 'match' => ['profile/payslip.php']],
        ]],
    ],

    'user' => [
        ['label' => 'My profile', 'href' => 'profile/index.php', 'icon' => 'user'],
        ['label' => 'Edit profile', 'href' => 'profile/edit_profile.php', 'icon' => 'edit-3'],
        ['label' => 'Change password', 'href' => 'change-password.php', 'icon' => 'lock'],
    ],
    'logout' => 'logout.php',
];
