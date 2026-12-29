<?php
/**
 * The message inbox of a member of staff (Messages, HR, lesson notes, homework,
 * help requests: everything saved in staff_messages), shared by the staff portal
 * (academics/messages.php) and the admin portal (profile/messages.php). Each
 * person sees only their own. The page is messages.php and attachments open
 * through message-file.php beside it, in both portals.
 *
 *   $inbox = staff_inbox_page($pdo, (int) $user_id);   // before any output: handles the forms
 *   echo staff_inbox_html($pdo, $inbox);
 */
require_once __DIR__ . '/message-send.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('staff_inbox_page')) {
    function staff_inbox_page(PDO $pdo, int $user_id): array
    {
        // The table comes with the database update; a school that has not run it yet sees an empty inbox.
        table_make($pdo, "CREATE TABLE IF NOT EXISTS staff_messages (
            id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NOT NULL, subject VARCHAR(255) NOT NULL, message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0, email_sent TINYINT(1) NOT NULL DEFAULT 0, email_attempted TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, log_id INT NULL, KEY staff_id (staff_id), KEY created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        msg_ensure($pdo);
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
            if (hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
                $pdo->prepare('UPDATE staff_messages SET is_read = 1 WHERE staff_id = ? AND is_read = 0')->execute([(int) $user_id]);
            }
            header('Location: messages.php', true, 303);
            exit;
        }
        $open = null;
        if (!empty($_GET['id'])) {
            $st = $pdo->prepare('SELECT * FROM staff_messages WHERE id = ? AND staff_id = ?');
            $st->execute([(int) $_GET['id'], (int) $user_id]);
            $open = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($open && !$open['is_read']) {
                $pdo->prepare('UPDATE staff_messages SET is_read = 1 WHERE id = ?')->execute([$open['id']]);
            }
            if ($open && !empty($open['log_id'])) {
                require_once __DIR__ . '/notice-reads.php';
                notice_read_message($pdo, 'staff', $user_id, (int) $open['log_id']);
            }
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $per = 20;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $where = 'staff_id = ?';
        $args = [(int) $user_id];
        if ($q !== '') {
            $where .= ' AND (subject LIKE ? OR message LIKE ?)';
            array_push($args, "%$q%", "%$q%");
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM staff_messages WHERE $where");
        $st->execute($args);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / $per));
        $page = min($page, $pages);
        $st = $pdo->prepare("SELECT id, subject, message, is_read, created_at, log_id FROM staff_messages WHERE $where ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
        $st->execute($args);
        $list = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo->prepare('SELECT COUNT(*) FROM staff_messages WHERE staff_id = ? AND is_read = 0');
        $st->execute([(int) $user_id]);
        $unread = (int) $st->fetchColumn();
        return compact('open', 'q', 'page', 'pages', 'list', 'unread');
    }

    /** Mark every message of this person as read; for the bell (JSON). */
    function staff_inbox_mark_read_json(PDO $pdo, int $userId): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_once __DIR__ . '/notices.php';
            try { // only the lines the bell showed (notice_bell_rows)
                $pdo->prepare("UPDATE app_notices SET read_at = ? WHERE who = 'staff' AND user_id = ? AND read_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 8")->execute([date('Y-m-d H:i:s'), $userId]);
            } catch (Throwable $e) {
                // no notices yet
            }
            $pdo->prepare('UPDATE staff_messages SET is_read = 1 WHERE staff_id = ? AND is_read = 0')->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'Your messages are marked as read.']);
        } catch (Throwable $e) {
            error_log('mark-messages-read: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not mark the messages as read. Please try again.']);
        }
    }

    function staff_inbox_html(PDO $pdo, array $inbox): string
    {
        ['open' => $open, 'q' => $q, 'page' => $page, 'pages' => $pages, 'list' => $list, 'unread' => $unread] = $inbox;
        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $qs = fn(array $x) => http_build_query(array_filter($x + ['q' => $q, 'page' => $page], fn($v) => $v !== '' && $v !== null));
        ob_start(); ?>
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-xl-10">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-1 page-title">Messages</h2>
                <p class="text-muted mb-0">Messages from the school to you<?= $unread ? ' · <strong>' . $unread . ' unread</strong>' : '' ?>.</p>
              </div>
              <div class="col-auto">
                <?php if ($unread): ?>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                    <button type="submit" name="mark_all" value="1" class="btn btn-sm btn-outline-secondary">Mark all as read</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
            <?php if (!empty($_GET['id']) && !$open): ?>
              <div class="alert alert-warning">That message was not found.</div>
            <?php elseif ($open): ?>
              <div class="card shadow mb-4" id="openMessage">
                <div class="card-header">
                  <a href="messages.php?<?= $h($qs([])) ?>" class="small"><span class="fe fe-arrow-left"></span> All messages</a>
                  <h3 class="h5 mt-2 mb-1"><?= $h($open['subject']) ?></h3>
                  <small class="text-muted"><?= $h(date('l j M Y, g:ia', strtotime($open['created_at']))) ?></small>
                </div>
                <div class="card-body">
                  <div style="white-space:pre-wrap;word-wrap:break-word"><?= $h($open['message']) ?></div>
                  <?= !empty($open['log_id']) ? msg_attachments_html(msg_attachments_for($pdo, (int) $open['log_id']), 'message-file.php?id=') : '' ?>
                </div>
              </div>
            <?php endif; ?>
            <form class="form-inline mb-3" method="get">
              <input type="search" name="q" class="form-control form-control-sm mr-2" placeholder="Search messages" value="<?= $h($q) ?>" aria-label="Search messages">
              <button class="btn btn-sm btn-primary">Search</button>
              <?php if ($q !== ''): ?><a href="messages.php" class="btn btn-sm btn-link">Clear</a><?php endif; ?>
            </form>
            <div class="card shadow">
              <div class="list-group list-group-flush" id="inboxList">
                <?php if (!$list): ?>
                  <div class="list-group-item text-center text-muted py-4"><?= $q !== '' ? 'No messages match your search.' : 'No messages yet.' ?></div>
                <?php endif; ?>
                <?php foreach ($list as $m): $files = !empty($m['log_id']) ? msg_attachments_for($pdo, (int) $m['log_id']) : []; ?>
                  <a href="messages.php?<?= $h($qs(['id' => $m['id']])) ?>" class="list-group-item list-group-item-action<?= $open && (int) $open['id'] === (int) $m['id'] ? ' active' : '' ?>">
                    <div class="d-flex justify-content-between">
                      <span class="<?= $m['is_read'] ? '' : 'font-weight-bold' ?>"><?php if (!$m['is_read']): ?><span class="badge badge-primary mr-1">New</span><?php endif; ?><?= $h($m['subject']) ?><?= $files ? ' <span class="fe fe-paperclip"></span>' : '' ?></span>
                      <small class="text-nowrap ml-2"><?= $h(date('j M Y', strtotime($m['created_at']))) ?></small>
                    </div>
                    <small class="d-block text-truncate<?= $open && (int) $open['id'] === (int) $m['id'] ? '' : ' text-muted' ?>"><?= $h(mb_substr(preg_replace('/\s+/', ' ', (string) $m['message']), 0, 160)) ?></small>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
            <?php if ($pages > 1): ?>
              <nav class="mt-3" aria-label="Pages">
                <ul class="pagination pagination-sm">
                  <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="messages.php?<?= $h(http_build_query(array_filter(['q' => $q, 'page' => $i]))) ?>"><?= $i ?></a></li>
                  <?php endfor; ?>
                </ul>
              </nav>
            <?php endif; ?>
          </div>
        </div>
      </div>
<?php
        return (string) ob_get_clean();
    }
}
