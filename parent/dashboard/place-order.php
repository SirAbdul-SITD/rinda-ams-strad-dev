<?php
// My basket > Place order: one order of everything in the basket. Prices and stock are read again here (includes/shop-basket.php).
require_once '../settings.php';
require_once __DIR__ . '/../includes/shop-page.php';

$text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: basket.php', true, 303);
    exit;
}
if (isset($_POST['product_id'])) { // a store page that was open since before the basket
    http_response_code(422);
    echo 'This page is out of date. Reload it and try again.';
    exit;
}
$back = static function (string $why) use ($text): void {
    $_SESSION['shop_note'] = mb_substr($text('note'), 0, 300);
    shop_flash(false, $why);
    header('Location: basket.php', true, 303);
    exit;
};
if (!shop_token_ok()) {
    $back('You were away for a while. Nothing was ordered yet. Please check your basket and try again.');
}
$note = mb_substr(trim((string) preg_replace('/[ \t]+/', ' ', str_replace("\r", '', $text('note')))), 0, 300);
$token = preg_match('/^[0-9a-f]{24}$/', $text('token')) ? $text('token') : '';
try {
    $r = basket_order($pdo, ['id' => (int) $user_id, 'name' => $full_name, 'phone' => $user_phone, 'email' => $user_email], $token, $text('seen'), $note);
} catch (PDOException $e) {
    error_log('parent place-order: ' . $e->getMessage());
    $r = ['ok' => false, 'message' => 'Your order could not be saved. Please try again.'];
}
if (!$r['ok']) {
    $back($r['message']);
}
$order = shop_own_order($pdo, $r['order_id'], (int) $user_id);
if (!$r['again']) {
    shop_order_placed($pdo, $SCH, $order, $note);
}
shop_flash(true, 'Your order ' . $order['order_ref'] . ' is placed. The total is ' . shop_money((float) $order['total']) . '.', true);
header('Location: orders.php', true, 303);
exit;
