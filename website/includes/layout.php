<?php
require_once __DIR__ . '/../config.php';

const SITE_NAV = [
    'index'       => ['Home', 'index.php'],
    'features'    => ['Features', 'features.php'],
    'who'         => ['Who it\'s for', 'who-its-for.php'],
    'pricing'     => ['Pricing', 'pricing.php'],
    'about'       => ['About', 'about.php'],
    'contact'     => ['Contact', 'contact.php'],
];

function logo_mark(int $size = 40): string
{
    $id = 'lg' . $size . random_int(100, 999);
    return '<svg class="mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 64 64" aria-hidden="true">'
        . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4F46E5"/><stop offset=".55" stop-color="#1A66E0"/><stop offset="1" stop-color="#06B6D4"/></linearGradient></defs>'
        . '<rect width="64" height="64" rx="18" fill="url(#' . $id . ')"/>'
        . '<path d="M31 25.5c-4.6-3.4-10.6-4.6-17-3.5v22.6c6.4-1.1 12.4.1 17 3.5z" fill="#fff"/>'
        . '<path d="M33 25.5c4.6-3.4 10.6-4.6 17-3.5v22.6c-6.4-1.1-12.4.1-17 3.5z" fill="#fff" fill-opacity=".86"/>'
        . '<path d="M18 29.2c3.4-.3 6.6.4 9.4 1.9M18 34.2c3.4-.3 6.6.4 9.4 1.9" stroke="#1A66E0" stroke-opacity=".35" stroke-width="1.6" stroke-linecap="round" fill="none"/>'
        . '<path class="spark" d="M32 6.5l2.2 6.3 6.3 2.2-6.3 2.2L32 23.5l-2.2-6.3-6.3-2.2 6.3-2.2z" fill="#FFC83D"/>'
        . '<circle cx="44.5" cy="11" r="2" fill="#FFC83D" fill-opacity=".85"/><circle cx="19.5" cy="13" r="1.5" fill="#FF7AB6"/></svg>';
}

function site_header(string $page, string $title, string $description): void
{
    $full = $page === 'index' ? SITE_NAME . ' — ' . SITE_TAGLINE : $title . ' · ' . SITE_NAME;
    ?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="#1A66E0">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="assets/img/logo-mark-512.png">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo-mark.svg')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body class="page-<?= e($page) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="index.php" aria-label="Rinda home"><?= logo_mark(38) ?><span>rinda</span></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
    <nav id="site-nav" class="site-nav" aria-label="Main">
      <?php foreach (SITE_NAV as $key => [$label, $href]): if ($key === 'index') continue; ?>
        <a href="<?= e($href) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="btn btn-sm btn-primary" href="contact.php?topic=demo">Book a demo</a>
    </nav>
  </div>
</header>
<main id="main">
<?php
}

function site_footer(): void
{
    $year = date('Y');
    ?>
</main>
<footer class="site-footer">
  <div class="foot-doodles" aria-hidden="true">
    <span class="hand" style="left:28%;top:56%">a² + b² = c²</span>
    <span class="hand" style="right:8%;top:30%">A B C</span>
    <span class="hand" style="left:46%;bottom:12%">1 + 2 = 3</span>
  </div>
  <div class="wrap foot-grid">
    <div>
      <a class="brand brand-light" href="index.php"><?= logo_mark(38) ?><span>rinda</span></a>
      <p class="muted-light">One joyful home for your school's classes, results, fees, staff, lessons and parents.</p>
      <p class="muted-light">Made with care in <?= e(SITE_LOCATION) ?>.</p>
    </div>
    <div>
      <h4>Product</h4>
      <a href="features.php">All features</a>
      <a href="features.php#results">Results &amp; report cards</a>
      <a href="features.php#finance">Fees &amp; invoices</a>
      <a href="features.php#lms">Lessons &amp; AI lesson plans</a>
      <a href="features.php#parents">Parent portal</a>
    </div>
    <div>
      <h4>Company</h4>
      <a href="about.php">About us</a>
      <a href="who-its-for.php">Who it's for</a>
      <a href="pricing.php">Pricing</a>
      <a href="privacy.php">Privacy</a>
    </div>
    <div>
      <h4>Say hello</h4>
      <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
      <span class="muted-light" style="display:block"><?= e(SITE_LOCATION) ?></span>
      <a class="btn btn-sm btn-sun" href="contact.php?topic=demo">Book a demo</a>
    </div>
  </div>
  <div class="wrap foot-base">
    <span>© <?= e($year) ?> <?= e(SITE_COMPANY) ?>. All rights reserved.</span>
    <a href="#top">Back to top ↑</a>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
<?php
}

// A screenshot inside a browser window frame.
function browser_shot(string $img, string $alt, string $url = 'school.rinda.app', string $extra = ''): string
{
    return '<figure class="browser ' . e($extra) . '"><div class="browser-bar"><i></i><i></i><i></i><span>' . e($url) . '</span></div>'
        . '<img src="' . e(asset('img/shots/' . $img)) . '" alt="' . e($alt) . '" loading="lazy" width="1360" height="850"></figure>';
}

