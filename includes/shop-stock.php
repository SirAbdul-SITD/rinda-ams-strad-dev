<?php
/**
 * School shop stock. An order takes its items off products.quantity_available when it is placed;
 * cancelling it puts them back, and reopening it takes them again. orders.stock_taken (added by
 * Settings > Database update) remembers which orders did
 * (0 = made before stock was counted, 1 = items taken, 2 = items put back), so older orders never change the count.
 * A product with sizes keeps the stock of each size (includes/shop-sizes.php); its own count is their sum.
 */
require_once __DIR__ . '/shop-sizes.php';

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

    /** Inside a transaction: take $qty of a product, of one size when it has sizes. False when there is not enough, or the size is not on sale. Safe when two parents order at once. */
    function shop_take_stock(PDO $pdo, int $productId, int $qty, int $sizeId = 0): bool
    {
        if (shop_tables_ready($pdo)) {
            $pdo->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE')->execute([$productId]); // one at a time for each product
            if (shop_sizes($pdo, [$productId], true)) {
                $st = $pdo->prepare('UPDATE product_sizes SET quantity = quantity - ? WHERE id = ? AND product_id = ? AND active = 1 AND quantity >= ?');
                $st->execute([$qty, $sizeId, $productId, $qty]);
                if ($st->rowCount() !== 1) {
                    return false;
                }
                shop_sizes_sum($pdo, $productId);
                return true;
            }
        }
        if ($sizeId > 0) {
            return false; // the school no longer sells it by size
        }
        $st = $pdo->prepare('UPDATE products SET quantity_available = quantity_available - ? WHERE id = ? AND quantity_available >= ?');
        $st->execute([$qty, $productId, $qty]);
        return $st->rowCount() === 1;
    }

    /**
     * Inside a transaction: the things of an order go back in stock ($back) or are taken again.
     * @return string[] what the office must count by hand: things whose size is not known or no longer on the list
     * @throws RuntimeException when there is not enough to take
     */
    function shop_move_items(PDO $pdo, array $items, bool $back): array
    {
        usort($items, static fn($a, $b) => [$a['product_id'], $a['size_id']] <=> [$b['product_id'], $b['size_id']]); // always in the same order, so that two orders never wait for each other
        $byHand = [];
        foreach ($items as $i) {
            $pdo->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE')->execute([$i['product_id']]);
            $sizes = array_column(shop_sizes($pdo, [$i['product_id']], true)[$i['product_id']] ?? [], null, 'id');
            if ($sizes && !isset($sizes[$i['size_id']])) {
                $byHand[] = shop_item_text($i);
                continue;
            }
            if (!$back) {
                if (!shop_take_stock($pdo, $i['product_id'], $i['quantity'], $sizes ? $i['size_id'] : 0)) {
                    throw new RuntimeException('There is not enough stock to reopen this order. Add stock under Products first.');
                }
            } elseif ($sizes) {
                $pdo->prepare('UPDATE product_sizes SET quantity = quantity + ? WHERE id = ?')->execute([$i['quantity'], $i['size_id']]);
                shop_sizes_sum($pdo, $i['product_id']);
            } else {
                $pdo->prepare('UPDATE products SET quantity_available = quantity_available + ? WHERE id = ?')->execute([$i['quantity'], $i['product_id']]);
            }
        }
        return $byHand;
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
     * @param string $by who cancels: 'school' or 'parent'
     * @param callable|null $check gets the order as it is now and may say why it must not be changed ('' = go on)
     * @return array{old: string, note: string, moved: bool} the status before, what to tell the office about the stock, and whether all things were counted
     * @throws RuntimeException with a message to show when a cancelled order can't be reopened
     */
    function shop_set_status(PDO $pdo, int $orderId, string $status, string $by = 'school', ?callable $check = null): array
    {
        $tracked = shop_stock_tracked($pdo);
        $extra = shop_tables_ensure($pdo);
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $st->execute([$orderId]);
            $o = $st->fetch(PDO::FETCH_ASSOC);
            if (!$o) {
                throw new RuntimeException('Order not found.');
            }
            if ($check && ($why = (string) $check($o)) !== '') {
                throw new RuntimeException($why);
            }
            $was = strcasecmp((string) $o['status'], 'Cancelled') === 0;
            $now = $status === 'Cancelled';
            $note = '';
            $byHand = [];
            if ($was !== $now) {
                if ($now && $tracked && (int) $o['stock_taken'] === 1) {
                    $byHand = shop_move_items($pdo, shop_order_items($pdo, [$orderId])[$orderId] ?? [], true);
                    $pdo->prepare('UPDATE orders SET stock_taken = 2 WHERE id = ?')->execute([$orderId]);
                    $note = $byHand ? 'Please add this to the stock yourself under Products, because its size is not on the list: ' . implode('; ', $byHand) . '.' : 'The items are back in stock.';
                } elseif ($now) {
                    $note = $tracked ? 'The stock was not changed, because this order was made before the Database update. If its items were taken off the count, add them back under Products.'
                        : 'The stock was not changed. Run Settings > Database update so that cancelling puts items back.';
                } elseif ($tracked && (int) $o['stock_taken'] === 2) {
                    $byHand = shop_move_items($pdo, shop_order_items($pdo, [$orderId])[$orderId] ?? [], false);
                    $pdo->prepare('UPDATE orders SET stock_taken = 1 WHERE id = ?')->execute([$orderId]);
                    $note = $byHand ? 'Please take this off the stock yourself under Products, because its size is not on the list: ' . implode('; ', $byHand) . '.' : 'The items were taken from the stock again.';
                }
                if ($extra) {
                    $pdo->prepare('INSERT INTO shop_order_extra (order_id, parent_id, cancelled_by, cancelled_at) VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE cancelled_by = VALUES(cancelled_by), cancelled_at = VALUES(cancelled_at)')
                        ->execute([$orderId, (int) $o['parent_id'], $now ? $by : '', $now ? date('Y-m-d H:i:s') : null]);
                }
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
            $pdo->commit();
            return ['old' => (string) $o['status'], 'note' => $note, 'moved' => !$byHand];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
