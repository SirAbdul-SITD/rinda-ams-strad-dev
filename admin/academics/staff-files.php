<?php
// Staff photo and documents from the admin portal. Only when the super admin has
// switched on "Staff photos and documents" in Settings > Permissions.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/staff-files.php';

if (!admin_can($pdo, 'staff_files')) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        http_response_code(403);
        exit('Staff documents are not available to admins on this school. Ask the super admin to switch them on.');
    }
    $_SESSION['staff_files_flash'] = ['danger', 'Staff photos and documents are switched off for admins. Ask the super admin to switch them on in Settings > Permissions.'];
    $id = (int) ($_POST['staff_id'] ?? 0);
    header('Location: ' . ($id > 0 ? 'staff.php?id=' . $id : 'staffs.php'));
    exit;
}

staff_files_endpoint($pdo);
