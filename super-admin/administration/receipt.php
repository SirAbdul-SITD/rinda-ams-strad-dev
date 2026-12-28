<?php
// Administration > Invoices > Receipt: printable receipt for a paid or part-paid fee invoice.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-receipt.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$inv = fee_receipt_load($pdo, (int) ($_GET['id'] ?? 0));
if (!$inv || !fee_receipt_available($inv)) {
    header('Location: invoices.php');
    exit;
}
fee_receipt_render($inv, $SCH, school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()), 'invoices.php');
