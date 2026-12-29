<?php
// Admin portal > Profile: the signed-in admin's own attendance, month by month. Shared: includes/my-attendance-ui.php.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/my-attendance-ui.php';
hr_ensure($pdo);

$pageTitle = 'My Attendance';
require __DIR__ . '/../includes/page-top.php';
echo my_att_html($pdo, (int) $user_id);
require __DIR__ . '/../includes/page-bottom.php';
