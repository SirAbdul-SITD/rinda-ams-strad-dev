<?php
// Shop > Products: add a product (JSON).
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    product_reply(false, 'Invalid request.');
}
$name = trim((string) ($_POST['add-product-name'] ?? ''));
$description = trim((string) ($_POST['add-product-description'] ?? ''));
$category = (int) ($_POST['add-product-category'] ?? 0);
$price = $_POST['add-product-price'] ?? '';
$quantity = $_POST['add-product-quantity'] ?? '';
try {
    $sizes = shop_sizes_posted($_POST);
} catch (RuntimeException $e) {
    product_reply(false, $e->getMessage());
}
if ($sizes && $sizes['rows']) { // the stock is the sum of the sizes
    $quantity = array_sum(array_column($sizes['rows'], 2));
    if (!shop_tables_ensure($pdo)) {
        product_reply(false, 'Sizes cannot be saved yet. The main super admin should run Settings > Database update.');
    }
}
if ($name === '' || $category <= 0 || !is_numeric($price) || $price < 0 || !is_numeric($quantity) || $quantity < 0) {
    product_reply(false, 'Enter a name, category, price and stock (no negative numbers).');
}

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO products (name, description, price, category_id, quantity_available) VALUES (?, ?, ?, ?, ?)')
        ->execute([$name, $description, $price, $category, (int) $quantity]);
    $id = (int) $pdo->lastInsertId();
    if ($sizes && $sizes['rows']) {
        shop_sizes_save($pdo, $id, $sizes);
    }
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = shop_save_image($_FILES['image'], $id);
        $pdo->prepare('UPDATE products SET image_url = ? WHERE id = ?')->execute([$file, $id]);
    }
    $pdo->commit();
    product_reply(true, 'Product added.');
} catch (RuntimeException $e) {
    $pdo->rollBack();
    if ($e instanceof PDOException) { // a PDOException is a RuntimeException too
        error_log('add_product.php: ' . $e->getMessage());
        product_reply(false, 'Could not add the product. Please try again.');
    }
    product_reply(false, $e->getMessage());
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('add_product.php: ' . $e->getMessage());
    product_reply(false, 'Could not add the product. Please try again.');
}
