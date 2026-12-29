<?php
// Saves an answer the student is still typing. It is not handed in, and only this student can read it (includes/homework-work.php).
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/daily-lib.php';

$say = static function (array $d, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
$text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $say(['message' => 'Nothing to save.'], 405);
}
if (!csrf_ok()) { // the right token goes back, so that a page still open after signing in again can go on; other websites cannot read this
    $say(['message' => 'Please try again.', 'token' => (string) $_SESSION['csrf_token']], 419);
}
if ($text('who') !== (string) $user_id) { // the page is still open from somebody else who used this phone
    $say(['message' => 'Another student is signed in now.'], 403);
}
asg_ensure($pdo);
$id = (int) $text('id');
try {
    $row = daily_homework($pdo, $student, $id);
    if (!$row) {
        $say(['message' => 'That homework is not available any more.'], 404);
    }
    $d = hw_draft_save($pdo, $row, $user_id, $text('answer'), $text('stamp'), $text('seen'), $text('force') === '1');
    if ($d['state'] === 'saved') {
        unset($_SESSION['hw_draft'][$id]['answer']); // newer than what a refused hand-in left
    }
    if (isset($d['saved_at'])) {
        $d['at'] = date(substr($d['saved_at'], 0, 10) === date('Y-m-d') ? 'g:ia' : 'j M, g:ia', strtotime($d['saved_at']));
    }
    $say($d);
} catch (PDOException $e) {
    error_log('homework draft: ' . $e->getMessage());
    $say(['message' => ''], 500);
} catch (RuntimeException $e) {
    $say(['message' => $e->getMessage()], 422);
}
