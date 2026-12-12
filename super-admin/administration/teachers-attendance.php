<?php
// Staff attendance lives in HR > Attendance. This old address had only a
// static demo table, so send anyone with a bookmark to the real page.
require_once __DIR__ . '/../settings.php';
header('Location: ../hr/attendance.php', true, 301);
exit;
