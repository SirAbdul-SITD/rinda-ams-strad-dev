<?php
// Shop > Products: edit a product (JSON).
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/product-image.php';
require_once __DIR__ . '/../../includes/shop-sizes.php';
header('Content-Type: application/json');

function product_reply(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

$id = (int) ($_POST['product_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0) {
    product_reply(false, 'Invalid request.');
}
$name = trim((string) ($_POST['edit-product-name'] ?? ''));
$description = trim((string) ($_POST['edit-product-description'] ?? ''));
$category = (int) ($_POST['edit-category'] ?? 0);
$price = $_POST['edit-product-price'] ?? '';
$quantity = $_POST['edit-product-quantity'] ?? '';
try {
    $sizes = shop_sizes_posted($_POST); // null: the page was opened before sizes existed, so they stay as they are
} catch (RuntimeException $e) {
    product_reply(false, $e->getMessage());
}
$bySize = $sizes && $sizes['rows'];
if ($bySize) { // the stock is the sum of the sizes
    $quantity = 0;
    if (!shop_tables_ensure($pdo)) {
        product_reply(false, 'Sizes cannot be saved yet. The main super admin should run Settings > Database update.');
    }
}
if ($name === '' || $category <= 0 || !is_numeric($price) || $price < 0 || !is_numeric($quantity) || $quantity < 0) {
    product_reply(false, 'Enter a name, category, price and stock (no negative numbers).');
}

try {
    $pdo->beginTransaction();
    $old = $pdo->prepare('SELECT image_url, quantity_available FROM products WHERE id = ? FOR UPDATE'); // no order takes stock meanwhile
    $old->execute([$id]);
    $old = $old->fetch(PDO::FETCH_ASSOC);
    if (!$old) {
        $pdo->rollBack();
        product_reply(false, 'Product not found.');
    }
    $left = (int) $old['quantity_available'];
    // Items may have been sold since the form was opened: keep the count unless a new one was typed.
    $was = $_POST['edit-product-quantity-was'] ?? null;
    $sameStock = $bySize || (is_numeric($was) && (int) $was === (int) $quantity);
    if ($sizes === null && shop_sizes($pdo, [$id], true)) {
        $sameStock = true; // counted by size
    }
    if ((!$sameStock || ($bySize && !$sizes['seen'])) && is_numeric($was) && (int) $was !== $left) {
        throw new RuntimeException('The stock is now ' . $left . '. It changed while this window was open. Nothing was saved. Load the page again and open the product once more.');
    }
    $image = $old['image_url'];
    if ($sizes !== null && shop_tables_ready($pdo)) {
        shop_sizes_save($pdo, $id, $sizes);
    }
    $pdo->prepare('UPDATE products SET name = ?, description = ?, price = ?, category_id = ?' . ($sameStock ? '' : ', quantity_available = ?') . ' WHERE id = ?')
        ->execute(array_merge([$name, $description, $price, $category], $sameStock ? [] : [(int) $quantity], [$id]));
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) { // last: a file cannot be taken back
        $image = shop_save_image($_FILES['image'], $id);
        $pdo->prepare('UPDATE products SET image_url = ? WHERE id = ?')->execute([$image, $id]);
    }
    $pdo->commit();
    if ($image !== $old['image_url']) {
        shop_delete_image($old['image_url']);
    }
    product_reply(true, 'Product updated.');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e instanceof PDOException) { // a PDOException is a RuntimeException too
        error_log('update_product.php: ' . $e->getMessage());
        product_reply(false, 'Could not update the product. Please try again.');
    }
    product_reply(false, $e->getMessage());
}
