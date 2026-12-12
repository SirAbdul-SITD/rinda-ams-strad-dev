<?php
// Shop module sidebar. Only Shop pages belong here.
require_once __DIR__ . '/../includes/module-sidebar.php';

render_module_sidebar([
    ['heading' => 'Dashboard'],
    ['label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'grid'],

    ['heading' => 'Store'],
    ['label' => 'Categories', 'href' => 'categories.php', 'icon' => 'tag'],
    ['label' => 'Products', 'href' => 'products.php', 'icon' => 'package'],
    ['label' => 'Orders', 'href' => 'orders.php', 'icon' => 'shopping-bag'],
]);
