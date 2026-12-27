<?php
// What the report card builder saves to and reads from (JSON).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!admin_can($pdo, 'result_format')) {
    rf_say(['success' => false, 'message' => 'You are not allowed to change result formats.'], 403);
}
rf_draft_answer($pdo, 'admin', trim((string) ($full_name ?? '')) ?: 'School office', (int) $user_id);
