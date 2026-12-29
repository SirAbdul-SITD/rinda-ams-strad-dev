<?php
// Shop > Products: delete a product that has never been ordered (JSON).
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/product-image.php';
require_once __DIR__ . '/../../includes/shop-sizes.php';
header('Content-Type: application/json');

$id = (int) ($_POST['product_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    $pdo->beginTransaction();
    $pdo->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE')->execute([$id]); // nobody orders it meanwhile
    $ordered = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
    $ordered->execute([$id]);
    if ($ordered->fetchColumn() > 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'This product has been ordered, so it is kept for the order history. Set its stock to 0 to stop selling it.']);
        exit;
    }
    $img = $pdo->prepare('SELECT image_url FROM products WHERE id = ?');
    $img->execute([$id]);
    $image = $img->fetchColumn();
    if (shop_tables_ready($pdo)) {
        $pdo->prepare('DELETE FROM product_sizes WHERE product_id = ?')->execute([$id]);
    }
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    $pdo->commit();
    shop_delete_image($image ?: null);
    echo json_encode(['success' => true, 'message' => 'Product deleted.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('delete_product.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not delete the product.']);
}
