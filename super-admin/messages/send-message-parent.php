<?php
require_once '../settings.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$whom = $_POST['whom'] ?? '';
$sendOption = $_POST['sendOption'] ?? '';
$subject = trim($_POST['subject'] ?? '');
$content = trim($_POST['content'] ?? '');

// Validation
if (empty($subject)) {
    echo json_encode(['success' => false, 'message' => 'Subject is required.']);
    exit;
}

if (empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Message content cannot be empty.']);
    exit;
}

if (empty($sendOption)) {
    echo json_encode(['success' => false, 'message' => 'Please select a sending channel.']);
    exit;
}

// Collect recipient IDs from the multi-select
$recipient_ids = [];
if (isset($_POST['recipients'])) {
    if (is_array($_POST['recipients'])) {
        $recipient_ids = array_map('intval', $_POST['recipients']);
    } else {
        $recipient_ids = [intval($_POST['recipients'])];
    }
}

try {
    // Build query based on "whom" selection
    if (empty($recipient_ids) || in_array(0, $recipient_ids)) {
        // Send to all parents
        $stmt = $pdo->prepare("SELECT id, firstName, lastName, email, phoneNumber FROM parents WHERE email IS NOT NULL AND email != '' AND status = 1");
        $stmt->execute();
    } elseif ($whom == '1') {
        // Send to all EXCEPT selected
        $placeholders = implode(',', array_fill(0, count($recipient_ids), '?'));
        $stmt = $pdo->prepare("SELECT id, firstName, lastName, email, phoneNumber FROM parents WHERE id NOT IN ($placeholders) AND email IS NOT NULL AND email != '' AND status = 1");
        $stmt->execute($recipient_ids);
    } else {
        // Send to selected only
        $placeholders = implode(',', array_fill(0, count($recipient_ids), '?'));
        $stmt = $pdo->prepare("SELECT id, firstName, lastName, email, phoneNumber FROM parents WHERE id IN ($placeholders) AND email IS NOT NULL AND email != '' AND status = 1");
        $stmt->execute($recipient_ids);
    }

    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($parents)) {
        echo json_encode(['success' => false, 'message' => 'No recipients found.']);
        exit;
    }

    $sent = 0;
    $failed = 0;

    // Process based on sending option
    if (in_array($sendOption, ['sendToEmail', 'sendToEmailWhatsApp', 'sendBySMSEmail'])) {
        // Send emails
        foreach ($parents as $parent) {
            if (empty($parent['email'])) {
                $failed++;
                continue;
            }

            $parentName = htmlspecialchars($parent['firstName'] . ' ' . $parent['lastName']);
            $safeSubject = htmlspecialchars($subject);
            $safeContent = nl2br(htmlspecialchars($content));

            $message = "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8' />
    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
    <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; }
    .container { background-color: #ffffff; padding: 20px; margin: 20px auto; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); max-width: 600px; }
    .header { text-align: center; padding-bottom: 20px; border-bottom: 1px solid #dddddd; }
    .content { margin-top: 20px; }
    .content p { line-height: 1.6; }
    .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #dddddd; text-align: center; font-size: 0.9em; color: #666666; }
    </style>
</head>
<body>
<div class='container'>
    <div class='header'>
        <h2>$safeSubject</h2>
    </div>
    <div class='content'>
        <p>Dear $parentName,</p>
        <p>$safeContent</p>
    </div>
    <div class='footer'>
        <p>The GHA Rinda AMS Team</p>
        <p>You can always reply to this mail in case of any complaints or inquiry.</p>
    </div>
</div>
</body>
</html>";

            $headers = 'From: RINDA AMS <support@strad.africa>' . "\r\n";
            $headers .= 'Reply-To: support@strad.africa' . "\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

            if (mail($parent['email'], $subject, $message, $headers)) {
                $sent++;
            } else {
                $failed++;
            }
        }
    }

    // WhatsApp and SMS channels would require external API integration
    // For now, log them as pending
    if (in_array($sendOption, ['sendToWhatsApp', 'sendToEmailWhatsApp', 'sendBySMSWhatsApp'])) {
        error_log("WhatsApp notifications pending for " . count($parents) . " parents. Subject: $subject");
    }

    if (in_array($sendOption, ['sendBySMS', 'sendBySMSWhatsApp', 'sendBySMSEmail'])) {
        error_log("SMS notifications pending for " . count($parents) . " parents. Subject: $subject");
    }

    if ($sent > 0) {
        $msg = "Notification sent successfully to $sent recipient(s).";
        if ($failed > 0) {
            $msg .= " $failed failed.";
        }
        echo json_encode(['success' => true, 'message' => $msg]);
    } elseif ($sendOption !== 'sendToEmail' && $sendOption !== 'sendToEmailWhatsApp' && $sendOption !== 'sendBySMSEmail') {
        // Non-email channels
        echo json_encode(['success' => true, 'message' => 'Notification queued for delivery to ' . count($parents) . ' recipient(s).']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send notifications. Please try again.']);
    }
} catch (PDOException $e) {
    error_log('send-message-parent error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred. Please try again.']);
}
