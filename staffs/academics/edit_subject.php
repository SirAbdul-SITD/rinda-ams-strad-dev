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

$subjectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$newName = is_string($_POST['newName'] ?? null) ? trim($_POST['newName']) : '';
if ($subjectId === false || $newName === '') {
    respond(['success' => false, 'message' => 'Invalid request.'], 422);
}

try {
    // A teacher may only rename a subject they teach (the same list "My Subjects" shows).
    $stmt = $pdo->prepare(
        "SELECT s.class_id FROM subjects s
         WHERE s.id = :id AND s.status = 1
           AND (s.assigned = :me OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = :me2))
         LIMIT 1"
    );
    $stmt->execute([':id' => $subjectId, ':me' => $user, ':me2' => $user]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        respond(['success' => false, 'message' => 'Subject not found, or it is not one of your subjects.'], 404);
    }

    // Duplicate check within the same class (not counting this subject itself)
    $dup = $pdo->prepare("SELECT 1 FROM subjects WHERE class_id = :class_id AND id <> :id AND status <> 3 AND LOWER(TRIM(subject)) = LOWER(TRIM(:name)) LIMIT 1");
    $dup->execute([':class_id' => (int) $row['class_id'], ':id' => $subjectId, ':name' => $newName]);
    if ($dup->fetchColumn()) {
        respond(['success' => false, 'message' => 'A subject with the same name already exists in this class.'], 409);
    }

    $upd = $pdo->prepare("UPDATE subjects SET subject = :name, modified_by = :user WHERE id = :id");
    $upd->execute([':name' => $newName, ':user' => $user, ':id' => $subjectId]);

    respond(['success' => true, 'message' => 'Subject name updated successfully.']);
} catch (Throwable $e) {
    error_log('[staffs edit_subject.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}
