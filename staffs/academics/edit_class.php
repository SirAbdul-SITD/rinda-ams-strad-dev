<?php
declare(strict_types=1);

require('../settings.php');

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method'], 405);
}

// CSRF: the calling page must send csrf_token.
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// The logged-in teacher, recorded as modified_by.
$user = (int) $user_id;

$classId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$newName = is_string($_POST['newName'] ?? null) ? trim($_POST['newName']) : '';
if ($classId === false || $newName === '') {
    respond(['success' => false, 'message' => 'Invalid request.'], 422);
}

try {
    $stmt = $pdo->prepare("SELECT section_id FROM classes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $classId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        respond(['success' => false, 'message' => 'Class not found.'], 404);
    }

    // Duplicate check within the same section (not counting this class itself)
    $dup = $pdo->prepare("SELECT 1 FROM classes WHERE section_id = :section_id AND id <> :id AND LOWER(TRIM(class)) = LOWER(TRIM(:class)) LIMIT 1");
    $dup->execute([':section_id' => (int) $row['section_id'], ':id' => $classId, ':class' => $newName]);
    if ($dup->fetchColumn()) {
        respond(['success' => false, 'message' => 'A class with the same name already exists in this section.'], 409);
    }

    $upd = $pdo->prepare("UPDATE classes SET class = :class, modified_by = :user WHERE id = :id");
    $upd->execute([':class' => $newName, ':user' => $user, ':id' => $classId]);

    respond(['success' => true, 'message' => 'Class name updated successfully.']);
} catch (Throwable $e) {
    error_log('[staffs edit_class.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}
