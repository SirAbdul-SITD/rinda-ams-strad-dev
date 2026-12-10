<?php
// Sends messages scheduled in Messages > compose ("Send later").
// Run it every minute or five from the server's cron, for example:
//   */5 * * * * php /path/to/rinda/cron/send-scheduled-messages.php >/dev/null 2>&1
// Without cron, due messages still go out the next time someone opens a page
// in the Messages module, just less punctually.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/message-send.php';

$pdo = create_pdo();
$SCH = school_info($pdo);
$n = msg_run_scheduled($pdo, $SCH, 20);
if ($n) {
    echo date('c') . " sent $n scheduled message(s)\n";
}
