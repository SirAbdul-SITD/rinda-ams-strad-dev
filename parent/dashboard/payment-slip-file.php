<?php
// The picture or PDF of a payment slip: only for the parent who sent it.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/payment-slips.php';

$slip = slip_get($pdo, is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0);
slip_file_send($slip && (int) $slip['parent_id'] === (int) $user_id ? $slip : null);