// A screenshot inside a phone frame.
function phone_shot(string $img, string $alt, string $extra = ''): string
{
    return '<figure class="phone ' . e($extra) . '"><div class="phone-notch"></div>'
        . '<img src="' . e(asset('img/shots/' . $img)) . '" alt="' . e($alt) . '" loading="lazy" width="585" height="996"></figure>';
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
    ?>
<form class="lead-form" method="post" action="contact-submit.php" novalidate>
  <?php if ($sent === '1'): ?>
    <div class="form-alert ok" role="status">Thank you! Your message is on its way. We'll reply within one working day.</div>
  <?php elseif ($sent === '0'): ?>
    <div class="form-alert err" role="alert">Sorry, we couldn't send that. Please check the form and try again, or email <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</div>
  <?php endif; ?>
  <div class="form-alert" data-msg hidden></div>
  <input type="hidden" name="csrf" value="<?= e($_SESSION['site_csrf']) ?>">
  <input type="hidden" name="back" value="<?= e(basename($_SERVER['SCRIPT_NAME'] ?? 'contact.php')) ?>">
  <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="grid2">
    <label class="field"><span>Your name *</span><input name="name" required maxlength="120" autocomplete="name" placeholder="e.g. Amina Bello"></label>
    <label class="field"><span>Email *</span><input name="email" type="email" required maxlength="160" autocomplete="email" placeholder="you@school.com"></label>
    <label class="field"><span>Phone / WhatsApp</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" placeholder="+234 …"></label>
    <label class="field"><span>School name *</span><input name="school" required maxlength="160" autocomplete="organization" placeholder="Your school"></label>
    <label class="field"><span>Your role</span>
      <select name="role">
        <option value="">Choose one</option>
        <?php foreach (['Proprietor / owner', 'Head teacher / principal', 'School administrator', 'Bursar / accountant', 'Teacher', 'Parent', 'Other'] as $r): ?>
          <option><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field"><span>Number of students</span>
      <select name="students">
        <option value="">Choose one</option>
        <?php foreach (['Under 100', '100 – 300', '300 – 700', '700 – 1,500', 'More than 1,500', 'Several schools'] as $r): ?>
          <option><?= e($r) ?></option>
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
  <label class="field"><span>Message *</span><textarea name="message" required maxlength="4000" rows="5" placeholder="Tell us a little about your school and what you'd like Rinda to do for you."></textarea></label>
  <button class="btn btn-primary btn-lg" type="submit"><span class="lbl">Send message</span><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/></svg></button>
  <p class="small muted">We only use your details to reply to you. See our <a href="privacy.php">privacy note</a>.</p>
</form>
<?php
}

