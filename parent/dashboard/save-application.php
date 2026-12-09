<?php
require('../settings.php');

// Escape user inputs to prevent SQL injection


$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  try {
    // Begin transaction
    $pdo->beginTransaction();


    // Generate the application reference number using the current time
    $ref = 'GHA_' . time();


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
        'student_pos_in_family',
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
          throw new Exception(ucfirst($field) . ' is required.');
        }
      }


      // Initialize an array to store the values to be updated
      $updateValues = [];

      // Construct the SET part of the SQL query dynamically
      $setValues = [];
      foreach ($Fields as $field) {
        $setValues[] = $field . ' = :' . $field;
        $updateValues[':' . $field] = $_POST[$field];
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


      $class_id = $_POST['class_id'];

      $secQuery = "SELECT section_id, class FROM classes WHERE id = ?";
      $sec = $pdo->prepare($secQuery);
      $sec->execute([$class_id]);
      $section = $sec->fetch(PDO::FETCH_ASSOC);
      $section_id = $section['section_id'];
      $class_name = $section['class'];

      if ($section_id === 3) {
        $amount = '₦ 5,000';
      } else {
        $amount = '₦ 15,000';
      }
      // Commit the transaction
      $pdo->commit();


      $student_fullName = $_POST['student_firstName'] . ' ' . $_POST['student_lastName'];
      $parent_fullName = $full_name;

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
                        A new student application has just been submitted through the Grithall Academy Portal.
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
                    <p>The GHA Rinda AMS Team</p>
                    <p>This is an automated message. Please do not reply to this email.</p>
                  </div>
                </div>
            </body>
        </html>";

      // Additional headers
      $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
      $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

      $admin_emails = 'admin@grithallacademy.com.ng, grithallacademy@gmail.com, abdulkarimhussain7gmail.com, noreply@grithallacademy.com.ng';
      // Send email
      mail($admin_emails, $subject, $message, $headers);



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
                <h2>Grithall Academy Student Application</h2>
              </div>
              <div class='content'>
                <p>
                  We are delighted to confirm the successful submission of your
                  child's application into Grithall Academy. 
                  To proceed further, kindly make a payment of $amount to Grithall Academy Ltd, Account Number: 0003166996 at Jaiz Bank. 
                  Thank you for choosing us.
                </p>
                <p>Your application reference number is: <b>$ref</b></p>

                <p>
                  Please keep this reference number safe for future communication
                  regarding this application status.
                </p>
              </div>
              <div class='footer'>
                <p>Thank you for choosing Grithal Academy,</p>
                <p>The GHA Rinda AMS Team</p>
                <p>This is an automated message. Please do not reply to this email.</p>
              </div>
            </div>
          </body>
        </html>
        ";

      // Additional headers
      $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
      $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


      // Send email
      mail(
        $email,
        $subject,
        $message,
        $headers
      );

      // Set success message
      $response = ['success' => true, 'message' => 'Student application submitted successfully.', 'section' => $section_id];
    } else {
      // Return an error response if the insertion fails
      $response = array(
        'success' => false,
        'message' => 'Failed to save application'
      );
      echo json_encode($response);
    }
  } catch (Exception $e) {
    // Rollback the transaction on error
    $pdo->rollBack();

    // Set error message
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
  }
} else {
  // If the request method is not POST, return an error response
  $response = ['success' => false, 'message' => 'Invalid request method.'];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
