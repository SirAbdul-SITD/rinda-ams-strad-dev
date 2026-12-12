<?php
// Administration module sidebar. Only Administration pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Finance'],
    ['label' => 'General Fees', 'href' => 'fees.php', 'icon' => 'layers'],
    ['label' => 'Student Invoices', 'href' => 'invoices.php', 'icon' => 'file-text',
     'match' => ['invoice.php', 'update-invoice-status.php']],
    ['label' => 'Create Invoices', 'href' => 'create-invoices.php', 'icon' => 'plus-square'],
    ['label' => 'School Expenses', 'href' => 'expenses.php', 'icon' => 'credit-card'],

    ['heading' => 'School'],
    ['label' => 'Academic Calendar', 'href' => 'calendar.php', 'icon' => 'calendar'],
    ['label' => 'Notice Board', 'href' => 'notice-board.php', 'icon' => 'bell'],

    ['heading' => 'Services'],
    ['label' => 'Hostel', 'icon' => 'home', 'children' => [
        ['label' => 'Hostels', 'href' => 'hostel.php'],
        ['label' => 'Rooms', 'href' => 'room-types.php'],
        ['label' => 'Membership', 'href' => 'hostel-membership.php'],
    ]],
    ['label' => 'Transport', 'icon' => 'truck', 'children' => [
        ['label' => 'Vehicles', 'href' => 'vehicles.php'],
        ['label' => 'Drivers', 'href' => 'drivers.php'],
        ['label' => 'Routes', 'href' => 'route.php'],
        ['label' => 'Shuttle Plans', 'href' => 'shuttle.php'],
        ['label' => 'Shuttle Members', 'href' => 'shuttle-membership.php'],
    ]],
    ['label' => 'Meals', 'icon' => 'coffee', 'children' => [
        ['label' => 'Breakfast Plans', 'href' => 'breakfast.php'],
        ['label' => 'Breakfast Members', 'href' => 'breakfast-membership.php'],
        ['label' => 'Lunch Plans', 'href' => 'lunch.php'],
        ['label' => 'Lunch Members', 'href' => 'lunch-membership.php'],
    ]],
    ['label' => 'Special Programs', 'icon' => 'star', 'children' => [
        ['label' => 'IEP Plans', 'href' => 'iep.php'],
        ['label' => 'IEP Members', 'href' => 'iep-membership.php'],
        ['label' => 'Shadow Plans', 'href' => 'shadow.php'],
        ['label' => 'Shadow Members', 'href' => 'shadow-membership.php'],
        ['label' => 'Islamiyyah Fees', 'href' => 'islamiyyah-fees.php'],
        ['label' => 'Islamiyyah Invoices', 'href' => 'islamiyyah.php'],
        ['label' => 'Islamiyyah Members', 'href' => 'islamiyyah-membership.php'],
    ]],
]);
