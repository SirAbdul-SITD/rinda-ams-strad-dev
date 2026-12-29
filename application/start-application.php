<?php

require 'db.php';
require_once __DIR__ . '/../includes/application-guard.php';
require_once __DIR__ . '/../includes/application-mail.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !application_token_ok()) {
  // The page was open for a long time: it gets a new token and sends the form again by itself.
  echo json_encode(['success' => false, 'code' => 'session', 'token' => application_token(), 'message' => application_token_words('This page was open for a long time. Please press Start again.')]);
  exit;
}
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) {
  echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
  exit;
}
// A small guard against one browser starting applications in a loop. 30 an
// hour, not fewer: on an open day the admissions desk starts one family after
// another on the same computer. (Flooding one inbox is stopped below, per email.)
$_SESSION['app_starts'] = array_values(array_filter((array) ($_SESSION['app_starts'] ?? []), fn($t) => $t > time() - 3600));
if (count($_SESSION['app_starts']) >= 30) {
  echo json_encode(['success' => false, 'message' => 'You have started several applications in the last hour. Please check your email for the reference numbers.']);
  exit;
}

// The same kind of limit counted on the server for the email address, because
// a script simply drops the cookie: every start sends an email, so without it
// the form could be looped to flood somebody's inbox. name+anything@ counts as
// name@ (those all arrive in the same inbox), and so does na.me@ with Gmail.
try {
  $at = (int) strrpos($email, '@');
  $local = substr($email, 0, $at);
  $domain = substr($email, $at);
  $plus = strpos($local, '+');
  $base = $plus === false ? $local : substr($local, 0, $plus);
  $gmail = in_array(strtolower($domain), ['@gmail.com', '@googlemail.com'], true);
  if ($gmail) {
    $base = str_replace('.', '', $base);
  }
  // One at a time for each address, until this page ends: many sent together would all pass before the first is counted.
  $pdo->prepare('SELECT GET_LOCK(?, 5)')->execute(['application-' . md5(strtolower($base . ($gmail ? '@gmail.com' : $domain)))]);
  $recent = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE ' . ($gmail
    ? "REPLACE(SUBSTRING_INDEX(SUBSTRING_INDEX(email, '@', 1), '+', 1), '.', '') = ? AND SUBSTRING_INDEX(email, '@', -1) IN ('gmail.com', 'googlemail.com')"
    : '(email = ? OR email LIKE ?)') . ' AND apply_datetime >= (NOW() - INTERVAL 1 HOUR)');
  $recent->execute($gmail ? [$base] : [$base . $domain, addcslashes($base, '\\%_') . '+%' . addcslashes($domain, '\\%_')]);
  if ((int) $recent->fetchColumn() >= 6) {
    echo json_encode(['success' => false, 'message' => 'Several applications were started for this email address in the last hour. Please check your email for the reference numbers, or try again later.']);
    exit;
  }
} catch (Throwable $e) {
  error_log('application start limit: ' . $e->getMessage());
}

// And for one internet address, so that nobody can fill the list with thousands of started forms.
if (!application_rate_ok('start', 200)) {
  echo json_encode(['success' => false, 'message' => 'Too many applications were started from this internet connection in the last hour. Please try again later, or contact the school.']);
  exit;
}

// Reference number: the school's letters, the time and a random part, so two families
// starting in the same second get different numbers and nobody can guess one.
require_once __DIR__ . '/../includes/school-refs.php';
$ref = new_application_ref($pdo);

$application_status = 'Initiated';
$insertQuery = $pdo->prepare('INSERT INTO applications (email, ref, status) VALUES (:email, :ref, :status)');
$ok = $insertQuery->execute([':email' => $email, ':ref' => $ref, ':status' => $application_status]);
if ($ok) {
  $_SESSION['ref'] = $ref;
  $_SESSION['app_starts'][] = time();
}

if (!$ok) {
  echo json_encode(['success' => false, 'message' => 'Your application could not be started. Please try again.']);
  exit;
}
$h = 'application_h';
$link = $SCH['application_portal_url'] !== '' ? $SCH['application_portal_url'] . '/index.php?ref=' . rawurlencode($ref) : '';
$mailed = application_mail_send($SCH, $email, 'Your application to ' . ($SCH['name'] ?: 'the school'),
  '<p>You have started an application at ' . $h($SCH['name'] ?: 'our school') . '. The form is not sent yet.</p>'
  . '<p>Your reference number is: <b>' . $h($ref) . '</b></p>'
  . '<p>Please keep this number safe. With it and this email address you can go on with the form later, and see how far your application is'
  . ($link !== '' ? ', on the <a href="' . $h($link) . '">admissions page</a>' : '') . '.</p>');
echo json_encode(['success' => true, 'ref' => $ref, 'mailed' => $mailed, 'demo' => application_demo_words()]);
