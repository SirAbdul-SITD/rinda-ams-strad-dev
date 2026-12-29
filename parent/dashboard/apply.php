<?php require('../settings.php');
require_once __DIR__ . '/../includes/own-application.php';
require_once __DIR__ . '/../../includes/application-documents.php';
// ?ref= goes on with an application that was started on the admissions site and is not sent yet
// (only one this parent may open: own-application.php).
$draft = null;
if (isset($_GET['ref'])) {
    $draft = parent_app_get($pdo, (int) $user_id, (string) $user_email, (string) $_GET['ref']);
    if (!$draft || $draft['status'] !== 'Initiated') {
        header('Location: applications.php');
        exit;
    }
}
// A required document (Settings > Admissions) is sent as a step of the form; else documents are added afterwards, as before.
$mustDocs = in_array('must', application_documents_asked($pdo, $SCH), true);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="../assets/images/logo.jpg">
    <title>New Application | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
                        <h1 class="page-title">New Student Admission</h1>
                        <p class="app-intro">Questions marked with * must be answered.<?= $draft ? ' Your reference number: <strong>' . application_h($draft['ref']) . '</strong>.' : ($mustDocs ? '' : ' After you send the form you can add the documents.') ?></p>
                        <div class="card my-4">
                            <div class="card-body">
                                <?= application_form_html($pdo, $SCH, ['portal' => true, 'saved' => $draft ?? [], 'hidden' => $draft ? ['ref' => $draft['ref']] : [], 'draft' => (bool) $draft,
                                    'start' => $mustDocs && !$draft, 'upload' => ['csrf_token' => (string) ($_SESSION['csrf_token'] ?? '')] + ($draft ? ['ref' => $draft['ref']] : []),
                                    'keep' => $draft ? '' : 'application-' . (int) $user_id, 'status' => 'applications.php'] + ($mustDocs && $draft ? ['ref' => $draft['ref']] : [])) ?>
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
