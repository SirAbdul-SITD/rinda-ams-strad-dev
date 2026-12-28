<?php
// Everything the bell has told this student lately.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/notices.php';
$html = notice_page_html($pdo, 'student', $user_id);
$pageTitle = 'Notifications';
require __DIR__ . '/../includes/page-top.php';
echo $html;
require __DIR__ . '/../includes/page-bottom.php';
