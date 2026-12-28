<?php
// Basic details of one pupil, for the staff portal. Returns only the fields the
// pages show (never the whole row: it holds the pupil's password, OTP, health
// notes and pick-up contacts), and only for a pupil in a class this teacher
// is class teacher of or teaches a subject in.
require('../settings.php');
require_once __DIR__ . '/../assessments/staff-scope.php';
header('Content-Type: application/json; charset=utf-8');

// Check if the student ID is provided and is a valid integer
if (isset($_POST['student']) && is_numeric($_POST['student'])) {
    $student_id = (int) $_POST['student'];

    try {
        $query = "SELECT s.id, s.firstName, s.lastName, s.admission_no, s.gender, s.dob, s.join_date, s.address,
                         s.class_id, s.`2ndClass_id` AS second_class_id, c.class
                    FROM students s INNER JOIN classes c ON s.class_id = c.id
                   WHERE s.id = :student_id AND s.status = 1";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student
            && !staff_teaches_class($pdo, $user_id, $student['class_id'])
            && !staff_teaches_class($pdo, $user_id, $student['second_class_id'])) {
            $student = false; // not a pupil of this teacher: same answer as an unknown id
        }

        if ($student) {
            unset($student['second_class_id']);
            $response = [
                'success' => true,
                'student' => $student
            ];
        } else {
            // If no student is found with the provided ID, return an error message
            $response = [
                'success' => false,
                'message' => 'Student not found.'
            ];
        }
    } catch (PDOException $e) {
        // If an exception occurred during execution, return an error message
        error_log('[staffs get_student_info.php] ' . $e->getMessage());
        $response = [
            'success' => false,
            'message' => 'Error occurred while fetching student information.'
        ];
    }
} else {
    // If student ID is not provided or invalid, return an error message
    $response = [
        'success' => false,
        'message' => 'Invalid student ID.'
    ];
}

// Output the JSON response
echo json_encode($response);
