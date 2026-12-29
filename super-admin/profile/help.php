<?php
// My account > Help (bursar): what the account can do and how, in a few lines. The main account can read it too.
declare(strict_types=1);

$pageTitle  = 'Help';
$activePage = 'help';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/ui.php';

$new = static fn(string $file): bool => bursar_has('administration/' . $file);
/** [question, answer, page to open, button text] */
$help = array_filter([
    ['Take a payment', $new('family-payment.php')
        ? 'Open Take a payment, find the parent or child, and type what was paid. One payment can cover several children.'
        : 'Open Student Invoices, find the child, and choose Payments & discounts. Type the amount, how it was paid and the date, then save. The parents are told.',
        $new('family-payment.php') ? 'administration/family-payment.php' : 'administration/invoices.php', $new('family-payment.php') ? 'Take a payment' : 'Student Invoices'],
    ['Print a receipt', 'On Student Invoices, open the menu at the end of the row and choose Print receipt. It is there once something has been paid.', 'administration/invoices.php', 'Student Invoices'],
    ['Correct a payment typed by mistake', 'Open the invoice with Payments & discounts. Every payment is listed there and can be cancelled with a reason. The balance goes back to what it was.', 'administration/invoices.php', 'Student Invoices'],
    ['Give a discount or add a charge', 'Open the invoice with Payments & discounts and use Discount or Extra charge.', 'administration/invoices.php', 'Student Invoices'],
    ['See what a family owes', 'Find the child by name. The card shows the parents, their phones and every term.', 'administration/student-card.php', 'Find a student'],
    ['Remind a parent', 'On Student Invoices, open the menu at the end of the row and choose Send Reminder. The parent gets an email and a line in their bell.', 'administration/invoices.php', 'Student Invoices'],
    ['Create the invoices of a term', 'Set the amounts under General Fees first, then open Create Invoices. It shows what will be made before anything is saved.', 'administration/create-invoices.php', 'Create Invoices'],
    ['Meals, shuttle and other services', 'Open the service in the menu, then its members. Add a child, or mark the service as paid.', 'administration/lunch-membership.php', 'Lunch members'],
    ['Shop orders', 'Mark an order as paid when the money is in. Handing the items over stays with the shop.', 'shop/orders.php', 'Shop orders'],
    ['Record what the school spent', 'Open School Expenses and choose New.', 'administration/expenses.php', 'School Expenses'],
]);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top(['title' => 'Help']);
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header('Help for the bursar', 'How the money pages work.') ?>
    <?php foreach ($help as $i => [$title, $text, $page, $button]): ?>
      <details class="fold"<?= $i === 0 ? ' open' : '' ?>><summary><span class="row-main"><?= dash_h($title) ?></span></summary>
        <div class="block-body"><p><?= dash_h($text) ?></p><a class="btn btn-outline-primary" style="min-height:44px" href="../<?= dash_h($page) ?>"><?= dash_h($button) ?></a></div></details>
    <?php endforeach; ?>
    <section class="block mt-4">
      <header class="block-head"><h2>What a bursar does not see</h2></header>
      <div class="block-body"><p class="mb-0">Salaries, staff, results, health details, documents, messages to everybody, settings and backups. If you need one of these, ask the person who looks
        after the main school account. That person also gives a new password, under Settings, Permissions, Bursars.</p></div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
