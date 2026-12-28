<?php
declare(strict_types=1);

// Takes a teacher off a class: removes the class teacher (pos 1) or the
// assistant (pos 2) for the current term. Past terms keep their teacher in
// class_teacher_terms, and no marks or results are touched.

require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php';

header('Content-Type: application/json; charset=utf-8');

$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$class = filter_var($_POST['class'] ?? null, FILTER_VALIDATE_INT);
$pos = filter_var($_POST['position'] ?? null, FILTER_VALIDATE_INT);
if ($class === false || $class <= 0 || $pos === false || !in_array($pos, [1, 2], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    $old = class_teacher_ids($pdo, $class, $pos);
    $stmt = $pdo->prepare('DELETE FROM assigned_classes WHERE class_id = :class AND pos = :pos');
    $stmt->execute([':class' => $class, ':pos' => $pos]);
    $role = $pos === 1 ? 'Class teacher' : 'Assistant class teacher';
    if ($stmt->rowCount() < 1) {
        echo json_encode(['success' => false, 'message' => $role . ' was not assigned for this class.']);
        exit;
    }
    class_teacher_told($pdo, $class, $pos, $old, 0, (int) ($user_id ?? 0));
    echo json_encode(['success' => true, 'message' => $role . ' removed.']);
} catch (Throwable $e) {
    error_log('remove_class_teacher: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error occurred. Please contact Admin.']);
}
