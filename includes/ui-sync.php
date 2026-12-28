<?php
/**
 * Copies the look (super-admin/ui) to the other portals. Run it after changing anything in super-admin/ui:
 *   php includes/ui-sync.php            copy
 *   php includes/ui-sync.php --check    only say whether the copies are up to date
 * Each portal keeps its own copy because a portal may be served from its own web address.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
$old = 0;
foreach (['admin', 'staffs', 'parent', 'student'] as $portal) {
    $to = "$root/$portal/ui";
    if (!$check && !is_dir($to)) {
        mkdir($to, 0755, true);
    }
    $want = [];
    foreach (glob("$root/super-admin/ui/*") as $file) {
        $name = basename($file);
        $want[] = $name;
        if (!is_file("$to/$name") || md5_file($file) !== md5_file("$to/$name")) {
            $old++;
            echo ($check ? 'out of date: ' : 'copied: ') . "$portal/ui/$name\n";
            if (!$check) {
                copy($file, "$to/$name");
            }
        }
    }
    foreach (glob("$to/*") as $file) {
        if (!in_array(basename($file), $want, true)) {
            $old++;
            echo ($check ? 'no longer needed: ' : 'removed: ') . "$portal/ui/" . basename($file) . "\n";
            if (!$check) {
                unlink($file);
            }
        }
    }
}
echo $old ? '' : "All copies are up to date.\n";
exit($check && $old ? 1 : 0);
