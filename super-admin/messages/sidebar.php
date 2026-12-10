<?php
// Messages module sidebar. Only Messages pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Send'],
    ['label' => 'Send a message', 'href' => 'compose.php', 'icon' => 'send',
     'match' => ['teacher-message.php', 'staff-message.php', 'student-message.php',
                 'teacher-notification.php', 'staff-notification.php', 'student-notification.php']],
    ['label' => 'Templates', 'href' => 'choose-templates.php', 'icon' => 'file-text'],
    ['label' => 'Sent messages', 'href' => 'sent.php', 'icon' => 'inbox'],

    ['heading' => 'Contacts'],
    ['label' => 'Parents', 'href' => 'parent-contacts.php', 'icon' => 'users'],
    ['label' => 'Teachers', 'href' => 'teacher-contacts.php', 'icon' => 'user-check'],
    ['label' => 'Staff', 'href' => 'staff-contacts.php', 'icon' => 'briefcase'],
    ['label' => 'Students', 'href' => 'student-contacts.php', 'icon' => 'smile'],

    ['heading' => 'Support'],
    ['label' => 'Support Tickets', 'href' => 'support-tickets.php', 'icon' => 'life-buoy'],
]);
