<?php
// HR > Designations: delete a designation, but only when no staff hold it.
declare(strict_types=1);

require('../settings.php');
header('Content-Type: application/json; charset=utf-8');

$out = function (bool $ok, string $msg): void {
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $out(false, 'Your session expired. Please reload the page and try again.');
}
$id = (int) ($_POST['id'] ?? 0);

try {
    $st = $pdo->prepare('SELECT designation FROM designations WHERE id = ?');
    $st->execute([$id]);
    $name = $st->fetchColumn();
    if ($name === false) {
        $out(false, 'Designation not found.');
    }

    $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE designation_id = ? ORDER BY first_name");
    $st->execute([$id]);
    $staff = $st->fetchAll(PDO::FETCH_COLUMN);
    if ($staff) {
        $n = count($staff);
        $out(false, '"' . trim((string) $name) . '" cannot be deleted: ' . $n . ' staff member' . ($n === 1 ? ' holds' : 's hold') . ' it ('
            . implode(', ', array_slice($staff, 0, 5)) . ($n > 5 ? ', …' : '') . '). Give them another designation first (HR > Staff > Edit), or rename this one instead.');
    }

    $pdo->prepare('DELETE FROM designations WHERE id = ?')->execute([$id]);
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Delete designation', 'hr/designation.php', 'Deleted designation "' . trim((string) $name) . '"');
    $out(true, 'Designation removed.');
} catch (PDOException $e) {
    error_log('remove-designation: ' . $e->getMessage());
    $out(false, 'Could not remove the designation. Please try again.');
}
