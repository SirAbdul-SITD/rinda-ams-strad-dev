<?php
// Handler side of csrf-js.php: refuse a request that doesn't carry this
// session's token. Call after settings.php (which starts the session).
function csrf_ok(): bool
{
    $sent = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    $real = (string) ($_SESSION['csrf_token'] ?? '');
    return $_SERVER['REQUEST_METHOD'] === 'POST' && $real !== '' && hash_equals($real, $sent);
}

/**
 * When the browser sent more than this server takes in one request (PHP's post_max_size),
 * PHP hands the page an empty form: no token and no file. Returns that limit in words
 * (e.g. "8 MB") in that case, else ''.
 */
function csrf_post_too_large(): string
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST) || !empty($_FILES)) {
        return '';
    }
    $raw = trim((string) ini_get('post_max_size'));
    $max = (int) $raw; // "8M" -> 8
    $unit = strtoupper(substr($raw, -1));
    $max *= $unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1));
    if ($max <= 0 || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) <= $max) {
        return '';
    }
    return $max >= 1048576 ? round($max / 1048576, 1) . ' MB' : max(1, (int) round($max / 1024)) . ' KB';
}

/** Stop with a JSON error unless the token is valid. */
function csrf_require_json(): void
{
    if (!csrf_ok()) {
        // An upload above the server's limit arrives empty: say that, not "session expired".
        $limit = csrf_post_too_large();
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($limit !== '' ? 413 : 419);
        }
        if ($limit !== '') {
            $tooLarge = 'That upload is too large: this server accepts at most ' . $limit . ' at a time. Please choose a smaller file and try again.';
            // "error" is the key the drag-and-drop upload boxes show.
            echo json_encode(['success' => false, 'status' => 'error', 'message' => $tooLarge, 'error' => $tooLarge]);
            exit;
        }
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
}
