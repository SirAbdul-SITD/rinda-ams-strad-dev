<?php
// Settings > Email sending: sends one test email and reports what happened.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';

$back = 'index.php#emailSending';
$to = trim((string) ($_POST['to'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['school_settings_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
} elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['school_settings_flash'] = ['type' => 'danger', 'message' => 'Enter a valid email address for the test.'];
} else {
    $school = (string) ($SCH['name'] ?? 'School');
    $GLOBALS['smtp_last_error'] = null;
    $ok = false;
    try {
        $ok = (bool) app_mail($to, "Test email from $school",
            "This is a test email from $school.\n\nIf you can read this, emails from the system are working.\n\nSent " . date('j M Y, g:ia') . '.',
            'From: ' . ($SCH['mail_from'] ?? $school) . "\r\nContent-Type: text/plain; charset=UTF-8\r\n");
    } catch (Throwable $e) {
        error_log('email-test: ' . $e->getMessage());
    }
    $why = (string) ($GLOBALS['smtp_last_error'] ?? '');
    $_SESSION['school_settings_flash'] = $ok
        ? ['type' => 'success', 'message' => "Test email sent to $to. If it isn't in the inbox within a few minutes, check the spam folder."]
        : ['type' => 'danger', 'message' => "The test email could not be sent." . ($why !== '' ? " $why" : (smtp_configured() ? '' : ' Email sending is not set up yet: show your website technician the note below.'))];
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Test email', 'settings/email-test.php', ($ok ? 'sent' : 'failed') . " to $to");
}
$_SESSION['school_settings_flash']['at'] = 'emailSending';
header('Location: ' . $back);
exit;
