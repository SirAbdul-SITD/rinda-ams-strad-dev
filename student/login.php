<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
$school_name = get_school_name();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
secure_session_start();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_go_in('student', 'dashboard/');

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

require_once __DIR__ . '/../includes/login-page.php';
render_login_page([
    'school'       => $school_name,
    'portal'       => 'Student portal',
    'headline_pre' => 'Your school,',
    'headline'     => 'in your pocket',
    'subline'      => 'Lessons, homework, tests and results in one place.',
    'palette'      => ['#1d4ed8', '#7c3aed', '#db2777'],
    'logo'         => 'app.php?f=logo&v=',
    'hint'         => 'Use your admission number and the 6-figure PIN from your school.',
    'id'           => ['label' => 'Admission number', 'hint' => 'As on your ID card', 'type' => 'text', 'mode' => 'text', 'keep' => 'Stay logged in (only on your own phone)', 'secret' => 'PIN',
        'secret_hint' => '6 figures', 'secret_mode' => 'numeric', 'missing' => 'Please enter your admission number and your PIN.'],
    'csrf'         => $csrfToken,
    'redirect'     => 'dashboard/',
    'links'        => [['href' => 'forgot-pin.php', 'label' => 'Forgot your PIN?', 'inline' => true]],
]);
