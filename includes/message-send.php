<?php
/**
 * One place that sends a school message, used by Messages > compose (now or
 * scheduled), "Message a class" in the staff and admin portals, and "Resend
 * to failed" on Sent messages.
 *
 *   $r = msg_dispatch($pdo, [
 *       'audience' => 'parents',            // parents | teachers | staff | students
 *       'ids' => null,                      // null = everyone active; or a list of ids
 *       'people' => null,                   // or the recipients themselves (id, name, email, phone)
 *       'subject' => '...', 'body' => '...',
 *       'channels' => ['email', 'sms', 'whatsapp'],
 *       'sms_style' => 'short',             // short | full
 *       'attachments' => [],                // rows from msg_attachments_store()
 *       'force' => false,                   // send SMS even if the balance looks too low
 *       'no_inbox' => false,                // resends: don't copy into the portal inbox again
 *       'resend_of' => 0,
 *   ], ['type' => 'super-admin', 'id' => 1, 'name' => '...'], $SCH);
 *   // ['ok' => bool, 'message' => string, 'log_id' => int, 'code' => '' | 'low_balance']
 *
 * Parents always get the message in the parent portal; each parent's
 * Message settings (email / SMS / WhatsApp on or off) are respected.
 */

require_once __DIR__ . '/messages.php';
require_once __DIR__ . '/channels.php';
require_once __DIR__ . '/../super-admin/messages/messaging.php';

