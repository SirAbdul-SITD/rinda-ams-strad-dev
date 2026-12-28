<?php
// Sends the website's own emails, through the mailbox in data/mail-settings.php.
// Many hosts switch PHP's mail() off, and in PHP 8 calling it there stops the
// page, so mail() is only tried when no mailbox is set up and it exists.
// Always answers true or false and never stops the page.

function site_send_mail(string $to, string $subject, string $body, string $headers): bool
{
    try {
        $file = __DIR__ . '/../data/mail-settings.php';
        $settings = is_file($file) ? include $file : [];
        $GLOBALS['_ENV_CONFIG'] = is_array($settings) ? $settings : [];
        require_once __DIR__ . '/smtp-mail.php';
        if (smtp_configured()) {
            return smtp_send($to, $subject, $body, $headers);
        }
        if (function_exists('mail')) {
            return (bool) @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        }
        error_log('Rinda website: this host has mail() switched off and data/mail-settings.php is not set up');
    } catch (Throwable $e) {
        error_log('Rinda website mail: ' . $e->getMessage());
    }
    return false;
}
