<?php
// Administration > Shuttle subscribers. The page itself is administration/membership-page.php.
$membership = [
    'title'        => 'Shuttle Subscribers',
    'active'       => 'shuttle-membership',
    'service'      => 'Shuttle',
    'table'        => 'shuttle_members',
    'plan_table'   => 'routes',
    'plan_col'     => 'route_id',
    'fee_col'      => 'fare',
    'plan_select'  => 'r.route, r.type, r.category, r.fare AS amount',
    'plan_label'   => fn($p) => ($p["route"] ?? "") . " (" . ($p["type"] ?? "") . ", " . ($p["category"] ?? "") . ")",
    'plan_heading' => 'Route',
    'manage_href'  => 'shuttle.php',
    'manage_label' => 'Manage Routes',
    'plan_duration' => false,
];
require __DIR__ . '/membership-page.php';
