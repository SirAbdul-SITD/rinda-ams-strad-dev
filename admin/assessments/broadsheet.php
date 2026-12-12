<?php
// Assessments > Broadsheet: one class's results for a term, all subjects side by side,
// with total, average and position. Same data as the super-admin broadsheet.
require_once '../settings.php';
require_once __DIR__ . '/../../super-admin/assessments/broadsheet-data.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');

$classes = $pdo->query('SELECT id, TRIM(class) AS class FROM classes WHERE status = 1 ORDER BY section_id, class')->fetchAll(PDO::FETCH_ASSOC);
$sessions = $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN);
$termId = (int) ($pdo->query('SELECT term_id FROM general_settings LIMIT 1')->fetchColumn() ?: 1);

$classId = (int) ($_GET['class_id'] ?? 0);
$session = (string) ($_GET['session'] ?? $curr_session);
$term = (int) ($_GET['term'] ?? $termId);
if (!in_array($session, $sessions, true)) {
    $session = (string) $curr_session;
}
if ($term < 1 || $term > 3) {
    $term = $termId;
}
$data = $classId ? broadsheet_build($pdo, $classId, $session, $term) : null;
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$query = http_build_query(['class_id' => $classId, 'session' => $session, 'term' => $term]);
if ($classId && !empty($_GET['download'])) {
    broadsheet_download($pdo, $classId, $session, $term);
    exit;
}

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Broadsheet - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <style>
  .bs-table th, .bs-table td { white-space: nowrap; font-size: 13px; }
  .bs-table thead th.sub { writing-mode: vertical-rl; transform: rotate(180deg); vertical-align: bottom; }
  .bs-table td.n { text-align: center; }
  @media print {
    .sidebar-left, .topnav, .no-print { display: none !important; }
    .main-content { margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 0 !important; }
    @page { size: landscape; margin: 10mm; }
  }
</style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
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
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row align-items-center my-3">
      <div class="col">
        <h2 class="page-title mb-1">Broadsheet</h2>
        <p class="text-muted mb-0">Each subject total is the best <?= (int) grading_best_ca($pdo) ?> C.A.s plus the exam.
          Position is by average over the subjects with marks.</p>
      </div>
      <?php if ($data && $data['students']): ?>
        <div class="col-auto no-print mt-2 mt-md-0">
          <a class="btn btn-outline-success" href="broadsheet.php?<?= $h($query) ?>&amp;download=1"><span class="fe fe-download mr-2"></span>Export to Excel</a>
          <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><span class="fe fe-printer mr-2"></span>Print</button>
        </div>
      <?php endif; ?>
    </div>

    <form method="get" class="card shadow mb-4 no-print">
      <div class="card-body">
        <div class="form-row align-items-end">
          <div class="form-group col-md-4">
            <label for="class_id">Class</label>
            <select class="custom-select" id="class_id" name="class_id" required>
              <option value="">Choose a class</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $classId ? 'selected' : '' ?>><?= $h($c['class']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-3">
            <label for="session">Academic year</label>
            <select class="custom-select" id="session" name="session">
              <?php foreach ($sessions as $s): ?>
                <option <?= $s === $session ? 'selected' : '' ?>><?= $h($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-3">
            <label for="term">Term</label>
            <select class="custom-select" id="term" name="term">
              <?php foreach ($termNames as $k => $t): ?>
                <option value="<?= $k ?>" <?= $k === $term ? 'selected' : '' ?>><?= $h($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-2">
            <button class="btn btn-primary btn-block">Show</button>
          </div>
        </div>
      </div>
    </form>

    <?php if ($data): ?>
      <div class="card shadow mb-4">
        <div class="card-body">
          <h5 class="mb-3"><?= $h($data['class'] ?? '') ?> &middot; <?= $h($session) ?> &middot; <?= $h($termNames[$term]) ?></h5>
          <?php if (!$data['students']): ?>
            <p class="text-muted mb-0">No students or marks for this class and term.</p>
          <?php elseif (!$data['subjects']): ?>
            <p class="text-muted mb-0">This class has no subjects yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm table-bordered table-hover bs-table">
                <thead>
                  <tr>
                    <th>#</th><th>Adm. no</th><th>Student</th>
                    <?php foreach ($data['subjects'] as $s): ?><th class="sub"><?= $h($s) ?></th><?php endforeach; ?>
                    <th>Total</th><th>Average</th><th>Position</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($data['students'] as $i => $r): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= $h($r['admission_no']) ?></td>
                      <td><?= $h($r['name']) ?></td>
                      <?php foreach ($data['subjects'] as $sid => $_): ?>
                        <td class="n"><?= $r['scores'][$sid] === null ? '<span class="text-muted">&ndash;</span>'
                          : $h($num($r['scores'][$sid])) . ' <small class="text-muted">' . $h($r['grades'][$sid]) . '</small>' ?></td>
                      <?php endforeach; ?>
                      <td class="n"><strong><?= $h($num($r['total'])) ?></strong></td>
                      <td class="n"><?= $h($num($r['average'])) ?></td>
                      <td class="n"><?= $h(broadsheet_ordinal($r['position'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
    </main> <!-- main -->

      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">

                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>
      <!-- Menu Modal -->
      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../academics" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Academics</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-check-square fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Assessments</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../curriculum" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-book-open fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Curriculum</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../resources" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-archive fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">E-learning</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../profile" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-user fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary">Profile</p>
                  </a>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>
</body>

</html>
