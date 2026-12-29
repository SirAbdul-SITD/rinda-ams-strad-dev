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

// ---- Session hardening (includes/session.php) ----
secure_session_start();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_go_in('parent', 'dashboard/');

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
  'id'           => ['label' => 'Email or phone number', 'hint' => '0803 123 4567 or email', 'type' => 'text', 'mode' => 'email',
    'missing' => 'Please type your email or phone number, and your password.'],
  'hint'         => 'Use the email or phone number the school has for you. No password yet? Ask the school office for a sign-in slip.',
  'csrf'         => $csrfToken,
  'redirect'     => 'dashboard/',
  'links'        => [
    ['href' => 'forgot-password.php', 'label' => 'Forgot password?', 'inline' => true],
    ...(demo_on() ? [] : [['href' => 'register.php', 'label' => 'New here? Create an account']]),
  ],
]);
