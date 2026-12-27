<?php
// Sends the website's own emails. Many hosts switch PHP's mail() off, and in
// PHP 8 calling it there stops the page, so this uses the platform's SMTP sender
// (../includes/smtp-mail.php) with the SMTP_* settings in the project's .env,
// the one above this website folder. Without them it tries mail().
// Always answers true or false and never stops the page.

function site_mail_settings(string $file): array
{
    $out = [];
    foreach (is_readable($file) ? (@file($file, FILE_IGNORE_NEW_LINES) ?: []) : [] as $line) {
        $line = trim($line);
        if (!preg_match('/^((?:SMTP|MAIL)_[A-Z_]+)\s*=\s*(.*)$/', $line, $m)) {
            continue;
        }
        $out[$m[1]] = trim($m[2]);
    }
    return $out;
}

function site_send_mail(string $to, string $subject, string $body, string $headers): bool
{
    try {
        $root = dirname(__DIR__, 2);
        $sender = $root . '/includes/smtp-mail.php';
        if (is_file($sender)) {
            $GLOBALS['_ENV_CONFIG'] = site_mail_settings($root . '/.env');
            require_once $sender;
            if (smtp_configured()) {
                return smtp_send($to, $subject, $body, $headers);
            }
        }
        if (function_exists('mail')) {
            return (bool) @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        }
        error_log('Rinda website: this host has mail() switched off and SMTP_HOST is not set in .env');
    } catch (Throwable $e) {
        error_log('Rinda website mail: ' . $e->getMessage());
    }
    return false;
}
