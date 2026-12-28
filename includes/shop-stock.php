<?php
/**
 * School shop stock. An order takes its items off products.quantity_available when it is placed;
 * cancelling it puts them back, and reopening it takes them again. orders.stock_taken (added by
 * Settings > Database update) remembers which orders did
 * (0 = made before stock was counted, 1 = items taken, 2 = items put back), so older orders never change the count.
 */

if (!function_exists('shop_take_stock')) {
    define('SHOP_LOW_STOCK', 5); // this many or fewer left is "running low"

    /** After an order was saved: tells the super admins once, when $qty of a product took it down to the last few or to none. */
    function shop_tell_low_stock(PDO $pdo, int $productId, int $qty): void
    {
        require_once __DIR__ . '/notices.php';
        try {
            $st = $pdo->prepare('SELECT name, quantity_available FROM products WHERE id = ?');
            $st->execute([$productId]);
            $p = $st->fetch(PDO::FETCH_ASSOC);
            $left = (int) ($p['quantity_available'] ?? 0);
            if ($p && ($left <= 0 || ($left <= SHOP_LOW_STOCK && $left + $qty > SHOP_LOW_STOCK))) {
                notice_owners($pdo, 'stock_low', 'Shop stock', [$p['name'] . ($left > 0 ? ': only ' . $left . ' left.' : ' is out of stock.'), 'A product in the shop is running out.'], 'shop/products.php', 'p' . $productId);
            }
        } catch (Throwable $e) {
            error_log('shop_tell_low_stock: ' . $e->getMessage());
        }
    }

    /** Take $qty of a product; false when there is not enough. Safe when two parents order at once. */
    function shop_take_stock(PDO $pdo, int $productId, int $qty): bool
    {
        $st = $pdo->prepare('UPDATE products SET quantity_available = quantity_available - ? WHERE id = ? AND quantity_available >= ?');
        $st->execute([$qty, $productId, $qty]);
        return $st->rowCount() === 1;
    }

    /** orders.stock_taken is there (false until the school runs the Database update). */
    function shop_stock_tracked(PDO $pdo): bool
    {
        static $ok = null;
        return $ok ??= (bool) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'stock_taken'")->fetchColumn();
    }

    /**
     * Change an order's status and move its stock, all or nothing.
     * @return array{old: string, note: string} the status before, and what to tell the office about the stock
     * @throws RuntimeException with a message to show when a cancelled order can't be reopened
     */
    function shop_set_status(PDO $pdo, int $orderId, string $status): array
    {
        $tracked = shop_stock_tracked($pdo);
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT status' . ($tracked ? ', stock_taken' : '') . ' FROM orders WHERE id = ? FOR UPDATE');
            $st->execute([$orderId]);
            $o = $st->fetch(PDO::FETCH_ASSOC);
            if (!$o) {
                throw new RuntimeException('Order not found.');
            }
            $was = strcasecmp((string) $o['status'], 'Cancelled') === 0;
            $now = $status === 'Cancelled';
            $note = '';
            if ($was !== $now) {
                $st = $pdo->prepare('SELECT product_id, SUM(quantity) AS qty FROM order_items WHERE order_id = ? GROUP BY product_id ORDER BY product_id');
                $st->execute([$orderId]);
                $items = $st->fetchAll(PDO::FETCH_ASSOC);
                if ($now && $tracked && (int) $o['stock_taken'] === 1) {
                    $back = $pdo->prepare('UPDATE products SET quantity_available = quantity_available + ? WHERE id = ?');
                    foreach ($items as $i) {
                        $back->execute([(int) $i['qty'], (int) $i['product_id']]);
                    }
                    $pdo->prepare('UPDATE orders SET stock_taken = 2 WHERE id = ?')->execute([$orderId]);
                    $note = 'The items are back in stock.';
                } elseif ($now) {
                    $note = $tracked ? 'The stock was not changed, because this order was made before the Database update. If its items were taken off the count, add them back under Products.'
                        : 'The stock was not changed. Run Settings > Database update so that cancelling puts items back.';
                } elseif ($tracked && (int) $o['stock_taken'] === 2) {
                    foreach ($items as $i) {
                        if (!shop_take_stock($pdo, (int) $i['product_id'], (int) $i['qty'])) {
                            throw new RuntimeException('There is not enough stock to reopen this order. Add stock under Products first.');
                        }
                    }
                    $pdo->prepare('UPDATE orders SET stock_taken = 1 WHERE id = ?')->execute([$orderId]);
                    $note = 'The items were taken from the stock again.';
                }
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
            $pdo->commit();
            return ['old' => (string) $o['status'], 'note' => $note];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
