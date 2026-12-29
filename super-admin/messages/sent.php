<?php
// Messages > Sent messages: everything sent from compose.php and the
// Message Parent pages, newest first. ?id=N shows one message with the SMS /
// WhatsApp delivery report for each person (&show=failed for failures only),
// its attachments, and "Resend to failed". Messages waiting to be sent at a set
// time are listed at the top (change or cancel them).
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';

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

$show = ($_GET['show'] ?? '') === 'failed' ? 'failed' : '';
$flash = $_SESSION['sent_flash'] ?? null;
unset($_SESSION['sent_flash']);
if ($id && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['sent_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    } else {
        $err = '';
        try {
            $n = msg_sms_refresh($pdo, $id, $err);
            $_SESSION['sent_flash'] = $n < 0 ? ['type' => 'danger', 'message' => 'Could not get the SMS delivery reports: ' . $err]
                : ['type' => 'success', 'message' => $n ? "Updated the delivery status of $n SMS." : 'No new SMS delivery reports yet. Networks can take a few minutes.'];
        } catch (PDOException $e) {
            error_log('sent.php refresh: ' . $e->getMessage());
            $_SESSION['sent_flash'] = ['type' => 'danger', 'message' => 'Could not update the delivery status.'];
        }
    }
    header('Location: sent.php?id=' . $id, true, 303);
    exit;
}
// Cancel a scheduled message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_schedule') {
    $sid = (int) ($_POST['schedule_id'] ?? 0);
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['sent_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    } else {
        msg_ensure($pdo);
        $st = $pdo->prepare("UPDATE message_schedule SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status = 'pending'");
        $st->execute([$sid]);
        if ($st->rowCount()) {
            msg_schedule_drop_files($pdo, $sid);
            activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'delete', 'messages/sent', 'Cancelled scheduled message #' . $sid);
            $_SESSION['sent_flash'] = ['type' => 'success', 'message' => 'Scheduled message cancelled.'];
        } else {
            $_SESSION['sent_flash'] = ['type' => 'warning', 'message' => 'That message has already been sent or cancelled.'];
        }
    }
    header('Location: sent.php#scheduled', true, 303);
    exit;
}

// Resend to the people whose SMS / WhatsApp failed, by SMS or WhatsApp
if ($id && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend') {
    $via = ($_POST['via'] ?? '') === 'whatsapp' ? 'whatsapp' : 'sms';
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['sent_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    } else {
        msg_ensure($pdo);
        $st = $pdo->prepare('SELECT * FROM message_log WHERE id = ?');
        $st->execute([$id]);
        $orig = $st->fetch(PDO::FETCH_ASSOC);
        $st = $pdo->prepare("SELECT MAX(recipient_id) AS id, MAX(name) AS name, phone FROM message_deliveries WHERE log_id = ? AND status = 'failed' AND channel IN ('sms', 'whatsapp') GROUP BY phone");
        $st->execute([$id]);
        $people = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$orig || !$people) {
            $_SESSION['sent_flash'] = ['type' => 'warning', 'message' => 'There is nobody to resend to.'];
        } else {
            $SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
            $res = msg_dispatch($pdo, [
                'audience' => $orig['audience'], 'people' => $people, 'subject' => $orig['subject'], 'body' => $orig['body'],
                'words' => $orig['audience'] === 'parents' ? msg_words_sent($pdo, $id) : [], // the same names as the first time
                'channels' => [$via], 'sms_style' => $orig['sms_style'] ?: 'full', 'no_inbox' => true, 'resend_of' => $id,
                'force' => !empty($_POST['force']),
            ], ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name], $SCH);
            $_SESSION['sent_flash'] = ['type' => $res['ok'] ? 'success' : ($res['code'] === 'low_balance' ? 'warning' : 'danger'), 'message' => $res['message'],
                                       'force_resend' => $res['code'] === 'low_balance' ? $via : ''];
            if ($res['log_id']) {
                activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'create', 'messages/sent', 'Resent message #' . $id . ' to ' . count($people) . ' by ' . $via);
                header('Location: sent.php?id=' . $res['log_id'], true, 303);
                exit;
            }
        }
    }
    header('Location: sent.php?id=' . $id, true, 303);
    exit;
}

