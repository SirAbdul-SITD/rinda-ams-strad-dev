<?php
// Parent portal > Help & Support.
// Parents open support tickets, follow the school's replies and answer back.
// They only ever see their own tickets.
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/support-tickets.php';
require_once __DIR__ . '/../../includes/keep-message.php';
keep_message_guard();
$page_title = 'Help & Support | ' . ($SCH['name'] ?? 'Rinda');

// "I have paid" was a message here before; it is a form of its own now. A saved link still leads there.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && is_string($_GET['subject'] ?? null) && strncmp($_GET['subject'], 'I have paid fees', 16) === 0) {
    header('Location: i-have-paid.php');
    exit;
}

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$csrf = $_SESSION['csrf_token'];
$parentId = (int) $user_id;

$dbError = null;
try {
    tickets_ensure_tables($pdo);
} catch (PDOException $e) {
    error_log('parent support: ' . $e->getMessage());
    $dbError = 'Help & Support is not available right now. Please contact the school directly.';
}

$flash = $_SESSION['support_flash'] ?? null;
unset($_SESSION['support_flash']);
$back = function (string $type, string $msg, int $id = 0) {
    if ($type !== 'success' && in_array($_POST['action'] ?? '', ['new', 'reply'], true)) { // not sent: keep what was typed
        $_SESSION[$_POST['action'] === 'new' ? 'support_draft' : 'support_reply'] = array_map(fn($v) => is_string($v) ? $v : '',
            array_intersect_key($_POST, array_flip(['subject', 'body', 'category', 'priority', 'ticket_id']))) + ['subject' => '', 'body' => '', 'category' => 'general', 'priority' => 'normal'];
    }
    if ($type === 'success') {
        keep_message_sent();
    }
    $_SESSION['support_flash'] = ['type' => $type, 'message' => $msg];
    header('Location: support.php' . ($id ? '?id=' . $id : ''));
    exit;
};
/** The ticket, only if it belongs to this parent. */
$own = function (int $id) use ($pdo, $parentId): ?array {
    $t = $id ? ticket_get($pdo, $id) : null;
    return ($t && $t['requester_type'] === 'parent' && (int) $t['requester_id'] === $parentId) ? $t : null;
};

if (!$dbError && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $back('danger', 'Your session expired. Please try again.', (int) ($_POST['ticket_id'] ?? 0));
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'new') {
        $subject  = ticket_clean((string) ($_POST['subject'] ?? ''), 160);
        $body     = ticket_clean((string) ($_POST['body'] ?? ''), 5000, true);
        $category = (string) ($_POST['category'] ?? 'general');
        $priority = (string) ($_POST['priority'] ?? 'normal');
        if (!isset(TICKET_CATEGORIES[$category]) || $category === 'whatsapp') {
            $category = 'general';
        }
        if (!isset(TICKET_PRIORITIES[$priority])) {
            $priority = 'normal';
        }
        if ($subject === '' || $body === '') {
            $back('danger', 'Please add a subject and describe what you need help with.');
        }
        // Simple flood guard: at most 5 new tickets an hour per parent.
        $recent = $pdo->prepare("SELECT COUNT(*) FROM support_tickets WHERE requester_type = 'parent' AND requester_id = ? AND created_at > NOW() - INTERVAL 1 HOUR");
        $recent->execute([$parentId]);
        if ((int) $recent->fetchColumn() >= 5) {
            $back('warning', 'You have opened several requests in the last hour. Please wait for the school to reply.');
        }
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO support_tickets (requester_type, requester_id, subject, category, priority) VALUES ('parent', ?, ?, ?, ?)")
            ->execute([$parentId, $subject, $category, $priority]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'parent', ?, ?, ?)")
            ->execute([$id, $parentId, $full_name, $body]);
        $pdo->commit();
        unset($_SESSION['support_draft']);
        $ref = ticket_ref($id);
        require_once __DIR__ . '/../../includes/notices.php';
        notice_owners($pdo, 'help_new', 'New help request', 'A parent wrote to the school for help.', 'messages/support-tickets.php?id=' . $id, 't' . $id);
        ticket_mail($SCH, $SCH['notify_list'] ?? [],
            "[$ref] New support request: $subject",
            "A parent has asked for help in the parent portal.\n\n"
            . "Ticket:   $ref\nFrom:     $full_name" . ($user_email !== '' ? " ($user_email)" : '') . "\n"
            . 'Category: ' . TICKET_CATEGORIES[$category] . "\nPriority: " . TICKET_PRIORITIES[$priority] . "\n\n"
            . $body . "\n\nAnswer it in Rinda: Messages > Help requests.\n",
            (string) $user_email);
        $back('success', "Thank you! Your request $ref has been sent to the school. " . ($user_email !== '' ? "You'll get an email when they reply." : 'Their reply will be here.'), $id);
    }

    if ($action === 'reply') {
        $id = (int) ($_POST['ticket_id'] ?? 0);
        $t = $own($id);
        if (!$t) {
            $back('danger', 'That request could not be found.');
        }
        $body = ticket_clean((string) ($_POST['body'] ?? ''), 5000, true);
        if ($body === '') {
            $back('danger', 'Write a message first.', $id);
        }
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'parent', ?, ?, ?)")
            ->execute([$id, $parentId, $full_name, $body]);
        // A reply re-opens a resolved or closed request.
        $pdo->prepare("UPDATE support_tickets SET last_reply_by = 'requester',
                status = IF(status IN ('resolved','closed'), 'open', status) WHERE id = ?")->execute([$id]);
        $pdo->commit();
        $ref = ticket_ref($id);
        require_once __DIR__ . '/../../includes/notices.php';
        notice_owners($pdo, 'help_new', 'Reply to a help request', 'A parent wrote back about a help request.', 'messages/support-tickets.php?id=' . $id, 't' . $id);
        ticket_mail($SCH, $SCH['notify_list'] ?? [],
            "Re: [$ref] " . $t['subject'],
            "$full_name replied to support request $ref:\n\n$body\n\nAnswer it in Rinda: Messages > Help requests.\n",
            (string) $user_email);
        $back('success', 'Message sent.', $id);
    }

    if ($action === 'close') {
        $id = (int) ($_POST['ticket_id'] ?? 0);
        if ($own($id)) {
            $pdo->prepare("UPDATE support_tickets SET status = 'resolved', last_reply_by = 'requester' WHERE id = ?")->execute([$id]);
            $back('success', 'Glad we could help! The request is marked resolved.', $id);
        }
        $back('danger', 'That request could not be found.');
    }
    $back('danger', 'Unknown action.');
}

