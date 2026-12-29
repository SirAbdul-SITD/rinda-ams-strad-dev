<?php
declare(strict_types=1);

/**
 * "This page does not exist": shown by the web server for an address that is not there (ErrorDocument in
 * .htaccess). The answer is always 404. It works in the root of a website, in a subfolder, and for a
 * portal that has a web address of its own (its 404.php loads this file).
 *
 * No session and no settings are needed. The database is only asked for the school's name and whether the
 * student portal is on; without an answer the page still works. Missing pictures, scripts and the like get
 * one short line instead of a page.
 */

http_response_code(404);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$asked = rawurldecode((string) parse_url('http://x' . (string) ($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$for = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
if (($for !== '' && !in_array($for, ['document', 'iframe', 'frame'], true))
    || !str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html')
    || preg_match('/\.(css|js|mjs|map|json|xml|txt|ico|svg|png|jpe?g|gif|webp|avif|bmp|woff2?|ttf|otf|eot|mp[34]|webm|webmanifest)$/i', $asked)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}

// Where the platform starts on this website: "/", "/demo/" ... From the file that is running and its address.
$root = str_replace('\\', '/', __DIR__);
$file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
$name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/404.php'));
$rel = strpos($file, $root . '/') === 0 ? substr($file, strlen($root)) : '/404.php'; // "/404.php" or "/parent/404.php"
$alone = '';                                                                            // a portal with its own web address
if (substr($name, -strlen($rel)) === $rel) {
    $base = substr($name, 0, -strlen($rel)) . '/';
} else {
    $alone = trim(dirname($rel), '/.');
    $base = '/';
}
// Another copy in a subfolder, on a server that always shows the page of the top folder.
if ($alone === '' && strpos($asked, $base) === 0 && preg_match('#^([A-Za-z0-9_-]+)/#', substr($asked, strlen($base)), $m)
    && is_file(__DIR__ . "/$m[1]/404.php") && is_file(__DIR__ . "/$m[1]/parent/login.php")) {
    $base .= $m[1] . '/';
    $root .= '/' . $m[1];
}

$env = [];
foreach (is_readable("$root/.env") ? file("$root/.env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] : [] as $line) {
    if (preg_match('/^\s*(DB_\w+)\s*=\s*(.*?)\s*$/', $line, $m)) {
        $env[$m[1]] = trim($m[2], "\"'");
    }
}
$school = '';
$students = false;
try {
    if (isset($env['DB_DATABASE'])) {
        $db = new PDO('mysql:host=' . ($env['DB_HOST'] ?? 'localhost') . ';dbname=' . $env['DB_DATABASE'] . ';charset=utf8mb4', $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
        $school = trim((string) $db->query('SELECT school_name FROM general_settings ORDER BY id LIMIT 1')->fetchColumn());
        $students = $db->query("SELECT value FROM app_settings WHERE name = 'sp_on'")->fetchColumn() === '1';
        unset($db);
    }
} catch (Throwable $err) {
    // no database, or no settings yet: the page works without
}

// The school's logo; the drawing for a school that has not put its own in place.
$own = $alone === '' ? 'logo.jpg' : (is_file("$root/$alone/logo.jpg") ? 'logo.jpg' : 'assets/images/logo.jpg');
$path = $alone === '' ? "$root/$own" : "$root/$alone/$own";
$first = strpos(str_replace([' ', '-', '.'], '', strtolower($school)), 'grithall') !== false; // as school_info_is_first_school()
$logo = is_file($path) && ($first || @md5_file($path) !== '23fcf578ccb36a015171866f94c06d1b') ? $base . $own . '?v=' . (int) @filemtime($path)
    : 'data:image/svg+xml;base64,' . base64_encode((string) @file_get_contents("$root/includes/data/neutral/logo.svg"));

$portals = ['parent' => 'Parents', 'student' => 'Students', 'staffs' => 'Staff', 'admin' => 'Admin', 'super-admin' => 'Super admin', 'application' => 'Admission form'];
$here = $alone;
if ($alone === '' && strpos($asked, $base) === 0) {
    $here = explode('/', substr($asked, strlen($base)))[0];
}
$here = isset($portals[$here]) ? $here : '';
if (!$students && $here !== 'student') {
    unset($portals['student']);
}
$sign = static fn(string $p): string => $p === 'application' ? 'index.php' : 'login.php';
if ($alone !== '') { // the other portals are at addresses this one does not know
    $links = isset($portals[$alone]) ? [[$base . $sign($alone), $portals[$alone]]] : [];
    $home = $base;
} else {
    $links = [];
    foreach ($portals as $p => $label) {
        if (is_file("$root/$p/" . $sign($p))) {
            $links[] = ["$base$p/" . $sign($p), $label];
        }
    }
    $home = $here !== '' ? "$base$here/" : $base; // someone who is signed in gets their own first page
}
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>This page does not exist<?= $school !== '' ? ' · ' . $e($school) : '' ?></title>
  <link rel="icon" href="<?= $e($logo) ?>">
  <script>try{if(localStorage.getItem("mode")==="dark")document.documentElement.setAttribute("data-theme","dark")}catch(e){}</script>
  <style>
    :root { --bg: #F7F8F4; --card: #fff; --ink: #12150F; --ink-2: #4C5246; --line: #E1E5D9; }
    html[data-theme="dark"] { --bg: #121316; --card: #17181b; --ink: #edeef0; --ink-2: #a8abb0; --line: #2b2c30; color-scheme: dark; }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; background: var(--bg); color: var(--ink-2); overflow-wrap: anywhere;
      font: 400 1.0625rem/1.55 Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
    main { width: min(560px, 100%); padding: clamp(24px, 6vw, 40px); background: var(--card); border: 1px solid var(--line); border-radius: 24px; }
    .school { display: flex; align-items: center; gap: 12px; margin: 0; color: var(--ink); font-weight: 600; }
    .school img { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; background: #fff; border: 1px solid var(--line); flex: none; }
    h1 { margin: 24px 0 8px; font-size: clamp(1.75rem, 7vw, 2.375rem); line-height: 1.12; letter-spacing: -.02em; color: var(--ink); }
    p { margin: 0; }
    h2 { margin: 32px 0 12px; font-size: 1rem; color: var(--ink); }
    a { color: var(--ink); }
    a:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
    .home { display: inline-flex; align-items: center; min-height: 48px; margin-top: 24px; padding: 0 24px; border-radius: 12px; background: var(--ink); color: var(--bg); font-weight: 600; text-decoration: none; }
    ul { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 8px; }
    li a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 16px; border: 1px solid var(--line); border-radius: 12px; font-weight: 500; text-decoration: none; }
    li a:hover { border-color: var(--ink); }
  </style>
</head>
<body>
  <main>
    <p class="school"><img src="<?= $e($logo) ?>" alt=""><span><?= $e($school !== '' ? $school : 'School portal') ?></span></p>
    <h1>This page does not exist</h1>
    <p>The address may be typed wrongly, or the page has moved. Nothing is lost: start again from Home.</p>
    <a class="home" href="<?= $e($home) ?>">Home</a>
    <?php if ($links): ?>
      <h2>Or sign in</h2>
      <ul>
        <?php foreach ($links as [$href, $label]): ?><li><a href="<?= $e($href) ?>"><?= $e($label) ?></a></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </main>
</body>
</html>
