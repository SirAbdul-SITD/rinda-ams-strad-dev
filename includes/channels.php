<?php
/**
 * SMS (BulkSMSNigeria) and WhatsApp (Meta WhatsApp Cloud API, the official API).
 *
 * Keys live only in the server's .env file, never in the database or in git:
 *
 *   # SMS - BulkSMSNigeria (dashboard > API Tokens)
 *   BULKSMSNG_API_TOKEN=...
 *   SMS_SENDER_ID=GritHall          # approved sender ID, max 11 characters
 *   SMS_GATEWAY=direct-refund       # optional: direct-refund (default) or direct-corporate
 *   SMS_SANDBOX=0                   # optional: 1 = test mode, nothing is sent or charged
 *
 *   # WhatsApp - Meta WhatsApp Cloud API (developers.facebook.com > your app > WhatsApp)
 *   WHATSAPP_TOKEN=...              # permanent System User access token
 *   WHATSAPP_PHONE_NUMBER_ID=...    # the "Phone number ID", not the phone number
 *   WHATSAPP_TEMPLATE=school_notice # approved Utility template name
 *   WHATSAPP_TEMPLATE_LANG=en       # language code of that template
 *   WHATSAPP_TEMPLATE_VARS=school,subject,message   # what fills {{1}}, {{2}}, ...
 *   WHATSAPP_API_VERSION=v27.0      # optional
 *
 * WhatsApp only allows pre-approved templates for messages the school starts,
 * so every WhatsApp message goes out through WHATSAPP_TEMPLATE. Suggested
 * template (category Utility), body:
 *   Message from {{1}}: {{2}}
 *
 *   {{3}}
 *
 * Phone numbers are Nigerian by default: 0803..., 803..., 234803... and
 * +234803... all become 234803...; other countries need the + and country code.
 */

