<?php
/**
 * Messages sent by the school, and the parent portal inbox.
 *
 * Tables
 *   message_log      one row per message sent (who sent it, to which group,
 *                    subject, text, channels, how many received / emailed)
 *   parent_messages  one row per parent per message: what the parent sees
 *                    under Messages in the parent portal (read_at = opened)
 *
 * Teachers and staff keep their own inbox (staff_messages). Parents reply
 * through Help requests (support tickets), not here.
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('msg_ensure')) {
    function msg_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['msg_schema_v'] ?? 0) === 6)) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_type VARCHAR(20) NOT NULL,
            sender_id INT NULL,
            sender_name VARCHAR(150) NULL,
            audience VARCHAR(20) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            channels VARCHAR(60) NULL,
            recipients INT NOT NULL DEFAULT 0,
            emailed INT NOT NULL DEFAULT 0,
            email_failed INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            log_id INT NULL,
            subject VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            sender_name VARCHAR(150) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL,
            KEY idx_parent (parent_id, read_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // v2: SMS and WhatsApp delivery counts
        $have = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'message_log'")->fetchAll(PDO::FETCH_COLUMN);
        foreach (['sms_sent' => 'INT NOT NULL DEFAULT 0', 'sms_failed' => 'INT NOT NULL DEFAULT 0', 'sms_cost' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
                  'wa_sent' => 'INT NOT NULL DEFAULT 0', 'wa_failed' => 'INT NOT NULL DEFAULT 0'] as $col => $def) {
            if (!in_array($col, $have, true)) {
                $pdo->exec("ALTER TABLE message_log ADD COLUMN $col $def");
            }
        }
        // v3: delivery report per person per channel (SMS / WhatsApp)
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_deliveries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            log_id INT NOT NULL,
            channel VARCHAR(10) NOT NULL,
            recipient_id INT NULL,
            name VARCHAR(150) NULL,
            phone VARCHAR(20) NOT NULL,
            provider_id VARCHAR(128) NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'accepted',
            error VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            KEY idx_log (log_id, channel),
            KEY idx_provider (provider_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // v4: templates, attachments, scheduled messages, parent preferences, WhatsApp replies
        foreach (['sms_style' => 'VARCHAR(5) NULL', 'resend_of' => 'INT NULL', 'opted_out' => 'INT NOT NULL DEFAULT 0'] as $col => $def) {
            if (!in_array($col, $have, true)) {
                $pdo->exec("ALTER TABLE message_log ADD COLUMN $col $def");
            }
        }
        $sm = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staff_messages'")->fetchAll(PDO::FETCH_COLUMN);
        if ($sm && !in_array('log_id', $sm, true)) {
            $pdo->exec('ALTER TABLE staff_messages ADD COLUMN log_id INT NULL');
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            audience VARCHAR(20) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'General',
            title VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            KEY idx_aud (audience, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // Starter templates, only into a table nothing was ever added to (so deleted ones don't come back).
        $tplNew = !$pdo->query('SELECT 1 FROM message_templates LIMIT 1')->fetchColumn()
            && (int) $pdo->query("SELECT COALESCE(AUTO_INCREMENT, 1) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'message_templates'")->fetchColumn() <= 1;
        if ($tplNew) {
            $ins = $pdo->prepare('INSERT INTO message_templates (audience, category, title, body) VALUES (?, ?, ?, ?)');
            foreach ((array) require __DIR__ . '/message-templates-seed.php' as $t) {
                $ins->execute($t);
            }
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            log_id INT NULL,
            schedule_id INT NULL,
            file_path VARCHAR(255) NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            mime VARCHAR(100) NOT NULL,
            size INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_log (log_id),
            KEY idx_schedule (schedule_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_schedule (
            id INT AUTO_INCREMENT PRIMARY KEY,
            run_at DATETIME NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending',
            audience VARCHAR(20) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            payload MEDIUMTEXT NOT NULL,
            sender_type VARCHAR(20) NOT NULL,
            sender_id INT NULL,
            sender_name VARCHAR(150) NULL,
            log_id INT NULL,
            result VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            KEY idx_due (status, run_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_message_prefs (
            parent_id INT NOT NULL PRIMARY KEY,
            email TINYINT(1) NOT NULL DEFAULT 1,
            sms TINYINT(1) NOT NULL DEFAULT 1,
            whatsapp TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS message_inbound (
            id INT AUTO_INCREMENT PRIMARY KEY,
            channel VARCHAR(10) NOT NULL DEFAULT 'whatsapp',
            provider_id VARCHAR(128) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            profile_name VARCHAR(150) NULL,
            parent_id INT NULL,
            msg_type VARCHAR(20) NOT NULL DEFAULT 'text',
            body TEXT NULL,
            ticket_id INT NULL,
            received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_provider (provider_id),
            KEY idx_phone (phone, received_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // v6: email delivery per person, WhatsApp media from parents, repeating messages
        $cols = function (string $t) use ($pdo): array {
            $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
            $st->execute([$t]);
            return $st->fetchAll(PDO::FETCH_COLUMN);
        };
        foreach (['message_deliveries' => ['address' => 'VARCHAR(190) NULL'], 'message_files' => ['inbound_id' => 'INT NULL'],
                  'message_inbound' => ['reply_id' => 'INT NULL', 'sent_by' => 'VARCHAR(150) NULL'],
                  'message_schedule' => ['repeat_every' => 'VARCHAR(10) NULL', 'repeat_until' => 'DATE NULL']] as $t => $add) {
            $have6 = $cols($t);
            foreach ($add as $col => $def) {
                if (!in_array($col, $have6, true)) {
                    $pdo->exec("ALTER TABLE $t ADD COLUMN $col $def");
                }
            }
        }
        $done = true;
        $_SESSION['msg_schema_v'] = 6;
    }

    /** Record one sent message; returns its id (0 if it could not be saved). */
    function msg_log(PDO $pdo, array $sender, string $audience, string $subject, string $body, array $channels, int $recipients, int $emailed = 0, int $failed = 0): int
    {
        try {
            msg_ensure($pdo);
            $pdo->prepare('INSERT INTO message_log (sender_type, sender_id, sender_name, audience, subject, body, channels, recipients, emailed, email_failed)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([(string) ($sender['type'] ?? ''), $sender['id'] ?? null, mb_substr((string) ($sender['name'] ?? ''), 0, 150) ?: null,
                    $audience, mb_substr($subject, 0, 255), $body, implode(',', $channels) ?: null, $recipients, $emailed, $failed]);
            return (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('message_log: ' . $e->getMessage());
            return 0;
        }
    }

    function msg_log_update(PDO $pdo, int $logId, int $emailed, int $failed): void
    {
        if ($logId) {
            $pdo->prepare('UPDATE message_log SET emailed = ?, email_failed = ? WHERE id = ?')->execute([$emailed, $failed, $logId]);
        }
    }

    /** Store SMS / WhatsApp results from chan_send() on the log row. */
    function msg_log_channels(PDO $pdo, int $logId, array $res): void
    {
        if (!$logId) {
            return;
        }
        try {
            $pdo->prepare('UPDATE message_log SET sms_sent = ?, sms_failed = ?, sms_cost = ?, wa_sent = ?, wa_failed = ? WHERE id = ?')
                ->execute([(int) ($res['sms']['sent'] ?? 0), (int) ($res['sms']['failed'] ?? 0), (float) ($res['sms']['cost'] ?? 0),
                           (int) ($res['whatsapp']['sent'] ?? 0), (int) ($res['whatsapp']['failed'] ?? 0), $logId]);
        } catch (PDOException $e) {
            error_log('msg_log_channels: ' . $e->getMessage());
        }
    }

    /** One row per person per channel from chan_send(), so delivery reports can be matched later. */
    function msg_deliveries_save(PDO $pdo, int $logId, array $res): void
    {
        if (!$logId || (!($res['sms'] ?? null) && !($res['whatsapp'] ?? null))) {
            return;
        }
        try {
            msg_ensure($pdo);
            $ins = $pdo->prepare('INSERT INTO message_deliveries (log_id, channel, recipient_id, name, phone, provider_id, status, error) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach (['sms' => 'sms', 'whatsapp' => 'whatsapp'] as $k => $ch) {
                if (!($res[$k] ?? null)) {
                    continue;
                }
                foreach ($res['people'] ?? [] as $p) {
                    $it = $res[$k]['items'][$p['phone']] ?? null;
                    if (!$it) {
                        continue;
                    }
                    $ins->execute([$logId, $ch, $p['id'] ?: null, mb_substr((string) $p['name'], 0, 150) ?: null, $p['phone'],
                                   $it['provider_id'] !== '' ? $it['provider_id'] : null, $it['status'], $it['error'] !== '' ? mb_substr($it['error'], 0, 255) : null]);
                }
            }
        } catch (PDOException $e) {
            error_log('msg_deliveries_save: ' . $e->getMessage());
        }
    }

    /**
     * Apply a delivery report. Never moves a status backwards (read > delivered > sent > accepted);
     * "failed" replaces accepted/sent only. $phone null = every row with that provider id (WhatsApp).
     * Returns rows changed.
     */
    function msg_delivery_update(PDO $pdo, string $channel, string $providerId, ?string $phone, string $status, string $error = ''): int
    {
        $rank = ['accepted' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];
        if ($providerId === '' || ($status !== 'failed' && !isset($rank[$status]))) {
            return 0;
        }
        msg_ensure($pdo);
        $sql = 'UPDATE message_deliveries SET status = ?, error = ?, updated_at = NOW() WHERE channel = ? AND provider_id = ?';
        $args = [$status, $error !== '' ? mb_substr($error, 0, 255) : null, $channel, $providerId];
        if ($phone !== null) {
            $sql .= ' AND phone = ?';
            $args[] = $phone;
        }
        if ($status === 'failed') {
            $sql .= " AND status IN ('accepted', 'sent')";
        } else {
            $lower = array_keys(array_filter($rank, fn($r) => $r < $rank[$status]));
            $sql .= " AND status IN ('" . implode("', '", $lower) . "', 'failed')";
            if ($status === 'sent') {
                $sql = str_replace(", 'failed')", ')', $sql); // a late "sent" must not undo a failure
            }
        }
        $st = $pdo->prepare($sql);
        $st->execute($args);
        return $st->rowCount();
    }

    /** Ask BulkSMSNigeria for the SMS delivery reports of one message still waiting. Returns rows updated, or -1 on error. */
    function msg_sms_refresh(PDO $pdo, int $logId, ?string &$err = null): int
    {
        require_once __DIR__ . '/channels.php';
        msg_ensure($pdo);
        $st = $pdo->prepare("SELECT DISTINCT provider_id FROM message_deliveries WHERE log_id = ? AND channel = 'sms' AND status = 'accepted' AND provider_id IS NOT NULL");
        $st->execute([$logId]);
        $n = 0;
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $mid) {
            $reports = sms_reports((string) $mid, $err);
            if ($reports === null) {
                return -1;
            }
            foreach ($reports as $phone => $raw) {
                $status = sms_status_map($raw);
                if ($status !== 'accepted') {
                    $n += msg_delivery_update($pdo, 'sms', (string) $mid, (string) $phone, $status, $status === 'failed' ? $raw : '');
                }
            }
        }
        return $n;
    }

    /** [channel => [status => count]] for one message. */
    function msg_delivery_counts(PDO $pdo, array $logIds): array
    {
        $logIds = array_values(array_filter(array_map('intval', $logIds)));
        if (!$logIds) {
            return [];
        }
        msg_ensure($pdo);
        $st = $pdo->prepare('SELECT log_id, channel, status, COUNT(*) n FROM message_deliveries WHERE log_id IN (' . implode(',', array_fill(0, count($logIds), '?')) . ') GROUP BY log_id, channel, status');
        $st->execute($logIds);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['log_id']][$r['channel']][$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    /** "SMS to 40 (₦259.60)", "WhatsApp to 38, 2 failed", ... for result messages. */
    function msg_channel_summary(array $res): array
    {
        $parts = [];
        if ($res['sms'] ?? null) {
            $r = $res['sms'];
            $parts[] = 'SMS to ' . $r['sent'] . ($r['cost'] > 0 ? ' (₦' . number_format($r['cost'], 2) . ')' : '')
                . ($r['failed'] ? ', ' . $r['failed'] . ' SMS failed' . ($r['error'] !== '' ? ': ' . $r['error'] : '') : '');
        }
        if ($res['whatsapp'] ?? null) {
            $r = $res['whatsapp'];
            $parts[] = 'WhatsApp to ' . $r['sent'] . ($r['failed'] ? ', ' . $r['failed'] . ' WhatsApp failed' . ($r['error'] !== '' ? ': ' . $r['error'] : '') : '');
        }
        if (($res['sms'] ?? null) || ($res['whatsapp'] ?? null)) {
            if (!empty($res['no_phone'])) {
                $parts[] = $res['no_phone'] . ' without a valid phone number';
            }
        }
        return $parts;
    }

    /**
     * Put a message in each parent's portal inbox. Returns how many were saved.
     * $push = [title, text, page] for their phones, when "New message from school" is not the best notice.
     */
    function msg_to_parent_inbox(PDO $pdo, array $parentIds, string $subject, string $body, string $senderName, int $logId = 0, ?array $push = null): int
    {
        msg_ensure($pdo);
        $ins = $pdo->prepare('INSERT INTO parent_messages (parent_id, log_id, subject, body, sender_name) VALUES (?, ?, ?, ?, ?)');
        $n = 0;
        foreach (array_unique(array_map('intval', $parentIds)) as $pid) {
            if ($pid > 0) {
                $ins->execute([$pid, $logId ?: null, mb_substr($subject, 0, 255), $body, mb_substr($senderName, 0, 150) ?: null]);
                $n++;
            }
        }
        require_once __DIR__ . '/push.php';
        [$title, $text, $page, $kind] = ($push ?? ['New message from school', 'Open the app to read it.', 'dashboard/messages.php']) + [3 => 'parent_message'];
        push_note($pdo, 'parent', $parentIds, $title, $text, $page, '', $kind);
        return $n;
    }

    function msg_parent_list(PDO $pdo, int $parentId, int $limit = 200): array
    {
        msg_ensure($pdo);
        $st = $pdo->prepare('SELECT id, subject, body, sender_name, created_at, read_at FROM parent_messages WHERE parent_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit));
        $st->execute([$parentId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    function msg_parent_unread(PDO $pdo, int $parentId): int
    {
        try {
            msg_ensure($pdo);
            $st = $pdo->prepare('SELECT COUNT(*) FROM parent_messages WHERE parent_id = ? AND read_at IS NULL');
            $st->execute([$parentId]);
            return (int) $st->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    /** Mark one (or, with $id = 0, every) message of this parent as read. */
    function msg_parent_mark_read(PDO $pdo, int $parentId, int $id = 0): void
    {
        msg_ensure($pdo);
        if ($id) {
            $pdo->prepare('UPDATE parent_messages SET read_at = NOW() WHERE id = ? AND parent_id = ? AND read_at IS NULL')->execute([$id, $parentId]);
        } else {
            $pdo->prepare('UPDATE parent_messages SET read_at = NOW() WHERE parent_id = ? AND read_at IS NULL')->execute([$parentId]);
        }
    }

    /** Is this parent linked to a pupil in a class the teacher teaches (class teacher or subject teacher)? */
    function msg_teacher_has_parent(PDO $pdo, int $staffId, int $parentId): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM parent_student ps JOIN students st ON st.id = ps.student_id
            WHERE ps.parent_id = ? AND ps.status = 1 AND st.status = 1 AND (
                st.class_id IN (SELECT ac.class_id FROM assigned_classes ac WHERE ac.teacher_id = ?)
                OR st.class_id IN (SELECT CAST(s.class_id AS UNSIGNED) FROM subjects s WHERE s.status = 1
                    AND (s.assigned = ? OR EXISTS (SELECT 1 FROM assigned_subjects a WHERE a.subject_id = s.id AND a.teacher_id = ?))))
            LIMIT 1');
        $st->execute([$parentId, $staffId, $staffId, $staffId]);
        return (bool) $st->fetchColumn();
    }

    /**
     * The "Message Parent" page (academics in the staff, admin and management portals).
     * Reads parent_id (POST or GET), checks the sender may message them and, on
     * send_message, saves the message to the parent's portal inbox, emails / SMSes /
     * WhatsApps it if asked, logs it and redirects back (POST/redirect/GET).
     * $sender: ['type' => 'staff'|'admin'|'super-admin', 'id' => int, 'name' => string]
     * $teacherOnly: limit to parents of the sender's own pupils.
     * Returns ['parent' => row|null, 'flash' => ['type','message']|null, 'csrf' => token, 'typed' => fields|null].
     */
    function msg_parent_page(PDO $pdo, array $sender, bool $teacherOnly, string $school, string $mailFrom = ''): array
    {
        require_once __DIR__ . '/keep-message.php';
        keep_message_guard();
        $csrf = (string) ($_SESSION['csrf_token'] ?? '');
        $flash = $_SESSION['mp_flash'] ?? null;
        $typed = is_array($_SESSION['mp_typed'] ?? null) ? $_SESSION['mp_typed'] : null;
        unset($_SESSION['mp_flash'], $_SESSION['mp_typed']);
        $pid = (int) ($_POST['parent_id'] ?? $_GET['parent_id'] ?? 0);
        $parent = null;
        if ($pid > 0) {
            $st = $pdo->prepare('SELECT id, firstName, lastName, email, phoneNumber FROM parents WHERE id = ?');
            $st->execute([$pid]);
            $parent = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ($parent && $teacherOnly && !msg_teacher_has_parent($pdo, (int) $sender['id'], $pid)) {
            $parent = null;
            $flash = ['type' => 'danger', 'message' => 'You can only message parents of pupils in your classes or subjects.'];
        } elseif (!$parent && !$flash) {
            $flash = ['type' => 'warning', 'message' => 'Parent not found. Open a pupil from Manage Parents and choose Message.'];
        }
        require_once __DIR__ . '/message-send.php';
        $staffId = $teacherOnly ? (int) $sender['id'] : null;
        if (!$parent || !isset($_POST['send_message'])) {
            return ['parent' => $parent, 'flash' => $flash, 'csrf' => $csrf, 'sms' => sms_configured(), 'whatsapp' => wa_configured(),
                    // what was typed when the last try to this parent was refused, or null
                    'typed' => $typed && (int) ($typed['parent_id'] ?? 0) === $pid ? array_filter($typed, 'is_string') : null,
                    'children' => $parent ? msg_parents_children($pdo, [$pid], $staffId)[$pid] ?? [] : [],
                    'child' => (int) ($typed['about_child'] ?? (is_scalar($_GET['child'] ?? null) ? $_GET['child'] : 0)),
                    'phone' => $parent ? chan_phone((string) $parent['phoneNumber']) !== '' : false];
        }

        $back = function (string $type, string $msg) use ($pid) {
            if ($type !== 'success') { // not sent: the form comes back as it was typed
                $_SESSION['mp_typed'] = array_intersect_key($_POST, array_flip(['parent_id', 'about_child', 'subject', 'message', 'email', 'sms', 'whatsapp']));
            } else {
                keep_message_sent();
            }
            $_SESSION['mp_flash'] = ['type' => $type, 'message' => $msg];
            header('Location: message-parent.php?parent_id=' . $pid, true, 303);
            exit;
        };
        if ($csrf === '' || !hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            $back('danger', 'Your session expired. Please try again.');
        }
        $subject = trim(preg_replace('/[\r\n]+/', ' ', (string) ($_POST['subject'] ?? '')));
        $body = trim((string) ($_POST['message'] ?? ''));
        if ($subject === '' || $body === '') {
            $back('danger', 'Please add a subject and a message.');
        }
        $subject = mb_substr($subject, 0, 255);
        $body = mb_substr($body, 0, 10000);
        // Words in braces are filled in here too, as in a message to a class
        if (($bad = msg_unknown_error($subject . "\n" . $body, 'parents', 'Take the word out.')) !== '') {
            $back('danger', $bad);
        }
        if (msg_has_fields($subject . ' ' . $body)) {
            [$one] = msg_people_fields($pdo, 'parents', [['id' => $pid, 'name' => trim($parent['firstName'] . ' ' . $parent['lastName'])]], msg_parent_about($pdo, $pid, $staffId));
            $subject = mb_substr(msg_merge($subject, $one, $school), 0, 255);
            $body = msg_merge($body, $one, $school);
        }
        $wantEmail = !empty($_POST['email']);
        $wantSms = !empty($_POST['sms']);
        $wantWa = !empty($_POST['whatsapp']);
        // The parent's own Message settings (parent portal > Messages)
        $off = [];
        try {
            msg_ensure($pdo);
            $pf = $pdo->prepare('SELECT email, sms, whatsapp FROM parent_message_prefs WHERE parent_id = ?');
            $pf->execute([$pid]);
            if ($pr = $pf->fetch(PDO::FETCH_ASSOC)) {
                foreach (['email' => 'email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $k => $label) {
                    if (!(int) $pr[$k] && (($k === 'email' && $wantEmail) || ($k === 'sms' && $wantSms) || ($k === 'whatsapp' && $wantWa))) {
                        $off[] = $label;
                    }
                }
                $wantEmail = $wantEmail && (int) $pr['email'];
                $wantSms = $wantSms && (int) $pr['sms'];
                $wantWa = $wantWa && (int) $pr['whatsapp'];
            }
        } catch (PDOException $e) {
            error_log('message-parent prefs: ' . $e->getMessage());
        }
        $name = trim($parent['firstName'] . ' ' . $parent['lastName']);
        $from = trim((string) ($sender['name'] ?? '')) ?: $school;

        $logId = msg_log($pdo, $sender, 'parents', $subject, $body, $wantEmail ? ['email'] : [], 1);
        try {
            msg_to_parent_inbox($pdo, [$pid], $subject, $body, $from, $logId);
        } catch (PDOException $e) {
            error_log('message-parent inbox: ' . $e->getMessage());
            $back('danger', 'The message could not be saved. Please try again.');
        }
        $note = 'Message saved to ' . $name . "'s parent portal";
        if ($wantEmail) {
            $email = (string) $parent['email'];
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $note .= '; no email sent (no valid email address on file)';
            } else {
                require_once __DIR__ . '/message-send.php';
                [$mh, $mailBody] = msg_email_designed(is_array($GLOBALS['SCH'] ?? null) ? $GLOBALS['SCH'] : (function () use ($pdo) { require_once __DIR__ . '/school-info.php'; return school_info($pdo); })(), 'parents', $subject, $body, $name);
                $headers = ($mailFrom !== '' ? 'From: ' . $mailFrom . "\r\n" : '') . $mh;
                $ok = app_mail($email, $subject, $mailBody, $headers);
                msg_log_update($pdo, $logId, $ok ? 1 : 0, $ok ? 0 : 1);
                $note .= $ok ? ' and emailed' : '; the email could not be sent';
            }
        }
        if ($wantSms || $wantWa) {
            require_once __DIR__ . '/channels.php';
            @set_time_limit(120);
            $res = chan_send([['id' => $pid, 'name' => $name, 'phone' => (string) $parent['phoneNumber']]], [
                'sms' => $wantSms && sms_configured(), 'whatsapp' => $wantWa && wa_configured(), 'sms_style' => 'full',
                'school' => $school, 'subject' => $subject, 'body' => $body, 'link' => '',
            ]);
            msg_log_channels($pdo, $logId, $res);
            msg_deliveries_save($pdo, $logId, $res);
            if ($res['no_phone']) {
                $note .= '; no SMS/WhatsApp sent (no valid phone number on file)';
            } else {
                foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $k => $label) {
                    if ($res[$k]) {
                        $note .= $res[$k]['sent'] ? "; $label sent" : "; the $label could not be sent" . ($res[$k]['error'] !== '' ? ': ' . $res[$k]['error'] : '');
                    }
                }
            }
        }
        if ($off) {
            $note .= '; not sent by ' . implode(' or ', $off) . ' because the parent turned ' . (count($off) === 1 ? 'it' : 'them') . ' off';
        }
        $back('success', $note . '.');
        return [];
    }

    /** The HTML email every school message uses (all text escaped). */
    function msg_email_html(string $subject, string $content, string $name, string $school): string
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        return "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;background:#f4f4f4;color:#333'>"
            . "<div style='background:#fff;padding:20px;margin:20px auto;border-radius:8px;max-width:600px'>"
            . "<h2 style='text-align:center'>" . $e($subject) . '</h2>'
            . ($name !== '' ? '<p>Dear ' . $e($name) . ',</p>' : '')
            . '<p>' . nl2br($e($content)) . '</p>'
            . "<p style='margin-top:30px;border-top:1px solid #ddd;padding-top:15px;color:#666;text-align:center'>" . $e($school) . '</p>'
            . '</div></body></html>';
    }
}
