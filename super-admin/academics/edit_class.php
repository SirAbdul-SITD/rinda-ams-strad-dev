<?php
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/class-rename.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/**
 * CSRF
 * Make sure your AJAX includes csrf_token (add it in classes.php JS POST).
 */
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

/**
 * Inputs
 */
$idRaw = $_POST['id'] ?? null;
$newNameRaw = $_POST['newName'] ?? '';

$classId = filter_var($idRaw, FILTER_VALIDATE_INT);
$newName = is_string($newNameRaw) ? trim($newNameRaw) : '';

if ($classId === false || $classId <= 0 || $newName === '') {
    respond(['success' => false, 'message' => 'Invalid request.'], 422);
}

/**
 * Who modified it
 */
$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

try {
    // Fetch class section
    $stmt = $pdo->prepare("SELECT section_id, class FROM classes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $classId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        respond(['success' => false, 'message' => 'Class not found.'], 404);
    }

    $sectionId = (int) $row['section_id'];

    // Duplicate check within same section (exclude the same class id)
    $dupSql = "
        SELECT 1
        FROM classes
        WHERE section_id = :section_id
          AND id <> :id
          AND LOWER(TRIM(class)) = LOWER(TRIM(:class))
        LIMIT 1
    ";
    $dup = $pdo->prepare($dupSql);
    $dup->execute([
        ':section_id' => $sectionId,
        ':id' => $classId,
        ':class' => $newName,
    ]);

    if ($dup->fetchColumn()) {
        respond(['success' => false, 'message' => 'A class with the same name already exists in this section.'], 409);
    }

    // Update (materials are filed under the class name, so they follow the new name)
    $pdo->beginTransaction();
    class_rename_files($pdo, $classId, (string) $row['class'], $newName);
    $upd = $pdo->prepare("UPDATE classes SET class = :class, modified_by = :user WHERE id = :id");
    $upd->execute([
        ':class' => $newName,
        ':user' => $user,
        ':id' => $classId,
    ]);
    $pdo->commit();

    respond(['success' => true, 'message' => 'Class name updated successfully.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('edit_class: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}