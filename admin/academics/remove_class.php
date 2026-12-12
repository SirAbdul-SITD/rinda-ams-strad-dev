<?php
require('../settings.php');

header('Content-Type: application/json; charset=utf-8');

// CSRF validation (csrf-js.php adds the token to the page's AJAX POSTs)
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$classId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($classId !== false && $classId > 0) {
    $status = 3;

    try {
        $check = $pdo->prepare("SELECT status FROM classes WHERE id = :id LIMIT 1");
        $check->execute([':id' => $classId]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $response = ['success' => false, 'message' => 'Class not found.'];
        } elseif ((int) $row['status'] === 3) {
            $response = ['success' => true, 'message' => 'Class already removed.'];
        } else {
            // Students must be moved first, or they would be left in a hidden class.
            $inUse = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id = :id OR `2ndClass_id` = :id2");
            $inUse->execute([":id" => $classId, ":id2" => $classId]);
            $count = (int) $inUse->fetchColumn();

            if ($count > 0) {
                $response = ['success' => false, 'message' => "This class still has {$count} student(s). Move them to another class first."];
            } else {
                $updateQuery = "UPDATE classes SET status = :status, modified_by = :user WHERE id = :classId";
                $stmt = $pdo->prepare($updateQuery);
                $stmt->bindParam(':status', $status, PDO::PARAM_INT);
                $stmt->bindParam(':user', $user, PDO::PARAM_INT);
                $stmt->bindParam(':classId', $classId, PDO::PARAM_INT);
                $stmt->execute();

                $response = ['success' => true, 'message' => 'Class removed successfully.'];
            }
        }
    } catch (PDOException $e) {
        error_log('remove_class: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'Error occurred. Please contact Admin.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid Class.'];
}

echo json_encode($response);
