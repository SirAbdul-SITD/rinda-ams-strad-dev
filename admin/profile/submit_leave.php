<?php
// Admin portal: the signed-in admin applies for leave. Same rules as the
// staff portal, so the same file does the work; its ../settings.php is this portal's, because
// it is found from the folder of the page that was asked for.
declare(strict_types=1);
chdir(__DIR__);
require __DIR__ . '/../../staffs/profile/submit_leave.php';
