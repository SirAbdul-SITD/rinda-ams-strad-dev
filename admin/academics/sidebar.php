<?php
// Admin portal, Academics menu (used by the e-learning pages; older pages
// still carry their own copy). Links work from any admin folder.
$admSide = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$admBase = basename(dirname((string) ($_SERVER['PHP_SELF'] ?? ''))) === 'academics' ? '' : '../academics/';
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
          <li class="nav-item">
            <a class="nav-link<?= $admSide === 'index.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>index.php">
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
              <a class="nav-link<?= $admSide === 'students.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>students.php">
                <i class="fe fe-users fe-16"></i>
                <span class="ml-3 item-text">My Students</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'subjects.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>subjects.php">
                <i class="fe fe-server fe-16"></i>
                <span class="ml-3 item-text">My Subject</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'classes.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>classes.php">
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
              <a class="nav-link<?= $admSide === 'all-students.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>all-students.php">
                <i class="fe fe-users fe-16"></i>
                <span class="ml-3 item-text">All Students</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'all-subjects.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>all-subjects.php">
                <i class="fe fe-server fe-16"></i>
                <span class="ml-3 item-text">All Subject</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'all-classes.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>all-classes.php">
                <i class="fe fe-home fe-16"></i>
                <span class="ml-3 item-text">All Classes</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'class_management.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>class_management.php">
                <i class="fe fe-fast-forward fe-16"></i>
                <span class="ml-3 item-text">Class Management</span>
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
              <a class="nav-link<?= $admSide === 'disable-student.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>disable-student.php">
                <i class="fe fe-slash fe-16"></i>
                <span class="ml-3 item-text">Disable Students</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link<?= $admSide === 'parents.php' ? ' text-primary' : '' ?>" href="<?= $admBase ?>parents.php">
                <i class="fe fe-zoom-in fe-16"></i>
                <span class="ml-3 item-text">Manage Parents</span>
                </i>
              </a>
            </li>

          </ul>
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>E-learning</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
<?php foreach ([['lesson-notes.php', 'book', 'Lesson notes'], ['scheme.php', 'calendar', 'Scheme of work'], ['curriculum.php', 'layers', 'Curriculum'],
    ['assignments.php', 'clipboard', 'Assignments'], ['../resources/index.php', 'folder', 'Materials']] as [$href, $icon, $label]): ?>
          <li class="nav-item">
            <a class="nav-link<?= $admSide === $href ? ' text-primary' : '' ?>" href="<?= $href[0] === '.' ? $href : $admBase . $href ?>">
              <i class="fe fe-<?= $icon ?> fe-16"></i>
              <span class="ml-3 item-text"><?= $label ?></span>
            </a>
          </li>
<?php endforeach; ?>
        </ul>
      </nav>
    </aside>
