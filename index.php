<?php
declare(strict_types=1);

/**
 * Front page: pick a portal (parents, staff, admin, super admin).
 * Opened at an address ending in /demo/ or starting with demo. it speaks to
 * visitors trying Rinda; anywhere else it is a plain portal list for the school.
 * No session needed; the database is only asked whether the student portal is on (no answer = its card is left out).
 *
 * If SCHOOL_WEBSITE is set in .env (e.g. https://myschool.com), visitors who
 * open the bare portal address are sent to the school's website instead.
 * The portals themselves (/parent/, /staffs/, /application/ ...) are unaffected.
 */

$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if (strncmp($line, 'SCHOOL_WEBSITE=', 15) !== 0) {
            continue;
        }
        $site = trim(substr($line, 15), " \t\"'");
        if (preg_match('#^https?://[^\s/?\#]+(/[^\s]*)?$#i', $site)) {
            header('Location: ' . $site, true, 302);
            exit;
        }
    }
}

$folder = strtolower(basename(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')))));
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$demoFolder = $folder === 'demo';
$demo = $demoFolder || strncmp($host, 'demo.', 5) === 0;

$students = false;
try {
    $env = [];
    foreach (is_readable($envFile) ? file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] : [] as $line) {
        if (preg_match('/^\s*(DB_\w+)\s*=\s*(.*?)\s*$/', $line, $m)) {
            $env[$m[1]] = trim($m[2], "\"'");
        }
    }
    if (isset($env['DB_DATABASE'])) {
        $db = new PDO('mysql:host=' . ($env['DB_HOST'] ?? 'localhost') . ';dbname=' . $env['DB_DATABASE'] . ';charset=utf8mb4', $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
        $students = $db->query("SELECT value FROM app_settings WHERE name = 'sp_on'")->fetchColumn() === '1';
        unset($db);
    }
} catch (Throwable $err) {
    // no database or no settings yet: the page works without
}

$portals = [
    ['Parents', 'See results, pay fees, follow homework and get school messages.', 'parent/login.php',
        '<circle cx="9" cy="8" r="3.500"/><path d="M2.500 20v-.500a6.500 6.500 0 0 1 13 0v.500"/><circle cx="18" cy="11" r="2.500"/><path d="M18 16.500a4 4 0 0 1 3.500 3.500"/>'],
    ...($students ? [['Students', 'Lessons, homework, tests and results, for each student\'s own class.', 'student/login.php',
        '<path d="M6 21V10a6 6 0 0 1 12 0v11z"/><path d="M9 4.500V4a3 3 0 0 1 6 0v.500"/><path d="M9 21v-5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v5"/><path d="M9.500 10.500h5"/>']] : []),
    ['Staff', 'Take the register, enter marks, and write lesson notes and assignments.', 'staffs/login.php',
        '<path d="M2 8.500 12 4l10 4.500L12 13 2 8.500z"/><path d="M6 10.500V16c0 1.500 2.700 3 6 3s6-1.500 6-3v-5.500"/><path d="M22 8.500V15"/>'],
    ['Admin', 'Run classes, students, subjects and assessments day to day.', 'admin/login.php',
        '<rect x="3" y="3" width="7.500" height="10" rx="2"/><rect x="13.500" y="3" width="7.500" height="6" rx="2"/><rect x="13.500" y="12" width="7.500" height="9" rx="2"/><rect x="3" y="16" width="7.500" height="5" rx="2"/>'],
    ['Super admin', 'Everything: fees, payroll, HR, report cards, messages and settings.', 'super-admin/login.php',
        '<path d="M12 2.500 20 6v6c0 5-3.500 8.300-8 9.500C7.500 20.300 4 17 4 12V6l8-3.500z"/><path d="m8.800 12 2.200 2.200 4.200-4.400"/>'],
];
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $demo ? 'Try the Rinda demo' : 'Choose your portal · Rinda' ?></title>
  <meta name="description" content="<?= $demo ? 'See Rinda as a parent, a teacher, an admin or a super admin.' : 'Choose your portal to sign in.' ?>">
  <?php if ($demo): ?><meta name="robots" content="noindex"><?php endif; ?>
  <meta name="theme-color" content="#F7F8F4">
  <link rel="icon" type="image/svg+xml" href="website/assets/img/logo-mark.svg">
  <style>
    @font-face { font-family: Outfit; font-weight: 600; font-display: swap; src: url(website/assets/fonts/outfit-600.woff2) format("woff2"); }
    @font-face { font-family: Inter; font-weight: 400 700; font-display: swap; src: url(website/assets/fonts/inter.woff2) format("woff2"); }
    :root { --bg: #F7F8F4; --card: #fff; --ink: #12150F; --ink-2: #4C5246; --line: #E1E5D9; --lime: #C5F25A; }
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); color: var(--ink-2);
      font: 400 1.0625rem/1.55 Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
    a { color: var(--ink); text-underline-offset: .2em; text-decoration-thickness: 1px; }
    :focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
    .wrap { width: min(1040px, 100% - 40px); margin-inline: auto; }
    header .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-block: 24px; }
    .logo { height: 30px; width: auto; color: var(--ink); display: block; }
    header a { font-weight: 500; font-size: .9375rem; padding-block: 10px; }
    main { flex: 1; padding-block: clamp(32px, 7vh, 80px) 56px; }
    h1, h2 { font-family: Outfit, "Segoe UI", system-ui, sans-serif; font-weight: 600; color: var(--ink); margin: 0; text-wrap: balance; }
    h1 { font-size: clamp(2.5rem, 7vw, 4.5rem); line-height: 1; letter-spacing: -.035em; }
    .lead { margin: 16px 0 0; font-size: clamp(1.0625rem, 1.6vw, 1.25rem); max-width: 34em; }
    .cards { list-style: none; margin: clamp(32px, 5vw, 56px) 0 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .cards li:last-child:nth-child(odd) { grid-column: 1 / -1; }
    .card { height: 100%; display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 4px 20px; padding: 28px; background: var(--card);
      border: 1px solid var(--line); border-radius: 24px; text-decoration: none; color: inherit; transition: transform .25s cubic-bezier(.2,.8,.2,1), border-color .2s, box-shadow .25s; }
    .ic { position: relative; width: 60px; height: 60px; border-radius: 18px; background: var(--ink); color: var(--lime); display: grid; place-items: center; }
    .ic svg { width: 28px; height: 28px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .ic::after { content: ""; position: absolute; left: 50%; top: -9px; width: 14px; height: 14px; margin-left: -7px; border-radius: 50%; background: var(--lime); opacity: 0; transform: translateY(-14px); }
    .card h2 { font-size: 1.5rem; line-height: 1.2; letter-spacing: -.018em; }
    .card p { margin: 4px 0 0; font-size: 1rem; }
    .go { width: 24px; height: 24px; fill: none; stroke: var(--ink); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; transition: transform .25s cubic-bezier(.2,.8,.2,1); }
    .more { margin: 28px 0 0; }
    .more + .more { margin-top: 8px; }
    footer { padding-block: 24px 32px; font-size: .9375rem; }
    @media (hover: hover) {
      .card:hover { transform: translateY(-3px); border-color: var(--ink); box-shadow: 0 14px 32px rgba(18, 21, 15, .08); }
      .card:hover .go { transform: translateX(4px); }
      .card:hover .ic::after { opacity: 1; animation: drop .55s cubic-bezier(.3,0,.7,1) forwards; }
    }
    .card:active { transform: scale(.985); }
    @keyframes drop { 0% { transform: translateY(-22px); } 40% { transform: translateY(2px) scale(1.25, .75); } 65% { transform: translateY(-10px); } 100% { transform: none; } }
    @media (max-width: 760px) {
      .cards { grid-template-columns: 1fr; gap: 12px; }
      .card { padding: 20px; gap: 4px 16px; border-radius: 20px; }
      .ic { width: 52px; height: 52px; border-radius: 16px; }
      .card h2 { font-size: 1.3125rem; }
      .card p { font-size: .9375rem; }
    }
    @media (prefers-reduced-motion: reduce) { .card, .go { transition: none; } .card:hover .ic::after { animation: none; } }
  </style>
</head>
<body>
  <header>
    <div class="wrap">
      <svg class="logo" role="img" aria-label="Rinda" xmlns="http://www.w3.org/2000/svg" viewBox="-22.4 -725.6 2459.1 737.6"><path d="M76.5 -76.5V-195.7Q76.5 -409.5 290.3 -409.5H341.5" fill="none" stroke="currentColor" stroke-width="153" stroke-linecap="round" stroke-linejoin="round"/><path d="M482.2 0V-486H635.2V0Z" fill="currentColor" fill-rule="nonzero"/><path d="M1063.3 0V-277Q1063.3 -315 1039.8 -338.5Q1016.3 -362 980.3 -362Q955.3 -362 936.3 -351.5Q917.3 -341 906.3 -321.5Q895.3 -302 895.3 -277L836.3 -306Q836.3 -363 861.3 -406Q886.3 -449 930.8 -472.5Q975.3 -496 1031.3 -496Q1085.3 -496 1126.8 -470.5Q1168.3 -445 1192.3 -403Q1216.3 -361 1216.3 -311V0ZM742.3 0V-486H895.3V0Z" fill="currentColor" fill-rule="nonzero"/><path d="M1323.4 0V-486H1595.6A243.0 243.0 0 0 1 1595.6 0ZM1476.4 -140.8H1595.6A102.2 102.2 0 0 0 1595.6 -345.2H1476.4Z" fill="currentColor" fill-rule="evenodd"/><path d="M2148.7 10Q2081.7 10 2029.2 -23Q1976.7 -56 1946.2 -113Q1915.7 -170 1915.7 -243Q1915.7 -316 1946.2 -373Q1976.7 -430 2029.2 -463Q2081.7 -496 2148.7 -496Q2197.7 -496 2237.2 -477Q2276.7 -458 2301.7 -424.5Q2326.7 -391 2329.7 -348V-138Q2326.7 -95 2302.2 -61.5Q2277.7 -28 2237.7 -9Q2197.7 10 2148.7 10ZM2179.7 -128Q2228.7 -128 2258.7 -160.5Q2288.7 -193 2288.7 -243Q2288.7 -277 2275.2 -303Q2261.7 -329 2237.2 -343.5Q2212.7 -358 2180.7 -358Q2148.7 -358 2124.2 -343.5Q2099.7 -329 2085.2 -303Q2070.7 -277 2070.7 -243Q2070.7 -210 2084.7 -184Q2098.7 -158 2123.7 -143Q2148.7 -128 2179.7 -128ZM2282.7 0V-131L2305.7 -249L2282.7 -367V-486H2432.7V0Z" fill="currentColor" fill-rule="nonzero"/><circle cx="76.5" cy="-626.8" r="94.9" fill="#A4D93A"/></svg>

      <?php if ($demoFolder): ?><a href="../">Back to the website</a><?php endif; ?>
    </div>
  </header>

  <main class="wrap">
    <?php if ($demo): ?>
      <h1>Who would you like to be?</h1>
      <p class="lead">Pick one to see a school on Rinda from that person's side.</p>
    <?php else: ?>
      <h1>Welcome back</h1>
      <p class="lead">Choose your portal to sign in.</p>
    <?php endif; ?>

    <ul class="cards">
      <?php foreach ($portals as [$title, $text, $href, $icon]): ?>
        <li><a class="card" href="<?= $e($href) ?>">
          <span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icon ?></svg></span>
          <div><h2><?= $e($title) ?></h2><p><?= $e($text) ?></p></div>
          <svg class="go" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a></li>
      <?php endforeach; ?>
    </ul>

    <p class="more">New family? <a href="application/index.php"><?= $demo ? 'See the online admission form' : 'Apply for admission' ?></a></p>
    <?php if ($demoFolder): ?>
      <p class="more">Each sign-in page has a demo login ready to use. Emails and texts are not really sent. <a href="../contact.php?topic=demo">Ask us anything</a></p>
    <?php elseif (!$demo): ?>
      <p class="more">Just installed Rinda? <a href="signup/">Create the first super admin account</a></p>
    <?php endif; ?>
  </main>

  <footer><div class="wrap">&copy; <?= date('Y') ?> Rinda</div></footer>
</body>
</html>
