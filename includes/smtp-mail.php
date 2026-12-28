<?php
/**
 * Sends one email through an authenticated SMTP server. Every page sends email
 * with app_mail(): when SMTP_HOST is set in .env the email always goes through
 * SMTP, even on hosts where PHP's own mail() works; without SMTP settings it
 * falls back to mail() (or the stand-in in includes/config.php when the host
 * has mail() switched off).
 *
 * Settings come from the project .env (never from the code):
 *   SMTP_HOST=mail.example.com
 *   SMTP_PORT=465                 465 = SSL, 587 = STARTTLS
 *   SMTP_SECURE=ssl               ssl | tls | none
 *   SMTP_USERNAME=mailbox@example.com
 *   SMTP_PASSWORD=...
 *   MAIL_FROM=mailbox@example.com  (optional; defaults to SMTP_USERNAME)
 *   SMTP_VERIFY_CERT=1            (optional; 0 only if the host's certificate is broken)
 *
 * Most hosts only accept mail "From" the mailbox you sign in with, so the From
 * address is always MAIL_FROM. The display name the page asked for (e.g. the
 * school's name) is kept, and its own address becomes Reply-To.
 */

if (!function_exists('smtp_configured')) {
    function smtp_config(): array
    {
        $e = $GLOBALS['_ENV_CONFIG'] ?? (function_exists('load_env') ? load_env(__DIR__ . '/../.env') : []);
        $secure = strtolower((string) ($e['SMTP_SECURE'] ?? ''));
        $port = (int) ($e['SMTP_PORT'] ?? 0);
        if ($secure === '') {
            $secure = $port === 587 ? 'tls' : 'ssl';
        }
        if ($port <= 0) {
            $port = $secure === 'tls' ? 587 : ($secure === 'none' ? 25 : 465);
        }
        $user = (string) ($e['SMTP_USERNAME'] ?? '');
        return [
            'host' => (string) ($e['SMTP_HOST'] ?? ''),
            'port' => $port,
            'secure' => in_array($secure, ['ssl', 'tls', 'none'], true) ? $secure : 'ssl',
            'user' => $user,
            'pass' => (string) ($e['SMTP_PASSWORD'] ?? ''),
            'from' => (string) (($e['MAIL_FROM'] ?? '') !== '' ? $e['MAIL_FROM'] : $user),
            'verify' => ($e['SMTP_VERIFY_CERT'] ?? '1') !== '0',
            'timeout' => 20,
        ];
    }

    function smtp_configured(): bool
    {
        $c = smtp_config();
        return $c['host'] !== '' && filter_var($c['from'], FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Email addresses found in a header value like 'A <a@x.com>, b@y.com'. */
    function smtp_addresses(string $list): array
    {
        $out = [];
        foreach (preg_split('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', $list) as $part) {
            $part = trim($part);
            if (preg_match('/<([^>]+)>/', $part, $m)) {
                $part = trim($m[1]);
            }
            if (filter_var($part, FILTER_VALIDATE_EMAIL)) {
                $out[] = $part;
            }
        }
        return $out;
    }

    function smtp_encode_header(string $v): string
    {
        if (preg_match('/^[\x20-\x7E]*$/', $v) || str_starts_with($v, '=?')) {
            return $v;
        }
        // Pieces of at most 75 letters (the mail standard), never cut inside a letter; mail programs join them again.
        $parts = [''];
        foreach (preg_split('//u', $v, -1, PREG_SPLIT_NO_EMPTY) ?: [$v] as $c) {
            if (strlen(end($parts) . $c) > 45 && end($parts) !== '') {
                $parts[] = '';
            }
            $parts[count($parts) - 1] .= $c;
        }
        return implode(' ', array_map(fn($p) => '=?UTF-8?B?' . base64_encode($p) . '?=', $parts));
    }

    /**
     * Same arguments as mail(). Returns true when the server accepted the email.
     */
    function smtp_send(string $to, string $subject, string $message, $headers = []): bool
    {
        $c = smtp_config();
        $GLOBALS['smtp_last_error'] = null;
        if (function_exists('demo_quiet') && demo_quiet()) {
            return true; // looks sent, nothing leaves (includes/demo.php)
        }
        if (!smtp_configured()) {
            $GLOBALS['smtp_last_error'] = 'SMTP is not set up in .env.';
            return false;
        }

        // ---- Headers given by the page
        if (is_array($headers)) {
            $lines = [];
            foreach ($headers as $k => $v) {
                $lines[] = is_int($k) ? (string) $v : "$k: $v";
            }
        } else {
            $lines = preg_split('/\r\n|\r|\n/', (string) $headers);
        }
        $kept = [];
        $fromName = '';
        $replyTo = '';
        $hasReplyTo = $hasType = $hasEncoding = $hasMime = false;
        $extraRcpt = [];
        foreach ($lines as $line) {
            if (trim($line) === '' || !str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode(':', $line, 2));
            $lname = strtolower($name);
            if ($lname === 'from') {
                if (preg_match('/^"?([^"<]*)"?\s*<([^>]+)>/', $value, $m)) {
                    $fromName = trim($m[1]);
                    $replyTo = trim($m[2]);
                } elseif (filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $replyTo = $value;
                }
                continue;
            }
            if (in_array($lname, ['to', 'subject', 'date', 'message-id', 'return-path'], true)) {
                continue;
            }
            if ($lname === 'bcc') {
                $extraRcpt = array_merge($extraRcpt, smtp_addresses($value));
                continue;
            }
            if ($lname === 'cc') {
                $extraRcpt = array_merge($extraRcpt, smtp_addresses($value));
            }
            $hasReplyTo = $hasReplyTo || $lname === 'reply-to';
            $hasType = $hasType || $lname === 'content-type';
            $hasEncoding = $hasEncoding || $lname === 'content-transfer-encoding';
            $hasMime = $hasMime || $lname === 'mime-version';
            $kept[] = $name . ': ' . str_replace(["\r", "\n"], '', $value);
        }

        $rcpt = array_values(array_unique(array_merge(smtp_addresses($to), $extraRcpt)));
        if (!$rcpt) {
            error_log('smtp: no valid recipient in "' . $to . '"');
            return false;
        }

        if ($fromName === '') {
            // No sender name from the page: use MAIL_FROM_NAME, else the school's name.
            $fromName = (string) (($GLOBALS['_ENV_CONFIG']['MAIL_FROM_NAME'] ?? '') ?: ($GLOBALS['SCH']['name'] ?? ($GLOBALS['school_name'] ?? '')));
        }
        $domain = substr(strrchr($c['from'], '@') ?: '@localhost', 1);
        $fromHeader = $fromName !== ''
            ? smtp_encode_header(str_replace(['"', '\\'], '', $fromName)) . ' <' . $c['from'] . '>'
            : '<' . $c['from'] . '>';
        $head = [
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'From: ' . $fromHeader,
            'To: ' . str_replace(["\r", "\n"], '', $to),
            'Subject: ' . smtp_encode_header(str_replace(["\r", "\n"], '', $subject)),
        ];
        if (!$hasReplyTo && $replyTo !== '' && strcasecmp($replyTo, $c['from']) !== 0
            && !preg_match('/^no-?reply@/i', $replyTo)) {
            $head[] = 'Reply-To: ' . $replyTo;
        }
        if (!$hasMime) {
            $head[] = 'MIME-Version: 1.0';
        }
        if (!$hasType) {
            $head[] = 'Content-Type: text/plain; charset=UTF-8';
        }
        $body = str_replace(["\r\n", "\r"], "\n", $message);
        $isMultipart = false;
        foreach ($kept as $k) {
            if (stripos($k, 'content-type: multipart/') === 0) {
                $isMultipart = true;
            }
        }
        if (!$hasEncoding && !$isMultipart) {
            // Base64 keeps any text (long HTML lines, non-ASCII) safe in transit.
            $head[] = 'Content-Transfer-Encoding: base64';
            $body = rtrim(chunk_split(base64_encode($body), 76, "\n"));
        }
        $data = implode("\r\n", array_merge($head, $kept)) . "\r\n\r\n"
            . preg_replace('/^\./m', '..', str_replace("\n", "\r\n", $body));

        // ---- Talk to the server
        $ctx = stream_context_create(['ssl' => [
            'verify_peer' => $c['verify'], 'verify_peer_name' => $c['verify'], 'allow_self_signed' => !$c['verify'],
            'peer_name' => $c['host'],
        ]]);
        $remote = ($c['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'];
        $fp = @stream_socket_client($remote, $errno, $errstr, $c['timeout'], STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $GLOBALS['smtp_last_error'] = "Could not connect to {$c['host']} on port {$c['port']} ($errstr). Check SMTP_HOST, SMTP_PORT and SMTP_SECURE.";
            error_log("smtp: could not connect to $remote ($errno $errstr)");
            return false;
        }
        stream_set_timeout($fp, $c['timeout']);

        $read = function () use ($fp): array {
            $text = '';
            while (($line = fgets($fp, 1024)) !== false) {
                $text .= $line;
                if (strlen($line) < 4 || $line[3] !== '-') {
                    break;
                }
            }
            return [(int) substr($text, 0, 3), trim($text)];
        };
        $step = function (?string $cmd, array $ok, string $what) use ($fp, $read): bool {
            if ($cmd !== null) {
                fwrite($fp, $cmd . "\r\n");
            }
            [$code, $text] = $read();
            if (!in_array($code, $ok, true)) {
                $GLOBALS['smtp_last_error'] = "$what failed: " . ($text !== '' ? $text : 'no reply from the server');
                error_log("smtp: $what failed: " . ($text !== '' ? $text : 'no reply'));
                return false;
            }
            return true;
        };

        $helo = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? gethostname() ?: 'localhost')) ?: 'localhost';
        $ok = $step(null, [220], 'greeting')
            && $step("EHLO $helo", [250], 'EHLO');
        if ($ok && $c['secure'] === 'tls') {
            $ok = $step('STARTTLS', [220], 'STARTTLS')
                && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
                && $step("EHLO $helo", [250], 'EHLO after STARTTLS');
            if (!$ok) {
                $GLOBALS['smtp_last_error'] = $GLOBALS['smtp_last_error'] ?? 'TLS could not be started. Try port 465 with SMTP_SECURE=ssl.';
                error_log('smtp: TLS could not be started');
            }
        }
        if ($ok && $c['user'] !== '') {
            $ok = $step('AUTH LOGIN', [334], 'AUTH')
                && $step(base64_encode($c['user']), [334], 'AUTH username')
                && $step(base64_encode($c['pass']), [235], 'AUTH password (check SMTP_USERNAME / SMTP_PASSWORD)');
        }
        $ok = $ok && $step('MAIL FROM:<' . $c['from'] . '>', [250], 'MAIL FROM');
        $accepted = 0;
        if ($ok) {
            foreach ($rcpt as $r) {
                if ($step('RCPT TO:<' . $r . '>', [250, 251], "RCPT TO $r")) {
                    $accepted++;
                }
            }
        }
        $ok = $ok && $accepted > 0
            && $step('DATA', [354], 'DATA')
            && $step($data . "\r\n.", [250], 'sending the message');
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return $ok;
    }
    /** Send one email: through SMTP when it is set up in .env, otherwise with mail(). Same arguments as mail(). */
    function app_mail($to, $subject, $message, $headers = []): bool
    {
        // Loose types on purpose: older pages pass a missing address as null, which mail() tolerated.
        $to = trim((string) $to);
        $subject = (string) $subject;
        $message = (string) $message;
        $headers = $headers ?? [];
        if ($to === '') {
            return false;
        }
        if (function_exists('demo_quiet') && demo_quiet()) {
            return true; // a demo visitor: looks sent, nothing leaves (includes/demo.php)
        }
        // Every email gets the school's design (Settings > Email design); designed ones pass through.
        try {
            require_once __DIR__ . '/email-layout.php';
            [$message, $headers] = email_auto_wrap($subject, $message, $headers);
        } catch (Throwable $e) {
            error_log('email design: ' . $e->getMessage());
        }
        if (smtp_configured()) {
            try {
                return smtp_send($to, $subject, $message, $headers);
            } catch (Throwable $e) {
                error_log('smtp: ' . $e->getMessage());
                return false;
            }
        }
        if (is_string($headers)) { // the school's name in From may have letters like Ọ too
            $headers = preg_replace_callback('/^(From|Reply-To): *"?([^<"\r\n]*[^\x20-\x7E\r\n][^<"\r\n]*)"? *(?=<)/mi',
                fn($m) => $m[1] . ': ' . smtp_encode_header(trim($m[2])) . ' ', $headers) ?? $headers;
        }
        try {
            return (bool) @mail($to, smtp_encode_header(trim(preg_replace('/[\r\n]+/', ' ', $subject))), $message, $headers);
        } catch (Throwable $e) {
            error_log('mail failed: ' . $e->getMessage());
            return false;
        }
    }
}
