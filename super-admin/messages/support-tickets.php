<?php
// Messages > Support Tickets.
//
// Parents open tickets from the parent portal ("Help & Support"), teachers and
// admins from "Help requests" in theirs. Here the school sees every ticket,
// replies, and moves it through open → in progress → resolved / closed. The
// person who asked is emailed when the school replies or closes it; staff also
// get it in their portal messages.
declare(strict_types=1);

$pageTitle  = 'Help requests';
$activePage = 'support-tickets';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/support-tickets.php';
require_once __DIR__ . '/../../includes/message-send.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$staffName = trim((string) ($full_name ?? '')) ?: 'School office';

$dbError = null;
try {
    tickets_ensure_tables($pdo);
} catch (PDOException $e) {
    error_log('support tickets: ' . $e->getMessage());
    $dbError = 'Help requests are unavailable: the database tables could not be created. Please run the latest migration.';
}

require_once __DIR__ . '/../../includes/keep-message.php';
keep_message_guard();
$flash = $_SESSION['ticket_flash'] ?? null;
unset($_SESSION['ticket_flash']);
$back = function (string $type, string $msg, int $id = 0) {
    if ($type !== 'success' && ($_POST['action'] ?? '') === 'reply') { // not sent: keep what was typed
        $_SESSION['ticket_draft'] = ['id' => (int) ($_POST['ticket_id'] ?? 0), 'body' => (string) ($_POST['body'] ?? ''), 'status' => (string) ($_POST['status'] ?? '')];
    }
    if ($type === 'success') {
        keep_message_sent();
    }
    $_SESSION['ticket_flash'] = ['type' => $type, 'message' => $msg];
    header('Location: support-tickets.php' . ($id ? '?id=' . $id : ''));
    exit;
};

