<?php
// Message one parent (Academics > Manage Parents > Message). The message is saved
// to the parent's portal inbox (parent portal > Messages) and, if ticked, emailed.
require('../settings.php');
require_once __DIR__ . '/../../includes/message-preview.php';
require_once __DIR__ . '/../../includes/keep-message.php';

$mp = msg_parent_page($pdo, ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name], false, (string) (($SCH['name'] ?? '') ?: ($school_name ?: 'the school')), (string) ($SCH['mail_from'] ?? ''));
$parent = $mp['parent'];
$mpFlash = $mp['flash'];
$mpH = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Message Parent | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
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
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Message Parent</h2>
              </div>

            </div>
            <div class="row my-4">
              <div class="col-md-8">
                <?php if ($mpFlash): ?>
                  <div class="alert alert-<?= $mpH($mpFlash['type']) ?>"><?= $mpH($mpFlash['message']) ?></div>
                <?php endif; ?>
                <?php if ($parent): ?>
                <div class="card shadow">
                  <div class="card-body">
                    <div class="mb-4">
                      <h5 class="card-title">Parent Details</h5>
                      <p class="mb-1"><strong>Name:</strong> <?= $mpH($parent['firstName'] . ' ' . $parent['lastName']) ?></p>
                      <p class="mb-1"><strong>Email:</strong> <?= $mpH($parent['email'] ?: '—') ?></p>
                      <p class="mb-1"><strong>Phone:</strong> <?= $mpH($parent['phoneNumber'] ?: '—') ?></p>
                    </div>
                    <hr>
                    <form action="message-parent.php?parent_id=<?= (int) $mp['parent']['id'] ?>" method="post" id="mpForm">
                      <input type="hidden" name="csrf_token" value="<?= $mpH($mp['csrf']) ?>">
                      <input type="hidden" name="parent_id" value="<?= (int) $parent['id'] ?>">
                      <input type="hidden" name="send_message" value="1">
                      <?= msg_parent_child_field($mp['children'], $mp['child']) ?>
                      <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" class="form-control" id="subject" name="subject" maxlength="255" placeholder="Enter message subject" required value="<?= $mpH($mp['typed']['subject'] ?? '') ?>">
                      </div>
                      <div class="form-group">
                        <label for="message">Message</label>
                        <textarea class="form-control" id="message" name="message" data-keep="parent-<?= (int) $mp['parent']['id'] ?>" rows="6" maxlength="10000" placeholder="Type your message here..." required><?= $mpH($mp['typed']['message'] ?? '') ?></textarea>
                        <small class="text-muted d-block mt-1">Write {child} for the child's name and {class} for the class. They are filled in when it is sent.</small>
                      </div>
                      <div class="form-group">
                        <label>Delivery</label>
                        <p class="small text-muted mb-1">Always saved in the parent portal under Messages. The parent can reply through Help &amp; Support.</p>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" id="channelEmail" name="email" value="1" class="custom-control-input"<?= $parent['email'] ? (!empty($mp['typed']) && empty($mp['typed']['email']) ? '' : ' checked') : ' disabled' ?>>
                          <label class="custom-control-label" for="channelEmail">Also email it<?= $parent['email'] ? '' : ' (no email address on file)' ?></label>
                        </div>
                        <?php foreach (['sms' => 'Also send it by SMS', 'whatsapp' => 'Also send it on WhatsApp'] as $ck => $cl): ?>
                          <div class="custom-control custom-checkbox">
                            <input type="checkbox" id="channel_<?= $ck ?>" name="<?= $ck ?>" value="1" class="custom-control-input"<?= $mp[$ck] && $mp['phone'] ? (!empty($mp['typed'][$ck]) ? ' checked' : '') : ' disabled' ?>>
                            <label class="custom-control-label" for="channel_<?= $ck ?>"><?= $cl ?><?= !$mp[$ck] ? ' (not set up yet)' : (!$mp['phone'] ? ' (no valid phone number on file)' : '') ?></label>
                          </div>
                        <?php endforeach; ?>
                      </div>
                      <button type="submit" class="btn btn-primary mb-2">Send Message</button>
                      <?= msg_preview_button('mpForm', 'parent', 'btn btn-outline-secondary mb-2') ?>
                    </form>
                    <?= keep_message() ?>
                  </div>
                </div>
                <?php else: ?>
                  <a href="parents.php" class="btn btn-outline-secondary">Back to Parents</a>
                <?php endif; ?>
              </div> <!-- /col -->

            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>




    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/apps.js"></script>
</body>

</html>
