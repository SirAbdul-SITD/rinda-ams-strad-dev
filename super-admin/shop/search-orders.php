<?php
require_once '../settings.php';

if (isset($_GET['search'])) {
    // The query below is prepared; the page escapes the results when it shows them.
    $search = trim((string) $_GET['search']);

    // Prepare SQL statement to search for orders
    // (dates are found as shown, "24 Nov 2026", or as 2026-11-24; the chosen tab stays chosen)
    $tab = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
    $sql = "SELECT * FROM orders WHERE (order_ref LIKE ? OR purchase_date LIKE ? OR DATE_FORMAT(purchase_date, '%e %b %Y') LIKE ? OR name LIKE ? OR phone LIKE ? OR REPLACE(total, ',', '') LIKE ? OR payment LIKE ? OR status LIKE ?)"
        . ($tab !== '' ? ' AND status = ?' : '') . ' ORDER BY id DESC';

    // Execute the query with wildcard search (%)
    $stmt = $pdo->prepare($sql);
    $like = "%$search%";
    $stmt->execute(array_merge([$like, $like, $like, $like, $like, '%' . str_replace([',', '₦'], '', $search) . '%', $like, $like], $tab !== '' ? [$tab] : []));

    // Fetch all matching orders as an associative array
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../../includes/shop-orders.php';
    foreach ($orders as &$o) { // as the page shows them
        $o['date_text'] = date('j M Y', strtotime((string) $o['purchase_date']));
        $o['total_text'] = '₦' . number_format((float) $o['total'], 2);
        $o['payment_text'] = shop_payment_text($o['payment']);
        $o['unpaid'] = shop_payment_unpaid($o['payment']);
    }
    unset($o);

    // Send JSON response with search results
    header('Content-Type: application/json');
    echo json_encode($orders);
    exit();
} else {
    // No search query provided
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>
