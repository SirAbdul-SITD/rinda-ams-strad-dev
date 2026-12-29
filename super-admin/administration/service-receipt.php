<?php
// Administration > a school service > Receipt: what was paid for breakfast, lunch, shuttle, IEP or a shadow teacher. ?kind=lunch&id=12
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-receipt.php';
require_once __DIR__ . '/../../includes/service-pay.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$kind = is_string($_GET['kind'] ?? null) && fee_service_table($_GET['kind']) ? $_GET['kind'] : '';
$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$paid = $kind !== '' ? service_receipt($pdo, $kind, $id) : null;
if (!$paid) {
    header('Location: ' . ($kind !== '' ? 'service-payment.php?kind=' . $kind . '&id=' . $id : 'invoices.php'));
    exit;
}
fee_receipt_render($paid, $SCH, school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()), 'service-payment.php?kind=' . $kind . '&id=' . $id);
