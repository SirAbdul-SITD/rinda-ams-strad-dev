<?php
/**
 * The whole menu of the admin portal, in one place (see includes/ui.php).
 * Addresses are written from the admin/ folder.
 */
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/online-classes.php';
require_once __DIR__ . '/../../includes/classroom.php';
require_once __DIR__ . '/../../includes/lesson-library-on.php';
$canTypes = ($GLOBALS['pdo'] ?? null) instanceof PDO && admin_can($GLOBALS['pdo'], 'assessment_types');
$canGrade = ($GLOBALS['pdo'] ?? null) instanceof PDO && admin_can($GLOBALS['pdo'], 'grading');
$canFormat = ($GLOBALS['pdo'] ?? null) instanceof PDO && admin_can($GLOBALS['pdo'], 'result_format');
$canRelease = ($GLOBALS['pdo'] ?? null) instanceof PDO && admin_can($GLOBALS['pdo'], 'release_results');

return [
    'home' => 'academics/index.php',

    'tabs' => [
        ['label' => 'Home', 'icon' => 'home', 'href' => 'academics/index.php'],
        ['label' => 'Students', 'icon' => 'users', 'href' => 'academics/all-students.php',
         'match' => ['academics/students.php', 'academics/student.php', 'academics/edit_student.php', 'academics/select-student.php', 'academics/disable-student.php',
                     'academics/parents.php', 'academics/parent.php', 'academics/add_parent.php', 'academics/edit_parent.php', 'academics/parent-slips.php', 'academics/parent-requests.php']],
        ['label' => 'Results', 'icon' => 'check-circle', 'href' => 'assessments/index.php', 'match' => ['assessments/']],
        ['label' => 'Lessons', 'icon' => 'book-open', 'href' => 'resources/index.php',
         'match' => ['resources/', 'academics/lesson-notes.php', 'academics/lesson-library.php', 'academics/scheme.php', 'academics/curriculum.php', 'academics/assignments.php', 'academics/online-classes.php', 'academics/tests.php', 'academics/entrance.php', 'academics/practice.php', 'academics/library.php']],
    ],

    // The Control Panel (the grid button in the top bar): name, icon, address, section it stands for.
    'panel' => [
        ['Academics', 'award', 'academics/index.php', 'academics'],
        ['Assessments', 'check-square', 'assessments/index.php', 'assessments'],
        ['E-learning', 'archive', 'resources/index.php', 'resources'],
        ['Profile', 'user', 'profile/index.php', 'profile'],
    ],

    'modules' => [
        'academics' => ['label' => 'Academics', 'icon' => 'award', 'menu' => [
            ['label' => 'Dashboard', 'href' => 'academics/index.php', 'icon' => 'grid'],
            ['heading' => 'My teaching'],
            ['label' => 'My Students', 'href' => 'academics/students.php', 'icon' => 'users'],
            ['label' => 'My Subjects', 'href' => 'academics/subjects.php', 'icon' => 'server'],
            ['label' => 'My Classes', 'href' => 'academics/classes.php', 'icon' => 'home', 'match' => ['academics/message-class.php']],
            ['heading' => 'Whole school'],
            ['label' => 'All Students', 'href' => 'academics/all-students.php', 'icon' => 'users',
             'match' => ['academics/student.php', 'academics/edit_student.php', 'academics/select-student.php', 'academics/attendance.php']],
            ['label' => 'All Subjects', 'href' => 'academics/all-subjects.php', 'icon' => 'server'],
            ['label' => 'Add subjects to classes', 'href' => 'academics/bulk-subjects.php', 'icon' => 'plus-square'],
            ['label' => 'Subject teachers', 'href' => 'academics/bulk-teachers.php', 'icon' => 'user-check'],
            ['label' => 'All Classes', 'href' => 'academics/all-classes.php', 'icon' => 'home', 'match' => ['academics/section.php']],
            ['label' => 'Clubs and groups', 'href' => 'academics/clubs.php', 'icon' => 'layers', 'match' => ['academics/groups.php']],
            ['label' => 'Class Management', 'href' => 'academics/class_management.php', 'icon' => 'fast-forward', 'match' => ['academics/class-move.php']],
            ['label' => 'Timetable', 'href' => 'academics/timetable.php', 'icon' => 'calendar'],
            ['label' => 'Attendance register', 'href' => 'academics/attendance-register.php', 'icon' => 'check-square'],
            ['label' => 'Staff', 'href' => 'academics/staffs.php', 'icon' => 'briefcase', 'match' => ['academics/staff.php']],
            ['label' => 'Manage Parents', 'href' => 'academics/parents.php', 'icon' => 'user-plus',
             'match' => ['academics/parent.php', 'academics/add_parent.php', 'academics/edit_parent.php', 'academics/link-student.php', 'academics/manage_parents.php',
                         'academics/message-parent.php', 'academics/register_parent.php', 'academics/add_student_parent.php']],
            ['label' => 'Requests from parents', 'href' => 'academics/parent-requests.php', 'icon' => 'user-check'],
            ...(($GLOBALS['pdo'] ?? null) instanceof PDO && admin_can($GLOBALS['pdo'], 'edit_parents') ? [['label' => 'Parent sign-in slips', 'href' => 'academics/parent-slips.php', 'icon' => 'key']] : []),
            ['label' => 'Disable Students', 'href' => 'academics/disable-student.php', 'icon' => 'slash'],
            ...sp_school_menu($GLOBALS['pdo'] ?? null, 'admin', 'academics'),
        ]],

        'assessments' => ['label' => 'Assessments', 'icon' => 'check-circle', 'menu' => array_merge([
            ['label' => 'Dashboard', 'href' => 'assessments/index.php', 'icon' => 'grid'],
            ['heading' => 'Marks'],
            ['label' => 'Enter marks by subject', 'href' => 'assessments/subjects.php', 'icon' => 'check-circle', 'match' => ['assessments/subject-assessment.php']],
            ['label' => 'Enter marks by pupil', 'href' => 'assessments/students.php', 'icon' => 'user-check', 'match' => ['assessments/student-assessment.php']],
            ['label' => 'Missing marks', 'href' => 'assessments/missing-marks.php', 'icon' => 'alert-circle'],
            ['label' => 'Assessment Types', 'href' => 'assessments/assessment-types.php', 'icon' => 'sliders'],
        ], $canTypes ? [['label' => 'Copy assessment types', 'href' => 'assessments/copy-types.php', 'icon' => 'copy']] : [], $canGrade ? [['label' => 'Grading', 'href' => 'assessments/grading.php', 'icon' => 'award']] : [], [
            ['heading' => 'Results'],
            ['label' => 'Class remarks', 'href' => 'assessments/class-remarks.php', 'icon' => 'message-square'],
            ['label' => 'Remarks and results', 'href' => 'assessments/add-remarks.php', 'icon' => 'edit-3',
             'match' => ['assessments/student-remark.php', 'assessments/compile.php', 'assessments/print.php']],
            ['label' => 'Broadsheet', 'href' => 'assessments/broadsheet.php', 'icon' => 'grid'],
            ['label' => 'Behaviour and skills', 'href' => 'assessments/ratings.php', 'icon' => 'star'],
            ['label' => 'Print results', 'href' => 'assessments/print-results.php', 'icon' => 'printer'],
        ], $canFormat ? [['label' => 'Result format', 'href' => 'assessments/result-format.php', 'icon' => 'layout', 'match' => ['assessments/result-format-edit.php']]] : [], $canRelease ? [['label' => 'Release Results', 'href' => 'assessments/release-results.php', 'icon' => 'send']] : [], [
            ['label' => 'Edit Past Results', 'href' => 'assessments/past-results.php', 'icon' => 'tool',
             'match' => ['assessments/past-students.php', 'assessments/past-subjects.php', 'assessments/past-student-assessment.php', 'assessments/past-subject-assessment.php']],
        ])],

        'resources' => ['label' => 'E-learning', 'icon' => 'book-open', 'menu' => [
            ['label' => 'Dashboard', 'href' => 'resources/index.php', 'icon' => 'grid'],
            ['heading' => 'Teaching'],
            ['label' => 'Lesson notes', 'href' => 'academics/lesson-notes.php', 'icon' => 'book'],
            ...lib_menu($GLOBALS['pdo'] ?? null, 'academics/lesson-library.php'),
            ['label' => 'Scheme of work', 'href' => 'academics/scheme.php', 'icon' => 'calendar'],
            ['label' => 'Curriculum', 'href' => 'academics/curriculum.php', 'icon' => 'layers',
             'match' => ['academics/nigerian-curriculum.php', 'academics/view-plan.php', 'academics/view-content.php', 'curriculum/']],
            ...oc_menu($GLOBALS['pdo'] ?? null, 'academics/online-classes.php'),
            ...(cr_ready($GLOBALS['pdo'] ?? null) ? [['label' => 'Class pages', 'href' => 'academics/class-pages.php', 'icon' => 'grid']] : []),
            ['heading' => 'Materials'],
            ['label' => 'All materials', 'href' => 'resources/materials.php', 'icon' => 'folder'],
            ['label' => 'Add material', 'href' => 'resources/upload.php', 'icon' => 'plus'],
            ['heading' => 'Homework'],
            ['label' => 'Assignments', 'href' => 'academics/assignments.php', 'icon' => 'clipboard', 'match' => ['academics/assignment-file.php']],
            ...sp_school_menu($GLOBALS['pdo'] ?? null, 'admin', 'learning'),
        ]],

        'profile' => ['label' => 'My account', 'short' => 'Account', 'icon' => 'user', 'foot' => true, 'menu' => [
            ['label' => 'My Profile', 'href' => 'profile/index.php', 'icon' => 'user'],
            ['label' => 'Edit Profile', 'href' => 'profile/edit_profile.php', 'icon' => 'edit-3'],
            ['label' => 'Messages', 'href' => 'profile/messages.php', 'icon' => 'mail', 'badge' => 'messages'],
            ['label' => 'Help requests', 'href' => 'profile/support.php', 'icon' => 'life-buoy'],
            ['heading' => 'My work'],
            ['label' => 'My Attendance', 'href' => 'profile/my_attendance.php', 'icon' => 'calendar'],
            ['label' => 'Request Leave', 'href' => 'profile/request_leave.php', 'icon' => 'sun'],
            ['label' => 'My Payslips', 'href' => 'profile/payslips.php', 'icon' => 'credit-card', 'match' => ['profile/payslip.php']],
            ['label' => 'My Penalties', 'href' => 'profile/penalties.php', 'icon' => 'alert-triangle'],
            ['heading' => 'Security'],
            ['label' => 'Change Password', 'href' => 'change-password.php', 'icon' => 'lock'],
        ]],
    ],

    'user' => [
        ['label' => 'My profile', 'href' => 'profile/index.php', 'icon' => 'user'],
        ['label' => 'Change password', 'href' => 'change-password.php', 'icon' => 'lock'],
    ],
    'logout' => 'logout.php',
];
