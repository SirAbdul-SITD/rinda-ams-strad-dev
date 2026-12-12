<?php
// Shared by staff.php and edit_staff.php: which staff record was asked for.
// The Staff list posts staff_id (with the CSRF token); links use ?id=.

function requested_staff_id(): int
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return 0;
        }
        return (int) ($_POST['staff_id'] ?? 0);
    }
    return (int) ($_GET['id'] ?? 0);
}

function load_staff(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT s.*, d.designation, dp.department
        FROM staffs s
        LEFT JOIN designations d ON d.id = s.designation_id
        LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, d.department_id)
        WHERE s.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
