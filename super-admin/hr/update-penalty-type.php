<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

try {
    // Validate input
    if (empty($_POST['type_id']) || empty($_POST['type_name']) || !isset($_POST['amount'])) {
        throw new Exception('Type ID, name, and amount are required');
    }

    $type_id = intval($_POST['type_id']);
    $type_name = trim($_POST['type_name']);
    $description = trim($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);

    if ($amount < 0) {
        throw new Exception('Amount cannot be negative');
    }
    if (hr_is_attendance_penalty_name($type_name)) {
        throw new Exception('Lateness and absence are already taken from staff attendance automatically (see the Penalties page and Payroll settings), so a penalty type for them would charge staff twice.');
    }

    // Check if type name already exists for other types
    $stmt = $pdo->prepare("SELECT id FROM penalty_types WHERE type_name = ? AND id != ?");
    $stmt->execute([$type_name, $type_id]);
    if ($stmt->rowCount() > 0) {
        throw new Exception('Penalty type with this name already exists');
    }

    // Update penalty type
    $stmt = $pdo->prepare("UPDATE penalty_types SET type_name = ?, description = ?, amount = ? WHERE id = ?");
    $stmt->execute([$type_name, $description, $amount, $type_id]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Penalty type not found');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Penalty type updated successfully'
    ]);

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('update-penalty-type.php: ' . $e->getMessage());
        $e = new Exception('Something went wrong. Please try again.');
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 