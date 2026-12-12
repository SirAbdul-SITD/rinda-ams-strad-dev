<?php
// Admin portal, Profile sidebar.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'My account'],
    ['label' => 'My Profile', 'href' => 'index.php', 'icon' => 'user'],
    ['label' => 'Change Password', 'href' => '../change-password.php', 'icon' => 'lock'],
]);
