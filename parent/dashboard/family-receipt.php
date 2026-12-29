<?php
// Fees > Receipt of one payment for several fees. Only the parent who paid may open it.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/family-receipt.php';
require_once __DIR__ . '/../../includes/notices.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$g = $id > 0 ? fee_family_load($pdo, $id) : null;
if (!$g || (int) $g['parent_id'] !== (int) $user_id) {
    header('Location: invoices.php');
    exit;
}
// Its line in the bell is read now.
try {
    $pdo->prepare("UPDATE app_notices SET read_at = ? WHERE who = 'parent' AND user_id = ? AND kind = 'fees' AND ref = ? AND read_at IS NULL")
        ->execute([date('Y-m-d H:i:s'), (int) $user_id, 'family' . $id]);
    unset($_SESSION['parent_notif_cache']);
} catch (Throwable $e) {
    // no notice was ever made here
}
// A child who was taken off this account since is not named any more.
$kids = array_keys(fee_family_children($pdo, (int) $user_id));
$back = is_string($_GET['from'] ?? null) && ctype_digit($_GET['from']) ? 'invoice.php?child=' . $_GET['from'] : 'invoices.php';
family_receipt_render($g, $SCH, school_logo_src('../assets/images/logo.jpg'), $back,
    ['hide' => array_values(array_diff(array_map('intval', array_column($g['lines'], 'student_id')), $kids))]);
