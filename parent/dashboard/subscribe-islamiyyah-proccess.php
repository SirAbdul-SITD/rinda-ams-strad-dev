<?php
// Parent portal > Islamiyyah > Enroll: puts one of the parent's own children in
// an Islamiyyah class and invoices the fees for the rest of this session.
// The rules are shared with the school's own page (parent/includes/own-islamiyyah.php).
require '../settings.php';
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/own-islamiyyah.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_POST['class'], $_POST['days'], $_POST['id']) || !is_string($_POST['days'])
    || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Invalid Request']);
    exit;
}

// Only this parent's own children (parent_student link).
if (!parent_owns_student($pdo, $user_id, $_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit;
}

$result = islamiyyah_enrol($pdo, (int) $_POST['id'], (int) $_POST['class'], $_POST['days'], (string) $curr_session, (int) $term, (int) $user_id);
if (!$result['success'] && preg_match('/already|No Islamiyyah fees/', $result['message'])) {
    $result['message'] .= ' Please contact the school for help.';
}
unset($result['name']);
echo json_encode($result);
