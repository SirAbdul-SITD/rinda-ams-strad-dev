<?php
require('../settings.php');
header('Content-Type: application/json');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $response = ['success' => false, 'message' => 'Your session expired. Reload the page and try again.'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) ($_POST['id'] ?? 0) > 0) {
    $id = (int) $_POST['id'];


    try {
        $updateQuery = "DELETE FROM compulsory_fees WHERE id = :id";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $response = ['success' => true, 'message' => 'Fee Deleted successfully.'];
        } else {
            $response = ['success' => false, 'message' => 'Fee not found or already deleted.'];
        }
    } catch (PDOException $e) {
        error_log('remove_fee.php: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'Could not delete the fee. Please try again.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid subject.'];
}

echo json_encode($response);
?>
