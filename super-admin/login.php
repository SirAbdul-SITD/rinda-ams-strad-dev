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
  'portal'       => 'Super admin',
  'headline_pre' => 'Lead the',
  'headline'     => 'whole school',
  'subline'      => 'Classes, staff, fees and results, all in one place.',
  'palette'      => ['#3730a3', '#1A66E0', '#06b6d4'],
  'csrf'         => $csrfToken,
  'redirect'     => 'academics/',
  'links'        => [],
]);
