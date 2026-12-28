<?php
// A parent gives their own child a new PIN for the student portal. Opened from the child's page (student.php).
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/student-portal.php';
require_once __DIR__ . '/../../includes/activity-log.php';

$admission = is_string($_POST['admission_no'] ?? null) ? $_POST['admission_no'] : '';
$child = $_SERVER['REQUEST_METHOD'] === 'POST' ? parent_child_by_admission($pdo, $user_id, $admission) : 0;
if ($child <= 0) {
    header('Location: students.php');
    exit;
}
$back = 'student.php?admission_no=' . rawurlencode($admission);
$st = $pdo->prepare('SELECT s.class_id, s.status, a.blocked FROM students s LEFT JOIN student_accounts a ON a.student_id = s.id WHERE s.id = ?');
$say = static function (string $text, string $kind, string $pin = '') use ($back): void {
    $_SESSION['student_pin_flash'] = [$text, $kind, $pin, time()];
    header('Location: ' . $back);
    exit;
};
if (!csrf_ok()) {
    $say('Your session expired. Please try again.', 'danger');
}
if (!sp_ready($pdo)) {
    $say('The student portal is not open at the moment.', 'danger');
}
$st->execute([$child]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row || (int) $row['status'] !== 1 || !in_array((int) $row['class_id'], sp_classes($pdo), true)) {
    $say('The student portal is not open for this class.', 'danger');
}
if (!empty($row['blocked'])) {
    $say('The school has closed this account. Please ask the school office.', 'danger');
}
$pins = sp_issue_pins($pdo, [$child], 'Parent');
activity_log($pdo, 'parent', (int) $user_id, trim((string) ($full_name ?? '')), 'Student PIN made', 'dashboard/student-pin.php', 'student #' . $child);
$say('Write it down now: it is shown only once. Your child chooses their own PIN at the first sign-in.', 'success', $pins[$child]);
