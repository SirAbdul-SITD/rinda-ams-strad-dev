<?php
// Fees > Receipt of a school service (breakfast, lunch, shuttle, IEP, shadow teacher) of one of the parent's own children. ?kind=lunch&id=12
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../../includes/fee-receipt.php';
require_once __DIR__ . '/../../includes/service-pay.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$kind = is_string($_GET['kind'] ?? null) && fee_service_table($_GET['kind']) ? $_GET['kind'] : '';
$paid = $kind !== '' && is_scalar($_GET['id'] ?? null) ? service_receipt($pdo, $kind, (int) $_GET['id']) : null;
if (!$paid || !parent_owns_student($pdo, $user_id, $paid['student_id'])) {
    header('Location: ' . ($kind !== '' ? $kind . '.php' : 'invoices.php'));
    exit;
}
fee_receipt_render($paid, $SCH, school_logo_src('../assets/images/logo.jpg'), $kind . '.php');
