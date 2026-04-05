<?php
declare(strict_types=1);

require_once '../settings.php';
$activePage = 'expenses';
include 'sidebar.php';


function e($v): string
{
  return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
$J = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

// --- Read filters (GET) ---
$start_date = isset($_GET['start_date']) ? trim((string) $_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim((string) $_GET['end_date']) : '';
$sessionF = isset($_GET['session']) ? trim((string) $_GET['session']) : '';
if ($sessionF !== '' && isset($sessions) && is_array($sessions) && !in_array($sessionF, $sessions, true)) {
  $sessionF = ''; // invalid session -> ignore filter
}

$termF = isset($_GET['term']) ? (int) $_GET['term'] : 0;

// Validate date filters (optional)
$validStart = false;
$validEnd = false;
if ($start_date !== '') {
  $dt = DateTime::createFromFormat('Y-m-d', $start_date);
  $validStart = $dt && $dt->format('Y-m-d') === $start_date;
}
if ($end_date !== '') {
  $dt = DateTime::createFromFormat('Y-m-d', $end_date);
  $validEnd = $dt && $dt->format('Y-m-d') === $end_date;
}

// Build WHERE for listing + summaries (date range optional)
$where = [];
$params = [];

if ($validStart && $validEnd) {
  $where[] = "`date` BETWEEN :start_date AND :end_date";
  $params[':start_date'] = $start_date;
  $params[':end_date'] = $end_date;
}

if ($sessionF !== '') {
  $where[] = "`session` = :session";
  $params[':session'] = $sessionF;
}

if (in_array($termF, [1, 2, 3], true)) {
  $where[] = "`term` = :term";
  $params[':term'] = $termF;
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

// --- Summary (obeys filters) ---
$totalExpenses = 0.0;
$totalCount = 0;

try {
  $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses{$whereSql}");
  $sumStmt->execute($params);
  $totalExpenses = (float) $sumStmt->fetchColumn();

  $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM expenses{$whereSql}");
  $cntStmt->execute($params);
  $totalCount = (int) $cntStmt->fetchColumn();
} catch (Throwable $e) {
  error_log("Expenses summary error: " . $e->getMessage());
}

// --- This month summary (ALSO obeys session/term filters, and optional date range) ---
$currentMonth = (int) date('m');
$currentYear = (int) date('Y');

$whereMonth = $where;
$paramsMonth = $params;
$whereMonth[] = "MONTH(`date`) = :m AND YEAR(`date`) = :y";
$paramsMonth[':m'] = $currentMonth;
$paramsMonth[':y'] = $currentYear;

$whereMonthSql = ' WHERE ' . implode(' AND ', $whereMonth);

$monthlyExpenses = 0.0;
$monthlyCount = 0;
try {
  $mSum = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses{$whereMonthSql}");
  $mSum->execute($paramsMonth);
  $monthlyExpenses = (float) $mSum->fetchColumn();

  $mCnt = $pdo->prepare("SELECT COUNT(*) FROM expenses{$whereMonthSql}");
  $mCnt->execute($paramsMonth);
  $monthlyCount = (int) $mCnt->fetchColumn();
} catch (Throwable $e) {
  error_log("Expenses monthly summary error: " . $e->getMessage());
}

$monthlyPercentage = ($totalExpenses > 0) ? round(($monthlyExpenses / $totalExpenses) * 100, 2) : 0.0;

// --- Listing (obeys filters) ---
$expenses = [];
try {
  $listSql = "SELECT id, description, amount, session, term, `date`, note
              FROM expenses{$whereSql}
              ORDER BY `date` DESC, id DESC";
  $stmt = $pdo->prepare($listSql);
  $stmt->execute($params);
  $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
  error_log("Expenses list error: " . $e->getMessage());
}

// --- Chart data (obeys session/term filters; last 6 months window) ---
// We apply ONLY session/term filters (and optional date-range if you want it to affect chart too).
// Here: chart obeys session/term AND the same date-range if provided.
$chartWhere = $where;
$chartParams = $params;

// last 6 months window
$chartWhere[] = "`date` >= DATE_SUB(CURRENT_DATE(), INTERVAL 5 MONTH)";
$chartWhereSql = ' WHERE ' . implode(' AND ', $chartWhere);

$chartLabels = [];
$chartData = [];

try {
  $chartSql = "SELECT YEAR(`date`) AS y, MONTH(`date`) AS m, COALESCE(SUM(amount),0) AS total
               FROM expenses
               {$chartWhereSql}
               GROUP BY YEAR(`date`), MONTH(`date`)
               ORDER BY y, m";
  $chartStmt = $pdo->prepare($chartSql);
  $chartStmt->execute($chartParams);
  $rows = $chartStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  foreach ($rows as $r) {
    $monthName = date('M', mktime(0, 0, 0, (int) $r['m'], 1));
    $chartLabels[] = $monthName . ' ' . (string) $r['y'];
    $chartData[] = (float) $r['total'];
  }
} catch (Throwable $e) {
  error_log("Expenses chart error: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>School Expenses - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>

  <style>
    .card {
      border-radius: 8px;
      transition: transform .2s ease, box-shadow .2s ease;
    }

    .card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1) !important;
    }

    .card-title {
      font-weight: 800;
      margin-bottom: 1.25rem;
      color: #343a40;
    }

    .filter-btn {
      margin-right: 10px;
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
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
    }

    .popup.error {
      background-color: #F44336;
    }

    .popup i {
      margin-right: 5px;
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
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">

            <div class="row align-items-center my-3">
              <div class="col">
                <h3 class="page-title">Expenses</h3>
                <div class="text-muted small">
                  <?php if ($sessionF !== '' || in_array($termF, [1, 2, 3], true) || ($validStart && $validEnd)): ?>
                    Showing filtered results
                    <?php if ($sessionF !== ''): ?> • Session: <strong><?= e($sessionF) ?></strong><?php endif; ?>
                    <?php if (in_array($termF, [1, 2, 3], true)): ?> • Term:
                      <strong><?= e($termNames[$termF]) ?></strong><?php endif; ?>
                    <?php if ($validStart && $validEnd): ?> • Dates: <strong><?= e($start_date) ?></strong> →
                      <strong><?= e($end_date) ?></strong><?php endif; ?>
                  <?php else: ?>
                    Showing all expenses
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-auto">
                <button type="button" class="btn btn-secondary filter-btn" data-toggle="modal"
                  data-target="#filterModal">
                  <span class="fe fe-filter fe-16 mr-2"></span>Filter
                </button>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#newModal">
                  <span class="fe fe-plus fe-16 mr-2"></span>New
                </button>
              </div>
            </div>

            <!-- Summary + Chart -->
            <div class="row align-items-center my-3">

              <div class="col-md-6 mb-4">
                <div class="card shadow h-100">
                  <div class="card-body d-flex flex-column">
                    <h5 class="card-title mb-4">Expenses Summary</h5>
                    <div class="row flex-grow-1 align-items-center">
                      <div class="col">
                        <div class="d-flex align-items-center mb-4">
                          <span class="badge badge-pill badge-success" style="background-color: #93bb84">
                            <?= e($monthlyPercentage) ?>%
                          </span>
                          <span class="ml-2 small text-muted">This Month vs Total (within current filters)</span>
                        </div>

                        <div class="mb-3">
                          <p class="small text-muted mb-2">Total amount</p>
                          <p class="h1 mb-0">₦<?= number_format($totalExpenses, 2) ?></p>
                        </div>

                        <div>
                          <p class="small text-muted mb-1">Expenses Count</p>
                          <p class="h1 mb-0"><?= number_format($totalCount) ?></p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-6 mb-4">
                <div class="card shadow h-100">
                  <div class="card-body d-flex flex-column">
                    <h5 class="card-title">Monthly Expenses Overview (last 6 months)</h5>
                    <div class="row flex-grow-1 align-items-center">
                      <div class="col-md-8">
                        <canvas id="monthlyExpensesChart" height="200"></canvas>
                      </div>
                      <div class="col-md-4">
                        <div class="text-center">
                          <span class="badge badge-pill badge-danger "
                            style="background-color: #FB1010; font-size: 1rem;">
                            <?= e($monthlyPercentage) ?>%
                          </span>
                          <div class="mb-3">
                            <p class="small text-muted mb-0">This Month</p>
                            <p class="h4 mb-0">₦<?= number_format($monthlyExpenses, 2) ?></p>
                          </div>
                          <div>
                            <p class="small text-muted mb-0">Transactions</p>
                            <p class="h4 mb-0"><?= number_format($monthlyCount) ?></p>
                          </div>
                        </div>
                      </div>
                    </div>

                  </div>
                </div>
              </div>
            </div>

            <!-- Table -->
            <div class="row">
              <div class="col-md-12 my-4">
                <div class="card shadow">
                  <div class="card-body">
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Description</th>
                          <th>Amount</th>
                          <th>Session</th>
                          <th>Term</th>
                          <th>Date</th>
                          <th>Additional Note</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($expenses as $index => $expense): ?>
                          <tr>
                            <td><?= (int) $index + 1 ?></td>
                            <td>
                              <p class="mb-0"><strong><?= e($expense['description'] ?? '') ?></strong></p>
                            </td>
                            <td class="text-muted">₦<?= number_format((float) ($expense['amount'] ?? 0), 2) ?></td>
                            <td class="text-muted"><?= e($expense['session'] ?? '') ?></td>
                            <td class="text-muted">
                              <?php
                              $t = (int) ($expense['term'] ?? 0);
                              echo e($termNames[$t] ?? '');
                              ?>
                            </td>
                            <td class="text-muted"><?= e($expense['date'] ?? '') ?></td>
                            <td class="text-muted"><?= e($expense['note'] ?? '') ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <!-- New Expense Modal -->
            <div class="modal fade" id="newModal" tabindex="-1" role="dialog" aria-labelledby="newModalLabel"
              aria-hidden="true">
              <div class="modal-dialog" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="newModalLabel">Add New Expense</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>

                  <div class="modal-body">
                    <form id="newForm" class="need-validation">
                      <div class="form-group">
                        <label class="col-form-label">Description:*</label>
                        <input type="text" class="form-control" name="description" required>
                      </div>

                      <div class="form-row">
                        <div class="form-group col-6">
                          <label class="col-form-label">Amount:*</label>
                          <input type="number" class="form-control" name="amount" step="0.01" min="0" required>
                        </div>
                        <div class="form-group col-6">
                          <label class="col-form-label">Date:*</label>
                          <input type="date" class="form-control" name="date" required>
                        </div>
                      </div>

                      <div class="form-row">
                        <div class="form-group col-6">
                          <label class="col-form-label">Session:*</label>
                          <select name="session" class="form-control" required>
                            <option value="">Select session</option>
                            <?php foreach ($sessions as $s): ?>
                              <option value="<?= e($s) ?>" <?= ($s === ($curr_session ?? '')) ? 'selected' : '' ?>>
                                <?= e($s) ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="form-group col-6">
                          <label class="col-form-label">Term:*</label>
                          <select class="form-control" name="term" required>
                            <option value="">Select</option>
                            <option value="1" <?= ((int) ($term ?? 0) === 1) ? 'selected' : '' ?>>First Term</option>
                            <option value="2" <?= ((int) ($term ?? 0) === 2) ? 'selected' : '' ?>>Second Term</option>
                            <option value="3" <?= ((int) ($term ?? 0) === 3) ? 'selected' : '' ?>>Third Term</option>
                          </select>

                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-form-label">Additional Note:</label>
                        <textarea name="note" class="form-control"></textarea>
                      </div>
                    </form>
                  </div>

                  <div class="modal-footer">
                    <button type="button" class="btn mb-2 btn-primary w-100" id="saveBtn">Add Expense</button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Filter Modal -->
            <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterModalLabel"
              aria-hidden="true">
              <div class="modal-dialog" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="filterModalLabel">Filter Expenses</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>

                  <div class="modal-body">
                    <form id="filterForm" method="GET" action="">
                      <div class="form-group">
                        <label class="col-form-label">Session</label>
                        <select name="session" class="form-control">
                          <option value="">All Sessions</option>

                          <?php if (!empty($sessions)): ?>
                            <?php foreach ($sessions as $s): ?>
                              <option value="<?= e($s) ?>" <?= ($s === $sessionF) ? 'selected' : '' ?>>
                                <?= e($s) ?>
                              </option>
                            <?php endforeach; ?>
                          <?php else: ?>
                            <option value="">No sessions found</option>
                          <?php endif; ?>

                        </select>
                      </div>

                      <div class="form-group">
                        <label for="term">Term</label>
                        <select class="form-control" id="term" name="term">
                          <option value="">All</option>
                          <option value="1" <?= $termF === 1 ? 'selected' : '' ?>>First Term</option>
                          <option value="2" <?= $termF === 2 ? 'selected' : '' ?>>Second Term</option>
                          <option value="3" <?= $termF === 3 ? 'selected' : '' ?>>Third Term</option>
                        </select>
                      </div>

                      <hr>

                      <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                          value="<?= e($validStart ? $start_date : '') ?>">
                      </div>
                      <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                          value="<?= e($validEnd ? $end_date : '') ?>">
                      </div>

                      <div class="text-muted small">
                        Tip: You can filter by session/term only, date range only, or combine both.
                      </div>
                    </form>
                  </div>

                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="applyFilter">Apply Filter</button>
                  </div>
                </div>
              </div>
            </div>

            <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog"
              aria-labelledby="defaultModalLabel" aria-hidden="true">
              <div class="modal-dialog modal-sm" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button"
                      class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">
                    <div class="list-group list-group-flush my-n3">
                      <div class="list-group-item bg-transparent">
                        <div class="row align-items-center">
                          <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                            <div class="my-0 text-muted small">No notifications available</div>
                          </div>
                        </div>
                      </div>
                    </div> <!-- / .list-group -->
                  </div>
                  <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block"
                      data-dismiss="modal" disabled>Clear All</button> </div>
                </div>
              </div>
            </div>

            <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog"
              aria-labelledby="defaultModalLabel" aria-hidden="true">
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
                        <!-- <a href="#" style="text-decoration: none;"> -->
                        <div class="squircle bg-success justify-content-center">
                          <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                        </div>
                        <p class="text-success">Dashboard</p>
                        <!-- </a> -->
                      </div>
                      <div class="col-6 text-center con-item">
                        <a href="../academics/" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                          </div>
                          <p class="text-secondary control-panel-text">Academics</p>
                        </a>
                      </div>
                    </div>
                    <div class="row align-items-center">
                      <div class="col-6 text-center con-item">
                        <a href="../lms" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                          </div>
                          <p class="text-secondary control-panel-text">E-Learning</p>
                        </a>
                      </div>
                      <div class="col-6 text-center con-item">
                        <a href="../messages" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                          </div>
                          <p class="text-secondary control-panel-text">Messages</p>
                        </a>
                      </div>
                    </div>
                    <div class="row align-items-center">
                      <div class="col-6 text-center con-item">
                        <a href="../shop" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                          </div>
                          <p class="text-secondary control-panel-text">Shop</p>
                        </a>
                      </div>
                      <div class="col-6 text-center con-item">
                        <a href="../hr/" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center text-white">
                            <i class="fe fe-users fe-32 align-self-center"></i>
                          </div>
                          <p class="text-secondary control-panel-text">HR</p>
                        </a>
                      </div>
                    </div>
                    <div class="row align-items-center">
                      <div class="col-6 text-center con-item">
                        <a href="../assessments" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                          </div>
                          <p class="text-secondary control-panel-text">Assessments</p>
                        </a>
                      </div>
                      <div class="col-6 text-center">
                        <a href="#" style="text-decoration: none;">
                          <div class="squircle bg-secondary justify-content-center">
                            <i class="fe fe-settings fe-32 align-self-center text-muted"></i>
                          </div>
                          <p class="text-muted">Settings</p>
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div><!-- col-12 -->
        </div><!-- row -->
      </div><!-- container-fluid -->
    </main>
  </div><!-- wrapper -->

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
  <script src="../js/apps.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <script>
    $(function () {
      $('#dataTable-1').DataTable({
        autoWidth: true,
        lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]],
        language: {
          emptyTable: "None added yet!"
        }
      });
    });
  </script>

  <script>

    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');
      var icon = document.createElement('i');
      icon.className = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      popup.appendChild(icon);
      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);
      document.body.appendChild(popup);
      setTimeout(function () { popup.remove(); }, 5000);
    }

    // Apply filter (no forced date selection)
    $('#applyFilter').on('click', function () {
      $('#filterForm').submit();
    });

    // Add expense
    $('#saveBtn').on('click', function () {
      var form = $('#newForm');
      $.ajax({
        url: 'add-expense.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function (response) {
          if (response.success) {
            displayPopup(response.message, true);
            $('#newModal').modal('hide');
            setTimeout(function () { location.reload(); }, 900);
          } else {
            displayPopup(response.message || 'Failed.', false);
          }
        },
        error: function (xhr) {
          if (xhr.responseJSON && xhr.responseJSON.message) {
            displayPopup(xhr.responseJSON.message, false);
          } else {
            displayPopup('Server error. Please try again.', false);
          }
        }

      });
    });

    $('#filterModal').on('hidden.bs.modal', function () {
      $('.filter-btn').trigger('focus');
    });


    // Chart (obeys filters, data already computed server-side)
    document.addEventListener('DOMContentLoaded', function () {
      const ctx = document.getElementById('monthlyExpensesChart').getContext('2d');

      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: <?= json_encode($chartLabels, $J) ?>,
          datasets: [{
            label: 'Monthly Expenses',
            data: <?= json_encode($chartData, $J) ?>,
            backgroundColor: 'rgba(251, 16, 16, 0.7)',
            borderColor: 'rgba(251, 16, 16, 1)',
            borderWidth: 1
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                callback: function (value) {
                  return '₦' + Number(value).toLocaleString();
                }
              }
            }
          },
          plugins: {
            tooltip: {
              callbacks: {
                label: function (context) {
                  return '₦' + Number(context.raw).toLocaleString();
                }
              }
            },
            legend: { display: false }
          }
        }
      });
    });
  </script>
</body>

</html>