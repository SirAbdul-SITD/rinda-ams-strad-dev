<?php
/**
 * Shop: sizes (or kinds, such as the house) of a product with the stock of each, and extra facts about an order.
 *
 * product_sizes      the sizes of a product. While a product has sizes, products.quantity_available is their sum,
 *                    so every list, warning and total that reads it stays right. A size taken off the list stays with active = 0.
 * order_item_sizes   which size an ordered thing was, with its name at that time.
 * shop_order_extra   the note of the parent, who cancelled the order, and the mark that keeps a double tap from ordering twice.
 *
 * The tables are made when something is first saved in them. Reading works without them.
 */

if (!function_exists('shop_tables_ready')) {
    define('SHOP_TABLES', [
        'product_sizes' => "CREATE TABLE IF NOT EXISTS product_sizes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            label VARCHAR(40) NOT NULL,
            quantity INT NOT NULL DEFAULT 0,
            sort INT NOT NULL DEFAULT 0,
            active TINYINT NOT NULL DEFAULT 1,
            KEY idx_product (product_id, active, sort)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'order_item_sizes' => "CREATE TABLE IF NOT EXISTS order_item_sizes (
            order_item_id INT NOT NULL PRIMARY KEY,
            size_id INT NOT NULL,
            label VARCHAR(40) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'shop_order_extra' => "CREATE TABLE IF NOT EXISTS shop_order_extra (
            order_id INT NOT NULL PRIMARY KEY,
            parent_id INT NOT NULL,
            token VARCHAR(40) NULL,
            note VARCHAR(300) NOT NULL DEFAULT '',
            cancelled_by VARCHAR(10) NOT NULL DEFAULT '',
            cancelled_at DATETIME NULL,
            UNIQUE KEY uq_token (parent_id, token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ]);
    define('SHOP_SIZES_MOST', 40);

    /** Are the tables there? Only looks, so any page may ask. */
    function shop_tables_ready(PDO $pdo, bool $again = false): bool
    {
        static $ready = null;
        if ($ready === null || $again) {
            try {
                foreach (array_keys(SHOP_TABLES) as $t) {
                    $pdo->query("SELECT 1 FROM $t LIMIT 1")->fetchAll();
                }
                $ready = true;
            } catch (PDOException $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    /** Makes the tables when they are not there yet. Never inside a transaction: making a table would save half of it. */
    function shop_tables_ensure(PDO $pdo): bool
    {
        if (shop_tables_ready($pdo) || $pdo->inTransaction()) {
            return shop_tables_ready($pdo);
        }
        try {
            foreach (SHOP_TABLES as $sql) {
                $pdo->exec($sql);
            }
        } catch (PDOException $e) {
            error_log('shop_tables_ensure: ' . $e->getMessage());
        }
        return shop_tables_ready($pdo, true);
    }

    /** The sizes on sale: [product id => [[id, label, quantity], ...]]. Products without sizes are not in it. $lock: inside a transaction, as they are now. */
    function shop_sizes(PDO $pdo, array $productIds, bool $lock = false): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (!$ids || !shop_tables_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT id, product_id, label, quantity FROM product_sizes WHERE active = 1 AND product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY sort, id' . ($lock ? ' FOR UPDATE' : ''));
        $st->execute($ids);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['product_id']][] = ['id' => (int) $r['id'], 'label' => (string) $r['label'], 'quantity' => (int) $r['quantity']];
        }
        return $out;
    }

    /** Inside a transaction: the stock of the product becomes the sum of its sizes. */
    function shop_sizes_sum(PDO $pdo, int $productId): void
    {
        $sum = array_sum(array_column(shop_sizes($pdo, [$productId], true)[$productId] ?? [], 'quantity'));
        $pdo->prepare('UPDATE products SET quantity_available = ? WHERE id = ?')->execute([$sum, $productId]);
    }

    /**
     * What the office typed in the window of a product: null when the form has no sizes part, else
     * ['rows' => [[id, label, quantity, was], ...], 'seen' => ids the window was opened with].
     * @throws RuntimeException with words for the office
     */
    function shop_sizes_posted(array $post): ?array
    {
        if (empty($post['sizes_sent'])) {
            return null;
        }
        $list = static fn(string $k): array => is_array($post[$k] ?? null) ? array_values($post[$k]) : [];
        [$ids, $names, $stock, $was] = [$list('size_id'), $list('size_name'), $list('size_stock'), $list('size_was')];
        $rows = $known = [];
        foreach ($names as $i => $name) {
            $name = is_string($name) ? trim((string) preg_replace('/\s+/u', ' ', $name)) : '';
            $n = is_string($stock[$i] ?? null) ? trim($stock[$i]) : '';
            $id = (int) ($ids[$i] ?? 0);
            if ($name === '' && $n === '' && $id === 0) {
                continue; // an empty line
            }
            if ($name === '') {
                throw new RuntimeException('Write the name of each size, for example "Size 8", or take the line away.');
            }
            if (mb_strlen($name) > 40) {
                throw new RuntimeException('The name of a size can have 40 letters at most.');
            }
            if (!preg_match('/^\d{1,6}$/', $n)) {
                throw new RuntimeException('Write how many you have of "' . $name . '": 0 or more.');
            }
            $key = mb_strtolower($name);
            if (isset($known[$key])) {
                throw new RuntimeException('"' . $name . '" is there twice. Keep one of them.');
            }
            $known[$key] = true;
            $rows[] = [$id, $name, (int) $n, is_numeric($was[$i] ?? null) ? (int) $was[$i] : null];
        }
        if (count($rows) > SHOP_SIZES_MOST) {
            throw new RuntimeException('A product can have ' . SHOP_SIZES_MOST . ' sizes at most.');
        }
        return ['rows' => $rows, 'seen' => array_map('intval', array_filter(explode(',', is_string($post['sizes_seen'] ?? null) ? $post['sizes_seen'] : '')))];
    }

    /**
     * Saves the sizes of a product. Inside a transaction that already holds the product's row (FOR UPDATE).
     * What changed since the window was opened is never written over.
     * @throws RuntimeException with words for the office
     */
    function shop_sizes_save(PDO $pdo, int $productId, array $in): void
    {
        $now = array_column(shop_sizes($pdo, [$productId], true)[$productId] ?? [], null, 'id');
        $again = ' Nothing was saved. Load the page again and open the product once more.';
        if (array_diff(array_keys($now), $in['seen'])) {
            throw new RuntimeException('Somebody else added a size while this window was open.' . $again);
        }
        $kept = [];
        foreach ($in['rows'] as $i => [$id, $label, $qty, $was]) {
            if ($id > 0) {
                if (!isset($now[$id])) {
                    throw new RuntimeException('Somebody else took "' . $label . '" away while this window was open.' . $again);
                }
                if ($was === $qty) {
                    $qty = $now[$id]['quantity']; // not touched: things may have been sold since
                } elseif ($was !== $now[$id]['quantity']) {
                    throw new RuntimeException('The stock of "' . $label . '" is now ' . $now[$id]['quantity'] . '. It changed while this window was open.' . $again);
                }
            } else { // the same name as a size that was taken away earlier: that one comes back
                $st = $pdo->prepare('SELECT id FROM product_sizes WHERE product_id = ? AND active = 0 AND label = ? ORDER BY id DESC LIMIT 1');
                $st->execute([$productId, $label]);
                $id = (int) $st->fetchColumn();
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE product_sizes SET label = ?, quantity = ?, sort = ?, active = 1 WHERE id = ? AND product_id = ?')->execute([$label, $qty, $i, $id, $productId]);
            } else {
                $pdo->prepare('INSERT INTO product_sizes (product_id, label, quantity, sort) VALUES (?, ?, ?, ?)')->execute([$productId, $label, $qty, $i]);
                $id = (int) $pdo->lastInsertId();
            }
            $kept[$id] = true;
        }
        foreach (array_diff_key($now, $kept) as $id => $gone) {
            $pdo->prepare('UPDATE product_sizes SET active = 0 WHERE id = ?')->execute([$id]);
        }
        if ($in['rows']) {
            shop_sizes_sum($pdo, $productId);
        }
    }

    /** What was bought in these orders: [order id => [[item_id, product_id, name, size, size_id, quantity, price], ...]], in the order it was bought. */
    function shop_order_items(PDO $pdo, array $orderIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $orderIds)));
        if (!$ids) {
            return [];
        }
        $sizes = shop_tables_ready($pdo);
        $st = $pdo->prepare('SELECT oi.id, oi.order_id, oi.product_id, oi.quantity, oi.price_at_purchase, p.name' . ($sizes ? ', z.size_id, z.label' : ', NULL AS size_id, NULL AS label')
            . ' FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id' . ($sizes ? ' LEFT JOIN order_item_sizes z ON z.order_item_id = oi.id' : '')
            . ' WHERE oi.order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY oi.order_id, oi.id');
        $st->execute($ids);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['order_id']][] = ['item_id' => (int) $r['id'], 'product_id' => (int) $r['product_id'], 'name' => (string) ($r['name'] ?? 'Item no longer in the store'),
                'size' => (string) $r['label'], 'size_id' => (int) $r['size_id'], 'quantity' => (int) $r['quantity'], 'price' => (float) $r['price_at_purchase']];
        }
        return $out;
    }

    /** "Primary shirt, Size 8" */
    function shop_item_name(array $item): string
    {
        return $item['name'] . ($item['size'] !== '' ? ', ' . $item['size'] : '');
    }

    /** "2 x Primary shirt, Size 8" */
    function shop_item_text(array $item): string
    {
        return $item['quantity'] . ' x ' . shop_item_name($item);
    }

    /** The note and who cancelled: [order id => row]. */
    function shop_order_extras(PDO $pdo, array $orderIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $orderIds)));
        if (!$ids || !shop_tables_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT order_id, note, cancelled_by, cancelled_at FROM shop_order_extra WHERE order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $st->execute($ids);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'order_id');
    }
}
