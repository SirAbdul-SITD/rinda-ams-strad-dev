<?php
// Staff portal: every message the school has sent this staff member (Messages, HR, notices).
// ?id= opens one (and marks it read); "Mark all as read" clears the bell.
require('../settings.php');
require_once __DIR__ . '/../../includes/message-send.php';
msg_ensure($pdo);
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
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
$qs = fn(array $x) => http_build_query(array_filter($x + ['q' => $q, 'page' => $page], fn($v) => $v !== '' && $v !== null));
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Messages - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
      <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
      </a>
      <nav class="vertnav navbar navbar-light">
        <!-- nav bar -->
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <!-- Dashboard -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Dashboard</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Dashboard</span>
              </i>
            </a>
          </li>


          <!-- Acadmics -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Academics</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item">
              <a class="nav-link" href="students.php">
                <i class="fe fe-users fe-16"></i>
                <span class="ml-3 item-text">My Students</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="subjects.php">
                <i class="fe fe-server fe-16"></i>
                <span class="ml-3 item-text">My Subject</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="classes.php">
                <i class="fe fe-home fe-16"></i>
                <span class="ml-3 item-text">My Classes</span>
                </i>
              </a>
            </li>
          </ul>
          <!-- Admission -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>General</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item">
              <a class="nav-link" href="all-students.php">
                <i class="fe fe-users fe-16"></i>
                <span class="ml-3 item-text">All Students</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="all-subjects.php">
                <i class="fe fe-server fe-16"></i>
                <span class="ml-3 item-text">All Subject</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="all-classes.php">
                <i class="fe fe-home fe-16"></i>
                <span class="ml-3 item-text">All Classes</span>
                </i>
              </a>
            </li>
          </ul>

          <!-- Extra -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Extra</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-slash fe-16"></i>
                <span class="ml-3 item-text">Disable Students</span>
                </i>
              </a>
            </li>

          </ul>
      </nav>
    </aside>


    <main role="main" class="main-content">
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

      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close"
                data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <a href="messages.php" class="btn btn-secondary btn-block">See all messages</a> </div>
          </div>
        </div>
      </div>



      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Academics</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../assessments/index.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-check-square fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Assessments</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../curriculum/index.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-book-open fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Curriculum</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../resources/index.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-archive fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Resources</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../academics/messages.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Messages</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../profile/index.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-user fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary">Profile</p>
                  </a>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>

    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
</body>

</html>
