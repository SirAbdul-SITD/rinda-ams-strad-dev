<?php
// Keeps what a teacher is typing in a lesson note (sent by ui/note-draft.js). Changes no lesson note.
// Rules: includes/lesson-note-draft.php. Answers {ok, how, key, ver, was, note_id, status, at} or {ok: false, error}.
require('../settings.php');
require_once __DIR__ . '/../../includes/lesson-notes-ui.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$say = static function (array $a, int $code = 200): void {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $say(['ok' => false, 'error' => 'Open the lesson note page.'], 405);
}
// Somebody else signed in on this device since: their account never takes this text.
if (!hash_equals(lnd_ui_who(['id' => (int) $user_id]), is_string($_POST['me'] ?? null) ? $_POST['me'] : '')) {
    $say(['ok' => false, 'out' => true], 403);
}
if (!hash_equals(ln_ui_csrf(), is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
    $say(['ok' => false, 'token' => ln_ui_csrf()], 419); // signed in again in another window: the page tries once more
}
session_write_close();
try {
    ln_ensure($pdo);
    $say(['ok' => true] + lnd_keep($pdo, $_POST, (int) $user_id));
} catch (PDOException $e) {
    error_log('lesson note draft: ' . $e->getMessage());
    $say(['ok' => false, 'wait' => true], 503);
} catch (RuntimeException $e) {
    $say(['ok' => false, 'error' => $e->getMessage()], 422);
}
