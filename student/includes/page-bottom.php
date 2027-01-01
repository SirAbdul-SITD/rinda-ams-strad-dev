<?php // Closes student/includes/page-top.php. $extraScripts: ready-made <script> tags. ?>
      </div>
    </main>
  </div>
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/apps.js"></script>
  <?php if (empty($_SESSION['student_stay'])): // shared computers: an untouched page signs out by itself (sp_idle_check) ?>
  <script>
  (function () {
    var limit = <?= SP_IDLE ?> * 1000, last = Date.now(), told = last - <?= max(0, time() - (int) ($_SESSION['student_seen'] ?? time())) * 1000 ?>, busy = false;
    function touched() {
      last = Date.now();
      try { localStorage.setItem('student-seen', last); } catch (e) {}
      if (last - told > 240000) { told = last; $.get('../alive.php'); }
    }
    ['pointerdown', 'mousedown', 'keydown', 'touchstart', 'scroll'].forEach(function (t) { window.addEventListener(t, touched, {passive: true, capture: true}); });
    touched();
    function look() {
      try { last = Math.max(last, +localStorage.getItem('student-seen') || 0); } catch (e) {}
      if (busy || Date.now() - last < limit) { return; }
      busy = true;
      $.get('../alive.php?idle=1').done(function () { told = last = Date.now(); }) // in a test: stays signed in
        .fail(function (x) { if (x.status === 401) { location.replace('../login.php'); } }).always(function () { busy = false; });
    }
    setInterval(look, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { look(); } });
  })();
  </script>
  <?php endif; ?>
  <?= $extraScripts ?? '' ?>
</body>
</html>
