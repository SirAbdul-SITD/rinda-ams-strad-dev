<?php
declare(strict_types=1);

// Load config to get school name safely (no auth guard, no DB exit)
require_once __DIR__ . '/../includes/config.php';
$school_name = get_school_name();

// ---- Security headers (safe defaults) ----
header('X-Frame-Options: DENY'); // prevent clickjacking
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ---- Session hardening ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
  || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
  // Use secure cookie params where possible
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,     // only true on HTTPS
    'httponly' => true,
    'samesite' => 'Lax',      // Lax is good for login pages
  ]);

  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');

  session_start();
}

// CSRF token for this login form
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<?php
require_once __DIR__ . '/../includes/login-page.php';
render_login_page([
  'school'       => $school_name,
  'portal'       => 'Parent portal',
  'headline_pre' => 'Follow the',
  'headline'     => 'learning journey',
  'subline'      => "See your children's results, invoices and school news in one place.",
  'palette'      => ['#c2410c', '#ec4899', '#8b5cf6'],
  'csrf'         => $csrfToken,
  'redirect'     => 'dashboard/',
  'links'        => [
    ['href' => 'forgot-password.php', 'label' => 'Forgot password?', 'inline' => true],
    ['href' => 'register.php', 'label' => 'New here? Create an account'],
  ],
]);
