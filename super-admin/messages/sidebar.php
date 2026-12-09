<?php
// Messages module sidebar. Only Messages pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid',
     'match' => ['choose-templates.php', 'compile-message.php', 'compile-notification.php',
                 'parent-message.php', 'parent-notification.php', 'teacher-notification.php',
                 'staff-notification.php', 'student-notification.php',
                 'compose.php', 'teacher-message.php', 'staff-message.php', 'student-message.php']],

    ['heading' => 'Send'],
    ['label' => 'Send Notification', 'href' => 'notification-select.php', 'icon' => 'navigation'],
    ['label' => 'Live Chat', 'href' => 'chat-select.php', 'icon' => 'message-circle'],

    ['heading' => 'Contacts'],
    ['label' => 'Parents', 'href' => 'parent-contacts.php', 'icon' => 'users'],
    ['label' => 'Teachers', 'href' => 'teacher-contacts.php', 'icon' => 'user-check'],
    ['label' => 'Staff', 'href' => 'staff-contacts.php', 'icon' => 'briefcase'],
    ['label' => 'Students', 'href' => 'student-contacts.php', 'icon' => 'smile'],

    ['heading' => 'Support'],
    ['label' => 'Support Tickets', 'href' => 'support-tickets.php', 'icon' => 'life-buoy'],
]);
