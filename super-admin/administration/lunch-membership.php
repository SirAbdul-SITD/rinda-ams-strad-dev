<?php
// Administration > Lunch subscribers. The page itself is administration/membership-page.php.
$membership = [
    'title'        => 'Lunch Subscribers',
    'active'       => 'lunch-membership',
    'service'      => 'Lunch',
    'table'        => 'lunch_members',
    'plan_table'   => 'lunch_fees',
    'plan_col'     => 'lunch_id',
    'fee_col'      => 'fee',
    'plan_select'  => 'r.category, r.duration, r.amount',
    'plan_label'   => fn($p) => trim(($p["category"] ?? "") . " — " . ($p["duration"] ?? ""), " —"),
    'plan_heading' => 'Plan',
    'manage_href'  => 'lunch.php',
    'manage_label' => 'Manage Plans',
    'plan_duration' => false,
];
require __DIR__ . '/membership-page.php';
