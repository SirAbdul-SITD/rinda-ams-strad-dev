<?php
// Parent portal > Messages: what the school has sent this parent
// (from Messages in the management portal and teachers' "Message Parent").
// ?id=N opens one message and marks it read. Replies go through Help & Support.
// "Message settings": the parent chooses whether school messages also come by
// email, SMS or WhatsApp (they always stay here).
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/message-send.php';
// Opening the inbox refreshes the bell.
unset($_SESSION['parent_notif_cache']);
$page_title = 'Messages | ' . ($SCH['name'] ?? 'Rinda');

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$csrf = $_SESSION['csrf_token'];
$parentId = (int) $user_id;
$fmtDate = fn($d) => $d ? date('j M Y, g:ia', strtotime((string) $d)) : '';

$error = '';
$open = null;
$openFiles = [];
$list = [];
$prefs = [];
$pmFlash = $_SESSION['pm_flash'] ?? '';
unset($_SESSION['pm_flash']);
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $okCsrf = hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''));
        if ($okCsrf && ($_POST['action'] ?? '') === 'read_all') {
            msg_parent_mark_read($pdo, $parentId);
        }
        if ($okCsrf && ($_POST['action'] ?? '') === 'prefs') {
            msg_pref_set($pdo, $parentId, ['email' => !empty($_POST['email']), 'sms' => !empty($_POST['sms']), 'whatsapp' => !empty($_POST['whatsapp'])]);
            $_SESSION['pm_flash'] = 'Your message settings were saved.';
        }
        header('Location: messages.php', true, 303);
        exit;
    }
    $id = (int) ($_GET['id'] ?? 0);
    if ($id) {
        $st = $pdo->prepare('SELECT id, log_id, subject, body, sender_name, created_at, read_at FROM parent_messages WHERE id = ? AND parent_id = ?');
        msg_ensure($pdo);
        $st->execute([$id, $parentId]);
        $open = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($open && !$open['read_at']) {
            msg_parent_mark_read($pdo, $parentId, $id);
        }
        if ($open && $open['log_id']) {
            require_once __DIR__ . '/../../includes/notice-reads.php';
            notice_read_message($pdo, 'parent', $parentId, (int) $open['log_id']);
        }
        $openFiles = $open && $open['log_id'] ? msg_attachments_for($pdo, (int) $open['log_id']) : [];
    }
    if (!$open) {
        $list = msg_parent_list($pdo, $parentId);
        $prefs = msg_prefs($pdo, [$parentId])[$parentId] ?? ['email' => 1, 'sms' => 1, 'whatsapp' => 1];
    }
} catch (PDOException $e) {
    error_log('parent messages: ' . $e->getMessage());
    $error = 'Messages are not available right now. Please try again later.';
}
$unread = count(array_filter($list, fn($m) => !$m['read_at']));
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <style>
    .msg-item { display: block; color: inherit; border-bottom: 1px solid var(--border); padding: 12px 4px; }
    .msg-item:last-child { border-bottom: 0; }
    .msg-item:hover { background: var(--surface-2); text-decoration: none; color: inherit; }
    .msg-item.unread .msg-subject { font-weight: 700; }
    .msg-item .msg-preview { color: var(--text-2); font-size: .875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .msg-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--accent); margin-right: 6px; }
    .msg-body { white-space: pre-wrap; word-wrap: break-word; }
  </style>
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-lg-10 col-xl-9">
            <?php if ($error): ?>
              <div class="alert alert-danger my-3"><?= $h($error) ?></div>
            <?php elseif ($open): ?>
              <div class="my-3">
                <a href="messages.php" class="small text-muted"><span class="fe fe-arrow-left"></span> All messages</a>
              </div>
              <div class="card shadow mb-4">
                <div class="card-header">
                  <h2 class="h5 mb-1"><?= $h($open['subject']) ?></h2>
                  <small class="text-muted"><?= $h($open['sender_name'] ?: ($SCH['name'] ?? 'School')) ?> · <?= $h($fmtDate($open['created_at'])) ?></small>
                </div>
                <div class="card-body">
                  <div class="msg-body"><?= $h($open['body']) ?></div>
                  <?= msg_attachments_html($openFiles, 'message-file.php?id=') ?>
                </div>
                <div class="card-footer small text-muted">
                  Need to reply or ask a question?
                  <a href="support.php?subject=<?= rawurlencode('Re: ' . $open['subject']) ?>">Send the school a message through Help &amp; Support</a>.
                </div>
              </div>
            <?php else: ?>
              <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div class="mr-3 mb-2">
                  <h1 class="page-title mb-0">Messages</h1>
                  <small class="text-muted">Announcements and notes from the school<?= $unread ? ' · ' . $unread . ' unread' : '' ?></small>
                </div>
                <div class="mb-2">
                  <?php if ($unread): ?>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="action" value="read_all">
                      <button class="btn btn-sm btn-outline-secondary">Mark all as read</button>
                    </form>
                  <?php endif; ?>
                  <a href="support.php" class="btn btn-sm btn-primary"><span class="fe fe-life-buoy mr-1"></span> Contact the school</a>
                </div>
              </div>
              <div class="card shadow mb-4">
                <div class="card-body py-2">
                  <?php if (!$list): ?>
                    <p class="text-center text-muted my-4">No messages from the school yet.</p>
                  <?php endif; ?>
                  <?php if ($pmFlash): ?><div class="alert alert-success mt-2"><?= $h($pmFlash) ?></div><?php endif; ?>
                  <?php foreach ($list as $m): ?>
                    <a class="msg-item<?= $m['read_at'] ? '' : ' unread' ?>" href="messages.php?id=<?= (int) $m['id'] ?>">
                      <div class="d-flex justify-content-between">
                        <span class="msg-subject"><?php if (!$m['read_at']): ?><span class="msg-dot" title="Unread"></span><?php endif; ?><?= $h($m['subject']) ?></span>
                        <small class="text-muted text-nowrap ml-2"><?= $h(date('j M Y', strtotime((string) $m['created_at']))) ?></small>
                      </div>
                      <div class="msg-preview"><?= $h(mb_substr(preg_replace('/\s+/', ' ', (string) $m['body']), 0, 140)) ?></div>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="card shadow mb-4" id="settings">
                <div class="card-header"><strong>Message settings</strong></div>
                <form method="post" class="card-body">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="action" value="prefs">
                  <p class="small text-muted">School messages always appear here. Choose how else you want to get them:</p>
                  <?php foreach (['email' => 'By email', 'sms' => 'By SMS', 'whatsapp' => 'On WhatsApp'] as $k => $label): ?>
                    <div class="custom-control custom-switch mb-1">
                      <input type="checkbox" class="custom-control-input" id="pref_<?= $k ?>" name="<?= $k ?>" value="1"<?= !empty($prefs[$k]) ? ' checked' : '' ?>>
                      <label class="custom-control-label" for="pref_<?= $k ?>"><?= $label ?></label>
                    </div>
                  <?php endforeach; ?>
                  <p class="small text-muted mt-2 mb-2">Help &amp; Support replies and payment receipts are not affected.</p>
                  <button class="btn btn-sm btn-primary">Save settings</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>

</html>
