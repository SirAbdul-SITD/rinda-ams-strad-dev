<?php
if (!isset($activePage))
  $activePage = '';
?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="index.php">
        <span class="avatar avatar-sm mt-2">
          <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
        </span>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Dashboard</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'dashboard')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'dashboard')
          echo ' text-primary'; ?>" href="index.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'fees')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'fees')
          echo ' text-primary'; ?>" href="fees.php">
          <i class="fe fe-layers fe-16"></i>
          <span class="ml-3 item-text">General Fees</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'invoices')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'invoices')
          echo ' text-primary'; ?>" href="invoices.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">Student Invoices</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'expenses')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'expenses')
          echo ' text-primary'; ?>" href="expenses.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">School Expenses</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Subscriptions</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'breakfast')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'breakfast')
          echo ' text-primary'; ?>" href="breakfast.php">
          <i class="fe fe-coffee fe-16"></i>
          <span class="ml-3 item-text">Breakfast</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'lunch')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'lunch')
          echo ' text-primary'; ?>" href="lunch.php">
          <i class="fe fe-slack fe-16"></i>
          <span class="ml-3 item-text">Lunch</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'shuttle')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'shuttle')
          echo ' text-primary'; ?>" href="shuttle.php">
          <i class="fe fe-truck fe-16"></i>
          <span class="ml-3 item-text">Shuttle</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Extras</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'calendar')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'calendar')
          echo ' text-primary'; ?>" href="calendar.php">
          <i class="fe fe-calendar fe-16"></i>
          <span class="ml-3 item-text">Academic Calendar</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'notice-board')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'notice-board')
          echo ' text-primary'; ?>" href="notice-board.php">
          <i class="fe fe-bell fe-16"></i>
          <span class="ml-3 item-text">Notice Board</span>
        </a>
      </li>
    </ul>
    <p class="nav-heading mt-4 mb-1"><span>Hostel</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'hostel')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'hostel')
          echo ' text-primary'; ?>" href="hostel.php">
          <i class="fe fe-file-plus fe-16"></i>
          <span class="ml-3 item-text">Hostels</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'room-types')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'room-types')
          echo ' text-primary'; ?>" href="room-types.php">
          <i class="fe fe-user-plus fe-16"></i>
          <span class="ml-3 item-text">Room Types</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'hostel-membership')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'hostel-membership')
          echo ' text-primary'; ?>" href="hostel-membership.php">
          <i class="fe fe-file-plus fe-16"></i>
          <span class="ml-3 item-text">Membership</span>
        </a>
      </li>
    </ul>
  </nav>
</aside>