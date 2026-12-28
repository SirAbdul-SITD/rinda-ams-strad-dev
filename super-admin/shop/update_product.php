<?php
// Shop > Products: edit a product (JSON).
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/product-image.php';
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
if ($name === '' || $category <= 0 || !is_numeric($price) || $price < 0 || !is_numeric($quantity) || $quantity < 0) {
    product_reply(false, 'Enter a name, category, price and stock (no negative numbers).');
}

try {
    $old = $pdo->prepare('SELECT image_url FROM products WHERE id = ?');
    $old->execute([$id]);
    $oldImage = $old->fetchColumn();
    if ($oldImage === false) {
        product_reply(false, 'Product not found.');
    }
    $image = $oldImage;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image = shop_save_image($_FILES['image'], $id);
    }
    // Items may have been sold since the form was opened: keep the count unless a new one was typed.
    $was = $_POST['edit-product-quantity-was'] ?? null;
    $sameStock = is_numeric($was) && (int) $was === (int) $quantity;
    $pdo->prepare('UPDATE products SET name = ?, description = ?, price = ?, category_id = ?,' . ($sameStock ? '' : ' quantity_available = ?,') . ' image_url = ? WHERE id = ?')
        ->execute(array_merge([$name, $description, $price, $category], $sameStock ? [] : [(int) $quantity], [$image, $id]));
    if ($image !== $oldImage) {
        shop_delete_image($oldImage);
    }
    product_reply(true, 'Product updated.');
} catch (RuntimeException $e) {
    if ($e instanceof PDOException) { // a PDOException is a RuntimeException too
        error_log('update_product.php: ' . $e->getMessage());
        product_reply(false, 'Could not update the product. Please try again.');
    }
    product_reply(false, $e->getMessage());
} catch (PDOException $e) {
    error_log('update_product.php: ' . $e->getMessage());
    product_reply(false, 'Could not update the product. Please try again.');
}
