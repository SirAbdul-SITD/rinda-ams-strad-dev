<?php
// HR > Penalties > Edit: save a penalty from the Edit dialog.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

function penalty_fail(string $message): void
{
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$penaltyId = (int) ($_POST['penalty_id'] ?? 0);
$staffId = (int) ($_POST['staff_id'] ?? 0);
$typeId = (int) ($_POST['penalty_type_id'] ?? 0);
$date = trim((string) ($_POST['date'] ?? ''));
$amountRaw = $_POST['price'] ?? $_POST['amount'] ?? '';
$description = trim((string) ($_POST['description'] ?? ''));
$status = (string) ($_POST['status'] ?? 'active');
$linked = $pdo->prepare('SELECT payroll_id FROM penalties WHERE id = ?');
$linked->execute([$penaltyId]);
if ($linked->fetchColumn()) {
    echo json_encode(['success' => false, 'message' => 'This penalty is already on a payroll, so it cannot be edited. Delete or recalculate that unpaid payroll first.']);
    exit;
}

if ($penaltyId <= 0 || $staffId <= 0 || $typeId <= 0 || $date === '' || $amountRaw === '') {
    penalty_fail('Staff, penalty type, date and amount are required.');
}
if (!is_numeric($amountRaw) || (float) $amountRaw < 0) {
    penalty_fail('Amount must be a number of zero or more.');
}
if (!in_array($status, ['open', 'active', 'pending', 'resolved'], true)) {
    penalty_fail('Invalid status.');
}
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    penalty_fail('Invalid date.');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM penalties WHERE id = ? FOR UPDATE');
    $stmt->execute([$penaltyId]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$old) {
        penalty_fail('Penalty not found.');
    }
    $was = is_string($_POST['was'] ?? null) ? $_POST['was'] : '';
    if ($was !== '' && $was !== hr_penalty_mark($old)) {
        penalty_fail('Someone changed this penalty after you opened it, so nothing was saved. Load the page again to see it as it is now.');
    }
    if (!empty($old['payroll_id'])) { // a payroll prepared in the meantime
        penalty_fail('This penalty is already on a payroll, so it cannot be edited. Delete or recalculate that unpaid payroll first.');
    }
    $oldStatus = $old['status'];
    if ($status === 'open') { // "Not settled" on the page: what is stored stays as it is
        $status = $oldStatus === 'resolved' ? 'pending' : $oldStatus;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM staffs WHERE id = ?');
    $stmt->execute([$staffId]);
    if (!$stmt->fetchColumn()) {
        penalty_fail('Staff member not found.');
    }

    $stmt = $pdo->prepare('SELECT type_name FROM penalty_types WHERE id = ?');
    $stmt->execute([$typeId]);
    $typeName = $stmt->fetchColumn();
    if ($typeName === false) {
        penalty_fail('Penalty type not found.');
    }

    // Keep resolved_at in step with the status.
    $resolvedSql = $status === 'resolved'
        ? ($oldStatus === 'resolved' ? 'resolved_at' : 'CURRENT_TIMESTAMP')
        : 'NULL';
    $stmt = $pdo->prepare("UPDATE penalties SET staff_id = ?, penalty_type_id = ?, type = ?, date = ?,
        amount = ?, description = ?, status = ?, resolved_at = $resolvedSql WHERE id = ?");
    $stmt->execute([$staffId, $typeId, mb_substr((string) $typeName, 0, 50), $date, (float) $amountRaw,
        $description, $status, $penaltyId]);
    $pdo->commit();

    $day = date('j M Y', strtotime($date));
    if ((int) $old['staff_id'] !== $staffId) {
        hr_record_notice($pdo, [(int) $old['staff_id']], "A penalty was removed from your record: {$old['type']}.", 'p' . $penaltyId);
        hr_record_notice($pdo, [$staffId], "A penalty was added to your record: $typeName, $day.", 'p' . $penaltyId);
    } elseif ($status === 'resolved' && $oldStatus !== 'resolved') {
        hr_record_notice($pdo, [$staffId], "A penalty on your record is settled: $typeName, $day.", 'p' . $penaltyId);
    } elseif ($old['type'] !== mb_substr((string) $typeName, 0, 50) || $old['date'] !== $date || $oldStatus !== $status || abs((float) $old['amount'] - (float) $amountRaw) > 0.004) {
        hr_record_notice($pdo, [$staffId], "A penalty on your record was changed: $typeName, $day.", 'p' . $penaltyId);
    }

    echo json_encode(['success' => true, 'message' => 'Penalty updated successfully']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('update-penalty: ' . $e->getMessage());
    penalty_fail('Could not update the penalty.');
}
