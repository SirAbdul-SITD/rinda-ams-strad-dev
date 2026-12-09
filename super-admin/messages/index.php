<?php
declare(strict_types=1);

$pageTitle  = 'Messages';
$activePage = 'messages-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/support-tickets.php';
try {
    tickets_ensure_tables($pdo);
} catch (Throwable $e) {
    error_log('messages dashboard: ' . $e->getMessage());
}

// ---- Summary: help requests, reach, and what has been sent recently
$ticketRows = dash_rows($pdo,
    "SELECT t.id, t.subject, t.requester_type, t.status, t.last_reply_by, t.updated_at,
            CASE WHEN t.requester_type = 'parent' THEN (SELECT CONCAT(p.firstName, ' ', p.lastName) FROM parents p WHERE p.id = t.requester_id)
                 ELSE (SELECT CONCAT(s.first_name, ' ', s.last_name) FROM staffs s WHERE s.id = t.requester_id) END AS who
       FROM support_tickets t WHERE t.status IN ('open', 'in_progress') ORDER BY t.last_reply_by = 'requester' DESC, t.updated_at DESC");
$awaiting = count(array_filter($ticketRows, fn($t) => $t['last_reply_by'] === 'requester'));
$parentsTotal = dash_int($pdo, 'SELECT COUNT(*) FROM parents WHERE status = 1');
$parentsEmail = dash_int($pdo, "SELECT COUNT(*) FROM parents WHERE status = 1 AND email LIKE '%@%'");
$parentsPhone = dash_int($pdo, "SELECT COUNT(*) FROM parents WHERE status = 1 AND COALESCE(phoneNumber, '') <> ''");
$staffMsgs = dash_int($pdo, 'SELECT COUNT(*) FROM staff_messages WHERE created_at >= CURDATE() - INTERVAL 30 DAY');
$notices = dash_rows($pdo,
    'SELECT title, start_date, end_date, date_posted FROM notices
      WHERE start_date <= CURDATE() + INTERVAL 30 DAY AND (end_date IS NULL OR end_date >= CURDATE())
      ORDER BY start_date DESC LIMIT 5');
$noticesLive = count(array_filter($notices, fn($n) => strtotime((string) $n['start_date']) <= time()));
$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Messages', 'Help requests, notices and messages to parents and staff') ?>

        <div class="row">
          <?= dash_kpi('Help requests', number_format($awaiting), $awaiting ? 'Waiting for your reply · ' . count($ticketRows) . ' open' : count($ticketRows) . ' open, all answered', 'life-buoy', $awaiting ? 'warning' : 'success', 'support-tickets.php') ?>
          <?= dash_kpi('Parents by email', $parentsTotal ? round($parentsEmail / $parentsTotal * 100) . '%' : '—', "$parentsEmail of $parentsTotal have an email address", 'mail', 'primary', 'parent-contacts.php', $parentsTotal ? round($parentsEmail / $parentsTotal * 100) : null) ?>
          <?= dash_kpi('Parents by phone', $parentsTotal ? round($parentsPhone / $parentsTotal * 100) . '%' : '—', "$parentsPhone of $parentsTotal have a phone number", 'phone', 'info', 'parent-contacts.php', $parentsTotal ? round($parentsPhone / $parentsTotal * 100) : null) ?>
          <?= dash_kpi('Staff messages', number_format($staffMsgs), 'Sent in the last 30 days', 'send', 'success', 'staff-contacts.php') ?>
        </div>

        <div class="row">
          <?= dash_card_open('Open help requests', 'col-lg-7', 'support-tickets.php', 'All requests') ?>
            <div class="list-group list-group-flush">
              <?php if (!$ticketRows) echo dash_empty('No open help requests.'); ?>
              <?php foreach (array_slice($ticketRows, 0, 5) as $t):
                  $waiting = $t['last_reply_by'] === 'requester';
                  echo dash_row((string) $t['subject'], ucfirst((string) $t['requester_type']) . ($t['who'] ? ' · ' . $t['who'] : '') . ' · ' . date('j M', strtotime((string) $t['updated_at'])),
                      '<span class="badge badge-pill badge-' . ($waiting ? 'warning">Needs reply' : 'light">Answered') . '</span>',
                      'support-tickets.php?id=' . (int) $t['id']);
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
          <?= dash_card_open('Notices', 'col-lg-5', '../administration/notice-board.php', 'Notice board', $noticesLive ? $noticesLive . ' showing now' : '') ?>
            <div class="list-group list-group-flush">
              <?php if (!$notices) echo dash_empty('No current or upcoming notices.'); ?>
              <?php foreach ($notices as $n):
                  $live = strtotime((string) $n['start_date']) <= time();
                  echo dash_row((string) $n['title'], $n['end_date'] ? 'Until ' . date('j M Y', strtotime((string) $n['end_date'])) : 'No end date',
                      '<small class="' . ($live ? 'text-success' : 'text-muted') . '">' . ($live ? 'Showing' : 'Starts ' . date('j M', strtotime((string) $n['start_date']))) . '</small>',
                      '../administration/notice-board.php', dash_date_badge((string) $n['start_date']));
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="w-75 mx-auto text-center py-4 my-2">
          <h2 class="page-title mb-0">Get in touch</h2>
          <p class="lead text-muted mb-0">
            Select an audience below to compose a notification, or start a live chat.
          </p>
        </div>

        <div class="row my-4">
          <div class="col-6 col-lg-3">
            <a href="#" onclick="setType('parent');return false;" style="text-decoration:none;">
              <div class="card shadow mb-4">
                <div class="card-body">
                  <i class="fe fe-users fe-32 text-primary"></i>
                  <h3 class="h5 mt-0 mb-1">Parents</h3>
                  <p class="text-muted">Send announcements, event reminders and important updates to parents.</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-6 col-lg-3">
            <a href="#" onclick="setType('teacher');return false;" style="text-decoration:none;">
              <div class="card shadow mb-4">
                <div class="card-body">
                  <i class="fe fe-book fe-32 text-success"></i>
                  <h3 class="h5 mt-0 mb-1">Teachers</h3>
                  <p class="text-muted">Notify teachers about schedule changes, meetings and announcements.</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-6 col-lg-3">
            <a href="#" onclick="setType('staff');return false;" style="text-decoration:none;">
              <div class="card shadow mb-4">
                <div class="card-body">
                  <i class="fe fe-user-check fe-32 text-warning"></i>
                  <h3 class="h5 mt-0 mb-1">Staff</h3>
                  <p class="text-muted">Reach non-teaching staff for policy updates and internal announcements.</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-6 col-lg-3">
            <a href="#" onclick="setType('student');return false;" style="text-decoration:none;">
              <div class="card shadow mb-4">
                <div class="card-body">
                  <i class="fe fe-smile fe-32 text-primary"></i>
                  <h3 class="h5 mt-0 mb-1">Students</h3>
                  <p class="text-muted">Notify students about exams, assignments and academic matters.</p>
                </div>
              </div>
            </a>
          </div>
        </div>

        <div class="my-5 text-center">
          <h2 class="mb-0">Send custom messages</h2>
          <p class="lead text-muted mb-5">
            Pick a channel below to send custom notifications or start a conversation.
          </p>
        </div>

        <div class="row my-4">
          <div class="col-md-6">
            <div class="card shadow bg-primary text-center mb-4">
              <div class="card-body p-5">
                <span class="circle circle-md bg-primary-light">
                  <i class="fe fe-navigation fe-24 text-white"></i>
                </span>
                <h3 class="h4 mt-4 mb-1 text-white">Send notifications</h3>
                <p class="text-white mb-4">
                  Notifications are used for announcements and one-way updates.
                  Recipients cannot reply.
                </p>
                <a href="notification-select.php" class="btn btn-lg bg-primary-light text-white">
                  New notification <i class="fe fe-arrow-right fe-16 ml-2"></i>
                </a>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="card shadow bg-success text-center mb-4">
              <div class="card-body p-5">
                <span class="circle circle-md bg-success-light">
                  <i class="fe fe-message-circle fe-24 text-white"></i>
                </span>
                <h3 class="h4 mt-4 mb-1 text-white">Start a live chat</h3>
                <p class="text-white mb-4">
                  Chats are used when recipients need to reply or ask further questions.
                </p>
                <a href="chat-select.php" class="btn btn-lg bg-success-light text-white">
                  New chat <i class="fe fe-arrow-right fe-16 ml-2"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
  function setType(type) {
    document.cookie = "type=" + encodeURIComponent(type) + "; path=/";
    window.location.href = 'choose-templates.php';
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
