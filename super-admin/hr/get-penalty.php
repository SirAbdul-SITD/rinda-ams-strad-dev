<?php
// HR > Penalties: one penalty with its staff details (View and Edit dialogs).
require '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

$penaltyId = (int) ($_POST['id'] ?? $_GET['id'] ?? $_GET['penalty_id'] ?? 0);
if ($penaltyId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Penalty ID is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.staff_id, p.penalty_type_id AS type_id, p.type, p.description, p.amount,
               p.date, p.status, p.resolved_at,
               CONCAT(s.first_name, ' ', s.last_name) AS staff_name, s.email, s.mobile_number AS phone,
               d.department, COALESCE(pt.type_name, p.type) AS type_name
        FROM penalties p
        JOIN staffs s ON p.staff_id = s.id
        LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id))
        LEFT JOIN penalty_types pt ON p.penalty_type_id = pt.id
        WHERE p.id = ?
    ");
    $stmt->execute([$penaltyId]);
    $penalty = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$penalty) {
        echo json_encode(['success' => false, 'message' => 'Penalty not found']);
        exit;
    }
    $penalty['status_word'] = hr_penalty_word((string) $penalty['status']);
    $penalty['was'] = hr_penalty_mark(['penalty_type_id' => $penalty['type_id']] + $penalty);
    echo json_encode(['success' => true, 'penalty' => $penalty]);
} catch (PDOException $e) {
    error_log('get-penalty: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not load the penalty.']);
}
