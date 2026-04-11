<?php
declare(strict_types=1);

$pageTitle  = 'Messages';
$activePage = 'messages-dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="w-75 mx-auto text-center py-5 my-4">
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