$statusLabel = ['accepted' => ['Waiting for report', 'secondary'], 'sent' => ['Sent', 'info'], 'delivered' => ['Delivered', 'success'],
                'read' => ['Read', 'primary'], 'failed' => ['Failed', 'danger']];
/** "38 delivered · 2 waiting · 1 failed" for one channel. */
$delText = function (array $c) {
    $parts = [];
    $done = ($c['delivered'] ?? 0) + ($c['read'] ?? 0);
    if ($done) {
        $parts[] = $done . ' delivered' . (($c['read'] ?? 0) ? ' (' . $c['read'] . ' read)' : '');
    }
    $wait = ($c['accepted'] ?? 0) + ($c['sent'] ?? 0);
    if ($wait) {
        $parts[] = $wait . ' waiting';
    }
    if ($c['failed'] ?? 0) {
        $parts[] = '<span class="text-danger">' . $c['failed'] . ' failed</span>';
    }
    return implode(' · ', $parts);
};
$deliv = [];
$dCounts = [];

$msg = null;
$atts = [];
$resends = [];
$failedPeople = 0;
$scheduled = [];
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
        if ($msg) {
            $dCounts = msg_delivery_counts($pdo, [$id])[$id] ?? [];
            $st = $pdo->prepare('SELECT channel, name, phone, address, status, error, COALESCE(updated_at, created_at) AS at FROM message_deliveries
                                 WHERE log_id = ?' . ($show ? " AND status = 'failed'" : '') . ' ORDER BY channel, FIELD(status, \'failed\', \'accepted\', \'sent\', \'delivered\', \'read\'), name');
            $st->execute([$id]);
            $deliv = $st->fetchAll(PDO::FETCH_ASSOC);
            $atts = msg_attachments_for($pdo, $id);
            $st = $pdo->prepare("SELECT COUNT(DISTINCT phone) FROM message_deliveries WHERE log_id = ? AND status = 'failed' AND channel IN ('sms', 'whatsapp')");
            $st->execute([$id]);
            $failedPeople = (int) $st->fetchColumn();
            $st = $pdo->prepare('SELECT id, channels, created_at FROM message_log WHERE resend_of = ? ORDER BY id');
            $st->execute([$id]);
            $resends = $st->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $scheduled = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM message_files a WHERE a.schedule_id = s.id AND a.log_id IS NULL) AS files
            FROM message_schedule s WHERE s.status IN ('pending', 'sending') OR (s.status = 'failed' AND s.updated_at > NOW() - INTERVAL 7 DAY)
            ORDER BY s.run_at")->fetchAll(PDO::FETCH_ASSOC);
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
        $dCounts = msg_delivery_counts($pdo, array_column($rows, 'id'));
    }
} catch (PDOException $e) {
    error_log('sent.php: ' . $e->getMessage());
    $error = 'Could not load sent messages.';
}

