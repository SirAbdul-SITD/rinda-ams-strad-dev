<?php
// Administration > Shadow Teacher subscribers. The page itself is administration/membership-page.php.
$membership = [
    'title'        => 'Shadow Teacher Subscribers',
    'active'       => 'shadow-membership',
    'service'      => 'Shadow Teacher',
    'table'        => 'shadow_members',
    'plan_table'   => 'shadow_fees',
    'plan_col'     => 'shadow_id',
    'fee_col'      => 'fee',
    'plan_select'  => 'r.category, r.duration, r.amount',
    'plan_label'   => fn($p) => trim(($p["category"] ?? "") . " — " . ($p["duration"] ?? ""), " —"),
    'plan_heading' => 'Category',
    'manage_href'  => 'shadow.php',
    'manage_label' => 'Manage Shadow Categories',
    'plan_duration' => true,
];
require __DIR__ . '/membership-page.php';
