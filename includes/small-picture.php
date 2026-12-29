<?php
/**
 * Small copies of pictures for lists, so that a phone on slow internet does not load the full photo.
 *
 *  - A child's photo: child-photo.php of the parent portal makes the small one each time and the phone keeps it for a day.
 *    No copy stays on the server, so a photo the school removes is gone.
 *  - A picture of a product (public anyway): kept in uploads/shop/small and taken away with the product's picture.
 * Without GD, or for a picture that cannot be read, the full picture is used.
 */

if (!function_exists('small_picture')) {
    define('SHOP_SMALL', '/uploads/shop/small/');

    /** A square (or, with $crop false, whole) JPEG of at most $px, or null. */
    function small_picture(string $file, int $px, bool $crop = true): ?string
    {
        if (!function_exists('imagecreatefromstring') || !is_file($file)) {
            return null;
        }
        $size = @getimagesize($file);
        $most = ini_get('memory_limit');
        $most = (int) $most * (['G' => 1073741824, 'M' => 1048576, 'K' => 1024][strtoupper(substr((string) $most, -1))] ?? 1);
        if (!$size || ($most > 0 && $size[0] * $size[1] * 5 > $most - memory_get_usage() - 8388608)) {
            return null; // not a picture, or too large to open here
        }
        $src = @imagecreatefromstring((string) file_get_contents($file));
        if (!$src) {
            return null;
        }
        // Phones save some photos lying on their side, with a mark that says so.
        $turn = $size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? ([3 => 180, 6 => 270, 8 => 90][(int) (@exif_read_data($file)['Orientation'] ?? 1)] ?? 0) : 0;
        if ($turn && ($up = imagerotate($src, $turn, 0))) {
            $src = $up;
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $side = min($w, $h);
        [$x, $y, $sw, $sh] = $crop ? [intdiv($w - $side, 2), intdiv($h - $side, 3), $side, $side] : [0, 0, $w, $h]; // a face is in the upper part
        $k = min(1, $px / max($sw, $sh));
        [$nw, $nh] = [max(1, (int) round($sw * $k)), max(1, (int) round($sh * $k))];
        $img = imagecreatetruecolor($nw, $nh);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagecopyresampled($img, $src, 0, 0, $x, $y, $nw, $nh, $sw, $sh);
        ob_start();
        imagejpeg($img, null, 78);
        $out = (string) ob_get_clean();
        return $out !== '' ? $out : null;
    }

    /** Address of a child's small photo for pages in parent/dashboard, or '' without a photo. */
    function child_photo_small(int $studentId, ?string $saved): string
    {
        $f = person_photo((string) $saved);
        return $f === '' ? '' : 'child-photo.php?id=' . $studentId . '&v=' . (int) @filemtime(school_logo_root() . '/uploads/student-profiles/' . $f);
    }

    /** Address of the picture of a product: the small copy (made the first time), or the full one when that is light already. $base: the address of the uploads folder, ending in "/". */
    function shop_picture_small(?string $saved, string $base): string
    {
        $f = basename(trim((string) $saved));
        $root = dirname(__DIR__);
        $full = $root . '/uploads/shop/' . $f;
        if ($f === '' || !is_file($full)) {
            return '';
        }
        if (filesize($full) <= 25600) {
            return $base . 'shop/' . rawurlencode($f);
        }
        $small = $f . '-' . filemtime($full) . '.jpg';
        static $made = 0;
        if (!is_file($root . SHOP_SMALL . $small)) {
            if (++$made > 6) { // not all at once: the rest comes with the next visits
                return $base . 'shop/' . rawurlencode($f);
            }
            $jpeg = small_picture($full, 480, false);
            if ($jpeg === null || strlen($jpeg) >= filesize($full) || (!is_dir($root . SHOP_SMALL) && !@mkdir($root . SHOP_SMALL, 0755)) || @file_put_contents($root . SHOP_SMALL . $small, $jpeg, LOCK_EX) === false) {
                return $base . 'shop/' . rawurlencode($f);
            }
        }
        return $base . 'shop/small/' . rawurlencode($small);
    }

    /** A product's picture was replaced or the product deleted: its small copies go too. */
    function shop_picture_small_gone(string $name): void
    {
        $dir = dirname(__DIR__) . SHOP_SMALL;
        $name = basename($name);
        foreach ($name !== '' && is_dir($dir) ? (scandir($dir) ?: []) : [] as $f) {
            if (strncmp($f, $name . '-', strlen($name) + 1) === 0 && preg_match('/-\d+\.jpg$/', $f)) {
                @unlink($dir . $f);
            }
        }
    }
}
