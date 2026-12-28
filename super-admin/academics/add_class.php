<?php
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/class-list.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/**
 * CSRF
 * classes.php sends csrf_token in the form.
 */
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

/**
 * Inputs
 */
$classRaw = $_POST['class'] ?? '';
$sectionIdRaw = $_POST['section_id'] ?? null;

if (!is_string($classRaw) || trim($classRaw) === '' || $sectionIdRaw === null) {
    respond(['success' => false, 'message' => 'Please enter a valid class name and select section!'], 422);
}

$class = trim($classRaw);
$section_id = filter_var($sectionIdRaw, FILTER_VALIDATE_INT);

if ($section_id === false || $section_id <= 0) {
    respond(['success' => false, 'message' => 'Invalid section selected.'], 422);
}

/**
 * Who modified it (keep your current behavior, but prefer session user if available)
 */
$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

try {
    // Ensure section exists (optional but safe)
    $chkSec = $pdo->prepare("SELECT id FROM sections WHERE id = :id LIMIT 1");
    $chkSec->execute([':id' => $section_id]);
    if (!$chkSec->fetchColumn()) {
        respond(['success' => false, 'message' => 'Selected section does not exist.'], 404);
    }

    if (class_name_taken($pdo, $section_id, $class)) {
        respond(['success' => false, 'message' => 'Class with the same name already exists in this section.'], 409);
    }
    // A removed class of this name comes back with everything kept under it.
    if (($back = class_bring_back($pdo, $section_id, $class, $user)) !== null) {
        respond(['success' => true, 'back' => true, 'message' => $back]);
    }

    // Insert
    $insertSql = "INSERT INTO classes (class, section_id, modified_by) VALUES (:class, :section_id, :user)";
    $insert = $pdo->prepare($insertSql);
    $insert->execute([
        ':class' => $class,
        ':section_id' => $section_id,
        ':user' => $user,
    ]);

    respond(['success' => true, 'message' => 'New Class Added Successfully.']);
} catch (Throwable $e) {
    // Don’t leak full error details in production
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}