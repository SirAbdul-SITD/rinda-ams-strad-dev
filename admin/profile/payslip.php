<?php
// Admin portal: print view of one of the signed-in admin's own paid payslips. Same rules as the
// staff portal, so the same file does the work; its ../settings.php is this portal's, because
// it is found from the folder of the page that was asked for.
declare(strict_types=1);
chdir(__DIR__);
require __DIR__ . '/../../staffs/profile/payslip.php';
