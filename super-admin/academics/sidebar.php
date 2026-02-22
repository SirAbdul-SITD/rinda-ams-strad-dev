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
        <span class="avatar avatar-sm mt-2">
          <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
        </span>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Dashboard</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($current_page == 'index.php')
        echo ' active'; ?>">
        <a class="nav-link<?php if ($current_page == 'index.php')
          echo ' text-primary'; ?>" href="index.php">
          <i class="fe fe-codesandbox fe-16"></i>
          <span class="ml-3 item-text">Dashboard</span>
        </a>
      </li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Academics</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($current_page == 'students.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'students.php')
            echo ' text-primary'; ?>" href="students.php"><i
            class="fe fe-users fe-16"></i><span class="ml-3 item-text">Students</span></a></li>
      <li class="nav-item<?php if ($current_page == 'classes.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'classes.php')
            echo ' text-primary'; ?>" href="classes.php"><i
            class="fe fe-home fe-16"></i><span class="ml-3 item-text">Classes</span></a></li>
      <li class="nav-item<?php if ($current_page == 'parents.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'parents.php')
            echo ' text-primary'; ?>" href="parents.php"><i
            class="fe fe-users fe-16"></i><span class="ml-3 item-text">Parents</span></a></li>
      <li class="nav-item<?php if ($current_page == 'class_management.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'class_management.php')
            echo ' text-primary'; ?>"
          href="class_management.php"><i class="fe fe-fast-forward fe-16"></i><span class="ml-3 item-text">Class
            Management</span></a></li>
      <li class="nav-item<?php if ($current_page == 'disable-student.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'disable-student.php')
            echo ' text-primary'; ?>"
          href="disable-student.php"><i class="fe fe-slash fe-16"></i><span class="ml-3 item-text">Disable
            Students</span></a></li>
      <li class="nav-item<?php if ($current_page == 'subjects.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'subjects.php')
            echo ' text-primary'; ?>" href="subjects.php"><i
            class="fe fe-server fe-16"></i><span class="ml-3 item-text">Subjects</span></a></li>
      <li class="nav-item<?php if ($current_page == 'section.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'section.php')
            echo ' text-primary'; ?>" href="section.php"><i
            class="fe fe-copy fe-16"></i><span class="ml-3 item-text">Section</span></a></li>
    </ul>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Admissions</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($current_page == 'admissions.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'admissions.php')
            echo ' text-primary'; ?>" href="admissions.php"><i
            class="fe fe-file-text fe-16"></i><span class="ml-3 item-text">Admitted Students</span></a></li>
      <li class="nav-item<?php if ($current_page == 'applications.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'applications.php')
            echo ' text-primary'; ?>"
          href="applications.php"><i class="fe fe-file-plus fe-16"></i><span class="ml-3 item-text">Student
            Applications</span></a></li>
      <li class="nav-item<?php if ($current_page == 'admit_student.php')
        echo ' active'; ?>"><a
          class="nav-link<?php if ($current_page == 'admit_student.php')
            echo ' text-primary'; ?>"
          href="admit_student.php"><i class="fe fe-user-plus fe-16"></i><span class="ml-3 item-text">Admit New
            Student</span></a></li>
    </ul>
  </nav>
</aside>