<?php
// Messages > WhatsApp replies: every message people sent to the school's WhatsApp number,
// with any photos, documents or voice notes they sent.
// Parents' messages are already in Support Tickets. Numbers not on any parent's record are
// grouped under "Unknown numbers", where the school can answer them (within 24 hours of their
// last message) or link the number to a parent (their messages then move into a ticket).
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';
require_once __DIR__ . '/../../includes/support-tickets.php';
msg_ensure($pdo);

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../includes/keep-message.php';
keep_message_guard();
$flash = $_SESSION['war_flash'] ?? null;
$draft = $_SESSION['war_draft'] ?? ['phone' => '', 'body' => ''];
unset($_SESSION['war_flash'], $_SESSION['war_draft']);
$unknownOnly = ($_GET['show'] ?? '') === 'unknown';
$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
    $set = fn(string $t, string $m) => $_SESSION['war_flash'] = ['type' => $t, 'message' => $m];
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $set('danger', 'Your session expired. Please try again.');
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT id, file_path FROM message_files WHERE inbound_id = ?');
        $st->execute([$id]);
        $files = $st->fetchAll(PDO::FETCH_ASSOC);
        $pdo->prepare('DELETE FROM message_files WHERE inbound_id = ?')->execute([$id]);
        foreach ($files as $f) {
            msg_file_release($pdo, $f);
        }
        $pdo->prepare('DELETE FROM message_inbound WHERE id = ?')->execute([$id]);
        $set('success', 'Message removed from this list.');
    } elseif ($action === 'reply') {
        $res = msg_wa_reply_unknown($pdo, $phone, (string) ($_POST['body'] ?? ''), (string) $full_name);
        if ($res['ok']) {
            activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'create', 'messages/whatsapp-replies', 'Replied on WhatsApp to an unknown number');
        }
        $set($res['ok'] ? 'success' : 'danger', $res['message']);
        if ($res['ok']) {
            keep_message_sent();
        } else { // not sent: keep what was typed
            $_SESSION['war_draft'] = ['phone' => $phone, 'body' => (string) ($_POST['body'] ?? '')];
        }
    } elseif ($action === 'link') {
        $res = msg_wa_link_parent($pdo, $SCH, $phone, (int) ($_POST['parent_id'] ?? 0), !empty($_POST['save_number']), !empty($_POST['replace_number']));
        if ($res['ok']) {
            activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'update', 'messages/whatsapp-replies', 'Linked a WhatsApp number to parent #' . (int) $_POST['parent_id']);
        }
        $set($res['ok'] ? 'success' : 'danger', $res['message']);
    }
    header('Location: whatsapp-replies.php' . ($unknownOnly ? '?show=unknown' : ''), true, 303);
    exit;
}

