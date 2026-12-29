<?php
/**
 * The basket of the parents' store and placing an order from it.
 *
 * The basket is kept in the parent's own sign-in on the server (nothing on the phone), as what was chosen and how many.
 * Names, prices and stock are read from the products each time, so a price is never taken from the browser.
 * One order holds everything in the basket: the order, its things, their sizes and the stock are saved together or not at all.
 */
require_once __DIR__ . '/shop-stock.php'; // and shop-sizes.php
require_once __DIR__ . '/shop-orders.php';

if (!function_exists('basket_all')) {
    define('BASKET_MOST', 30);      // different things in one order
    define('BASKET_MOST_EACH', 1000);

    /** What is in the basket of this parent: ['12:0' => 2, '1:34' => 1], by product and size. */
    function basket_all(int $parentId): array
    {
        $b = $_SESSION['shop_basket'] ?? null;
        return is_array($b) && ($b['parent'] ?? 0) === $parentId && ($_SESSION['portal'] ?? '') === 'parent' ? $b['things'] : [];
    }

    function basket_save(int $parentId, array $things): void
    {
        if ($things) {
            $_SESSION['shop_basket'] = ['parent' => $parentId, 'things' => $things];
        } else {
            unset($_SESSION['shop_basket']);
        }
    }

    function basket_key(int $productId, int $sizeId): string
    {
        return $productId . ':' . $sizeId;
    }

    /**
     * The basket with names, prices and stock as they are now:
     * ['lines' => [[key, product_id, size_id, name, size, image, price, quantity, left, sum, problem], ...], 'total' => money, 'count' => things, 'problem' => bool]
     */
    function basket_read(PDO $pdo, int $parentId): array
    {
        $all = basket_all($parentId);
        $ids = array_values(array_unique(array_map('intval', array_keys($all)))); // "12:0" counts as 12
        $products = [];
        if ($ids) {
            $st = $pdo->prepare('SELECT p.id, p.name, p.price, p.quantity_available, p.image_url FROM products p INNER JOIN product_categories c ON c.category_id = p.category_id
                WHERE p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            $products = array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        }
        $sizes = shop_sizes($pdo, $ids);
        $out = ['lines' => [], 'total' => 0.0, 'count' => 0, 'problem' => false];
        foreach ($all as $key => $qty) {
            [$pid, $sid] = array_map('intval', explode(':', $key));
            $p = $products[$pid] ?? null;
            $of = array_column($sizes[$pid] ?? [], null, 'id');
            $z = $of[$sid] ?? null;
            $left = !$p ? 0 : ($of ? (int) ($z['quantity'] ?? 0) : ($sid > 0 ? 0 : (int) $p['quantity_available']));
            $problem = '';
            if (!$p) {
                $problem = 'This is no longer in the store. Please remove it.';
            } elseif ($of ? !$z : $sid > 0) {
                $problem = $of ? 'Please remove this and choose a size in the store.' : 'This size is no longer in the store. Please remove it.';
            } elseif ($left <= 0) {
                $problem = 'Out of stock now. Please remove it.';
            } elseif ($qty > $left) {
                $problem = 'Only ' . $left . ' left. Please choose ' . $left . ($left > 1 ? ' or fewer.' : '.');
            }
            $line = ['key' => $key, 'product_id' => $pid, 'size_id' => $sid, 'name' => (string) ($p['name'] ?? 'Item no longer in the store'), 'size' => (string) ($z['label'] ?? ''),
                'image' => (string) ($p['image_url'] ?? ''), 'price' => (float) ($p['price'] ?? 0), 'quantity' => (int) $qty, 'left' => $left, 'problem' => $problem];
            $line['sum'] = round($line['price'] * $line['quantity'], 2);
            $out['lines'][] = $line;
            $out['total'] += $line['sum'];
            $out['count'] += $line['quantity'];
            $out['problem'] = $out['problem'] || $problem !== '';
        }
        $out['total'] = round($out['total'], 2);
        return $out;
    }

    /** Changes when a thing, a number or a price in the basket changes: the parent agrees to exactly what was shown. */
    function basket_seen(array $basket): string
    {
        return substr(hash('sha256', (string) json_encode(array_map(static fn($l) => [$l['key'], $l['quantity'], number_format($l['price'], 2, '.', '')], $basket['lines']))), 0, 24);
    }

    /** Puts something in the basket. Returns ['ok' => bool, 'message' => words for the parent]. */
    function basket_add(PDO $pdo, int $parentId, int $productId, int $sizeId, int $qty): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'message' => $m];
        if ($qty < 1 || $qty > BASKET_MOST_EACH) {
            return $no('Choose a number from 1 to ' . number_format(BASKET_MOST_EACH) . '.');
        }
        $st = $pdo->prepare('SELECT p.name, p.quantity_available FROM products p INNER JOIN product_categories c ON c.category_id = p.category_id WHERE p.id = ?');
        $st->execute([$productId]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            return $no('That item is no longer in the store. Load the page again.');
        }
        $sizes = array_column(shop_sizes($pdo, [$productId])[$productId] ?? [], null, 'id');
        if ($sizes && !isset($sizes[$sizeId])) {
            return $no($sizeId > 0 ? 'That size is no longer in the store. Load the page again.' : 'Please choose a size first.');
        }
        if (!$sizes && $sizeId > 0) {
            return $no('That size is no longer in the store. Load the page again.');
        }
        $name = $p['name'] . ($sizes ? ', ' . $sizes[$sizeId]['label'] : '');
        $left = $sizes ? $sizes[$sizeId]['quantity'] : (int) $p['quantity_available'];
        $all = basket_all($parentId);
        $key = basket_key($productId, $sizeId);
        $have = (int) ($all[$key] ?? 0);
        if ($left <= 0) {
            return $no('Sorry, ' . $name . ' is out of stock.');
        }
        if ($have + $qty > $left) {
            return $no('Sorry, only ' . $left . ' of ' . $name . ' left' . ($have ? ', and ' . $have . ' of them ' . ($have === 1 ? 'is' : 'are') . ' in your basket already.' : '.'));
        }
        if (!$have && count($all) >= BASKET_MOST) {
            return $no('Your basket is full. Please place this order first, then start a new one.');
        }
        if ($have + $qty > BASKET_MOST_EACH) {
            return $no('That is too many for one order. Please ask the school.');
        }
        $all[$key] = $have + $qty;
        basket_save($parentId, $all);
        return ['ok' => true, 'message' => $name . ' is in your basket.'];
    }

    /** Sets how many of one thing; 0 takes it out. '' or why not. */
    function basket_set(int $parentId, string $key, int $qty): string
    {
        $all = basket_all($parentId);
        if (!isset($all[$key])) {
            return $qty > 0 ? 'That is no longer in your basket.' : '';
        }
        if ($qty < 0 || $qty > BASKET_MOST_EACH) {
            return 'Choose a number from 1 to ' . number_format(BASKET_MOST_EACH) . '.';
        }
        $all[$key] = $qty;
        basket_save($parentId, array_filter($all));
        return '';
    }

    /**
     * Makes one order of the basket. $me: id, name, phone, email of the parent. $seen: basket_seen() of what the parent agreed to.
     * Returns ['ok' => bool, 'order_id' => int, 'message' => why not, 'again' => bool (this order was placed a moment ago)].
     */
    function basket_order(PDO $pdo, array $me, string $token, string $seen, string $note): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'order_id' => 0, 'message' => $m, 'again' => false];
        $parent = (int) $me['id'];
        $extra = shop_tables_ensure($pdo);
        $tracked = shop_stock_tracked($pdo);
        $before = static function () use ($pdo, $extra, $parent, $token): int { // the same button pressed twice
            if (!$extra || $token === '') {
                return 0;
            }
            $st = $pdo->prepare('SELECT order_id FROM shop_order_extra WHERE parent_id = ? AND token = ?');
            $st->execute([$parent, $token]);
            return (int) $st->fetchColumn();
        };
        if ($id = $before()) {
            return ['ok' => true, 'order_id' => $id, 'message' => '', 'again' => true];
        }
        $basket = basket_read($pdo, $parent);
        if (!$basket['lines']) {
            return $no('Your basket is empty.');
        }
        if ($basket['problem']) {
            return $no('Something in your basket changed. Please look at it once more. Nothing was ordered yet.');
        }
        if (!hash_equals(basket_seen($basket), $seen)) {
            return $no('Your basket or a price changed since you opened this page. Please check the new total. Nothing was ordered yet.');
        }
        if ($basket['total'] > 99999999.99) {
            return $no('This order is too large. Please ask the school.');
        }
        $payment = shop_payment_new($pdo); // "Not paid" until the office marks it paid
        $lines = $basket['lines'];
        usort($lines, static fn($a, $b) => [$a['product_id'], $a['size_id']] <=> [$b['product_id'], $b['size_id']]); // see shop_move_items()

        // Two orders in the same second would share a reference: the later one gets "-2", "-3"...
        // The named lock (freed after the order is saved, or when this request ends) keeps two requests apart.
        $ref = '#' . time();
        $pdo->query("SELECT GET_LOCK('shop_order_ref', 5)")->fetchAll();
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_ref = ? OR order_ref LIKE ?');
            $st->execute([$ref, $ref . '-%']);
            if (($n = (int) $st->fetchColumn()) > 0) {
                $ref .= '-' . ($n + 1);
            }
            $pdo->beginTransaction();
            foreach ($lines as $l) {
                if (!shop_take_stock($pdo, $l['product_id'], $l['quantity'], $l['size_id'])) { // someone else just bought it
                    $pdo->rollBack();
                    return $no('Sorry, somebody else has just bought ' . shop_item_name($l) . '. Please look at your basket once more. Nothing was ordered yet.');
                }
            }
            $pdo->prepare('INSERT INTO orders (name, phone, email, total, total_amount, order_ref, parent_id, status, payment) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$me['name'], $me['phone'], $me['email'], $basket['total'], $basket['total'], $ref, $parent, 'Processing', $payment]);
            $id = (int) $pdo->lastInsertId();
            $item = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)');
            foreach ($lines as $l) {
                $item->execute([$id, $l['product_id'], $l['quantity'], $l['price']]);
                if ($l['size_id'] > 0) {
                    $pdo->prepare('INSERT INTO order_item_sizes (order_item_id, size_id, label) VALUES (?, ?, ?)')->execute([(int) $pdo->lastInsertId(), $l['size_id'], $l['size']]);
                }
            }
            if ($extra) {
                $pdo->prepare('INSERT INTO shop_order_extra (order_id, parent_id, token, note) VALUES (?, ?, ?, ?)')->execute([$id, $parent, $token !== '' ? $token : null, mb_substr($note, 0, 300)]);
            }
            if ($tracked) {
                $pdo->prepare('UPDATE orders SET stock_taken = 1 WHERE id = ?')->execute([$id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($id = $before()) { // the second of two taps
                return ['ok' => true, 'order_id' => $id, 'message' => '', 'again' => true];
            }
            error_log('basket_order: ' . $e->getMessage());
            return $no('Your order could not be saved. Please try again.');
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('shop_order_ref')")->fetchAll();
        }
        basket_save($parent, []);
        return ['ok' => true, 'order_id' => $id, 'message' => '', 'again' => false];
    }

    /** One order of this parent, or null. */
    function shop_own_order(PDO $pdo, int $orderId, int $parentId): ?array
    {
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND parent_id = ?');
        $st->execute([$orderId, $parentId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** After an order was placed: the bell of the office, "running out", and an email to the parent and to the office. */
    function shop_order_placed(PDO $pdo, array $SCH, array $order, string $note): void
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $items = shop_order_items($pdo, [(int) $order['id']])[(int) $order['id']] ?? [];
        $words = implode('; ', array_map('shop_item_text', $items));
        try {
            require_once __DIR__ . '/notices.php';
            $waiting = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Processing'")->fetchColumn();
            notice_owners($pdo, 'order_new', 'New shop order', [$order['name'] . ' ordered ' . mb_strimwidth($words, 0, 140, '…') . ' (' . $order['order_ref'] . ').'
                . ($waiting > 1 ? ' ' . $waiting . ' orders are waiting.' : ''), 'A parent placed an order in the shop.'], 'shop/orders.php', 'new');
            $sold = [];
            foreach ($items as $i) {
                $sold[$i['product_id']] = ($sold[$i['product_id']] ?? 0) + $i['quantity'];
            }
            foreach ($sold as $product => $qty) {
                shop_tell_low_stock($pdo, $product, $qty);
            }
        } catch (Throwable $e) {
            error_log('shop_order_placed notice: ' . $e->getMessage());
        }
        $list = '<table style="border-collapse:collapse">';
        foreach ($items as $i) {
            $list .= '<tr><td style="padding:4px 16px 4px 0">' . $h(shop_item_text($i)) . '</td><td style="padding:4px 0;text-align:right">₦' . number_format($i['quantity'] * $i['price'], 2) . '</td></tr>';
        }
        $list .= '<tr><td style="padding:4px 16px 4px 0"><strong>Total</strong></td><td style="padding:4px 0;text-align:right"><strong>₦' . number_format((float) $order['total'], 2) . '</strong></td></tr></table>';
        $note = $note !== '' ? '<p><strong>Note:</strong> ' . nl2br($h($note)) . '</p>' : '';
        // Where to pay: the school's account when it has saved one (Settings), else the ready-made sentence.
        $bank = !empty($SCH['bank_set'])
            ? '<p>Please pay to this account:</p><p><strong>Account name:</strong> ' . $h($SCH['bank_account_name']) . '<br><strong>Account number:</strong> ' . $h($SCH['bank_account_number']) . '<br><strong>Bank:</strong> ' . $h($SCH['bank_name']) . '</p>'
            : '<p>Please pay to ' . $h($SCH['bank_sentence']) . '.</p>';
        $head = 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
        try {
            if (trim((string) $order['email']) !== '') {
                app_mail((string) $order['email'], 'Order Confirmation', '<p>Dear ' . $h($order['name']) . ',</p><p>Thank you. The school has your order <strong>' . $h($order['order_ref']) . '</strong>.</p>'
                    . $list . $note . $bank . '<p>We tell you when your payment is received and when your order is ready.</p><p>Thank you,<br>' . $h($SCH['name']) . '</p>', $head);
            }
            $office = implode(', ', (array) ($SCH['notify_list'] ?? []));
            if ($office !== '') {
                app_mail($office, 'New Order Notification', '<p>A parent placed an order in the school store.</p><p><strong>Order:</strong> ' . $h($order['order_ref']) . '<br><strong>Parent:</strong> ' . $h($order['name'])
                    . '<br><strong>Phone:</strong> ' . $h($order['phone'] ?: 'none') . '<br><strong>Email:</strong> ' . $h($order['email'] ?: 'none') . '</p>' . $list . $note, $head);
            }
        } catch (Throwable $e) {
            error_log('shop_order_placed mail: ' . $e->getMessage());
        }
    }

    /** The parent takes back an own order that is not paid and not handled. ['ok' => bool, 'message' => words for the parent] */
    function shop_own_cancel(PDO $pdo, int $orderId, int $parentId, string $parentName): array
    {
        if (!shop_parent_cancel_on($pdo)) {
            return ['ok' => false, 'message' => 'Orders cannot be cancelled here. Please ask the school.'];
        }
        try {
            $done = shop_set_status($pdo, $orderId, 'Cancelled', 'parent', static fn(array $o): string => (int) $o['parent_id'] !== $parentId ? 'This order is not available.' : shop_parent_cancel_problem($o));
        } catch (PDOException $e) {
            error_log('shop_own_cancel: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'The order could not be cancelled. Please try again.'];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
        $order = shop_own_order($pdo, $orderId, $parentId);
        require_once __DIR__ . '/activity-log.php';
        activity_log($pdo, 'parent', $parentId, $parentName, 'Order cancelled', 'dashboard/orders.php', $order['order_ref'] . ', ₦' . number_format((float) $order['total'], 2));
        require_once __DIR__ . '/notices.php';
        notice_owners($pdo, 'order_new', 'Shop order cancelled', [mb_substr($parentName . ' cancelled order ' . $order['order_ref'] . '.' . ($done['moved'] && $done['note'] === 'The items are back in stock.' ? '' : ' ' . $done['note']), 0, 250),
            'A parent cancelled an order in the shop.'], 'shop/orders.php?status=Cancelled', 'cancel' . $orderId);
        return ['ok' => true, 'message' => 'Order ' . $order['order_ref'] . ' is cancelled. You have nothing to pay for it.'];
    }
}
