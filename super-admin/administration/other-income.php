<?php
// Administration > Finance > Other income: hall rent, donations, book sales and so on. The page itself is includes/money-page.php, shared with School Expenses.
declare(strict_types=1);

$moneyKind  = 'income';
$pageTitle  = 'Other income';
$activePage = 'other-income';
require_once __DIR__ . '/../settings.php';
require __DIR__ . '/../includes/money-page.php';
