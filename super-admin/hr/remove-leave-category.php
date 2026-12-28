<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id) {
        try {
            // Leave requests point at their category; keep it while any do.
            $used = $pdo->prepare('SELECT COUNT(*) FROM leave_applications WHERE category_id = ?');
            $used->execute([$id]);
            if ((int) $used->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Staff have leave requests in this category, so it cannot be removed. Rename it instead.']);
                exit;
            }
            $sql = "DELETE FROM leave_categories WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            echo json_encode(['success' => true, 'message' => 'Category removed successfully.']);
        } catch (PDOException $e) {
            error_log('remove-leave-category.php: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not remove the category. Please try again.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid category ID.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
} 