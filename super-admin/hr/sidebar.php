<?php
// HR module sidebar. Only HR pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Staff'],
    ['label' => 'Staff Directory', 'href' => 'staffs.php', 'icon' => 'users',
     'match' => ['add-staff.php', 'staff.php', 'edit_staff.php', 'staffs-input.php']],
    ['label' => 'Departments', 'href' => 'department.php', 'icon' => 'briefcase'],
    ['label' => 'Designations', 'href' => 'designation.php', 'icon' => 'book'],

    ['heading' => 'Attendance'],
    ['label' => 'Attendance', 'href' => 'attendance.php', 'icon' => 'calendar'],
    ['label' => 'Monthly Summary', 'href' => 'attendance-summary.php', 'icon' => 'bar-chart-2'],
    ['label' => 'Import Fingerprint Log', 'href' => 'attendance-import.php', 'icon' => 'upload'],
    ['label' => 'Fingerprints', 'href' => 'fingerprints.php', 'icon' => 'cpu'],

    ['heading' => 'Leave'],
    ['label' => 'Leave Applications', 'href' => 'leave-application.php', 'icon' => 'file-text'],
    ['label' => 'Pending Requests', 'href' => 'pending-leave.php', 'icon' => 'clock'],
    ['label' => 'Approved Leave', 'href' => 'approved-leave.php', 'icon' => 'check-square'],
    ['label' => 'Leave Balances', 'href' => 'leave-balances.php', 'icon' => 'pie-chart'],
    ['label' => 'Leave Categories', 'href' => 'leave-category.php', 'icon' => 'copy'],

    ['heading' => 'Pay & Discipline'],
    ['label' => 'Payroll', 'href' => 'payroll.php', 'icon' => 'dollar-sign',
     'match' => ['view-payslip.php', 'payroll-export.php']],
    ['label' => 'Salary Structure', 'href' => 'salary-structure.php', 'icon' => 'layers'],
    ['label' => 'Loans & Advances', 'href' => 'loans.php', 'icon' => 'credit-card'],
    ['label' => 'HR Settings', 'href' => 'payroll-settings.php', 'icon' => 'sliders'],
    ['label' => 'Penalties', 'href' => 'penalties.php', 'icon' => 'alert-triangle',
     'match' => ['view-penalty.php']],
    ['label' => 'Penalty Types', 'href' => 'penalties-types.php', 'icon' => 'list'],

    ['heading' => 'Communication'],
    ['label' => 'Message Center', 'href' => 'message.php', 'icon' => 'mail'],
]);
