<?php
// Staff portal: details of one of the signed-in staff member's own leave requests.
declare(strict_types=1);
require '../settings.php';
header('Content-Type: application/json');

$st = $pdo->prepare("SELECT la.id, la.start_date, la.end_date, la.days, la.explanatory_note, LOWER(la.status) AS status,
        la.create_datetime AS created_at, la.decided_at, la.decision_note, lc.category AS category_name
    FROM leave_applications la LEFT JOIN leave_categories lc ON la.category_id = lc.id
    WHERE la.id = ? AND la.staff_id = ?");
$st->execute([(int) ($_POST['id'] ?? $_GET['id'] ?? 0), (int) $user_id]);
$leave = $st->fetch(PDO::FETCH_ASSOC);
echo json_encode($leave ? ['success' => true, 'leave' => $leave] : ['success' => false, 'message' => 'Leave request not found.']);
