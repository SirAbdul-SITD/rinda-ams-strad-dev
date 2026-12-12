<?php
// Administration > Breakfast subscribers. The page itself is administration/membership-page.php.
$membership = [
    'title'        => 'Breakfast Subscribers',
    'active'       => 'breakfast-membership',
    'service'      => 'Breakfast',
    'table'        => 'breakfast_members',
    'plan_table'   => 'breakfast_fees',
    'plan_col'     => 'breakfast_id',
    'fee_col'      => 'fee',
    'plan_select'  => 'r.category, r.duration, r.amount',
    'plan_label'   => fn($p) => trim(($p["category"] ?? "") . " — " . ($p["duration"] ?? ""), " —"),
    'plan_heading' => 'Plan',
    'manage_href'  => 'breakfast.php',
    'manage_label' => 'Manage Plans',
    'plan_duration' => false,
];
require __DIR__ . '/membership-page.php';
