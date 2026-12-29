<?php
// Administration > Finance > Family payment > Receipt: to print, and to cancel the whole payment with a reason.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/family-receipt.php';
require_once __DIR__ . '/../../includes/school-logo.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$id = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$g = $id > 0 ? fee_family_load($pdo, $id) : null;
if (!$g) {
    header('Location: family-payment.php');
    exit;
}
$self = 'family-receipt.php?id=' . $id;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = ['ok' => false, 'message' => 'You were away for a while. Nothing was changed. Please try again.'];
    if (csrf_ok()) {
        $r = fee_family_void($pdo, $id, is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '', ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name]);
        if ($r['ok'] && fee_family_tell($pdo, $SCH, $id, !empty($_POST['notify']))) {
            $r['message'] .= ' The parent was emailed.';
        }
    }
    $_SESSION['family_flash'] = ['type' => $r['ok'] ? 'success' : 'error', 'message' => $r['message']];
    header('Location: ' . $self);
    exit;
}
$flash = $_SESSION['family_flash'] ?? null;
unset($_SESSION['family_flash']);

$family = 'family-payment.php?' . ($g['parent_id'] ? 'parent=' . (int) $g['parent_id'] : 'student=' . (int) $g['student_id']);
$below = '';
if (empty($g['voided_at']) && $g['counts'] > 0) {
    require_once __DIR__ . '/../../includes/ask-ui.php';
    $below = ask_head_script('../ui/', (string) @filemtime(__DIR__ . '/../ui/ask.js')) . '<details class="under"' . (($flash['type'] ?? '') === 'error' ? ' open' : '') . '><summary>Cancel this payment</summary>'
        . '<p>Use this only when the payment was recorded by mistake. ' . $h(fee_money($g['counts'])) . ' will be owed again. Nothing is deleted: the receipt stays, marked as cancelled, with your name and the reason. To cancel only one fee, open that invoice or school service and cancel its payment there.</p>'
        . '<form method="post" action="' . $h($self) . '" onsubmit="var b=this.querySelector(\'button\');if(b.disabled||!confirm(\'Cancel the whole payment of ' . $h(fee_money($g['counts'])) . '?\'))return false;b.disabled=true">'
        . '<input type="hidden" name="csrf_token" value="' . $h($_SESSION['csrf_token'] ?? '') . '">'
        . '<label for="reason">Why is it cancelled?' . ($g['parent_id'] ? ' The parent will see this.' : '') . '</label><textarea id="reason" name="reason" rows="2" maxlength="255" required placeholder="e.g. Entered twice by mistake"></textarea>'
        . ($g['parent_id'] ? '<label class="tick"><input type="checkbox" name="notify" value="1" checked> Email the parent that it was cancelled</label>' : '')
        . '<button class="btn bad">Cancel the payment</button></form></details>';
}
family_receipt_render($g, $SCH, school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()), $family, [
    'notice' => $flash['message'] ?? '', 'error' => ($flash['type'] ?? '') === 'error',
    'bar' => '<a class="btn" href="family-payment.php">Record another</a>', 'below' => $below]);
