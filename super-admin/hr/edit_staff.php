<?php
// HR > Staff > Edit: the Add Staff form, filled in with this staff's details.
require_once '../settings.php';
require_once __DIR__ . '/staff-lookup.php';

$edit_staff = load_staff($pdo, requested_staff_id());
if (!$edit_staff) {
    header('Location: staffs.php');
    exit;
}

require __DIR__ . '/add-staff.php';
