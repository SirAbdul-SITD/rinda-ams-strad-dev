<?php
/**
 * "Help requests" for people who work at the school: a teacher (staff portal) or
 * an admin (admin portal) asks management something, follows the answer and
 * writes back. The same tickets as the parent portal's Help & Support; the owner
 * answers them in Messages > Help requests.
 *
 *   $viewer = ['id' => staff id, 'name' => ..., 'email' => ..., 'self' => 'support.php'];
 *   $sup = support_staff_page($pdo, $viewer, $SCH);   // handles the forms, before any output
 *   echo support_staff_html($sup, $viewer);
 *
 * Everyone sees only their own requests.
 */
require_once __DIR__ . '/support-tickets.php';

if (!function_exists('support_staff_page')) {
    /** The ticket, only if this staff member opened it. */
    function support_staff_own(PDO $pdo, int $staffId, int $id): ?array
    {
        $t = $id > 0 ? ticket_get($pdo, $id) : null;
        return $t && $t['requester_type'] === 'staff' && (int) $t['requester_id'] === $staffId ? $t : null;
    }

    /** Topics offered to staff (parents have a few that only make sense for them). */
    function support_staff_topics(): array
    {
        return array_diff_key(TICKET_CATEGORIES, ['whatsapp' => 1, 'admission' => 1, 'services' => 1]);
    }

    function support_staff_page(PDO $pdo, array $viewer, array $SCH): array
    {
        require_once __DIR__ . '/keep-message.php';
        keep_message_guard();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrf = $_SESSION['csrf_token'];
        $me = (int) $viewer['id'];
        $name = trim((string) $viewer['name']) ?: 'Staff member';
        $email = (string) ($viewer['email'] ?? '');
        $flash = $_SESSION['staff_support_flash'] ?? null;
        unset($_SESSION['staff_support_flash']);
        $out = ['csrf' => $csrf, 'flash' => $flash, 'error' => '', 'ticket' => null, 'replies' => [], 'mine' => []];
        try {
            tickets_ensure_tables($pdo);
        } catch (PDOException $e) {
            error_log('staff support: ' . $e->getMessage());
            $out['error'] = 'Help requests are not available right now. Please contact the school office directly.';
            return $out;
        }
        $back = function (string $type, string $msg, int $id = 0) use ($viewer) {
            if ($type === 'success') {
                keep_message_sent();
            }
            $_SESSION['staff_support_flash'] = ['type' => $type, 'message' => $msg];
            header('Location: ' . $viewer['self'] . ($id ? '?id=' . $id : ''), true, 303);
            exit;
        };

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
                $back('danger', 'Your session expired. Please try again.');
            }
            $action = (string) ($_POST['action'] ?? '');
            $body = ticket_clean((string) ($_POST['body'] ?? ''), 5000, true);
            if ($action === 'new') {
                $subject = ticket_clean((string) ($_POST['subject'] ?? ''), 160);
                $category = (string) ($_POST['category'] ?? 'general');
                $category = isset(support_staff_topics()[$category]) ? $category : 'general';
                $priority = (string) ($_POST['priority'] ?? 'normal');
                $priority = isset(TICKET_PRIORITIES[$priority]) ? $priority : 'normal';
                if ($subject === '' || $body === '') {
                    $_SESSION['staff_support_draft'] = compact('subject', 'body', 'category', 'priority');
                    $back('danger', 'Please add a subject and describe what you need help with.');
                }
                $st = $pdo->prepare("SELECT COUNT(*) FROM support_tickets WHERE requester_type = 'staff' AND requester_id = ? AND created_at > NOW() - INTERVAL 1 HOUR");
                $st->execute([$me]);
                if ((int) $st->fetchColumn() >= 5) {
                    $_SESSION['staff_support_draft'] = compact('subject', 'body', 'category', 'priority'); // not sent: keep what was typed
                    $back('warning', 'You have opened several requests in the last hour. Please wait for a reply.');
                }
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO support_tickets (requester_type, requester_id, subject, category, priority) VALUES ('staff', ?, ?, ?, ?)")
                    ->execute([$me, $subject, $category, $priority]);
                $id = (int) $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'staff', ?, ?, ?)")
                    ->execute([$id, $me, mb_substr($name, 0, 160), $body]);
                $pdo->commit();
                unset($_SESSION['staff_support_draft']);
                $ref = ticket_ref($id);
                require_once __DIR__ . '/notices.php';
                notice_owners($pdo, 'help_new', 'Help request', 'Someone wrote to the school for help.', 'messages/support-tickets.php?id=' . $id, (string) $id);
                ticket_mail($SCH, $SCH['notify_list'] ?? [], "[$ref] New help request from staff: $subject",
                    "A member of staff has asked for help.\n\nTicket:   $ref\nFrom:     $name" . ($email !== '' ? " ($email)" : '') . "\n"
                    . 'Category: ' . TICKET_CATEGORIES[$category] . "\nPriority: " . TICKET_PRIORITIES[$priority] . "\n\n"
                    . $body . "\n\nAnswer it in Rinda: Messages > Help requests.\n", $email);
                $back('success', "Your request $ref has been sent to the school management. You will get a message here when they reply.", $id);
            }
            $id = (int) ($_POST['ticket_id'] ?? 0);
            $t = support_staff_own($pdo, $me, $id);
            if (!$t) {
                $back('danger', 'That request could not be found.');
            }
            if ($action === 'reply') {
                if ($body === '') {
                    $back('danger', 'Write a message first.', $id);
                }
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO support_ticket_replies (ticket_id, author_type, author_id, author_name, body) VALUES (?, 'staff', ?, ?, ?)")
                    ->execute([$id, $me, mb_substr($name, 0, 160), $body]);
                // Writing back re-opens a resolved or closed request.
                $pdo->prepare("UPDATE support_tickets SET last_reply_by = 'requester', updated_at = NOW(),
                        status = IF(status IN ('resolved','closed'), 'open', status) WHERE id = ?")->execute([$id]);
                $pdo->commit();
                $ref = ticket_ref($id);
                require_once __DIR__ . '/notices.php';
                notice_owners($pdo, 'help_new', 'Help request', 'Someone wrote to the school for help.', 'messages/support-tickets.php?id=' . $id, (string) $id);
                ticket_mail($SCH, $SCH['notify_list'] ?? [], "Re: [$ref] " . $t['subject'],
                    "$name replied to help request $ref:\n\n$body\n\nAnswer it in Rinda: Messages > Help requests.\n", $email);
                $back('success', 'Message sent.', $id);
            }
            if ($action === 'close') {
                $pdo->prepare("UPDATE support_tickets SET status = 'resolved' WHERE id = ?")->execute([$id]);
                $back('success', 'The request is marked resolved.', $id);
            }
            $back('danger', 'Unknown action.');
        }

        $viewId = (int) ($_GET['id'] ?? 0);
        $out['ticket'] = support_staff_own($pdo, $me, $viewId);
        if ($out['ticket']) {
            $out['replies'] = ticket_replies($pdo, $viewId);
        } else {
            if ($viewId && !$flash) {
                $out['flash'] = ['type' => 'warning', 'message' => 'That request could not be found.'];
            }
            $st = $pdo->prepare("SELECT * FROM support_tickets WHERE requester_type = 'staff' AND requester_id = ? ORDER BY updated_at DESC, id DESC");
            $st->execute([$me]);
            $out['mine'] = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return $out;
    }

    function support_staff_html(array $sup, array $viewer): string
    {
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $date = fn($d) => $d ? date('j M Y, g:ia', strtotime((string) $d)) : '';
        $t = $sup['ticket'];
        $done = $t && in_array($t['status'], ['resolved', 'closed'], true);
        $d = ($_SESSION['staff_support_draft'] ?? []) + ['subject' => '', 'body' => '', 'category' => 'general', 'priority' => 'normal'];
        unset($_SESSION['staff_support_draft']);
        $hidden = fn(string $action) => '<input type="hidden" name="csrf_token" value="' . $h($sup['csrf']) . '"><input type="hidden" name="action" value="' . $action . '">'
            . ($t ? '<input type="hidden" name="ticket_id" value="' . (int) $t['id'] . '">' : '');
        ob_start(); ?>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-xl-10">
    <div class="my-3">
      <?php if ($t): ?>
        <a href="<?= $h($viewer['self']) ?>" class="small"><span class="fe fe-arrow-left"></span> All my requests</a>
        <h2 class="page-title mb-1 mt-1"><?= $h($t['subject']) ?></h2>
        <p class="text-muted mb-0"><?= $h(ticket_ref((int) $t['id'])) ?> · <?= $h(TICKET_CATEGORIES[$t['category']] ?? $t['category']) ?> · <?= ticket_status_badge($t['status']) ?></p>
      <?php else: ?>
        <h2 class="page-title mb-1">Help requests</h2>
        <p class="text-muted mb-0">Ask the school management a question or report a problem. The reply comes here and to your messages.</p>
      <?php endif; ?>
    </div>
    <?php if ($sup['error'] !== ''): ?><div class="alert alert-danger"><?= $h($sup['error']) ?></div><?php endif; ?>
    <?php if ($sup['flash']): ?><div class="alert alert-<?= $h($sup['flash']['type']) ?>"><?= $h($sup['flash']['message']) ?></div><?php endif; ?>

    <?php if ($t): ?>
      <div class="card shadow mb-4"><div class="list-group list-group-flush">
        <?php foreach ($sup['replies'] as $r): $school = $r['author_type'] === 'school'; ?>
          <div class="list-group-item">
            <div class="small text-muted mb-1"><strong><?= $school ? $h($r['author_name'] ?: 'School management') : 'You' ?></strong><?= $school ? ' <span class="badge badge-primary">School</span>' : '' ?> · <?= $h($date($r['created_at'])) ?></div>
            <div style="white-space:pre-wrap;word-wrap:break-word"><?= $h($r['body']) ?></div>
          </div>
        <?php endforeach; ?>
      </div></div>
      <div class="card shadow mb-4">
        <form method="post" class="card-body"><?= $hidden('reply') ?>
          <div class="form-group"><label for="supReply"><?= $done ? 'Still need help? Write back to re-open this request' : 'Add a message' ?></label>
            <textarea id="supReply" name="body" data-keep="reply-<?= (int) $t['id'] ?>" class="form-control" rows="4" maxlength="5000" required></textarea></div>
          <button type="submit" class="btn btn-primary"><span class="fe fe-send mr-1"></span>Send</button>
        </form>
        <?php if (!$done): ?>
          <form method="post" class="card-footer"><?= $hidden('close') ?>
            <span class="small text-muted mr-2">Sorted?</span><button type="submit" class="btn btn-sm btn-outline-success">Mark as resolved</button></form>
        <?php endif; ?>
      </div>
    <?php elseif ($sup['error'] === ''): ?>
      <div class="row">
        <div class="col-lg-7 mb-4"><div class="card shadow">
          <div class="card-header"><strong>New request</strong></div>
          <form method="post" class="card-body"><?= $hidden('new') ?>
            <div class="form-group"><label for="supSubject">Subject</label>
              <input id="supSubject" name="subject" class="form-control" maxlength="160" required value="<?= $h($d['subject']) ?>"></div>
            <div class="form-row">
              <div class="form-group col-sm-7"><label for="supTopic">Topic</label>
                <select id="supTopic" name="category" class="custom-select"><?php foreach (support_staff_topics() as $k => $label): ?><option value="<?= $h($k) ?>"<?= $k === $d['category'] ? ' selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
              <div class="form-group col-sm-5"><label for="supPrio">How urgent?</label>
                <select id="supPrio" name="priority" class="custom-select"><?php foreach (TICKET_PRIORITIES as $k => $label): ?><option value="<?= $h($k) ?>"<?= $k === $d['priority'] ? ' selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-group"><label for="supBody">What do you need?</label>
              <textarea id="supBody" name="body" data-keep="new" class="form-control" rows="6" maxlength="5000" required><?= $h($d['body']) ?></textarea></div>
            <button type="submit" class="btn btn-primary"><span class="fe fe-send mr-1"></span>Send</button>
          </form>
        </div></div>
        <div class="col-lg-5 mb-4"><div class="card shadow">
          <div class="card-header"><strong>My requests</strong></div>
          <div class="list-group list-group-flush" id="supMine">
            <?php if (!$sup['mine']): ?><div class="list-group-item text-center text-muted py-4">You have not asked for help yet.</div><?php endif; ?>
            <?php foreach ($sup['mine'] as $m): ?>
              <a class="list-group-item list-group-item-action" href="<?= $h($viewer['self'] . '?id=' . (int) $m['id']) ?>">
                <div class="d-flex justify-content-between align-items-start"><strong class="mr-2"><?= $h($m['subject']) ?></strong><?= ticket_status_badge($m['status']) ?></div>
                <div class="small text-muted"><?= $h(ticket_ref((int) $m['id'])) ?> · <?= $h($date($m['updated_at'])) ?><?= $m['last_reply_by'] === 'school' && in_array($m['status'], ['open', 'in_progress'], true) ? ' · <span class="text-primary">Answered</span>' : '' ?></div>
              </a>
            <?php endforeach; ?>
          </div>
        </div></div>
      </div>
    <?php endif; ?>
  </div></div>
</div>
<?= keep_message() ?>
<?php
        return (string) ob_get_clean();
    }
}
