<?php
// Assessments > Missing marks: which pupils miss which C.A. or exam, and a reminder to the teacher (includes/marks-missing-ui.php).
require_once '../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/marks-missing-ui.php';
$mm = marks_missing_page($pdo, 'admin', (int) $user_id, $full_name, $SCH);
$pageTitle = 'Missing marks';
require __DIR__ . '/../includes/page-top.php';
echo marks_missing_html($mm);
require __DIR__ . '/../includes/page-bottom.php';
