<?php
// Messages > WhatsApp replies: every message people sent to the school's WhatsApp number.
// Parents' messages are already in Support Tickets; numbers not on any parent's record
// are only here (add the number to the parent's record and the next one goes to a ticket).
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';
require_once __DIR__ . '/../../includes/support-tickets.php';
msg_ensure($pdo);

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['war_flash'] ?? null;
unset($_SESSION['war_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? '')) && ($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM message_inbound WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $_SESSION['war_flash'] = ['type' => 'success', 'message' => 'Message removed from this list.'];
    } else {
        $_SESSION['war_flash'] = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    }
    header('Location: whatsapp-replies.php' . (($_GET['show'] ?? '') === 'unknown' ? '?show=unknown' : ''), true, 303);
    exit;
}

$unknownOnly = ($_GET['show'] ?? '') === 'unknown';
$rows = $pdo->query('SELECT i.*, TRIM(CONCAT(p.firstName, \' \', COALESCE(p.lastName, \'\'))) AS parent_name
    FROM message_inbound i LEFT JOIN parents p ON p.id = i.parent_id'
    . ($unknownOnly ? ' WHERE i.parent_id IS NULL' : '') . ' ORDER BY i.received_at DESC, i.id DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);
$unknownCount = (int) $pdo->query('SELECT COUNT(*) FROM message_inbound WHERE parent_id IS NULL')->fetchColumn();

$pageTitle  = 'WhatsApp replies';
$activePage = 'whatsapp-replies';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <h2 class="h4 mb-1">WhatsApp replies</h2>
        <p class="text-muted">Messages people sent to the school's WhatsApp number. Messages from parents also open (or add to) a <a href="support-tickets.php">support ticket</a>, where you can answer them.</p>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
        <?php if (!wa_configured()): ?>
          <div class="alert alert-info">WhatsApp is not set up yet. See <a href="../settings/messaging.php">Settings &gt; SMS &amp; WhatsApp</a>.</div>
        <?php endif; ?>
        <div class="btn-group mb-3">
          <a href="whatsapp-replies.php" class="btn btn-sm <?= $unknownOnly ? 'btn-outline-primary' : 'btn-primary' ?>">All</a>
          <a href="whatsapp-replies.php?show=unknown" class="btn btn-sm <?= $unknownOnly ? 'btn-primary' : 'btn-outline-primary' ?>">Unknown numbers <span class="badge badge-light"><?= $unknownCount ?></span></a>
        </div>
        <div class="card shadow">
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead><tr><th>Received</th><th>From</th><th>Message</th><th>Ticket</th><th></th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="5" class="text-muted text-center py-4">No WhatsApp messages yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td class="small text-nowrap"><?= $h(date('j M Y, g:ia', strtotime($r['received_at']))) ?></td>
                    <td class="small">
                      <?php if ($r['parent_id']): ?>
                        <a href="../academics/parent.php?parent_id=<?= (int) $r['parent_id'] ?>"><?= $h($r['parent_name'] ?: 'Parent') ?></a>
                      <?php else: ?>
                        <span class="badge badge-warning">Unknown</span> <?= $h($r['profile_name'] ?: '') ?>
                      <?php endif; ?>
                      <div class="text-muted">+<?= $h($r['phone']) ?></div>
                    </td>
                    <td class="small" style="white-space:pre-line;min-width:200px"><?= $h($r['body']) ?></td>
                    <td class="small"><?= $r['ticket_id'] ? '<a href="support-tickets.php?id=' . (int) $r['ticket_id'] . '">' . $h(ticket_ref((int) $r['ticket_id'])) . '</a>' : '—' ?></td>
                    <td class="text-right">
                      <form method="post" onsubmit="return confirm('Remove this message from the list?');">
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
        <p class="small text-muted mt-3">To link an unknown number to a parent, add it to the parent's phone number under Academics &gt; Parents. Parents can reply STOP to turn off school WhatsApp messages and START to turn them back on.</p>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
