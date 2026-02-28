<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
        <svg version="1.1" id="logo" class="navbar-brand-img brand-sm" xmlns="http://www.w3.org/2000/svg"
          xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
          <g>
            <polygon class="st0" points="78,105 15,105 24,87 87,87" />
            <polygon class="st0" points="96,69 33,69 42,51 105,51" />
            <polygon class="st0" points="78,33 15,33 24,15 87,15" />
          </g>
        </svg>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Staffs</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if ($current_page == 'index.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'index.php')
          echo 'text-primary'; ?>" href="index.php">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'staffs.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'staffs.php')
          echo 'text-primary'; ?>" href="staffs.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Staffs Directory</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'department.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'department.php')
          echo 'text-primary'; ?>" href="department.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">Department</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'designation.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'designation.php')
          echo 'text-primary'; ?>" href="designation.php">
          <i class="fe fe-book fe-16"></i>
          <span class="ml-3 item-text">Designation</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'attendance.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'attendance.php')
          echo 'text-primary'; ?>" href="attendance.php">
          <i class="fe fe-calendar fe-16"></i>
          <span class="ml-3 item-text">Attendance</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'fingerprints.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'fingerprints.php')
          echo 'text-primary'; ?>"
          href="fingerprints.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Fingerprints</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'penalties.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'penalties.php')
          echo 'text-primary'; ?>" href="penalties.php">
          <i class="fe fe-alert-triangle fe-16"></i>
          <span class="ml-3 item-text">Penalties</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'penalties-types.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'penalties-types.php')
          echo 'text-primary'; ?>"
          href="penalties-types.php">
          <i class="fe fe-list fe-16"></i>
          <span class="ml-3 item-text">Penalty Types</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Leave</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if ($current_page == 'leave-application.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'leave-application.php')
          echo 'text-primary'; ?>"
          href="leave-application.php">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">Leave Application</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'leave-category.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'leave-category.php')
          echo 'text-primary'; ?>"
          href="leave-category.php">
          <i class="fe fe-copy fe-16"></i>
          <span class="ml-3 item-text">Leave Category</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'approved-leave.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'approved-leave.php')
          echo 'text-primary'; ?>"
          href="approved-leave.php">
          <i class="fe fe-server fe-16"></i>
          <span class="ml-3 item-text">Approved Leave</span>
        </a>
      </li>
      <li class="nav-item <?php if ($current_page == 'pending-leave.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'pending-leave.php')
          echo 'text-primary'; ?>"
          href="pending-leave.php">
          <i class="fe fe-fast-forward fe-16"></i>
          <span class="ml-3 item-text">Pending Requests</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Extras</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if ($current_page == 'payroll.php')
        echo 'active'; ?>">
        <a class="nav-link <?php if ($current_page == 'payroll.php')
          echo 'text-primary'; ?>" href="payroll.php">
          <i class="fe fe-dollar-sign fe-16"></i>
          <span class="ml-3 item-text">Payroll</span>
        </a>
      </li>
    </ul>
  </nav>
</aside>