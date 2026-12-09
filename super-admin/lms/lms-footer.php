<!-- Modal Notifications -->
<?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

  <!-- Modal Shortcut -->
  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
<?php
/*
 * Shared LMS footer: notifications modal, control panel and the core
 * scripts (jQuery first). Include it once, after the page content and
 * before the page's own <script> blocks; the page closes </body></html>.
 */
?>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script src="../js/apps.js"></script>
