<?php
/**
 * Shared super-admin sidebar.
 *
 * Set $activeModule and $activePage in the page BEFORE including this file.
 *   $activeModule : one of 'academics','assessments','administration','hr','lms','messages','shop','dashboard'
 *   $activePage   : a slug identifying the active leaf (e.g. 'classes','fees','hostel-membership')
 *
 * Links are rendered with a module prefix so the sidebar works from any sub-directory.
 */

if (!isset($activeModule)) {
    $activeModule = '';
}
if (!isset($activePage)) {
    $activePage = '';
}

// Resolve relative prefix automatically so the sidebar works from any module directory.
$__currentDir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$__knownModules = ['academics', 'assessments', 'administration', 'hr', 'lms', 'messages', 'shop'];
$prefix = in_array($__currentDir, $__knownModules, true) ? '../' : '';

/** Helper: emit active class if $page matches $activePage */
$na = function (string $page) use ($activePage) {
    return $activePage === $page ? ' active' : '';
};
/** Helper: emit text-primary class for active items */
$np = function (string $page) use ($activePage) {
    return $activePage === $page ? ' text-primary' : '';
};
/** Helper: emit 'show' and active state for collapsible parent groups */
$openIf = function (array $pages) use ($activePage) {
    return in_array($activePage, $pages, true);
};
?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="<?= $prefix ?>index.php">
        <span class="avatar avatar-sm mt-2">
          <img src="<?= $prefix ?>assets/images/logo.jpg" alt="logo" class="avatar-img rounded-circle">
        </span>
      </a>
    </div>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Dashboard</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('home') ?>">
        <a class="nav-link<?= $np('home') ?>" href="<?= $prefix ?>index.php">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">Home</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Academics</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('academics-dashboard') ?>">
        <a class="nav-link<?= $np('academics-dashboard') ?>" href="<?= $prefix ?>academics/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('classes') ?>">
        <a class="nav-link<?= $np('classes') ?>" href="<?= $prefix ?>academics/classes.php">
          <i class="fe fe-layers fe-16"></i>
          <span class="ml-3 item-text">Classes</span>
        </a>
      </li>
      <li class="nav-item<?= $na('sections') ?>">
        <a class="nav-link<?= $np('sections') ?>" href="<?= $prefix ?>academics/section.php">
          <i class="fe fe-columns fe-16"></i>
          <span class="ml-3 item-text">Sections</span>
        </a>
      </li>
      <li class="nav-item<?= $na('subjects') ?>">
        <a class="nav-link<?= $np('subjects') ?>" href="<?= $prefix ?>academics/subjects.php">
          <i class="fe fe-book fe-16"></i>
          <span class="ml-3 item-text">Subjects</span>
        </a>
      </li>
      <li class="nav-item<?= $na('students') ?>">
        <a class="nav-link<?= $np('students') ?>" href="<?= $prefix ?>academics/students.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">Students</span>
        </a>
      </li>
      <li class="nav-item<?= $na('parents') ?>">
        <a class="nav-link<?= $np('parents') ?>" href="<?= $prefix ?>academics/parents.php">
          <i class="fe fe-user-check fe-16"></i>
          <span class="ml-3 item-text">Parents</span>
        </a>
      </li>
      <li class="nav-item<?= $na('applications') ?>">
        <a class="nav-link<?= $np('applications') ?>" href="<?= $prefix ?>academics/applications.php">
          <i class="fe fe-file-text fe-16"></i>
          <span class="ml-3 item-text">Applications</span>
        </a>
      </li>
      <li class="nav-item<?= $na('admissions') ?>">
        <a class="nav-link<?= $np('admissions') ?>" href="<?= $prefix ?>academics/admissions.php">
          <i class="fe fe-user-plus fe-16"></i>
          <span class="ml-3 item-text">Admissions</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Assessments</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('assessments-dashboard') ?>">
        <a class="nav-link<?= $np('assessments-dashboard') ?>" href="<?= $prefix ?>assessments/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('assessments-students') ?>">
        <a class="nav-link<?= $np('assessments-students') ?>" href="<?= $prefix ?>assessments/students.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">Students</span>
        </a>
      </li>
      <li class="nav-item<?= $na('assessments-subjects') ?>">
        <a class="nav-link<?= $np('assessments-subjects') ?>" href="<?= $prefix ?>assessments/subjects.php">
          <i class="fe fe-book-open fe-16"></i>
          <span class="ml-3 item-text">Subjects</span>
        </a>
      </li>
      <li class="nav-item<?= $na('question-bank') ?>">
        <a class="nav-link<?= $np('question-bank') ?>" href="<?= $prefix ?>assessments/question-bank.php">
          <i class="fe fe-help-circle fe-16"></i>
          <span class="ml-3 item-text">Question Bank</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Administration</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('administration-dashboard') ?>">
        <a class="nav-link<?= $np('administration-dashboard') ?>" href="<?= $prefix ?>administration/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('calendar') ?>">
        <a class="nav-link<?= $np('calendar') ?>" href="<?= $prefix ?>administration/calendar.php">
          <i class="fe fe-calendar fe-16"></i>
          <span class="ml-3 item-text">Academic Calendar</span>
        </a>
      </li>
      <li class="nav-item<?= $na('notice-board') ?>">
        <a class="nav-link<?= $np('notice-board') ?>" href="<?= $prefix ?>administration/notice-board.php">
          <i class="fe fe-bell fe-16"></i>
          <span class="ml-3 item-text">Notice Board</span>
        </a>
      </li>
      <li class="nav-item<?= $na('invoices') ?>">
        <a class="nav-link<?= $np('invoices') ?>" href="<?= $prefix ?>administration/invoices.php">
          <i class="fe fe-file-text fe-16"></i>
          <span class="ml-3 item-text">Student Invoices</span>
        </a>
      </li>
      <li class="nav-item<?= $na('fees') ?>">
        <a class="nav-link<?= $np('fees') ?>" href="<?= $prefix ?>administration/fees.php">
          <i class="fe fe-dollar-sign fe-16"></i>
          <span class="ml-3 item-text">Fees</span>
        </a>
      </li>
      <li class="nav-item<?= $na('expenses') ?>">
        <a class="nav-link<?= $np('expenses') ?>" href="<?= $prefix ?>administration/expenses.php">
          <i class="fe fe-credit-card fe-16"></i>
          <span class="ml-3 item-text">Expenses</span>
        </a>
      </li>

      <?php $hostelOpen = $openIf(['hostel', 'room-types', 'hostel-membership']); ?>
      <li class="nav-item dropdown<?= $hostelOpen ? ' active' : '' ?>">
        <a href="#adminHostel" data-toggle="collapse" aria-expanded="<?= $hostelOpen ? 'true' : 'false' ?>"
          class="dropdown-toggle nav-link<?= $hostelOpen ? ' text-primary' : '' ?>">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">Hostel</span>
        </a>
        <ul class="collapse list-unstyled pl-4 w-100<?= $hostelOpen ? ' show' : '' ?>" id="adminHostel">
          <li class="nav-item<?= $na('hostel') ?>">
            <a class="nav-link<?= $np('hostel') ?>" href="<?= $prefix ?>administration/hostel.php">
              <span class="item-text">Hostels</span>
            </a>
          </li>
          <li class="nav-item<?= $na('room-types') ?>">
            <a class="nav-link<?= $np('room-types') ?>" href="<?= $prefix ?>administration/room-types.php">
              <span class="item-text">Room Types</span>
            </a>
          </li>
          <li class="nav-item<?= $na('hostel-membership') ?>">
            <a class="nav-link<?= $np('hostel-membership') ?>" href="<?= $prefix ?>administration/hostel-membership.php">
              <span class="item-text">Membership</span>
            </a>
          </li>
        </ul>
      </li>

      <?php $transportOpen = $openIf(['vehicles', 'drivers', 'route', 'shuttle', 'shuttle-membership', 'transport-membership']); ?>
      <li class="nav-item dropdown<?= $transportOpen ? ' active' : '' ?>">
        <a href="#adminTransport" data-toggle="collapse" aria-expanded="<?= $transportOpen ? 'true' : 'false' ?>"
          class="dropdown-toggle nav-link<?= $transportOpen ? ' text-primary' : '' ?>">
          <i class="fe fe-truck fe-16"></i>
          <span class="ml-3 item-text">Transport</span>
        </a>
        <ul class="collapse list-unstyled pl-4 w-100<?= $transportOpen ? ' show' : '' ?>" id="adminTransport">
          <li class="nav-item<?= $na('vehicles') ?>">
            <a class="nav-link<?= $np('vehicles') ?>" href="<?= $prefix ?>administration/vehicles.php">
              <span class="item-text">Vehicles</span>
            </a>
          </li>
          <li class="nav-item<?= $na('drivers') ?>">
            <a class="nav-link<?= $np('drivers') ?>" href="<?= $prefix ?>administration/drivers.php">
              <span class="item-text">Drivers</span>
            </a>
          </li>
          <li class="nav-item<?= $na('route') ?>">
            <a class="nav-link<?= $np('route') ?>" href="<?= $prefix ?>administration/route.php">
              <span class="item-text">Routes</span>
            </a>
          </li>
          <li class="nav-item<?= $na('shuttle') ?>">
            <a class="nav-link<?= $np('shuttle') ?>" href="<?= $prefix ?>administration/shuttle.php">
              <span class="item-text">Shuttle Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('shuttle-membership') ?>">
            <a class="nav-link<?= $np('shuttle-membership') ?>" href="<?= $prefix ?>administration/shuttle-membership.php">
              <span class="item-text">Shuttle Members</span>
            </a>
          </li>
        </ul>
      </li>

      <?php $mealsOpen = $openIf(['breakfast', 'breakfast-membership', 'lunch', 'lunch-membership']); ?>
      <li class="nav-item dropdown<?= $mealsOpen ? ' active' : '' ?>">
        <a href="#adminMeals" data-toggle="collapse" aria-expanded="<?= $mealsOpen ? 'true' : 'false' ?>"
          class="dropdown-toggle nav-link<?= $mealsOpen ? ' text-primary' : '' ?>">
          <i class="fe fe-coffee fe-16"></i>
          <span class="ml-3 item-text">Meals</span>
        </a>
        <ul class="collapse list-unstyled pl-4 w-100<?= $mealsOpen ? ' show' : '' ?>" id="adminMeals">
          <li class="nav-item<?= $na('breakfast') ?>">
            <a class="nav-link<?= $np('breakfast') ?>" href="<?= $prefix ?>administration/breakfast.php">
              <span class="item-text">Breakfast Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('breakfast-membership') ?>">
            <a class="nav-link<?= $np('breakfast-membership') ?>" href="<?= $prefix ?>administration/breakfast-membership.php">
              <span class="item-text">Breakfast Members</span>
            </a>
          </li>
          <li class="nav-item<?= $na('lunch') ?>">
            <a class="nav-link<?= $np('lunch') ?>" href="<?= $prefix ?>administration/lunch.php">
              <span class="item-text">Lunch Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('lunch-membership') ?>">
            <a class="nav-link<?= $np('lunch-membership') ?>" href="<?= $prefix ?>administration/lunch-membership.php">
              <span class="item-text">Lunch Members</span>
            </a>
          </li>
        </ul>
      </li>

      <?php $specialOpen = $openIf(['iep', 'iep-membership', 'shadow', 'shadow-membership', 'islamiyyah', 'islamiyyah-membership']); ?>
      <li class="nav-item dropdown<?= $specialOpen ? ' active' : '' ?>">
        <a href="#adminSpecial" data-toggle="collapse" aria-expanded="<?= $specialOpen ? 'true' : 'false' ?>"
          class="dropdown-toggle nav-link<?= $specialOpen ? ' text-primary' : '' ?>">
          <i class="fe fe-star fe-16"></i>
          <span class="ml-3 item-text">Special Programs</span>
        </a>
        <ul class="collapse list-unstyled pl-4 w-100<?= $specialOpen ? ' show' : '' ?>" id="adminSpecial">
          <li class="nav-item<?= $na('iep') ?>">
            <a class="nav-link<?= $np('iep') ?>" href="<?= $prefix ?>administration/iep.php">
              <span class="item-text">IEP Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('iep-membership') ?>">
            <a class="nav-link<?= $np('iep-membership') ?>" href="<?= $prefix ?>administration/iep-membership.php">
              <span class="item-text">IEP Members</span>
            </a>
          </li>
          <li class="nav-item<?= $na('shadow') ?>">
            <a class="nav-link<?= $np('shadow') ?>" href="<?= $prefix ?>administration/shadow.php">
              <span class="item-text">Shadow Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('shadow-membership') ?>">
            <a class="nav-link<?= $np('shadow-membership') ?>" href="<?= $prefix ?>administration/shadow-membership.php">
              <span class="item-text">Shadow Members</span>
            </a>
          </li>
          <li class="nav-item<?= $na('islamiyyah') ?>">
            <a class="nav-link<?= $np('islamiyyah') ?>" href="<?= $prefix ?>administration/islamiyyah.php">
              <span class="item-text">Islamiyyah Plans</span>
            </a>
          </li>
          <li class="nav-item<?= $na('islamiyyah-membership') ?>">
            <a class="nav-link<?= $np('islamiyyah-membership') ?>" href="<?= $prefix ?>administration/islamiyyah-membership.php">
              <span class="item-text">Islamiyyah Members</span>
            </a>
          </li>
        </ul>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Human Resources</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('hr-dashboard') ?>">
        <a class="nav-link<?= $np('hr-dashboard') ?>" href="<?= $prefix ?>hr/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('staffs') ?>">
        <a class="nav-link<?= $np('staffs') ?>" href="<?= $prefix ?>hr/staffs.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">Staff</span>
        </a>
      </li>
      <li class="nav-item<?= $na('departments') ?>">
        <a class="nav-link<?= $np('departments') ?>" href="<?= $prefix ?>hr/department.php">
          <i class="fe fe-briefcase fe-16"></i>
          <span class="ml-3 item-text">Departments</span>
        </a>
      </li>
      <li class="nav-item<?= $na('staff-attendance') ?>">
        <a class="nav-link<?= $np('staff-attendance') ?>" href="<?= $prefix ?>hr/attendance.php">
          <i class="fe fe-check-square fe-16"></i>
          <span class="ml-3 item-text">Staff Attendance</span>
        </a>
      </li>
      <li class="nav-item<?= $na('payroll') ?>">
        <a class="nav-link<?= $np('payroll') ?>" href="<?= $prefix ?>hr/payroll.php">
          <i class="fe fe-dollar-sign fe-16"></i>
          <span class="ml-3 item-text">Payroll</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Learning</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('lms-dashboard') ?>">
        <a class="nav-link<?= $np('lms-dashboard') ?>" href="<?= $prefix ?>lms/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('courses') ?>">
        <a class="nav-link<?= $np('courses') ?>" href="<?= $prefix ?>lms/courses.php">
          <i class="fe fe-book-open fe-16"></i>
          <span class="ml-3 item-text">Courses</span>
        </a>
      </li>
      <li class="nav-item<?= $na('curriculum') ?>">
        <a class="nav-link<?= $np('curriculum') ?>" href="<?= $prefix ?>lms/nigerian-curriculum.php">
          <i class="fe fe-map fe-16"></i>
          <span class="ml-3 item-text">Curriculum</span>
        </a>
      </li>
      <li class="nav-item<?= $na('ai-chat') ?>">
        <a class="nav-link<?= $np('ai-chat') ?>" href="<?= $prefix ?>lms/chat.php">
          <i class="fe fe-message-circle fe-16"></i>
          <span class="ml-3 item-text">AI Chat</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Messages</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('messages-dashboard') ?>">
        <a class="nav-link<?= $np('messages-dashboard') ?>" href="<?= $prefix ?>messages/index.php">
          <i class="fe fe-mail fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Shop</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?= $na('shop-dashboard') ?>">
        <a class="nav-link<?= $np('shop-dashboard') ?>" href="<?= $prefix ?>shop/index.php">
          <i class="fe fe-grid fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
      <li class="nav-item<?= $na('products') ?>">
        <a class="nav-link<?= $np('products') ?>" href="<?= $prefix ?>shop/products.php">
          <i class="fe fe-package fe-16"></i>
          <span class="ml-3 item-text">Products</span>
        </a>
      </li>
      <li class="nav-item<?= $na('categories') ?>">
        <a class="nav-link<?= $np('categories') ?>" href="<?= $prefix ?>shop/categories.php">
          <i class="fe fe-tag fe-16"></i>
          <span class="ml-3 item-text">Categories</span>
        </a>
      </li>
      <li class="nav-item<?= $na('orders') ?>">
        <a class="nav-link<?= $np('orders') ?>" href="<?= $prefix ?>shop/orders.php">
          <i class="fe fe-shopping-bag fe-16"></i>
          <span class="ml-3 item-text">Orders</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1"><span>Account</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item">
        <a class="nav-link" href="<?= $prefix ?>logout.php">
          <i class="fe fe-log-out fe-16"></i>
          <span class="ml-3 item-text">Log out</span>
        </a>
      </li>
    </ul>
  </nav>
</aside>
