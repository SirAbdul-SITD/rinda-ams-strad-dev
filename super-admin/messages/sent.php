<?php
// Messages > Sent messages: everything sent from compose.php and the
// Message Parent pages, newest first. ?id=N shows one message.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/messages.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$audLabel = ['parents' => 'Parents', 'teachers' => 'Teachers', 'staff' => 'Staff', 'students' => 'Students'];
$senderLabel = ['super-admin' => 'Management', 'admin' => 'Admin portal', 'staff' => 'Teacher'];

$id = (int) ($_GET['id'] ?? 0);
$aud = (string) ($_GET['to'] ?? '');
if (!isset($audLabel[$aud])) {
    $aud = '';
}
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$per = 25;

$msg = null;
$rows = [];
$total = 0;
$error = '';
try {
    msg_ensure($pdo);
    if ($id) {
        $st = $pdo->prepare('SELECT l.*, (SELECT COUNT(*) FROM parent_messages pm WHERE pm.log_id = l.id) AS in_inbox,
                                    (SELECT COUNT(*) FROM parent_messages pm WHERE pm.log_id = l.id AND pm.read_at IS NOT NULL) AS opened
                             FROM message_log l WHERE l.id = ?');
        $st->execute([$id]);
        $msg = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } else {
        $where = [];
        $args = [];
        if ($aud !== '') {
            $where[] = 'l.audience = ?';
            $args[] = $aud;
        }
        if ($q !== '') {
            $where[] = '(l.subject LIKE ? OR l.body LIKE ? OR l.sender_name LIKE ?)';
            array_push($args, "%$q%", "%$q%", "%$q%");
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $st = $pdo->prepare("SELECT COUNT(*) FROM message_log l$w");
        $st->execute($args);
        $total = (int) $st->fetchColumn();
        $off = ($page - 1) * $per;
        $st = $pdo->prepare("SELECT l.id, l.sender_type, l.sender_name, l.audience, l.subject, l.channels, l.recipients, l.emailed, l.email_failed, l.sms_sent, l.sms_failed, l.sms_cost, l.wa_sent, l.wa_failed, l.created_at,
                                    (SELECT COUNT(*) FROM parent_messages pm WHERE pm.log_id = l.id AND pm.read_at IS NOT NULL) AS opened
                             FROM message_log l$w ORDER BY l.id DESC LIMIT $per OFFSET $off");
        $st->execute($args);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log('sent.php: ' . $e->getMessage());
    $error = 'Could not load sent messages.';
}

$pageTitle  = 'Sent messages';
$activePage = 'sent';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= $h($error) ?></div>
        <?php endif; ?>

        <?php if ($id): ?>
          <a href="sent.php" class="btn btn-sm btn-outline-secondary mb-3"><span class="fe fe-arrow-left"></span> Sent messages</a>
          <?php if (!$msg): ?>
            <div class="alert alert-warning">This message was not found.</div>
          <?php else: ?>
            <div class="card shadow mb-4">
              <div class="card-header">
                <h2 class="h5 mb-1"><?= $h($msg['subject']) ?></h2>
                <small class="text-muted">
                  <?= $h(date('j M Y, g:i a', strtotime((string) $msg['created_at']))) ?>
                  · to <?= $h($audLabel[$msg['audience']] ?? $msg['audience']) ?>
                  · by <?= $h($msg['sender_name'] ?: ($senderLabel[$msg['sender_type']] ?? $msg['sender_type'])) ?>
                </small>
              </div>
              <div class="card-body">
                <div style="white-space:pre-wrap;word-wrap:break-word"><?= $h($msg['body']) ?></div>
              </div>
              <div class="card-footer small text-muted">
                <?= (int) $msg['recipients'] ?> recipient<?= (int) $msg['recipients'] === 1 ? '' : 's' ?>
                <?php if ($msg['audience'] === 'parents'): ?>
                  · <?= (int) $msg['in_inbox'] ?> in parent portal, <?= (int) $msg['opened'] ?> opened
                <?php endif; ?>
                <?php if (strpos((string) $msg['channels'], 'email') !== false): ?>
                  · <?= (int) $msg['emailed'] ?> emailed<?= (int) $msg['email_failed'] ? ', ' . (int) $msg['email_failed'] . ' failed' : '' ?>
                <?php else: ?>
                  · not emailed
                <?php endif; ?>
                <?php if (strpos((string) $msg['channels'], 'sms') !== false): ?>
                  · <?= (int) $msg['sms_sent'] ?> SMS<?= (int) $msg['sms_failed'] ? ', ' . (int) $msg['sms_failed'] . ' failed' : '' ?><?= (float) $msg['sms_cost'] > 0 ? ' (₦' . number_format((float) $msg['sms_cost'], 2) . ')' : '' ?>
                <?php endif; ?>
                <?php if (strpos((string) $msg['channels'], 'whatsapp') !== false): ?>
                  · <?= (int) $msg['wa_sent'] ?> WhatsApp<?= (int) $msg['wa_failed'] ? ', ' . (int) $msg['wa_failed'] . ' failed' : '' ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-2 mr-3">Sent messages</h2>
            <a href="compose.php" class="btn btn-primary btn-sm mb-2"><span class="fe fe-send mr-1"></span> New message</a>
          </div>
          <form class="form-row mb-3" method="get">
            <div class="col-sm-4 mb-2">
              <select name="to" class="custom-select custom-select-sm" onchange="this.form.submit()" aria-label="Sent to">
                <option value="">Everyone</option>
                <?php foreach ($audLabel as $k => $v): ?>
                  <option value="<?= $k ?>"<?= $k === $aud ? ' selected' : '' ?>><?= $h($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6 mb-2">
              <input type="search" name="q" value="<?= $h($q) ?>" class="form-control form-control-sm" placeholder="Search subject, text or sender">
            </div>
            <div class="col-sm-2 mb-2"><button class="btn btn-sm btn-outline-primary btn-block">Search</button></div>
          </form>

          <div class="card shadow mb-4">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead><tr><th>Date</th><th>Subject</th><th>To</th><th>Sent by</th><th class="text-right">Delivery</th></tr></thead>
                <tbody>
                  <?php if (!$rows): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No messages sent yet.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td class="text-nowrap small"><?= $h(date('j M Y, g:i a', strtotime((string) $r['created_at']))) ?></td>
                      <td><a href="sent.php?id=<?= (int) $r['id'] ?>"><?= $h($r['subject']) ?></a></td>
                      <td><?= $h($audLabel[$r['audience']] ?? $r['audience']) ?> <span class="text-muted small">(<?= (int) $r['recipients'] ?>)</span></td>
                      <td class="small"><?= $h($r['sender_name'] ?: ($senderLabel[$r['sender_type']] ?? $r['sender_type'])) ?></td>
                      <td class="text-right small text-nowrap">
                        <?php if (strpos((string) $r['channels'], 'email') !== false): ?>
                          <?= (int) $r['emailed'] ?> emailed<?= (int) $r['email_failed'] ? ', <span class="text-danger">' . (int) $r['email_failed'] . ' failed</span>' : '' ?>
                        <?php endif; ?>
                        <?php if (strpos((string) $r['channels'], 'sms') !== false): ?>
                          <span class="d-block"><?= (int) $r['sms_sent'] ?> SMS<?= (int) $r['sms_failed'] ? ', <span class="text-danger">' . (int) $r['sms_failed'] . ' failed</span>' : '' ?></span>
                        <?php endif; ?>
                        <?php if (strpos((string) $r['channels'], 'whatsapp') !== false): ?>
                          <span class="d-block"><?= (int) $r['wa_sent'] ?> WhatsApp<?= (int) $r['wa_failed'] ? ', <span class="text-danger">' . (int) $r['wa_failed'] . ' failed</span>' : '' ?></span>
                        <?php endif; ?>
                        <?php if ($r['audience'] === 'parents'): ?>
                          <span class="d-block text-muted"><?= (int) $r['opened'] ?> opened in portal</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php $pages = (int) ceil($total / $per); if ($pages > 1): ?>
            <nav><ul class="pagination pagination-sm flex-wrap">
              <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= $h(http_build_query(['to' => $aud, 'q' => $q, 'page' => $i])) ?>"><?= $i ?></a></li>
              <?php endfor; ?>
            </ul></nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