if (!function_exists('chan_env')) {
    function chan_env(): array
    {
        return $GLOBALS['_ENV_CONFIG'] ?? (function_exists('load_env') ? load_env(__DIR__ . '/../.env') : []);
    }

    function sms_config(): array
    {
        $e = chan_env();
        $sandbox = in_array(strtolower((string) ($e['SMS_SANDBOX'] ?? '')), ['1', 'true', 'yes'], true);
        $gw = strtolower(trim((string) ($e['SMS_GATEWAY'] ?? '')));
        return [
            'token' => trim((string) ($e['BULKSMSNG_API_TOKEN'] ?? '')),
            'sender' => mb_substr(trim((string) ($e['SMS_SENDER_ID'] ?? '')), 0, 11),
            'gateway' => in_array($gw, ['direct-refund', 'direct-corporate', 'corporate'], true) ? $gw : 'direct-refund',
            'sandbox' => $sandbox,
            'base' => rtrim((string) (($e['BULKSMSNG_BASE_URL'] ?? '') ?: 'https://www.bulksmsnigeria.com/api'), '/') . ($sandbox ? '/sandbox/v2' : '/v2'),
        ];
    }

    function sms_configured(): bool
    {
        $c = sms_config();
        return $c['token'] !== '' && $c['sender'] !== '';
    }

    function wa_config(): array
    {
        $e = chan_env();
        $vars = array_values(array_filter(array_map('trim', explode(',', strtolower((string) (($e['WHATSAPP_TEMPLATE_VARS'] ?? '') ?: 'school,subject,message'))))));
        return [
            'token' => trim((string) ($e['WHATSAPP_TOKEN'] ?? '')),
            'phone_id' => trim((string) ($e['WHATSAPP_PHONE_NUMBER_ID'] ?? '')),
            'template' => trim((string) ($e['WHATSAPP_TEMPLATE'] ?? '')),
            'lang' => trim((string) (($e['WHATSAPP_TEMPLATE_LANG'] ?? '') ?: 'en')),
            'vars' => array_values(array_intersect($vars, ['school', 'subject', 'message', 'name', 'link'])),
            'base' => rtrim((string) (($e['WHATSAPP_BASE_URL'] ?? '') ?: 'https://graph.facebook.com'), '/')
                . '/' . trim((string) (($e['WHATSAPP_API_VERSION'] ?? '') ?: 'v27.0'), '/'),
        ];
    }

    function wa_configured(): bool
    {
        $c = wa_config();
        return $c['token'] !== '' && $c['phone_id'] !== '' && $c['template'] !== '';
    }

    /** International digits (no +) for a phone number, or '' if it doesn't look valid. Nigerian numbers by default. */
    function chan_phone(?string $raw): string
    {
        $raw = trim((string) $raw);
        $plus = str_starts_with($raw, '+') || str_starts_with($raw, '00');
        $d = preg_replace('/\D+/', '', $raw);
        if (str_starts_with($raw, '00')) {
            $d = substr($d, 2);
        }
        if ($d === '') {
            return '';
        }
        if (str_starts_with($d, '234')) {
            $rest = ltrim(substr($d, 3), '0');
            return strlen($rest) === 10 ? '234' . $rest : '';
        }
        if (!$plus && strlen($d) === 11 && $d[0] === '0') {
            return '234' . substr($d, 1);
        }
        if (!$plus && strlen($d) === 10 && in_array($d[0], ['7', '8', '9'], true)) {
            return '234' . $d;
        }
        return ($plus && strlen($d) >= 8 && strlen($d) <= 15) ? $d : '';
    }

    /** SMS pages a text uses (GSM: 160 then 153 per page; Unicode: 70 then 67). */
    function sms_pages(string $text): int
    {
        $uni = (bool) preg_match('/[^\x00-\x7F]/', $text);
        $n = mb_strlen($text);
        if ($n === 0) {
            return 0;
        }
        return $uni ? ($n <= 70 ? 1 : (int) ceil($n / 67)) : ($n <= 160 ? 1 : (int) ceil($n / 153));
    }

    /** Plain-text SMS for a message. $style 'short' = subject + where to read it; 'full' = whole text. */
    function sms_text(string $style, string $school, string $subject, string $body, string $readAt = ''): string
    {
        // Curly quotes and dashes would make the whole SMS Unicode (fewer characters per page).
        $plain = fn(string $t) => strtr($t, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', "\u{00A0}" => ' ']);
        [$school, $subject, $body] = [$plain($school), $plain($subject), $plain($body)];
        $subject = trim(preg_replace('/\s+/', ' ', $subject));
        if ($style === 'full') {
            $text = $school . ': ' . $subject . "\n" . trim($body);
            return mb_substr($text, 0, 1530);
        }
        return mb_substr($school . ': ' . $subject . ($readAt !== '' ? '. Read it in ' . $readAt : ''), 0, 300);
    }

    function chan_http(string $method, string $url, array $headers, ?string $body, int $timeout = 30): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = $raw === false ? curl_error($ch) : '';
        curl_close($ch);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        return ['code' => $code, 'json' => is_array($json) ? $json : null, 'error' => $err];
    }

    /**
     * Send one SMS text to many numbers (already normalised). Returns
     * ['sent' => int, 'failed' => int, 'cost' => float, 'error' => string].
     */
    function sms_send(array $numbers, string $text): array
    {
        $c = sms_config();
        $out = ['sent' => 0, 'failed' => 0, 'cost' => 0.0, 'error' => ''];
        $numbers = array_values(array_unique(array_filter($numbers)));
        if (!$numbers || trim($text) === '') {
            return $out;
        }
        if (!sms_configured()) {
            $out['failed'] = count($numbers);
            $out['error'] = 'SMS is not set up.';
            return $out;
        }
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $text);
        foreach (array_chunk($numbers, 100) as $chunk) {
            $r = chan_http('POST', $c['base'] . '/sms', [
                'Authorization: Bearer ' . $c['token'], 'Content-Type: application/json', 'Accept: application/json',
            ], json_encode(['from' => $c['sender'], 'to' => implode(',', $chunk), 'body' => $text,
                            'gateway' => $c['gateway'], 'unicode' => $unicode]));
            $j = $r['json'];
            if ($j && ($j['status'] ?? '') === 'success') {
                $d = $j['data'] ?? [];
                $skipped = is_array($d['skipped_recipients'] ?? null) ? count($d['skipped_recipients']) : 0;
                $n = isset($d['recipients_count']) ? (int) $d['recipients_count'] : count($chunk) - $skipped;
                $out['sent'] += $n;
                $out['failed'] += max(0, count($chunk) - $n);
                $out['cost'] += (float) ($d['cost'] ?? 0);
            } else {
                $out['failed'] += count($chunk);
                $msg = (string) ($j['error']['message'] ?? $j['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code']));
                $out['error'] = $msg;
                error_log('sms_send: ' . $msg);
            }
        }
        return $out;
    }

    /** Account balance (₦) from BulkSMSNigeria, or null with $err set. */
    function sms_balance(?string &$err = null): ?float
    {
        $c = sms_config();
        if (!sms_configured()) {
            $err = 'SMS is not set up.';
            return null;
        }
        $r = chan_http('GET', $c['base'] . '/balance', ['Authorization: Bearer ' . $c['token'], 'Accept: application/json'], null, 20);
        $b = $r['json']['balance']['total_balance'] ?? null;
        if ($b === null) {
            $err = (string) ($r['json']['error']['message'] ?? $r['json']['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code']));
            return null;
        }
        return (float) $b;
    }

    /** Template parameter text: WhatsApp rejects new lines, tabs and long runs of spaces in variables. */
    function wa_param(string $s, int $max = 900): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s));
        return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1) . '…' : ($s === '' ? '-' : $s);
    }

    /**
     * Send the WhatsApp template to many people at once (10 requests in parallel).
     * $people: list of ['phone' => normalised digits, 'name' => string].
     * $values: ['school' =>, 'subject' =>, 'message' =>, 'link' =>] ('name' comes from each person).
     * Returns ['sent' => int, 'failed' => int, 'error' => string].
     */
    function wa_send(array $people, array $values): array
    {
        $c = wa_config();
        $out = ['sent' => 0, 'failed' => 0, 'error' => ''];
        $people = array_values(array_filter($people, fn($p) => !empty($p['phone'])));
        if (!$people) {
            return $out;
        }
        if (!wa_configured()) {
            $out['failed'] = count($people);
            $out['error'] = 'WhatsApp is not set up.';
            return $out;
        }
        $url = $c['base'] . '/' . rawurlencode($c['phone_id']) . '/messages';
        $headers = ['Authorization: Bearer ' . $c['token'], 'Content-Type: application/json'];
        foreach (array_chunk($people, 10) as $batch) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($batch as $p) {
                $params = [];
                foreach ($c['vars'] as $v) {
                    $params[] = ['type' => 'text', 'text' => wa_param((string) ($v === 'name' ? ($p['name'] ?? '') : ($values[$v] ?? '')))];
                }
                $tpl = ['name' => $c['template'], 'language' => ['code' => $c['lang']]];
                if ($params) {
                    $tpl['components'] = [['type' => 'body', 'parameters' => $params]];
                }
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_POSTFIELDS => json_encode(['messaging_product' => 'whatsapp', 'recipient_type' => 'individual',
                        'to' => '+' . $p['phone'], 'type' => 'template', 'template' => $tpl]),
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[] = $ch;
            }
            do {
                $st = curl_multi_exec($mh, $running);
                if ($running) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($running && $st === CURLM_OK);
            foreach ($handles as $ch) {
                $j = json_decode((string) curl_multi_getcontent($ch), true);
                if (is_array($j) && !empty($j['messages'][0]['id'])) {
                    $out['sent']++;
                } else {
                    $out['failed']++;
                    $msg = is_array($j) ? (string) ($j['error']['message'] ?? 'unknown error') : (curl_error($ch) ?: 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE));
                    $out['error'] = $msg;
                    error_log('wa_send: ' . $msg);
                }
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $out;
    }

    /**
     * Send one school message by SMS and/or WhatsApp.
     * $people: rows with 'name' and 'phone'. $opt: ['sms' => bool, 'whatsapp' => bool,
     * 'sms_style' => 'short'|'full', 'school', 'subject', 'body', 'read_at' (where to read it), 'link'].
     * Returns ['sms' => result|null, 'whatsapp' => result|null, 'no_phone' => int].
     */
    function chan_send(array $people, array $opt): array
    {
        $res = ['sms' => null, 'whatsapp' => null, 'no_phone' => 0];
        $list = [];
        foreach ($people as $p) {
            $ph = chan_phone((string) ($p['phone'] ?? ''));
            if ($ph === '') {
                $res['no_phone']++;
            } else {
                $list[] = ['phone' => $ph, 'name' => (string) ($p['name'] ?? '')];
            }
        }
        if (!empty($opt['sms'])) {
            $text = sms_text((string) ($opt['sms_style'] ?? 'short'), (string) $opt['school'], (string) $opt['subject'], (string) $opt['body'], (string) ($opt['read_at'] ?? ''));
            $res['sms'] = sms_send(array_column($list, 'phone'), $text);
        }
        if (!empty($opt['whatsapp'])) {
            $res['whatsapp'] = wa_send($list, ['school' => $opt['school'], 'subject' => $opt['subject'], 'message' => $opt['body'], 'link' => (string) ($opt['link'] ?? '')]);
        }
        return $res;
    }
}
