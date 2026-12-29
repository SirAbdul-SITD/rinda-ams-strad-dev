<?php require('../settings.php');
// Only the parent who made the application can add documents to it (rules in own-application.php).
require_once __DIR__ . '/../includes/own-application.php';
require_once __DIR__ . '/../../includes/application-documents.php';
$ref = (string) ($_GET['ref'] ?? '');
$app = parent_app_get($pdo, (int) $user_id, (string) $user_email, $ref);
if (!$app) {
    header('Location: applications.php');
    exit;
}
$open = !in_array($app['status'], ['Admitted', 'Rejected'], true); // the same rule as upload.php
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
                                <?php if ($open): ?>
                                <?= application_documents_html($pdo, $SCH, $ref, 'upload.php', ['ref' => $ref, 'csrf_token' => (string) ($_SESSION['csrf_token'] ?? '')], true) ?>
                                <p>By sending documents you agree to the <a href="#terms" data-toggle="collapse" aria-expanded="false" aria-controls="terms">terms and conditions</a> of the application.</p>
                                <div class="collapse" id="terms"><?= application_terms_html() ?></div>
                                <?php else: ?><p>There is an answer on this application, so documents can no longer be added.</p><?php endif; ?>
                                <div class="btn-row mt-3"><a class="btn btn-primary" id="docsDone" href="application-status.php?ref=<?= application_h(rawurlencode($ref)) ?>">Done</a></div>
                            </div> <!-- .card-body -->
                        </div> <!-- .card -->
                    </div> <!-- .col-12 -->
                </div> <!-- .row -->
            </div> <!-- .container-fluid -->

            <!-- Notifications modal -->
            <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>


        </main> <!-- main -->
    </div> <!-- .wrapper -->
    <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/simplebar.min.js"></script>
    <script src="../js/jquery.stickOnScroll.js"></script>
    <script src="../js/apps.js"></script>
</body>

</html>
