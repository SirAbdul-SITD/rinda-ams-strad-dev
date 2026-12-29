<?php
// Administration > Finance > School Expenses. The page itself is includes/money-page.php, shared with Other income.
declare(strict_types=1);

$moneyKind  = 'expense';
$pageTitle  = 'School Expenses';
$activePage = 'expenses';
require_once __DIR__ . '/../settings.php';
require __DIR__ . '/../includes/money-page.php';
