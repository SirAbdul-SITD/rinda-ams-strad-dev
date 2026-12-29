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
stay_go_in('super-admin', 'administration/');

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
  'redirect'     => 'administration/',
  'links'        => [
    ['href' => 'forgot-password.php', 'label' => 'Forgot password?', 'inline' => true],
  ],
]);
