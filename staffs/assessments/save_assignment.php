<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Validate required fields
$required = ['title', 'description', 'subject_id', 'due_date', 'max_score'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => 'Missing required field: ' . $field]);
        exit;
    }
}

$title = trim($_POST['title']);
$description = trim($_POST['description']);
$subject_id = intval($_POST['subject_id']);
$due_date = $_POST['due_date'];
$max_score = intval($_POST['max_score']);

// Get class_id from subject
$stmt = $pdo->prepare('SELECT class_id FROM subjects WHERE id = ?');
$stmt->execute([$subject_id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$subject) {
    echo json_encode(['success' => false, 'message' => 'Invalid subject selected.']);
    exit;
}
$class_id = $subject['class_id'];

try {
    $stmt = $pdo->prepare('INSERT INTO assignments (title, description, subject_id, class_id, teacher_id, due_date, max_score, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$title, $description, $subject_id, $class_id, $user_id, $due_date, $max_score]);
    echo json_encode(['success' => true, 'message' => 'Assignment created successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 