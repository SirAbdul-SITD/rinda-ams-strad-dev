<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/fee-plan.php';

header('Content-Type: application/json');
echo json_encode(fee_plan_add($pdo, 'breakfast_fees', $user_id));
