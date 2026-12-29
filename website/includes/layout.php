<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/lead-check.php';

const SITE_NAV = [
    'features' => ['Features', 'features.php'],
    'who'      => ['Who it\'s for', 'who-its-for.php'],
    'pricing'  => ['Pricing', 'pricing.php'],
    'about'    => ['About', 'about.php'],
    'contact'  => ['Contact', 'contact.php'],
];

function site_header(string $page, string $title, string $description): void
{
    $full = $page === 'index' ? SITE_NAME . ': ' . lcfirst(SITE_TAGLINE) : $title . ' · ' . SITE_NAME;
    $file = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $url = SITE_URL . '/' . ($file === 'index.php' ? '' : $file);
    ?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="#F7F8F4">
<link rel="canonical" href="<?= e($url) ?>">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($url) ?>">
<meta property="og:image" content="<?= e(SITE_URL . '/' . asset('img/share.jpg')) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo-mark.svg')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="preload" href="assets/fonts/outfit-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script>document.documentElement.className = 'js';</script>
</head>
<body class="page-<?= e($page) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="index.php"><img src="<?= e(asset('img/logo.svg')) ?>" alt="Rinda home" width="100" height="30"></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu"><span></span><span></span></button>
    <nav id="site-nav" class="site-nav" aria-label="Main">
      <?php foreach (SITE_NAV as $key => [$label, $href]): ?>
        <a href="<?= e($href) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="nav-demo" href="<?= e(SITE_DEMO) ?>">Try the demo</a>
    </nav>
    <a class="btn btn-sm bar-cta" href="contact.php?topic=demo">Book a demo</a>
  </div>
</header>
<main id="main">
<?php
}

function site_footer(): void
{
    ?>
</main>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div class="foot-lead">
      <img src="<?= e(asset('img/logo-on-dark.svg')) ?>" alt="Rinda" width="133" height="40">
      <p>One place for your school's classes, results, fees, staff, lessons and parents. Made in <?= e(SITE_LOCATION) ?>.</p>
    </div>
    <div>
      <h2>Product</h2>
      <a href="features.php">All features</a>
      <a href="features.php#results">Results and report cards</a>
      <a href="features.php#finance">Fees and invoices</a>
      <a href="features.php#lms">Lessons and lesson notes</a>
      <a href="features.php#parents">Parent portal</a>
      <a href="features.php#student-portal">Student portal</a>
    </div>
    <div>
      <h2>Company</h2>
      <a href="about.php">About us</a>
      <a href="who-its-for.php">Who it's for</a>
      <a href="pricing.php">Pricing</a>
      <a href="privacy.php">Privacy</a>
    </div>
    <div>
      <h2>Talk to us</h2>
      <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
      <?php if ($wa = site_whatsapp()): ?><a href="<?= e($wa[1]) ?>" rel="noopener">WhatsApp <?= e($wa[0]) ?></a><?php endif; ?>
      <a href="contact.php">Send a message</a>
      <a href="contact.php?topic=demo">Book a demo</a>
      <a href="<?= e(SITE_DEMO) ?>">Try the demo</a>
    </div>
  </div>
  <div class="wrap foot-base">
    <span>© <?= date('Y') ?> <?= e(SITE_COMPANY) ?>. All rights reserved.</span>
    <a href="#top">Back to top</a>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
<?php
}

