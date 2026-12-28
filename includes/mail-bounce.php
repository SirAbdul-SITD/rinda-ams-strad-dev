<?php
/**
 * Email bounces: reads the school mailbox (where "undeliverable" notices come back) over IMAP and
 * marks those emails failed in the message's delivery report (Messages > Sent messages).
 *
 * Off until BOUNCE_IMAP_HOST is set in .env:
 *   BOUNCE_IMAP_HOST=mail.yourdomain.com
 *   BOUNCE_IMAP_PORT=993              # optional (993 for ssl, 143 for tls / none)
 *   BOUNCE_IMAP_SECURE=ssl            # ssl | tls | none
 *   BOUNCE_IMAP_USER=...              # optional; defaults to SMTP_USERNAME
 *   BOUNCE_IMAP_PASSWORD=...          # optional; defaults to SMTP_PASSWORD
 *
 * Runs from cron/send-scheduled-messages.php and from Settings > SMS & WhatsApp ("Check now").
 * Only bounce notices are touched (marked as read); every other email stays as it was.
 * Plain sockets, so it works without PHP's imap extension.
 */

require_once __DIR__ . '/messages.php';

if (!function_exists('bounce_check')) {
    function bounce_config(): array
    {
        $e = $GLOBALS['_ENV_CONFIG'] ?? (function_exists('load_env') ? load_env(__DIR__ . '/../.env') : []);
        $secure = strtolower(trim((string) ($e['BOUNCE_IMAP_SECURE'] ?? ''))) ?: 'ssl';
        $secure = in_array($secure, ['ssl', 'tls', 'none'], true) ? $secure : 'ssl';
        $port = (int) ($e['BOUNCE_IMAP_PORT'] ?? 0) ?: ($secure === 'ssl' ? 993 : 143);
        return [
            'host' => trim((string) ($e['BOUNCE_IMAP_HOST'] ?? '')),
            'port' => $port,
            'secure' => $secure,
            'user' => (string) (($e['BOUNCE_IMAP_USER'] ?? '') !== '' ? $e['BOUNCE_IMAP_USER'] : ($e['SMTP_USERNAME'] ?? '')),
            'pass' => (string) (($e['BOUNCE_IMAP_PASSWORD'] ?? '') !== '' ? $e['BOUNCE_IMAP_PASSWORD'] : ($e['SMTP_PASSWORD'] ?? '')),
            'verify' => ($e['SMTP_VERIFY_CERT'] ?? '1') !== '0',
        ];
    }

    function bounce_configured(): bool
    {
        $c = bounce_config();
        return $c['host'] !== '' && $c['user'] !== '' && $c['pass'] !== '';
    }

    /**
     * Read a bounce notice: ['address' => failed recipient, 'log_id' => int (0 if unknown), 'reason' => string]
     * for a permanent failure, or null when it is not one (including "delayed" notices).
     */
    function bounce_parse(string $raw): ?array
    {
        $head = substr($raw, 0, (int) (strpos($raw, "\r\n\r\n") ?: strpos($raw, "\n\n") ?: 4000));
        $isReport = (bool) preg_match('/^Content-Type:\s*multipart\/report[^\n]*(\n[ \t][^\n]*)*report-type="?delivery-status/mi', $head)
            || (bool) preg_match('/report-type="?delivery-status/i', $head);
        $fromDaemon = (bool) preg_match('/^From:.*\b(mailer-daemon|postmaster|mail delivery)/mi', $head);
        $subjBounce = (bool) preg_match('/^Subject:.*\b(undeliver|delivery status notification \(failure\)|failure notice|returned mail|delivery failure|mail delivery failed)/mi', $head);
        if (!$isReport && !($fromDaemon && $subjBounce)) {
            return null;
        }
        $status = preg_match('/^Status:\s*([245])\.\d{1,3}\.\d{1,3}/mi', $raw, $m) ? $m[1] : '';
        if ($status === '4' || $status === '2') {
            return null; // delayed or delivered notice, not a bounce
        }
        if ($status === '' && !$subjBounce) {
            return null;
        }
        $addr = '';
        foreach (['Final-Recipient', 'Original-Recipient', 'X-Failed-Recipients'] as $hdr) {
            if (preg_match('/^' . $hdr . ':\s*(?:rfc822;\s*)?<?([^\s<>;]+@[^\s<>;]+)>?/mi', $raw, $m)) {
                $addr = $m[1];
                break;
            }
        }
        if ($addr === '' && preg_match('/^To:\s*.*?<?([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})>?\s*$/mi', substr($raw, strlen($head)), $m)) {
            $addr = $m[1]; // the returned message's own To:
        }
        if ($addr === '' || !filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $logId = preg_match('/^X-Rinda-Log:\s*(\d+)/mi', $raw, $m) ? (int) $m[1] : 0;
        $reason = '';
        if (preg_match('/^Diagnostic-Code:\s*(?:smtp;\s*)?(.+(?:\r?\n[ \t].+)*)/mi', $raw, $m)) {
            $reason = trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        return ['address' => strtolower($addr), 'log_id' => $logId, 'reason' => mb_substr($reason ?: 'The receiving mail server rejected it.', 0, 200)];
    }

    /** Mark the email delivery failed. Returns true when a delivery row was changed. */
    function bounce_record(PDO $pdo, array $b): bool
    {
        msg_ensure($pdo);
        if ($b['log_id']) {
            $st = $pdo->prepare("SELECT id, log_id FROM message_deliveries WHERE channel = 'email' AND log_id = ? AND LOWER(address) = ? AND status = 'sent' LIMIT 1");
            $st->execute([$b['log_id'], $b['address']]);
        } else {
            // No log id in the notice: the latest email to that address in the last two weeks
            $st = $pdo->prepare("SELECT id, log_id FROM message_deliveries WHERE channel = 'email' AND LOWER(address) = ? AND status = 'sent'
                                 AND created_at > NOW() - INTERVAL 14 DAY ORDER BY id DESC LIMIT 1");
            $st->execute([$b['address']]);
        }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        $pdo->prepare("UPDATE message_deliveries SET status = 'failed', error = ?, updated_at = NOW() WHERE id = ?")
            ->execute([mb_substr('Bounced: ' . $b['reason'], 0, 255), $row['id']]);
        $pdo->prepare('UPDATE message_log SET emailed = GREATEST(emailed - 1, 0), email_failed = email_failed + 1 WHERE id = ?')->execute([$row['log_id']]);
        return true;
    }

    /**
     * Look through unread mail of the last 14 days for bounce notices.
     * Returns ['ok' => bool, 'checked' => n, 'bounced' => n (delivery rows marked failed), 'error' => string].
     */
    function bounce_check(PDO $pdo, int $max = 200): array
    {
        $out = ['ok' => false, 'checked' => 0, 'bounced' => 0, 'error' => ''];
        if (!bounce_configured()) {
            $out['error'] = 'Bounce checking is not set up (BOUNCE_IMAP_HOST in .env).';
            return $out;
        }
        $c = bounce_config();
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $c['verify'], 'verify_peer_name' => $c['verify'], 'allow_self_signed' => !$c['verify'], 'peer_name' => $c['host']]]);
        $fp = @stream_socket_client(($c['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'], $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $out['error'] = "Could not connect to {$c['host']} on port {$c['port']} ($errstr).";
            return $out;
        }
        stream_set_timeout($fp, 30);
        $n = 0;
        // Send a command; return [ok, untagged lines + literals as one string]
        $cmd = function (string $line) use ($fp, &$n): array {
            $tag = 'R' . (++$n);
            fwrite($fp, "$tag $line\r\n");
            $data = '';
            while (($l = fgets($fp, 8192)) !== false) {
                if (preg_match('/\{(\d+)\}\r\n$/', $l, $m)) {
                    $data .= $l;
                    $left = (int) $m[1];
                    while ($left > 0 && !feof($fp)) {
                        $chunk = fread($fp, min(65536, $left));
                        if ($chunk === false || $chunk === '') {
                            break;
                        }
                        $data .= $chunk;
                        $left -= strlen($chunk);
                    }
                    continue;
                }
                if (str_starts_with($l, "$tag ")) {
                    return [(bool) preg_match('/^' . $tag . ' OK/i', $l), $data, trim($l)];
                }
                $data .= $l;
            }
            return [false, $data, 'no reply from the server'];
        };
        $quote = fn(string $s) => '"' . addcslashes($s, "\"\\") . '"';
        try {
            fgets($fp, 8192); // greeting
            if ($c['secure'] === 'tls') {
                [$ok] = $cmd('STARTTLS');
                if (!$ok || !stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    $out['error'] = 'The mail server would not start TLS.';
                    return $out;
                }
            }
            [$ok, , $st] = $cmd('LOGIN ' . $quote($c['user']) . ' ' . $quote($c['pass']));
            if (!$ok) {
                $out['error'] = 'The mail server did not accept the login (' . preg_replace('/^R\d+ /', '', $st) . ').';
                return $out;
            }
            [$ok] = $cmd('SELECT INBOX');
            if (!$ok) {
                $out['error'] = 'Could not open the inbox.';
                return $out;
            }
            [$ok, $data] = $cmd('UID SEARCH UNSEEN SINCE ' . date('j-M-Y', time() - 14 * 86400));
            $uids = $ok && preg_match('/^\* SEARCH([\d ]*)/mi', $data, $m) ? array_slice(array_filter(explode(' ', trim($m[1]))), -$max) : [];
            foreach ($uids as $uid) {
                $uid = (int) $uid;
                [$ok, $raw] = $cmd("UID FETCH $uid (BODY.PEEK[]<0.300000>)");
                if (!$ok) {
                    continue;
                }
                $out['checked']++;
                $b = bounce_parse($raw);
                if ($b === null) {
                    continue; // not a bounce: leave it unread
                }
                if (bounce_record($pdo, $b)) {
                    $out['bounced']++;
                }
                $cmd("UID STORE $uid +FLAGS.SILENT (\\Seen)");
            }
            $cmd('LOGOUT');
            $out['ok'] = true;
        } catch (Throwable $e) {
            error_log('bounce_check: ' . $e->getMessage());
            $out['error'] = 'Error while reading the mailbox.';
        } finally {
            fclose($fp);
        }
        return $out;
    }
}
