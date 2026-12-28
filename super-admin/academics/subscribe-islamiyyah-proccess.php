<?php
// Academics > Enroll into Islamiyyah: put an existing student in an Islamiyyah
// class and invoice the Islamiyyah fees for the rest of this session.
// The rules are shared with the parent portal (parent/includes/own-islamiyyah.php).
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../parent/includes/own-islamiyyah.php';

header('Content-Type: application/json; charset=utf-8');

$student_id = (int) ($_POST['id'] ?? 0);
$class_id = (int) ($_POST['class'] ?? 0);
$days = is_string($_POST['days'] ?? null) ? $_POST['days'] : '';

if ($student_id <= 0 || $class_id <= 0 || $days === '') {
    echo json_encode(['success' => false, 'message' => 'Please select a student, an Islamiyyah class and the days.']);
    exit;
}

$result = islamiyyah_enrol($pdo, $student_id, $class_id, $days, (string) $curr_session, (int) $term);
if (!$result['success'] && strpos($result['message'], 'No Islamiyyah fees') === 0) {
    $result['message'] .= ' Add them under Administration > Islamiyyah first.';
}
if ($result['success']) {
    require_once __DIR__ . '/../../includes/fee-ledger.php';
    fee_notice_parents($pdo, $student_id, null, 'invoice', 'Islamiyyah enrolment', $result['name'] . ' was enrolled in Islamiyyah. New invoices: ₦' . number_format((float) $result['amount'], 2) . '.');
}
unset($result['name']);
echo json_encode($result);
