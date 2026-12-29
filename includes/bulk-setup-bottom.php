<?php
/** Closes what bulk-setup-top.php opened. $extraScripts: the page's own script. */
echo '</div></div></div>';
$extraScripts = form_script('form-guard') . bulk_js() . ($extraScripts ?? '');
if (ui_here()['portal'] === 'admin') {
    require __DIR__ . '/../admin/includes/page-bottom.php';
} else {
    echo '</main>';
    require_once __DIR__ . '/../super-admin/includes/foot.php';
}