// One <img> with two sizes (and an optional third); the browser picks the lightest that still looks sharp.
function shot_img(string $name, string $alt, int $small, int $large, string $sizes, int $w, int $h, bool $eager = false, int $extra = 0): string
{
    $u = static fn(int $px): string => e(asset("img/shots/$name-$px.webp"));
    return '<img src="' . $u($large) . '" srcset="' . $u($small) . " {$small}w, " . $u($large) . " {$large}w" . ($extra ? ', ' . $u($extra) . " {$extra}w" : '') . "\" sizes=\"" . e($sizes) . '" alt="' . e($alt) . '"'
        . " width=\"$w\" height=\"$h\"" . ($eager ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . '>';
}

// A computer screenshot.
function screen(string $name, string $alt, string $class = '', bool $eager = false, string $sizes = '(max-width: 700px) 160vw, (max-width: 1000px) 94vw, 940px', int $extra = 0): string
{
    return '<figure class="screen ' . e($class) . '">' . shot_img($name, $alt, 900, 1700, $sizes, 1360, 850, $eager, $extra) . '</figure>';
}

// A phone screenshot.
function phone(string $name, string $alt, string $class = '', bool $eager = false, string $sizes = '(max-width: 700px) 62vw, 290px', int $extra = 0): string
{
    return '<figure class="phone ' . e($class) . '">' . shot_img($name, $alt, 420, 780, $sizes, 390, 844, $eager, $extra) . '</figure>';
}

// The contact form used on the contact and pricing pages.
function contact_form(string $topic = 'general'): void
{
    $topics = [
        'pricing' => 'Pricing for my school',
        'demo'    => 'Book a live demo',
        'general' => 'A general question',
        'support' => 'Help with my Rinda account',
        'partner' => 'Partnering with STRAD Africa',
    ];
    if (!isset($topics[$topic])) {
        $topic = 'general';
    }
    $_SESSION['site_form_time'] = time();
    $sent = $_GET['sent'] ?? '';
    // After a refused message without scripts: what was typed, and what is wrong with it.
    $was = $sent === '0' ? (array) ($_SESSION['site_back'] ?? []) : [];
    unset($_SESSION['site_back']);
    $typed = (array) ($was['typed'] ?? []);
    $wrong = (array) ($was['problems'] ?? []);
    $topic = isset($topics[$typed['topic'] ?? '']) ? $typed['topic'] : $topic;
    // What goes inside a field's tag, and the line under it.
    $in = static fn(string $f): string => (isset($wrong[$f]) ? ' class="bad" aria-invalid="true"' : '') . ' aria-describedby="wrong-' . $f . '"';
    $val = static fn(string $f): string => ' value="' . e($typed[$f] ?? '') . '"';
    $say = static fn(string $f): string => '<span class="wrong" id="wrong-' . $f . '" data-wrong="' . $f . '">' . e($wrong[$f] ?? '') . '</span>';
    ?>
<form class="lead-form" id="send" method="post" action="contact-submit.php" novalidate>
  <?php if ($sent === '1'): ?>
    <div class="form-alert ok" role="status">Thank you! Your message is on its way. We'll reply within one working day.</div>
  <?php elseif ($sent === '0'): ?>
    <div class="form-alert err" role="alert"><?= e($was['message'] ?? 'Sorry, we couldn\'t send that. Please check the form and try again.') ?> You can also email <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</div>
  <?php endif; ?>
  <div class="form-alert" data-msg role="status" aria-live="polite"></div>
  <input type="hidden" name="csrf" value="<?= e($_SESSION['site_csrf']) ?>">
  <input type="hidden" name="back" value="<?= e(basename($_SERVER['SCRIPT_NAME'] ?? 'contact.php')) ?>">
  <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="grid2">
    <label class="field"><span>Your name *</span><input name="name" required maxlength="120" autocomplete="name" placeholder="e.g. Amina Bello"<?= $val('name') . $in('name') ?>><?= $say('name') ?></label>
    <label class="field"><span>Email *</span><input name="email" type="email" required maxlength="160" autocomplete="email" placeholder="you@school.com"<?= $val('email') . $in('email') ?>><?= $say('email') ?></label>
    <label class="field"><span>Phone / WhatsApp</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" placeholder="+234 …"<?= $val('phone') . $in('phone') ?>><?= $say('phone') ?></label>
    <label class="field"><span>School name *</span><input name="school" required maxlength="160" autocomplete="organization" placeholder="Your school"<?= $val('school') . $in('school') ?>><?= $say('school') ?></label>
    <label class="field"><span>Your role</span>
      <select name="role">
        <option value="">Choose one</option>
        <?php foreach (['Proprietor / owner', 'Head teacher / principal', 'School administrator', 'Bursar / accountant', 'Teacher', 'Parent', 'Other'] as $r): ?>
          <option<?= ($typed['role'] ?? '') === $r ? ' selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field"><span>Number of students</span>
      <select name="students">
        <option value="">Choose one</option>
        <?php foreach (['Under 100', '100 – 300', '300 – 700', '700 – 1,500', 'More than 1,500', 'Several schools'] as $r): ?>
          <option<?= ($typed['students'] ?? '') === $r ? ' selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <label class="field"><span>What can we help with?</span>
    <select name="topic">
      <?php foreach ($topics as $k => $label): ?>
        <option value="<?= e($k) ?>"<?= $k === $topic ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="field"><span>Message *</span><textarea name="message" required maxlength="4000" rows="5" placeholder="Tell us a little about your school and what you'd like Rinda to do for you."<?= $in('message') ?>><?= e($typed['message'] ?? '') ?></textarea><?= $say('message') ?></label>
  <button class="btn" type="submit"><span class="lbl">Send message</span></button>
  <p class="small muted">We only use your details to reply to you. See our <a href="privacy.php">privacy note</a>.</p>
</form>
<?php
}

// The heading at the top of every page except the home page.
function page_hero(string $title, string $lead): void
{
    ?>
<section class="page-hero">
  <div class="wrap">
    <h1><?= e($title) ?></h1>
    <p class="lead"><?= e($lead) ?></p>
  </div>
</section>
<?php
}

function checks(array $items): string
{
    return '<ul class="checks"><li>' . implode('</li><li>', array_map('e', $items)) . '</li></ul>';
}

// The closing call to action.
function closing(string $title, string $text, array $links): void
{
    ?>
<section class="closing">
  <div class="wrap closing-in">
    <h2><?= e($title) ?></h2>
    <div>
      <p><?= e($text) ?></p>
      <div class="actions">
        <?php foreach ($links as $i => [$label, $href]): ?>
          <a class="btn<?= $i ? ' btn-line' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php
}
