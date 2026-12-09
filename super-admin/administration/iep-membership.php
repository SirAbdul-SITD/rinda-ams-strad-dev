<?php
// Administration > IEP subscribers. The page itself is administration/membership-page.php.
$membership = [
    'title'        => 'IEP Subscribers',
    'active'       => 'iep-membership',
    'service'      => 'IEP',
    'table'        => 'iep_members',
    'plan_table'   => 'iep_fees',
    'plan_col'     => 'iep_id',
    'fee_col'      => 'fee',
    'plan_select'  => 'r.category, r.duration, r.amount',
    'plan_label'   => fn($p) => trim(($p["category"] ?? "") . " — " . ($p["duration"] ?? ""), " —"),
    'plan_heading' => 'Category',
    'manage_href'  => 'iep.php',
    'manage_label' => 'Manage IEP Categories',
    'plan_duration' => true,
];
require __DIR__ . '/membership-page.php';
