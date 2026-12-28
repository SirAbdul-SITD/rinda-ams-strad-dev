<?php
// Sends messages scheduled in Messages > compose ("Send later"), and about twice an hour
// checks the school mailbox for bounced emails (when BOUNCE_IMAP_HOST is set; --bounces forces it).
// It also sends the reminders of includes/notice-reminders.php.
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
require_once __DIR__ . '/../includes/mail-bounce.php';

$pdo = create_pdo();
$SCH = school_info($pdo);
$n = msg_run_scheduled($pdo, $SCH, 20);
if ($n) {
    echo date('c') . " sent $n scheduled message(s)\n";
}
require_once __DIR__ . '/../includes/notice-reminders.php';
notice_tick($pdo); // an online class in 10 minutes, voting that opens or ends, books and homework due, events tomorrow
if (bounce_configured() && !demo_on() && ((int) date('i') % 30 < 5 || in_array('--bounces', $argv ?? [], true))) {
    $b = bounce_check($pdo);
    if (!$b['ok']) {
        echo date('c') . ' bounce check: ' . $b['error'] . "\n";
    } elseif ($b['bounced']) {
        echo date('c') . " {$b['bounced']} email(s) bounced\n";
    }
}
