<?php
// Administration > Shuttle: add a route.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json');

$route = trim($_POST['route'] ?? '');
$type = $_POST['type'] ?? '';
$category = $_POST['category'] ?? '';
$fare = $_POST['fare'] ?? '';

if ($route === '' || !in_array($type, ['One-way', 'Both-ways'], true)
    || !in_array($category, ['Weekdays', 'Weekends'], true) || !is_numeric($fare) || (float) $fare < 0) {
    echo json_encode(['success' => false, 'message' => 'Please enter a route, type, days and a valid fare.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO routes (route, type, category, fare, updated_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$route, $type, $category, $fare, $user_id]);
    echo json_encode(['success' => true, 'message' => 'Route added successfully.']);
} catch (PDOException $e) {
    error_log('add-route.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not add the route. Please try again.']);
}
