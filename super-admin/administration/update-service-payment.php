<?php
// The old address behind "Paid" and "Unpaid" of a school service (update-lunch-payment.php and the like set $kind and include this).
// The pages use service-payment.php now. Kept for whoever still calls it, with the same rules: the payments and their history are saved too.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/service-pay.php';

if (!isset($kind) || !is_string($kind)) { // opened directly
    header('Location: index.php');
    exit;
}
header('Content-Type: application/json; charset=utf-8');
$id = $_POST[$kind . '-id'] ?? $_POST['id'] ?? 0;
$id = is_scalar($id) ? (int) $id : 0;
$status = $_POST['status'] ?? '';
$say = static function (bool $ok, string $message): void {
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
};
if (!csrf_ok() || $id <= 0 || !in_array($status, ['Paid', 'Unpaid'], true)) {
    $say(false, 'Invalid request');
}
if (!($it = service_item($pdo, $kind, $id))) {
    $say(false, 'Subscription ID does not exist');
}
if (($status === 'Paid') === $it['settled'] && ($it['settled'] || $it['paid'] <= 0)) {
    $say(false, 'Payment status already set to ' . $status);
}
$who = ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name];
$r = $status === 'Paid'
    ? service_pay($pdo, $kind, $id, ['quick' => true, 'paid_on' => date('Y-m-d'), 'note' => 'Marked as paid in full', 'key' => bin2hex(random_bytes(12))], $who)
    : service_void($pdo, $kind, $id, 'all', 'Marked as unpaid by the school', $who);
if ($r['ok'] && $r['amount'] > 0) {
    service_pay_tell($pdo, $SCH, $kind, $id, $r, true);
}
$say($r['ok'], $r['message']);
