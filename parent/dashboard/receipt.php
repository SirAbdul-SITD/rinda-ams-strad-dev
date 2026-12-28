<?php
// Fees > Receipt: printable receipt for one of the parent's own children's paid invoices.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-receipt.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$inv = fee_receipt_load($pdo, (int) ($_GET['id'] ?? 0));
$own = false;
if ($inv) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM parent_student WHERE parent_id = ? AND student_id = ? AND status = 1');
    $stmt->execute([$user_id, (int) $inv['student_id']]);
    $own = (bool) $stmt->fetchColumn();
}
if (!$inv || !$own || !fee_receipt_available($inv)) {
    header('Location: invoices.php');
    exit;
}
fee_receipt_render($inv, $SCH, school_logo_src('../assets/images/logo.jpg'), 'invoices.php');
