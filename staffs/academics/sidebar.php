<?php if (!isset($current_page)) { $current_page = basename($_SERVER['PHP_SELF']); } ?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
        <span class="avatar avatar-sm mt-2">
          <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
        </span>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Dashboard</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if($current_page == 'index.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'index.php') echo 'text-primary'; ?>" href="index.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Academics</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if($current_page == 'students.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'students.php') echo 'text-primary'; ?>" href="students.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">My Students</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'subjects.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'subjects.php') echo 'text-primary'; ?>" href="subjects.php">
          <i class="fe fe-server fe-16"></i>
          <span class="ml-3 item-text">My Subjects</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'classes.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'classes.php') echo 'text-primary'; ?>" href="classes.php">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">My Classes</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'timetable.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'timetable.php') echo 'text-primary'; ?>" href="timetable.php">
          <i class="fe fe-clock fe-16"></i>
          <span class="ml-3 item-text">My Timetable</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'messages.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'messages.php') echo 'text-primary'; ?>" href="messages.php">
          <i class="fe fe-mail fe-16"></i>
          <span class="ml-3 item-text">Messages</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'support.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'support.php') echo 'text-primary'; ?>" href="support.php">
          <i class="fe fe-life-buoy fe-16"></i>
          <span class="ml-3 item-text">Help Requests</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'mark_attendance.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'mark_attendance.php') echo 'text-primary'; ?>" href="mark_attendance.php">
          <i class="fe fe-calendar fe-16"></i>
          <span class="ml-3 item-text">Mark Student Attendance</span>
        </a>
      </li>
    </ul>

    <p class="text-muted nav-heading mt-4 mb-1">
      <span>Learning</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if($current_page == 'scheme.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'scheme.php') echo 'text-primary'; ?>" href="<?= basename(dirname($_SERVER['PHP_SELF'])) === 'academics' ? '' : '../academics/' ?>scheme.php">
          <i class="fe fe-calendar fe-16"></i>
          <span class="ml-3 item-text">Scheme of work</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'lesson-notes.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'lesson-notes.php') echo 'text-primary'; ?>" href="<?= basename(dirname($_SERVER['PHP_SELF'])) === 'academics' ? '' : '../academics/' ?>lesson-notes.php">
          <i class="fe fe-book fe-16"></i>
          <span class="ml-3 item-text">Lesson notes</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'curriculum.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'curriculum.php') echo 'text-primary'; ?>" href="<?= basename(dirname($_SERVER['PHP_SELF'])) === 'academics' ? '' : '../academics/' ?>curriculum.php">
          <i class="fe fe-layers fe-16"></i>
          <span class="ml-3 item-text">Curriculum</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1">
      <span>General</span>
    </p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item <?php if($current_page == 'all-students.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'all-students.php') echo 'text-primary'; ?>" href="all-students.php">
          <i class="fe fe-users fe-16"></i>
          <span class="ml-3 item-text">All Students</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'all-subjects.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'all-subjects.php') echo 'text-primary'; ?>" href="all-subjects.php">
          <i class="fe fe-server fe-16"></i>
          <span class="ml-3 item-text">All Subjects</span>
        </a>
      </li>
      <li class="nav-item <?php if($current_page == 'all-classes.php') echo 'active'; ?>">
        <a class="nav-link <?php if($current_page == 'all-classes.php') echo 'text-primary'; ?>" href="all-classes.php">
          <i class="fe fe-home fe-16"></i>
          <span class="ml-3 item-text">All Classes</span>
        </a>
      </li>
    </ul>
  </nav>
</aside> 