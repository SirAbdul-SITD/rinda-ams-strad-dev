<?php
// Staff portal: the signed-in staff member's own payslips and loan balances.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
hr_ensure($pdo);
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => '₦' . number_format((float) $v, 2);
$me = (int) $user_id;
$st = $pdo->prepare("SELECT p.id, DATE_FORMAT(p.month, '%Y-%m') AS ym, p.basic_salary + p.total_allowances AS gross,
        p.total_deductions, p.net_salary, p.status, COALESCE(pp.payment_date, p.payment_date) AS paid_on
    FROM payroll p LEFT JOIN payroll_payments pp ON pp.payroll_id = p.id
    WHERE p.staff_id = ? AND p.status = 'paid' ORDER BY p.month DESC");
$st->execute([$me]);
$slips = $st->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("SELECT l.*, (SELECT COALESCE(SUM(r.amount), 0) FROM staff_loan_repayments r WHERE r.loan_id = l.id) AS repaid
    FROM staff_loans l WHERE l.staff_id = ? AND l.status = 'active' ORDER BY l.start_month");
$st->execute([$me]);
$loans = $st->fetchAll(PDO::FETCH_ASSOC);
$year = date('Y');
$ytd = array_sum(array_map(fn($s) => substr($s['ym'], 0, 4) === $year ? (float) $s['net_salary'] : 0, $slips));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>My Payslips - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="icon" href="../assets/images/logo.jpg">
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card { border-radius: 8px; }
    .active-menu { background: #e9ecef; font-weight: bold; }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Topnav -->
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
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
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
              </p>
              <strong>
                <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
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
            <a class="nav-link" href="index.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">Overview</span>
            </a>
          </li>
        </ul>

        <!-- Profile Management -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Profile</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="fe fe-user fe-16"></i>
              <span class="ml-3 item-text">My Profile</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="edit_profile.php">
              <i class="fe fe-edit-3 fe-16"></i>
              <span class="ml-3 item-text">Edit Profile</span>
            </a>
          </li>
        </ul>

        <!-- Attendance & Leave -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Attendance & Leave</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="my_attendance.php">
              <i class="fe fe-calendar fe-16"></i>
              <span class="ml-3 item-text">My Attendance</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="request_leave.php">
              <i class="fe fe-clock fe-16"></i>
              <span class="ml-3 item-text">Request Leave</span>
            </a>
          </li>
        </ul>

        <!-- Penalties -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Pay &amp; Discipline</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="penalties.php">
              <i class="fe fe-alert-triangle fe-16"></i>
              <span class="ml-3 item-text">Penalties</span>
            </a>
          </li>
          <li class="nav-item active">
            <a class="nav-link text-primary" href="payslips.php">
              <i class="fe fe-dollar-sign fe-16"></i>
              <span class="ml-3 item-text">My Payslips</span>
            </a>
          </li>
        </ul>

        <!-- Navigation -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Navigation</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="../academics/">
              <i class="fe fe-book fe-16"></i>
              <span class="ml-3 item-text">Academics</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="../assessments/">
              <i class="fe fe-check-circle fe-16"></i>
              <span class="ml-3 item-text">Assessments</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <h2 class="h5 page-title mb-3">My Payslips</h2>
            <div class="row mb-4">
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Last net pay</div><div class="h4 mb-0"><?= $slips ? $h($money($slips[0]['net_salary'])) : '—' ?></div><div class="small text-muted"><?= $slips ? $h(date('F Y', strtotime($slips[0]['ym'] . '-01'))) : 'No payslips yet' ?></div></div></div>
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Net pay in <?= $h($year) ?></div><div class="h4 mb-0"><?= $h($money($ytd)) ?></div><div class="small text-muted">received so far this year</div></div></div>
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Loans owed</div><div class="h4 mb-0"><?= $h($money(array_sum(array_map(fn($l) => max(0, (float) $l['amount'] - (float) $l['repaid']), $loans)))) ?></div><div class="small text-muted"><?= count($loans) ?> active</div></div></div>
            </div>
            <div class="card shadow-sm mb-4">
              <div class="card-header"><strong class="card-title mb-0">Payslips</strong></div>
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead><tr><th>Month</th><th class="text-right">Gross</th><th class="text-right">Deductions</th><th class="text-right">Net pay</th><th>Paid on</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($slips as $s): ?>
                      <tr>
                        <td><?= $h(date('F Y', strtotime($s['ym'] . '-01'))) ?></td>
                        <td class="text-right"><?= $h($money($s['gross'])) ?></td>
                        <td class="text-right"><?= $h($money($s['total_deductions'])) ?></td>
                        <td class="text-right"><strong><?= $h($money($s['net_salary'])) ?></strong></td>
                        <td><?= $s['paid_on'] ? $h(date('j M Y', strtotime($s['paid_on']))) : '' ?></td>
                        <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="payslip.php?id=<?= (int) $s['id'] ?>" target="_blank" rel="noopener">View / print</a></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$slips): ?><tr><td colspan="6" class="text-center text-muted py-4">Your payslips will appear here once the school has paid a payroll.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <?php if ($loans): ?>
              <div class="card shadow-sm mb-4">
                <div class="card-header"><strong class="card-title mb-0">Loans &amp; salary advances</strong></div>
                <div class="table-responsive">
                  <table class="table mb-0">
                    <thead><tr><th>Type</th><th class="text-right">Amount</th><th class="text-right">Monthly</th><th class="text-right">Repaid</th><th class="text-right">Balance</th></tr></thead>
                    <tbody>
                      <?php foreach ($loans as $l): ?>
                        <tr>
                          <td><?= $l['kind'] === 'advance' ? 'Salary advance' : 'Loan' ?></td>
                          <td class="text-right"><?= $h($money($l['amount'])) ?></td>
                          <td class="text-right"><?= $h($money($l['monthly'])) ?></td>
                          <td class="text-right"><?= $h($money($l['repaid'])) ?></td>
                          <td class="text-right"><strong><?= $h($money(max(0, (float) $l['amount'] - (float) $l['repaid']))) ?></strong></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>
            <p class="small text-muted">If something on a payslip looks wrong, speak to the school's HR or bursary.</p>
          </div>
        </div>
      </div>
      <?php include 'footer.php' ?>
    </main>
  </div>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/apps.js"></script>
</body>
</html>
