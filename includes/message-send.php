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
 *       'on_log' => null,                   // function (message_log id, how many people), called before it goes out
 *       'class_ids' / 'child_classes' / 'child_ids' => which children are named (message-children.php)
 *   ], ['type' => 'super-admin', 'id' => 1, 'name' => '...'], $SCH);
 *   // ['ok' => bool, 'message' => string, 'log_id' => int, 'code' => '' | 'low_balance']
 *
 * Parents always get the message in the parent portal; each parent's
 * Message settings (email / SMS / WhatsApp on or off) are respected.
 */

require_once __DIR__ . '/messages.php';
require_once __DIR__ . '/message-children.php';
require_once __DIR__ . '/push.php';
require_once __DIR__ . '/channels.php';
require_once __DIR__ . '/upload-limit.php';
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

    /**
     * A message as a designed email (Settings > Email design): greeting, the
     * text, and a button to the portal where the reply / inbox lives.
     * Returns [headers, body] like msg_email_mime().
     */
    function msg_email_designed(array $SCH, string $audience, string $subject, string $body, string $name, array $files = []): array
    {
        [$parts, $list] = msg_email_parts($SCH, $audience, $subject, $body, $name, $files);
        return email_build($parts, $list);
    }

    /** What that email is made of: [parts, files] for email_build(). */
    function msg_email_parts(array $SCH, string $audience, string $subject, string $body, string $name, array $files): array
    {
        require_once __DIR__ . '/email-layout.php';
        $parts = ['title' => $subject, 'greeting' => $name !== '' ? 'Dear ' . $name . ',' : '', 'text' => $body];
        $site = rtrim((string) ($SCH['site_url'] ?? ''), '/');
        if ($audience === 'parents' && !empty($SCH['parent_portal_url'])) {
            $parts['button'] = ['label' => 'Open the parent portal', 'url' => (string) $SCH['parent_portal_url']];
            $parts['note'] = 'You can read this message again, and reply, in the parent portal.';
        } elseif ($audience === 'staff' && $site !== '') {
            $parts['button'] = ['label' => 'Open the staff portal', 'url' => $site . '/staffs/'];
        }
        $list = [];
        foreach ($files as $f) {
            $list[] = ['path' => msg_attachment_abs($f), 'name' => (string) $f['file_name'], 'mime' => (string) $f['mime']];
        }
        return [$parts, $list];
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

    /** Personal fields a message can use, by audience: [field => label]. */
    function msg_fields(string $audience): array
    {
        $f = ['name' => 'Full name', 'first_name' => 'First name'];
        if ($audience === 'parents') {
            $f += ['child' => "Child's name", 'class' => "Child's class"];
        } elseif ($audience === 'students') {
            $f += ['class' => 'Class'];
        }
        return $f + ['school' => 'School name'];
    }

    function msg_has_fields(string $text): bool
    {
        return (bool) preg_match('/\{(name|first_name|child|class|school)\}/', $text);
    }

    /** Words in braces that cannot be filled in for this audience, as typed: ['{klass}']. */
    function msg_unknown_fields(string $text, string $audience): array
    {
        preg_match_all('/\{\s*[A-Za-z][^{}\n]{0,40}\}/u', $text, $m);
        $known = array_map(fn($f) => '{' . $f . '}', array_keys(msg_fields($audience)));
        return array_values(array_diff(array_unique($m[0]), $known));
    }

    /** What to tell the person who typed them, or '' when every word in braces is known. */
    function msg_unknown_error(string $text, string $audience, string $buttons = 'Use the buttons under the message, or take the word out.'): string
    {
        $bad = msg_unknown_fields($text, $audience);
        return $bad ? 'Rinda does not know ' . implode(', ', $bad) . ', so it cannot be filled in. ' . $buttons . ' Nothing was sent.' : '';
    }

    /**
     * Is this ready-made text about one child (or one person), so that sending it to everybody would be wrong?
     * Those start with nobody chosen in Messages > compose. Ready-made texts for students are nearly all about one.
     */
    function msg_about_one(string $audience, string $text): bool
    {
        return $audience === 'students' || (bool) preg_match('/\{(child|class)\}|\[(student|child|pupil|name|him|her|he|she|his)\b/i', $text);
    }

    /** Add first_name / child / class to each person (for {fields}). $about: which children are meant, see message-children.php. */
    function msg_people_fields(PDO $pdo, string $audience, array $people, ?array $about = null): array
    {
        $ids = array_values(array_filter(array_map(fn($p) => (int) ($p['id'] ?? 0), $people)));
        $extra = [];
        try {
            if ($ids && $audience === 'parents') {
                foreach (array_chunk($ids, 500) as $chunk) {
                    $st = $pdo->prepare('SELECT DISTINCT ps.parent_id, st.id, st.firstName, st.lastName, st.class_id, c.class FROM parent_student ps JOIN students st ON st.id = ps.student_id
                        LEFT JOIN classes c ON c.id = st.class_id WHERE ps.status = 1 AND st.status = 1 AND ps.parent_id IN ('
                        . implode(',', array_fill(0, count($chunk), '?')) . ') ORDER BY st.firstName, st.lastName, st.id');
                    $st->execute($chunk);
                    $of = [];
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        if (msg_about_child($about, $r)) {
                            $of[(int) $r['parent_id']][] = $r;
                        }
                    }
                    foreach ($of as $pid => $children) {
                        $extra[$pid] = ['child' => msg_child_names($children), 'class' => array_map('strval', array_column($children, 'class'))];
                    }
                }
            } elseif ($ids && $audience === 'students') {
                foreach (array_chunk($ids, 500) as $chunk) {
                    $st = $pdo->prepare('SELECT st.id, c.class FROM students st LEFT JOIN classes c ON c.id = st.class_id WHERE st.id IN ('
                        . implode(',', array_fill(0, count($chunk), '?')) . ')');
                    $st->execute($chunk);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $extra[(int) $r['id']]['class'][] = (string) $r['class'];
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('msg_people_fields: ' . $e->getMessage());
        }
        $join = function (array $list): string {
            $list = array_values(array_unique(array_filter($list, fn($x) => $x !== '')));
            return count($list) > 1 ? implode(', ', array_slice($list, 0, -1)) . ' and ' . end($list) : (string) ($list[0] ?? '');
        };
        foreach ($people as &$p) {
            $x = $extra[(int) ($p['id'] ?? 0)] ?? [];
            $p['first_name'] = trim((string) strtok(trim((string) ($p['name'] ?? '')), ' '));
            $p['child'] = $join($x['child'] ?? []) ?: 'your child';
            $p['class'] = $join($x['class'] ?? []) ?: ($about && !$x ? 'their class' : ''); // the child meant has left that class since
        }
        unset($p);
        return $people;
    }

    /** Fill {name}, {first_name}, {child}, {class}, {school} for one person. */
    function msg_merge(string $text, array $p, string $school): string
    {
        return strtr($text, [
            '{name}' => trim((string) ($p['name'] ?? '')) ?: 'Sir/Madam',
            '{first_name}' => (string) (($p['first_name'] ?? '') ?: (($p['name'] ?? '') ?: 'Sir/Madam')),
            '{child}' => (string) (($p['child'] ?? '') ?: 'your child'),
            '{class}' => (string) ($p['class'] ?? ''),
            '{school}' => $school,
        ]);
    }

    /**
     * Tells students, parents and staff about a school event or a notice (bell and phone).
     * $to: which of 'students', 'parents', 'staffs'. Staff have no page with every event (the dashboard card
     * has only the next few), so their link opens the line itself in full.
     */
    function msg_tell_school(PDO $pdo, string $kind, array $to, string $title, $body, string $ref): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            require_once __DIR__ . '/student-portal.php';
            if (in_array('students', $to, true) && sp_ready($pdo)) {
                $ids = [];
                foreach (sp_classes($pdo) as $class) {
                    array_push($ids, ...sp_class_students($pdo, $class));
                }
                sp_push($pdo, $ids, $title, $body, 'dashboard/events.php', $kind, $ref);
            }
            if (in_array('parents', $to, true)) {
                notice($pdo, $kind, 'parent', $pdo->query('SELECT DISTINCT p.id FROM parents p JOIN parent_student ps ON ps.parent_id = p.id AND ps.status = 1
                    JOIN students s ON s.id = ps.student_id AND s.status = 1 WHERE COALESCE(p.status, 1) = 1')->fetchAll(PDO::FETCH_COLUMN), $title, $body, 'dashboard/timeline.php', $ref);
            }
            if (in_array('staffs', $to, true)) {
                notice($pdo, $kind, 'staff', $pdo->query('SELECT id FROM staffs WHERE status = 1 AND (privilege = 3 OR admin = 1)')->fetchAll(PDO::FETCH_COLUMN), $title, $body,
                    ['staffs' => 'academics/notifications.php?news=' . $ref, 'admin' => 'profile/notifications.php?news=' . $ref], $ref);
            }
        } catch (Throwable $e) {
            error_log('msg_tell_school: ' . $e->getMessage());
        }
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
        $push = $r['push'] ?? null; // [title, text, kind] for the phones, when it is not an ordinary message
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

        if (!empty($r['class_ids']) && $audience === 'parents' && !isset($r['people'])) {
            // Parents of these classes, worked out now (a scheduled class message reaches new parents too)
            $r['ids'] = msg_class_parent_ids($pdo, (array) $r['class_ids']);
            if (!$r['ids']) {
                return $fail('No active parents are linked to pupils in that class.');
            }
        }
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
        $personal = msg_has_fields($subject . ' ' . $body);
        if ($personal) {
            $people = msg_people_fields($pdo, $audience, $people, msg_about($r));
        }
        $words = $personal ? (array) ($r['words'] ?? []) : []; // [person => [subject, text]] already filled in: a message sent again
        $mine = static function (array $p, string $t) use ($personal, $words, $subject, $school): string {
            if (isset($words[(int) $p['id']])) {
                return (string) $words[(int) $p['id']][$t === $subject ? 0 : 1];
            }
            return $personal ? msg_merge($t, $p, $school) : $t;
        };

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
        if (is_callable($r['on_log'] ?? null)) { // the caller keeps which message this is, before anybody can open it
            $r['on_log']($logId, count($people));
        }

        // Portal inboxes
        $inbox = 0;
        if (!$noInbox && $audience === 'parents') {
            try {
                $from = (string) (($r['inbox_from'] ?? '') ?: $school);
                if ($personal) {
                    foreach ($people as $p) {
                        $inbox += msg_to_parent_inbox($pdo, [(int) $p['id']], $mine($p, $subject), $mine($p, $body), $from, $logId, $push ? [$push[0], $push[1], 'dashboard/messages.php', $push[2]] : null);
                    }
                } else {
                    $inbox = msg_to_parent_inbox($pdo, array_column($people, 'id'), $subject, $body, $from, $logId, $push ? [$push[0], $push[1], 'dashboard/messages.php', $push[2]] : null);
                }
            } catch (PDOException $e) {
                error_log('msg_dispatch parent_messages: ' . $e->getMessage());
            }
        } elseif (!$noInbox && in_array($audience, ['teachers', 'staff'], true)) {
            try {
                $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent, log_id) VALUES (?, ?, ?, ?, 0, ?)');
                foreach ($people as $p) {
                    $ins->execute([(int) $p['id'], $mine($p, $subject), $mine($p, $body), in_array('email', $channels, true) ? 1 : 0, $logId ?: null]);
                    $inbox++;
                }
                $ids = array_column($people, 'id');
                $push ? push_staff_inbox($pdo, $ids, $push[2], $push[0], $push[1]) : push_staff_inbox($pdo, $ids, 'staff_message', 'Message from the school', 'Open the app to read it.');
            } catch (PDOException $e) {
                error_log('msg_dispatch staff_messages: ' . $e->getMessage());
            }
        }

        // Email
        $emailed = $emailFailed = $noEmail = 0;
        if (in_array('email', $channels, true)) {
            $from = (string) ($SCH['mail_from'] ?? '');
            $track = $logId ? $pdo->prepare("INSERT INTO message_deliveries (log_id, channel, recipient_id, name, phone, address, status, error) VALUES (?, 'email', ?, ?, '', ?, ?, ?)") : null;
            foreach ($byChannel['email'] as $p) {
                if (empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
                    $noEmail++;
                    continue;
                }
                $subj = $mine($p, $subject);
                [$headers, $mailBody] = msg_email_designed($SCH, $audience, $subj, $mine($p, $body), (string) $p['name'], $files);
                // X-Rinda-Log lets a bounce report be matched back to this message
                $headers = ($from !== '' ? 'From: ' . $from . "\r\n" : '') . ($logId ? 'X-Rinda-Log: ' . $logId . "\r\n" : '') . $headers;
                $GLOBALS['smtp_last_error'] = null;
                $sent = app_mail((string) $p['email'], $subj, $mailBody, $headers);
                $sent ? $emailed++ : $emailFailed++;
                try {
                    $track?->execute([$logId, ((int) ($p['id'] ?? 0)) ?: null, mb_substr((string) $p['name'], 0, 150) ?: null, mb_substr((string) $p['email'], 0, 190),
                        $sent ? 'sent' : 'failed', $sent ? null : mb_substr((string) ($GLOBALS['smtp_last_error'] ?? 'The mail server did not accept it.'), 0, 255)]);
                } catch (PDOException $e) {
                    error_log('msg_dispatch email delivery: ' . $e->getMessage());
                }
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
                $list = $byChannel[$ch];
                if ($personal) {
                    foreach ($list as &$p) {
                        $p['sms_text'] = sms_text($smsStyle, $school, $mine($p, $subject), $mine($p, $body), $opt['read_at']);
                        $p['values'] = ['school' => $school, 'subject' => $mine($p, $subject), 'message' => $mine($p, $body), 'link' => $opt['link']];
                    }
                    unset($p);
                }
                $one = chan_send($list, $opt + ['sms' => $ch === 'sms', 'whatsapp' => $ch === 'whatsapp']);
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
        if ($personal) {
            $parts[] = 'personalised for each person';
        }
        $ok = $inbox > 0 || $emailed > 0 || ($chanRes['sms']['sent'] ?? 0) > 0 || ($chanRes['whatsapp']['sent'] ?? 0) > 0;
        return ['ok' => $ok, 'message' => ($ok ? 'Message sent: ' : 'Message not sent: ') . implode(', ', $parts) . '.', 'log_id' => $logId, 'code' => ''];
    }

    /* ---------------- Scheduled messages ---------------- */

    define('MSG_REPEATS', ['' => 'Does not repeat', 'daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month']);

    /** The next time a repeating message goes out after $runAt, or null when it has finished. */
    function msg_repeat_next(string $runAt, ?string $every, ?string $until): ?string
    {
        $step = ['daily' => '+1 day', 'weekly' => '+1 week', 'monthly' => '+1 month'][(string) $every] ?? null;
        if ($step === null) {
            return null;
        }
        $next = (new DateTime($runAt))->modify($step);
        if ($every === 'monthly' && (int) $next->format('n') !== (int) (new DateTime($runAt))->format('n') % 12 + 1) {
            // 31 January + 1 month would land in March: use the last day of the next month instead
            $next->modify('last day of previous month');
        }
        if ($until && $next->format('Y-m-d') > $until) {
            return null;
        }
        return $next->format('Y-m-d H:i:s');
    }

    /** Delete an uploaded file from disk once no message row uses it any more (repeats share files). */
    function msg_file_release(PDO $pdo, array $f): void
    {
        $st = $pdo->prepare('SELECT COUNT(*) FROM message_files WHERE file_path = ?');
        $st->execute([$f['file_path']]);
        if ((int) $st->fetchColumn() === 0) {
            @unlink(msg_attachment_abs($f));
        }
    }

    /** Remove a schedule's own file rows (not those of messages already sent), deleting unused files. */
    function msg_schedule_drop_files(PDO $pdo, int $scheduleId, array $keepIds = []): void
    {
        $st = $pdo->prepare('SELECT id, file_path FROM message_files WHERE schedule_id = ? AND log_id IS NULL');
        $st->execute([$scheduleId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) {
            if (!in_array((int) $a['id'], $keepIds, true)) {
                $pdo->prepare('DELETE FROM message_files WHERE id = ?')->execute([$a['id']]);
                msg_file_release($pdo, $a);
            }
        }
    }

    /** Save (or update) a message to send later. Returns the schedule id. $r may hold repeat_every / repeat_until. */
    function msg_schedule_save(PDO $pdo, array $r, array $sender, string $runAt, int $id = 0): int
    {
        msg_ensure($pdo);
        $payload = json_encode(array_intersect_key($r, array_flip(['audience', 'ids', 'class_ids', 'subject', 'body', 'channels', 'sms_style', 'force', 'inbox_from', 'child_classes', 'child_ids'])));
        $every = isset(MSG_REPEATS[(string) ($r['repeat_every'] ?? '')]) ? ((string) ($r['repeat_every'] ?? '') ?: null) : null;
        $until = $every && !empty($r['repeat_until']) && strtotime((string) $r['repeat_until']) ? date('Y-m-d', strtotime((string) $r['repeat_until'])) : null;
        if ($id) {
            $pdo->prepare("UPDATE message_schedule SET run_at = ?, audience = ?, subject = ?, payload = ?, repeat_every = ?, repeat_until = ?, updated_at = NOW() WHERE id = ? AND status = 'pending'")
                ->execute([$runAt, $r['audience'], mb_substr((string) $r['subject'], 0, 255), $payload, $every, $until, $id]);
            if (demo_active()) { // edited by a demo visitor: from now on it only looks sent
                $pdo->prepare('UPDATE message_schedule SET sender_type = ?, sender_id = ? WHERE id = ?')->execute([$sender['type'], $sender['id'] ?? null, $id]);
            }
        } else {
            $pdo->prepare('INSERT INTO message_schedule (run_at, audience, subject, payload, sender_type, sender_id, sender_name, repeat_every, repeat_until) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$runAt, $r['audience'], mb_substr((string) $r['subject'], 0, 255), $payload, $sender['type'], $sender['id'] ?? null, mb_substr((string) ($sender['name'] ?? ''), 0, 150), $every, $until]);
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
        $due = $pdo->query("SELECT id, sender_type, sender_id FROM message_schedule WHERE status = 'pending' AND run_at <= NOW() ORDER BY run_at LIMIT " . max(1, $limit))->fetchAll(PDO::FETCH_ASSOC);
        $n = 0;
        $visitor = demo_active();
        foreach ($due as $d) {
            $id = $d['id'];
            $demo = demo_sender($pdo, (string) $d['sender_type'], (int) $d['sender_id']);
            if ($visitor && !$demo) {
                continue; // a real message: not from a demo visitor's page, where nothing really goes out
            }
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
            // Repeating: line up the next one first (with the same files), so a failure doesn't stop the series
            $next = msg_repeat_next((string) $row['run_at'], $row['repeat_every'] ?? null, $row['repeat_until'] ?? null);
            if ($next !== null) {
                // Skip times already past (e.g. the server was off for days)
                while ($next !== null && strtotime($next) <= time()) {
                    $next = msg_repeat_next($next, $row['repeat_every'], $row['repeat_until']);
                }
            }
            if ($next !== null) {
                $pdo->prepare('INSERT INTO message_schedule (run_at, audience, subject, payload, sender_type, sender_id, sender_name, repeat_every, repeat_until) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$next, $row['audience'], $row['subject'], $row['payload'], $row['sender_type'], $row['sender_id'], $row['sender_name'], $row['repeat_every'], $row['repeat_until']]);
                $nextId = (int) $pdo->lastInsertId();
                $cp = $pdo->prepare('INSERT INTO message_files (schedule_id, file_path, file_name, mime, size) VALUES (?, ?, ?, ?, ?)');
                foreach ($r['attachments'] as $f) {
                    $cp->execute([$nextId, $f['file_path'], $f['file_name'], $f['mime'], (int) $f['size']]);
                }
            }
            $GLOBALS['demo_sending'] = $demo;
            try {
                $res = msg_dispatch($pdo, $r, ['type' => $row['sender_type'], 'id' => $row['sender_id'], 'name' => $row['sender_name']], $SCH);
            } catch (Throwable $e) {
                error_log('msg_run_scheduled: ' . $e->getMessage());
                $res = ['ok' => false, 'message' => 'Error while sending.', 'log_id' => 0];
            } finally {
                $GLOBALS['demo_sending'] = false;
            }
            if ($res['log_id'] && $r['attachments']) {
                // The log got its own copies of the attachment rows; drop the schedule's.
                $pdo->prepare('DELETE FROM message_files WHERE schedule_id = ? AND log_id IS NULL')->execute([$id]);
            }
            $pdo->prepare('UPDATE message_schedule SET status = ?, log_id = ?, result = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$res['ok'] ? 'sent' : 'failed', $res['log_id'] ?: null, mb_substr($res['message'], 0, 500), $id]);
            if (!$res['ok'] && !$demo) { // nobody was looking when it ran
                require_once __DIR__ . '/notices.php';
                $text = ['The planned message "' . $row['subject'] . '" was not sent to anyone.', 'Open the app to see why.'];
                notice_owners($pdo, 'send_failed', 'A planned message was not sent', $text, 'messages/sent.php#scheduled', 'plan' . $id);
                if ($row['sender_type'] !== 'super-admin' && (int) $row['sender_id'] > 0) {
                    notice($pdo, 'send_failed', 'staff', [(int) $row['sender_id']], 'A planned message was not sent', $text,
                        ['staffs' => 'academics/message-class.php', 'admin' => 'academics/message-class.php'], 'plan' . $id);
                }
            }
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
     * Sends now or later (optionally repeating), with attachments. A teacher can cancel their own scheduled ones.
     * Handles the POST (CSRF, then redirect back) and returns what the page shows.
     */
    function msg_class_page(PDO $pdo, array $sender, ?int $staffId, array $SCH): array
    {
        require_once __DIR__ . '/keep-message.php';
        keep_message_guard();
        msg_ensure($pdo);
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrf = $_SESSION['csrf_token'];
        $flash = $_SESSION['mc_flash'] ?? null;
        unset($_SESSION['mc_flash']);
        $classes = msg_classes($pdo, $staffId);
        $typed = is_array($_SESSION['mc_typed'] ?? null) ? $_SESSION['mc_typed'] : null;
        unset($_SESSION['mc_typed']);
        $back = function (string $type, string $msg) {
            if ($type !== 'success' && isset($_POST['send_class'])) {
                // Not sent: the form comes back as it was typed (a browser cannot be given the files again).
                $_SESSION['mc_typed'] = array_intersect_key($_POST, array_flip(['class_ids', 'subject', 'message', 'email', 'sms', 'whatsapp', 'timing', 'send_at', 'repeat_every', 'repeat_until']));
                if (array_filter((array) ($_FILES['attachments']['name'] ?? []), fn($n) => (string) $n !== '')) {
                    $msg .= ' Everything you typed is still here. Choose the files again.';
                }
            }
            if ($type === 'success') {
                keep_message_sent();
            }
            $_SESSION['mc_flash'] = ['type' => $type, 'message' => $msg];
            header('Location: message-class.php', true, 303);
            exit;
        };
        $tooLarge = upload_too_large((string) $sender['type']);
        if ($tooLarge !== '') {
            $back('danger', $tooLarge);
        }
        $mine = 'sender_type = ? AND sender_id = ?';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_schedule'])) {
            if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
                $back('danger', 'Your session expired. Please try again.');
            }
            $sid = (int) $_POST['cancel_schedule'];
            $st = $pdo->prepare("UPDATE message_schedule SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status = 'pending' AND $mine");
            $st->execute([$sid, $sender['type'], (int) $sender['id']]);
            if ($st->rowCount()) {
                msg_schedule_drop_files($pdo, $sid);
                $back('success', 'Scheduled message cancelled.');
            }
            $back('warning', 'That message has already been sent or cancelled.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_class'])) {
            if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
                $back('danger', 'Your session expired. Please try again.');
            }
            $picked = array_values(array_intersect(array_map('intval', (array) ($_POST['class_ids'] ?? [])), array_map('intval', array_keys($classes))));
            if (!$picked) {
                $back('danger', $staffId !== null ? 'Choose at least one of your classes.' : 'Choose at least one class.');
            }
            if (!msg_class_parent_ids($pdo, $picked)) {
                $back('warning', 'No active parents are linked to pupils in ' . (count($picked) === 1 ? 'that class' : 'those classes') . '.');
            }
            $subject = trim((string) ($_POST['subject'] ?? ''));
            $body = trim((string) ($_POST['message'] ?? ''));
            if ($subject === '' || $body === '') {
                $back('danger', 'Subject and message are required.');
            }
            if (($bad = msg_unknown_error($subject . "\n" . $body, 'parents')) !== '') {
                $back('danger', $bad);
            }
            $names = implode(', ', array_map(fn($c) => $classes[$c], $picked));
            $r = [
                'audience' => 'parents', 'class_ids' => $picked,
                'subject' => $subject, 'body' => $body,
                'channels' => array_keys(array_filter(['email' => !empty($_POST['email']), 'sms' => !empty($_POST['sms']), 'whatsapp' => !empty($_POST['whatsapp'])])),
                'sms_style' => 'full', 'force' => true,
                'inbox_from' => trim((string) ($sender['name'] ?? '')) . ' (' . $names . ')',
            ];
            $later = ($_POST['timing'] ?? 'now') === 'later';
            $ts = $later ? strtotime((string) ($_POST['send_at'] ?? '')) : 0;
            if ($later && ($ts === false || $ts < time() + 60)) {
                $back('danger', 'Choose a date and time at least a minute from now.');
            }
            $until = (string) ($_POST['repeat_until'] ?? '');
            if ($later && ($_POST['repeat_every'] ?? '') !== '' && $until !== '' && strtotime($until) !== false && date('Y-m-d', strtotime($until)) < date('Y-m-d', $ts)) {
                $back('danger', 'The last day must be after the first send (' . date('j M Y', $ts) . ').');
            }
            [$files, $err] = msg_attachments_store($_FILES['attachments'] ?? []);
            if ($err !== '') {
                $back('danger', $err);
            }
            if ($later) {
                $every = (string) ($_POST['repeat_every'] ?? '');
                msg_schedule_save($pdo, $r + ['repeat_every' => $every, 'repeat_until' => $until, 'attachments' => $files], $sender, date('Y-m-d H:i:00', $ts));
                $rep = $every !== '' && isset(MSG_REPEATS[$every]) ? ', then ' . strtolower(MSG_REPEATS[$every]) . ($until !== '' && strtotime($until) ? ' until ' . date('j M Y', strtotime($until)) : '') : '';
                $back('success', $names . ': scheduled for ' . date('D j M Y, g:ia', $ts) . $rep . '. It is listed below until it goes out.');
            }
            $res = msg_dispatch($pdo, $r + ['attachments' => $files], $sender, $SCH);
            if (!$res['log_id']) {
                foreach ($files as $f) {
                    @unlink(msg_attachment_abs($f));
                }
            }
            $back($res['ok'] ? 'success' : 'danger', $names . ': ' . $res['message']);
        }
        msg_schedule_tick($pdo, $SCH);
        $counts = [];
        foreach (array_keys($classes) as $cid) {
            $counts[$cid] = count(msg_class_parent_ids($pdo, [$cid]));
        }
        $st = $pdo->prepare("SELECT id, run_at, subject, repeat_every, repeat_until FROM message_schedule WHERE status = 'pending' AND $mine ORDER BY run_at");
        $st->execute([$sender['type'], (int) $sender['id']]);
        return ['classes' => $classes, 'counts' => $counts, 'total' => count(msg_class_parent_ids($pdo, array_keys($classes))), 'flash' => $flash, 'csrf' => $csrf, 'typed' => $typed,
                'sms' => sms_configured(), 'whatsapp' => wa_configured(), 'pending' => $st->fetchAll(PDO::FETCH_ASSOC)];
    }

    /** The form for msg_class_page() (Tinydash markup; both portals use the same). */
    function msg_class_form(array $mc, string $backHref): string
    {
        require_once __DIR__ . '/message-preview.php';
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $t = $mc['typed'] ?? null; // what was typed when the last try was refused
        $v = fn(string $k): string => is_string($t[$k] ?? null) ? $t[$k] : '';
        $picked = array_map('intval', (array) ($t['class_ids'] ?? []));
        $later = $v('timing') === 'later';
        ob_start(); ?>
        <?php if ($mc['flash']): ?>
          <div class="alert alert-<?= $e($mc['flash']['type']) ?>"><?= $e($mc['flash']['message']) ?></div>
        <?php endif; ?>
        <?php if (!$mc['classes']): ?>
          <div class="alert alert-warning">You have no classes yet. A class appears here once you are its class teacher or teach one of its subjects.</div>
          <a href="<?= $e($backHref) ?>" class="btn btn-outline-secondary">Back</a>
        <?php else: ?>
        <div class="card shadow mb-4">
          <div class="card-body">
            <form action="message-class.php" method="post" enctype="multipart/form-data" id="mcForm">
              <input type="hidden" name="csrf_token" value="<?= $e($mc['csrf']) ?>">
              <input type="hidden" name="send_class" value="1">
              <div class="form-group">
                <label>Class</label>
                <?php foreach ($mc['classes'] as $cid => $name): ?>
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="cls<?= (int) $cid ?>" name="class_ids[]" value="<?= (int) $cid ?>"<?= count($mc['classes']) === 1 || in_array((int) $cid, $picked, true) ? ' checked' : '' ?>>
                    <label class="custom-control-label" for="cls<?= (int) $cid ?>"><?= $e($name) ?> <span class="text-muted small">(<?= (int) $mc['counts'][$cid] ?> parent<?= $mc['counts'][$cid] === 1 ? '' : 's' ?>)</span></label>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="form-group">
                <label for="mcSubject">Subject</label>
                <input type="text" class="form-control" id="mcSubject" name="subject" maxlength="255" required value="<?= $e($v('subject')) ?>">
              </div>
              <div class="form-group">
                <label for="mcMessage">Message</label>
                <textarea class="form-control" id="mcMessage" name="message" data-keep="class" rows="6" maxlength="10000" required><?= $e($v('message')) ?></textarea>
                <div class="mt-1 small">
                  <span class="text-muted mr-1">Insert for each parent:</span>
                  <?php foreach (msg_fields('parents') as $fk => $fl): ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 mb-1 mc-field" data-field="{<?= $e($fk) ?>}"><?= $e($fl) ?></button>
                  <?php endforeach; ?>
                </div>
                <small class="text-muted d-block">Words in braces, like {child}, are filled in for each parent. {child} is their child in the class you choose.</small>
              </div>
              <div class="form-group">
                <label>Delivery</label>
                <p class="small text-muted mb-1">Always saved in each parent's portal under Messages. Parents reply through Help &amp; Support.</p>
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" id="mcEmail" name="email" value="1" class="custom-control-input"<?= !$t || !empty($t['email']) ? ' checked' : '' ?>>
                  <label class="custom-control-label" for="mcEmail">Also email it</label>
                </div>
                <?php foreach (['sms' => 'Also send it by SMS', 'whatsapp' => 'Also send it on WhatsApp'] as $ck => $cl): ?>
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" id="mc_<?= $ck ?>" name="<?= $ck ?>" value="1" class="custom-control-input"<?= $mc[$ck] ? (!empty($t[$ck]) ? ' checked' : '') : ' disabled' ?>>
                    <label class="custom-control-label" for="mc_<?= $ck ?>"><?= $cl ?><?= $mc[$ck] ? '' : ' (not set up yet)' ?></label>
                  </div>
                <?php endforeach; ?>
                <small class="text-muted d-block mt-1">Parents who turned a channel off in their portal are skipped for that channel.</small>
              </div>
              <div class="form-group">
                <label for="mcFiles">Attachments <small class="text-muted">(optional: up to 3 files, 5 MB each; PDF, Word, Excel, JPG or PNG)</small></label>
                <input type="file" class="form-control-file" id="mcFiles" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                <small class="text-muted">Files go with the email and are in the parent's portal inbox.</small>
              </div>
              <div class="form-group">
                <label>When</label>
                <div>
                  <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="mcNow" name="timing" value="now" class="custom-control-input"<?= $later ? '' : ' checked' ?>>
                    <label class="custom-control-label" for="mcNow">Send now</label>
                  </div>
                  <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="mcLater" name="timing" value="later" class="custom-control-input"<?= $later ? ' checked' : '' ?>>
                    <label class="custom-control-label" for="mcLater">Send later</label>
                  </div>
                </div>
                <div id="mcLaterGroup" class="mt-2<?= $later ? '' : ' d-none' ?>" style="max-width:280px">
                  <input type="datetime-local" class="form-control" name="send_at" id="mcSendAt" aria-label="Date and time to send" value="<?= $e($v('send_at')) ?>">
                  <select class="custom-select mt-2" name="repeat_every" id="mcRepeat" aria-label="Repeat">
                    <?php foreach (MSG_REPEATS as $rk => $rl): ?><option value="<?= $e($rk) ?>"<?= $rk === $v('repeat_every') ? ' selected' : '' ?>><?= $e($rl) ?></option><?php endforeach; ?>
                  </select>
                  <div id="mcUntilGroup" class="mt-2<?= $v('repeat_every') === '' ? ' d-none' : '' ?>">
                    <label for="mcUntil" class="small mb-0">Until (optional)</label>
                    <input type="date" class="form-control" name="repeat_until" id="mcUntil" value="<?= $e($v('repeat_until')) ?>">
                  </div>
                </div>
              </div>
              <button type="submit" class="btn btn-primary mb-2" id="mcSend"><?= $later ? 'Schedule' : 'Send to parents' ?></button>
              <?= msg_preview_button('mcForm', 'parent', 'btn btn-outline-secondary mb-2') ?>
              <a href="<?= $e($backHref) ?>" class="btn btn-link">Cancel</a>
            </form>
          </div>
        </div>
        <?php if ($mc['pending']): ?>
        <div class="card shadow mb-4" id="mcScheduled">
          <div class="card-header"><strong>Your scheduled class messages</strong></div>
          <div class="card-body p-0">
            <table class="table table-sm mb-0">
              <thead><tr><th>Goes out</th><th>Subject</th><th>Repeats</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($mc['pending'] as $p): ?>
                <tr>
                  <td><?= $e(date('D j M Y, g:ia', strtotime($p['run_at']))) ?></td>
                  <td><?= $e($p['subject']) ?></td>
                  <td><?= $p['repeat_every'] ? $e(MSG_REPEATS[$p['repeat_every']] ?? $p['repeat_every']) . ($p['repeat_until'] ? ' until ' . $e(date('j M Y', strtotime($p['repeat_until']))) : '') : '<span class="text-muted">No</span>' ?></td>
                  <td class="text-right">
                    <form method="post" action="message-class.php" class="d-inline" data-confirm="<?= $e('Cancel the message "' . $p['subject'] . '"? It will not be sent.') ?>">
                      <input type="hidden" name="csrf_token" value="<?= $e($mc['csrf']) ?>">
                      <button type="submit" name="cancel_schedule" value="<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-danger">Cancel</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>
        <script>
        (function () {
          var f = document.getElementById('mcForm'), last = document.getElementById('mcMessage');
          var subj = document.getElementById('mcSubject');
          [subj, last].forEach(function (el) { el.addEventListener('focus', function () { last = el; }); });
          document.querySelectorAll('.mc-field').forEach(function (b) {
            b.addEventListener('click', function () {
              var t = b.getAttribute('data-field'), a = last.selectionStart || 0, z = last.selectionEnd || 0;
              last.value = last.value.slice(0, a) + t + last.value.slice(z);
              last.focus(); last.selectionStart = last.selectionEnd = a + t.length;
            });
          });
          var later = document.getElementById('mcLater'), now = document.getElementById('mcNow');
          function timing() {
            document.getElementById('mcLaterGroup').classList.toggle('d-none', !later.checked);
            document.getElementById('mcSend').textContent = later.checked ? 'Schedule' : 'Send to parents';
          }
          later.addEventListener('change', timing); now.addEventListener('change', timing);
          document.getElementById('mcRepeat').addEventListener('change', function () {
            document.getElementById('mcUntilGroup').classList.toggle('d-none', !this.value);
          });
          f.addEventListener('submit', function (ev) {
            if (!f.querySelector('input[name="class_ids[]"]:checked')) { alert('Choose a class.'); ev.preventDefault(); return; }
            if (later.checked && !document.getElementById('mcSendAt').value) { alert('Choose the date and time to send it.'); ev.preventDefault(); return; }
            var at = document.getElementById('mcSendAt').value, until = document.getElementById('mcUntil').value;
            if (later.checked && document.getElementById('mcRepeat').value && until && until < at.slice(0, 10)) { alert('The last day must be after the first send.'); ev.preventDefault(); return; }
            // Said here already, so that nothing (files too) has to be chosen again
            var files = document.getElementById('mcFiles').files || [], wrong = files.length > 3 ? 'Attach at most 3 files.' : '';
            Array.prototype.forEach.call(files, function (x) {
              if (!/\.(pdf|docx?|xlsx?|jpe?g|png)$/i.test(x.name)) { wrong = wrong || '"' + x.name + '": only PDF, Word, Excel, JPG and PNG files can be attached.'; }
              else if (x.size > 5 * 1024 * 1024) { wrong = wrong || '"' + x.name + '" is larger than 5 MB.'; }
            });
            if (wrong) { alert(wrong); ev.preventDefault(); return; }
            var text = subj.value + ' ' + document.getElementById('mcMessage').value, known = <?= json_encode(array_map(fn($k) => '{' . $k . '}', array_keys(msg_fields('parents')))) ?>;
            var odd = (text.match(/\{\s*[A-Za-z][^{}\n]{0,40}\}/g) || []).filter(function (x, i, a) { return known.indexOf(x) < 0 && a.indexOf(x) === i; });
            if (odd.length) { alert('Rinda does not know ' + odd.join(', ') + ', so it cannot be filled in. Use the buttons under the message, or take the word out.'); ev.preventDefault(); return; }
            var blanks = text.match(/\[[A-Za-z][^\]\n]{0,40}\]/g);
            if (blanks && !confirm('The message still has blanks to fill in: ' + blanks.filter(function (x, i, a) { return a.indexOf(x) === i; }).join(', ') + '\n\nSend it as it is?')) { ev.preventDefault(); return; }
            var boxes = f.querySelectorAll('input[name="class_ids[]"]'), on = f.querySelectorAll('input[name="class_ids[]"]:checked');
            if (boxes.length > 1 && on.length === boxes.length) {
              var ways = ['in the parent portal'];
              [['mcEmail', 'by email'], ['mc_whatsapp', 'on WhatsApp'], ['mc_sms', 'by SMS']].forEach(function (w) { if (document.getElementById(w[0]).checked) { ways.push(w[1]); } });
              if (!confirm((later.checked ? 'Schedule this for' : 'Send to') + ' all <?= (int) ($mc['total'] ?? 0) ?> parents of ' + boxes.length + ' classes?\n\nThey get it ' + (ways.length > 1 ? ways.slice(0, -1).join(', ') + ' and ' : '') + ways[ways.length - 1] + '.')) { ev.preventDefault(); return; }
            }
          });
        })();
        </script>
        <?= keep_message() ?>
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
        $st = $pdo->prepare("SELECT id, phoneNumber FROM parents WHERE COALESCE(status, 1) = 1 AND phoneNumber LIKE ? ORDER BY id");
        $st->execute(['%' . substr($tail, -7)]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (chan_phone((string) $r['phoneNumber']) === $phone) {
                return (int) $r['id'];
            }
        }
        return 0;
    }

    define('MSG_INBOUND_TYPES', [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
        'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt', 'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt', 'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3', 'audio/aac' => 'aac', 'audio/amr' => 'amr', 'audio/mp4' => 'm4a',
        'video/mp4' => 'mp4', 'video/3gpp' => '3gp',
    ]);

    /** Save a WhatsApp photo / document / voice note to uploads/messages/inbound and link it to the inbound message. */
    function msg_inbound_media_store(PDO $pdo, int $inboundId, string $type, array $media): bool
    {
        $id = (string) ($media['id'] ?? '');
        if ($id === '') {
            return false;
        }
        $got = wa_media_fetch($id);
        if (!$got['ok']) {
            error_log('WhatsApp media ' . $id . ': ' . $got['error']);
            return false;
        }
        $mime = $got['mime'] ?: strtolower((string) ($media['mime_type'] ?? ''));
        $mime = strtolower(trim(explode(';', $mime)[0]));
        $ext = MSG_INBOUND_TYPES[$mime] ?? null;
        if ($ext === null) {
            [$mime, $ext] = ['application/octet-stream', 'bin']; // always downloaded, never shown in the browser
        }
        $sub = 'inbound/' . date('Y/m');
        $dir = msg_attach_dir() . '/' . $sub;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return false;
        }
        $stored = bin2hex(random_bytes(12)) . '.' . $ext;
        if (file_put_contents($dir . '/' . $stored, $got['bytes']) === false) {
            return false;
        }
        $label = ['image' => 'photo', 'sticker' => 'sticker', 'audio' => 'voice-note', 'video' => 'video'][$type] ?? 'file';
        $name = trim((string) ($media['filename'] ?? '')) !== '' ? basename((string) $media['filename']) : 'whatsapp-' . $label . '-' . date('Ymd-His') . '.' . $ext;
        $name = mb_substr(preg_replace('/[^\w.\- ()]+/u', '_', $name), 0, 200);
        $pdo->prepare('INSERT INTO message_files (inbound_id, file_path, file_name, mime, size) VALUES (?, ?, ?, ?, ?)')
            ->execute([$inboundId, $sub . '/' . $stored, $name, $mime, strlen($got['bytes'])]);
        return true;
    }

    /** Files that came with WhatsApp messages: [inbound_id => [file rows]]. */
    function msg_inbound_files(PDO $pdo, array $inboundIds): array
    {
        $inboundIds = array_values(array_filter(array_map('intval', $inboundIds)));
        if (!$inboundIds) {
            return [];
        }
        $st = $pdo->prepare('SELECT id, inbound_id, file_name, mime, size FROM message_files WHERE inbound_id IN (' . implode(',', array_fill(0, count($inboundIds), '?')) . ') ORDER BY id');
        $st->execute($inboundIds);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $out[(int) $f['inbound_id']][] = $f;
        }
        return $out;
    }

    /** Files parents sent on WhatsApp for a ticket: [reply_id => [file rows]] (key 0 = not tied to a reply). */
    function msg_ticket_files(PDO $pdo, int $ticketId): array
    {
        try {
            msg_ensure($pdo);
            $st = $pdo->prepare('SELECT f.id, f.file_name, f.mime, f.size, COALESCE(i.reply_id, 0) AS reply_id FROM message_files f
                                 JOIN message_inbound i ON i.id = f.inbound_id WHERE i.ticket_id = ? ORDER BY f.id');
            $st->execute([$ticketId]);
        } catch (PDOException $e) {
            return [];
        }
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $out[(int) $f['reply_id']][] = $f;
        }
        return $out;
    }

    /**
     * Put a saved WhatsApp message from a known parent into their WhatsApp support ticket
     * (a new one after 7 quiet days). $notify: email the school's notify list.
     */
    function msg_inbound_to_ticket(PDO $pdo, array $SCH, int $inboundId, bool $notify = true): int
    {
        require_once __DIR__ . '/support-tickets.php';
        tickets_ensure_tables($pdo);
        $st = $pdo->prepare('SELECT * FROM message_inbound WHERE id = ?');
        $st->execute([$inboundId]);
        $in = $st->fetch(PDO::FETCH_ASSOC);
        if (!$in || !$in['parent_id'] || $in['ticket_id'] || $in['msg_type'] === 'outgoing') {
            return (int) ($in['ticket_id'] ?? 0);
        }
        $parentId = (int) $in['parent_id'];
        $text = (string) $in['body'];
        $from = (string) $in['phone'];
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
        $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body, created_at) VALUES (?, 'parent', ?, ?, ?, ?)")
            ->execute([$tid, $parentId, mb_substr($name . ' (WhatsApp)', 0, 160), $text, $in['received_at']]);
        $replyId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE message_inbound SET ticket_id = ?, reply_id = ? WHERE id = ?')->execute([$tid, $replyId, $inboundId]);
        $pdo->commit();
        if ($notify) {
            require_once __DIR__ . '/notices.php';
            notice_owners($pdo, 'help_new', 'Help request', 'Someone wrote to the school for help.', 'messages/support-tickets.php?id=' . $tid, (string) $tid);
            $ref = ticket_ref($tid);
            ticket_mail($SCH, $SCH['notify_list'] ?? [], "[$ref] " . ($new ? 'New WhatsApp message' : 'WhatsApp reply') . " from $name",
                "$name wrote to the school on WhatsApp (+$from).\n\n$text\n\nAnswer it in Rinda: Messages > Help requests ($ref). Your answer goes back on WhatsApp if it is within 24 hours of their message.\n");
        }
        return $tid;
    }

    /**
     * A message a parent sent to the school's WhatsApp number (webhook value.messages[]).
     * Saved once (by its WhatsApp id), with any photo / document / voice note. STOP / START turn the
     * parent's WhatsApp messages off / on. A known parent's message goes into their WhatsApp support
     * ticket; unknown numbers are listed under Messages > WhatsApp replies.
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
        $isMedia = in_array($type, ['image', 'video', 'document', 'audio', 'sticker'], true);
        $label = ['image' => 'photo', 'audio' => 'voice note'][$type] ?? $type;
        $text = match (true) {
            $type === 'text' => (string) ($m['text']['body'] ?? ''),
            $type === 'button' => (string) ($m['button']['text'] ?? ''),
            $type === 'interactive' => (string) ($m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? ''),
            $isMedia => '[' . $label . (isset($m[$type]['filename']) ? ': ' . $m[$type]['filename'] : '') . ']'
                . (($m[$type]['caption'] ?? '') !== '' ? "\n" . $m[$type]['caption'] : ''),
            $type === 'location' => '[location] ' . trim(($m['location']['name'] ?? '') . ' ' . ($m['location']['address'] ?? '')),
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
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return; // already have it (Meta retries)
            }
            throw $e;
        }
        $inId = (int) $pdo->lastInsertId();
        if ($isMedia && !msg_inbound_media_store($pdo, $inId, $type, (array) ($m[$type] ?? []))) {
            // Could not download it: say so, so nobody waits for a file that isn't there
            $text .= "\n(The file could not be saved; open WhatsApp to see it.)";
            $pdo->prepare('UPDATE message_inbound SET body = ? WHERE id = ?')->execute([$text, $inId]);
        }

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
            require_once __DIR__ . '/notices.php';
            notice_owners($pdo, 'help_new', 'WhatsApp message', 'Someone whose number is not known wrote to the school.', 'messages/whatsapp-replies.php?show=unknown', 'unknown');
            notice_keep($pdo, 'owner', $pdo->query('SELECT id FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN),
                'help_new', 'unknown', 'WhatsApp message', 'Someone whose number is not known wrote to the school.', 'messages/whatsapp-replies.php?show=unknown'); // no waiting list shows it
            ticket_mail($SCH, $SCH['notify_list'] ?? [], 'WhatsApp message from an unknown number',
                "Someone whose number is not on a parent's record wrote to the school on WhatsApp.\n\n"
                . 'From: +' . $from . ($profile !== '' ? " ($profile)" : '') . "\n\n" . $text . "\n\nReply to them or link the number to a parent in Rinda: Messages > WhatsApp replies.\n");
            return;
        }
        msg_inbound_to_ticket($pdo, $SCH, $inId);
    }

    /**
     * Messages > WhatsApp replies: the school answers an unknown number (only within 24 hours of their
     * last message: Meta's rule). The answer is kept in the conversation.
     */
    function msg_wa_reply_unknown(PDO $pdo, string $phone, string $text, string $by): array
    {
        msg_ensure($pdo);
        $phone = preg_replace('/\D+/', '', $phone);
        $text = trim($text);
        if ($phone === '' || $text === '') {
            return ['ok' => false, 'message' => 'Write a reply first.'];
        }
        $st = $pdo->prepare("SELECT MAX(received_at) FROM message_inbound WHERE phone = ? AND msg_type <> 'outgoing'");
        $st->execute([$phone]);
        $last = $st->fetchColumn();
        if (!$last || strtotime((string) $last) < time() - 86400) {
            return ['ok' => false, 'message' => 'More than 24 hours have passed since their last message, so WhatsApp will not deliver a free-text reply. Call them, or wait until they write again.'];
        }
        $r = wa_send_text($phone, $text);
        if (!$r['ok']) {
            return ['ok' => false, 'message' => 'WhatsApp did not accept the reply: ' . $r['error']];
        }
        $pdo->prepare("INSERT INTO message_inbound (channel, provider_id, phone, msg_type, body, sent_by, received_at) VALUES ('whatsapp', ?, ?, 'outgoing', ?, ?, NOW())")
            ->execute([$r['provider_id'], $phone, mb_substr($text, 0, 5000), mb_substr($by, 0, 150)]);
        return ['ok' => true, 'message' => 'Reply sent on WhatsApp.'];
    }

    /**
     * Messages > WhatsApp replies: this unknown number belongs to a parent. Their messages move into the
     * parent's WhatsApp support ticket; $saveNumber also puts the number on the parent's record
     * (only when the parent has no phone number yet, or $replace).
     * Returns ['ok', 'message', 'ticket_id'].
     */
    function msg_wa_link_parent(PDO $pdo, array $SCH, string $phone, int $parentId, bool $saveNumber, bool $replace = false): array
    {
        require_once __DIR__ . '/support-tickets.php';
        msg_ensure($pdo);
        $phone = preg_replace('/\D+/', '', $phone);
        $st = $pdo->prepare("SELECT id, phoneNumber, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name FROM parents WHERE id = ? AND COALESCE(status, 1) = 1");
        $st->execute([$parentId]);
        $parent = $st->fetch(PDO::FETCH_ASSOC);
        if (!$parent || $phone === '') {
            return ['ok' => false, 'message' => 'Choose an active parent.', 'ticket_id' => 0];
        }
        $note = '';
        if ($saveNumber) {
            $cur = trim((string) $parent['phoneNumber']);
            if ($cur === '' || $replace) {
                $pdo->prepare('UPDATE parents SET phoneNumber = ? WHERE id = ?')->execute([str_starts_with($phone, '234') && strlen($phone) === 13 ? '0' . substr($phone, 3) : '+' . $phone, $parentId]);
                require_once __DIR__ . '/parent-signin.php';
                parent_phone_changed($pdo, $parent, $phone); // a password that is still the old number stays "never chosen"
                $note = ' The number is now on their record' . ($cur !== '' ? ' (it replaced the old one)' : '') . ', so their next WhatsApp messages go straight into a ticket.';
            } else {
                $note = ' Their record already has a phone number, so it was not changed.';
            }
        }
        $pdo->prepare("UPDATE message_inbound SET parent_id = ? WHERE phone = ? AND parent_id IS NULL AND msg_type <> 'outgoing'")->execute([$parentId, $phone]);
        $st = $pdo->prepare("SELECT id FROM message_inbound WHERE phone = ? AND parent_id = ? AND ticket_id IS NULL AND msg_type <> 'outgoing' ORDER BY received_at, id");
        $st->execute([$phone, $parentId]);
        $tid = 0;
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $inId) {
            $tid = msg_inbound_to_ticket($pdo, $SCH, (int) $inId, false) ?: $tid;
        }
        // The school's own replies were to this parent too
        if ($tid) {
            $pdo->prepare("UPDATE message_inbound SET parent_id = ?, ticket_id = ? WHERE phone = ? AND msg_type = 'outgoing' AND ticket_id IS NULL")->execute([$parentId, $tid, $phone]);
        }
        return ['ok' => true, 'ticket_id' => $tid,
                'message' => 'Linked to ' . $parent['name'] . '.' . ($tid ? ' Their messages are now in support ticket ' . ticket_ref($tid) . '.' : '') . $note];
    }

    /** When the parent last wrote on WhatsApp for this ticket: ['phone' => digits, 'at' => timestamp] or null. */
    function msg_ticket_wa_last(PDO $pdo, int $ticketId): ?array
    {
        try {
            msg_ensure($pdo);
            $st = $pdo->prepare("SELECT phone, received_at FROM message_inbound WHERE ticket_id = ? AND channel = 'whatsapp' AND msg_type <> 'outgoing' ORDER BY received_at DESC LIMIT 1");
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
                             WHERE ps.status = 1 AND st.status = 1 AND COALESCE(p.status, 1) = 1 AND st.class_id IN (' . implode(',', array_fill(0, count($classIds), '?')) . ')');
        $st->execute($classIds);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Classes a teacher teaches (class teacher or subject teacher), or every class when $staffId is null: [id => name]. */
    function msg_classes(PDO $pdo, ?int $staffId): array
    {
        if ($staffId === null) {
            $rows = $pdo->query('SELECT id, class FROM classes WHERE status = 1 ORDER BY section_id + 0, class')->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $st = $pdo->prepare('SELECT c.id, c.class FROM classes c WHERE c.status = 1 AND (c.id IN (SELECT class_id FROM assigned_classes WHERE teacher_id = ?)
                OR c.id IN (SELECT CAST(s.class_id AS UNSIGNED) FROM subjects s WHERE s.status = 1
                    AND (s.assigned = ? OR EXISTS (SELECT 1 FROM assigned_subjects a WHERE a.subject_id = s.id AND a.teacher_id = ?))))
                ORDER BY c.section_id + 0, c.class');
            $st->execute([$staffId, $staffId, $staffId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return array_column($rows, 'class', 'id');
    }
}