// Line icons (24px grid).
function icon(string $name): string
{
    static $p = [
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'award'    => '<circle cx="12" cy="8" r="7"/><path d="M8.21 13.89L7 23l5-3 5 3-1.21-9.12"/>',
        'wallet'   => '<rect x="2" y="5" width="20" height="15" rx="3"/><path d="M16 12.5h2M2 9h20"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'book'     => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
        'chat'     => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-4-.9L3 20l1.1-4A8.4 8.4 0 1 1 21 11.5z"/>',
        'briefcase'=> '<rect x="2" y="7" width="20" height="14" rx="3"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'bag'      => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/>',
        'bus'      => '<rect x="3" y="3" width="18" height="15" rx="3"/><path d="M3 11h18M7 18v3M17 18v3"/><circle cx="7.5" cy="14.5" r="1"/><circle cx="16.5" cy="14.5" r="1"/>',
        'home'     => '<path d="M3 10l9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'cog'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'spark'    => '<path d="M12 2l2.4 6.8L21 11l-6.6 2.2L12 20l-2.4-6.8L3 11l6.6-2.2z"/><path d="M19 3v4M17 5h4"/>',
        'finger'   => '<path d="M12 11v4a6 6 0 0 1-1 3.5M8 13a4 4 0 0 1 8 0v1M5 11a7 7 0 0 1 14 0v3a10 10 0 0 1-.6 3.4M7.5 20a9 9 0 0 0 1.5-4.5V13"/><path d="M5 7a9 9 0 0 1 14 0"/>',
        'trend'    => '<path d="M23 6l-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
        'phone'    => '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="3"/><path d="M3 6l9 7 9-7"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'school'   => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5M22 9v6"/>',
        'form'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/>',
        'cloud'    => '<path d="M18 10h-1.3A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/>',
        'wifi'     => '<path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a15 15 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

// Floating classroom doodles, as on the login pages.
function hero_doodles(bool $full = true): void
{
    ?>
<div class="doodles" aria-hidden="true">
  <div class="layer" data-depth="0.6">
    <div class="d sway hide-sm" style="left:1%;top:2%;width:104px;height:26px;--r:-24deg">
      <svg viewBox="0 0 110 28" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"><path d="M14 4h76l14 10-14 10H14z" fill="rgba(255,213,74,.35)"/><path d="M90 4v20M14 4v20"/><path d="M104 14l-7-5v10z" fill="currentColor"/><path d="M14 4H6a4 4 0 0 0-4 4v12a4 4 0 0 0 4 4h8" fill="rgba(255,122,182,.5)"/></svg>
    </div>
    <div class="d hand bob hide-sm" style="left:44%;top:6%;font-size:2rem;--r:-6deg">a² + b² = c²</div>
    <?php if ($full): ?>
    <div class="d hand bob2 hide-sm" style="right:3%;bottom:26%;font-size:1.8rem;--r:8deg">π ≈ 3.14</div>
    <?php endif; ?>
  </div>
  <div class="layer" data-depth="1.3">
    <div class="d hide-sm" style="right:4%;top:7%;width:84px;height:84px">
      <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="50" cy="50" r="6" fill="currentColor"/><g class="orbit"><ellipse cx="50" cy="50" rx="44" ry="15"/><circle cx="94" cy="50" r="4" fill="#FFC83D" stroke="none"/></g><g class="orbit o2"><ellipse cx="50" cy="50" rx="44" ry="15" transform="rotate(60 50 50)"/></g><ellipse cx="50" cy="50" rx="44" ry="15" transform="rotate(-60 50 50)"/></svg>
    </div>
    <?php if ($full): ?>
    <div class="d hand bob hide-sm" style="right:34%;bottom:20%;font-size:2.1rem;--r:-6deg;color:#FFB3D4">A B C</div>
    <?php endif; ?>
    <div class="d bob2 hide-sm" style="left:<?= $full ? 38 : 12 ?>%;bottom:<?= $full ? 16 : 30 ?>%;width:30px;height:42px;--r:10deg">
      <svg viewBox="0 0 40 56" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M14 46V8l22-6v36"/><ellipse cx="9" cy="46" rx="7" ry="5" fill="currentColor"/><ellipse cx="31" cy="40" rx="7" ry="5" fill="currentColor"/></svg>
    </div>
    <div class="d bob hide-sm" style="left:28%;top:12%;width:60px;height:72px;color:#FFD54A">
      <svg viewBox="0 0 100 120" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M50 2v10M14 16l8 7M86 16l-8 7"/><path d="M50 22a26 26 0 0 0-15 47c4 3 6 8 6 13h18c0-5 2-10 6-13a26 26 0 0 0-15-47z" fill="rgba(255,213,74,.25)"/><path d="M41 92h18M43 101h14"/></svg>
    </div>
  </div>
  <div class="layer" data-depth="2">
    <?php foreach ([[18, 30, 14], [62, 22, 10], [90, 40, 16], [8, 60, 12], [52, 50, 10], [96, 70, 12], [30, 74, 10]] as $i => [$x, $y, $s]): ?>
      <div class="d twinkle" style="left:<?= $x ?>%;top:<?= $y ?>%;width:<?= $s ?>px;height:<?= $s ?>px;animation-delay:<?= $i * 0.4 ?>s;color:<?= $i % 2 ? '#FFC83D' : '#fff' ?>"><svg viewBox="0 0 20 20"><path d="M10 0l2.6 7.4L20 10l-7.4 2.6L10 20l-2.6-7.4L0 10l7.4-2.6z" fill="currentColor"/></svg></div>
    <?php endforeach; ?>
  </div>
</div>
<div class="plane" aria-hidden="true"><svg viewBox="0 0 64 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M2 20L62 2 44 38 30 26z" fill="rgba(255,255,255,.85)" stroke="#fff"/><path d="M62 2L30 26v12l6-8" stroke="rgba(0,0,0,.25)"/></svg></div>
<?php
}

function hero_wave(string $fill = '#FBFAFF'): string
{
    return '<svg class="hero-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40C180 80 360 90 560 62S940 0 1140 18s240 40 300 46V90H0z" fill="' . e($fill) . '"/></svg>';
}

// Small inline page header used by every page except the home page.
function page_hero(string $eyebrow, string $titleHtml, string $lead, string $extraHtml = ''): void
{
    ?>
<section class="hero hero-sm">
  <?php hero_doodles(false); ?>
  <div class="wrap center">
    <span class="eyebrow light"><?= e($eyebrow) ?></span>
    <h1 style="margin-inline:auto"><?= $titleHtml ?></h1>
    <p class="lead" style="margin-inline:auto"><?= e($lead) ?></p>
    <?= $extraHtml ?>
  </div>
  <?= hero_wave() ?>
</section>
<?php
}

function underline(string $word, bool $ink = false): string
{
    return '<span class="hl' . ($ink ? ' ink' : '') . '">' . e($word) . '<svg viewBox="0 0 200 18" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12C40 4 70 16 105 9s70-6 92 2"/></svg></span>';
}
