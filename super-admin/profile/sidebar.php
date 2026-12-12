<?php
// My Account sidebar (profile pages).
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'My Account'],
    ['label' => 'Profile', 'href' => 'index.php', 'icon' => 'user'],
    ['label' => 'Settings', 'href' => 'settings.php', 'icon' => 'lock'],
    ['heading' => 'Go to'],
    ['label' => 'Administration', 'href' => '../administration/', 'icon' => 'grid'],
]);
