<?php
// Shown by the web server for an address that does not exist (ErrorDocument in .htaccess). Always answers 404.
http_response_code(404);
header('Cache-Control: no-store');
$asked = (string) parse_url('http://x' . (string) ($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$for = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
if (($for !== '' && !in_array($for, ['document', 'iframe', 'frame'], true)) || !str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html')
    || preg_match('/\.(css|js|mjs|map|json|xml|txt|ico|svg|png|jpe?g|gif|webp|avif|bmp|woff2?|ttf|otf|eot|mp[34]|webm|webmanifest)$/i', $asked)) {
    header('Content-Type: text/plain; charset=utf-8'); // a missing picture or script needs no page
    echo 'Not found';
    exit;
}
// The demo school lies under this website. On a server that always shows the page of the top folder, its own page is used.
$base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/404.php'))), '/') . '/';
if (strpos($asked, $base) === 0 && preg_match('#^([A-Za-z0-9_-]+)/#', substr($asked, strlen($base)), $m) && is_file(__DIR__ . "/$m[1]/parent/404.php")) {
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . "/$m[1]/404.php";
    $_SERVER['SCRIPT_NAME'] = $base . $m[1] . '/404.php';
    require __DIR__ . "/$m[1]/404.php";
    exit;
}
require __DIR__ . '/includes/layout.php';
ob_start();
site_header('404', 'This page does not exist', 'The address may be typed wrongly, or the page has moved.');
page_hero('This page does not exist', 'The address may be typed wrongly, or the page has moved.');
?>
<section class="section tight">
  <div class="wrap">
    <div class="actions" style="margin-top:0">
      <a class="btn" href="index.php">Home</a>
      <a class="btn btn-line" href="features.php">What Rinda does</a>
      <a class="btn btn-line" href="contact.php">Contact us</a>
    </div>
    <p style="margin-top:28px">Looking for your school's portal? Your school gives you its address. <a href="<?= e(SITE_DEMO) ?>">Sign in to the demo school</a> to look around.</p>
  </div>
</section>
<?php
site_footer();
// The links are relative and the address can be of any depth: each one gets the website's own folder in front. Not in search engines.
$html = preg_replace('/\b(href|src)="(?![a-z]+:|[\/#])/i', '$1="' . e($base), (string) ob_get_clean());
echo str_replace('<meta charset="utf-8">', '<meta charset="utf-8">' . "\n" . '<meta name="robots" content="noindex">', $html);
