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

    // Convert checkboxes to booleans (1 or 0)
    $notifyParents = isset($_POST['toggleParents']) ? 1 : 0;
    $notifyParentsEmail = isset($_POST['parentEmail']) ? 1 : 0;
    $notifyParentsWhatsApp = isset($_POST['parentWhatsApp']) ? 1 : 0;
    $notifyParentsSMS = isset($_POST['parentSMS']) ? 1 : 0;

    $notifyStaff = isset($_POST['toggleStaffs']) ? 1 : 0;
    $notifyStaffEmail = isset($_POST['staffEmail']) ? 1 : 0;
    $notifyStaffWhatsApp = isset($_POST['staffWhatsApp']) ? 1 : 0;
    $notifyStaffSMS = isset($_POST['staffSMS']) ? 1 : 0;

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

    require_once __DIR__ . '/../../includes/message-send.php';
    $now = static function (int $id) use ($pdo): array {
        $st = $pdo->prepare('SELECT title, content, start_date, end_date, students, parents, staffs FROM notices WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: [];
    };
    $to = static fn(array $n): array => array_keys(array_filter(array_intersect_key($n, ['students' => 1, 'parents' => 1, 'staffs' => 1])));
    $over = ($endDate ?? date('Y-m-d', strtotime($startDate . ' +7 days'))) < date('Y-m-d');
    $newText = 'There is a new notice from the school. Open the app to read it.';

    if ($id > 0) {
        $was = $now($id);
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
            $words = static fn(array $n): array => array_diff_key($n, ['students' => 1, 'parents' => 1, 'staffs' => 1]);
            if ($words($was) !== $words($is)) {
                msg_tell_school($pdo, 'school_notice', array_intersect($to($is), $to($was)), 'School notice changed', [$text, 'A notice from the school was changed. Open the app to read it.'], 'notice' . $id);
            }
        }
        echo json_encode(['success' => true, 'message' => 'Notice updated.']);
        exit;
    }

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
    $forStudents($newId);
    if (!$over) { // parents and staff get it in their inbox, below
        msg_tell_school($pdo, 'school_notice', array_intersect(['students'], $to($now($newId))), 'School notice', [trim($subject . ': ' . $content), $newText], 'notice' . $newId);
    }
    $response = ['success' => true, 'message' => 'Notice added successfully!'];

    // Notify the chosen groups through the school's one sender (as Messages > compose):
    // portal inbox always, plus the ticked channels (email, WhatsApp, SMS). Each parent's
    // own channel settings are respected and the send is listed under Messages > Sent.
    $SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
    $sender = ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) ($full_name ?: 'Admin')];
    $groups = [
        'parents' => [$notifyParents, $notifyParentsEmail, $notifyParentsWhatsApp, $notifyParentsSMS],
        'staff' => [$notifyStaff, $notifyStaffEmail, $notifyStaffWhatsApp, $notifyStaffSMS],
    ];
    $notes = [];
    foreach ($groups as $audience => [$on, $email, $whatsapp, $sms]) {
        if (!$on) {
            continue;
        }
        $channels = array_keys(array_filter(['email' => $email, 'whatsapp' => $whatsapp, 'sms' => $sms]));
        $skipped = [];
        if (in_array('whatsapp', $channels, true) && !wa_configured()) {
            $channels = array_values(array_diff($channels, ['whatsapp']));
            $skipped[] = 'WhatsApp not sent: it is not set up yet in Settings > SMS & WhatsApp';
        }
        if (in_array('sms', $channels, true) && !sms_configured()) {
            $channels = array_values(array_diff($channels, ['sms']));
            $skipped[] = 'SMS not sent: it is not set up yet in Settings > SMS & WhatsApp';
        }
        $req = ['audience' => $audience, 'ids' => null, 'subject' => $subject, 'body' => $content,
                'channels' => $channels, 'sms_style' => 'short',
                'push' => ['School notice', $newText, 'school_notice']];
        $res = msg_dispatch($pdo, $req, $sender, $SCH);
        if (!$res['ok'] && $res['code'] === 'low_balance') {
            // Not enough SMS credit: send everything else, and say so.
            $skipped[] = preg_replace('/ Top up.*$/', '', $res['message']) . ' SMS was not sent';
            $req['channels'] = array_values(array_diff($channels, ['sms']));
            $res = msg_dispatch($pdo, $req, $sender, $SCH);
        }
        $label = $audience === 'parents' ? 'Parents' : 'Staff';
        $notes[] = $label . ': ' . preg_replace('/^Message (sent|not sent): /', '', rtrim($res['message'], '.'))
            . ($skipped ? ' (' . implode('; ', $skipped) . ')' : '');
    }
    if ($notes) {
        $response['message'] .= ' ' . implode('. ', $notes) . '.';
    }

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('add-notice.php: ' . $e->getMessage());
        $e = new Exception('Something went wrong. Please try again.');
    }
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
