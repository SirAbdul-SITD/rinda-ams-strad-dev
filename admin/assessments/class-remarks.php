<?php
// Assessments > Class remarks: remarks and days present of a whole class, one page (includes/class-remarks-ui.php).
require_once '../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/class-remarks-ui.php';
$cr = class_remarks_page($pdo, 'admin', (int) $user_id, $full_name);
$pageTitle = 'Class remarks';
require __DIR__ . '/../includes/page-top.php';
echo class_remarks_html($cr);
require __DIR__ . '/../includes/page-bottom.php';