$viewId = (int) ($_GET['id'] ?? 0);
$ticket = (!$dbError && $viewId) ? $own($viewId) : null;
if ($viewId && !$ticket && !$dbError && !$flash) {
    $flash = ['type' => 'warning', 'message' => 'That request could not be found.'];
}
$replies = $ticket ? ticket_replies($pdo, $viewId) : [];
if ($ticket) {
    // Seen: drop it from the bell until the school replies again.
    require_once __DIR__ . '/../../includes/parent-notify.php';
    parent_ticket_seen($pdo, $parentId, (int) $ticket['id']);
}
$mine = [];
if (!$dbError && !$ticket) {
    $st = $pdo->prepare("SELECT t.*, (SELECT COUNT(*) FROM support_ticket_replies r WHERE r.ticket_id = t.id) AS n
        FROM support_tickets t WHERE requester_type = 'parent' AND requester_id = ? ORDER BY updated_at DESC");
    $st->execute([$parentId]);
    $mine = $st->fetchAll(PDO::FETCH_ASSOC);
}
$draft = $_SESSION['support_draft'] ?? ['subject' => mb_substr(trim((string) ($_GET['subject'] ?? '')), 0, 160), 'body' => '', 'category' => (string) ($_GET['category'] ?? 'general'), 'priority' => 'normal'];
$typed = $ticket && (int) ($_SESSION['support_reply']['ticket_id'] ?? 0) === $viewId ? (string) $_SESSION['support_reply']['body'] : '';
unset($_SESSION['support_reply']);
$fmtDate = fn($d) => $d ? date('j M Y, g:ia', strtotime((string) $d)) : '';
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <style>
    .ticket-msg { border-radius: 14px; padding: 12px 14px; margin-bottom: 12px; max-width: 92%; }
    .ticket-msg.mine { background: var(--accent-subtle-2); color: var(--text); margin-left: auto; }
    .ticket-msg.school { background: var(--surface-2); color: var(--text); }
    .ticket-msg .meta { font-size: .8rem; color: var(--text-2); margin-bottom: 4px; }
    .ticket-msg .body { white-space: pre-wrap; word-wrap: break-word; }
    .ticket-item { display: block; color: inherit; border-bottom: 1px solid var(--border); padding: 12px 4px; }
    .ticket-item:last-child { border-bottom: 0; }
    .ticket-item:hover { background: var(--surface-2); text-decoration: none; color: inherit; }
  </style>
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-lg-10 col-xl-9">

            <?php if ($ticket): ?>
              <div class="my-3">
                <a href="support.php" class="small text-muted"><span class="fe fe-arrow-left"></span> All my requests</a>
                <h2 class="page-title mb-1 mt-1"><?= $h($ticket['subject']) ?></h2>
                <p class="text-muted mb-0"><?= $h(ticket_ref((int) $ticket['id'])) ?> · <?= $h(TICKET_CATEGORIES[$ticket['category']] ?? '') ?> · <?= ticket_status_badge($ticket['status']) ?></p>
              </div>
              <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

              <div class="card shadow mb-4">
                <div class="card-body">
                  <?php foreach ($replies as $r):
                      $school = $r['author_type'] === 'school'; ?>
                    <div class="ticket-msg <?= $school ? 'school' : 'mine' ?>">
                      <div class="meta"><strong><?= $school ? $h($SCH['name'] ?? 'School') : 'You' ?></strong> · <?= $h($fmtDate($r['created_at'])) ?></div>
                      <div class="body"><?= $h($r['body']) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="card shadow mb-4">
                <form method="post" class="card-body">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="action" value="reply">
                  <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                  <div class="form-group">
                    <label for="replyBody"><?= in_array($ticket['status'], ['resolved', 'closed'], true) ? 'Still need help? Send a message to re-open this request' : 'Add a message' ?></label>
                    <textarea id="replyBody" name="body" data-keep="reply-<?= $viewId ?>" class="form-control" rows="4" maxlength="5000" required><?= $h($typed) ?></textarea>
                  </div>
                  <button type="submit" class="btn btn-primary"><span class="fe fe-send mr-1"></span> Send</button>
                </form>
                <?php if (!in_array($ticket['status'], ['resolved', 'closed'], true)): ?>
                  <form method="post" class="card-footer bg-white">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="close">
                    <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>">
                    <span class="small text-muted mr-2">Problem sorted?</span>
                    <button type="submit" class="btn btn-sm btn-outline-success">Mark as resolved</button>
                  </form>
                <?php endif; ?>
              </div>

            <?php else: ?>
              <div class="row align-items-center my-3">
                <div class="col">
                  <h2 class="page-title mb-1">Help &amp; Support</h2>
                  <p class="text-muted mb-0">Ask the school a question or report a problem. We'll reply here<?= $user_email !== '' ? ' and by email' : '' ?>.</p>
                </div>
              </div>
              <?php if ($dbError): ?><div class="alert alert-danger"><?= $h($dbError) ?></div><?php endif; ?>
              <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

              <?php if (!$dbError): ?>
              <div class="row">
                <div class="col-lg-7 mb-4">
                  <div class="card shadow h-100">
                    <div class="card-header"><strong>New request</strong></div>
                    <div class="card-body pb-0"><a href="i-have-paid.php">Have you paid fees? Send the slip here</a></div>
                    <form method="post" class="card-body">
                      <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                      <input type="hidden" name="action" value="new">
                      <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-control" maxlength="160" required value="<?= $h($draft['subject']) ?>" placeholder="e.g. Question about second term fees">
                      </div>
                      <div class="form-row">
                        <div class="form-group col-sm-7">
                          <label for="category">Topic</label>
                          <select id="category" name="category" class="form-control">
                            <?php foreach (TICKET_CATEGORIES as $k => $label): if ($k === 'whatsapp') { continue; } ?>
                              <option value="<?= $k ?>"<?= $k === $draft['category'] ? ' selected' : '' ?>><?= $h($label) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="form-group col-sm-5">
                          <label for="priority">How urgent?</label>
                          <select id="priority" name="priority" class="form-control">
                            <?php foreach (TICKET_PRIORITIES as $k => $label): ?>
                              <option value="<?= $k ?>"<?= $k === $draft['priority'] ? ' selected' : '' ?>><?= $h($label) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="body">How can we help?</label>
                        <textarea id="body" name="body" data-keep="new" class="form-control" rows="6" maxlength="5000" required placeholder="Tell us what you need. Include your child's name and class if it's about them."><?= $h($draft['body']) ?></textarea>
                      </div>
                      <button type="submit" class="btn btn-primary"><span class="fe fe-send mr-1"></span> Send to school</button>
                    </form>
                  </div>
                </div>
                <div class="col-lg-5 mb-4">
                  <div class="card shadow h-100">
                    <div class="card-header"><strong>My requests</strong></div>
                    <div class="card-body py-2">
                      <?php if (!$mine): ?>
                        <p class="text-muted my-4 text-center">You haven't asked for help yet.</p>
                      <?php endif; ?>
                      <?php foreach ($mine as $t): ?>
                        <a class="ticket-item" href="?id=<?= (int) $t['id'] ?>">
                          <div class="d-flex justify-content-between align-items-start">
                            <strong class="mr-2"><?= $h($t['subject']) ?></strong><?= ticket_status_badge($t['status']) ?>
                          </div>
                          <div class="small text-muted"><?= $h(ticket_ref((int) $t['id'])) ?> · <?= $h($fmtDate($t['updated_at'])) ?>
                            <?php if ($t['last_reply_by'] === 'school' && in_array($t['status'], ['open', 'in_progress'], true)): ?>
                              · <span class="text-primary">New reply</span>
                            <?php endif; ?></div>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
              <?php endif; ?>
              <?php unset($_SESSION['support_draft']); ?>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </main>
  </div>
  <?= keep_message() ?>
  <?php include('../includes/footer.php'); ?>
</body>

</html>