$unknownCount = (int) $pdo->query("SELECT COUNT(DISTINCT phone) FROM message_inbound WHERE parent_id IS NULL AND msg_type <> 'outgoing'")->fetchColumn();
$rows = $threads = $parents = $files = [];
if ($unknownOnly) {
    // One conversation per unknown number, newest first
    $all = $pdo->query('SELECT * FROM message_inbound WHERE parent_id IS NULL ORDER BY received_at, id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all as $r) {
        $threads[$r['phone']]['msgs'][] = $r;
        if ($r['msg_type'] !== 'outgoing') {
            $threads[$r['phone']]['last_in'] = $r['received_at'];
            $threads[$r['phone']]['name'] = $r['profile_name'] ?: ($threads[$r['phone']]['name'] ?? '');
        }
    }
    $threads = array_filter($threads, fn($t) => isset($t['last_in'])); // only our own replies left: nothing to show
    uasort($threads, fn($a, $b) => strcmp($b['last_in'], $a['last_in']));
    $files = msg_inbound_files($pdo, array_column($all, 'id'));
    if ($threads) {
        $parents = $pdo->query("SELECT id, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name, phoneNumber FROM parents WHERE COALESCE(status, 1) = 1 ORDER BY firstName, lastName")->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    $rows = $pdo->query('SELECT i.*, TRIM(CONCAT(p.firstName, \' \', COALESCE(p.lastName, \'\'))) AS parent_name
        FROM message_inbound i LEFT JOIN parents p ON p.id = i.parent_id
        ORDER BY i.received_at DESC, i.id DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);
    $files = msg_inbound_files($pdo, array_column($rows, 'id'));
}

$pageTitle  = 'WhatsApp replies';
$activePage = 'whatsapp-replies';
$extraHead  = $parents ? '<link rel="stylesheet" href="../css/select2.css">' : '';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-10">
        <div class="phead"><div>
          <h1 class="page-title">WhatsApp replies</h1>
          <p>Messages people sent to the school's WhatsApp number. Messages from parents also open (or add to) a <a href="support-tickets.php">help request</a>, where you can answer them.</p>
        </div></div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
        <?php if (!wa_configured()): ?>
          <div class="alert alert-info">WhatsApp is not set up yet. <?php if (!empty($is_owner)): ?>See <a href="../settings/messaging.php">Settings &gt; SMS &amp; WhatsApp</a>.<?php else: ?>Ask the main super admin to set it up.<?php endif; ?></div>
        <?php endif; ?>
        <div class="btn-group mb-3">
          <a href="whatsapp-replies.php" class="btn btn-sm <?= $unknownOnly ? 'btn-outline-primary' : 'btn-primary' ?>">All</a>
          <a href="whatsapp-replies.php?show=unknown" class="btn btn-sm <?= $unknownOnly ? 'btn-primary' : 'btn-outline-primary' ?>">Unknown numbers <span class="badge badge-light"><?= $unknownCount ?></span></a>
        </div>

        <?php if ($unknownOnly): ?>
          <?php if (!$threads): ?>
            <div class="card shadow"><div class="card-body text-muted text-center py-4">No messages from unknown numbers.</div></div>
          <?php endif; ?>
          <?php foreach ($threads as $phone => $t): $open = strtotime($t['last_in']) > time() - 86400; $key = substr(md5((string) $phone), 0, 8); ?>
            <div class="card shadow mb-4 wa-thread" data-phone="<?= $h($phone) ?>">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div><span class="badge badge-warning">Unknown</span> <strong>+<?= $h($phone) ?></strong><?= $t['name'] ? ' · ' . $h($t['name']) : '' ?></div>
                <small class="text-muted">Last message <?= $h(date('j M Y, g:ia', strtotime($t['last_in']))) ?></small>
              </div>
              <div class="card-body">
                <?php foreach ($t['msgs'] as $m): $out = $m['msg_type'] === 'outgoing'; ?>
                  <div class="d-flex mb-2 <?= $out ? 'justify-content-end' : '' ?>">
                    <div class="p-2 rounded <?= $out ? 'bg-primary text-white' : 'bg-light' ?>" style="max-width:80%">
                      <div class="small <?= $out ? '' : 'text-muted' ?>"><?= $out ? 'School' . ($m['sent_by'] ? ' (' . $h($m['sent_by']) . ')' : '') : 'Them' ?> · <?= $h(date('j M, g:ia', strtotime($m['received_at']))) ?></div>
                      <div class="small" style="white-space:pre-line"><?= $h($m['body']) ?></div>
                      <?= msg_attachments_html($files[(int) $m['id']] ?? [], 'attachment.php?id=') ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="card-footer">
                <div class="row">
                  <div class="col-md-6 mb-3 mb-md-0">
                    <form method="post" action="whatsapp-replies.php?show=unknown">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="action" value="reply">
                      <input type="hidden" name="phone" value="<?= $h($phone) ?>">
                      <label class="small font-weight-bold" for="reply<?= $key ?>">Reply on WhatsApp</label>
                      <?php if ($open && wa_configured()): ?>
                        <textarea class="form-control form-control-sm mb-2" id="reply<?= $key ?>" name="body" data-keep="<?= $h(substr(hash('sha256', (string) $phone), 0, 16)) ?>" rows="2" maxlength="4000" required><?= $draft['phone'] === (string) $phone ? $h($draft['body']) : '' ?></textarea>
                        <button class="btn btn-sm btn-primary">Send reply</button>
                        <small class="text-muted d-block mt-1">Allowed until <?= $h(date('D g:ia', strtotime($t['last_in']) + 86400)) ?> (24 hours after their last message).</small>
                      <?php else: ?>
                        <p class="small text-muted mb-0" id="reply<?= $key ?>"><?= wa_configured() ? 'More than 24 hours have passed since their last message, so WhatsApp will not deliver a reply. Call them, or wait until they write again.' : 'WhatsApp is not set up.' ?></p>
                      <?php endif; ?>
                    </form>
                  </div>
                  <div class="col-md-6">
                    <form method="post" action="whatsapp-replies.php?show=unknown" onsubmit="return this.parent_id.value ? true : (alert('Choose the parent.'), false);">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="action" value="link">
                      <input type="hidden" name="phone" value="<?= $h($phone) ?>">
                      <label class="small font-weight-bold" for="parent<?= $key ?>">This is a parent</label>
                      <select class="form-control form-control-sm js-parent mb-2" id="parent<?= $key ?>" name="parent_id" style="width:100%">
                        <option value="">Choose the parent…</option>
                        <?php foreach ($parents as $p): ?>
                          <option value="<?= (int) $p['id'] ?>"><?= $h($p['name']) ?><?= trim((string) $p['phoneNumber']) !== '' ? ' (has a number)' : '' ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="save<?= $key ?>" name="save_number" value="1" checked>
                        <label class="custom-control-label small" for="save<?= $key ?>">Save +<?= $h($phone) ?> on the parent's record if they have no number</label>
                      </div>
                      <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="replace<?= $key ?>" name="replace_number" value="1">
                        <label class="custom-control-label small" for="replace<?= $key ?>">Replace the number they already have</label>
                      </div>
                      <button class="btn btn-sm btn-outline-primary">Link and move to a ticket</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
        <div class="card shadow">
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead><tr><th>Received</th><th>From</th><th>Message</th><th>Ticket</th><th></th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="5" class="text-muted text-center py-4">No WhatsApp messages yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): $out = $r['msg_type'] === 'outgoing'; ?>
                  <tr>
                    <td class="small text-nowrap"><?= $h(date('j M Y, g:ia', strtotime($r['received_at']))) ?></td>
                    <td class="small">
                      <?php if ($out): ?>
                        <span class="badge badge-primary">School reply</span> <?= $h($r['sent_by'] ?: '') ?>
                        <div class="text-muted">to +<?= $h($r['phone']) ?></div>
                      <?php else: ?>
                        <?php if ($r['parent_id']): ?>
                          <a href="../academics/parent.php?parent_id=<?= (int) $r['parent_id'] ?>"><?= $h($r['parent_name'] ?: 'Parent') ?></a>
                        <?php else: ?>
                          <a href="whatsapp-replies.php?show=unknown" class="badge badge-warning">Unknown</a> <?= $h($r['profile_name'] ?: '') ?>
                        <?php endif; ?>
                        <div class="text-muted">+<?= $h($r['phone']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="small" style="white-space:pre-line;min-width:200px"><?= $h($r['body']) ?><?= msg_attachments_html($files[(int) $r['id']] ?? [], 'attachment.php?id=') ?></td>
                    <td class="small"><?= $r['ticket_id'] ? '<a href="support-tickets.php?id=' . (int) $r['ticket_id'] . '">' . $h(ticket_ref((int) $r['ticket_id'])) . '</a>' : '—' ?></td>
                    <td class="text-right">
                      <form method="post" onsubmit="return confirm('Remove this message (and any file with it) from the list?');">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-link text-danger p-0" aria-label="Remove"><span class="fe fe-trash-2"></span></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>
        <p class="small text-muted mt-3">Photos, documents and voice notes people send are saved here (up to 16 MB each). Parents can reply STOP to turn off school WhatsApp messages and START to turn them back on.</p>
      </div>
    </div>
  </div>
</main>
<?php
if ($parents) {
    $extraScripts = <<<'JS'
<script src="../js/select2.min.js"></script>
<script>
$(function () { if ($.fn.select2) { $('.js-parent').select2({ theme: 'bootstrap4', placeholder: 'Choose the parent…' }); } });
</script>
JS;
}
$extraScripts = ($extraScripts ?? '') . keep_message();
require_once __DIR__ . '/../includes/foot.php';
