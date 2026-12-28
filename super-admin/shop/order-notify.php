<?php
// Tells the parent about their shop order: always in the bell on their portal, and by email
// when there is an address. Used by update_status.php and send-receipt.php.

require_once __DIR__ . '/../../includes/fee-ledger.php';

/** Returns ['bell' => bool, 'email' => bool]. $text is plain text; $receipt adds the list of items. */
function shop_order_notify(PDO $pdo, array $order, array $SCH, string $title, string $text, bool $receipt = false): array
{
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $told = ['bell' => false, 'email' => false];
    if ((int) $order['parent_id'] > 0) {
        try {
            fee_ledger_ensure($pdo);
            if ($receipt) { // the parent was just told that the order is completed: one line however often it is sent, and no second buzz
                $st = $pdo->prepare("SELECT 1 FROM parent_fee_notices WHERE parent_id = ? AND kind = 'order' AND title = ? LIMIT 1");
                $st->execute([(int) $order['parent_id'], mb_substr($title, 0, 150)]);
                $told['bell'] = (bool) $st->fetchColumn();
            }
            if (!$told['bell']) {
                // kind 'order' opens the Orders page of the parent portal; it belongs to no child.
                $told['bell'] = $pdo->prepare('INSERT INTO parent_fee_notices (parent_id, student_id, invoice_id, kind, title, body) VALUES (?, 0, NULL, ?, ?, ?)')
                    ->execute([(int) $order['parent_id'], 'order', mb_substr($title, 0, 150), mb_substr($text, 0, 255)]);
            }
            if (!$receipt) {
                require_once __DIR__ . '/../../includes/push.php';
                push_note($pdo, 'parent', [$order['parent_id']], 'School shop', 'There is news about your order.', 'dashboard/orders.php', 'order', 'order');
            }
        } catch (Throwable $e) {
            error_log('shop_order_notify: ' . $e->getMessage());
        }
    }
    if (filter_var((string) $order['email'], FILTER_VALIDATE_EMAIL)) {
        $list = '';
        if ($receipt) {
            $st = $pdo->prepare('SELECT oi.quantity, oi.price_at_purchase, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id');
            $st->execute([(int) $order['id']]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i) {
                $list .= '<tr><td style="padding:4px 12px 4px 0">' . (int) $i['quantity'] . ' x ' . $h($i['name'] ?? 'Item') . '</td><td style="text-align:right">₦'
                    . number_format((int) $i['quantity'] * (float) $i['price_at_purchase'], 2) . '</td></tr>';
            }
            $list = '<table>' . $list . '<tr><td style="padding:4px 12px 4px 0"><strong>Total</strong></td><td style="text-align:right"><strong>₦'
                . number_format((float) $order['total'], 2) . '</strong></td></tr><tr><td style="padding:4px 12px 4px 0">Paid by</td><td style="text-align:right">'
                . $h($order['payment']) . '</td></tr></table>';
        }
        $told['email'] = (bool) app_mail((string) $order['email'], $title,
            '<p>Dear ' . $h($order['name']) . ',</p><p>' . $h($text) . '</p>' . $list . '<p>Thank you,<br>' . $h($SCH['name'] ?? 'the school') . '</p>',
            'From: ' . ($SCH['mail_from'] ?? '') . "\r\nContent-Type: text/html; charset=UTF-8\r\n");
    }
    return $told;
}
