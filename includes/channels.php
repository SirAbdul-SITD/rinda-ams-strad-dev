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
 *   WHATSAPP_APP_SECRET=...         # App secret: needed to accept delivery reports (webhook)
 *   WHATSAPP_VERIFY_TOKEN=...       # optional; shown in Settings > SMS & WhatsApp
 *
 *   # Delivery reports come back to super-admin/webhooks/ (sms.php, whatsapp.php).
 *   WEBHOOK_BASE_URL=https://admin.example.com/super-admin/webhooks   # optional, if not worked out right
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

    /** SMS pages a text uses (GSM: 160 then 153 per page; Unicode: 70 then 67). Some signs take the room of two: [ ] { } ~ ^ | \ and most emoji. */
    function sms_pages(string $text): int
    {
        $uni = (bool) preg_match('/[^\x00-\x7F]/', $text);
        $n = mb_strlen($text) + (int) ($uni ? preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $text) : preg_match_all('/[\[\]{}~^|\\\\]/', $text));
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
     * ['sent' => int, 'failed' => int, 'cost' => float, 'error' => string,
     *  'items' => [phone => ['provider_id' => ..., 'status' => 'accepted'|'failed', 'error' => ...]]].
     * $callback: delivery-report URL BulkSMSNigeria calls for each number ('' = none).
     */
    function sms_send(array $numbers, string $text, string $callback = ''): array
    {
        $c = sms_config();
        $out = ['sent' => 0, 'failed' => 0, 'cost' => 0.0, 'error' => '', 'items' => []];
        $numbers = array_values(array_unique(array_filter($numbers)));
        if (!$numbers || trim($text) === '') {
            return $out;
        }
        if (!sms_configured()) {
            $out['failed'] = count($numbers);
            $out['error'] = 'SMS is not set up.';
            foreach ($numbers as $n) {
                $out['items'][$n] = ['provider_id' => '', 'status' => 'failed', 'error' => $out['error']];
            }
            return $out;
        }
        if (demo_quiet()) { // looks sent, nothing leaves (includes/demo.php)
            $out['sent'] = count($numbers);
            $out['items'] = array_fill_keys($numbers, ['provider_id' => '', 'status' => 'accepted', 'error' => '']);
            return $out;
        }
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $text);
        foreach (array_chunk($numbers, 100) as $chunk) {
            $req = ['from' => $c['sender'], 'to' => implode(',', $chunk), 'body' => $text, 'gateway' => $c['gateway'], 'unicode' => $unicode];
            if ($callback !== '') {
                $req['callback_url'] = $callback;
            }
            $r = chan_http('POST', $c['base'] . '/sms', [
                'Authorization: Bearer ' . $c['token'], 'Content-Type: application/json', 'Accept: application/json',
            ], json_encode($req));
            $j = $r['json'];
            if ($j && ($j['status'] ?? '') === 'success') {
                $d = $j['data'] ?? [];
                $mid = (string) ($d['message_id'] ?? $d['id'] ?? '');
                $skipped = [];
                foreach ((array) ($d['skipped_recipients'] ?? []) as $sk) {
                    $num = chan_phone('+' . ltrim((string) (is_array($sk) ? ($sk['recipient'] ?? $sk['number'] ?? $sk['phone'] ?? '') : $sk), '+'));
                    if ($num !== '') {
                        $skipped[$num] = is_array($sk) ? (string) ($sk['reason'] ?? 'not sent on this route') : 'not sent on this route';
                    }
                }
                foreach ($chunk as $num) {
                    if (isset($skipped[$num])) {
                        $out['failed']++;
                        $out['items'][$num] = ['provider_id' => $mid, 'status' => 'failed', 'error' => $skipped[$num]];
                    } else {
                        $out['sent']++;
                        $out['items'][$num] = ['provider_id' => $mid, 'status' => 'accepted', 'error' => ''];
                    }
                }
                $out['cost'] += (float) ($d['cost'] ?? 0);
            } else {
                $msg = (string) ($j['error']['message'] ?? $j['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code']));
                $out['failed'] += count($chunk);
                $out['error'] = $msg;
                foreach ($chunk as $num) {
                    $out['items'][$num] = ['provider_id' => '', 'status' => 'failed', 'error' => $msg];
                }
                error_log('sms_send: ' . $msg);
            }
        }
        return $out;
    }

    /** Delivery reports for one SMS send: [phone => raw status] (all pages), or null with $err set. */
    function sms_reports(string $messageId, ?string &$err = null): ?array
    {
        $c = sms_config();
        if (!sms_configured() || $messageId === '') {
            $err = 'SMS is not set up.';
            return null;
        }
        $out = [];
        for ($page = 1; $page <= 50; $page++) {
            $r = chan_http('GET', $c['base'] . '/delivery-reports?' . http_build_query(['message_id' => $messageId, 'page' => $page, 'per_page' => 1000]),
                ['Authorization: Bearer ' . $c['token'], 'Accept: application/json'], null, 20);
            $d = $r['json']['data'] ?? null;
            if (!is_array($d)) {
                $err = (string) ($r['json']['error']['message'] ?? $r['json']['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code']));
                return $page === 1 ? null : $out;
            }
            foreach ((array) ($d['reports'] ?? []) as $rep) {
                $num = chan_phone('+' . ltrim((string) ($rep['recipient'] ?? ''), '+'));
                if ($num !== '') {
                    $out[$num] = (string) ($rep['delivery_status'] ?? '');
                }
            }
            if ((int) ($d['pagination']['last_page'] ?? 1) <= $page) {
                break;
            }
        }
        return $out;
    }

    /** BulkSMSNigeria delivery_status -> accepted | delivered | failed. */
    function sms_status_map(string $raw): string
    {
        $r = strtolower(trim($raw));
        if (in_array($r, ['delivrd', 'delivered', 'success'], true)) {
            return 'delivered';
        }
        if ($r === '' || str_contains($r, 'awaiting') || str_contains($r, 'pending') || str_contains($r, 'queued') || $r === 'sent' || $r === 'submitted') {
            return 'accepted';
        }
        return 'failed';
    }

    /** Secret for the SMS delivery-report URL (BulkSMSNigeria webhooks are not signed). */
    function sms_webhook_secret(): string
    {
        $t = sms_config()['token'];
        return $t === '' ? '' : substr(hash_hmac('sha256', 'rinda-sms-delivery-reports', $t), 0, 40);
    }

    /** Account balance (₦) from BulkSMSNigeria, or null with $err set. */
    function sms_balance(?string &$err = null): ?float
    {
        if (demo_quiet()) {
            $err = 'The balance is not shown in the demo.';
            return null;
        }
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
     * Returns ['sent' => int, 'failed' => int, 'error' => string,
     *          'items' => [phone => ['provider_id' => wamid, 'status' => 'accepted'|'failed', 'error' => ...]]].
     */
    function wa_send(array $people, array $values): array
    {
        $c = wa_config();
        $out = ['sent' => 0, 'failed' => 0, 'error' => '', 'items' => []];
        $people = array_values(array_filter($people, fn($p) => !empty($p['phone'])));
        if (!$people) {
            return $out;
        }
        if (!wa_configured()) {
            $out['failed'] = count($people);
            $out['error'] = 'WhatsApp is not set up.';
            foreach ($people as $p) {
                $out['items'][$p['phone']] = ['provider_id' => '', 'status' => 'failed', 'error' => $out['error']];
            }
            return $out;
        }
        if (demo_quiet()) { // looks sent, nothing leaves (includes/demo.php)
            $out['sent'] = count($people);
            $out['items'] = array_fill_keys(array_column($people, 'phone'), ['provider_id' => '', 'status' => 'accepted', 'error' => '']);
            return $out;
        }
        $url = $c['base'] . '/' . rawurlencode($c['phone_id']) . '/messages';
        $headers = ['Authorization: Bearer ' . $c['token'], 'Content-Type: application/json'];
        foreach (array_chunk($people, 10) as $batch) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($batch as $p) {
                $params = [];
                $pv = $p['values'] ?? $values; // personalised text, if any
                foreach ($c['vars'] as $v) {
                    $params[] = ['type' => 'text', 'text' => wa_param((string) ($v === 'name' ? ($p['name'] ?? '') : ($pv[$v] ?? '')))];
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
                $handles[] = [$ch, $p['phone']];
            }
            do {
                $st = curl_multi_exec($mh, $running);
                if ($running) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($running && $st === CURLM_OK);
            foreach ($handles as [$ch, $phone]) {
                $j = json_decode((string) curl_multi_getcontent($ch), true);
                if (is_array($j) && !empty($j['messages'][0]['id'])) {
                    $out['sent']++;
                    $out['items'][$phone] = ['provider_id' => (string) $j['messages'][0]['id'], 'status' => 'accepted', 'error' => ''];
                } else {
                    $out['failed']++;
                    $msg = is_array($j) ? (string) ($j['error']['message'] ?? 'unknown error') : (curl_error($ch) ?: 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE));
                    $out['error'] = $msg;
                    $out['items'][$phone] = ['provider_id' => '', 'status' => 'failed', 'error' => $msg];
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
     * Free-form WhatsApp text. Only allowed within 24 hours of the person's last message to you
     * (Meta's customer service window). Returns ['ok' => bool, 'provider_id' => wamid, 'error' => string].
     */
    function wa_send_text(string $phone, string $text): array
    {
        $c = wa_config();
        if (!wa_configured() || $phone === '') {
            return ['ok' => false, 'provider_id' => '', 'error' => 'WhatsApp is not set up.'];
        }
        if (demo_quiet()) {
            return ['ok' => true, 'provider_id' => '', 'error' => '']; // looks sent, nothing leaves
        }
        $r = chan_http('POST', $c['base'] . '/' . rawurlencode($c['phone_id']) . '/messages',
            ['Authorization: Bearer ' . $c['token'], 'Content-Type: application/json'],
            json_encode(['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => '+' . $phone,
                         'type' => 'text', 'text' => ['preview_url' => false, 'body' => mb_substr($text, 0, 4096)]]));
        $id = (string) ($r['json']['messages'][0]['id'] ?? '');
        if ($id !== '') {
            return ['ok' => true, 'provider_id' => $id, 'error' => ''];
        }
        $err = (string) ($r['json']['error']['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code']));
        error_log('wa_send_text: ' . $err);
        return ['ok' => false, 'provider_id' => '', 'error' => $err];
    }

    /**
     * Download a photo / document / voice note someone sent on WhatsApp (by its media id).
     * Returns ['ok' => bool, 'bytes' => string, 'mime' => string, 'error' => string]. At most $max bytes.
     */
    function wa_media_fetch(string $mediaId, int $max = 16777216): array
    {
        $c = wa_config();
        $fail = fn(string $e) => ['ok' => false, 'bytes' => '', 'mime' => '', 'error' => $e];
        if (!wa_configured() || !preg_match('/^[A-Za-z0-9_.-]{1,128}$/', $mediaId)) {
            return $fail('WhatsApp is not set up.');
        }
        $auth = 'Authorization: Bearer ' . $c['token'];
        $r = chan_http('GET', $c['base'] . '/' . rawurlencode($mediaId), [$auth], null, 20);
        $url = (string) ($r['json']['url'] ?? '');
        if ($url === '') {
            return $fail((string) ($r['json']['error']['message'] ?? ($r['error'] ?: 'HTTP ' . $r['code'])));
        }
        if ((int) ($r['json']['file_size'] ?? 0) > $max) {
            return $fail('File too large');
        }
        // The token only goes to Meta's own download host (or the configured API host)
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $apiHost = strtolower((string) parse_url($c['base'], PHP_URL_HOST));
        $metaHost = (bool) preg_match('/(^|\.)(fbsbx\.com|facebook\.com|whatsapp\.net|fbcdn\.net)$/', $host);
        if (!($host === $apiHost || ($metaHost && parse_url($url, PHP_URL_SCHEME) === 'https'))) {
            return $fail('Unexpected download address');
        }
        $ch = curl_init($url);
        $buf = '';
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [$auth],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buf, $max) {
                $buf .= $chunk;
                return strlen($buf) > $max ? 0 : strlen($chunk); // 0 stops the download
            },
        ]);
        $ok = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if (strlen($buf) > $max) {
            return $fail('File too large');
        }
        if (!$ok || $code !== 200 || $buf === '') {
            return $fail($err ?: 'HTTP ' . $code);
        }
        return ['ok' => true, 'bytes' => $buf, 'mime' => strtolower(trim(explode(';', (string) ($r['json']['mime_type'] ?? ''))[0])), 'error' => ''];
    }

    /** Token Meta must send when it checks the webhook URL (WHATSAPP_VERIFY_TOKEN, or one made from the access token). */
    function wa_verify_token(): string
    {
        $e = chan_env();
        $v = trim((string) ($e['WHATSAPP_VERIFY_TOKEN'] ?? ''));
        $t = wa_config()['token'];
        return $v !== '' ? $v : ($t === '' ? '' : substr(hash_hmac('sha256', 'rinda-whatsapp-webhook', $t), 0, 32));
    }

    function wa_app_secret(): string
    {
        return trim((string) (chan_env()['WHATSAPP_APP_SECRET'] ?? ''));
    }

    /**
     * Base URL of the delivery-report webhooks (super-admin/webhooks/).
     * WEBHOOK_BASE_URL in .env, or worked out from the management portal address being used.
     */
    function chan_webhook_base(): string
    {
        $e = chan_env();
        $base = trim((string) ($e['WEBHOOK_BASE_URL'] ?? ''));
        if ($base !== '') {
            return rtrim($base, '/');
        }
        // The webhooks folder must be inside the web root of the site being used now.
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $dir = realpath(__DIR__ . '/../super-admin/webhooks');
        if ($host === '' || !$root || !$dir || !preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)
            || !str_starts_with($dir . '/', rtrim($root, '/') . '/')) {
            return '';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        return ($https ? 'https' : 'http') . '://' . $host . str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen(rtrim($root, '/'))));
    }

    function sms_callback_url(): string
    {
        $base = chan_webhook_base();
        $sec = sms_webhook_secret();
        return ($base === '' || $sec === '') ? '' : $base . '/sms.php?secret=' . $sec;
    }

    /**
     * Send one school message by SMS and/or WhatsApp.
     * $people: rows with 'name' and 'phone'. $opt: ['sms' => bool, 'whatsapp' => bool,
     * 'sms_style' => 'short'|'full', 'school', 'subject', 'body', 'read_at' (where to read it), 'link'].
     * Returns ['sms' => result|null, 'whatsapp' => result|null, 'no_phone' => int,
     *          'people' => [['phone', 'name', 'id'], ...] (those with a valid number)].
     */
    function chan_send(array $people, array $opt): array
    {
        $res = ['sms' => null, 'whatsapp' => null, 'no_phone' => 0, 'people' => []];
        $list = [];
        foreach ($people as $p) {
            $ph = chan_phone((string) ($p['phone'] ?? ''));
            if ($ph === '') {
                $res['no_phone']++;
            } else {
                $list[] = ['phone' => $ph, 'name' => (string) ($p['name'] ?? ''), 'id' => (int) ($p['id'] ?? 0)]
                    + array_intersect_key($p, ['sms_text' => 1, 'values' => 1]);
            }
        }
        $res['people'] = $list;
        if (!empty($opt['sms'])) {
            $text = sms_text((string) ($opt['sms_style'] ?? 'short'), (string) $opt['school'], (string) $opt['subject'], (string) $opt['body'], (string) ($opt['read_at'] ?? ''));
            // Personalised messages: one request per different text
            $groups = [];
            foreach ($list as $p) {
                $groups[$p['sms_text'] ?? $text][] = $p['phone'];
            }
            foreach ($groups as $t => $phones) {
                $one = sms_send($phones, (string) $t, sms_callback_url());
                if ($res['sms'] === null) {
                    $res['sms'] = $one;
                } else {
                    $res['sms']['sent'] += $one['sent'];
                    $res['sms']['failed'] += $one['failed'];
                    $res['sms']['cost'] += $one['cost'];
                    $res['sms']['error'] = $one['error'] !== '' ? $one['error'] : $res['sms']['error'];
                    $res['sms']['items'] = $one['items'] + $res['sms']['items'];
                }
            }
        }
        if (!empty($opt['whatsapp'])) {
            $res['whatsapp'] = wa_send($list, ['school' => $opt['school'], 'subject' => $opt['subject'], 'message' => $opt['body'], 'link' => (string) ($opt['link'] ?? '')]);
        }
        return $res;
    }
}
