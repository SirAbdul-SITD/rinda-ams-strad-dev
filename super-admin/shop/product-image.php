<?php
// Shop product images: stored as a bare file name in products.image_url,
// with the file in <site root>/uploads/shop/.

const SHOP_IMAGE_DIR = __DIR__ . '/../../uploads/shop/';

/** Save an uploaded product image; returns the new file name. Throws on bad input. */
function shop_save_image(array $file, int $productId): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('The image must be 5MB or smaller.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Upload a JPG, PNG, GIF or WebP image.');
    }
    if (!is_dir(SHOP_IMAGE_DIR) && !mkdir(SHOP_IMAGE_DIR, 0755, true)) {
        throw new RuntimeException('The image folder could not be created.');
    }
    $name = $productId . '_' . bin2hex(random_bytes(6)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], SHOP_IMAGE_DIR . $name)) {
        throw new RuntimeException('The image could not be saved.');
    }
    return $name;
}

/** Remove an old product image file (names only; never a path). */
function shop_delete_image(?string $name): void
{
    $name = basename((string) $name);
    if ($name !== '' && is_file(SHOP_IMAGE_DIR . $name)) {
        @unlink(SHOP_IMAGE_DIR . $name);
    }
    require_once __DIR__ . '/../../includes/small-picture.php';
    shop_picture_small_gone($name);
}

/** Image URL relative to a page two folders below the site root (e.g. super-admin/shop). */
function shop_image_url(?string $name): string
{
    $name = basename((string) $name);
    // Missing file (deleted or never uploaded): show the logo, not a broken image.
    if ($name === '' || !is_file(SHOP_IMAGE_DIR . $name)) {
        require_once __DIR__ . '/../../includes/school-logo.php';
        return school_logo_src('../assets/images/logo.jpg');
    }
    return '../../uploads/shop/' . rawurlencode($name);
}
