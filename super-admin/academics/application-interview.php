<?php
// Saves or removes the day of an interview (application page > Interview), and tells the family when asked to.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/application-mail.php';
require_once __DIR__ . '/../../parent/includes/own-application.php';

$say = static function (bool $ok, string $message, array $more = []): void {
    echo json_encode(['success' => $ok, 'message' => $message] + $more);
    exit;
};
$post = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';

try {
    $st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? LIMIT 1');
    $st->execute([$post('ref')]);
    $app = $st->fetch(PDO::FETCH_ASSOC);
    if (!$app) {
        $say(false, 'This application was not found.');
    }
    if (!in_array($app['status'], ['Submitted', 'Paid'], true)) {
        $say(false, 'This application is now "' . $app['status'] . '", so an interview cannot be planned. Reload the page.');
    }
    $remove = $post('do') === 'remove';
    $at = null;
    if (!$remove) {
        $time = $post('time') ?: '09:00';
        $d = DateTime::createFromFormat('!Y-m-d H:i', $post('date') . ' ' . substr($time, 0, 5));
        if (!$d || $d->format('Y-m-d H:i') !== $post('date') . ' ' . substr($time, 0, 5)) {
            $say(false, 'Please choose a day and a time.');
        }
        if ($d < new DateTime() || $d > new DateTime('+2 years')) {
            $say(false, 'Please choose a day and time that is still to come.');
        }
        $at = $d->format('Y-m-d H:i:s');
    }
    $note = $remove ? '' : mb_substr(preg_replace('/\s+/u', ' ', $post('note')), 0, 300);
    if (!application_extra_ensure($pdo)) {
        $say(false, 'The interview could not be saved. Please try again, or run Settings > Database update first.');
    }
    $ref = (string) $app['ref'];
    $pdo->prepare('INSERT IGNORE INTO application_extra (ref) VALUES (?)')->execute([$ref]);
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT interview_at, interview_note, interview_by FROM application_extra WHERE ref = ? FOR UPDATE');
    $st->execute([$ref]);
    $old = $st->fetch(PDO::FETCH_ASSOC);
    if ((string) $old['interview_at'] === (string) $at && (string) $old['interview_note'] === $note) {
        $pdo->rollBack(); // pressed twice: nothing changes and the family is not told twice
        $told = !$remove && $post('tell') === '1' && ($_SESSION['interview_told'][$ref] ?? '') !== "$at $note";
        if (!$told) {
            $say(true, $remove ? 'There is no interview day.' : 'This is already the interview day.', ['when' => application_interview_words($at)]);
        }
        $same = true; // the day was saved without telling the family, or the email failed: tell it now
    } elseif ((string) $old['interview_at'] !== $post('was')) {
        $pdo->rollBack();
        $say(false, ($old['interview_at'] ? $old['interview_by'] . ' has just set the interview to ' . application_interview_words($old['interview_at']) : 'The interview day has just been removed') . '. Reload the page to see it.');
    }
    $when = application_interview_words($at);
    if (empty($same)) {
        $pdo->prepare('UPDATE application_extra SET interview_at = ?, interview_note = ?, interview_by = ? WHERE ref = ?')->execute([$at, $note, mb_substr((string) $full_name, 0, 150), $ref]);
        $pdo->commit();
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, $remove ? 'Interview day removed' : 'Interview day set', 'academics/application-status.php', $ref . ($when !== '' ? ", $when" : ''));
    }

    $told = '';
    if ($post('tell') === '1') {
        $h = 'application_h';
        $child = trim($app['student_firstName'] . ' ' . $app['student_lastName']) ?: 'your child';
        $account = application_answer_notice($pdo, $app, $remove ? "The interview for $child is off for now. The school will tell you a new day." : "The interview for $child is on $when.");
        if (trim((string) $app['email']) !== '') {
            $mailed = application_mail_send($SCH, (string) $app['email'], $remove ? 'The interview is off for now' : 'Interview: ' . $when,
                ($remove ? '<p>The interview for <b>' . $h($child) . '</b> is off for now. We will tell you a new day.</p>'
                    : '<p>We would like to meet <b>' . $h($child) . '</b> for an interview at ' . $h($SCH['name'] ?: 'the school') . '.</p><p>Day and time: <b>' . $h($when) . '</b></p>'
                    . ($note !== '' ? '<p>' . $h($note) . '</p>' : '') . (trim((string) $SCH['address']) !== '' ? '<p>Address: ' . $h($SCH['address']) . '</p>' : ''))
                . '<p>Reference number: <b>' . $h($ref) . '</b></p>');
            $told = $mailed ? ' The family was told by email.' . application_demo_words() : ' The email to the family could not be sent. Please tell them yourself.';
        } else {
            $told = $account ? ' The family sees it in the parent portal.' : ' There is no email address on this application. Please tell the family yourself.';
        }
    }
    if ($at !== null && !empty($mailed ?? $account ?? false)) {
        $_SESSION['interview_told'][$ref] = "$at $note"; // pressed twice: not told twice
    } else {
        unset($_SESSION['interview_told'][$ref]);
    }
    $say(true, ($remove ? 'The interview day was removed.' : "Interview set for $when.") . $told, ['when' => $when, 'at' => (string) $at]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('application-interview: ' . $e->getMessage());
    $say(false, 'The interview could not be saved. Please try again.');
}
