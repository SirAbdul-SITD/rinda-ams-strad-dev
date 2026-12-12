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

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$subject = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($teacher === false || $subject === false) {
    respond(['success' => false, 'message' => 'Missing required parameters.'], 422);
}

try {
    $upd = $pdo->prepare("UPDATE `subjects` SET `assigned` = :teacher_id, `modified_by` = :user WHERE `id` = :subject_id");
    $upd->execute([':teacher_id' => $teacher, ':user' => $user, ':subject_id' => $subject]);
    respond(['success' => true, 'message' => 'Subject Assigned Successfully.']);
} catch (Throwable $e) {
    error_log('[staffs force_assign_subject_teacher.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}
