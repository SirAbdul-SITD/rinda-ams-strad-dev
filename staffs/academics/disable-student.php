<?php
// Disabling students is an admin action; teachers are sent to their dashboard.
require_once '../settings.php';
header('Location: index.php');
exit;
