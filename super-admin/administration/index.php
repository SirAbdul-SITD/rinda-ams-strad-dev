<?php require '../settings.php'; ?>
<?php $activePage = 'administration-dashboard';
 ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Administration Dashboard - Super Admin | <?= $school_name ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .stat-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .stat-card.success {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }

    .stat-card.warning {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card.info {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .quick-action-card {
      transition: transform 0.2s, box-shadow 0.2s;
      cursor: pointer;
    }

    .quick-action-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }

    .sidebar-active {
      color: #0056b3 !important;
      font-weight: bold;
    }
  </style>
</head>

<body class="vertical light">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Type something..." aria-label="Search">
      </form>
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
            <span class="dot dot-md bg-success"></span>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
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
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h4 page-title text-primary">Welcome, <?= $full_name; ?>!</h2>
                <p class="text-muted mb-0">Here's a quick overview of the school's finances and subscriptions.</p>
              </div>
              <div class="col-auto">
                <span class="text-muted mr-2"><?= date('l, F j, Y') ?></span>
              </div>
            </div>
            <!-- Statistics Cards -->
            <div class="row mb-4">
              <?php
              // Total Fees Types
              try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM compulsory_fees");
                $total_fees = $stmt->fetchColumn();
              } catch (Exception $e) {
                $total_fees = 0;
              }
              // Total Invoices
              try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM fees_invoices");
                $total_invoices = $stmt->fetchColumn();
              } catch (Exception $e) {
                $total_invoices = 0;
              }
              // Total Paid Invoices
              try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM fees_invoices where status = 'Paid'");
                $paid_invoices = $stmt->fetchColumn();
              } catch (Exception $e) {
                $paid_invoices = 0;
              }
              // Total Unpaid Invoices
              try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM fees_invoices where status != 'Paid'");
                $unpaid_invoices = $stmt->fetchColumn();
              } catch (Exception $e) {
                $unpaid_invoices = 0;
              }
              // Total Expenses
              try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM expenses");
                $total_expenses = $stmt->fetchColumn();
              } catch (Exception $e) {
                $total_expenses = 0;
              }
              // Total Subscriptions (sum of all types)
              try {
                $total_subs = 0;
                foreach (['breakfast_members', 'lunch_members', 'shuttle_members', 'hostel_members', 'iep_members', 'shadow_members', 'islamiyyah_members'] as $members_table) {
                  try {
                    $total_subs += (int) $pdo->query("SELECT COUNT(*) FROM `$members_table`")->fetchColumn();
                  } catch (Exception $e) {
                    // table not installed on this school's database
                  }
                }
              } catch (Exception $e) {
                $total_subs = 0;
              }
              ?>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-dollar-sign fe-16 text-primary"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-90 mb-0">Total Expenses</p>
                        <span class="h3 mb-0 text-white"><?= number_format($total_expenses) ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card info">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-file-text text-info"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-90 mb-0">Total Invoices</p>
                        <span class="h3 mb-0 text-white"><?= number_format($total_invoices) ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card success">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-credit-card text-success"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-90 mb-0">Total Paid</p>
                        <span class="h3 mb-0 text-white"><?= number_format($paid_invoices) ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card warning">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-coffee text-warning "></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-90 mb-0">Total Unpaid</p>
                        <span class="h3 mb-0 text-white"><?= number_format($unpaid_invoices) ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Quick Actions -->
            <div class="row mb-4">
              <div class="col-12">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                  </div>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='fees.php'">
                          <i class="fe fe-layers fe-32 text-primary mb-2"></i>
                          <h6>General Fees</h6>
                          <small class="text-muted">Manage all fees</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='invoices.php'">
                          <i class="fe fe-file-text fe-32 text-success mb-2"></i>
                          <h6>Invoices</h6>
                          <small class="text-muted">View and manage invoices</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='expenses.php'">
                          <i class="fe fe-credit-card fe-32 text-danger mb-2"></i>
                          <h6>Expenses</h6>
                          <small class="text-muted">Track school expenses</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='calendar.php'">
                          <i class="fe fe-calendar fe-32 text-warning mb-2"></i>
                          <h6>Calendar</h6>
                          <small class="text-muted">Academic Calendar</small>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- You can add more dashboard widgets here -->

            <!-- Analytics Charts Row -->
            <?php
            // --- FEES COLLECTION TREND (by session & term) ---
            $feesTrendLabels = [];
            $feesTrendData = [];
            $feesQuery = "SELECT session, term, SUM(paid_amount) as total
                          FROM fees_invoices WHERE status = 'Paid'
                          GROUP BY session, term ORDER BY session DESC, term DESC LIMIT 8";
            $feesStmt = $pdo->query($feesQuery);
            $feesRows = $feesStmt->fetchAll(PDO::FETCH_ASSOC);
            $feesRows = array_reverse($feesRows); // Chronological order
            $termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
            foreach ($feesRows as $row) {
              $label = $row['session'] . ' - ' . ($termNames[$row['term']] ?? 'Term ' . $row['term']);
              $feesTrendLabels[] = $label;
              $feesTrendData[] = (float) $row['total'];
            }

            // --- EXPENSES BREAKDOWN (by description) ---
            $expensesLabels = [];
            $expensesData = [];
            $expensesColors = [];
            $expenseQuery = "SELECT description, SUM(amount) as total FROM expenses GROUP BY description ORDER BY total DESC";
            $expenseStmt = $pdo->query($expenseQuery);
            $expenseRows = $expenseStmt->fetchAll(PDO::FETCH_ASSOC);
            $colorPalette = ['#0056b3', '#f39c12', '#e74c3c', '#27ae60', '#8e44ad', '#16a085', '#d35400', '#2c3e50'];
            $colorIdx = 0;
            foreach ($expenseRows as $row) {
              $expensesLabels[] = $row['description'];
              $expensesData[] = (float) $row['total'];
              $expensesColors[] = $colorPalette[$colorIdx++ % count($colorPalette)];
            }

            // --- INVOICES STATUS ---
            $invStatusLabels = ['Paid', 'Unpaid'];
            $invStatusData = [0, 0];
            $invStatusQuery = "SELECT status, COUNT(*) as total FROM fees_invoices GROUP BY status";
            $invStatusStmt = $pdo->query($invStatusQuery);
            $invStatusRows = $invStatusStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($invStatusRows as $row) {
              if (strtolower($row['status']) == 'paid')
                $invStatusData[0] = (int) $row['total'];
              else
                $invStatusData[1] += (int) $row['total'];
            }

            // --- FEES VS EXPENSES COMPARISON (by session & term) ---
            $feesVsExpensesLabels = [];
            $feesVsData = [];
            $expensesVsData = [];
            // Get total expenses once
            $totalExpenses = 0;
            $expTotalStmt = $pdo->query("SELECT SUM(amount) as total FROM expenses");
            if ($expTotalStmt) {
              $totalExpenses = $expTotalStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
            }
            $feesVsQuery = "SELECT session, term, SUM(paid_amount) as total FROM fees_invoices WHERE status = 'Paid' GROUP BY session, term ORDER BY session DESC, term DESC LIMIT 8";
            $feesVsStmt = $pdo->query($feesVsQuery);
            $feesVsRows = $feesVsStmt->fetchAll(PDO::FETCH_ASSOC);
            $feesVsRows = array_reverse($feesVsRows);
            foreach ($feesVsRows as $row) {
              $label = $row['session'] . ' - ' . ($termNames[$row['term']] ?? 'Term ' . $row['term']);
              $feesVsExpensesLabels[] = $label;
              $feesVsData[] = (float) $row['total'];
              // Use total expenses for each bar
              $expensesVsData[] = (float) $totalExpenses;
            }
            ?>
            <div class="row mb-4">
              <div class="col-lg-8 mb-4">
                <div class="card shadow h-100">
                  <div class="card-header"><strong>Fees Collection Trend (by Session & Term)</strong></div>
                  <div class="card-body">
                    <canvas id="feesTrendChart" height="180"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-lg-4 mb-4">
                <div class="card shadow h-100">
                  <div class="card-header"><strong>Expenses Breakdown</strong></div>
                  <div class="card-body">
                    <canvas id="expensesBreakdownChart" height="180"></canvas>
                  </div>
                </div>
              </div>
            </div>
            <div class="row mb-4">
              <div class="col-md-8 mb-4">
                <div class="card shadow h-100">
                  <div class="card-header"><strong>Fees vs Expenses (by Session & Term)</strong></div>
                  <div class="card-body">
                    <canvas id="feesVsExpensesChart" height="180"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-md-4 mb-4">
                <div class="card shadow h-100">
                  <div class="card-header"><strong>Invoices Status</strong></div>
                  <div class="card-body">
                    <canvas id="invoicesStatusChart" height="180"></canvas>
                  </div>
                </div>
              </div>
            </div>
            <!-- End Analytics Charts Row -->
          </div>
        </div>
      </div>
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
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src="../js/select2.min.js"></script>
  <script src="../js/apps.js"></script>
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    // Fees Collection Trend
    const feesTrendChart = new Chart(document.getElementById('feesTrendChart').getContext('2d'), {
      type: 'line',
      data: {
        labels: <?= json_encode($feesTrendLabels) ?>,
        datasets: [{
          label: 'Fees Collected',
          data: <?= json_encode($feesTrendData) ?>,
          backgroundColor: 'rgba(0,86,179,0.1)',
          borderColor: '#0056b3',
          borderWidth: 3,
          pointBackgroundColor: '#0056b3',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
    // Expenses Breakdown
    const expensesBreakdownChart = new Chart(document.getElementById('expensesBreakdownChart').getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($expensesLabels) ?>,
        datasets: [{
          data: <?= json_encode($expensesData) ?>,
          backgroundColor: <?= json_encode($expensesColors) ?>,
          borderWidth: 2
        }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
    // Invoices Status
    const invoicesStatusChart = new Chart(document.getElementById('invoicesStatusChart').getContext('2d'), {
      type: 'pie',
      data: {
        labels: <?= json_encode($invStatusLabels) ?>,
        datasets: [{
          data: <?= json_encode($invStatusData) ?>,
          backgroundColor: ['#27ae60', '#e74c3c'],
          borderWidth: 2
        }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
    // Fees vs Expenses Comparison
    const feesVsExpensesChart = new Chart(document.getElementById('feesVsExpensesChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: <?= json_encode($feesVsExpensesLabels) ?>,
        datasets: [
          {
            label: 'Fees Collected',
            data: <?= json_encode($feesVsData) ?>,
            backgroundColor: 'rgba(0,86,179,0.7)',
            borderColor: '#0056b3',
            borderWidth: 2
          },
          {
            label: 'Expenses',
            data: <?= json_encode($expensesVsData) ?>,
            backgroundColor: 'rgba(231,76,60,0.7)',
            borderColor: '#e74c3c',
            borderWidth: 2
          }
        ]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });
  </script>
  <?php include 'noty-module.php' ?>
  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
</body>

</html>