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

// Bill only what the parent was shown: the fees or the term may have changed since the page opened.
try {
    $lines = islamiyyah_bill(islamiyyah_fees_for($pdo, (int) $_POST['class'], $_POST['days']), max(1, min(3, (int) $term)));
    $due = array_sum(array_column($lines, 1));
} catch (Throwable $e) {
    error_log('parent islamiyyah price check: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
    exit;
}
if ($lines && abs($due - (float) (is_string($_POST['shown_total'] ?? null) ? $_POST['shown_total'] : 0)) > 0.005) {
    echo json_encode(['success' => false, 'message' => 'The fees have changed. Please refresh the page and check the new price.']);
    exit;
}

$result = islamiyyah_enrol($pdo, (int) $_POST['id'], (int) $_POST['class'], $_POST['days'], (string) $curr_session, (int) $term, (int) $user_id);
if (!$result['success'] && preg_match('/already|No Islamiyyah fees/', $result['message'])) {
    $result['message'] .= ' Please contact the school for help.';
}
if ($result['success']) {
    require_once __DIR__ . '/../../includes/notices.php';
    notice_owners($pdo, 'service_new', 'New Islamiyyah enrolment', [$result['name'] . ' was enrolled in Islamiyyah by a parent.', 'A parent enrolled a child in Islamiyyah.'],
        'administration/islamiyyah-membership.php', 'islamiyyah' . (int) $_POST['id']);
}
unset($result['name']);
echo json_encode($result);
