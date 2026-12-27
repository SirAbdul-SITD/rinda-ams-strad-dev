<?php
// Admin portal > Messages: every message the school has sent this admin (Messages, HR, help requests).
// Same inbox as the staff portal: includes/message-inbox.php. ?id= opens one and marks it read.
require('../settings.php');
require_once __DIR__ . '/../../includes/message-inbox.php';
$inbox = staff_inbox_page($pdo, (int) $user_id);
$pageTitle = 'Messages';
$sidebarFile = __DIR__ . '/sidebar.php';
require __DIR__ . '/../includes/page-top.php';
echo staff_inbox_html($pdo, $inbox);
require __DIR__ . '/../includes/page-bottom.php';
