<?php

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

// Initialize response array
$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Begin transaction
        $pdo->beginTransaction();

        $studentId = $_POST['id'];

        // Check if any parent (father, mother, or guardian) is selected
        $selectedParents = [];
        if (isset($_POST['fatherId'])) {
            $selectedParents[] = $_POST['fatherId'];
        }
        if (isset($_POST['motherId'])) {
            $selectedParents[] = $_POST['motherId'];
        }
        if (isset($_POST['guardianId'])) {
            $selectedParents[] = $_POST['guardianId'];
        }

        // Check for duplicate parent IDs
        if (count($selectedParents) !== count(array_unique($selectedParents))) {
            throw new Exception('Duplicate parent detected. Each parent type should have a unique individual.');
        }

        $linked = [];
        // Insert parent-student relationships into the parent_student table
        foreach ($selectedParents as $parentId) {
            // Initialize parent type for the current parent
            $parentType = '';

            // Determine the parent type for the current parent
            if (isset($_POST['fatherId']) && $_POST['fatherId'] == $parentId) {
                $parentType = 'father';
            }
            if (isset($_POST['motherId']) && $_POST['motherId'] == $parentId) {
                $parentType = 'mother';
            }
            if (isset($_POST['guardianId']) && $_POST['guardianId'] == $parentId) {
                $parentType = 'guardian';
            }

            // Check if the parent is linked to the student now. A link removed earlier (status 0)
            // does not count: it used to stop the parent from being linked again.
            $sqlCheckRelationship = "SELECT COUNT(*) FROM parent_student WHERE parent_id = ? AND student_id = ? AND status = 1";
            $stmtCheckRelationship = $pdo->prepare($sqlCheckRelationship);
            $stmtCheckRelationship->execute([$parentId, $studentId]);
            $existingRelationships = $stmtCheckRelationship->fetchColumn();

            // Already linked: keep one link and save the relationship chosen now
            if ($existingRelationships > 0) {
                $pdo->prepare("UPDATE parent_student SET relationship_type = ? WHERE parent_id = ? AND student_id = ? AND status = 1")
                    ->execute([$parentType, $parentId, $studentId]);
            }

            // If the relationship doesn't exist, insert it
            if ($existingRelationships == 0) {
                // Insert parent-student relationship into the parent_student table
                $sqlParentStudent = "INSERT INTO parent_student (parent_id, student_id, relationship_type) VALUES (?, ?, ?)";
                $stmtParentStudent = $pdo->prepare($sqlParentStudent);
                // Bind parameters
                $stmtParentStudent->bindValue(1, $parentId);
                $stmtParentStudent->bindValue(2, $studentId);
                $stmtParentStudent->bindValue(3, $parentType);
                // Execute the statement
                $stmtParentStudent->execute();
                $linked[] = (int) $parentId;
            }
        }

        // Commit the transaction
        $pdo->commit();
        require_once __DIR__ . '/../../includes/parent-notify.php';
        foreach ($linked as $parentId) {
            child_linked_notice($pdo, (int) $studentId, $parentId);
        }

        // Set success message
        $response = ['success' => true, 'message' => 'Parent info updated successfully.'];

    } catch (Exception $e) {
        // Rollback the transaction on error
        $pdo->rollBack();

        // Set error message
        $response = ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
} else {
    // If the request method is not POST, return an error response
    $response = ['success' => false, 'message' => 'Invalid request method.'];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
