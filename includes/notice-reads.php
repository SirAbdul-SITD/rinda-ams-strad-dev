<?php
/**
 * Who has read a notice from the Notice Board, and sending it again.
 *
 *  notice_reads  one row for each person who opened the notice in their portal: the message, the notice in their bell,
 *                or School events. "Mark all as read" does not count.
 *  notice_sends  each time the notice went out. Its number (seq) is taken before anything is sent, so a double click
 *                or a second person cannot send it twice.
 *
 * Reads are kept from the day the tables were made (app_settings: notice_reads_since). A notice from before that day
 * says "not known", unless it was sent again since: then everybody who opened it since that day counts.
 */
require_once __DIR__ . '/message-send.php';

if (!function_exists('notice_reads_ensure')) {
    /** Make the tables. Only when a notice is posted or sent again: pages that show something work without them. */
    function notice_reads_ensure(PDO $pdo): bool
    {
        static $done = null;
        if ($done !== null) {
            return $done;
        }
        if (notice_reads_since($pdo) !== null) {
            return $done = true;
        }
        if ($pdo->inTransaction()) {
            return false;
        }
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS notice_sends (
                id INT AUTO_INCREMENT PRIMARY KEY,
                notice_id INT NOT NULL,
                audience VARCHAR(10) NOT NULL,
                seq INT NOT NULL,
                whom VARCHAR(10) NOT NULL DEFAULT 'all',
                people INT NOT NULL DEFAULT 0,
                ways VARCHAR(60) NOT NULL DEFAULT '',
                log_id INT NULL,
                sent_by VARCHAR(150) NOT NULL DEFAULT '',
                sent_at DATETIME NOT NULL,
                result VARCHAR(500) NOT NULL DEFAULT '',
                UNIQUE KEY uq_send (notice_id, audience, seq),
                KEY idx_log (log_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS notice_reads (
                notice_id INT NOT NULL,
                who VARCHAR(10) NOT NULL,
                user_id INT NOT NULL,
                read_at DATETIME NOT NULL,
                PRIMARY KEY (notice_id, who, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            require_once __DIR__ . '/admin-permissions.php';
            admin_perm_ensure($pdo);
            $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('notice_reads_since', NOW())");
            return $done = true;
        } catch (PDOException $e) {
            error_log('notice reads: ' . $e->getMessage());
            return $done = false;
        }
    }

    /** From when reads are kept (Y-m-d H:i:s), or null when they are not kept yet. */
    function notice_reads_since(PDO $pdo): ?string
    {
        try {
            $pdo->query('SELECT 1 FROM notice_reads LIMIT 0');
            $at = $pdo->query("SELECT value FROM app_settings WHERE name = 'notice_reads_since'")->fetchColumn();
            return $at ? (string) $at : null;
        } catch (PDOException $e) {
            return null; // no tables yet
        }
    }

    /** These people opened these notices. $who: 'parent' or 'staff'. Never stops the page it is called from. */
    function notice_read(PDO $pdo, string $who, int $userId, array $noticeIds): void
    {
        $noticeIds = array_values(array_unique(array_filter(array_map('intval', $noticeIds))));
        if (!$noticeIds || $userId <= 0) {
            return;
        }
        try {
            $st = $pdo->prepare('INSERT IGNORE INTO notice_reads (notice_id, who, user_id, read_at) SELECT id, ?, ?, NOW() FROM notices WHERE id IN (' . implode(',', $noticeIds) . ')');
            $st->execute([$who, $userId]);
        } catch (PDOException $e) {
            // reads are not kept yet
        }
    }

    /** A message was opened: was it a notice? */
    function notice_read_message(PDO $pdo, string $who, int $userId, int $logId): void
    {
        if ($logId <= 0) {
            return;
        }
        try {
            $st = $pdo->prepare('SELECT notice_id FROM notice_sends WHERE log_id = ?');
            $st->execute([$logId]);
            notice_read($pdo, $who, $userId, $st->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            // reads are not kept yet
        }
    }

    /** The line in a bell was opened (?news=notice12, or event7 for a notice made from the calendar). */
    function notice_read_news(PDO $pdo, string $who, int $userId, $ref): void
    {
        if (!is_string($ref) || !preg_match('/^(notice|event)(\d{1,9})$/D', $ref, $m)) {
            return;
        }
        $column = ['notice' => 'id', 'event' => 'event_id'][$m[1]];
        try {
            $st = $pdo->prepare("SELECT id FROM notices WHERE $column = ? AND " . ($who === 'staff' ? 'staffs' : 'parents') . ' = 1');
            $st->execute([(int) $m[2]]);
            notice_read($pdo, $who, $userId, $st->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            // an older database without event_id
        }
    }

    /** A parent opened School events, which shows every notice for parents that is on now or still to come. */
    function notice_read_events(PDO $pdo, int $parentId): void
    {
        try {
            notice_read($pdo, 'parent', $parentId, $pdo->query('SELECT id FROM notices WHERE parents = 1 AND COALESCE(end_date, start_date, DATE(date_posted)) >= CURDATE() LIMIT 200')->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            error_log('notice_read_events: ' . $e->getMessage());
        }
    }

    /** The notice is about to go out for the first time, or by one more way: keeps which message it was. For msg_dispatch 'on_log'. */
    function notice_send_note(PDO $pdo, int $noticeId, string $audience, array $ways, string $by, bool $inbox = true): ?callable
    {
        if (!notice_reads_ensure($pdo)) {
            return null;
        }
        return static function (int $logId, int $people) use ($pdo, $noticeId, $audience, $ways, $by, $inbox): void {
            try { // whom 'way': only by email, SMS or WhatsApp, not in the inbox again
                $pdo->prepare('INSERT INTO notice_sends (notice_id, audience, seq, whom, people, ways, log_id, sent_by, sent_at, result)
                    SELECT ?, ?, COALESCE(MAX(seq), 0) + 1, ?, ?, ?, ?, ?, NOW(), ? FROM notice_sends WHERE notice_id = ? AND audience = ?')
                    ->execute([$noticeId, $audience, $inbox ? 'all' : 'way', $people, implode(',', $ways), $logId ?: null, mb_substr($by, 0, 150), 'ok', $noticeId, $audience]);
            } catch (PDOException $e) {
                error_log('notice_send_note: ' . $e->getMessage());
            }
        };
    }

    /** Gone with the notice. */
    function notice_reads_forget(PDO $pdo, int $noticeId): void
    {
        foreach (['notice_reads', 'notice_sends'] as $table) {
            try {
                $pdo->prepare("DELETE FROM $table WHERE notice_id = ?")->execute([$noticeId]);
            } catch (PDOException $e) {
                // reads are not kept yet
            }
        }
    }

    /** Each time this notice went out to one group, newest first. */
    function notice_sends_of(PDO $pdo, int $noticeId, string $audience): array
    {
        try {
            $st = $pdo->prepare('SELECT * FROM notice_sends WHERE notice_id = ? AND audience = ? ORDER BY seq DESC');
            $st->execute([$noticeId, $audience]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * From when the reads of this notice are known, or null for "not known". $n: a row of notices.
     * Posted since reads are kept: from the start. Older and sent again: from the first time it was sent again.
     */
    function notice_known_from(PDO $pdo, array $n, string $audience): ?string
    {
        static $since = false;
        if ($since === false) {
            $since = notice_reads_since($pdo);
        }
        if ($since === null) {
            return null;
        }
        if (strtotime((string) $n['date_posted']) >= strtotime($since)) {
            return (string) $n['date_posted'];
        }
        try {
            // Only one that went into their inbox again: a notice that was only emailed cannot be followed.
            $st = $pdo->prepare("SELECT MIN(sent_at) FROM notice_sends WHERE notice_id = ? AND audience = ? AND whom <> 'way'");
            $st->execute([(int) $n['id'], $audience]);
            return $st->fetchColumn() ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Who gets this notice in one group ('parents' or 'staff') and whether they opened it:
     * [person id => id, name, email, phone, read (time or null), portal (can this person sign in?)].
     */
    function notice_readers(PDO $pdo, array $n, string $audience): array
    {
        $out = [];
        foreach (message_recipients($pdo, $audience) as $p) {
            $out[(int) $p['id']] = ['read' => null, 'portal' => true] + $p;
        }
        if ($audience === 'staff') { // only teachers and office staff have a portal
            foreach ($pdo->query('SELECT id FROM staffs WHERE status = 1 AND NOT (COALESCE(privilege, 0) = 3 OR COALESCE(admin, 0) = 1)')->fetchAll(PDO::FETCH_COLUMN) as $id) {
                if (isset($out[(int) $id])) {
                    $out[(int) $id]['portal'] = false;
                }
            }
        }
        $from = notice_known_from($pdo, $n, $audience);
        if ($from !== null) {
            // Also who opened an older notice before it was sent again: a second opening does not change the row.
            $st = $pdo->prepare('SELECT user_id, read_at FROM notice_reads WHERE notice_id = ? AND who = ?');
            $st->execute([(int) $n['id'], $audience === 'parents' ? 'parent' : 'staff']);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if (isset($out[(int) $r['user_id']])) {
                    $out[(int) $r['user_id']]['read'] = (string) $r['read_at'];
                }
            }
        }
        return $out;
    }

    /** For the Notice Board: [notice id => ['parents' => 12 or null (not known), 'staff' => ...]] and how many people there are. */
    function notice_read_counts(PDO $pdo, array $notices): array
    {
        $people = [];
        $reads = [];
        foreach (['parents' => 'parent', 'staff' => 'staff'] as $audience => $who) {
            $people[$audience] = array_fill_keys(array_map('intval', array_column(message_recipients($pdo, $audience), 'id')), true);
            try {
                $st = $pdo->prepare('SELECT notice_id, user_id FROM notice_reads WHERE who = ?');
                $st->execute([$who]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if (isset($people[$audience][(int) $r['user_id']])) {
                        $reads[$audience][(int) $r['notice_id']] = ($reads[$audience][(int) $r['notice_id']] ?? 0) + 1;
                    }
                }
            } catch (PDOException $e) {
                // reads are not kept yet
            }
        }
        $out = [];
        foreach ($notices as $n) {
            foreach (['parents' => 'parents', 'staff' => 'staffs'] as $audience => $column) {
                if ($n[$column]) {
                    $from = notice_known_from($pdo, $n, $audience);
                    $out[(int) $n['id']][$audience] = $from === null ? null : ($reads[$audience][(int) $n['id']] ?? 0);
                }
            }
        }
        return ['read' => $out, 'people' => array_map('count', $people)];
    }

    /**
     * Send a notice again. $whom: 'all' or 'unread'. $seq: the number of times it had gone out when the page was opened.
     * The rules are those of every school message: the inbox always, a parent's own choice of email, SMS and WhatsApp,
     * and no SMS when the credit is too low. Returns [kind for the alert, what to say].
     */
    function notice_send_again(PDO $pdo, array $SCH, array $n, string $audience, string $whom, array $channels, int $seq, array $sender): array
    {
        $id = (int) $n['id'];
        $group = $audience === 'parents' ? 'parents' : 'staff';
        if (!notice_reads_ensure($pdo)) {
            return ['danger', 'The notice could not be sent again. Please try again.'];
        }
        $subject = (string) ($n['subject'] ?: $n['title']);
        $body = trim((string) $n['content']);
        if ($body === '') { // a calendar event with only a name: say what it is and when
            $day = static fn($d): string => date('D j M Y', strtotime((string) $d));
            $body = $n['title'] . ($n['start_date'] ? ': ' . $day($n['start_date']) . ($n['end_date'] && $n['end_date'] !== $n['start_date'] ? ' to ' . $day($n['end_date']) : '') : '') . '.';
        }
        if (($bad = msg_unknown_error($subject . "\n" . $body, $audience, 'Change the notice first.')) !== '') {
            return ['danger', $bad];
        }
        $ids = null;
        if ($whom === 'unread') {
            if (notice_known_from($pdo, $n, $audience) === null) {
                return ['danger', 'It is not known who read this notice, so it can only be sent to everyone.'];
            }
            $ids = array_keys(array_filter(notice_readers($pdo, $n, $audience), static fn($p) => $p['read'] === null));
            if (!$ids) {
                return ['info', "All $group have read this notice. Nothing was sent."];
            }
        }
        $skipped = [];
        foreach (['whatsapp' => ['WhatsApp', wa_configured()], 'sms' => ['SMS', sms_configured()]] as $ch => [$label, $ready]) {
            if (in_array($ch, $channels, true) && !$ready) {
                $channels = array_values(array_diff($channels, [$ch]));
                $skipped[] = "$label not sent: it is not set up yet in Settings > SMS & WhatsApp";
            }
        }
        // Take the next number first: the second of two clicks, or of two people, finds it taken.
        try {
            $pdo->prepare('INSERT INTO notice_sends (notice_id, audience, seq, whom, ways, sent_by, sent_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$id, $audience, $seq + 1, $whom, implode(',', $channels), mb_substr((string) $sender['name'], 0, 150)]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() !== '23000') {
                error_log('notice_send_again: ' . $e->getMessage());
                return ['danger', 'The notice could not be sent again. Please try again.'];
            }
            $last = notice_sends_of($pdo, $id, $audience)[0] ?? [];
            return ['info', 'This notice was sent again just now' . ($last ? ' (' . date('j M Y, g:ia', strtotime((string) $last['sent_at'])) . ($last['sent_by'] !== '' ? ' by ' . $last['sent_by'] : '') . ')' : '') . '. It was not sent twice.'];
        }
        $sendId = (int) $pdo->lastInsertId();
        ignore_user_abort(true); // closing the page must not stop it halfway
        $res = ['ok' => false, 'message' => '', 'log_id' => 0, 'code' => ''];
        try {
            $r = ['audience' => $audience, 'ids' => $ids, 'subject' => $subject, 'body' => $body, 'channels' => $channels, 'sms_style' => 'short',
                'push' => ['School notice', 'The school sent you a notice again. Open the app to read it.', 'school_notice'],
                'on_log' => static function (int $logId, int $people) use ($pdo, $sendId): void {
                    $pdo->prepare('UPDATE notice_sends SET log_id = ?, people = ? WHERE id = ?')->execute([$logId ?: null, $people, $sendId]);
                }];
            $res = msg_dispatch($pdo, $r, $sender, $SCH);
            if (!$res['ok'] && $res['code'] === 'low_balance') { // not enough SMS credit: everything else goes, as with a new notice
                $skipped[] = preg_replace('/ Top up.*$/', '', $res['message']) . ' SMS was not sent';
                $r['channels'] = array_values(array_diff($channels, ['sms']));
                $pdo->prepare('UPDATE notice_sends SET ways = ? WHERE id = ?')->execute([implode(',', $r['channels']), $sendId]);
                $res = msg_dispatch($pdo, $r, $sender, $SCH);
            }
        } catch (Throwable $e) {
            error_log('notice_send_again: ' . $e->getMessage());
        }
        if (!$res['log_id'] && !$res['ok']) { // nothing left the school: the number is free again
            $pdo->prepare('DELETE FROM notice_sends WHERE id = ? AND log_id IS NULL')->execute([$sendId]);
            return ['danger', $res['message'] !== '' ? $res['message'] : 'The notice could not be sent again. Please try again.'];
        }
        $said = ucfirst((string) preg_replace('/^Message (sent|not sent): /', '', rtrim($res['message'], '.'))) . ($skipped ? ' (' . implode('; ', $skipped) . ')' : '') . '.';
        $pdo->prepare('UPDATE notice_sends SET result = ? WHERE id = ?')->execute([mb_substr($said, 0, 500), $sendId]);
        return [$res['ok'] ? 'success' : 'warning', ($res['ok'] ? 'Sent again. ' : 'Not sent. ') . $said];
    }
}
