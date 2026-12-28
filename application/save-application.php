<?php
// Sends the admission form, or keeps the answers of one step ("draft") while the family is still filling it in.
// Only for the application this browser started, or opened with its reference number and email address.
require('db.php');
require_once __DIR__ . '/../includes/application-form.php';

$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  try {
    $ref = (string) ($_SESSION['ref'] ?? '');
    if ($ref === '') {
      throw new InvalidArgumentException('Your application was not found in this browser. Please open it again from the admissions page, or start a new one.');
    }
    if (isset($_POST['ref']) && $_POST['ref'] !== $ref) { // two families on one computer: never write one form into the other
      throw new InvalidArgumentException('Another application was opened in this browser. Please open this one again from the admissions page, with its reference number.');
    }
    $st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? LIMIT 1');
    $st->execute([$ref]);
    $saved = $st->fetch(PDO::FETCH_ASSOC);
    if (!$saved || $saved['status'] !== 'Initiated') {
      $alreadySubmitted = true;
      throw new InvalidArgumentException('This application has already been submitted.');
    }

    // The questions, and what counts as a good answer: includes/application-form.php.
    $questions = application_questions($pdo, $SCH, false);
    $draft = max(0, min(2, (int) ($_POST['draft'] ?? 0))); // "Next" on step 1 or 2 keeps that step's answers
    $wrong = application_check($pdo, $questions, $_POST, $saved, $draft);
    if ($wrong) {
      $wrongField = $wrong[0];
      throw new InvalidArgumentException($wrong[1]);
    }
    if ($draft) {
      application_store($pdo, $ref, application_values($questions, $_POST, $draft));
      $_SESSION['app_typed'][$ref] = 1;
      header('Content-Type: application/json');
      echo json_encode(['success' => true, 'message' => 'Saved.']);
      exit;
    }

    $answers = application_values($questions, $_POST);
    if (!application_store($pdo, $ref, $answers, 'Submitted')) { // sent in another window a moment ago
      $alreadySubmitted = true;
      throw new InvalidArgumentException('This application has already been submitted.');
    }
    $sec = $pdo->prepare('SELECT section_id, class FROM classes WHERE id = ?');
    $sec->execute([(int) $answers['class_id']]);
    $section = $sec->fetch(PDO::FETCH_ASSOC);
    $section_id = $section['section_id'];
    $class_name = $section['class'];
    require_once __DIR__ . '/../includes/notices.php';
    notice_owners($pdo, 'application_new', 'New application', 'A family applied for a place.', 'academics/application-status.php?ref=' . rawurlencode((string) $ref), (string) $ref);


    $esc = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $student_fullName = $esc($answers['student_firstName'] . ' ' . $answers['student_lastName']);
    $parentLines = '';
    foreach (['father' => "Father's Name", 'mother' => "Mother's Name"] as $k => $label) {
      if (trim($answers["{$k}_firstName"] . $answers["{$k}_lastName"]) !== '') {
        $parentLines .= "<p>$label: <b>" . $esc($answers["{$k}_firstName"] . ' ' . $answers["{$k}_lastName"]) . '</b>, ' . $esc($answers["{$k}_number"]) . "</p>\n    ";
      }
    }
    $class_name = $esc($class_name);


    $subject = "New Student Application";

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
        <h2>New Student Application</h2>
      </div>
     <div class='content'>
    <p>
        A new student application has just been submitted through the {$SCH['name']} Portal.
    </p>
    <p>Application reference number: <b>$ref</b></p>
    <p>Student's Name: <b>$student_fullName</b></p>
    $parentLines
    <p>Applied Class: <b>$class_name</b></p>
    <p>
        You can log in to view the full application details and update the application status.
    </p>
</div>

      <div class='footer'>
        <p>Thank you,</p>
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


    $admin_emails = implode(', ', $SCH['notify_list']);
    // Send email
    if ($admin_emails !== '') { app_mail($admin_emails, $subject, $message, $headers); }


    // Set success message
    $response = ['success' => true, 'message' => 'Student application submitted successfully.', 'section' => $section_id, 'ref' => $ref, 'amount' => school_application_fee_text($SCH, $section_id)];
  } catch (Throwable $e) {
    if ($e instanceof InvalidArgumentException) {
      // Something the applicant can fix: say what it is.
      $response = ['success' => false, 'message' => $e->getMessage()] + (!empty($alreadySubmitted) ? ['code' => 'already_submitted'] : []) + (isset($wrongField) ? ['field' => $wrongField] : []);
    } else {
      error_log('admissions save: ' . $e->getMessage());
      $response = ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
  }
} else {
  // If the request method is not POST, return an error response
  $response = ['success' => false, 'message' => 'Invalid request method.'];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
