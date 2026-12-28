<?php

require_once '../settings.php'; // Make sure settings.php contains your PDO connection
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

// Initialize response array
$response = ['success' => false, 'message' => ''];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  if (!isset($_POST['ref']) || !isset($_POST['name']) || !isset($_POST['class']) || !isset($_POST['gender']) || !isset($_POST['email'])
      || array_filter([$_POST['ref'], $_POST['name'], $_POST['class'], $_POST['gender'], $_POST['email']], 'is_array')) {
      echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.']);
      exit;
  }
  try {
    $ref = $_POST['ref'];
    $name = $_POST['name'];
    $class = $_POST['class'];
    $gender = $_POST['gender'];
    $status = 'Admitted';
    $email = $_POST['email'];

    // Which application row(s) carry this reference (looked up before the transaction
    // starts, so that the locking read below is the first thing the transaction sees).
    // From here on the rows are addressed by id: `ref` has no index, and statements that
    // search by it would lock the whole applications list until this request ends.
    $findIds = $pdo->prepare("SELECT id FROM applications WHERE ref = :ref ORDER BY id");
    $findIds->execute([':ref' => $ref]);
    $applicationIds = array_map('intval', $findIds->fetchAll(PDO::FETCH_COLUMN));
    $applicationIdList = implode(',', $applicationIds); // whole numbers only
    $applicationId = $applicationIds[0] ?? 0;

    // Start transaction
    $pdo->beginTransaction();

    // One pupil per application, even when the button is pressed twice or in two windows
    // at the same moment: the application is locked first, so a second request waits
    // here until the first has finished and then reads the status 'Admitted'.
    $lockedStatuses = [];
    if ($applicationIds) {
      $lock = $pdo->query("SELECT status FROM applications WHERE id IN ($applicationIdList) ORDER BY id FOR UPDATE");
      $lockedStatuses = $lock->fetchAll(PDO::FETCH_COLUMN);
    }

    $query = "SELECT a.class_id, a.status, c.section_id FROM applications a INNER JOIN classes c ON a.class_id = c.id WHERE ref = :ref";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':ref', $ref, PDO::PARAM_STR);
    $stmt->execute();
    $admission_exist = $stmt->fetch(PDO::FETCH_ASSOC);

    if (in_array($status, $lockedStatuses, true) || ($admission_exist['status'] ?? null) === $status) {
      $pdo->rollBack();
      echo json_encode(['success' => false, 'message' => 'This applicant has already been granted admission.']);
      exit;
    }

    // The applicant may already be a pupil: admitted from another application, or added by
    // hand. Ask before making a second record for the same child.
    $app = $pdo->query("SELECT * FROM applications WHERE id = $applicationId")->fetch(PDO::FETCH_ASSOC) ?: [];
    if (empty($_POST['allow_duplicate']) && $app) {
      $same = $pdo->prepare("SELECT admission_no FROM students WHERE LOWER(TRIM(firstName)) = LOWER(TRIM(?)) AND LOWER(TRIM(lastName)) = LOWER(TRIM(?)) AND dob = ? LIMIT 1");
      $same->execute([(string) ($app['student_firstName'] ?? ''), (string) ($app['student_lastName'] ?? ''), (string) ($app['student_dob'] ?? '')]);
      $sameNo = $same->fetchColumn();
      if ($sameNo !== false) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'code' => 'possible_duplicate',
          'message' => "A pupil with the same name and date of birth is already on the student list (admission number $sameNo). Admit this applicant as a second record?"]);
        exit;
      }
    }

    // The name and class come from what the applicant typed: show them as text in the email.
    $nameHtml = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
    $classHtml = htmlspecialchars((string) $class, ENT_QUOTES, 'UTF-8');

    // The letter's resumption date and signature were written for the first school and stay
    // exactly as they are for it. Any other school signs with its own name instead of
    // sending out the first school's head teacher's name.
    $firstSchoolLetter = !function_exists('school_info_is_first_school') || school_info_is_first_school($SCH['name'] ?? '');
    $resumptionText = $firstSchoolLetter ? " on the 16th of September, 2024" : "";
    $signatureName = $firstSchoolLetter ? 'Z. A BANKOLE' : 'Head of School';
    $signatureTitle = $firstSchoolLetter ? 'GHA HEAD OF SCHOOL' : htmlspecialchars((string) ($SCH['name_upper'] ?? ''), ENT_QUOTES, 'UTF-8');

    if ($gender === 'Male') {
      $pronounB = 'HE';
      $pronoun = 'his';
    } else {
      $pronounB = 'SHE';
      $pronoun = 'her';
    }

    require_once __DIR__ . '/admission-number.php';
    $admission_no = next_admission_no($pdo);

    // Prepare the SQL query
    $sql = "
        INSERT INTO students (
            admission_no, session, term, firstName, lastName, gender, dob, init_class_id, class_id, address, state, country, bloodGroup, 
            likes, dislikes, allergies, disorder, health_info, join_date,
            pickup_name1, pickup_relationship1, pickup_number1, 
            pickup_name2, pickup_relationship2, pickup_number2, 
            pickup_name3, pickup_relationship3, pickup_number3
        )
        SELECT 
            :admission, :session, :term, student_firstName, student_lastName, student_gender, student_dob, class_id, class_id, student_address, student_state, student_country, student_bloodGroup,
            student_likes, student_dislikes, student_allergies, student_learning_disorder, student_health_info, apply_datetime,
            pickup_name1, pickup_relationship1, pickup_number1, 
            pickup_name2, pickup_relationship2, pickup_number2, 
            pickup_name3, pickup_relationship3, pickup_number3
        FROM 
            applications WHERE id = :application_id LIMIT 1";

    // Prepare the statement
    $stmt = $pdo->prepare($sql);

    // Bind parameters
    $stmt->bindParam(':admission', $admission_no, PDO::PARAM_STR);
    $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
    $stmt->bindParam(':term', $term, PDO::PARAM_INT);
    $stmt->bindParam(':application_id', $applicationId, PDO::PARAM_INT);

    // Execute the query
    if ($stmt->execute()) {
      if ($stmt->rowCount() > 0) {
        $studentId = $pdo->lastInsertId();
        // Update application status
        $insertQuery = "UPDATE `applications` SET `status` = :status, `modified_by` = :modified_by WHERE `id` IN ($applicationIdList)";
        $insertQ = $pdo->prepare($insertQuery);
        $insertQ->bindParam(':status', $status, PDO::PARAM_STR);
        $insertQ->bindParam(':modified_by', $user_id, PDO::PARAM_INT);

        if ($insertQ->execute()) {
          // Link the parent account that made this application, so the child shows in the
          // parent portal at once. Only an account that has shown the application is its own
          // (parent/includes/own-application.php): a matching email alone is not proof.
          $linkNote = '';
          $appEmail = trim((string) ($app['email'] ?? ''));
          if ($appEmail !== '') {
            require_once __DIR__ . '/../../parent/includes/own-application.php';
            $ps = $pdo->prepare('SELECT id, role FROM parents WHERE email = ? AND COALESCE(status, 1) = 1');
            $ps->execute([$appEmail]);
            $accounts = $ps->fetchAll(PDO::FETCH_ASSOC);
            $parentAccount = count($accounts) === 1 ? $accounts[0] : null;
            if ($parentAccount && parent_app_can_open($pdo, (int) $parentAccount['id'], $app)) {
              $relationship = in_array($parentAccount['role'], ['Father', 'Mother', 'Guardian'], true) ? $parentAccount['role'] : 'Guardian';
              $pdo->prepare('INSERT INTO parent_student (parent_id, student_id, relationship_type, modified_by) VALUES (?, ?, ?, ?)')
                ->execute([(int) $parentAccount['id'], (int) $studentId, $relationship, (int) $user_id]);
              $linkNote = ' The parent account that applied is now linked to the pupil.';
              $told = true;
            } elseif ($accounts) {
              $linkNote = ' A parent account uses the same email address. If it is the family, link it under Parents.';
            } else {
              $linkNote = ' No parent account is linked yet: add or link one under Parents.';
            }
          }

          // Send email
          $subject = "Admission Granted";
          $message = "
                    <!DOCTYPE html>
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
                            <h2>Acceptance Letter</h2>
                        </div>
                        <div class='content'>
                            <p>Assalamu Alaikum</p>
                            <p>
                            On behalf of {$SCH['name']}, I am pleased to inform you that your ward, $nameHtml, has been given a space as a pupil at our school ON PROBATION, PROVIDED THAT $pronounB FULFILLS ALL REQUIREMENTS FOR THE CLASS AT THE END OF THE SESSION.
                            </p>
                            <p>
                            Based on $pronoun age and the assessment done, your ward is considered for placement into the $classHtml class for the $curr_session $term_name of the $curr_session academic session, BI'ITHNILLAH.
                            </p>
                            <p>
                            Kindly meet the Administrative Officer for other necessary procedures before the school's resumption$resumptionText.
                            </p>
                            <p>
                            We look forward to your ward having a beneficial and successful stay with us at {$SCH['name_upper']}.
                            </p>
                            <p>
                            Bismillah, to great heights together, In Shaa Allah.
                            </p>
                            <p>
                            Please accept my congratulations.
                            </p>
                        </div>
                        <div class='footer'>
                            <p>Yours faithfully,</p>
                            <p>$signatureName</p>
                            <p>$signatureTitle</p>
                        </div>
                    </div>
                    </body>
                    </html>";

          // Additional headers
          $headers = 'From: ' . $SCH['mail_from'] . "\r\n";
          $headers .= "Content-Type: text/html; charset=UTF-8\r\n";




          $feeNote = '';
          $isIslamiyyah = $pdo->prepare("SELECT ? = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)");
          $isIslamiyyah->execute([(int) ($admission_exist['section_id'] ?? 0)]);
          if ($isIslamiyyah->fetchColumn()) {
            $feeNote = ' Islamiyyah fees are not invoiced yet: use Enroll into Islamiyyah.';
          } else {
            $query = "SELECT 
            s.id, 
            s.class_id, 
            CONCAT(s.firstName, ' ', s.lastName) AS full_name, 
            f.id AS fee_id, 
            f.type,
            f.first_term, 
            f.second_term, 
            f.third_term, 
            f.annual 
          FROM students s 
          INNER JOIN compulsory_fees f ON s.class_id = f.class_id 
          WHERE s.status = 1 AND s.id = :sid";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':sid', $studentId, PDO::PARAM_STR);
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // $term is reused below, so keep the school's current term.
            $firstTerm = max(1, min(3, (int) $term));
            foreach ($students as $student) {
              $student_id = $student['id'];
              $student_name = $student['full_name'];
              $class_id = $student['class_id'];
              $fee_id = $student['fee_id'];
              $fee_type = $student['type'];
              $first_term = $student['first_term'];
              $second_term = $student['second_term'];
              $third_term = $student['third_term'];
              $annual = $student['annual'];

              // $invoice_ref = 'GHA_inv' . time();

              $terms = [$first_term, $second_term, $third_term];
              $validity = 'Per Term';

              foreach ($terms as $index => $term) {
                $amount = $term;

                $payment_term = $index + 1;

                // Nothing for terms that are over, and no empty invoices (as in Create invoices).
                if ($payment_term < $firstTerm || (float) $amount <= 0) {
                  continue;
                }

                $invoice_ref = 'GHA_inv' . time() . bin2hex(random_bytes(3));

                $insertQuery = "INSERT INTO fees_invoices (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term) 
            VALUES (:fee_id, :invoice_ref, :student_id, :class_id, :type, :amount, :validity, :session, :term)";
                $insertQ = $pdo->prepare($insertQuery);
                $insertQ->bindParam(':invoice_ref', $invoice_ref, PDO::PARAM_STR);
                $insertQ->bindParam(':student_id', $student_id, PDO::PARAM_INT);
                $insertQ->bindParam(':class_id', $class_id, PDO::PARAM_INT);
                $insertQ->bindParam(':type', $fee_type, PDO::PARAM_STR);
                $insertQ->bindParam(':amount', $amount);
                $insertQ->bindParam(':validity', $validity, PDO::PARAM_STR);
                $insertQ->bindParam(':session', $curr_session, PDO::PARAM_STR);
                $insertQ->bindParam(':term', $payment_term, PDO::PARAM_INT);
                $insertQ->bindParam(':fee_id', $fee_id, PDO::PARAM_INT);
                $insertQ->execute();
              }
            }
          }






          // Commit transaction
          $pdo->commit();

          if (!empty($told)) { // one notice for the place, the link and the invoices together
            $child = trim(($app['student_firstName'] ?? '') . ' ' . ($app['student_lastName'] ?? '')) ?: 'Your child';
            application_answer_notice($pdo, $app, "$child was given a place at the school and is now on your account.");
          }

          // The letter goes out once the admission is saved, not before.
          app_mail($email, $subject, $message, $headers);

          $response = ['success' => true, 'message' => "New student admitted with admission number $admission_no." . $linkNote . $feeNote, 'admission_no' => $admission_no, 'id' => (int) $studentId];
        } else {
          // Rollback on failure to update
          $pdo->rollBack();
          $response = ['success' => false, 'message' => 'Failed to update application status.'];
        }
      } else {
        // Rollback if no rows were inserted
        $pdo->rollBack();
        $response = ['success' => false, 'message' => 'No rows were inserted.'];
      }
    } else {
      // Rollback on failure to insert
      $pdo->rollBack();
      $response = ['success' => false, 'message' => 'Failed to insert student.'];
    }
  } catch (Exception $e) {
    // Rollback transaction on exception
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    error_log('grant-admission: ' . $e->getMessage());
    $response = ['success' => false, 'message' => 'An error occurred. Please try again.'];
  }
} else {
  // If the request method is not POST, return an error response
  $response = ['success' => false, 'message' => 'Invalid request method.'];
}

// Send JSON response
echo json_encode($response);
