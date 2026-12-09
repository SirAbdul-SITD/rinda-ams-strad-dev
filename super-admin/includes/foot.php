<?php
/**
 * Shared super-admin page footer. Closes .wrapper, loads common JS,
 * and emits any per-page extra scripts via $extraScripts.
 */

$__currentDir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$__knownModules = ['academics', 'assessments', 'administration', 'hr', 'lms', 'messages', 'shop', 'profile', 'settings'];
$ftPrefix = in_array($__currentDir, $__knownModules, true) ? '../' : '';
?>
  </div> <!-- /.wrapper -->

  <script src="<?= $ftPrefix ?>js/jquery.min.js"></script>
  <script src="<?= $ftPrefix ?>js/popper.min.js"></script>
  <script src="<?= $ftPrefix ?>js/moment.min.js"></script>
  <script src="<?= $ftPrefix ?>js/bootstrap.min.js"></script>
  <script src="<?= $ftPrefix ?>js/simplebar.min.js"></script>
  <script src="<?= $ftPrefix ?>js/daterangepicker.js"></script>
  <script src="<?= $ftPrefix ?>js/jquery.stickOnScroll.js"></script>
  <script src="<?= $ftPrefix ?>js/tinycolor-min.js"></script>
  <script src="<?= $ftPrefix ?>js/config.js"></script>
  <script src="<?= $ftPrefix ?>js/jquery.dataTables.min.js"></script>
  <script src="<?= $ftPrefix ?>js/dataTables.bootstrap4.min.js"></script>
  <script src="<?= $ftPrefix ?>js/apps.js"></script>

  <?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
  <?php endif; ?>
</body>
</html>
