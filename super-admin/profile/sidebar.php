<?php
if (!isset($activePage)) $activePage = '';
?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="dashboard.php">
        <span class="avatar avatar-sm mt-2">
          <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
        </span>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Dashboard</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'profile') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'profile') echo ' text-primary'; ?>" href="index.php">
          <i class="fe fe-user fe-16"></i>
          <span class="ml-3 item-text">Profile</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'update_profile') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'update_profile') echo ' text-primary'; ?>" href="update_profile.php">
          <i class="fe fe-edit fe-16"></i>
          <span class="ml-3 item-text">Update Profile</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'change_password') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'change_password') echo ' text-primary'; ?>" href="change_password.php">
          <i class="fe fe-lock fe-16"></i>
          <span class="ml-3 item-text">Change Password</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'settings') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'settings') echo ' text-primary'; ?>" href="../settings">
          <i class="fe fe-settings fe-16"></i>
          <span class="ml-3 item-text">Settings</span>
        </a>
      </li>
    </ul>
  </nav>
</aside> 