<?php
/**
 * Staff portal: the two pop-ups the top bar opens on every page.
 *   .modal-notif     the bell: the latest messages the school sent this staff member
 *   .modal-shortcut  the module switcher, with the current module highlighted
 * Include it once per page, inside <body>, from a page one folder below staffs/.
 */
if (!isset($pdo, $user_id)) {
    return;
}
$__h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__msgs = [];
$__unread = 0;
try {
    $st = $pdo->prepare('SELECT id, subject, message, is_read, created_at, log_id FROM staff_messages WHERE staff_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
    $st->execute([(int) $user_id]);
    $__msgs = $st->fetchAll(PDO::FETCH_ASSOC);
    $st = $pdo->prepare('SELECT COUNT(*) FROM staff_messages WHERE staff_id = ? AND is_read = 0');
    $st->execute([(int) $user_id]);
    $__unread = (int) $st->fetchColumn();
} catch (PDOException $e) {
    error_log('staff panels: ' . $e->getMessage());
}

$__module = basename(dirname($_SERVER['PHP_SELF'] ?? ''));
$__page = basename($_SERVER['PHP_SELF'] ?? '');
if ($__module === 'academics' && $__page === 'messages.php') {
    $__module = 'messages';
}
$__tiles = [
    'academics'   => ['Academics', 'fe-award', '../academics/index.php'],
    'assessments' => ['Assessments', 'fe-check-square', '../assessments/index.php'],
    'curriculum'  => ['Curriculum', 'fe-book-open', '../academics/curriculum.php'],
    'resources'   => ['Resources', 'fe-archive', '../resources/index.php'],
    'messages'    => ['Messages', 'fe-mail', '../academics/messages.php'],
    'profile'     => ['Profile', 'fe-user', '../profile/index.php'],
];
?>
<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="staffNotifLabel" aria-hidden="true">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="staffNotifLabel">Notifications</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="list-group list-group-flush my-n3">
          <?php if (!$__msgs): ?>
            <div class="list-group-item bg-transparent text-center">
              <small><strong>You're well up to date</strong></small>
              <div class="my-0 text-muted small">No messages yet</div>
            </div>
          <?php else: foreach ($__msgs as $m): ?>
            <div class="list-group-item bg-transparent">
              <div class="row align-items-center">
                <div class="col-auto"><span class="fe fe-mail fe-24 <?= $m['is_read'] ? 'text-muted' : 'text-primary' ?>"></span></div>
                <div class="col">
                  <small><strong><?= $__h($m['subject']) ?></strong></small>
                  <div class="my-0 small text-muted" style="white-space:pre-line"><?= $__h(mb_strimwidth((string) $m['message'], 0, 160, '…')) ?></div>
                  <small class="badge badge-pill badge-light text-muted"><?= $__h(date('j M Y, g:ia', strtotime((string) $m['created_at']))) ?></small>
                </div>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
      <div class="modal-footer"><a href="../academics/messages.php" class="btn btn-secondary btn-block">See all messages</a></div>
    </div>
  </div>
</div>

<div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="staffPanelLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="staffPanelLabel">Control Panel</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body px-5">
        <div class="row align-items-center">
          <?php foreach ($__tiles as $key => [$label, $icon, $href]): $on = $key === $__module; ?>
            <div class="col-6 text-center">
              <a href="<?= $__h($href) ?>" style="text-decoration: none;"<?= $on ? ' aria-current="page"' : '' ?>>
                <div class="squircle <?= $on ? 'bg-success' : 'bg-secondary' ?> justify-content-center">
                  <i class="fe <?= $icon ?> fe-32 align-self-center text-white"></i>
                </div>
                <p class="<?= $on ? 'text-success' : 'text-secondary' ?>"><?= $__h($label) ?></p>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var unread = <?= (int) $__unread ?>, $ = window.jQuery;
  if (!$) return;
  var bell = $('[data-target=".modal-notif"]').first();
  if (unread > 0 && bell.length && !bell.find('.notification-badge, .badge').length) {
    bell.css('position', 'relative').append('<span class="badge badge-pill badge-danger notification-badge" style="position:absolute;top:2px;right:-4px;font-size:10px">' + unread + '</span>');
  }
  $('.modal-notif').on('shown.bs.modal', function () {
    if (!unread) return;
    unread = 0;
    $.post('../academics/mark-messages-read.php', { csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?> }, function () { $('.notification-badge').hide(); });
  });
});
</script>
