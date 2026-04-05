<?php
require_once '../settings.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Field whitelist and type validation
$allowedFields = [
    'student_firstName' => ['type' => 'string', 'max' => 100],
    'student_lastName'  => ['type' => 'string', 'max' => 100],
    'student_gender'    => ['type' => 'enum',   'values' => ['Male', 'Female', 'Other']],
    'student_dob'       => ['type' => 'date'],
    'student_religion'  => ['type' => 'string', 'max' => 100],
    'student_address'   => ['type' => 'string', 'max' => 500],
    'student_country'   => ['type' => 'string', 'max' => 100],
    'student_state'     => ['type' => 'string', 'max' => 100],
    'student_city'      => ['type' => 'string', 'max' => 100],
    'admission_no'      => ['type' => 'string', 'max' => 50],
];

try {
    $pdo->beginTransaction();

    $updateColumns = [];
    $updateValues  = [];

    foreach ($allowedFields as $field => $rules) {
        $value = isset($_POST[$field]) ? trim((string) $_POST[$field]) : '';

        if ($value === '') {
            throw new Exception(ucfirst(str_replace(['student_', '_'], ['', ' '], $field)) . ' is required.');
        }

        // Type validation
        if ($rules['type'] === 'string' && strlen($value) > $rules['max']) {
            throw new Exception(ucfirst(str_replace(['student_', '_'], ['', ' '], $field)) . ' is too long.');
        }
        if ($rules['type'] === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new Exception('Invalid date format for ' . $field . '. Expected YYYY-MM-DD.');
        }
        if ($rules['type'] === 'enum' && !in_array($value, $rules['values'], true)) {
            throw new Exception('Invalid value for ' . $field . '.');
        }

        $col = str_replace('student_', '', $field);
        $updateColumns[] = "`$col` = ?";
        $updateValues[]  = $value;
    }

    $admissionNo = trim((string) ($_POST['admission_no'] ?? ''));
    if ($admissionNo === '') {
        throw new Exception('Admission number is required.');
    }

    $sql  = "UPDATE students SET " . implode(', ', $updateColumns) . " WHERE admission_no = ?";
    $updateValues[] = $admissionNo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($updateValues);

    $pdo->commit();
    $response = ['success' => true, 'message' => 'Student info updated successfully.'];

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('dump_edit error: ' . $e->getMessage());
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
