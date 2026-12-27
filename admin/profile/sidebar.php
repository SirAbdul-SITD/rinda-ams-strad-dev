<?php
// Admin portal, Profile sidebar.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'My account'],
    ['label' => 'My Profile', 'href' => 'index.php', 'icon' => 'user'],
    ['label' => 'Edit Profile', 'href' => 'edit_profile.php', 'icon' => 'edit'],
    ['label' => 'Messages', 'href' => 'messages.php', 'icon' => 'mail'],
    ['label' => 'Help Requests', 'href' => 'support.php', 'icon' => 'life-buoy'],
    ['label' => 'Change Password', 'href' => '../change-password.php', 'icon' => 'lock'],
    ['heading' => 'My work'],
    ['label' => 'My Payslips', 'href' => 'payslips.php', 'icon' => 'file-text'],
    ['label' => 'My Attendance', 'href' => 'my_attendance.php', 'icon' => 'calendar'],
    ['label' => 'Request Leave', 'href' => 'request_leave.php', 'icon' => 'clock'],
    ['label' => 'My Penalties', 'href' => 'penalties.php', 'icon' => 'alert-triangle'],
]);
