<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
require_once __DIR__ . '/../../includes/bulk-setup.php';
csrf_require_json();
header('Content-Type: application/json');

// Check if class and subject are set in the POST data
if (isset($_POST['type']) && isset($_POST['class'])) {
    $type = trim((string) $_POST['type']);
    $class = (int) $_POST['class'];
    $first_term = $_POST['first_term'] ?? 0;
    $second_term = $_POST['second_term'] ?? 0;
    $third_term = $_POST['third_term'] ?? 0;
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
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $type === '' || $class <= 0
        || (trim((string) ($_POST['annual'] ?? '')) !== '' && (!is_numeric($_POST['annual']) || (float) $_POST['annual'] < 0))) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid fee type, class and amounts.']);
        exit;
    }
    // Whole-year price; blank means the three terms added up
    $annual = trim((string) ($_POST['annual'] ?? '')) === ''
        ? (float) $first_term + (float) $second_term + (float) $third_term
        : (float) $_POST['annual'];



    try {

        if (empty($first_term) && empty($second_term) && empty($third_term)) {
            $response = ['success' => false, 'message' => 'Enter an amount for at least one term.'];
        } elseif (!bulk_turn($pdo)) { // two people who add the same fee: the second one hears that it is there
            $response = ['success' => false, 'message' => BULK_BUSY];
        } elseif ($problem = fee_setup_problem($pdo, $type, $class, compact('first_term', 'second_term', 'third_term', 'annual'), !empty($_POST['amount_ok']))) {
            $response = $problem;
        } else {
        $insertQuery = "INSERT INTO `compulsory_fees` (`type`, `class_id`, `first_term`, `second_term`, `third_term`, `annual`, `updated_by`) VALUES (:type, :class_id, :first_term, :second_term, :third_term, :annual, :updated_by)";
        $insertQ = $pdo->prepare($insertQuery);
        $insertQ->bindParam(':type', $type, PDO::PARAM_STR);
        $insertQ->bindParam(':class_id', $class, PDO::PARAM_INT);
        $insertQ->bindParam(':first_term', $first_term, PDO::PARAM_STR);
        $insertQ->bindParam(':second_term', $second_term, PDO::PARAM_STR);
        $insertQ->bindParam(':third_term', $third_term, PDO::PARAM_STR);
        $insertQ->bindParam(':annual', $annual, PDO::PARAM_STR);
        $insertQ->bindParam(':updated_by', $user_id, PDO::PARAM_INT);
        $insertQ->execute();

        if ($insertQ) {
            $response = ['success' => true, 'message' => 'New Fee Added Successfully.'];
        } else {
            $response = ['success' => false, 'message' => 'Operation Not Completed'];
        }
        }
       
    } catch (PDOException $e) {
        error_log('add-fee.php: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'Could not add the fee. Please try again.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Please enter a valid fee type and select class!'];
}

echo json_encode($response);
?>