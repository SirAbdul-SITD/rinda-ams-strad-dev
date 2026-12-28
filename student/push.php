<?php
// Phone notifications of this portal: turn on, turn off (JSON). See includes/push.php.
require __DIR__ . '/settings.php';
require_once __DIR__ . '/csrf-check.php';
require_once __DIR__ . '/../includes/push.php';
csrf_require_json();
push_reply($pdo, basename(__DIR__), (int) $user_id);
