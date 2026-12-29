<?php
// Adds an academic year from the small window on School & Term, Set up your school and Start next term (includes/academic-year.php).
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/academic-year.php';

$answer = static function (array $a, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sessions.php');
    exit;
}
if (!hash_equals((string) $_SESSION['csrf_token'], is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
    $answer(['ok' => false, 'message' => 'Your session expired. Open this page again and try once more.'], 400);
}
$in = static fn($v): string => is_string($v) ? trim($v) : '';
$terms = [];
foreach (YEAR_TERMS as $t => $_) {
    $terms[$t] = [$in($_POST['term_start'][$t] ?? ''), $in($_POST['term_end'][$t] ?? '')];
}
$start = $in($_POST['start_date'] ?? '');
$end = $in($_POST['end_date'] ?? '');
$made = year_add($pdo, $in($_POST['session'] ?? ''), $start, $end, $terms);
if ($made['error'] !== '') {
    $answer(['ok' => false, 'message' => $made['error']], 422);
}
activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Academic year added', 'settings/add-year.php', $made['name'] . ($start !== '' && $end !== '' ? ", $start to $end" : ''));
unset($_SESSION['attention_cache']);
$saved = [];
try {
    $st = $pdo->prepare('SELECT term_id, start_date, end_date FROM academic_terms WHERE session = ?');
    $st->execute([$made['name']]);
    foreach ($st as $r) {
        $saved[(int) $r['term_id']] = [substr((string) $r['start_date'], 0, 10), substr((string) $r['end_date'], 0, 10)];
    }
} catch (PDOException $e) {
    // no table of terms yet
}
// Pages that load again show this line; School & Term says it itself.
$flash = ['setup' => 'setup_guide_flash', 'next' => 'next_term_flash'][$in($_POST['page'] ?? '')] ?? '';
if ($flash !== '') {
    $_SESSION[$flash] = ['type' => 'success', 'message' => "$made[name] is added."];
}
$answer(['ok' => true, 'name' => $made['name'], 'terms' => (object) $saved, 'next' => year_suggest($pdo)]);
