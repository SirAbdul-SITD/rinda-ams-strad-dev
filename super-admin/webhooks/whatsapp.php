<?php
// WhatsApp webhook from Meta (App Dashboard > WhatsApp > Configuration, field "messages").
// GET = Meta checking the URL with the verify token. POST (signed with the app secret) =
// delivery reports (sent, delivered, read, failed) and messages people send to the school,
// which go into Help & Support tickets (includes/message-send.php, msg_wa_inbound).
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/channels.php';
require_once __DIR__ . '/../../includes/messages.php';
require_once __DIR__ . '/../../includes/school-info.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = wa_verify_token();
    if (($_GET['hub_mode'] ?? '') === 'subscribe' && $token !== '' && hash_equals($token, (string) ($_GET['hub_verify_token'] ?? ''))) {
        header('Content-Type: text/plain');
        echo preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($_GET['hub_challenge'] ?? ''));
        exit;
    }
    http_response_code(403);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$body = (string) file_get_contents('php://input');
$secret = wa_app_secret();
$sig = (string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
if ($secret === '' || !hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $sig)) {
    if ($secret === '') {
        error_log('webhooks/whatsapp: WHATSAPP_APP_SECRET is not set in .env, delivery report ignored.');
    }
    http_response_code(401);
    exit;
}
$in = json_decode($body, true);
try {
    $pdo = create_pdo();
    if (demo_on()) { // the school's own data is set aside: Meta tries again later
        http_response_code(503);
        exit;
    }
    foreach ((array) ($in['entry'] ?? []) as $entry) {
        foreach ((array) ($entry['changes'] ?? []) as $change) {
            if (!empty($change['value']['messages'])) {
                require_once __DIR__ . '/../../includes/message-send.php';
                $SCH = $SCH ?? school_info($pdo);
                foreach ((array) $change['value']['messages'] as $m) {
                    try {
                        msg_wa_inbound($pdo, $SCH, (array) $m, (array) ($change['value']['contacts'] ?? []));
                    } catch (Throwable $e) {
                        error_log('webhooks/whatsapp inbound: ' . $e->getMessage());
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                    }
                }
            }
            foreach ((array) ($change['value']['statuses'] ?? []) as $s) {
                $status = (string) ($s['status'] ?? '');
                $err = '';
                if ($status === 'failed') {
                    $e = $s['errors'][0] ?? [];
                    $err = trim(($e['code'] ?? '') . ' ' . ($e['title'] ?? $e['message'] ?? '') . (isset($e['error_data']['details']) ? ': ' . $e['error_data']['details'] : ''));
                }
                if ($status === 'played') {
                    $status = 'read';
                }
                msg_delivery_update($pdo, 'whatsapp', (string) ($s['id'] ?? ''), null, $status, $err);
            }
        }
    }
} catch (Throwable $e) {
    error_log('webhooks/whatsapp: ' . $e->getMessage());
    http_response_code(500);
    exit;
}
http_response_code(200);
echo 'ok';
