<?php
/**
 * Shared super-admin topbar + control-panel modal.
 * Requires $full_name, $account_type, $gender (provided by settings.php).
 */

$__currentDir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$__knownModules = ['academics', 'assessments', 'administration', 'hr', 'lms', 'messages', 'shop', 'profile', 'settings'];
$tbPrefix = in_array($__currentDir, $__knownModules, true) ? '../' : '';

$__full_name = $full_name ?? 'Super Admin';
$__account_type = $account_type ?? 'Super Admin';
$__gender = $gender ?? 'Male';
$__avatar = $__gender === 'Female'
    ? $tbPrefix . 'uploads/staff-profiles/2.jpeg'
    : $tbPrefix . 'uploads/staff-profiles/1.jpeg';
?>
<nav class="topnav navbar navbar-light">
  <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
    <i class="fe fe-menu navbar-toggler-icon"></i>
  </button>
  <form class="form-inline mr-auto searchform text-muted">
    <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
      placeholder="Type something..." aria-label="Search">
  </form>
  <ul class="nav">
    <li class="nav-item">
      <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
        <i class="fe fe-sun fe-16"></i>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link text-muted my-2" href="#" data-toggle="modal" data-target=".modal-shortcut">
        <span class="fe fe-grid fe-16"></span>
      </a>
    </li>
    <li class="nav-item nav-notif">
      <a class="nav-link text-muted my-2" href="#" data-toggle="modal" data-target=".modal-notif">
        <span class="fe fe-bell fe-16"></span>
        <span class="dot dot-md bg-success"></span>
      </a>
    </li>
    <li class="nav-item dropdown">
      <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <span class="avatar avatar-sm mt-2">
          <img src="<?= htmlspecialchars($__avatar, ENT_QUOTES, 'UTF-8') ?>" alt="avatar" class="avatar-img rounded-circle">
        </span>
      </a>
      <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
        <div class="col-12 text-left">
          <p style="padding: 0; margin: 0;"><?= htmlspecialchars($__full_name, ENT_QUOTES, 'UTF-8') ?></p>
          <strong><?= htmlspecialchars($__account_type, ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
        <hr width="80%">
        <a class="dropdown-item" href="<?= $tbPrefix ?>profile/index.php">Profile</a>
        <a class="dropdown-item" href="<?= $tbPrefix ?>profile/settings.php">Account Settings</a>
        <a class="dropdown-item" href="<?= $tbPrefix ?>settings/index.php">School Settings</a>
        <a class="dropdown-item" href="<?= $tbPrefix ?>logout.php">Log out</a>
      </div>
    </li>
  </ul>
</nav>

<!-- Notifications modal -->
<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="notifModalLabel"
  aria-hidden="true">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="notifModalLabel">Notifications</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="list-group list-group-flush my-n3">
          <div class="list-group-item bg-transparent">
            <div class="row align-items-center">
              <div class="col text-center">
                <small><strong>You're all up to date</strong></small>
                <div class="my-0 text-muted small">No notifications available</div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/control-panel.php'; ?>
