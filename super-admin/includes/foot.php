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
  <script>
    // Action menus inside scrolling tables (.table-responsive) were cut off by the
    // table's scroll box. While a menu is open, move it to <body> so it shows in
    // full above the page, then put it back when it closes.
    (function ($) {
      $(document).on('show.bs.dropdown', '.table-responsive .dropdown, .table-responsive .btn-group', function () {
        var $wrap = $(this), $menu = $wrap.data('floatMenu') || $wrap.children('.dropdown-menu');
        if (!$menu.length) return;
        // Position against the window, not the table, so it opens below the button.
        var inst = $wrap.children('[data-toggle="dropdown"]').data('bs.dropdown');
        if (inst && inst._config) inst._config.boundary = 'window';
        $wrap.data('floatMenu', $menu);
        $menu.appendTo(document.body).css('z-index', 1060);
      });
      $(document).on('hidden.bs.dropdown', '.table-responsive .dropdown, .table-responsive .btn-group', function () {
        var $menu = $(this).data('floatMenu');
        if ($menu) $menu.appendTo(this);
      });
    })(jQuery);
  </script>

  <?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
  <?php endif; ?>
</body>
</html>
