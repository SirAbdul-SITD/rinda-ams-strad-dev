<?php // Closes admin/includes/page-top.php
$bellUnread = [];
try {
    $bellSt = $pdo->prepare('SELECT id, subject, created_at FROM staff_messages WHERE staff_id = ? AND is_read = 0 ORDER BY created_at DESC, id DESC LIMIT 8');
    $bellSt->execute([(int) ($user_id ?? 0)]);
    $bellUnread = $bellSt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('admin bell: ' . $e->getMessage());
}
?>
    </main> <!-- main -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <?php foreach ($bellUnread as $bellMsg): ?>
                  <a class="list-group-item bg-transparent" href="../profile/messages.php?id=<?= (int) $bellMsg['id'] ?>">
                    <small><strong><?= htmlspecialchars((string) $bellMsg['subject'], ENT_QUOTES, 'UTF-8') ?></strong></small>
                    <div class="my-0 text-muted small"><?= htmlspecialchars(date('j M Y, g:i a', strtotime((string) $bellMsg['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                  </a>
                <?php endforeach; ?>
                <?php if (!$bellUnread): ?>
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">

                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
                <?php endif; ?>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>
      <?php require __DIR__ . '/control-panel.php'; ?>
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
  <?= $extraScripts ?? '' ?>
</body>

</html>
