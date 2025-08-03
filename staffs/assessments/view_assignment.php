<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid assignment ID.']);
    exit;
}

$sql = "SELECT a.*, s.subject, c.class FROM assignments a INNER JOIN subjects s ON a.subject_id = s.id INNER JOIN classes c ON a.class_id = c.id WHERE a.id = ? AND a.teacher_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id, $user_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Assignment not found or access denied.']);
    exit;
}

// Format date
$assignment['due_date'] = date('M d, Y', strtotime($assignment['due_date']));

// Only return relevant fields
$response = [
    'success' => true,
    'assignment' => [
        'title' => $assignment['title'],
        'description' => $assignment['description'],
        'subject' => $assignment['subject'],
        'class' => $assignment['class'],
        'due_date' => $assignment['due_date'],
        'max_score' => $assignment['max_score'],
    ]
];
echo json_encode($response); 