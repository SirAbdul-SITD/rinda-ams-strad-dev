<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

// Check if designation ID, name, salary, and department ID are set in the POST data
if (isset($_POST['id'], $_POST['name'], $_POST['salary'], $_POST['department_id'])) {
    $designationId = (int) $_POST['id'];
    $name = trim((string) $_POST['name']);
    $salary = $_POST['salary'];
    $departmentId = (int) $_POST['department_id'];
}
if (!isset($designationId) || $_SERVER['REQUEST_METHOD'] !== 'POST' || $designationId <= 0 || $departmentId <= 0 || $name === ''
    || ($salary !== '' && (!is_numeric($salary) || (float) $salary < 0))) {
    $response = ['success' => false, 'message' => 'Invalid request. Please provide designation ID, name, a valid salary, and department ID.'];
} else {
    $salary = $salary === '' ? null : $salary;

    // Check if any designation already has the new name
    $query = "SELECT * FROM designations WHERE `designation` = :name AND `department_id` = :departmentId AND `id` != :id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':name', $name, PDO::PARAM_STR);
    $stmt->bindParam(':id', $designationId, PDO::PARAM_INT);
    $stmt->bindParam(':departmentId', $departmentId, PDO::PARAM_INT);
    $stmt->execute();
    $existingDesignation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingDesignation) {
        // designation with the same name already exists
        $response = ['success' => false, 'message' => 'Designation with the same name already exists!'];
    } else {
        // Update the designation
        $old = $pdo->prepare('SELECT department_id FROM designations WHERE id = ?');
        $old->execute([$designationId]);
        $oldDepartment = (int) $old->fetchColumn();
        $query = "UPDATE designations SET `designation` = :name, `salary` = :salary, `department_id` = :departmentId, `modified_by` = :user WHERE `id` = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':salary', $salary, PDO::PARAM_INT);
        $stmt->bindParam(':departmentId', $departmentId, PDO::PARAM_INT);
        $stmt->bindParam(':user', $user, PDO::PARAM_INT);
        $stmt->bindParam(':id', $designationId, PDO::PARAM_INT);
        $stmt->execute();

        // A designation moved to another department takes the staff who hold it along.
        if ($oldDepartment !== $departmentId) {
            $pdo->prepare('UPDATE staffs SET department_id = ? WHERE designation_id = ? AND (department_id = ? OR department_id IS NULL)')
                ->execute([$departmentId, $designationId, $oldDepartment]);
        }

        // Success message
        $response = ['success' => true, 'message' => 'Designation updated successfully.'];
    }
}

// Output the JSON response
echo json_encode($response);
?>