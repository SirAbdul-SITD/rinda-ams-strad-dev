<?php
// Staff portal: the signed-in staff member's own payslips and loan balances.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr-self.php';
hr_ensure($pdo);
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$money = fn($v) => '₦' . number_format((float) $v, 2);
$me = (int) $user_id;
$slips = hr_self_payslips($pdo, $me);
$loans = hr_self_loans($pdo, $me);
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
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card { border-radius: 8px; }
    .active-menu { background: #e9ecef; font-weight: bold; }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Topnav -->
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <h2 class="page-title mb-3">My Payslips</h2>
            <div class="row mb-4">
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Last net pay</div><div class="h4 mb-0"><?= $slips ? $h($money($slips[0]['net_salary'])) : '—' ?></div><div class="small text-muted"><?= $slips ? $h(date('F Y', strtotime($slips[0]['ym'] . '-01'))) : 'No payslips yet' ?></div></div></div>
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Net pay in <?= $h($year) ?></div><div class="h4 mb-0"><?= $h($money($ytd)) ?></div><div class="small text-muted">received so far this year</div></div></div>
              <div class="col-md-4 mb-3"><div class="card shadow-sm p-3"><div class="small text-muted">Loans owed</div><div class="h4 mb-0"><?= $h($money(array_sum(array_column($loans, 'balance')))) ?></div><div class="small text-muted"><?= count($loans) ?> active</div></div></div>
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
                          <td><?= $l['kind'] === 'advance' ? 'Salary advance' : 'Loan' ?><?php if ($l['waiting_text'] !== ''): ?><div class="small text-muted"><?= $h($l['waiting_text']) ?></div><?php endif; ?></td>
                          <td class="text-right"><?= $h($money($l['amount'])) ?></td>
                          <td class="text-right"><?= $h($money($l['monthly'])) ?></td>
                          <td class="text-right"><?= $h($money($l['repaid'])) ?></td>
                          <td class="text-right"><strong><?= $h($money($l['balance'])) ?></strong></td>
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
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/apps.js"></script>
</body>
</html>
