<?php
/**
 * Makes the shorter theme style for the light pages of the parent portal ($page_light, see parent/includes/head.php):
 * parent/css/app-light.css without the parts for upload boxes, calendars, step forms, slide shows and other tools those
 * pages do not have, and without spaces. Run it after changing app-light.css:
 *   php includes/css-page.php            make it
 *   php includes/css-page.php --check    only say whether it is up to date
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** The rules of a style sheet that are kept, in the same order. */
function css_page_rules(string $css): string
{
    $tools = '/[.#](?:uppy|dropzone|dz-|select2|wizard|tabcontrol|steps|fc-|fc\b|carousel|gauge|apexcharts|ql-|daterangepicker|datepicker|simplebar|jqstooltip|ui-timepicker|datamaps|sparkline)/i';
    $out = '';
    $n = strlen($css);
    for ($i = 0; $i < $n;) {
        $open = strpos($css, '{', $i);
        $semi = strpos($css, ';', $i);
        if ($semi !== false && ($open === false || $semi < $open)) { // @charset, @import
            $out .= trim(substr($css, $i, $semi - $i)) . ';';
            $i = $semi + 1;
            continue;
        }
        if ($open === false) {
            break;
        }
        $head = trim(preg_replace('/\s+/', ' ', substr($css, $i, $open - $i)));
        for ($deep = 1, $j = $open + 1; $deep && $j < $n; $j++) {
            $deep += $css[$j] === '{' ? 1 : ($css[$j] === '}' ? -1 : 0);
        }
        $body = substr($css, $open + 1, $j - $open - 2);
        $i = $j;
        if (preg_match('/^@(media|supports)/', $head)) {
            $in = css_page_rules($body);
            $out .= $in === '' ? '' : "$head{{$in}}";
            continue;
        }
        if ($head[0] !== '@') {
            $keep = array_filter(array_map('trim', preg_split('/,(?![^()\[]*[)\]])/', $head)), static fn($s) => !preg_match($tools, $s));
            if (!$keep) {
                continue;
            }
            $head = implode(',', $keep);
        }
        $body = preg_replace(['/\s+/', '/\s*([{};,])\s*/', '/([{;])([a-z-]+)\s*:\s*/', '/;}/'], [' ', '$1', '$1$2:', '}'], '{' . $body . '}');
        $out .= $head . $body;
    }
    return $out;
}

$dir = dirname(__DIR__) . '/parent/css/';
$css = (string) file_get_contents($dir . 'app-light.css');
if (preg_match('/url\([^)]*[{};]/', $css) && in_array('-v', $argv, true)) {
    echo "note: the style has pictures written inside it\n";
}
$css = css_page_rules(preg_replace('#/\*.*?\*/#s', '', $css));
// These icons are not in the small icon font (ui/feather.woff2): drawn here, so that the full font of 80 KB need not come for them.
$icons = ['video' => '<path d="m23 7-7 5 7 5z"/><rect x="1" y="5" width="15" height="14" rx="2"/>', 'sidebar' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>',
    'bell-off' => '<path d="M13.73 21a2 2 0 0 1-3.46 0M18.63 13A17.89 17.89 0 0 1 18 8M6.26 6.26A5.86 5.86 0 0 0 6 8c0 7-3 9-3 9h14M18 8a6 6 0 0 0-9.33-5M1 1l22 22"/>'];
$css .= '.fe-' . implode('::before,.fe-', array_keys($icons)) . '::before{content:"";display:inline-block;width:1em;height:1em;background:currentColor;-webkit-mask:var(--icon) center/contain no-repeat;mask:var(--icon) center/contain no-repeat}';
foreach ($icons as $name => $lines) {
    $css .= ".fe-$name{--icon:url(\"data:image/svg+xml," . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $lines . '</svg>') . '")}';
}
$css = "/* Made from app-light.css by includes/css-page.php. Change that file, not this one. */\n" . $css . "\n";
if (in_array('--check', $argv, true)) {
    $ok = @file_get_contents($dir . 'app-page.css') === $css;
    echo $ok ? "app-page.css is up to date\n" : "app-page.css is out of date: run php includes/css-page.php\n";
    exit($ok ? 0 : 1);
}
file_put_contents($dir . 'app-page.css', $css);
echo 'app-page.css: ' . strlen($css) . " bytes\n";