$pageTitle  = 'Sent messages';
$activePage = 'sent';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= $h($error) ?></div>
        <?php endif; ?>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?>
            <?php if (!empty($flash['force_resend']) && $id): ?>
              <form method="post" class="mt-2">
                <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="resend">
                <input type="hidden" name="via" value="<?= $h($flash['force_resend']) ?>">
                <input type="hidden" name="force" value="1">
                <button class="btn btn-sm btn-warning">Send anyway</button>
              </form>
            <?php endif; ?>
          </div>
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
                <?php if (msg_has_fields($msg['subject'] . ' ' . $msg['body'])): ?>
                  <p class="small text-muted mb-2"><span class="fe fe-user mr-1"></span>Personalised: the words in braces were filled in for each person.</p>
                <?php endif; ?>
                <div style="white-space:pre-wrap;word-wrap:break-word"><?= $h($msg['body']) ?></div>
                <?= msg_attachments_html($atts, 'attachment.php?id=') ?>
                <?php if (!empty($msg['resend_of'])): ?>
                  <p class="small text-muted mt-3 mb-0">A resend to people the <a href="sent.php?id=<?= (int) $msg['resend_of'] ?>">first message</a> did not reach.</p>
                <?php endif; ?>
                <?php foreach ($resends as $rs): ?>
                  <p class="small text-muted mt-2 mb-0">Resent by <?= $h(str_replace(['sms', 'whatsapp'], ['SMS', 'WhatsApp'], (string) $rs['channels'])) ?> on <?= $h(date('j M, g:i a', strtotime((string) $rs['created_at']))) ?>: <a href="sent.php?id=<?= (int) $rs['id'] ?>">see report</a></p>
                <?php endforeach; ?>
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
                <?php if ((int) ($msg['opted_out'] ?? 0)): ?>
                  · <?= (int) $msg['opted_out'] ?> skipped (parent turned that channel off)
                <?php endif; ?>
              </div>
            </div>
            <?php if ($dCounts): ?>
              <div class="card shadow mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                  <strong class="mr-3">Delivery report</strong>
                  <div>
                    <?php if (!empty($dCounts['sms']['accepted'])): ?>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="refresh">
                        <button class="btn btn-sm btn-outline-primary"><span class="fe fe-refresh-cw mr-1"></span>Check SMS delivery now</button>
                      </form>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-secondary" href="sent.php?id=<?= (int) $id ?><?= $show ? '' : '&amp;show=failed' ?>"><?= $show ? 'Show everyone' : 'Failed only' ?></a>
                    <?php if ($failedPeople): foreach (['sms' => ['SMS', sms_configured()], 'whatsapp' => ['WhatsApp', wa_configured()]] as $via => [$vl, $on]): if (!$on) continue; ?>
                      <form method="post" class="d-inline" onsubmit="return confirm('Send this message again by <?= $vl ?> to the <?= $failedPeople ?> <?= $failedPeople === 1 ? 'person' : 'people' ?> it did not reach?');">
                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="resend">
                        <input type="hidden" name="via" value="<?= $via ?>">
                        <button class="btn btn-sm btn-outline-danger"><span class="fe fe-repeat mr-1"></span>Resend to failed (<?= $failedPeople ?>) by <?= $vl ?></button>
                      </form>
                    <?php endforeach; endif; ?>
                  </div>
                </div>
                <div class="card-body pb-2">
                  <?php if (!empty($dCounts['email'])): $ec = $dCounts['email']; ?>
                    <p class="mb-2"><strong>Email:</strong> <?= (int) ($ec['sent'] ?? 0) ?> accepted by the mail server<?= (int) ($ec['failed'] ?? 0) ? ' · <span class="text-danger">' . (int) $ec['failed'] . ' failed or bounced</span>' : '' ?></p>
                  <?php endif; ?>
                  <?php foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $ck => $cl): if (empty($dCounts[$ck])) continue; ?>
                    <p class="mb-2"><strong><?= $cl ?>:</strong> <?= $delText($dCounts[$ck]) ?></p>
                  <?php endforeach; ?>
                  <p class="small text-muted mb-0">Email "accepted" means the school's mail server took it; an email that bounces later is marked failed when bounces are checked (Settings &gt; SMS &amp; WhatsApp). Reports come back from the networks, usually within minutes. "Waiting" means the provider accepted the message but the phone network hasn't reported yet (for example the phone is off).</p>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm mb-0">
                    <thead><tr><th>Name</th><th>Phone / email</th><th>Channel</th><th>Status</th><th>Updated</th></tr></thead>
                    <tbody>
                      <?php if (!$deliv): ?><tr><td colspan="5" class="text-center text-muted py-3">Nothing to show.</td></tr><?php endif; ?>
                      <?php foreach ($deliv as $d): $isMail = $d['channel'] === 'email';
                        $lab = $isMail ? ($d['status'] === 'failed' ? ['Failed', 'danger'] : ['Accepted', 'info']) : ($statusLabel[$d['status']] ?? [$d['status'], 'light']); ?>
                        <tr>
                          <td><?= $h($d['name'] ?: '—') ?></td>
                          <td class="text-nowrap"><?= $isMail ? $h($d['address']) : '+' . $h($d['phone']) ?></td>
                          <td><?= $isMail ? 'Email' : ($d['channel'] === 'sms' ? 'SMS' : 'WhatsApp') ?></td>
                          <td><span class="badge badge-<?= $lab[1] ?>"><?= $h($lab[0]) ?></span><?php if ($d['error']): ?> <small class="text-muted d-block"><?= $h($d['error']) ?></small><?php endif; ?></td>
                          <td class="small text-nowrap"><?= $h(date('j M, g:i a', strtotime((string) $d['at']))) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        <?php else: ?>
          <div class="phead">
            <h1 class="page-title">Sent messages</h1>
            <a href="compose.php" class="btn btn-primary"><span class="fe fe-send mr-1"></span> New message</a>
          </div>
          <?php if ($scheduled): ?>
            <div class="card shadow mb-4" id="scheduled">
              <div class="card-header"><strong>Scheduled</strong> <span class="text-muted small">waiting to be sent</span></div>
              <div class="table-responsive">
                <table class="table table-sm mb-0">
                  <thead><tr><th>Send at</th><th>Subject</th><th>To</th><th>Status</th><th></th></tr></thead>
                  <tbody>
                  <?php foreach ($scheduled as $sc): $p = (array) json_decode((string) $sc['payload'], true); ?>
                    <tr>
                      <td class="text-nowrap small"><?= $h(date('D j M Y, g:i a', strtotime((string) $sc['run_at']))) ?>
                        <?php if (!empty($sc['repeat_every'])): ?><span class="d-block text-muted"><span class="fe fe-repeat"></span> <?= $h(MSG_REPEATS[$sc['repeat_every']] ?? $sc['repeat_every']) ?><?= $sc['repeat_until'] ? ' until ' . $h(date('j M Y', strtotime((string) $sc['repeat_until']))) : '' ?></span><?php endif; ?>
                        <?php if ($sc['sender_type'] !== 'super-admin' && $sc['sender_name']): ?><span class="d-block text-muted">by <?= $h($sc['sender_name']) ?></span><?php endif; ?></td>
                      <td><?= $h($sc['subject']) ?><?= (int) $sc['files'] ? ' <span class="fe fe-paperclip text-muted" title="Has attachments"></span>' : '' ?></td>
                      <td class="small"><?= $h($audLabel[$sc['audience']] ?? $sc['audience']) ?><?= !empty($p['class_ids']) ? ' (parents of ' . count((array) $p['class_ids']) . ' class' . (count((array) $p['class_ids']) === 1 ? '' : 'es') . ')' : (isset($p['ids']) && is_array($p['ids']) ? ' (' . count($p['ids']) . ' selected)' : ' (everyone)') ?></td>
                      <td class="small"><?= $sc['status'] === 'failed' ? '<span class="text-danger">Not sent: ' . $h($sc['result']) . '</span>' : ($sc['status'] === 'sending' ? 'Sending…' : 'Waiting') ?></td>
                      <td class="text-right text-nowrap">
                        <?php if ($sc['status'] === 'pending'): ?>
                          <a class="btn btn-sm btn-outline-secondary" href="compose.php?schedule=<?= (int) $sc['id'] ?>">Change</a>
                          <form method="post" class="d-inline" data-confirm="<?= $h('Cancel the message "' . $sc['subject'] . '"? It will not be sent.') ?>">
                            <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="cancel_schedule">
                            <input type="hidden" name="schedule_id" value="<?= (int) $sc['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Cancel</button>
                          </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php endif; ?>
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
              <table class="table table-hover mb-0" data-title="Subject" data-sum="To,Date">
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
                          <span class="d-block">SMS: <?= ($t = $delText($dCounts[(int) $r['id']]['sms'] ?? [])) !== '' ? $t : (int) $r['sms_sent'] . ' sent' . ((int) $r['sms_failed'] ? ', <span class="text-danger">' . (int) $r['sms_failed'] . ' failed</span>' : '') ?></span>
                        <?php endif; ?>
                        <?php if (strpos((string) $r['channels'], 'whatsapp') !== false): ?>
                          <span class="d-block">WhatsApp: <?= ($t = $delText($dCounts[(int) $r['id']]['whatsapp'] ?? [])) !== '' ? $t : (int) $r['wa_sent'] . ' sent' . ((int) $r['wa_failed'] ? ', <span class="text-danger">' . (int) $r['wa_failed'] . ' failed</span>' : '') ?></span>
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
