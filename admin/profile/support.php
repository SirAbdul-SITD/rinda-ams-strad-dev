<?php
// Admin portal > Help requests: ask school management something and follow the reply.
// Shared with the staff portal: includes/support-tickets-ui.php.
require('../settings.php');
require_once __DIR__ . '/../../includes/support-tickets-ui.php';
$supViewer = ['id' => (int) $user_id, 'name' => (string) $full_name, 'email' => (string) ($_SESSION['email'] ?? ''), 'self' => 'support.php'];
$sup = support_staff_page($pdo, $supViewer, $SCH);
$pageTitle = 'Help requests';
$sidebarFile = __DIR__ . '/sidebar.php';
require __DIR__ . '/../includes/page-top.php';
echo support_staff_html($sup, $supViewer);
require __DIR__ . '/../includes/page-bottom.php';
