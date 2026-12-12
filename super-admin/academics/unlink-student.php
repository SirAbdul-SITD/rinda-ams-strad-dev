<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json; charset=utf-8');

if (
    !isset($_POST['id'], $_POST['parent_id']) ||
    !is_numeric($_POST['id']) ||
    !is_numeric($_POST['parent_id'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$id = (int) $_POST['id'];          // student_id
$parent_id = (int) $_POST['parent_id'];

try {
    $sql = "DELETE FROM parent_student
            WHERE student_id = :id
              AND parent_id = :parent_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $response = ['success' => true, 'message' => 'Dependant unlinked successfully.'];
    } else {
        $response = ['success' => false, 'message' => 'Link not found or already removed.'];
    }
} catch (PDOException $e) {
    error_log('unlink-student error: ' . $e->getMessage());
    $response = ['success' => false, 'message' => 'A database error occurred. Please try again.'];
}

echo json_encode($response);