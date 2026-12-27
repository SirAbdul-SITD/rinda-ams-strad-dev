<?php
// Ensure settings.php is loaded for user data
if (!isset($full_name)) {
    require_once('../settings.php');
}

// Unread school messages (parent portal inbox)
require_once __DIR__ . '/../../includes/messages.php';
$msgUnread = (isset($pdo, $user_id) && $pdo instanceof PDO) ? msg_parent_unread($pdo, (int) $user_id) : 0;

// Get current page name for active state detection
$current_page = basename($_SERVER['PHP_SELF']);

// Function to check if current page is active
function isActive($page_name) {
    global $current_page;
    return $current_page === $page_name ? 'active' : '';
}

// Function to get link class for active page
function getLinkClass($page_name) {
    global $current_page;
    return $current_page === $page_name ? 'nav-link text-primary' : 'nav-link';
}
?>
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
      <li class="nav-item <?= isActive('index.php') ?>">
        <a class="<?= getLinkClass('index.php') ?>" href="index.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('invoices.php') ?>">
        <a class="<?= getLinkClass('invoices.php') ?>" href="invoices.php">
          <i class="fe fe-dollar-sign fe-16"></i>
          <span class="ml-3 item-text">Invoices</span>
        </a>
      </li>
    </ul>

    <!-- Extras -->
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Extras</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?= isActive('breakfast.php') ?>">
        <a class="<?= getLinkClass('breakfast.php') ?>" href="breakfast.php">
          <i class="fe fe-coffee fe-16"></i>
          <span class="ml-3 item-text">Breakfast</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('lunch.php') ?>">
        <a class="<?= getLinkClass('lunch.php') ?>" href="lunch.php">
          <i class="fe fe-slack fe-16"></i>
          <span class="ml-3 item-text">Lunch</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('shuttle.php') ?>">
        <a class="<?= getLinkClass('shuttle.php') ?>" href="shuttle.php">
          <i class="fe fe-truck fe-16"></i>
          <span class="ml-3 item-text">Shuttle</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('iep.php') ?>">
        <a class="<?= getLinkClass('iep.php') ?>" href="iep.php">
          <i class="fe fe-briefcase fe-16"></i>
          <span class="ml-3 item-text">IEP</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('shadow.php') ?>">
        <a class="<?= getLinkClass('shadow.php') ?>" href="shadow.php">
          <i class="fe fe-award fe-16"></i>
          <span class="ml-3 item-text">Shadow</span>
        </a>
      </li>
    </ul>

    <!-- Store -->
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Store</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?= isActive('store.php') ?>">
        <a class="<?= getLinkClass('store.php') ?>" href="store.php">
          <i class="fe fe-shopping-cart fe-16"></i>
          <span class="ml-3 item-text">Store</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('orders.php') ?>">
        <a class="<?= getLinkClass('orders.php') ?>" href="orders.php">
          <i class="fe fe-shopping-bag fe-16"></i>
          <span class="ml-3 item-text">Orders</span>
        </a>
      </li>
    </ul>

    <!-- Information -->
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Information</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?= isActive('application.php') ?>">
        <a class="<?= getLinkClass('application.php') ?>" href="application.php">
          <i class="fe fe-mail fe-16"></i>
          <span class="ml-3 item-text">Application</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('past-results.php') ?>">
        <a class="<?= getLinkClass('past-results.php') ?>" href="past-results.php">
          <i class="fe fe-file-text fe-16"></i>
          <span class="ml-3 item-text">Results</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('materials.php') ?>">
        <a class="<?= getLinkClass('materials.php') ?>" href="materials.php">
          <i class="fe fe-book-open fe-16"></i>
          <span class="ml-3 item-text">Learning Materials</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('assignments.php') ?>">
        <a class="<?= getLinkClass('assignments.php') ?>" href="assignments.php">
          <i class="fe fe-clipboard fe-16"></i>
          <span class="ml-3 item-text">Homework</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('attendance.php') ?>">
        <a class="<?= getLinkClass('attendance.php') ?>" href="attendance.php">
          <i class="fe fe-check-circle fe-16"></i>
          <span class="ml-3 item-text">Attendance</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('timetable.php') ?>">
        <a class="<?= getLinkClass('timetable.php') ?>" href="timetable.php">
          <i class="fe fe-clock fe-16"></i>
          <span class="ml-3 item-text">Timetable</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('timeline.php') ?>">
        <a class="<?= getLinkClass('timeline.php') ?>" href="timeline.php">
          <i class="fe fe-mail fe-16"></i>
          <span class="ml-3 item-text">Events</span>
        </a>
      </li>

      <li class="nav-item <?= isActive('messages.php') ?>">
        <a class="<?= getLinkClass('messages.php') ?>" href="messages.php">
          <i class="fe fe-inbox fe-16"></i>
          <span class="ml-3 item-text">Messages</span>
          <?php if ($msgUnread): ?><span class="badge badge-pill badge-primary ml-auto"><?= (int) $msgUnread ?></span><?php endif; ?>
        </a>
      </li>

      <li class="nav-item <?= isActive('support.php') ?>">
        <a class="<?= getLinkClass('support.php') ?>" href="support.php">
          <i class="fe fe-life-buoy fe-16"></i>
          <span class="ml-3 item-text">Help &amp; Support</span>
        </a>
      </li>
    </ul>
  </nav>
</aside>
