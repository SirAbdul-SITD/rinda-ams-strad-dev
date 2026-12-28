<?php
// Pictures, signatures and the stamp on report cards (kept in uploads/result-formats, closed to the web).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
rf_image_send($pdo, admin_can($pdo, 'result_format'));
