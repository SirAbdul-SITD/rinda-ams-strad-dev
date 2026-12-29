<?php
// The picture or PDF of a payment slip, for the office.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/payment-slips.php';

slip_file_send(slip_get($pdo, is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0));
