<?php
// This was a copy of the school shop's sales dashboard (every family's orders and
// best-selling products). Parents must not see school-wide sales, so it now just
// sends them to their own dashboard. Their own orders are on orders.php.
require_once('../settings.php');
header('Location: index.php');
exit;
