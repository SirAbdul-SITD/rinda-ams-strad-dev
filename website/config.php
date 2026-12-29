<?php
// Rinda product website: settings shared by every page.
// Leads from the contact and pricing forms are emailed to SITE_EMAIL
// and also appended to data/leads.csv (that folder is not web-readable).

const SITE_NAME     = 'Rinda';
const SITE_TAGLINE  = 'Run your whole school from one place';
const SITE_URL      = 'https://rinda.strad.africa';
// The public demo school (every portal has a Try the demo button on its sign-in page).
const SITE_DEMO     = 'https://rinda.strad.africa/demo/';
const SITE_EMAIL    = 'rinda@strad.africa';
// WhatsApp number to show beside the email address, e.g. '0803 000 0000'. Empty: none is shown.
const SITE_WHATSAPP = '';
const SITE_LOCATION = 'Nigeria';
const SITE_COMPANY  = 'STRAD Africa';

// Address shown as the sender of lead emails. Many hosts reject mail whose
// From domain is not their own, so change this to an address on your domain.
const SITE_MAIL_FROM = 'Rinda Website <rinda@strad.africa>';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
if (empty($_SESSION['site_csrf'])) {
    $_SESSION['site_csrf'] = bin2hex(random_bytes(32));
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// Cache-busting URL for files in assets/.
function asset(string $path): string
{
    $file = __DIR__ . '/assets/' . $path;
    return 'assets/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}
