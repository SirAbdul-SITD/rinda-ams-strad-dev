<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

try {
    // Validate input
    if (empty($_POST['type_name']) || !isset($_POST['amount'])) {
        throw new Exception('Type name and amount are required');
    }

    $type_name = trim($_POST['type_name']);
    $description = trim($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);

    if ($amount < 0) {
        throw new Exception('Amount cannot be negative');
    }
    if (hr_is_attendance_penalty_name($type_name)) {
        throw new Exception('Lateness and absence are already taken from staff attendance automatically (see the Penalties page and Payroll settings), so a penalty type for them would charge staff twice.');
    }

    // Check if type name already exists
    $stmt = $pdo->prepare("SELECT id FROM penalty_types WHERE type_name = ?");
    $stmt->execute([$type_name]);
    if ($stmt->rowCount() > 0) {
        throw new Exception('Penalty type with this name already exists');
    }

    // Insert new penalty type
    $stmt = $pdo->prepare("INSERT INTO penalty_types (type_name, description, amount) VALUES (?, ?, ?)");
    $stmt->execute([$type_name, $description, $amount]);

    echo json_encode([
        'success' => true,
        'message' => 'Penalty type added successfully'
    ]);

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('add-penalty-type.php: ' . $e->getMessage());
        $e = new Exception('Something went wrong. Please try again.');
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 