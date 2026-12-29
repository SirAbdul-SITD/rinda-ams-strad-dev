<?php
// What is wrong with a contact form, field by field, in words the visitor can act on.

/** [field => what is wrong]; empty when the message can be sent. */
function lead_problems(array $lead): array
{
    $bad = [];
    if ($lead['name'] === '') {
        $bad['name'] = 'Please type your name.';
    }
    if ($lead['email'] === '') {
        $bad['email'] = 'Please type your email address, so that we can reply.';
    } elseif (!filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
        $bad['email'] = 'This email address is not complete. It looks like name@example.com.';
    }
    if ($lead['phone'] !== '' && !lead_phone_ok($lead['phone'])) {
        $bad['phone'] = 'This does not look like a phone number. Use figures only, such as 0803 000 0000, or leave it empty.';
    }
    if ($lead['school'] === '') {
        $bad['school'] = 'Please type the name of your school.';
    }
    if ($lead['message'] === '') {
        $bad['message'] = 'Please write your message.';
    }
    return $bad;
}

/** 7 to 15 figures; spaces, dashes, dots, brackets and one + in front are fine. */
function lead_phone_ok(string $phone): bool
{
    return (bool) preg_match('/^\+?[\d\s().\/-]+$/D', $phone) && preg_match('/^\d{7,15}$/D', preg_replace('/\D+/', '', $phone));
}

/** The WhatsApp number of config.php as [shown, link], or null when none is set there. */
function site_whatsapp(): ?array
{
    $shown = defined('SITE_WHATSAPP') ? trim((string) constant('SITE_WHATSAPP')) : '';
    $n = preg_replace('/\D+/', '', $shown);
    if (strlen($n) === 11 && $n[0] === '0') { // 0803 ... is a Nigerian number
        $n = '234' . substr($n, 1);
    }
    return $n !== '' && lead_phone_ok($shown) ? [$shown, 'https://wa.me/' . ltrim($n, '0')] : null;
}
