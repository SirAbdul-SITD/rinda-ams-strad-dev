<?php
/**
 * The school logo. Every portal has its own copy of logo.jpg, which pages
 * load by relative path; Settings > School & Term > School logo replaces
 * them all at once (super-admin/settings/logo.php).
 */

if (!function_exists('school_logo_files')) {
    function school_logo_root(): string
    {
        return dirname(__DIR__);
    }

    /** Copies of the logo, relative to the project root. */
    function school_logo_files(): array
    {
        return [
            'logo.jpg',
            'application/logo.jpg',
            'parent/logo.jpg',
            'super-admin/logo.jpg',
            'super-admin/assets/images/logo.jpg',
            'admin/assets/images/logo.jpg',
            'staffs/assets/images/logo.jpg',
            'parent/assets/images/logo.jpg',
        ];
    }

    /** Changes whenever the logo is replaced; add as ?v= so browsers reload it. */
    function school_logo_version(): string
    {
        $t = @filemtime(school_logo_root() . '/super-admin/assets/images/logo.jpg');
        return $t ? (string) $t : '1';
    }

    /**
     * Any supported image -> square JPEG bytes: transparent areas become
     * white, anything larger than 640 px on its longest side is scaled down,
     * and a non-square image is centred on a white square.
     */
    function school_logo_to_jpeg(string $bytes): ?string
    {
        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, 640 / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        // Centre on a white square: every portal shows the logo in a circle.
        $side = max($nw, $nh);
        $dst = imagecreatetruecolor($side, $side);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, intdiv($side - $nw, 2), intdiv($side - $nh, 2), 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($dst, null, 90);
        $out = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);
        return $out !== '' ? $out : null;
    }
}
