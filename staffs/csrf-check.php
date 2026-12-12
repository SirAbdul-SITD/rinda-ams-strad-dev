<?php
// Handler side of csrf-js.php: refuse a request that doesn't carry this
// session's token. Call after settings.php (which starts the session).
function csrf_ok(): bool
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    $real = (string) ($_SESSION['csrf_token'] ?? '');
    return $_SERVER['REQUEST_METHOD'] === 'POST' && $real !== '' && hash_equals($real, $sent);
}

/** Stop with a JSON error unless the token is valid. */
function csrf_require_json(): void
{
    if (!csrf_ok()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(419);
        }
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
}
