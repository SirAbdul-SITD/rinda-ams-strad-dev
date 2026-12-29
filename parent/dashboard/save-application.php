<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-application.php';
require_once __DIR__ . '/../../includes/application-mail.php';

$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  try {
    // The questions, and what counts as a good answer: includes/application-form.php.
    $questions = application_questions($pdo, $SCH, true);
    // An application started on the admissions site keeps its own reference; any other form is a new application.
    $saved = null;
    if (isset($_POST['ref'])) {
      $saved = is_string($_POST['ref']) ? parent_app_get($pdo, (int) $user_id, (string) $user_email, $_POST['ref']) : null;
      if (!$saved) {
        throw new InvalidArgumentException('This application was not found. Please open it again from My applications.');
      }
      if ($saved['status'] !== 'Initiated') {
        $alreadySubmitted = true;
        throw new InvalidArgumentException('This application has already been submitted.');
      }
    }
    // When the school requires a document (Settings > Admissions), the application is started at the first "Next",
    // so that the files can be sent before the form is.
    $mustDocs = in_array('must', application_documents_asked($pdo, $SCH), true);
    $draft = $saved || $mustDocs ? max(0, min(2, (int) ($_POST['draft'] ?? 0))) : 0; // "Next" on step 1 or 2 keeps that step's answers
    $wrong = application_check($pdo, $questions, $_POST, $saved ?? [], $draft);
    if ($wrong) {
      $wrongField = $wrong[0];
      throw new InvalidArgumentException($wrong[1]);
    }
    // Without an email address the application is remembered for the account; the settings table is made before anything is saved.
    $start = static function () use ($pdo, $user_email, $user_id): string {
      // Reference number: the time plus a random part. A bare time could be guessed, and two families
      // submitting in the same second shared it, so one family's form was written into both.
      $ref = parent_app_new_ref($pdo);
      $pdo->prepare("INSERT INTO applications (email, ref, status) VALUES (?, ?, 'Initiated')")->execute([(string) $user_email, $ref]);
      if (trim((string) $user_email) === '') {
        parent_app_remember($pdo, (int) $user_id, $ref);
      }
      return $ref;
    };
    if (!$saved && trim((string) $user_email) === '') {
      require_once __DIR__ . '/../../includes/admin-permissions.php';
      admin_perm_ensure($pdo);
    }
    if ($draft && !$saved) {
      $pdo->beginTransaction();
      $ref = $start();
      application_store($pdo, $ref, application_values($questions, $_POST, $draft));
      $pdo->commit();
      header('Content-Type: application/json');
      echo json_encode(['success' => true, 'message' => 'Saved.', 'ref' => $ref]);
      exit;
    }
    if ($draft) {
      application_store($pdo, $saved['ref'], application_values($questions, $_POST, $draft));
      header('Content-Type: application/json');
      echo json_encode(['success' => true, 'message' => 'Saved.']);
      exit;
    }

    if ($missing = application_documents_missing($pdo, $SCH, (string) ($saved['ref'] ?? ''))) {
      $wrongField = 'doc_' . array_key_first($missing);
      throw new InvalidArgumentException('Please send this document first: ' . reset($missing) . '.');
    }

    $answers = application_values($questions, $_POST);
    // The form does not ask who the parent is: that is the account. An answer given earlier stays.
    $me = $pdo->prepare('SELECT * FROM parents WHERE id = ?');
    $me->execute([(int) $user_id]);
    $me = $me->fetch(PDO::FETCH_ASSOC) ?: [];
    $role = ['father' => 'father', 'mother' => 'mother'][strtolower(trim((string) ($me['role'] ?? '')))] ?? '';
    if ($role !== '' && trim((string) ($saved["{$role}_firstName"] ?? '')) === '') {
      $answers += ["{$role}_firstName" => $me['firstName'] ?? null, "{$role}_lastName" => $me['lastName'] ?? null,
        "{$role}_number" => $me['phoneNumber'] ?? null, "{$role}_email" => $me['email'] ?? null];
    }

    $pdo->beginTransaction();
    $ref = $saved ? (string) $saved['ref'] : $start();
    if (!application_store($pdo, $ref, $answers, 'Submitted')) { // sent in another window a moment ago
      $alreadySubmitted = true;
      throw new InvalidArgumentException('This application has already been submitted.');
    }

    $sec = $pdo->prepare('SELECT section_id, class FROM classes WHERE id = ?');
    $sec->execute([(int) $answers['class_id']]);
    $section = $sec->fetch(PDO::FETCH_ASSOC);
    $section_id = (int) $section['section_id'];
    $class_name = htmlspecialchars((string) $section['class'], ENT_QUOTES, 'UTF-8');

    // Settings > School & Term > Application fee
    $amount = '₦' . school_application_fee_text($SCH, $section_id);

    // Commit the transaction
    $pdo->commit();
    require_once __DIR__ . '/../../includes/notices.php';
    notice_owners($pdo, 'application_new', 'New application', 'A family applied for a place.', 'academics/application-status.php?ref=' . rawurlencode((string) $ref), (string) $ref);


    // Typed by the parent: escape before it goes into the HTML emails.
    $student_fullName = htmlspecialchars($answers['student_firstName'] . ' ' . $answers['student_lastName'], ENT_QUOTES, 'UTF-8');
    $parent_fullName = htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8');

    //Send email to admin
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
                  <p>Parent's Name: <b>$parent_fullName</b></p>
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
      </html>";

    // Additional headers
    $headers = 'From: ' . $SCH['mail_from'] . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    $admin_emails = implode(', ', (array) ($SCH['notify_list'] ?? []));
    // Send email
    if ($admin_emails !== '') { app_mail($admin_emails, $subject, $message, $headers); }



    // The parent: what was received, the number, the fee and where to pay (once, also when the form is sent again).
    $page = $SCH['parent_portal_url'] !== '' ? $SCH['parent_portal_url'] . '/dashboard/application-status.php?ref=' . rawurlencode($ref) : '';
    $mailTo = application_sent_mail($pdo, $SCH, ['email' => (string) $user_email, 'ref' => $ref] + $answers, (string) $section['class'], $section_id, $page);

    // Set success message
    $response = ['success' => true, 'message' => 'Student application submitted successfully.', 'section' => $section_id, 'ref' => $ref, 'status_page' => 'application-status.php?ref=' . rawurlencode($ref), 'amount' => application_fee_words($SCH, $section_id), 'mail_to' => $mailTo]
      + ($saved || !application_documents_asked($pdo, $SCH) ? [] : ['docs_page' => 'upload-documents.php?ref=' . rawurlencode($ref)]);
  } catch (Throwable $e) {
    // Rollback the transaction on error (only while it is still open)
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }

    if ($e instanceof InvalidArgumentException) {
      // Something the parent can fix: say what it is.
      $response = ['success' => false, 'message' => $e->getMessage()] + (!empty($alreadySubmitted) ? ['code' => 'already_submitted'] + (!empty($saved['ref']) ? application_sent_before($pdo, $SCH, (string) $saved['ref'],
        $SCH['parent_portal_url'] !== '' ? $SCH['parent_portal_url'] . '/dashboard/application-status.php?ref=' . rawurlencode((string) $saved['ref']) : '') : []) : []) + (isset($wrongField) ? ['field' => $wrongField] : []);
    } else {
      // The details go to the server log, not to the page.
      error_log('parent save-application: ' . $e->getMessage());
      $response = ['success' => false, 'message' => 'An error occurred and the application was not saved. Please try again.'];
    }
  }
} else {
  // If the request method is not POST, return an error response
  $response = ['success' => false, 'message' => 'Invalid request method.'];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
