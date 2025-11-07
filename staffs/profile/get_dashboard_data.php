<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // My Students Count
    $my_students_query = "SELECT COUNT(DISTINCT s.id) as count 
                         FROM students s
                         INNER JOIN classes c ON s.class_id = c.id
                         LEFT JOIN assigned_classes a ON c.id = a.class_id
                         WHERE s.status = 1 AND a.teacher_id = :user_id";
    $stmt = $pdo->prepare($my_students_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $my_students = $stmt->fetchColumn();

    // My Subjects Count
    $my_subjects_query = "SELECT COUNT(*) as count
                         FROM subjects s
                         INNER JOIN classes c ON s.class_id = c.id
                         INNER JOIN assigned_subjects asub ON s.id = asub.subject_id
                         WHERE s.status = 1 AND c.status = 1 AND asub.teacher_id = :user_id";
    $stmt = $pdo->prepare($my_subjects_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $my_subjects = $stmt->fetchColumn();

    // My Classes Count
    $my_classes_query = "SELECT COUNT(*) as count FROM assigned_classes WHERE teacher_id = :user_id";
    $stmt = $pdo->prepare($my_classes_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $my_classes = $stmt->fetchColumn();

    // Pending Assignments
    $pending_assignments_query = "SELECT COUNT(*) as count FROM assignments WHERE teacher_id = :user_id AND due_date >= CURDATE()";
    $stmt = $pdo->prepare($pending_assignments_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $pending_assignments = $stmt->fetchColumn();

    // Attendance Percentage (last 30 days)
    $attendance_query = "SELECT 
                           COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
                           COUNT(*) as total_days
                         FROM staffs_attendance 
                         WHERE staff_id = :user_id 
                         AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $pdo->prepare($attendance_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $attendance_percentage = $attendance_data['total_days'] > 0 ? 
        round(($attendance_data['present_days'] / $attendance_data['total_days']) * 100) : 0;

    // Leave Balance
    $leave_balance_query = "SELECT 
                              COALESCE(SUM(CASE WHEN LOWER(status) = 'approved' THEN 
                                CASE 
                                  WHEN end_date IS NOT NULL AND end_date != '' THEN DATEDIFF(end_date, start_date) + 1
                                  ELSE 1
                                END
                                ELSE 0 
                              END), 0) as used_leaves
                            FROM leave_applications 
                            WHERE staff_id = :user_id 
                            AND YEAR(start_date) = YEAR(CURDATE())";
    $stmt = $pdo->prepare($leave_balance_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $used_leaves = $stmt->fetchColumn();
    $leave_balance = max(0, 30 - $used_leaves); // Assuming 30 days annual leave

    // Pending Penalties
    $penalties_query = "SELECT COUNT(*) as count FROM penalties WHERE staff_id = :user_id AND status = 'pending'";
    $stmt = $pdo->prepare($penalties_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $pending_penalties = $stmt->fetchColumn();

    // Total Subjects
    $total_subjects_query = "SELECT COUNT(*) as count FROM subjects WHERE assigned = :user_id AND status = 1";
    $stmt = $pdo->prepare($total_subjects_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $total_subjects = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'attendance_percentage' => $attendance_percentage,
        'leave_balance' => $leave_balance,
        'pending_penalties' => $pending_penalties,
        'total_subjects' => $total_subjects
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'my_students' => 0,
        'my_subjects' => 0,
        'my_classes' => 0,
        'pending_assignments' => 0,
        'unread_notifications' => 0
    ]);
}
?>
