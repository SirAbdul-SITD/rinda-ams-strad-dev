<?php
// Subscribe > Shadow, first step: price the chosen plan for one of the parent's own children (JSON).
// The plans and prices are the school's own list (includes/service-plans.php).
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../../includes/service-plans.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_POST['id']) || (!isset($_POST['plan_id']) && !isset($_POST['duration']))) {
        echo json_encode(['success' => false, 'message' => 'Invalid Request']);
        exit();
    }
    // Only this parent's own children (parent_student link).
    if (!parent_owns_student($pdo, $user_id, $_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit();
    }
    $choice = is_string($_POST['duration'] ?? '') ? (string) ($_POST['duration'] ?? '') : '';
    $offer = service_subscription_offer($pdo, 'shadow', (int) $_POST['id'], (int) ($_POST['plan_id'] ?? 0), $choice, (string) $curr_session, (int) $term);
    if (isset($offer['error'])) {
        echo json_encode(['success' => false, 'message' => $offer['error']]);
        exit();
    }

    // Keep the server's price; the save step uses it, not the browser's.
    sub_quote_set('shadow', $offer['student_id'], ['id' => $offer['plan_id'], 'amount' => $offer['amount'], 'duration' => $offer['duration']]);
    echo json_encode([
        'success' => true,
        'formatted_amount' => '₦ ' . number_format((float) $offer['amount'], 2),
        'amount' => $offer['amount'],
        'duration' => $offer['duration'],
        'shadow_id' => $offer['plan_id'],
        'student_id' => $offer['student_id'],
        'student_name' => $offer['student_name'],
    ]);
} catch (Exception $e) {
    // The details go to the server log; the page gets a plain message.
    error_log('parent subscribe shadow: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
