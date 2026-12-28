<?php
// The mailbox the website sends contact-form messages from.
// Copy this file to mail-settings.php in this same folder and fill it in there.
// It is separate from the platform's .env, so the two can use different emails.
// If the password contains a ' or a \ , put a \ in front of it.
return [
    'SMTP_HOST'     => 'mail.yourdomain.com',   // cPanel > Email Accounts > Connect Devices
    'SMTP_PORT'     => '465',
    'SMTP_SECURE'   => 'ssl',                   // ssl for port 465, tls for port 587
    'SMTP_USERNAME' => 'you@yourdomain.com',
    'SMTP_PASSWORD' => '',
    'MAIL_FROM'     => 'you@yourdomain.com',
];