// ---------- Actions ----------
if (!$dbError && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $back('danger', 'Your session expired. Please try again.', (int) ($_POST['ticket_id'] ?? 0));
    }
    $id = (int) ($_POST['ticket_id'] ?? 0);
    $ticket = $id ? ticket_get($pdo, $id) : null;
    if (!$ticket) {
        $back('danger', 'That ticket no longer exists.');
    }
    $action = (string) ($_POST['action'] ?? '');
    $ref = ticket_ref($id);
    ['label' => $portalName, 'url' => $portal] = ticket_asker_portal($pdo, $SCH, $ticket);
    unset($_SESSION['attention_cache']); // the bell counts what is waiting: refresh it

    if ($action === 'reply') {
        $body = ticket_clean((string) ($_POST['body'] ?? ''), 5000, true);
        $status = (string) ($_POST['status'] ?? '');
        if ($body === '') {
            $back('danger', 'Write a reply first.', $id);
        }
        if (!isset(TICKET_STATUSES[$status])) {
            $status = $ticket['status'] === 'open' ? 'in_progress' : $ticket['status'];
        }
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'school', ?, ?, ?)")
            ->execute([$id, (int) $user_id, $staffName, $body]);
        $pdo->prepare("UPDATE support_tickets SET status = ?, last_reply_by = 'school' WHERE id = ?")->execute([$status, $id]);
        $pdo->commit();
        if ($ticket['requester_type'] === 'parent') {
            require_once __DIR__ . '/../../includes/push.php';
            push_note($pdo, 'parent', [$ticket['requester_id']], 'Reply from school', 'The school answered your help request.', 'dashboard/support.php?id=' . $id, 'help' . $id, 'help_answer');
        }
        ticket_mail($SCH, [(string) $ticket['requester_email']],
            "Re: [$ref] " . $ticket['subject'],
            "Dear " . ($ticket['requester_name'] ?: ($ticket['requester_type'] === 'staff' ? 'colleague' : 'parent')) . ",\n\n"
            . $SCH['name'] . " has replied to your support request $ref:\n\n"
            . $body . "\n\n"
            . 'Status: ' . TICKET_STATUSES[$status][0] . "\n"
            . ($portal ? "\nView or reply: $portal\n" : '')
            . "\nThe " . $SCH['name'] . " Team\n");
        ticket_staff_inbox($pdo, $ticket, "Reply to your help request $ref: " . $ticket['subject'],
            $body . "\n\nStatus: " . TICKET_STATUSES[$status][0] . ".\nTo write back, open Help requests ($ref).", 'Reply from school', 'The school answered your help request.');
        // Tickets that came from WhatsApp: answer on WhatsApp too while Meta allows free text (24 hours)
        $waNote = '';
        $wa = $ticket['category'] === 'whatsapp' ? msg_ticket_wa_last($pdo, $id) : null;
        if ($wa) {
            if (time() - $wa['at'] < 86400) {
                $r = wa_send_text($wa['phone'], $body . "\n\n- " . $SCH['name']);
                $waNote = $r['ok'] ? ' Sent on WhatsApp too.' : ' WhatsApp could not send it: ' . $r['error'];
            } else {
                $waNote = ' Not sent on WhatsApp: more than 24 hours have passed since their last WhatsApp message, so only email and the parent portal carry it.';
            }
        }
        $back('success', 'Reply sent' . ($ticket['requester_email'] ? ' and ' . ($ticket['requester_type'] === 'staff' ? 'they were' : 'the parent was') . ' emailed.' : '.') . $waNote, $id);
    }

    if ($action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!isset(TICKET_STATUSES[$status])) {
            $back('danger', 'Choose a valid status.', $id);
        }
        if ($status !== $ticket['status']) {
            $pdo->prepare('UPDATE support_tickets SET status = ? WHERE id = ?')->execute([$status, $id]);
            if (in_array($status, ['resolved', 'closed'], true)) {
                ticket_mail($SCH, [(string) $ticket['requester_email']],
                    "[$ref] " . $ticket['subject'] . ' — ' . TICKET_STATUSES[$status][0],
                    "Dear " . ($ticket['requester_name'] ?: ($ticket['requester_type'] === 'staff' ? 'colleague' : 'parent')) . ",\n\n"
                    . "Your support request $ref has been marked " . strtolower(TICKET_STATUSES[$status][0]) . ".\n"
                    . "If you still need help, reply in $portalName and we'll pick it up again.\n"
                    . ($portal ? "\n$portal\n" : '')
                    . "\nThe " . $SCH['name'] . " Team\n");
                ticket_staff_inbox($pdo, $ticket, "Help request $ref: " . strtolower(TICKET_STATUSES[$status][0]),
                    'Your help request "' . $ticket['subject'] . "\" ($ref) was marked " . strtolower(TICKET_STATUSES[$status][0]) . ".\nIf you still need help, open Help requests and write back.", 'Help request ' . strtolower(TICKET_STATUSES[$status][0]), 'Write back if you still need help.');
                if ($ticket['requester_type'] === 'parent') {
                    require_once __DIR__ . '/../../includes/push.php';
                    push_note($pdo, 'parent', [$ticket['requester_id']], 'Help request ' . strtolower(TICKET_STATUSES[$status][0]), 'Write back if you still need help.', 'dashboard/support.php?id=' . $id, 'help' . $id, 'help_answer');
                }
            }
        }
        $back('success', 'Status changed to ' . TICKET_STATUSES[$status][0] . '.', $id);
    }

    if ($action === 'priority') {
        $p = (string) ($_POST['priority'] ?? '');
        if (isset(TICKET_PRIORITIES[$p])) {
            $pdo->prepare('UPDATE support_tickets SET priority = ? WHERE id = ?')->execute([$p, $id]);
        }
        $back('success', 'Priority updated.', $id);
    }

    if ($action === 'delete') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM support_ticket_replies WHERE ticket_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM support_tickets WHERE id = ?')->execute([$id]);
        $pdo->commit();
        $back('success', "Ticket $ref deleted.");
    }
    $back('danger', 'Unknown action.', $id);
}

// ---------- View data ----------
$viewId = (int) ($_GET['id'] ?? 0);
$ticket = (!$dbError && $viewId) ? ticket_get($pdo, $viewId) : null;
if ($viewId && !$ticket && !$dbError) {
    $flash = ['type' => 'warning', 'message' => 'That ticket no longer exists.'];
}
$replies = $ticket ? ticket_replies($pdo, $viewId) : [];
$draft = $ticket && (int) ($_SESSION['ticket_draft']['id'] ?? 0) === $viewId ? $_SESSION['ticket_draft'] : ['body' => '', 'status' => ''];
unset($_SESSION['ticket_draft']);
$waFiles = $ticket && $ticket['category'] === 'whatsapp' ? msg_ticket_files($pdo, $viewId) : []; // photos / documents sent on WhatsApp

