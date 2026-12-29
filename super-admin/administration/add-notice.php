<?php
require_once '../settings.php'; // your PDO connection
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../messages/messaging.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Unknown error occurred'];

try {
    // Sanitize inputs
    $subject = trim($_POST['subject'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $startDate = $_POST['start_date'] ?? null;
    $endDate = ($_POST['end_date'] ?? '') !== '' ? $_POST['end_date'] : null;

    if (empty($subject) || empty($content) || empty($startDate)) {
        throw new Exception("Subject, content, and start date are required.");
    }

    foreach (array_filter([$startDate, $endDate]) as $d) {
        $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
        if (!$dt || $dt->format('Y-m-d') !== $d) {
            throw new Exception('Please choose valid dates.');
        }
    }
    if ($endDate !== null && $endDate < $startDate) {
        throw new Exception('The end date is before the start date.');
    }

    // Convert checkboxes to booleans (1 or 0). A way of sending counts only with its group on.
    $notifyParents = isset($_POST['toggleParents']) ? 1 : 0;
    $notifyParentsEmail = $notifyParents && isset($_POST['parentEmail']) ? 1 : 0;
    $notifyParentsWhatsApp = $notifyParents && isset($_POST['parentWhatsApp']) ? 1 : 0;
    $notifyParentsSMS = $notifyParents && isset($_POST['parentSMS']) ? 1 : 0;

    $notifyStaff = isset($_POST['toggleStaffs']) ? 1 : 0;
    $notifyStaffEmail = $notifyStaff && isset($_POST['staffEmail']) ? 1 : 0;
    $notifyStaffWhatsApp = $notifyStaff && isset($_POST['staffWhatsApp']) ? 1 : 0;
    $notifyStaffSMS = $notifyStaff && isset($_POST['staffSMS']) ? 1 : 0;

    $id = (int) ($_POST['id'] ?? 0);
    $flags = [
        'notify_parents' => $notifyParents,
        'notify_parents_email' => $notifyParentsEmail,
        'notify_parents_whatsapp' => $notifyParentsWhatsApp,
        'notify_parents_sms' => $notifyParentsSMS,
        'notify_staff' => $notifyStaff,
        'notify_staff_email' => $notifyStaffEmail,
        'notify_staff_whatsapp' => $notifyStaffWhatsApp,
        'notify_staff_sms' => $notifyStaffSMS,
    ];

    // Asked only while the student portal is on; otherwise the notice's value stays as it is.
    $forStudents = static function (int $id) use ($pdo): void {
        if (isset($_POST['studentsAsked'])) {
            $pdo->prepare('UPDATE notices SET students = ? WHERE id = ?')->execute([isset($_POST['toggleStudents']) ? 1 : 0, $id]);
        }
    };

    require_once __DIR__ . '/../../includes/notice-reads.php';
    $now = static function (int $id) use ($pdo): array {
        $st = $pdo->prepare('SELECT title, content, start_date, end_date, students, parents, staffs FROM notices WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: [];
    };
    $to = static fn(array $n): array => array_keys(array_filter(array_intersect_key($n, ['students' => 1, 'parents' => 1, 'staffs' => 1])));
    $over = ($endDate ?? date('Y-m-d', strtotime($startDate . ' +7 days'))) < date('Y-m-d');
    $askStudents = isset($_POST['studentsAsked']);
    $was = $id > 0 ? $now($id) : [];
    if ($id > 0 && !$was) {
        throw new Exception('That notice no longer exists. Reload the page.');
    }
    // An old notice that nobody could see may still be corrected; a new one, or one that had readers, needs a reader.
    $forWhom = $notifyParents || $notifyStaff || ($askStudents ? isset($_POST['toggleStudents']) : !empty($was['students']));
    if (!$forWhom && ($id === 0 || $to($was))) {
        throw new Exception('Choose who can see this notice: parents, staff' . ($askStudents ? ' or students.' : ' or both.'));
    }
    $before = $was ? $pdo->query('SELECT ' . implode(', ', array_keys($flags)) . ' FROM notices WHERE id = ' . $id)->fetch(PDO::FETCH_ASSOC) : [];
    $ways = [
        'parents' => ['email' => $notifyParentsEmail, 'whatsapp' => $notifyParentsWhatsApp, 'sms' => $notifyParentsSMS],
        'staff' => ['email' => $notifyStaffEmail, 'whatsapp' => $notifyStaffWhatsApp, 'sms' => $notifyStaffSMS],
    ];
    // Ways that are ticked just now are sent once; saving again without a new tick sends nothing.
    $new = $ways;
    foreach ($was ? $new : [] as $audience => $list) {
        foreach ($list as $ch => $on) {
            $new[$audience][$ch] = $on && !($before["notify_$audience"] && $before["notify_{$audience}_$ch"]) ? 1 : 0;
        }
    }
    // Words in braces: refused when they are new here or are about to be sent.
    $plain = static fn(string $t): string => str_replace("\r", '', $t);
    if (!$was || $was['title'] !== $subject || $plain($was['content']) !== $plain($content) || array_filter(array_merge(...array_values($new)))) {
        foreach (['parents' => $notifyParents, 'staff' => $notifyStaff] as $audience => $on) {
            if ($on && ($bad = msg_unknown_error($subject . "\n" . $content, $audience, 'Take the word out.')) !== '') {
                throw new Exception($bad);
            }
        }
    }

    /**
     * Notify the chosen groups through the school's one sender (as Messages > compose), on the ways given.
     * Each parent's own channel settings are respected and the send is listed under Messages > Sent.
     * $inbox: also put it in the portal inbox (only when the notice is first added).
     * A way that reached nobody (not set up, no credit) is switched off again on the notice, so it can be ticked later.
     * Returns what to tell the person, one line for each group.
     */
    $sendWays = static function (int $id, array $groups, array $ways, bool $inbox) use ($pdo, $SCH, $school_name, $user_id, $full_name, $subject, $content): array {
        $SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
        $sender = ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) ($full_name ?: 'Admin')];
        $posted = $pdo->query('SELECT date_posted FROM notices WHERE id = ' . $id)->fetchColumn();
        $label = ['email' => 'email', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS'];
        $count = ['email' => 'emailed', 'whatsapp' => 'wa_sent', 'sms' => 'sms_sent'];
        $notes = [];
        foreach ($groups as $audience => $on) {
            $channels = array_keys(array_filter($ways[$audience]));
            if (!$on || (!$inbox && !$channels)) {
                continue;
            }
            $asked = $channels;
            $skipped = $already = [];
            if (!$inbox) { // these very words went out this way already (ticked, unticked, ticked again): not twice
                foreach ($channels as $ch) {
                    $st = $pdo->prepare("SELECT MAX(created_at) FROM message_log WHERE audience = ? AND subject = ? AND REPLACE(body, CHAR(13), '') = ? AND {$count[$ch]} > 0 AND created_at >= ?");
                    $st->execute([$audience, $subject, str_replace("\r", '', $content), $posted ?: '2000-01-01']);
                    if ($at = $st->fetchColumn()) {
                        $already[] = $ch;
                        $skipped[] = 'not sent by ' . $label[$ch] . ' again: it went out on ' . date('j M Y', strtotime((string) $at));
                    }
                }
                $channels = array_values(array_diff($channels, $already));
            }
            if (in_array('whatsapp', $channels, true) && !wa_configured()) {
                $channels = array_values(array_diff($channels, ['whatsapp']));
                $skipped[] = 'WhatsApp not sent: it is not set up yet in Settings > SMS & WhatsApp';
            }
            if (in_array('sms', $channels, true) && !sms_configured()) {
                $channels = array_values(array_diff($channels, ['sms']));
                $skipped[] = 'SMS not sent: it is not set up yet in Settings > SMS & WhatsApp';
            }
            $res = ['ok' => false, 'message' => '', 'log_id' => 0, 'code' => ''];
            if ($channels || $inbox) {
                $req = ['audience' => $audience, 'ids' => null, 'subject' => $subject, 'body' => $content,
                        'channels' => $channels, 'sms_style' => 'short', 'no_inbox' => !$inbox,
                        'push' => ['School notice', 'There is a new notice from the school. Open the app to read it.', 'school_notice']];
                // Which message it is, so that opening it counts as reading the notice (includes/notice-reads.php)
                $req['on_log'] = notice_send_note($pdo, $id, $audience, $channels, $sender['name'], $inbox);
                $res = msg_dispatch($pdo, $req, $sender, $SCH);
                if (!$res['ok'] && $res['code'] === 'low_balance') {
                    // Not enough SMS credit: send everything else, and say so.
                    $skipped[] = preg_replace('/ Top up.*$/', '', $res['message']) . ' SMS was not sent';
                    $req['channels'] = array_values(array_diff($channels, ['sms']));
                    $req['on_log'] = notice_send_note($pdo, $id, $audience, $req['channels'], $sender['name'], $inbox);
                    $res = $req['channels'] || $inbox ? msg_dispatch($pdo, $req, $sender, $SCH) : ['message' => ''] + $res;
                }
            }
            $sent = $already;
            if ($res['log_id']) {
                $row = $pdo->query('SELECT emailed, wa_sent, sms_sent FROM message_log WHERE id = ' . (int) $res['log_id'])->fetch(PDO::FETCH_ASSOC) ?: [];
                foreach ($asked as $ch) {
                    if ((int) ($row[$count[$ch]] ?? 0) > 0) {
                        $sent[] = $ch;
                    }
                }
            }
            foreach (array_diff($asked, $sent) as $ch) {
                $pdo->prepare("UPDATE notices SET notify_{$audience}_$ch = 0 WHERE id = ?")->execute([$id]);
            }
            $said = preg_replace('/^Message (sent|not sent): /', '', rtrim($res['message'], '.'));
            $notes[] = ($audience === 'parents' ? 'Parents' : 'Staff') . ': '
                . ($said !== '' ? $said . ($skipped ? ' (' . implode('; ', $skipped) . ')' : '') : implode('; ', $skipped));
        }
        return $notes;
    };
    $newText = 'There is a new notice from the school. Open the app to read it.';

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE notices SET title = :title, subject = :subject, content = :content,
            start_date = :start_date, end_date = :end_date, parents = :audience_parents, staffs = :audience_staffs,
            notify_parents = :notify_parents, notify_parents_email = :notify_parents_email,
            notify_parents_whatsapp = :notify_parents_whatsapp, notify_parents_sms = :notify_parents_sms,
            notify_staff = :notify_staff, notify_staff_email = :notify_staff_email,
            notify_staff_whatsapp = :notify_staff_whatsapp, notify_staff_sms = :notify_staff_sms
            WHERE id = :id');
        $stmt->execute(['title' => $subject, 'subject' => $subject, 'content' => $content,
            'start_date' => $startDate, 'end_date' => $endDate, 'audience_parents' => $notifyParents,
            'audience_staffs' => $notifyStaff, 'id' => $id] + $flags);
        $forStudents($id);
        // A notice made from a calendar event: keep the event the same.
        try {
            $pdo->prepare('UPDATE academic_calendar c INNER JOIN notices n ON n.event_id = c.id
                SET c.title = n.title, c.subject = n.subject, c.description = n.content, c.start_date = n.start_date, c.end_date = n.end_date
                WHERE n.id = ?')->execute([$id]);
        } catch (PDOException $e) { // the notice itself is saved
            error_log('add-notice.php calendar: ' . $e->getMessage());
        }
        // Tell people again only when the words or the dates changed; people it is new to always hear of it.
        $is = $now($id);
        if ($was && $is) {
            require_once __DIR__ . '/../../includes/notices.php';
            notice_withdraw($pdo, 'school_notice', 'notice' . $id, array_diff($to($was), $to($is)));
        }
        if ($was && $is && !$over) {
            $text = trim($subject . ': ' . $content);
            msg_tell_school($pdo, 'school_notice', array_diff($to($is), $to($was)), 'School notice', [$text, $newText], 'notice' . $id);
            $words = static fn(array $n): array => ['content' => $plain((string) $n['content'])] + array_diff_key($n, ['students' => 1, 'parents' => 1, 'staffs' => 1]);
            if ($words($was) !== $words($is)) {
                msg_tell_school($pdo, 'school_notice', array_intersect($to($is), $to($was)), 'School notice changed', [$text, 'A notice from the school was changed. Open the app to read it.'], 'notice' . $id);
            }
        }
        $notes = $sendWays($id, ['parents' => $notifyParents, 'staff' => $notifyStaff], $new, false);
        $_SESSION['notice_flash'] = 'Notice updated.' . ($notes ? ' ' . implode('. ', $notes) . '.' : ' No email, WhatsApp or SMS was sent.');
        echo json_encode(['success' => true, 'message' => $_SESSION['notice_flash']]);
        exit;
    }

    // The same notice sent twice by a double press, or again because emailing everybody took too long for the browser: keep the first, tell people once.
    $st = $pdo->prepare('SELECT 1 FROM notices WHERE subject = ? AND content = ? AND start_date = ? AND date_posted > NOW() - INTERVAL 60 MINUTE LIMIT 1');
    $st->execute([$subject, $content, $startDate]);
    if ($st->fetchColumn()) {
        $_SESSION['notice_flash'] = 'This notice was already added in the last hour. It was not added or sent again.';
        echo json_encode(['success' => true, 'message' => $_SESSION['notice_flash']]);
        exit;
    }

    notice_reads_ensure($pdo); // before the notice, so that its readers are known from the start
    // Prepare SQL insert
    $stmt = $pdo->prepare("
        INSERT INTO notices (
            title, subject, content, start_date, end_date, posted_by, parents, staffs,
            notify_parents, notify_parents_email, notify_parents_whatsapp, notify_parents_sms,
            notify_staff, notify_staff_email, notify_staff_whatsapp, notify_staff_sms
        ) VALUES (
            :title, :subject, :content, :start_date, :end_date, :posted_by, :audience_parents, :audience_staffs,
            :notify_parents, :notify_parents_email, :notify_parents_whatsapp, :notify_parents_sms,
            :notify_staff, :notify_staff_email, :notify_staff_whatsapp, :notify_staff_sms
        )
    ");

    $stmt->execute([
        'title' => $subject,
        'subject' => $subject,
        'posted_by' => $full_name ?: 'Admin',
        'audience_parents' => $notifyParents,
        'audience_staffs' => $notifyStaff,
        'content' => $content,
        'start_date' => $startDate,
        'end_date' => $endDate ?: null,
        'notify_parents' => $notifyParents,
        'notify_parents_email' => $notifyParentsEmail,
        'notify_parents_whatsapp' => $notifyParentsWhatsApp,
        'notify_parents_sms' => $notifyParentsSMS,
        'notify_staff' => $notifyStaff,
        'notify_staff_email' => $notifyStaffEmail,
        'notify_staff_whatsapp' => $notifyStaffWhatsApp,
        'notify_staff_sms' => $notifyStaffSMS,
    ]);

    $newId = (int) $pdo->lastInsertId();
    notice_reads_forget($pdo, $newId); // an older database can give the number of a deleted notice again
    $forStudents($newId);
    if (!$over) { // parents and staff get it in their inbox, below
        msg_tell_school($pdo, 'school_notice', array_intersect(['students'], $to($now($newId))), 'School notice', [trim($subject . ': ' . $content), $newText], 'notice' . $newId);
    }
    $response = ['success' => true, 'message' => 'Notice added successfully!'];

    $notes = $sendWays($newId, ['parents' => $notifyParents, 'staff' => $notifyStaff], $ways, true);
    if ($notes) {
        $response['message'] .= ' ' . implode('. ', $notes) . '.';
    }
    $_SESSION['notice_flash'] = $response['message'];

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('add-notice.php: ' . $e->getMessage());
        $e = new Exception('Something went wrong. Please try again.');
    }
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
