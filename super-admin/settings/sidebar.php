<?php
// Settings module sidebar.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'School'],
    ['label' => 'School & Term', 'href' => 'index.php', 'icon' => 'settings'],
    ['label' => 'Academic Years', 'href' => 'sessions.php', 'icon' => 'calendar'],
    ['label' => 'Grading', 'href' => 'grading.php', 'icon' => 'award'],
    ['label' => 'AI drafting', 'href' => 'ai.php', 'icon' => 'zap'],
    ['label' => 'SMS & WhatsApp', 'href' => 'messaging.php', 'icon' => 'message-square'],
    ['label' => 'Email design', 'href' => 'email-design.php', 'icon' => 'mail'],
    ['heading' => 'Access'],
    ['label' => 'Permissions', 'href' => 'permissions.php', 'icon' => 'shield'],
    ['label' => 'Activity Log', 'href' => 'activity-log.php', 'icon' => 'activity'],
    ['heading' => 'Data'],
    ['label' => 'Backup', 'href' => 'backup.php', 'icon' => 'database'],
    ['label' => 'Student photos', 'href' => 'photos.php', 'icon' => 'image'],
    ['label' => 'Database update', 'href' => 'db-update.php', 'icon' => 'refresh-cw'],
]);
