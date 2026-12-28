<?php require('db.php');

// The status page opens for the reference number AND the email it was started
// with, so nobody can look up a family's application by guessing numbers.
if (isset($_POST['ref'])) {
  $lookupEmail = trim((string) ($_POST['email'] ?? ''));
  // Wrong guesses are counted on the server, per email and per address
  // (includes/login-guard.php), and in this browser's session. Older
  // references are just GHA_<time>, so without a limit somebody who knows a
  // family's email could try numbers until one opens their application.
  $guardFile = __DIR__ . '/../includes/login-guard.php';
  if (is_file($guardFile)) {
    require_once $guardFile;
  }
  $useGuard = function_exists('login_guard_wait') && function_exists('login_guard_fail');
  // The database compares emails without regard to capitals or accents ("é" is
  // "e"), so wrong tries are counted against the address as it is stored.
  // Counted against what was typed, every spelling of a family's email had its
  // own 8 tries.
  $guardEmail = $lookupEmail;
  try {
    $ge = $pdo->prepare('SELECT MIN(LOWER(email)) FROM applications WHERE LOWER(email) = LOWER(?)');
    $ge->execute([$lookupEmail]);
    $storedEmail = $ge->fetchColumn();
    if (is_string($storedEmail) && $storedEmail !== '') {
      $guardEmail = $storedEmail;
    }
  } catch (Throwable $e) {
    error_log('application status guard: ' . $e->getMessage());
  }
  $_SESSION['status_misses'] = array_values(array_filter((array) ($_SESSION['status_misses'] ?? []), fn($t) => $t > time() - 900));
  // The count kept in this browser only decides when the server-side guard is
  // missing: a shared computer at the admissions desk must not be locked for
  // everybody after a few families mistype their numbers.
  if ($useGuard ? login_guard_wait('application', $guardEmail) > 0 : count($_SESSION['status_misses']) >= 8) {
    $_SESSION['status_error'] = 'Too many wrong attempts. Please wait 15 minutes and try again, or contact the school.';
    header('Location: index.php');
    exit;
  }
  $st = $pdo->prepare('SELECT ref FROM applications WHERE ref = ? AND LOWER(email) = LOWER(?) LIMIT 1');
  $st->execute([trim((string) $_POST['ref']), $lookupEmail]);
  $found = $st->fetchColumn();
  if ($found === false) {
    $_SESSION['status_misses'][] = time();
    if ($useGuard) {
      login_guard_fail('application', $guardEmail);
    }
    $_SESSION['status_error'] = 'We could not find an application with that reference number and email. Please check both and try again.';
    header('Location: index.php');
    exit;
  }
  session_regenerate_id(true);
  $_SESSION['ref'] = $found;
  // Opened with a normal address, so Back and refresh never ask to send the form again.
  header('Location: application-status.php');
  exit;
}
$ref = (string) ($_SESSION['ref'] ?? '');
if ($ref === '') {
  header('Location: index.php');
  exit;
}

$query = "SELECT * FROM applications WHERE ref = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$ref]);
$application_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application_info) {
  unset($_SESSION['ref']);
  header('Location: index.php');
  exit;
}

$c_id = $application_info['class_id'];
$docs = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$docs->execute([$ref]);
$docs = (int) $docs->fetchColumn();

$query = "SELECT class From classes WHERE id = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$application_info['class_id']]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

$ap_class = $class['class'] ?? 'Not chosen yet';


$secQuery = "SELECT section_id FROM classes WHERE id = ?";
$sec = $pdo->prepare($secQuery);
$sec->execute([$application_info['class_id']]);
$section = $sec->fetch(PDO::FETCH_ASSOC);
$section_id = $section['section_id'] ?? null;


// Settings > School & Term > Application fee
$amount = school_application_fee_text($SCH, $section_id);


