<?php
// Application: start one for a new child, or follow one already sent.
require('../settings.php');
$page_title = 'Application | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">Application</h1>
          <p>Apply for a place at <?= ui_e($SCH['name'] ?? 'the school') ?>, or follow an application you have sent.</p>
        </div></div>
        <section class="block">
          <div class="rows">
            <a href="apply.php">
              <span class="row-ico is-accent"><i class="fe fe-file-plus" aria-hidden="true"></i></span>
              <span class="row-main"><strong>Apply for a new child</strong><small>Fill in one form with your child's correct details. You pay a fee after you send it.</small></span>
              <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
            </a>
            <a href="applications.php">
              <span class="row-ico is-accent"><i class="fe fe-file-text" aria-hidden="true"></i></span>
              <span class="row-main"><strong>Check an application</strong><small>See its status, add documents, or find it with your reference number.</small></span>
              <i class="fe fe-chevron-right text-muted" aria-hidden="true"></i>
            </a>
          </div>
        </section>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>
