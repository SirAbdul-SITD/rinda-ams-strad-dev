<?php
// Called by the open page (student/includes/page-bottom.php): "someone is still here", or with ?idle=1 "nobody has touched this
// page for 20 minutes". settings.php does the work: it keeps the session going, or ends it and answers 401.
if (isset($_GET['idle'])) {
    define('STUDENT_ASKS_IDLE', true);
}
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest'; // always a short answer, never a page
require __DIR__ . '/settings.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo '{"ok":true}';
