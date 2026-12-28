<?php
/**
 * The school logo. Every portal has its own copy of logo.jpg, which pages
 * load by relative path; Settings > School & Term > School logo replaces
 * them all at once (super-admin/settings/logo.php).
 *
 * The logo.jpg files we ship are the crest of the first school. Any other school that has not put
 * its own logo in place sees a plain drawing instead (school_logo_src). Only the very file we ship
 * is replaced on the screen: a logo that was uploaded, or copied in by hand, is always shown.
 */
require_once __DIR__ . '/school-info.php';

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

    /** Is this the first school, whose crest and pictures are the built-in ones? */
    function school_is_first(): bool
    {
        static $first = null;
        if ($first === null) {
            $pdo = $GLOBALS['pdo'] ?? null;
            try {
                if (!$pdo instanceof PDO) { // sign-in and icon pages have no connection of their own
                    require_once __DIR__ . '/config.php';
                }
                $name = $pdo instanceof PDO ? $pdo->query('SELECT school_name FROM general_settings ORDER BY id LIMIT 1')->fetchColumn() : get_school_name('');
            } catch (Throwable $e) {
                return true; // not known just now: change nothing
            }
            $first = school_info_is_first_school($name);
        }
        return $first;
    }

    /** One of our plain drawings (includes/data/neutral) as an address that works on every page. */
    function neutral_picture(string $file): string
    {
        static $got = [];
        return $got[$file] ??= 'data:image/svg+xml;base64,' . base64_encode((string) @file_get_contents(__DIR__ . '/data/neutral/' . basename($file)));
    }

    /** The logo file a portal shows ('' = the portal of the page being opened), relative to the project root. */
    function school_logo_copy(string $portal = ''): string
    {
        if ($portal === '') {
            $root = str_replace('\\', '/', (string) realpath(school_logo_root()));
            $file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
            $portal = strpos($file, $root . '/') === 0 ? explode('/', substr($file, strlen($root) + 1))[0] : '';
        }
        return $portal === 'application' ? 'application/logo.jpg'
            : (in_array($portal, ['admin', 'staffs', 'parent'], true) ? $portal : 'super-admin') . '/assets/images/logo.jpg';
    }

    /** Must the plain drawing be shown here? Only when the file is the one we ship and this is not the first school. */
    function school_logo_neutral(string $portal = ''): bool
    {
        static $known = [];
        $f = school_logo_copy($portal);
        return $known[$f] ??= @md5_file(school_logo_root() . '/' . $f) === '23fcf578ccb36a015171866f94c06d1b' && !school_is_first();
    }

    /** The address to print for the logo: the one given, or the plain drawing. */
    function school_logo_src(string $url): string
    {
        return school_logo_neutral() ? neutral_picture('logo.svg') : $url;
    }

    /** The logo as a file on this server, for icons and emails. */
    function school_logo_path(string $portal = ''): string
    {
        return school_logo_neutral($portal) ? __DIR__ . '/data/neutral/logo.png' : school_logo_root() . '/' . school_logo_copy($portal);
    }

    /** Changes whenever the logo is replaced; add as ?v= so browsers reload it. */
    function school_logo_version(): string
    {
        if (school_logo_neutral('super-admin')) {
            return 'n1';
        }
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
