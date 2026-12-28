<?php
/**
 * How a shop order is paid. A new order starts as "Not paid" and the office marks it paid under
 * Shop > Orders. Orders made before this keep what they have (always "Cash").
 */

if (!function_exists('shop_payment_new')) {
    define('SHOP_NOT_PAID', 'Not paid');
    define('SHOP_PAID_BY', ['Cash', 'Bank transfer', 'Card (POS)']);

    /** orders.payment can hold $value (it is plain text; an older database may allow only a fixed list or fewer letters). */
    function shop_payment_fits(PDO $pdo, string $value): bool
    {
        static $type = null;
        $type ??= strtolower((string) ($pdo->query("SHOW COLUMNS FROM orders LIKE 'payment'")->fetch(PDO::FETCH_ASSOC)['Type'] ?? ''));
        if (preg_match('/^(var)?char\((\d+)\)/', $type, $m)) {
            return mb_strlen($value) <= (int) $m[2];
        }
        return str_contains($type, 'text') || str_contains($type, "'" . strtolower($value) . "'");
    }

    /** What a new order starts with. */
    function shop_payment_new(PDO $pdo): string
    {
        return shop_payment_fits($pdo, SHOP_NOT_PAID) ? SHOP_NOT_PAID : 'Cash';
    }

    function shop_payment_unpaid(?string $payment): bool
    {
        return strcasecmp(trim((string) $payment), SHOP_NOT_PAID) === 0;
    }

    /** The words people see for orders.payment. */
    function shop_payment_text(?string $payment): string
    {
        return shop_payment_unpaid($payment) ? 'Not paid yet' : (string) $payment;
    }
}
