<?php
// Ensure settings.php is loaded for user data
if (!isset($full_name)) {
    require_once('../settings.php');
}
?>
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
    <!-- <li class="nav-item">
      <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
        <span class="fe fe-grid fe-16"></span>
      </a>
    </li> -->
    <li class="nav-item nav-notif">
      <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
        <span class="fe fe-bell fe-16"></span><?= parent_notif_dot_html($pdo ?? null, $user_id ?? 0) ?>
      </a>
    </li>
    <li class="nav-item dropdown">
      <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <span class="avatar avatar-sm mt-2">
          <?php
          if ($photo != null) { ?>
            <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/<?= htmlspecialchars(rawurlencode((string) $photo)) ?>" alt="..." class="avatar-img rounded-circle">
          <?php } else { ?>
            <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/placeholder.png" alt="..." class="avatar-img rounded-circle">
          <?php } ?>
        </span>
      </a>
      <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
        <div class=" col-12 text-left">
          <p style="padding: 0%; margin: 0%;">
            <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
          </p>
          <strong>
            <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
          </strong>
        </div>
        <hr width="80%">
        <!-- <a class="dropdown-item" href="../profile/settings.php">Settings</a> -->
        <a class="dropdown-item" href="../logout.php">Log out</a>
      </div>
    </li>
  </ul>
</nav>
<?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
