<?php
/** Opens a "many classes at once" page in the super-admin or the admin portal. Before it: $pageTitle. Closed by bulk-setup-bottom.php. */
$extraHead = ($extraHead ?? '') . bulk_css();
if (ui_here()['portal'] === 'admin') {
    require __DIR__ . '/../admin/includes/page-top.php';
} else {
    require_once __DIR__ . '/../super-admin/includes/head.php';
    rinda_ui_top();
    rinda_ui_menu();
    echo '<main role="main" class="main-content">';
}
echo '<div class="container-fluid"><div class="row justify-content-center"><div class="col-12 col-xl-11">';