$comment = '';
if ($application_info['status'] == 'Initiated') {
  $progress = 20;
  $color = 'red';
  $comment = "Thank you for initiating your application with us. We appreciate your interest. Please proceed by filling in the form to continue the application process.";
} elseif ($application_info['status'] == 'Submitted') {
  $progress = 40;
  $color = 'black';
  $comment = "Congratulations! Your application has been successfully submitted. To proceed further, kindly make a payment of ₦$amount to {$SCH['bank_sentence']}. Thank you for choosing us.";
} elseif ($application_info['status'] == 'Paid') {
  $progress = 60;
  $color = 'blue';
  $comment = "We are pleased to inform you that your application fee payment has been received and confirmed. Your application is now under review. Kindly await further communication from our admission team regarding the interview date.";
} elseif ($application_info['status'] == 'Interviewed') {
  $progress = 80;
  $color = 'gold';
  $comment = "Great news! Your interview has been conducted successfully. Now, please await your admission status and further instructions on the class payment process. We appreciate your participation in the interview.";
} elseif ($application_info['status'] == 'Admitted') {
  $progress = 100;
  $color = 'green';
  $comment = "Congratulations! We are thrilled to inform you that your application has been successful, and you have been admitted to our institution. Welcome to the {$SCH['name']} family! Please await further details on your admission status and instructions for class payment. We look forward to having you with us.";
} elseif ($application_info['status'] == 'Rejected') {
  $progress = 100;
  $color = 'red';
  $comment = "We regret to inform you that your application for admission has been unsuccessful. We appreciate your interest in our institution and wish you the best in your future endeavors.";
}

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="<?php require_once __DIR__ . '/../includes/school-logo.php'; echo school_logo_src('logo.jpg'); ?>">
  <title>Application status | <?= htmlspecialchars((string) ($SCH['name'] ?? 'Rinda AMS')) ?></title>
  <!-- Simple bar CSS -->
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="css/feather.css">
  <link rel="stylesheet" href="css/dropzone.css">
  <!-- Date Range Picker CSS -->
  <!-- App CSS -->
  <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="css/app-dark.css" id="darkTheme" disabled>
  <style>
    .text-muted {
      color: #5c677d !important;
    }

    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
</head>