if (!function_exists('msg_dispatch')) {
    define('MSG_ATTACH_TYPES', [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
    define('MSG_ATTACH_MAX', 5 * 1024 * 1024);   // per file
    define('MSG_ATTACH_COUNT', 3);

    function msg_attach_dir(): string
    {
        $dir = __DIR__ . '/../uploads/messages';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "# Files are only given out through the portals' download pages.\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        return $dir;
    }

    /**
     * Save uploaded files ($_FILES['attachments']). Returns [rows, error]; each row
     * ['file_path', 'file_name', 'mime', 'size'] (file_path relative to uploads/messages).
     */
    function msg_attachments_store(array $files): array
    {
        $rows = [];
        $names = (array) ($files['name'] ?? []);
        $count = count(array_filter($names, fn($n) => (string) $n !== ''));
        if ($count > MSG_ATTACH_COUNT) {
            return [[], 'Attach at most ' . MSG_ATTACH_COUNT . ' files.'];
        }
        foreach ($names as $i => $name) {
            $name = (string) $name;
            if ($name === '') {
                continue;
            }
            $err = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            $tmp = (string) ($files['tmp_name'][$i] ?? '');
            $size = (int) ($files['size'][$i] ?? 0);
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                return [[], "\"$name\" could not be uploaded" . ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE ? ' (too big)' : '') . '.'];
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!isset(MSG_ATTACH_TYPES[$ext])) {
                return [[], "\"$name\": only PDF, Word, Excel, JPG and PNG files can be attached."];
            }
            if ($size > MSG_ATTACH_MAX) {
                return [[], "\"$name\" is larger than 5 MB."];
            }
            $sub = date('Y/m');
            $dir = msg_attach_dir() . '/' . $sub;
            if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                return [[], 'The attachment folder could not be created.'];
            }
            $stored = bin2hex(random_bytes(12)) . '.' . $ext;
            if (!move_uploaded_file($tmp, $dir . '/' . $stored)) {
                return [[], "\"$name\" could not be saved."];
            }
            $clean = preg_replace('/[^\w.\- ()]+/u', '_', basename($name));
            $rows[] = ['file_path' => $sub . '/' . $stored, 'file_name' => mb_substr($clean, 0, 200), 'mime' => MSG_ATTACH_TYPES[$ext], 'size' => $size];
        }
        return [$rows, ''];
    }

    function msg_attachment_abs(array $a): string
    {
        return msg_attach_dir() . '/' . ltrim(str_replace('..', '', (string) $a['file_path']), '/');
    }

    function msg_attachments_for(PDO $pdo, int $logId): array
    {
        msg_ensure($pdo);
        $st = $pdo->prepare('SELECT id, file_name, mime, size FROM message_files WHERE log_id = ? ORDER BY id');
        $st->execute([$logId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Send an attachment to the browser (the caller has checked access). */
    function msg_attachment_stream(PDO $pdo, int $id, callable $allowed): void
    {
        msg_ensure($pdo);
        $st = $pdo->prepare('SELECT * FROM message_files WHERE id = ?');
        $st->execute([$id]);
        $a = $st->fetch(PDO::FETCH_ASSOC);
        $path = $a ? msg_attachment_abs($a) : '';
        if (!$a || !$allowed($a) || !is_file($path)) {
            http_response_code(404);
            exit('File not found.');
        }
        $inline = in_array($a['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
        header('Content-Type: ' . $a['mime']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($a['file_name']));
        readfile($path);
        exit;
    }

    /** HTML list of attachment links for a portal page. */
    function msg_attachments_html(array $atts, string $hrefPrefix): string
    {
        if (!$atts) {
            return '';
        }
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $out = '<div class="mt-3"><strong class="small d-block mb-1">Attachments</strong>';
        foreach ($atts as $a) {
            $out .= '<a class="btn btn-sm btn-outline-secondary mr-2 mb-2" href="' . $e($hrefPrefix . (int) $a['id']) . '" target="_blank" rel="noopener">'
                . '<span class="fe fe-paperclip mr-1"></span>' . $e($a['file_name']) . ' <span class="text-muted">(' . max(1, (int) round($a['size'] / 1024)) . ' KB)</span></a>';
        }
        return $out . '</div>';
    }

    /** Email headers + body: the HTML message, with files attached when there are any. */
    function msg_email_mime(string $html, array $files): array
    {
        if (!$files) {
            return ["MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n", $html];
        }
        $b = 'rinda_' . bin2hex(random_bytes(8));
        $body = "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "\r\n";
        foreach ($files as $f) {
            $path = msg_attachment_abs($f);
            if (!is_file($path)) {
                continue;
            }
            $fn = str_replace(['"', "\r", "\n"], '', (string) $f['file_name']);
            $body .= "--$b\r\nContent-Type: {$f['mime']}; name=\"$fn\"\r\nContent-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename=\"$fn\"\r\n\r\n" . chunk_split(base64_encode((string) file_get_contents($path))) . "\r\n";
        }
        $body .= "--$b--\r\n";
        return ["MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$b\"\r\n", $body];
    }

    /** [parent_id => ['email' => 1, 'sms' => 1, 'whatsapp' => 1]] for those who changed anything. */
    function msg_prefs(PDO $pdo, array $parentIds): array
    {
        $parentIds = array_values(array_filter(array_map('intval', $parentIds)));
        if (!$parentIds) {
            return [];
        }
        msg_ensure($pdo);
        $out = [];
        foreach (array_chunk($parentIds, 500) as $chunk) {
            $st = $pdo->prepare('SELECT parent_id, email, sms, whatsapp FROM parent_message_prefs WHERE parent_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')');
            $st->execute($chunk);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int) $r['parent_id']] = ['email' => (int) $r['email'], 'sms' => (int) $r['sms'], 'whatsapp' => (int) $r['whatsapp']];
            }
        }
        return $out;
    }

    function msg_pref_set(PDO $pdo, int $parentId, array $prefs): void
    {
        msg_ensure($pdo);
        $cur = msg_prefs($pdo, [$parentId])[$parentId] ?? ['email' => 1, 'sms' => 1, 'whatsapp' => 1];
        $new = array_merge($cur, array_map(fn($v) => $v ? 1 : 0, array_intersect_key($prefs, $cur)));
        $pdo->prepare('INSERT INTO parent_message_prefs (parent_id, email, sms, whatsapp, updated_at) VALUES (?, ?, ?, ?, NOW())
                       ON DUPLICATE KEY UPDATE email = VALUES(email), sms = VALUES(sms), whatsapp = VALUES(whatsapp), updated_at = NOW()')
            ->execute([$parentId, $new['email'], $new['sms'], $new['whatsapp']]);
    }

    /** Price of one SMS page in naira, for estimates (SMS_PAGE_PRICE in .env; default BulkSMSNigeria's ₦6.49 + VAT). */
    function sms_page_price(): float
    {
        $p = (float) (chan_env()['SMS_PAGE_PRICE'] ?? 0);
        return $p > 0 ? $p : 6.98;
    }

    /** Where a short SMS tells people to read the full message. */
    function msg_read_at(string $audience, array $SCH): string
    {
        if ($audience === 'parents') {
            $u = rtrim((string) ($SCH['parent_portal_url'] ?? ''), '/');
            return $u !== '' ? preg_replace('#^https?://#', '', $u) : 'the parent portal';
        }
        return in_array($audience, ['teachers', 'staff'], true) ? 'the staff portal' : 'your email';
    }

    function msg_dispatch(PDO $pdo, array $r, array $sender, array $SCH): array
    {
        $fail = fn(string $m, string $code = '') => ['ok' => false, 'message' => $m, 'log_id' => 0, 'code' => $code];
        $audience = (string) ($r['audience'] ?? '');
        $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) ($r['subject'] ?? '')));
        $body = trim((string) ($r['body'] ?? ''));
        $channels = array_values(array_intersect((array) ($r['channels'] ?? []), ['email', 'whatsapp', 'sms']));
        $files = (array) ($r['attachments'] ?? []);
        $noInbox = !empty($r['no_inbox']);
        if (!isset(MESSAGE_AUDIENCES[$audience])) {
            return $fail('Choose who the message is for.');
        }
        if ($subject === '' || $body === '') {
            return $fail('Subject and message are required.');
        }
        if (!$channels && ($audience === 'students' || $noInbox)) {
            return $fail('Choose at least one channel.');
        }
        if (in_array('sms', $channels, true) && !sms_configured()) {
            return $fail('SMS is not set up yet (Settings > SMS & WhatsApp).');
        }
        if (in_array('whatsapp', $channels, true) && !wa_configured()) {
            return $fail('WhatsApp is not set up yet (Settings > SMS & WhatsApp).');
        }
        $smsStyle = (($r['sms_style'] ?? 'short') === 'full' || $audience === 'students') ? 'full' : 'short';
        $subject = mb_substr($subject, 0, 255);
        $body = mb_substr($body, 0, 20000);

        if (isset($r['people']) && is_array($r['people'])) {
            $people = $r['people'];
        } else {
            $ids = $r['ids'] ?? null;
            if ($ids !== null && !$ids) {
                return $fail('Select at least one recipient.');
            }
            try {
                $people = message_recipients($pdo, $audience, $ids === null ? null : (array) $ids);
            } catch (PDOException $e) {
                error_log('msg_dispatch recipients: ' . $e->getMessage());
                return $fail('Could not load the recipients. Please try again.');
            }
        }
        if (!$people) {
            return $fail('No active recipients found.');
        }
        $school = (string) (($SCH['name'] ?? '') ?: 'the school');

        // Each parent's own choice of channels
        $prefs = $audience === 'parents' ? msg_prefs($pdo, array_column($people, 'id')) : [];
        $optedOut = ['email' => 0, 'sms' => 0, 'whatsapp' => 0];
        $byChannel = [];
        foreach (['email', 'sms', 'whatsapp'] as $ch) {
            $byChannel[$ch] = [];
            if (!in_array($ch, $channels, true)) {
                continue;
            }
            foreach ($people as $p) {
                if (isset($prefs[(int) $p['id']]) && !$prefs[(int) $p['id']][$ch]) {
                    $optedOut[$ch]++;
                } else {
                    $byChannel[$ch][] = $p;
                }
            }
        }

        // SMS: make sure the balance covers it (estimate) unless told to go ahead
        $smsText = in_array('sms', $channels, true)
            ? sms_text($smsStyle, $school, $subject, $body, msg_read_at($audience, $SCH)) : '';
        if ($smsText !== '' && empty($r['force'])) {
            $numbers = count(array_filter($byChannel['sms'], fn($p) => chan_phone((string) ($p['phone'] ?? '')) !== ''));
            $estimate = $numbers * sms_pages($smsText) * sms_page_price();
            $err = '';
            $bal = $numbers ? sms_balance($err) : null;
            if ($bal !== null && $bal < $estimate) {
                return $fail(sprintf('The SMS balance is ₦%s but this SMS will cost about ₦%s (%d people × %d page%s). Top up, untick SMS, or send anyway.',
                    number_format($bal, 2), number_format($estimate, 2), $numbers, sms_pages($smsText), sms_pages($smsText) === 1 ? '' : 's'), 'low_balance');
            }
        }

        @set_time_limit(0);
        $logId = msg_log($pdo, $sender, $audience, $subject, $body, $channels, count($people));
        try {
            $pdo->prepare('UPDATE message_log SET sms_style = ?, resend_of = ?, opted_out = ? WHERE id = ?')
                ->execute([in_array('sms', $channels, true) ? $smsStyle : null, ((int) ($r['resend_of'] ?? 0)) ?: null, array_sum($optedOut), $logId]);
            if ($files && $logId) {
                $ins = $pdo->prepare('INSERT INTO message_files (log_id, file_path, file_name, mime, size) VALUES (?, ?, ?, ?, ?)');
                foreach ($files as $f) {
                    $ins->execute([$logId, $f['file_path'], $f['file_name'], $f['mime'], (int) $f['size']]);
                }
            }
        } catch (PDOException $e) {
            error_log('msg_dispatch log: ' . $e->getMessage());
        }

        // Portal inboxes
        $inbox = 0;
        if (!$noInbox && $audience === 'parents') {
            try {
                $inbox = msg_to_parent_inbox($pdo, array_column($people, 'id'), $subject, $body, (string) (($r['inbox_from'] ?? '') ?: $school), $logId);
            } catch (PDOException $e) {
                error_log('msg_dispatch parent_messages: ' . $e->getMessage());
            }
        } elseif (!$noInbox && in_array($audience, ['teachers', 'staff'], true)) {
            try {
                $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent, log_id) VALUES (?, ?, ?, ?, 0, ?)');
                foreach ($people as $p) {
                    $ins->execute([(int) $p['id'], $subject, $body, in_array('email', $channels, true) ? 1 : 0, $logId ?: null]);
                    $inbox++;
                }
            } catch (PDOException $e) {
                error_log('msg_dispatch staff_messages: ' . $e->getMessage());
            }
        }

        // Email
        $emailed = $emailFailed = $noEmail = 0;
        if (in_array('email', $channels, true)) {
            $from = (string) ($SCH['mail_from'] ?? '');
            foreach ($byChannel['email'] as $p) {
                if (empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
                    $noEmail++;
                    continue;
                }
                [$headers, $mailBody] = msg_email_mime(msg_email_html($subject, $body, (string) $p['name'], $school), $files);
                if ($from !== '') {
                    $headers = 'From: ' . $from . "\r\n" . $headers;
                }
                app_mail((string) $p['email'], $subject, $mailBody, $headers) ? $emailed++ : $emailFailed++;
            }
            msg_log_update($pdo, $logId, $emailed, $emailFailed);
        }

        // SMS and WhatsApp
        $chanRes = ['sms' => null, 'whatsapp' => null, 'no_phone' => 0, 'people' => []];
        if (in_array('sms', $channels, true) || in_array('whatsapp', $channels, true)) {
            $opt = ['school' => $school, 'subject' => $subject, 'body' => $body, 'sms_style' => $smsStyle,
                    'read_at' => msg_read_at($audience, $SCH), 'link' => $audience === 'parents' ? (string) ($SCH['parent_portal_url'] ?? '') : ''];
            foreach (['sms', 'whatsapp'] as $ch) {
                if (!in_array($ch, $channels, true)) {
                    continue;
                }
                $one = chan_send($byChannel[$ch], $opt + ['sms' => $ch === 'sms', 'whatsapp' => $ch === 'whatsapp']);
                $chanRes[$ch] = $one[$ch];
                $chanRes['no_phone'] = max($chanRes['no_phone'], $one['no_phone']);
                $chanRes['people'] = array_merge($chanRes['people'], $one['people']);
                msg_deliveries_save($pdo, $logId, ['sms' => $ch === 'sms' ? $one['sms'] : null, 'whatsapp' => $ch === 'whatsapp' ? $one['whatsapp'] : null, 'people' => $one['people']]);
            }
            msg_log_channels($pdo, $logId, $chanRes);
        }

        $parts = [];
        if ($inbox) {
            $parts[] = "delivered to $inbox " . ($audience === 'parents' ? 'parent' : 'staff') . ' portal inbox' . ($inbox === 1 ? '' : 'es');
        }
        if (in_array('email', $channels, true)) {
            $parts[] = "emailed $emailed";
            if ($noEmail) {
                $parts[] = "$noEmail without an email address";
            }
            if ($emailFailed) {
                $parts[] = "$emailFailed email(s) failed";
            }
        }
        $parts = array_merge($parts, msg_channel_summary($chanRes));
        foreach (['email' => 'email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $ch => $label) {
            if ($optedOut[$ch]) {
                $parts[] = $optedOut[$ch] . " turned $label off";
            }
        }
        if ($files) {
            $parts[] = count($files) . ' attachment' . (count($files) === 1 ? '' : 's');
        }
        $ok = $inbox > 0 || $emailed > 0 || ($chanRes['sms']['sent'] ?? 0) > 0 || ($chanRes['whatsapp']['sent'] ?? 0) > 0;
        return ['ok' => $ok, 'message' => ($ok ? 'Message sent: ' : 'Message not sent: ') . implode(', ', $parts) . '.', 'log_id' => $logId, 'code' => ''];
    }

    /* ---------------- Scheduled messages ---------------- */

    /** Save (or update) a message to send later. Returns the schedule id. */
    function msg_schedule_save(PDO $pdo, array $r, array $sender, string $runAt, int $id = 0): int
    {
        msg_ensure($pdo);
        $payload = json_encode(array_intersect_key($r, array_flip(['audience', 'ids', 'subject', 'body', 'channels', 'sms_style', 'force'])));
        if ($id) {
            $pdo->prepare("UPDATE message_schedule SET run_at = ?, audience = ?, subject = ?, payload = ?, updated_at = NOW() WHERE id = ? AND status = 'pending'")
                ->execute([$runAt, $r['audience'], mb_substr((string) $r['subject'], 0, 255), $payload, $id]);
        } else {
            $pdo->prepare('INSERT INTO message_schedule (run_at, audience, subject, payload, sender_type, sender_id, sender_name) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$runAt, $r['audience'], mb_substr((string) $r['subject'], 0, 255), $payload, $sender['type'], $sender['id'] ?? null, mb_substr((string) ($sender['name'] ?? ''), 0, 150)]);
            $id = (int) $pdo->lastInsertId();
        }
        if (!empty($r['attachments'])) {
            $ins = $pdo->prepare('INSERT INTO message_files (schedule_id, file_path, file_name, mime, size) VALUES (?, ?, ?, ?, ?)');
            foreach ($r['attachments'] as $f) {
                $ins->execute([$id, $f['file_path'], $f['file_name'], $f['mime'], (int) $f['size']]);
            }
        }
        return $id;
    }

    /** Send the scheduled messages that are due (at most $limit). Safe to call from several places at once. */
    function msg_run_scheduled(PDO $pdo, array $SCH, int $limit = 5): int
    {
        msg_ensure($pdo);
        $due = $pdo->query("SELECT id FROM message_schedule WHERE status = 'pending' AND run_at <= NOW() ORDER BY run_at LIMIT " . max(1, $limit))->fetchAll(PDO::FETCH_COLUMN);
        $n = 0;
        foreach ($due as $id) {
            $claim = $pdo->prepare("UPDATE message_schedule SET status = 'sending', updated_at = NOW() WHERE id = ? AND status = 'pending'");
            $claim->execute([$id]);
            if ($claim->rowCount() !== 1) {
                continue; // another request took it
            }
            $st = $pdo->prepare('SELECT * FROM message_schedule WHERE id = ?');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            $r = (array) json_decode((string) $row['payload'], true);
            $att = $pdo->prepare('SELECT id, file_path, file_name, mime, size FROM message_files WHERE schedule_id = ?');
            $att->execute([$id]);
            $r['attachments'] = $att->fetchAll(PDO::FETCH_ASSOC);
            $r['force'] = true; // nobody is there to confirm a low-balance warning
            try {
                $res = msg_dispatch($pdo, $r, ['type' => $row['sender_type'], 'id' => $row['sender_id'], 'name' => $row['sender_name']], $SCH);
            } catch (Throwable $e) {
                error_log('msg_run_scheduled: ' . $e->getMessage());
                $res = ['ok' => false, 'message' => 'Error while sending.', 'log_id' => 0];
            }
            if ($res['log_id'] && $r['attachments']) {
                // The log got its own copies of the attachment rows; drop the schedule's.
                $pdo->prepare('DELETE FROM message_files WHERE schedule_id = ? AND log_id IS NULL')->execute([$id]);
            }
            $pdo->prepare('UPDATE message_schedule SET status = ?, log_id = ?, result = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$res['ok'] ? 'sent' : 'failed', $res['log_id'] ?: null, mb_substr($res['message'], 0, 500), $id]);
            $n++;
        }
        return $n;
    }

    /** Run due scheduled messages after the page has been sent to the browser (no cron needed). */
    function msg_schedule_tick(PDO $pdo, array $SCH): void
    {
        try {
            msg_ensure($pdo);
            if (!$pdo->query("SELECT 1 FROM message_schedule WHERE status = 'pending' AND run_at <= NOW() LIMIT 1")->fetchColumn()) {
                return;
            }
        } catch (PDOException $e) {
            return;
        }
        register_shutdown_function(function () use ($pdo, $SCH) {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            @ignore_user_abort(true);
            try {
                msg_run_scheduled($pdo, $SCH, 3);
            } catch (Throwable $e) {
                error_log('msg_schedule_tick: ' . $e->getMessage());
            }
        });
    }


    /**
     * "Message a class" page (staff and admin portals): parents of every pupil in a class.
     * $staffId: the teacher (only their own classes) or null for every class (admin).
     * Handles the POST (CSRF, then redirect back) and returns what the page shows.
     */
    function msg_class_page(PDO $pdo, array $sender, ?int $staffId, array $SCH): array
    {
        msg_ensure($pdo);
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrf = $_SESSION['csrf_token'];
        $flash = $_SESSION['mc_flash'] ?? null;
        unset($_SESSION['mc_flash']);
        $classes = msg_classes($pdo, $staffId);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_class'])) {
            $back = function (string $type, string $msg) {
                $_SESSION['mc_flash'] = ['type' => $type, 'message' => $msg];
                header('Location: message-class.php', true, 303);
                exit;
            };
            if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
                $back('danger', 'Your session expired. Please try again.');
            }
            $picked = array_values(array_intersect(array_map('intval', (array) ($_POST['class_ids'] ?? [])), array_map('intval', array_keys($classes))));
            if (!$picked) {
                $back('danger', $staffId !== null ? 'Choose at least one of your classes.' : 'Choose at least one class.');
            }
            $ids = msg_class_parent_ids($pdo, $picked);
            if (!$ids) {
                $back('warning', 'No active parents are linked to pupils in ' . (count($picked) === 1 ? 'that class' : 'those classes') . '.');
            }
            $names = implode(', ', array_map(fn($c) => $classes[$c], $picked));
            $res = msg_dispatch($pdo, [
                'audience' => 'parents', 'ids' => $ids,
                'subject' => (string) ($_POST['subject'] ?? ''), 'body' => (string) ($_POST['message'] ?? ''),
                'channels' => array_keys(array_filter(['email' => !empty($_POST['email']), 'sms' => !empty($_POST['sms']), 'whatsapp' => !empty($_POST['whatsapp'])])),
                'sms_style' => 'full', 'force' => true,
                'inbox_from' => trim((string) ($sender['name'] ?? '')) . ' (' . $names . ')',
            ], $sender, $SCH);
            $back($res['ok'] ? 'success' : 'danger', $names . ': ' . $res['message']);
        }
        $counts = [];
        foreach (array_keys($classes) as $cid) {
            $counts[$cid] = count(msg_class_parent_ids($pdo, [$cid]));
        }
        return ['classes' => $classes, 'counts' => $counts, 'flash' => $flash, 'csrf' => $csrf,
                'sms' => sms_configured(), 'whatsapp' => wa_configured()];
    }

    /** The form for msg_class_page() (Tinydash markup; both portals use the same). */
    function msg_class_form(array $mc, string $backHref): string
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        ob_start(); ?>
        <?php if ($mc['flash']): ?>
          <div class="alert alert-<?= $e($mc['flash']['type']) ?>"><?= $e($mc['flash']['message']) ?></div>
        <?php endif; ?>
        <?php if (!$mc['classes']): ?>
          <div class="alert alert-warning">You have no classes yet. A class appears here once you are its class teacher or teach one of its subjects.</div>
          <a href="<?= $e($backHref) ?>" class="btn btn-outline-secondary">Back</a>
        <?php else: ?>
        <div class="card shadow">
          <div class="card-body">
            <form action="message-class.php" method="post">
              <input type="hidden" name="csrf_token" value="<?= $e($mc['csrf']) ?>">
              <input type="hidden" name="send_class" value="1">
              <div class="form-group">
                <label>Class</label>
                <?php foreach ($mc['classes'] as $cid => $name): ?>
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="cls<?= (int) $cid ?>" name="class_ids[]" value="<?= (int) $cid ?>"<?= count($mc['classes']) === 1 ? ' checked' : '' ?>>
                    <label class="custom-control-label" for="cls<?= (int) $cid ?>"><?= $e($name) ?> <span class="text-muted small">(<?= (int) $mc['counts'][$cid] ?> parent<?= $mc['counts'][$cid] === 1 ? '' : 's' ?>)</span></label>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="form-group">
                <label for="mcSubject">Subject</label>
                <input type="text" class="form-control" id="mcSubject" name="subject" maxlength="255" required>
              </div>
              <div class="form-group">
                <label for="mcMessage">Message</label>
                <textarea class="form-control" id="mcMessage" name="message" rows="6" maxlength="10000" required></textarea>
              </div>
              <div class="form-group">
                <label>Delivery</label>
                <p class="small text-muted mb-1">Always saved in each parent's portal under Messages. Parents reply through Help &amp; Support.</p>
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" id="mcEmail" name="email" value="1" class="custom-control-input" checked>
                  <label class="custom-control-label" for="mcEmail">Also email it</label>
                </div>
                <?php foreach (['sms' => 'Also send it by SMS', 'whatsapp' => 'Also send it on WhatsApp'] as $ck => $cl): ?>
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" id="mc_<?= $ck ?>" name="<?= $ck ?>" value="1" class="custom-control-input"<?= $mc[$ck] ? '' : ' disabled' ?>>
                    <label class="custom-control-label" for="mc_<?= $ck ?>"><?= $cl ?><?= $mc[$ck] ? '' : ' (not set up yet)' ?></label>
                  </div>
                <?php endforeach; ?>
                <small class="text-muted d-block mt-1">Parents who turned a channel off in their portal are skipped for that channel.</small>
              </div>
              <button type="submit" class="btn btn-primary" onclick="return this.form.querySelector('input[name=&quot;class_ids[]&quot;]:checked') ? true : (alert('Choose a class.'), false);">Send to parents</button>
              <a href="<?= $e($backHref) ?>" class="btn btn-link">Cancel</a>
            </form>
          </div>
        </div>
        <?php endif;
        return (string) ob_get_clean();
    }

    /* ---------------- WhatsApp replies ---------------- */

    /** Parent id for a phone number (any format), or 0. */
    function msg_parent_by_phone(PDO $pdo, string $phone): int
    {
        $phone = chan_phone($phone);
        if ($phone === '') {
            return 0;
        }
        $tail = substr($phone, -10);
        $st = $pdo->prepare("SELECT id, phoneNumber FROM parents WHERE status = 1 AND phoneNumber LIKE ? ORDER BY id");
        $st->execute(['%' . substr($tail, -7)]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (chan_phone((string) $r['phoneNumber']) === $phone) {
                return (int) $r['id'];
            }
        }
        return 0;
    }

    /**
     * A message a parent sent to the school's WhatsApp number (webhook value.messages[]).
     * Saved once (by its WhatsApp id). STOP / START turn the parent's WhatsApp messages off / on.
     * A known parent's message goes into their WhatsApp support ticket (a new one after 7 quiet days);
     * unknown numbers are listed under Messages > WhatsApp replies.
     */
    function msg_wa_inbound(PDO $pdo, array $SCH, array $m, array $contacts): void
    {
        require_once __DIR__ . '/support-tickets.php';
        msg_ensure($pdo);
        $wamid = (string) ($m['id'] ?? '');
        $from = preg_replace('/\D+/', '', (string) ($m['from'] ?? ''));
        if ($wamid === '' || $from === '') {
            return;
        }
        $type = (string) ($m['type'] ?? 'text');
        $text = match ($type) {
            'text' => (string) ($m['text']['body'] ?? ''),
            'button' => (string) ($m['button']['text'] ?? ''),
            'interactive' => (string) ($m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? ''),
            'image', 'video', 'document', 'audio', 'sticker' => '[' . $type . (isset($m[$type]['filename']) ? ': ' . $m[$type]['filename'] : '') . ' sent on WhatsApp; open WhatsApp to see it]'
                . (($m[$type]['caption'] ?? '') !== '' ? "\n" . $m[$type]['caption'] : ''),
            'location' => '[location] ' . trim(($m['location']['name'] ?? '') . ' ' . ($m['location']['address'] ?? '')),
            default => '[' . $type . ' message]',
        };
        $text = ticket_clean($text, 5000, true);
        $profile = '';
        foreach ($contacts as $c) {
            if (preg_replace('/\D+/', '', (string) ($c['wa_id'] ?? '')) === $from) {
                $profile = mb_substr((string) ($c['profile']['name'] ?? ''), 0, 150);
            }
        }
        $parentId = msg_parent_by_phone($pdo, '+' . $from);
        $at = isset($m['timestamp']) && ctype_digit((string) $m['timestamp']) ? date('Y-m-d H:i:s', (int) $m['timestamp']) : date('Y-m-d H:i:s');
        try {
            $pdo->prepare('INSERT INTO message_inbound (channel, provider_id, phone, profile_name, parent_id, msg_type, body, received_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute(['whatsapp', $wamid, $from, $profile ?: null, $parentId ?: null, mb_substr($type, 0, 20), $text, $at]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] ?? 0) {
                if ((int) $e->errorInfo[1] === 1062) {
                    return; // already have it (Meta retries)
                }
            }
            throw $e;
        }
        $inId = (int) $pdo->lastInsertId();

        $word = strtoupper(trim(preg_replace('/[^A-Za-z ]+/', '', $text)));
        if ($parentId && in_array($word, ['STOP', 'UNSUBSCRIBE', 'STOP ALL', 'OPT OUT'], true)) {
            msg_pref_set($pdo, $parentId, ['whatsapp' => 0]);
            wa_send_text($from, 'You will no longer get school messages from ' . ($SCH['name'] ?? 'the school') . ' on WhatsApp. They stay in the parent portal. Reply START to turn them back on.');
            return;
        }
        if ($parentId && in_array($word, ['START', 'SUBSCRIBE', 'UNSTOP'], true)) {
            msg_pref_set($pdo, $parentId, ['whatsapp' => 1]);
            wa_send_text($from, 'WhatsApp messages from ' . ($SCH['name'] ?? 'the school') . ' are on again.');
            return;
        }
        if (!$parentId) {
            ticket_mail($SCH, $SCH['notify_list'] ?? [], 'WhatsApp message from an unknown number',
                "Someone whose number is not on a parent's record wrote to the school on WhatsApp.\n\n"
                . 'From: +' . $from . ($profile !== '' ? " ($profile)" : '') . "\n\n" . $text . "\n\nSee it in Rinda: Messages > WhatsApp replies.\n");
            return;
        }
        tickets_ensure_tables($pdo);
        $st = $pdo->prepare("SELECT id FROM support_tickets WHERE requester_type = 'parent' AND requester_id = ? AND category = 'whatsapp'
                             AND updated_at > NOW() - INTERVAL 7 DAY ORDER BY id DESC LIMIT 1");
        $st->execute([$parentId]);
        $tid = (int) $st->fetchColumn();
        $nm = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) FROM parents WHERE id = ?");
        $nm->execute([$parentId]);
        $name = (string) $nm->fetchColumn();
        $pdo->beginTransaction();
        if (!$tid) {
            $pdo->prepare("INSERT INTO support_tickets (requester_type, requester_id, subject, category, priority) VALUES ('parent', ?, ?, 'whatsapp', 'normal')")
                ->execute([$parentId, mb_substr('WhatsApp: ' . preg_replace('/\s+/', ' ', $text), 0, 160)]);
            $tid = (int) $pdo->lastInsertId();
            $new = true;
        } else {
            $pdo->prepare("UPDATE support_tickets SET last_reply_by = 'requester', status = IF(status IN ('resolved','closed'), 'open', status), updated_at = NOW() WHERE id = ?")
                ->execute([$tid]);
            $new = false;
        }
        $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'parent', ?, ?, ?)")
            ->execute([$tid, $parentId, mb_substr($name . ' (WhatsApp)', 0, 160), $text]);
        $pdo->prepare('UPDATE message_inbound SET ticket_id = ? WHERE id = ?')->execute([$tid, $inId]);
        $pdo->commit();
        $ref = ticket_ref($tid);
        ticket_mail($SCH, $SCH['notify_list'] ?? [], "[$ref] " . ($new ? 'New WhatsApp message' : 'WhatsApp reply') . " from $name",
            "$name wrote to the school on WhatsApp (+$from).\n\n$text\n\nAnswer it in Rinda: Messages > Support Tickets ($ref). Your answer goes back on WhatsApp if it is within 24 hours of their message.\n");
    }

    /** When the parent last wrote on WhatsApp for this ticket: ['phone' => digits, 'at' => timestamp] or null. */
    function msg_ticket_wa_last(PDO $pdo, int $ticketId): ?array
    {
        try {
            msg_ensure($pdo);
            $st = $pdo->prepare("SELECT phone, received_at FROM message_inbound WHERE ticket_id = ? AND channel = 'whatsapp' ORDER BY received_at DESC LIMIT 1");
            $st->execute([$ticketId]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
        return $r ? ['phone' => (string) $r['phone'], 'at' => strtotime((string) $r['received_at'])] : null;
    }

    /* ---------------- Class lists ---------------- */

    /** Active parents of pupils in these classes: [parent ids]. */
    function msg_class_parent_ids(PDO $pdo, array $classIds): array
    {
        $classIds = array_values(array_filter(array_map('intval', $classIds)));
        if (!$classIds) {
            return [];
        }
        $st = $pdo->prepare('SELECT DISTINCT ps.parent_id FROM parent_student ps JOIN students st ON st.id = ps.student_id
                             JOIN parents p ON p.id = ps.parent_id
                             WHERE ps.status = 1 AND st.status = 1 AND p.status = 1 AND st.class_id IN (' . implode(',', array_fill(0, count($classIds), '?')) . ')');
        $st->execute($classIds);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Classes a teacher teaches (class teacher or subject teacher), or every class when $staffId is null: [id => name]. */
    function msg_classes(PDO $pdo, ?int $staffId): array
    {
        if ($staffId === null) {
            $rows = $pdo->query('SELECT id, class FROM classes ORDER BY class')->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $st = $pdo->prepare('SELECT c.id, c.class FROM classes c WHERE c.id IN (SELECT class_id FROM assigned_classes WHERE teacher_id = ?)
                OR c.id IN (SELECT CAST(s.class_id AS UNSIGNED) FROM subjects s WHERE s.status = 1
                    AND (s.assigned = ? OR EXISTS (SELECT 1 FROM assigned_subjects a WHERE a.subject_id = s.id AND a.teacher_id = ?)))
                ORDER BY c.class');
            $st->execute([$staffId, $staffId, $staffId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return array_column($rows, 'class', 'id');
    }
}
