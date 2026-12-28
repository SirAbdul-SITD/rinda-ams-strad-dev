<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
csrf_require_json();
header('Content-Type: application/json');


if (isset($_POST['edit-fee-id']) && isset($_POST['edit-fee-type'])) {

    $id = (int) $_POST['edit-fee-id'];
    $type = trim((string) $_POST['edit-fee-type']);
    $first_term = $_POST['edit-fee-first_term'] ?? 0;
    $second_term = $_POST['edit-fee-second_term'] ?? 0;
    $third_term = $_POST['edit-fee-third_term'] ?? 0;
    // Blank term = 0; anything else must be a number that is not negative.
    foreach (['first_term', 'second_term', 'third_term'] as $__t) {
        if (trim((string) $$__t) === '') {
            $$__t = 0;
        }
        if (!is_numeric($$__t) || (float) $$__t < 0) {
            echo json_encode(['success' => false, 'message' => 'Term amounts must be numbers (0 or more).']);
            exit;
        }
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || $type === ''
        || (trim((string) ($_POST['edit-fee-annual'] ?? '')) !== '' && (!is_numeric($_POST['edit-fee-annual']) || (float) $_POST['edit-fee-annual'] < 0))) {
        echo json_encode(['success' => false, 'message' => 'Please enter a fee type and valid amounts.']);
        exit;
    }
    $annual = trim((string) ($_POST['edit-fee-annual'] ?? '')) === ''
        ? (float) $first_term + (float) $second_term + (float) $third_term
        : (float) $_POST['edit-fee-annual'];

    $query = "SELECT * FROM compulsory_fees WHERE id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result && ($problem = fee_setup_problem($pdo, $type, (int) $result['class_id'], compact('first_term', 'second_term', 'third_term', 'annual'), !empty($_POST['amount_ok']), $result))) {
        $response = $problem;
    } elseif ($result) {

        $updateQuery = "UPDATE compulsory_fees SET type = :type, first_term = :first_term, second_term = :second_term, third_term = :third_term, annual = :annual, updated_by = :user_id WHERE id = :id";
        $updateStmt = $pdo->prepare($updateQuery);
        $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $updateStmt->bindParam(':type', $type, PDO::PARAM_STR);
        $updateStmt->bindParam(':first_term', $first_term, PDO::PARAM_STR);
        $updateStmt->bindParam(':second_term', $second_term, PDO::PARAM_STR);
        $updateStmt->bindParam(':third_term', $third_term, PDO::PARAM_STR);
        $updateStmt->bindParam(':annual', $annual, PDO::PARAM_STR);
        $updateStmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $updateStmt->execute();

        $response = ['success' => true, 'message' => 'Information updated successfully.'];
    } else {
        $response = ['success' => false, 'message' => 'Fee Not Found.'];
    }

    
} else {
    $response = ['success' => false, 'message' => 'Invalid request.'];
    
}

// Output the JSON response
echo json_encode($response);
?>