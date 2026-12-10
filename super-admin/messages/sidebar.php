<?php
// Messages module sidebar. Only Messages pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';
// Send any scheduled messages that are due, after this page has gone to the browser
// (backup for the cron job in cron/send-scheduled-messages.php).
require_once __DIR__ . '/../../includes/message-send.php';
if (isset($pdo)) {
    msg_schedule_tick($pdo, ['name' => ($SCH['name'] ?? '') ?: ($school_name ?? '')] + ($SCH ?? []));
}

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Send'],
    ['label' => 'Send a message', 'href' => 'compose.php', 'icon' => 'send',
     'match' => ['teacher-message.php', 'staff-message.php', 'student-message.php',
                 'teacher-notification.php', 'staff-notification.php', 'student-notification.php']],
    ['label' => 'Templates', 'href' => 'templates.php', 'icon' => 'file-text', 'match' => ['choose-templates.php']],
    ['label' => 'Sent messages', 'href' => 'sent.php', 'icon' => 'inbox'],

    ['heading' => 'Contacts'],
    ['label' => 'Parents', 'href' => 'parent-contacts.php', 'icon' => 'users'],
    ['label' => 'Teachers', 'href' => 'teacher-contacts.php', 'icon' => 'user-check'],
    ['label' => 'Staff', 'href' => 'staff-contacts.php', 'icon' => 'briefcase'],
    ['label' => 'Students', 'href' => 'student-contacts.php', 'icon' => 'smile'],

    ['heading' => 'Support'],
    ['label' => 'Support Tickets', 'href' => 'support-tickets.php', 'icon' => 'life-buoy'],
    ['label' => 'WhatsApp replies', 'href' => 'whatsapp-replies.php', 'icon' => 'message-circle'],
]);
