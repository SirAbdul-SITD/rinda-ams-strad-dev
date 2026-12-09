<?php
// Settings module sidebar.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'School'],
    ['label' => 'School & Term', 'href' => 'index.php', 'icon' => 'settings'],
    ['label' => 'Academic Years', 'href' => 'sessions.php', 'icon' => 'calendar'],
    ['heading' => 'Access'],
    ['label' => 'Permissions', 'href' => 'permissions.php', 'icon' => 'shield'],
]);