<body class="light  ">
  <div class="wrapper">

    <main role="main" class="main-content mt-5">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-lg-10">
            <h3 class="page-title">Application Status</h3>
            <p>View the status of your application and latest updates on this page</p>

            <div class="card my-4">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <div class="row align-items-center">
                    <div class="col-md-3 text-center mb-5">
                      <strong>
                        <h2 class="h1"><?= htmlspecialchars((string) $application_info['status'], ENT_QUOTES, 'UTF-8') ?></h2>
                      </strong>
                      <div class="col">
                        <div class="small mb-2 d-flex">
                          <span class="text-muted flex-fill text-left">Progress</span>
                          <span class="text-muted"><?= $progress ?>%</span>
                        </div>
                        <div class="progress" style="height: 2px;">
                          <div class="progress-bar" role="progressbar" style="width: <?= $progress ?>%; background-color: <?= $color ?>" aria-valuenow="<?= $progress ?>%" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </div>
                    </div>
                    <div class="col">
                      <div class="row align-items-center">
                        <div class="col-md-7">
                          <h4 class="mb-1"><?= htmlspecialchars(trim($application_info['student_firstName'] . ' ' . $application_info['student_lastName']) ?: 'Application ' . $ref, ENT_QUOTES, 'UTF-8') ?></h4>
                          <p class=" mb-3"><span class="badge badge-dark"><?= htmlspecialchars((string) $ap_class, ENT_QUOTES, 'UTF-8') ?></span></p>
                        </div>
                        <div class="col">
                        </div>
                      </div>
                      <div class="row mb-4">
                        <div class="col-md-7">
                          <p class="text-muted h5 mb-2"> <?= $comment; ?> </p>
                          <div class="col">
                            <?php if ($application_info['status'] == 'Initiated') { ?>
                              <a href="application.php" class=" w-100">
                                <button type="button" class="btn mb-2 btn-primary w-100">Fill Application Form</button>
                              </a> <?php } else { ?>
                              <button type="button" class="btn btn-primary w-100" id="reveal" aria-expanded="false" aria-controls="revealDetails">Show the fees</button>
                            <?php  } ?>
                          </div>
                        </div>
                        <div class="col">
                          <?php // This address and these numbers belong to the first school; any other school shows its own saved address.
                          if (school_info_is_first_school($SCH['name'] ?? '')): ?>
                          <p class="mb-2"><i class="fa fa-map-marker-alt me-3"></i>No. 1 JD Abubakar Close, Harmony Estate, Off Panaf Drive, Dawaki Abuja</p>
                          <p class="mb-2"><i class="fa fa-phone-alt me-3"></i>+234 809 907 2019</p>
                          <p class="mb-2"><i class="fa fa-phone-alt me-3"></i>+234 905 140 9256</p>
                          <?php elseif (trim((string) ($SCH['address'] ?? '')) !== ''): ?>
                          <p class="mb-2"><i class="fa fa-map-marker-alt me-3"></i><?= htmlspecialchars((string) $SCH['address'], ENT_QUOTES, 'UTF-8') ?></p>
                          <?php endif; ?>
                          <p class="mb-2"><i class="fa fa-envelope me-3"></i><?= htmlspecialchars($SCH['email']) ?></p>
                        </div>
                      </div>

                    </div>
                  </div> <!-- / .row- -->
                </div> <!-- / .card-body - -->
              </div> <!-- / .card- -->
            </div> <!-- / .col- -->

            <?php if (!in_array($application_info['status'], ['Initiated', 'Admitted', 'Rejected'], true)): // the same rule as upload.php; before that the documents are a step of the form ?>
            <div class="card my-4">
              <div class="card-body">
                <h2 class="h5">Documents</h2>
                <p><?= $docs === 0 ? 'No documents have been sent yet.' : ($docs === 1 ? '1 document has been sent.' : "$docs documents have been sent.") ?> You can add more here: pictures or PDF files, up to 15 MB each.</p>
                <div id="my-dropzone" class="dropzone text-center"><div class="dz-message needsclick"><i class="fe fe-upload fe-24" aria-hidden="true"></i><p class="mt-2 mb-0">Drop files here or tap to choose them</p></div></div>
              </div>
            </div>
            <?php endif; ?>

            <div class="card my-4" id="revealDetails" style="display: none;">
              <div class="card-header">
                <strong><?= htmlspecialchars((string) $ap_class, ENT_QUOTES, 'UTF-8') ?> fees</strong>
              </div>
              <div class="card-body">


                <div class="table-responsive">
                <table class="table datatables" id="dataTable-1">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Fee</th>
                      <th>First Term</th>
                      <th>Second Term</th>
                      <th>Third Term</th>
                      <th>Whole year</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    try {
                      if ($section_id == 3) {
                      $query = "SELECT
                        id AS fee_id, 
                        type,
                        first_term, 
                        second_term, 
                        third_term, 
                        annual 
                      FROM islamiyyah_fees 
                      WHERE class_id = ?";
                      } else {
                        $query = "SELECT
                        id AS fee_id, 
                        type,
                        first_term, 
                        second_term, 
                        third_term, 
                        annual 
                      FROM compulsory_fees 
                      WHERE class_id = ?";
                      }

                      $stmt = $pdo->prepare($query);
                      if (!$stmt) {
                        throw new Exception("Failed to prepare statement: " . implode(" ", $pdo->errorInfo()));
                      }

                      if (!$stmt->execute([$c_id])) {
                        throw new Exception("Failed to execute statement: " . implode(" ", $stmt->errorInfo()));
                      }

                      $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (!$invoices) {
                        throw new Exception("Failed to fetch data: " . implode(" ", $stmt->errorInfo()));
                      }

                      foreach ($invoices as $index => $invoice) : ?>
                        <tr>
                          <td><?= htmlspecialchars($index + 1, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($invoice['type'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td>
                        <?php
                        $formatted_amount = '₦' . number_format($invoice['first_term'], 2);
                        echo htmlspecialchars($formatted_amount, ENT_QUOTES, 'UTF-8');
                        ?>
                    </td>
                    <td>
                        <?php
                        $formatted_amount = '₦' . number_format($invoice['second_term'], 2);
                        echo htmlspecialchars($formatted_amount, ENT_QUOTES, 'UTF-8');
                        ?>
                    </td>
                    <td>
                        <?php
                        $formatted_amount = '₦' . number_format($invoice['third_term'], 2);
                        echo htmlspecialchars($formatted_amount, ENT_QUOTES, 'UTF-8');
                        ?>
                    </td>
                    <td>
                        <?php
                        $annual_amount = $invoice['first_term'] + $invoice['second_term'] + $invoice['third_term'];
                        $formatted_amount = '₦' . number_format($annual_amount, 2);
                        echo htmlspecialchars($formatted_amount, ENT_QUOTES, 'UTF-8');
                        ?>
                    </td>

                        </tr>
                    <?php endforeach;
                    } catch (Exception $e) {
                      // No class chosen yet, or the school has not set this class's fees.
                      error_log('admissions fees table: ' . $e->getMessage());
                      echo '<tr><td colspan="6" class="text-muted">The fees for this class will show here once the school publishes them.</td></tr>';
                    }
                    ?>
                  </tbody>
                </table>
                </div>



              </div> <!-- .card-body -->
            </div> <!-- .card -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->




    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/dropzone.min.js"></script>
  <script>
    Dropzone.autoDiscover = false;
    $(function() {
      if ($("#my-dropzone").length) $("#my-dropzone").dropzone({ url: "upload.php", paramName: "file", maxFilesize: 15, dictFileTooBig: "This file is too large. The largest allowed is 15 MB." });
    });
  </script>
  <script>
    $('#reveal').on('click', function() {
      var box = $('#revealDetails'), show = box.is(':hidden');
      box.slideToggle();
      $(this).text(show ? 'Hide the fees' : 'Show the fees').attr('aria-expanded', show);
    });
  </script>
</body>

</html>