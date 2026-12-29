<?php
/**
 * The installable web app: every portal can be added to a phone's home screen.
 * <portal>/app.php?f=manifest | icon | sw | offline answers through here, without signing in,
 * so nothing private is ever printed. The service worker keeps only the look (styles, scripts,
 * font) and the "No internet" page on the phone; pages with school data are never stored.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/ui.php';

/** Name under the icon: the school, plus the portal for people who may have more than one. */
function app_names(string $portal): array
{
    $school = trim((string) get_school_name()) ?: 'Rinda AMS';
    $what = ['super-admin' => 'Owner', 'admin' => 'Admin', 'staffs' => 'Staff', 'parent' => 'Parents', 'student' => 'Students'][$portal] ?? '';
    $words = preg_split('/\s+/', $school) ?: [$school];
    $short = mb_strlen($school) <= 12 ? $school : (mb_strlen($words[0]) >= 3 ? $words[0] : mb_substr($school, 0, 12));
    return ['name' => "$school $what", 'short' => mb_substr($short, 0, 12) . ($portal === 'parent' ? '' : " $what")];
}

function app_logo(string $portal): string
{
    $portal = $portal === 'student' ? 'super-admin' : $portal; // the student portal has no copy of its own
    $f = school_logo_path($portal);
    return is_file($f) ? $f : '';
}

/** The school's logo on a white square; $safe leaves room for round and shaped icons. */
function app_icon(string $portal, int $size, bool $safe): void
{
    $file = app_logo($portal);
    $raw = $file !== '' ? (string) file_get_contents($file) : '';
    header('Cache-Control: public, max-age=604800');
    $src = function_exists('imagecreatefromstring') && $raw !== '' ? @imagecreatefromstring($raw) : false;
    if (!$src) {
        header('Content-Type: image/jpeg');
        echo $raw;
        return;
    }
    $img = imagecreatetruecolor($size, $size);
    imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
    $room = $size * ($safe ? 0.6 : 0.84);
    $k = min($room / imagesx($src), $room / imagesy($src));
    $w = max(1, (int) round(imagesx($src) * $k));
    $h = max(1, (int) round(imagesy($src) * $k));
    imagecopyresampled($img, $src, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($src), imagesy($src));
    header('Content-Type: image/png');
    imagepng($img);
}

function app_file(string $portal): void
{
    header('X-Content-Type-Options: nosniff');
    $v = ui_version();
    $json = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
    switch ((string) ($_GET['f'] ?? '')) {
        case 'manifest':
            $n = app_names($portal);
            $iv = (int) @filemtime(app_logo($portal));
            $icon = static fn(int $s, string $for): array => ['src' => "app.php?f=icon&s=$s" . ($for === 'maskable' ? '&m=1' : '') . "&v=$iv",
                'sizes' => "{$s}x$s", 'type' => function_exists('imagecreatefromstring') ? 'image/png' : 'image/jpeg', 'purpose' => $for];
            header('Content-Type: application/manifest+json; charset=utf-8');
            header('Cache-Control: no-cache');
            // no "id": it would be read from the site's top folder and make the four portals one app; without it start_url tells them apart
            echo json_encode(['name' => $n['name'], 'short_name' => $n['short'], 'start_url' => './', 'scope' => './',
                'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#ffffff', 'lang' => 'en',
                'icons' => [$icon(192, 'any'), $icon(512, 'any'), $icon(192, 'maskable'), $icon(512, 'maskable')]], $json);
            return;
        case 'icon':
            $s = (int) ($_GET['s'] ?? 192);
            app_icon($portal, in_array($s, [96, 180, 192, 512], true) ? $s : 192, !empty($_GET['m']));
            return;
        case 'logo': // the student portal shows the school's one logo from here
            $f = app_logo($portal);
            if ((int) ($_GET['s'] ?? 0) === 96 && $f !== '' && (@getimagesize($f)[2] ?? 0) === IMAGETYPE_JPEG) { // the small one for the top bar and the menu; a PNG may be see-through and stays as it is
                require_once __DIR__ . '/small-picture.php';
                if (($small = small_picture($f, 96, false)) !== null) {
                    header('Content-Type: image/jpeg');
                    header('Cache-Control: public, max-age=604800');
                    echo $small;
                    return;
                }
            }
            header('Content-Type: image/' . (substr($f, -4) === '.png' ? 'png' : 'jpeg'));
            header('Cache-Control: public, max-age=604800');
            if ($f !== '') {
                readfile($f);
            }
            return;
        case 'offline':
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-cache');
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title>No internet</title><style>'
                . 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font:16px/1.5 system-ui,sans-serif;color:#16181e;background:#fff;text-align:center}main{max-width:22rem;padding:1.5rem}h1{font-size:1.375rem;margin:0 0 .5rem}p{margin:0 0 1.25rem;color:#4f535b}'
                . 'button{min-height:48px;padding:0 1.5rem;border:0;border-radius:8px;background:#16181e;color:#fff;font:500 1rem system-ui,sans-serif}@media(prefers-color-scheme:dark){body{background:#101114;color:#edeef0}p{color:#a8abb0}button{background:#edeef0;color:#101114}}</style></head>'
                . '<body><main><h1>No internet connection</h1><p>Check your data or Wi-Fi, then try again.</p><button type="button" onclick="location.reload()">Try again</button></main><script>addEventListener("online",function(){location.reload()})</script></body></html>';
            return;
        case 'sw':
            header('Content-Type: application/javascript; charset=utf-8');
            header('Cache-Control: no-cache');
            echo 'const PORTAL=' . json_encode($portal, $json) . ',V=' . json_encode($v, $json) . ";\n";
            readfile(__DIR__ . '/app-worker.js');
            return;
    }
    http_response_code(404);
}
