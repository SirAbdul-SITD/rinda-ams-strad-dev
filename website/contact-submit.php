<?php
// Handles the contact and pricing forms: emails the lead to SITE_EMAIL and
// keeps a copy in data/leads.csv. Answers JSON to fetch(), otherwise redirects.
require __DIR__ . '/config.php';
require __DIR__ . '/includes/mailer.php';
require __DIR__ . '/includes/lead-check.php';

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$back = is_string($_POST['back'] ?? null) ? basename($_POST['back']) : 'contact.php';
if (!in_array($back, ['contact.php', 'pricing.php'], true)) {
    $back = 'contact.php';
}

// $problems: [field => what is wrong with it].
function respond(bool $ok, string $message, array $problems = [], bool $again = false): void
{
    global $wantsJson, $back;
    if (!$ok && !$problems) {
        http_response_code(400);
    }
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        // $again: the page was open too long. The script takes the new key and sends the same message again.
        echo json_encode(['ok' => $ok, 'message' => $message, 'fields' => array_keys($problems), 'problems' => (object) $problems] + ($again ? ['csrf' => $_SESSION['site_csrf']] : []));
    } else {
        // Without scripts: the form comes back with what was typed.
        if (!$ok) {
            $typed = [];
            foreach (['name', 'email', 'phone', 'school', 'role', 'students', 'topic', 'message'] as $f) {
                $typed[$f] = is_string($_POST[$f] ?? null) ? mb_substr($_POST[$f], 0, 4000) : '';
            }
            $_SESSION['site_back'] = ['message' => $message, 'problems' => $problems, 'typed' => $typed];
        }
        header('Location: ' . $back . '?sent=' . ($ok ? '1' : '0') . '#send', true, 303);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.php', true, 303);
    exit;
}

// Bots: fake success so they don't retry.
if (!empty($_POST['website'])) {
    respond(true, 'Thank you! We will be in touch soon.');
}
if (!hash_equals($_SESSION['site_csrf'] ?? '', is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) {
    respond(false, 'This page was open for a long time, so nothing was sent yet. Your message is still here: please press Send message again.', [], true);
}
$opened = (int) ($_SESSION['site_form_time'] ?? 0);
if ($opened && time() - $opened < 3) {
    respond(false, 'That was very quick! Please wait a moment and send again.');
}
$recent = array_filter($_SESSION['site_sent'] ?? [], fn($t) => $t > time() - 3600);
if (count($recent) >= 5) {
    respond(false, 'You have sent several messages already. Please email us directly at ' . SITE_EMAIL . '.');
}

$clean = static function (string $key, int $max): string {
    $v = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
};
$oneLine = static fn(string $v): string => trim(preg_replace('/[\r\n\t]+/', ' ', $v) ?? '');

$lead = [
    'name'     => $oneLine($clean('name', 120)),
    'email'    => $oneLine($clean('email', 160)),
    'phone'    => $oneLine($clean('phone', 40)),
    'school'   => $oneLine($clean('school', 160)),
    'role'     => $oneLine($clean('role', 60)),
    'students' => $oneLine($clean('students', 40)),
    'topic'    => $oneLine($clean('topic', 20)),
    'message'  => $clean('message', 4000),
];
$topics = ['pricing' => 'Pricing', 'demo' => 'Demo request', 'general' => 'Question', 'support' => 'Support', 'partner' => 'Partnership'];
if (!isset($topics[$lead['topic']])) {
    $lead['topic'] = 'general';
}

$bad = lead_problems($lead);
if ($bad) {
    respond(false, count($bad) === 1 ? reset($bad) : 'Please check the ' . count($bad) . ' marked fields. Your message was not sent yet.', $bad);
}

// Keep a copy, so no lead is lost if mail fails.
$dir = __DIR__ . '/data';
$saved = false;
if (is_dir($dir) || @mkdir($dir, 0750, true)) {
    $csv = $dir . '/leads.csv';
    $new = !is_file($csv);
    if ($fh = @fopen($csv, 'ab')) {
        if (flock($fh, LOCK_EX)) {
            if ($new) {
                fputcsv($fh, ['received', 'topic', 'name', 'email', 'phone', 'school', 'role', 'students', 'message', 'ip']);
            }
            // Spreadsheet apps run cells that start with = + - @ as formulas.
            $safe = array_map(static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, [
                date('c'), $lead['topic'], $lead['name'], $lead['email'], $lead['phone'], $lead['school'],
                $lead['role'], $lead['students'], $lead['message'], $_SERVER['REMOTE_ADDR'] ?? '',
            ]);
            $saved = fputcsv($fh, $safe) !== false;
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }
}

$subject = 'Rinda website: ' . $topics[$lead['topic']] . ' from ' . $lead['school'];
$body = "New message from the Rinda website\n\n"
    . 'Topic:    ' . $topics[$lead['topic']] . "\n"
    . 'Name:     ' . $lead['name'] . "\n"
    . 'Email:    ' . $lead['email'] . "\n"
    . 'Phone:    ' . ($lead['phone'] ?: '-') . "\n"
    . 'School:   ' . $lead['school'] . "\n"
    . 'Role:     ' . ($lead['role'] ?: '-') . "\n"
    . 'Students: ' . ($lead['students'] ?: '-') . "\n\n"
    . "Message:\n" . $lead['message'] . "\n";
$headers = 'From: ' . SITE_MAIL_FROM . "\r\n"
    . 'Reply-To: ' . $lead['email'] . "\r\n"
    . "Content-Type: text/plain; charset=UTF-8\r\n"
    . 'X-Mailer: Rinda website';
$mailed = site_send_mail(SITE_EMAIL, $subject, $body, $headers);
if (!$mailed) {
    error_log('Rinda website: a contact form message was not emailed' . ($saved ? '; it is saved in website/data/leads.csv' : ' or saved'));
}

if (!$mailed && !$saved) {
    respond(false, 'Sorry, we could not send your message just now. Please email us at ' . SITE_EMAIL . '.');
}

$recent[] = time();
$_SESSION['site_sent'] = array_values($recent);
$_SESSION['site_form_time'] = time();
respond(true, 'Thank you, ' . $lead['name'] . '! Your message is on its way. We\'ll reply within one working day.');
