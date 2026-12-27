<?php
// What the report card builder saves to and reads from (JSON).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
rf_draft_answer($pdo, 'super-admin', trim((string) ($full_name ?? '')) ?: 'School office', (int) $user_id);
