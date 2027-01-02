<?php
/**
 * The whole menu of the parent portal, in one place (see includes/ui.php).
 * Addresses are written from the parent/ folder. Parents get one simple list, no module strip.
 */
require_once __DIR__ . '/own-islamiyyah.php';
require_once __DIR__ . '/../../includes/online-classes.php';
// Islamiyyah shows only at schools that offer it.
$islamiyyahMenu = islamiyyah_in_menu($GLOBALS['pdo'] ?? null, (int) ($GLOBALS['user_id'] ?? 0))
    ? [['label' => 'Islamiyyah', 'href' => 'dashboard/islamiyyah.php', 'icon' => 'moon', 'match' => ['dashboard/subscribe-islamiyyah.php']]]
    : [];

// Class pages (Settings > Classroom), when the school lets parents read them.
require_once __DIR__ . '/../../includes/classroom.php';
$classPages = [];
if (($GLOBALS['pdo'] ?? null) instanceof PDO && !empty($GLOBALS['user_id'])) {
    try {
        $classPages = cr_menu($GLOBALS['pdo'], 'dashboard/class-pages.php', cr_parent_classes($GLOBALS['pdo'], (int) $GLOBALS['user_id']));
    } catch (Throwable $e) {
        error_log('parent class pages: ' . $e->getMessage());
    }
    foreach ($classPages as &$x) {
        $x['label'] = 'Class pages';
    }
    unset($x);
}

return [
    'home' => 'dashboard/index.php',

    'tabs' => [
        ['label' => 'Home', 'icon' => 'home', 'href' => 'dashboard/index.php', 'match' => ['dashboard/student.php', 'dashboard/students.php']],
        ['label' => 'Results', 'icon' => 'award', 'href' => 'dashboard/past-results.php', 'match' => ['dashboard/results.php', 'dashboard/perfomance.php']],
        ['label' => 'Fees', 'icon' => 'credit-card', 'href' => 'dashboard/invoices.php', 'match' => ['dashboard/invoice.php', 'dashboard/receipt.php', 'dashboard/family-receipt.php', 'dashboard/i-have-paid.php']],
        ['label' => 'Messages', 'icon' => 'mail', 'href' => 'dashboard/messages.php', 'badge' => 'messages'],
    ],

    // The Control Panel (the grid button in the top bar): name, icon, address, pages it stands for.
    'panel' => [
        ['Dashboard', 'home', 'dashboard/index.php', ['dashboard/index.php', 'dashboard/students.php', 'dashboard/student.php']],
        ['Results', 'award', 'dashboard/past-results.php', ['dashboard/past-results.php', 'dashboard/results.php']],
        ['Fees', 'file-text', 'dashboard/invoices.php', ['dashboard/invoices.php', 'dashboard/invoice.php']],
        ['Messages', 'mail', 'dashboard/messages.php', ['dashboard/messages.php']],
        ['Homework', 'book-open', 'dashboard/assignments.php', ['dashboard/assignments.php', 'dashboard/materials.php']],
        ['Store', 'shopping-bag', 'dashboard/store.php', ['dashboard/store.php', 'dashboard/basket.php', 'dashboard/orders.php', 'dashboard/cancel-order.php']],
    ],

    'modules' => [
        'dashboard' => ['label' => '', 'icon' => 'home', 'menu' => [
            ['label' => 'Home', 'href' => 'dashboard/index.php', 'icon' => 'home', 'match' => ['dashboard/student.php', 'dashboard/students.php']],
            ['label' => 'Messages', 'href' => 'dashboard/messages.php', 'icon' => 'mail', 'badge' => 'messages'],
            ['label' => 'Fees', 'href' => 'dashboard/invoices.php', 'icon' => 'credit-card', 'match' => ['dashboard/invoice.php', 'dashboard/receipt.php', 'dashboard/family-receipt.php']],
            ['label' => 'I have paid', 'href' => 'dashboard/i-have-paid.php', 'icon' => 'check-circle'],
            ['heading' => 'Learning'],
            ['label' => 'Results', 'href' => 'dashboard/past-results.php', 'icon' => 'award', 'match' => ['dashboard/results.php', 'dashboard/perfomance.php']],
            ['label' => 'Homework', 'href' => 'dashboard/assignments.php', 'icon' => 'clipboard'],
            ['label' => 'Learning Materials', 'href' => 'dashboard/materials.php', 'icon' => 'folder'],
            ...$classPages,
            ...oc_menu($GLOBALS['pdo'] ?? null, 'dashboard/online-classes.php'),
            ['label' => 'Timetable', 'href' => 'dashboard/timetable.php', 'icon' => 'clock'],
            ['label' => 'Attendance', 'href' => 'dashboard/attendance.php', 'icon' => 'check-square'],
            ['label' => 'School events', 'href' => 'dashboard/timeline.php', 'icon' => 'calendar'],
            ['heading' => 'Services'],
            ['label' => 'Breakfast', 'href' => 'dashboard/breakfast.php', 'icon' => 'coffee', 'match' => ['dashboard/subscribe-breakfast.php']],
            ['label' => 'Lunch', 'href' => 'dashboard/lunch.php', 'icon' => 'sun', 'match' => ['dashboard/subscribe-lunch.php']],
            ['label' => 'School shuttle', 'href' => 'dashboard/shuttle.php', 'icon' => 'truck', 'match' => ['dashboard/subscribe-shuttle.php']],
            ...$islamiyyahMenu,
            ['label' => 'Learning support plan (IEP)', 'href' => 'dashboard/iep.php', 'icon' => 'star', 'match' => ['dashboard/subscribe-iep.php']],
            ['label' => 'Support teacher (Shadow)', 'href' => 'dashboard/shadow.php', 'icon' => 'user-check', 'match' => ['dashboard/subscribe-shadow.php']],
            ['heading' => 'Store'],
            ['label' => 'Store', 'href' => 'dashboard/store.php', 'icon' => 'shopping-cart', 'match' => ['dashboard/basket.php']],
            ['label' => 'Orders', 'href' => 'dashboard/orders.php', 'icon' => 'shopping-bag', 'match' => ['dashboard/cancel-order.php']],
            ['heading' => 'More'],
            ['label' => 'Application', 'href' => 'dashboard/application.php', 'icon' => 'file-plus',
             'match' => ['dashboard/applications.php', 'dashboard/apply.php', 'dashboard/application-status.php']],
            ['label' => 'Help & Support', 'href' => 'dashboard/support.php', 'icon' => 'life-buoy'],
            ['label' => 'Link a child', 'href' => 'dashboard/link-child.php', 'icon' => 'user-plus'],
            ['label' => 'My details', 'href' => 'dashboard/my-details.php', 'icon' => 'user'],
            ['label' => 'Change Password', 'href' => 'change-password.php', 'icon' => 'lock'],
        ]],
    ],

    'user' => [
        ['label' => 'My details', 'href' => 'dashboard/my-details.php', 'icon' => 'user'],
        ['label' => 'Change password', 'href' => 'change-password.php', 'icon' => 'lock'],
    ],
    'logout' => 'logout.php',
];