$filter = (string) ($_GET['status'] ?? 'active');
$counts = ['active' => 0, 'waiting' => 0, 'all' => 0] + array_fill_keys(array_keys(TICKET_STATUSES), 0);
$list = [];
if (!$dbError && !$ticket) {
    foreach ($pdo->query('SELECT status, COUNT(*) n FROM support_tickets GROUP BY status') as $r) {
        $counts[$r['status']] = (int) $r['n'];
        $counts['all'] += (int) $r['n'];
        if (in_array($r['status'], ['open', 'in_progress'], true)) {
            $counts['active'] += (int) $r['n'];
        }
    }
    $counts['waiting'] = (int) $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress') AND last_reply_by = 'requester'")->fetchColumn();
    $where = match (true) {
        $filter === 'waiting' => "t.status IN ('open','in_progress') AND t.last_reply_by = 'requester'",
        $filter === 'all' => '1',
        $filter === 'active' => "t.status IN ('open','in_progress')",
        isset(TICKET_STATUSES[$filter]) => 't.status = ' . $pdo->quote($filter),
        default => "t.status IN ('open','in_progress')",
    };
    $list = $pdo->query("SELECT t.*,
            TRIM(CONCAT(COALESCE(p.firstName, s.first_name, ''), ' ', COALESCE(p.lastName, s.last_name, ''))) AS requester_name,
            (SELECT COUNT(*) FROM support_ticket_replies r WHERE r.ticket_id = t.id) AS reply_count
        FROM support_tickets t
        LEFT JOIN parents p ON t.requester_type = 'parent' AND p.id = t.requester_id
        LEFT JOIN staffs s ON t.requester_type = 'staff' AND s.id = t.requester_id
        WHERE $where
        ORDER BY FIELD(t.status, 'open', 'in_progress', 'resolved', 'closed'), FIELD(t.priority, 'high', 'normal', 'low'), t.updated_at DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
}
$fmtDate = fn($d) => $d ? date('j M Y, g:ia', strtotime((string) $d)) : '';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<style>
  .ticket-msg { border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; max-width: 760px; }
  .ticket-msg.from-parent { background: var(--surface-2); color: var(--text); }
  .ticket-msg.from-school { background: var(--accent-subtle-2); color: var(--text); margin-left: auto; }
  .ticket-msg .meta { font-size: .8rem; color: var(--text-2); margin-bottom: 6px; }
  .ticket-msg .body { white-space: pre-wrap; word-wrap: break-word; }
  .ticket-row { cursor: pointer; }
  .prio-high { color: var(--bad-text); font-weight: 600; }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">

        <?php if ($dbError): ?>
          <div class="alert alert-danger mt-3"><?= $h($dbError) ?></div>
        <?php endif; ?>

        <?php if ($ticket): ?>
          <div class="row align-items-center my-3">
            <div class="col">
              <a href="support-tickets.php" class="small text-muted"><span class="fe fe-arrow-left"></span> All tickets</a>
              <h2 class="page-title mb-1 mt-1"><?= $h($ticket['subject']) ?></h2>
              <p class="text-muted mb-0"><?= $h(ticket_ref((int) $ticket['id'])) ?> · <?= $h(TICKET_CATEGORIES[$ticket['category']] ?? $ticket['category']) ?>
                · opened <?= $h($fmtDate($ticket['created_at'])) ?></p>
            </div>
            <div class="col-auto"><?= ticket_status_badge($ticket['status']) ?></div>
          </div>

          <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

          <div class="row">
            <div class="col-lg-8">
              <div class="card shadow mb-4">
                <div class="card-body">
                  <?php foreach ($replies as $r):
                      $school = $r['author_type'] === 'school'; ?>
                    <div class="ticket-msg <?= $school ? 'from-school' : 'from-parent' ?>">
                      <div class="meta"><strong><?= $h($r['author_name'] ?: ($school ? 'School' : ucfirst((string) $r['author_type']))) ?></strong>
                        <?= $school ? '<span class="badge badge-primary ml-1">School</span>' : '' ?> · <?= $h($fmtDate($r['created_at'])) ?></div>
                      <div class="body"><?= $h($r['body']) ?></div>
                      <?= msg_attachments_html($waFiles[(int) $r['id']] ?? [], 'attachment.php?id=') ?>
                    </div>
                  <?php endforeach; ?>
                  <?= msg_attachments_html($waFiles[0] ?? [], 'attachment.php?id=') ?>
                  <?php if (!$replies): ?><p class="text-muted mb-0">No messages yet.</p><?php endif; ?>
                </div>
              </div>

              <div class="card shadow mb-4">
                <div class="card-header"><strong>Reply</strong></div>
                <form method="post" class="card-body" id="replyForm">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="action" value="reply">
                  <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                  <div class="form-group">
                    <label for="replyBody" class="sr-only">Your reply</label>
                    <textarea class="form-control" id="replyBody" name="body" data-keep="reply-<?= $viewId ?>" rows="5" maxlength="5000" required
                      placeholder="Write your reply to <?= $h($ticket['requester_name'] ?: ($ticket['requester_type'] === 'staff' ? 'them' : 'the parent')) ?>…"><?= $h($draft['body']) ?></textarea>
                    <?php if ($ticket['category'] === 'whatsapp'): $waLast = msg_ticket_wa_last($pdo, (int) $ticket['id']); ?>
                      <small class="text-muted d-block mt-1"><span class="fe fe-message-circle"></span> This came in on WhatsApp. <?= $waLast && time() - $waLast['at'] < 86400 ? 'Your reply also goes back on WhatsApp (allowed until ' . $h(date('D g:ia', $waLast['at'] + 86400)) . ').' : 'More than 24 hours have passed since their last WhatsApp message, so WhatsApp will not carry your reply; email and the parent portal will.' ?></small>
                    <?php endif; ?>
                  </div>
                  <div class="form-row align-items-end">
                    <div class="form-group col-sm-6 mb-sm-0">
                      <label for="replyStatus" class="small text-muted">After sending, mark as</label>
                      <select class="form-control" id="replyStatus" name="status">
                        <?php foreach (TICKET_STATUSES as $k => [$label]): ?>
                          <option value="<?= $k ?>"<?= $k === (isset(TICKET_STATUSES[$draft['status']]) ? $draft['status'] : ($ticket['status'] === 'open' ? 'in_progress' : $ticket['status'])) ? ' selected' : '' ?>><?= $h($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group col-sm-6 mb-0 text-sm-right">
                      <button type="submit" class="btn btn-primary"><span class="fe fe-send mr-1"></span> Send reply</button>
                    </div>
                  </div>
                  <?php if ($ticket['requester_email']): ?>
                    <p class="small text-muted mt-2 mb-0"><?= $ticket['requester_type'] === 'staff' ? 'They' : 'The parent' ?> will be emailed at <?= $h($ticket['requester_email']) ?>.</p>
                  <?php endif; ?>
                </form>
              </div>
            </div>

            <div class="col-lg-4">
              <div class="card shadow mb-4">
                <div class="card-header"><strong>From</strong></div>
                <div class="card-body">
                  <p class="mb-1"><strong><?= $h($ticket['requester_name'] ?: 'Unknown') ?></strong>
                    <span class="badge badge-light"><?= $h(ucfirst($ticket['requester_type'])) ?></span></p>
                  <?php if ($ticket['requester_email']): ?><p class="mb-1 small"><a href="mailto:<?= $h($ticket['requester_email']) ?>"><?= $h($ticket['requester_email']) ?></a></p><?php endif; ?>
                  <?php if ($ticket['requester_phone']): ?><p class="mb-0 small"><a href="tel:<?= $h($ticket['requester_phone']) ?>"><?= $h($ticket['requester_phone']) ?></a></p><?php endif; ?>
                  <?php if ($ticket['requester_type'] === 'parent'): ?>
                    <a class="btn btn-sm btn-outline-primary mt-3" href="../academics/parent.php?parent_id=<?= (int) $ticket['requester_id'] ?>">Parent profile</a>
                  <?php endif; ?>
                </div>
              </div>
              <div class="card shadow mb-4">
                <div class="card-header"><strong>Manage</strong></div>
                <div class="card-body">
                  <form method="post" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                    <label for="statusSel" class="small text-muted">Status</label>
                    <div class="input-group">
                      <select class="form-control" id="statusSel" name="status">
                        <?php foreach (TICKET_STATUSES as $k => [$label]): ?>
                          <option value="<?= $k ?>"<?= $k === $ticket['status'] ? ' selected' : '' ?>><?= $h($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">Save</button></div>
                    </div>
                  </form>
                  <form method="post" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="priority">
                    <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                    <label for="prioSel" class="small text-muted">Priority</label>
                    <div class="input-group">
                      <select class="form-control" id="prioSel" name="priority">
                        <?php foreach (TICKET_PRIORITIES as $k => $label): ?>
                          <option value="<?= $k ?>"<?= $k === $ticket['priority'] ? ' selected' : '' ?>><?= $h($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">Save</button></div>
                    </div>
                  </form>
                  <form method="post" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><span class="fe fe-trash-2"></span> Delete ticket</button>
                  </form>
                </div>
              </div>
            </div>
          </div>

        <?php elseif (!$dbError): ?>
          <div class="phead">
            <div>
              <h1 class="page-title">Help requests</h1>
              <p>Questions and problems parents send from <strong>Help &amp; Support</strong>, and teachers and admins from <strong>Help requests</strong>, in their portals.</p>
            </div>
          </div>
          <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

          <ul class="nav nav-pills mb-3">
            <?php foreach (['active' => 'Needs attention', 'waiting' => 'Awaiting our reply', 'open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed', 'all' => 'All'] as $k => $label): ?>
              <li class="nav-item"><a class="nav-link<?= $filter === $k ? ' active' : '' ?>" href="?status=<?= $k ?>"><?= $h($label) ?>
                <span class="badge badge-<?= $filter === $k ? 'light' : 'secondary' ?> ml-1"><?= (int) ($counts[$k] ?? 0) ?></span></a></li>
            <?php endforeach; ?>
          </ul>

          <div class="card shadow mb-4">
            <div class="card-body">
              <?php if (!$list): ?>
                <div class="text-center text-muted py-5">
                  <span class="fe fe-life-buoy fe-32 d-block mb-2"></span>
                  <?= $counts['all'] ? 'No help requests here.' : 'No help requests yet. When a parent or a member of staff asks for help in their portal, it will appear here.' ?>
                </div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-hover mb-0" id="ticketTable">
                    <thead><tr><th>Ticket</th><th>Subject</th><th>From</th><th>Category</th><th>Priority</th><th>Status</th><th>Last update</th></tr></thead>
                    <tbody>
                      <?php foreach ($list as $t): ?>
                        <tr class="ticket-row" data-href="?id=<?= (int) $t['id'] ?>">
                          <td class="text-muted small text-nowrap"><?= $h(ticket_ref((int) $t['id'])) ?></td>
                          <td><a href="?id=<?= (int) $t['id'] ?>"><strong><?= $h($t['subject']) ?></strong></a>
                            <?php if ($t['last_reply_by'] === 'requester' && in_array($t['status'], ['open', 'in_progress'], true)): ?>
                              <span class="badge badge-pill badge-danger ml-1">Awaiting reply</span>
                            <?php endif; ?>
                            <div class="small text-muted"><?= (int) $t['reply_count'] ?> message(s)</div></td>
                          <td><?= $h($t['requester_name'] ?: '—') ?><?= $t['requester_type'] === 'staff' ? ' <span class="badge badge-light">Staff</span>' : '' ?></td>
                          <td class="small"><?= $h(TICKET_CATEGORIES[$t['category']] ?? $t['category']) ?></td>
                          <td class="small <?= $t['priority'] === 'high' ? 'prio-high' : '' ?>"><?= $h(TICKET_PRIORITIES[$t['priority']] ?? $t['priority']) ?></td>
                          <td><?= ticket_status_badge($t['status']) ?></td>
                          <td class="small text-muted text-nowrap"><?= $h($fmtDate($t['updated_at'])) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('.ticket-row').on('click', function (e) { if (!$(e.target).closest('a').length) window.location = $(this).data('href'); });
  $('#deleteForm').on('submit', function () { return confirm('Delete this ticket and all its messages? This cannot be undone.'); });
});
</script>
JS;
$extraScripts = ($extraScripts ?? '') . keep_message();
require_once __DIR__ . '/../includes/foot.php';
