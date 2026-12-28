<?php require('../settings.php');
// Only the parent who made the application can add documents to it (rules in own-application.php).
require_once __DIR__ . '/../includes/own-application.php';
require_once __DIR__ . '/../../includes/application-form.php';
$ref = (string) ($_GET['ref'] ?? '');
if (!parent_app_get($pdo, (int) $user_id, (string) $user_email, $ref)) {
    header('Location: applications.php');
    exit;
}
$docs = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$docs->execute([$ref]);
$docs = (int) $docs->fetchColumn();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="../assets/images/logo.jpg">
    <title>Upload Documents | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
    <!-- Simple bar CSS -->
    <link rel="stylesheet" href="../css/simplebar.css">
    <!-- Icons CSS -->
    <link rel="stylesheet" href="../css/feather.css">
    <link rel="stylesheet" href="../css/dropzone.css">
    <!-- App CSS -->
    <link rel="stylesheet" href="../css/app-light.css">
    <style>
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
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
    <div class="wrapper">
        <?php rinda_ui_top(); ?>
        <?php rinda_ui_menu(); ?>
        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 ">
                        <h1 class="page-title">Upload Documents</h1>

                        <div class="card my-4">

                            <div class="card-body">
                                <?= application_documents_list() ?>
                                <?php if ($docs): ?>
                                    <p><strong><?= $docs === 1 ? '1 document has' : $docs . ' documents have' ?> been sent already.</strong> You do not need to send <?= $docs === 1 ? 'it' : 'them' ?> again.</p>
                                <?php endif; ?>
                                <div id="my-dropzone" class="dropzone">
                                    <div class="dz-message needsclick"><i class="fe fe-upload fe-24" aria-hidden="true"></i><p class="mt-2 mb-0">Drop files here or tap to choose them</p></div>
                                </div>
                                <p class="text-muted mt-2">Pictures, PDF or Word files, up to 15 MB each. Each file is sent as soon as you choose it.</p>
                                <p>By sending documents you agree to the <a href="#terms" data-toggle="collapse" aria-expanded="false" aria-controls="terms">terms and conditions</a> of the application.</p>
                                <div class="collapse" id="terms"><?= application_terms_html() ?></div>
                                <div class="btn-row mt-3"><a class="btn btn-primary" id="docsDone" href="application-status.php?ref=<?= application_h(rawurlencode($ref)) ?>">Done</a></div>
                            </div> <!-- .card-body -->
                        </div> <!-- .card -->
                    </div> <!-- .col-12 -->
                </div> <!-- .row -->
            </div> <!-- .container-fluid -->

            <!-- Notifications modal -->
            <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>

            <!-- Application Form Submitted -->
            <div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="successModalTitle">Application Form Submitted</h5>
                        </div>
                        <div class="modal-body">Your Application Was Submitted Successfully, Please Make the <span id='amount'></span> non-refundable application fee payment to <?= htmlspecialchars((string) ($SCH['bank_sentence'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</div>
                        <div class="modal-footer">
                            <a href="application-status.php" class=" w-100">
                                <button type="button" class="btn mb-2 btn-primary w-100">View Application Status</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Application Form Already Submitted -->
            <div class="modal fade" id="errorModal" tabindex="-1" role="dialog" aria-labelledby="errorModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="errorModalTitle">Application Already Submitted</h5>
                        </div>
                        <div class="modal-body">You have already submitted this application before. Please make sure to pay the application fee. Use the button below to check your application status</div>
                        <div class="modal-footer">
                            <a href="application-status.php" class=" w-100">
                                <button type="button" class="btn mb-2 btn-primary w-100">View Application Status</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>


        </main> <!-- main -->
    </div> <!-- .wrapper -->
    <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/simplebar.min.js"></script>
    <script src="../js/jquery.stickOnScroll.js"></script>
    <script src="../js/dropzone.min.js"></script>
    <script src="../js/apps.js"></script>
    <script>
        Dropzone.autoDiscover = false; // Disable auto initialization

        $(document).ready(function() {
            // Initialize Dropzone on the specific element
            $("#my-dropzone").dropzone({
                url: "upload.php",
                // The session token (upload.php refuses a request without it) and the application the documents are for.
                params: { csrf_token: window.CSRF_TOKEN || '', ref: <?= json_encode($ref, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> },
                paramName: "file", // Name of the file parameter to be sent to the server
                maxFilesize: 15, // MB, as in upload.php
                dictFileTooBig: "This file is too large. The largest allowed is 15 MB."
            });
        });
    </script>
</body>

</html>
