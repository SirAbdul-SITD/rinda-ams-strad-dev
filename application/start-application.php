<?php

require 'db.php';

header('Content-Type: application/json; charset=utf-8');

$email = trim((string) ($_POST['email'] ?? ''));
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
// name@ (those all arrive in the same inbox).
try {
  $at = (int) strrpos($email, '@');
  $local = substr($email, 0, $at);
  $domain = substr($email, $at);
  $plus = strpos($local, '+');
  $base = $plus === false ? $local : substr($local, 0, $plus);
  $recent = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE (email = ? OR email LIKE ?) AND apply_datetime >= (NOW() - INTERVAL 1 HOUR)');
  $recent->execute([$base . $domain, addcslashes($base, '\\%_') . '+%' . addcslashes($domain, '\\%_')]);
  if ((int) $recent->fetchColumn() >= 6) {
    echo json_encode(['success' => false, 'message' => 'Several applications were started for this email address in the last hour. Please check your email for the reference numbers, or try again later.']);
    exit;
  }
} catch (Throwable $e) {
  error_log('application start limit: ' . $e->getMessage());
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
$insertQuery = $ok;

if ($insertQuery) {


  $subject = "Student Application";
  $SCH_NAME = htmlspecialchars((string) $SCH['name'], ENT_QUOTES, 'UTF-8');

  $message = "<!DOCTYPE html>
<html lang='en'>
  <head>
    <meta charset='UTF-8' />
    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
    <style>
      body {
        font-family: Arial, sans-serif;
        background-color: #f4f4f4;
        color: #333;
      }
      .container {
        background-color: #ffffff;
        padding: 20px;
        margin: 20px auto;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        max-width: 600px;
      }
      .header {
        text-align: center;
        padding-bottom: 20px;
        border-bottom: 1px solid #dddddd;
      }
      .content {
        margin-top: 20px;
      }
      .content p {
        line-height: 1.6;
      }
      .footer {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #dddddd;
        text-align: center;
        font-size: 0.9em;
        color: #666666;
      }
    </style>
  </head>
  <body>
    <div class='container'>
      <div class='header'>
        <h2>{$SCH_NAME} Student Application</h2>
      </div>
      <div class='content'>
        <p>
          We are delighted to confirm that your child's application to {$SCH['name']} has been started.
        </p>
        <p>Your application reference number is: <b>$ref</b></p>

        <p>
          Please keep this number safe. With it and this email address you can
          go on with the form later, and see how far your application is.
        </p>
      </div>
      <div class='footer'>
        <p>Thank you for choosing {$SCH['name']},</p>
        <p>The {$SCH['name']} Team</p>
        <p>This is an automated message. Please do not reply to this email.</p>
      </div>
    </div>
  </body>
</html>
";

  // Additional headers
  $headers = 'From: ' . $SCH['mail_from'] . "\r\n";
  $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


  // Send email
  app_mail($email, $subject, $message, $headers);

  $response = array(
    'success' => true,
    'ref' => $ref
  );
  echo json_encode($response);
} else {
  // Return an error response if the insertion fails
  $response = array(
    'success' => false,
    'message' => 'Failed to save application'
  );
  echo json_encode($response);
}
