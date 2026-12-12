<?php
// HR > Departments: delete a department, but only when nothing uses it.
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
    $st = $pdo->prepare('SELECT department FROM departments WHERE id = ?');
    $st->execute([$id]);
    $name = $st->fetchColumn();
    if ($name === false) {
        $out(false, 'Department not found.');
    }

    $st = $pdo->prepare('SELECT designation FROM designations WHERE department_id = ? ORDER BY designation');
    $st->execute([$id]);
    $designations = $st->fetchAll(PDO::FETCH_COLUMN);
    $st = $pdo->prepare('SELECT COUNT(*) FROM staffs s LEFT JOIN designations g ON g.id = s.designation_id
        WHERE s.department_id = ? OR g.department_id = ?');
    $st->execute([$id, $id]);
    $staff = (int) $st->fetchColumn();

    if ($designations || $staff) {
        $parts = [];
        if ($staff) {
            $parts[] = $staff . ' staff member' . ($staff === 1 ? '' : 's');
        }
        if ($designations) {
            $parts[] = count($designations) . ' designation' . (count($designations) === 1 ? '' : 's') . ' (' . implode(', ', array_slice($designations, 0, 5)) . (count($designations) > 5 ? ', …' : '') . ')';
        }
        $out(false, '"' . trim((string) $name) . '" cannot be deleted: it still has ' . implode(' and ', $parts)
            . '. Move them to another department first, or rename this one instead.');
    }

    $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Delete department', 'hr/department.php', 'Deleted department "' . trim((string) $name) . '"');
    $out(true, 'Department removed.');
} catch (PDOException $e) {
    error_log('remove-department: ' . $e->getMessage());
    $out(false, 'Could not remove the department. Please try again.');
}
