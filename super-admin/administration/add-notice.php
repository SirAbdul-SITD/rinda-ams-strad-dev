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

    $response = ['success' => true, 'message' => 'Notice added successfully!'];

    // Notify the chosen groups: email now, staff also in their portal inbox;
    // WhatsApp/SMS are recorded for the gateway (as in Messages).
    $sent = [];
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $body = fn($name) => '<p>Dear ' . htmlspecialchars((string) $name) . ',</p><p>'
        . nl2br(htmlspecialchars($content)) . '</p><p style="color:#666">' . htmlspecialchars($school_name ?: 'School') . '</p>';
    $groups = [
        'parents' => [$notifyParents, $notifyParentsEmail, $notifyParentsWhatsApp, $notifyParentsSMS],
        'staff' => [$notifyStaff, $notifyStaffEmail, $notifyStaffWhatsApp, $notifyStaffSMS],
    ];
    foreach ($groups as $audience => [$on, $email, $whatsapp, $sms]) {
        if (!$on) {
            continue;
        }
        try {
            $people = message_recipients($pdo, $audience);
        } catch (PDOException $e) {
            error_log('add-notice recipients: ' . $e->getMessage());
            continue;
        }
        $emailed = 0;
        if ($audience === 'staff') {
            $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, ?, 0)');
            foreach ($people as $p) {
                $ins->execute([(int) $p['id'], $subject, $content, $email]);
            }
        }
        if ($email) {
            foreach ($people as $p) {
                if (!empty($p['email']) && filter_var($p['email'], FILTER_VALIDATE_EMAIL)
                    && app_mail((string) $p['email'], $subject, $body($p['name']), $headers)) {
                    $emailed++;
                }
            }
        }
        if ($whatsapp || $sms) {
            error_log("Notice '$subject': WhatsApp/SMS pending for " . count($people) . " $audience");
        }
        $sent[] = count($people) . " $audience" . ($email ? " ($emailed emailed)" : '');
    }
    if ($sent) {
        $response['message'] .= ' Notified ' . implode(' and ', $sent) . '.';
    }

} catch (Exception $e) {
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
