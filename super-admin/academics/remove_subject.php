<?php
require('../settings.php');
// Asked before the Remove window opens: what is kept under this subject.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require_once __DIR__ . '/../../includes/class-list.php';
    header('Content-Type: application/json; charset=utf-8');
    $question = subject_remove_question($pdo, (int) ($_GET['id'] ?? 0));
    echo json_encode(['success' => $question !== null, 'message' => $question ?? 'Subject not found or already removed.']);
    exit;
}
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$subjectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($subjectId !== false) {
    $status = 3;

    try {
        $updateQuery = "UPDATE subjects SET status = :status, modified_by = :user WHERE id = :subjectId";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->bindParam(':status', $status, PDO::PARAM_INT);
        $stmt->bindParam(':user', $user, PDO::PARAM_INT);
        $stmt->bindParam(':subjectId', $subjectId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $response = ['success' => true, 'message' => 'Subject removed successfully.'];
        } else {
            $response = ['success' => false, 'message' => 'Subject not found or already removed.'];
        }
    } catch (PDOException $e) {
        error_log('remove_subject: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'Error occurred. Please contact Admin.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid subject.'];
}

echo json_encode($response);
?>
