<?php
require '../settings.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['id']) || !isset($_POST['newTitle'])) {
    echo json_encode(['status' => 'error', 'message' => 'Document ID and new title are required.']);
    exit;
}

$id = (int) $_POST['id'];
$newTitle = trim($_POST['newTitle']);

if (empty($newTitle)) {
    echo json_encode(['status' => 'error', 'message' => 'Title cannot be empty.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE files SET title = :title WHERE id = :id");
    $stmt->bindParam(':title', $newTitle, PDO::PARAM_STR);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Document renamed successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Document not found or title unchanged.']);
    }
} catch (PDOException $e) {
    error_log('rename-docx error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred. Please try again.']);
}
