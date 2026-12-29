<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

/** Is there a pupil record for this applicant? The same check as grant-admission.php (name and date of birth). An older
 *  application may be marked Admitted without one; its status can then be put back so that admission can be granted. */
function application_has_pupil(PDO $pdo, array $app): bool
{
    // Kept since the update: the name or date of birth may have been corrected on the student's page after admission.
    require_once __DIR__ . '/../../includes/application-documents.php';
    if (application_student($pdo, $app)) {
        return true;
    }
    $st = $pdo->prepare('SELECT 1 FROM students WHERE LOWER(TRIM(firstName)) = LOWER(TRIM(?)) AND LOWER(TRIM(lastName)) = LOWER(TRIM(?)) AND dob <=> ? LIMIT 1');
    $st->execute([(string) ($app['student_firstName'] ?? ''), (string) ($app['student_lastName'] ?? ''), ($app['student_dob'] ?? '') ?: null]);
    return (bool) $st->fetchColumn();
}

if (isset($_POST['ref']) && isset($_POST['status'])) {

    $ref = $_POST['ref'];
    $status = $_POST['status'];

    try {
        $query = "SELECT * FROM applications WHERE `ref` = :ref";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':ref', $ref, PDO::PARAM_STR);
        $stmt->execute();
        $exist = $stmt->fetch(PDO::FETCH_ASSOC);
        $email = $exist['email'] ?? '';



        if (!$exist) {
            $response = ['success' => false, 'message' => 'Application reference number does not exist'];
        } elseif ($status === 'Admitted') {
            // Setting the word alone left the applicant "Admitted" with no pupil record, and
            // Grant Admission then refused them as already admitted.
            $response = ['success' => false, 'message' => 'To admit this applicant use Grant Admission on the Applications list: it also creates the pupil record and the invoices.'];
        } elseif (!in_array($status, ['Initiated', 'Submitted', 'Paid', 'Interviewed', 'Rejected'], true)) {
            $response = ['success' => false, 'message' => 'Please choose a status.'];
        } elseif ($exist['status'] === 'Admitted' && application_has_pupil($pdo, $exist)) {
            $response = ['success' => false, 'message' => 'This applicant has already been admitted. Manage the pupil under Students.'];
        } elseif ($exist['status'] === $status) {
            // Nothing changed: the family is not written to a second time.
            $response = ['success' => true, 'message' => 'The application is already ' . $status . '.'];
        } else {
            // Add class
            $insertQuery = "UPDATE `applications` SET `status` = :status, `modified_by` = :modified_by WHERE `ref` = :ref";
            $insertQ = $pdo->prepare($insertQuery);
            $insertQ->bindParam(':ref', $ref, PDO::PARAM_STR);
            $insertQ->bindParam(':status', $status, PDO::PARAM_STR);
            $insertQ->bindParam(':modified_by', $user_id, PDO::PARAM_INT); // Define $user_id before using it
            $insertQ->execute();

            if ($insertQ->rowCount() > 0) {

                $comment = '';
                if ($status == 'Initiated') {
                    $progress = 20;
                    $color = 'red';
                    $comment = "Thank you for initiating your application with us. We appreciate your interest. Please proceed by filling in the form to continue the application process.";
                } elseif ($status == 'Submitted') {
                    $progress = 40;
                    $color = 'black';
                    // Settings > School & Term > Application fee, for the section of the class applied for
                    // (the same amount the application status page shows).
                    $secStmt = $pdo->prepare("SELECT section_id FROM classes WHERE id = ?");
                    $secStmt->execute([(int) ($exist['class_id'] ?? 0)]);
                    $amount = school_application_fee_text($SCH, $secStmt->fetchColumn() ?: null);
                    $comment = "Congratulations! Your application has been successfully submitted. To proceed further, kindly make a payment of ₦$amount to {$SCH['bank_sentence']}. Thank you for choosing us.";
                    if ((float) str_replace(',', '', $amount) <= 0) { // this school asks no application fee
                        $comment = 'Your application has been successfully submitted. The school will look at it and write to you. Thank you for choosing us.';
                    }
                } elseif ($status == 'Paid') {
                    $progress = 60;
                    $color = 'blue';
                    $comment = "We are pleased to inform you that your application fee payment has been received and confirmed. Your application is now under review. Kindly await further communication from our admission team regarding the interview date.";
                    require_once __DIR__ . '/../../includes/application-documents.php';
                    if ($interview = application_interview_words(application_extra($pdo, (string) $exist['ref'])['interview_at'] ?? null)) {
                        $comment = "We are pleased to inform you that your application fee payment has been received and confirmed. The interview is on $interview.";
                    }
                } elseif ($status == 'Interviewed') {
                    $progress = 80;
                    $color = 'gold';
                    $comment = "Great news! Your interview has been conducted successfully. Now, please await your admission status and further instructions on the class payment process. We appreciate your participation in the interview.";
                } elseif ($status == 'Admitted') {
                    $progress = 100;
                    $color = 'green';
                    $comment = "Congratulations! We are thrilled to inform you that your application has been successful, and you have been admitted to our institution. Welcome to the {$SCH['name']} family! Please await further details on your admission status and instructions for class payment. We look forward to having you with us.";
                } elseif ($status == 'Rejected') {
                    $progress = 100;
                    $color = 'red';
                    $comment = "We regret to inform you that your application for admission has been unsuccessful. We appreciate your interest in our institution and wish you the best in your future endeavors.";
                }


                $subject = "Student Application Update";
                // Shown as text in the email, whatever the request carried.
                $statusHtml = htmlspecialchars((string) $status, ENT_QUOTES, 'UTF-8');
                $refUrl = htmlspecialchars(rawurlencode((string) $ref), ENT_QUOTES, 'UTF-8');

                // A parent account that may open this application gets a notice, and the email then links to their portal.
                require_once __DIR__ . '/../../parent/includes/own-application.php';
                $child = trim($exist['student_firstName'] . ' ' . $exist['student_lastName']) ?: 'your child';
                $parent_exist = application_answer_notice($pdo, $exist, $status === 'Rejected' ? "There is an answer on the application for $child. Open it to read it."
                    : "The application for $child is now: $status.");

                // A family without a parent account follows the application on the admissions
                // page, with the reference number and this email address.
                if ($email !== '') {
                    if ($parent_exist) {
                        $trackHtml = "You can follow <a href='{$SCH['parent_portal_url']}/dashboard/application-status.php?ref=$refUrl'>this link</a> to view the progress of your application";
                    } else {
                        $refHtml = htmlspecialchars((string) $ref, ENT_QUOTES, 'UTF-8');
                        $trackHtml = "Your application reference number is <b>$refHtml</b>. You can view the progress of your application on the <a href='{$SCH['application_portal_url']}/index.php'>admissions page</a> with this number and your email address.";
                    }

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
                                    <h2>Application Status: $statusHtml</h2>
                                </div>
                                <div class='content'>
                                    <p id='status-text'>
                                    $comment
                                    </p>
        
                                    
                                    <p>
                                    $trackHtml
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



                    // Send email
                    app_mail($email, $subject, $message, $headers);
                }



                $response = ['success' => true, 'message' => 'Application Status Updated to ' . $status . ' Successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Failed to update application status'];
            }
        }
    } catch (PDOException $e) {
        error_log('change_application_status: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'An error occurred. Please try again.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request'];
}

echo json_encode($response);
