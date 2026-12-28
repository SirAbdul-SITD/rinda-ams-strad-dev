<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-application.php';

// Escape user inputs to prevent SQL injection


$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  try {
    // Begin transaction
    $pdo->beginTransaction();


    // Reference number: the time plus a random part. A bare GHA_<time> could be
    // guessed, and two families submitting in the same second shared it, so the
    // UPDATE below (keyed on the reference) wrote one family's form into both.
    $ref = parent_app_new_ref();


    // Save the email and reference number to the database
    $application_status = 'Initiated';
    $query = 'INSERT INTO applications (email, ref, status) VALUES (:email, :ref, :status)';
    $insertQuery = $pdo->prepare($query);
    $insertQuery->bindParam(':ref', $ref, PDO::PARAM_STR);
    $insertQuery->bindParam(':email', $user_email, PDO::PARAM_STR);
    $insertQuery->bindParam(':status', $application_status, PDO::PARAM_STR);
    $insertQuery->execute();

    if ($insertQuery) {

      $Fields = [
        'student_firstName',
        'student_lastName',
        'student_gender',
        'student_dob',
        'student_country',
        'student_state',
        'student_origin',
        'student_address',
        'student_pos_in_family',
        'student_prev_school',
        'class_id',
        'student_juz_memorised',
        'student_kyh',
        'student_quran',
        'student_languages',
        'referrer',
        'rfj',
        'student_genotype',
        'student_bloodGroup',
        'student_likes',
        'student_dislikes',
        'student_allergies',
        'student_learning_disorder',
        'student_health_info',
        'emergency_name',
        'emergency_number',
        'pickup_name1',
        'pickup_relationship1',
        'pickup_number1',
        'pickup_name2',
        'pickup_relationship2',
        'pickup_number2',
        'pickup_name3',
        'pickup_relationship3',
        'pickup_number3',
      ];

      $requiredFields = [
        'student_firstName',
        'student_lastName',
        'student_gender',
        'student_dob',
        'student_country',
        'student_state',
        'student_origin',
        'student_address',
        'class_id',
        'student_juz_memorised',
        'student_kyh',
        'student_quran',
        'student_languages',
        'referrer',
        'rfj',
        'student_genotype',
        'student_bloodGroup',
        'student_likes',
        'student_dislikes',
        'student_allergies',
        'student_learning_disorder',
        'student_health_info',
        'emergency_name',
        'emergency_number',
        'pickup_name1',
        'pickup_relationship1',
        'pickup_number1'
      ];


      // Check if all required fields are provided
      foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
          throw new InvalidArgumentException(ucfirst($field) . ' is required.');
        }
      }


      // Initialize an array to store the values to be updated
      $updateValues = [];

      // Construct the SET part of the SQL query dynamically
      $setValues = [];
      foreach ($Fields as $field) {
        $setValues[] = $field . ' = :' . $field;
        $updateValues[':' . $field] = $_POST[$field] ?? null; // optional fields may be missing
      }

      // Update the status field in the fields to be updated
      $setValues[] = 'status = :status';
      $updateValues[':status'] = 'Submitted';

      // Construct the SQL query
      $sqlStudent = "UPDATE applications SET " . implode(', ', $setValues) . " WHERE ref = :ref";
      $stmtStudent = $pdo->prepare($sqlStudent);

      // Bind the parameters and execute the query
      $updateValues[':ref'] = $ref;
      $stmtStudent->execute($updateValues);


      $class_id = (int) $_POST['class_id'];

      $secQuery = "SELECT section_id, class FROM classes WHERE id = ?";
      $sec = $pdo->prepare($secQuery);
      $sec->execute([$class_id]);
      $section = $sec->fetch(PDO::FETCH_ASSOC);
      if (!$section) {
        throw new InvalidArgumentException('Please choose a class.');
      }
      $section_id = (int) $section['section_id'];
      $class_name = htmlspecialchars((string) $section['class'], ENT_QUOTES, 'UTF-8');

      // Settings > School & Term > Application fee
      $amount = '₦ ' . school_application_fee_text($SCH, $section_id);

      // Commit the transaction
      $pdo->commit();
      require_once __DIR__ . '/../../includes/notices.php';
      notice_owners($pdo, 'application_new', 'New application', 'A family applied for a place.', 'academics/application-status.php?ref=' . rawurlencode((string) $ref), (string) $ref);


      // Typed by the parent: escape before it goes into the HTML emails.
      $student_fullName = htmlspecialchars($_POST['student_firstName'] . ' ' . $_POST['student_lastName'], ENT_QUOTES, 'UTF-8');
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



      //Send email to parent
      $subject = "Student Application";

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
                <h2>{$SCH['name']} Student Application</h2>
              </div>
              <div class='content'>
                <p>
                  We are delighted to confirm the successful submission of your
                  child's application into {$SCH['name']}. 
                  To proceed further, kindly make a payment of $amount to {$SCH['bank_sentence']}. 
                  Thank you for choosing us.
                </p>
                <p>Your application reference number is: <b>$ref</b></p>

                <p>
                  Please keep this reference number safe for future communication
                  regarding this application status.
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
      app_mail(
        $user_email,
        $subject,
        $message,
        $headers
      );

      // Set success message
      $response = ['success' => true, 'message' => 'Student application submitted successfully.', 'section' => $section_id, 'amount' => school_application_fee_text($SCH, $section_id)];
    } else {
      // Return an error response if the insertion fails
      $response = array(
        'success' => false,
        'message' => 'Failed to save application'
      );
      echo json_encode($response);
    }
  } catch (Throwable $e) {
    // Rollback the transaction on error (only while it is still open)
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }

    if ($e instanceof InvalidArgumentException) {
      // Something the parent can fix: say what it is.
      $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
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
