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

    /** May parents cancel their own orders? A switch in Settings > Store; on until the school turns it off. */
    function shop_parent_cancel_on(PDO $pdo): bool
    {
        try {
            $st = $pdo->prepare("SELECT value FROM app_settings WHERE name = 'shop_parent_cancel'");
            $st->execute();
            return $st->fetchColumn() !== '0';
        } catch (PDOException $e) {
            return true; // nothing was ever saved in Settings
        }
    }

    /** Why a parent can no longer cancel this order, or '': only while it is not paid and the school has not handled it. */
    function shop_parent_cancel_problem(array $order): string
    {
        if (strcasecmp((string) $order['status'], 'Cancelled') === 0) {
            return 'This order is already cancelled.';
        }
        if (strcasecmp((string) $order['status'], 'Processing') !== 0) {
            return 'The school has already handled this order. Please ask the school.';
        }
        return shop_payment_unpaid($order['payment']) ? '' : 'This order may already be paid. Please ask the school.';
    }

    /** The coloured word for the status of an order. */
    function shop_status_badge(?string $status): string
    {
        $tone = ['completed' => 'success', 'cancelled' => 'secondary', 'processing' => 'info'][strtolower(trim((string) $status))] ?? 'warning';
        return '<span class="badge badge-pill badge-' . $tone . '">' . htmlspecialchars((string) $status, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    /** How an order was paid. */
    function shop_payment_badge(?string $payment): string
    {
        return shop_payment_unpaid($payment) ? '<span class="badge badge-pill badge-warning">Not paid yet</span>'
            : htmlspecialchars((string) $payment, ENT_QUOTES, 'UTF-8');
    }
}
