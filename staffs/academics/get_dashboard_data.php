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
                         WHERE s.status = 1 AND c.status = 1 AND s.assigned = :user_id";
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

    // Notifications Count
    $notifications_query = "SELECT COUNT(*) as count FROM messages 
                           WHERE recipient_id = :user_id AND read_status = 0";
    $stmt = $pdo->prepare($notifications_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $unread_notifications = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'my_students' => $my_students,
        'my_subjects' => $my_subjects,
        'my_classes' => $my_classes,
        'pending_assignments' => $pending_assignments,
        'unread_notifications' => $unread_notifications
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
