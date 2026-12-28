<?php
// SMS delivery reports from BulkSMSNigeria (callback_url set on each send).
// Public URL (no login): its webhooks are not signed, so the URL carries a secret
// made from the API token. One POST per number: message_id, recipient, delivery_status.
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/channels.php';
require_once __DIR__ . '/../../includes/messages.php';

header('Content-Type: application/json');
$secret = sms_webhook_secret();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $secret === '' || !hash_equals($secret, (string) ($_GET['secret'] ?? ''))) {
    http_response_code(403);
    echo '{"ok":false}';
    exit;
}
$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) {
    $in = $_POST;
}
$d = is_array($in['data'] ?? null) ? $in['data'] + $in : $in;
$mid = trim((string) ($d['message_id'] ?? ''));
$phone = chan_phone('+' . ltrim((string) ($d['recipient'] ?? ''), '+'));
$raw = (string) ($d['delivery_status'] ?? '');
$n = 0;
if ($mid !== '' && $phone !== '' && $raw !== '') {
    try {
        if (demo_site() && demo_on()) { // the school's own data is set aside
            http_response_code(503);
            exit;
        }
        $status = sms_status_map($raw);
        if ($status !== 'accepted') {
            $n = msg_delivery_update(create_pdo(), 'sms', $mid, $phone, $status, $status === 'failed' ? $raw : '');
        }
    } catch (Throwable $e) {
        error_log('webhooks/sms: ' . $e->getMessage());
        http_response_code(500);
        echo '{"ok":false}';
        exit;
    }
}
echo json_encode(['ok' => true, 'updated' => $n]);
