<?php
// HR > Leave > Balances: for each staff member and leave type, the yearly
// entitlement (the category's days), days approved, days waiting for a
// decision, and days left. Counted per calendar year by the leave's first day.
declare(strict_types=1);

$pageTitle  = 'Leave Balances';
$activePage = 'leave-balances';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';

hr_ensure($pdo);
$h = 'dash_h';
$year = (int) ($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}
$rows = hr_leave_balances($pdo, $year);

if (($_GET['download'] ?? '') === '1') {
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported leave balances', 'hr/leave-balances.php', "year=$year");
    sheet_download("leave-balances-$year", ['Staff', 'Leave type', 'Days a year', 'Approved', 'Waiting', 'Left'],
        array_map(fn($r) => [$r['name'], $r['category'], $r['entitled'], $r['approved'], $r['pending'], $r['remaining']], $rows));
}

$cats = [];
$staff = [];
foreach ($rows as $r) {
    $cats[$r['category_id']] = ['name' => $r['category'], 'days' => $r['entitled']];
    $staff[$r['staff_id']]['name'] = $r['name'];
    $staff[$r['staff_id']]['c'][$r['category_id']] = $r;
}

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Leave balances ' . $year, 'Days left of each leave type this year (weekdays only)',
            '<a class="btn btn-outline-secondary mr-1" href="?year=' . ($year - 1) . '" aria-label="Previous year"><span class="fe fe-chevron-left"></span></a>'
            . '<a class="btn btn-outline-secondary mr-2" href="?year=' . ($year + 1) . '" aria-label="Next year"><span class="fe fe-chevron-right"></span></a>'
            . '<a class="btn btn-outline-primary" href="?year=' . $year . '&download=1"><span class="fe fe-download mr-1"></span>Download</a>') ?>

        <div class="card shadow-sm mb-4">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead><tr><th>Staff</th>
                <?php foreach ($cats as $c): ?><th class="text-center"><?= $h($c['name']) ?><div class="small text-muted font-weight-normal"><?= (int) $c['days'] ?> a year</div></th><?php endforeach; ?>
              </tr></thead>
              <tbody>
                <?php foreach ($staff as $sid => $s): ?>
                  <tr>
                    <td><a href="leave-application.php?status=all&staff=<?= (int) $sid ?>"><?= $h($s['name']) ?></a></td>
                    <?php foreach ($cats as $cid => $c): $r = $s['c'][$cid];
                        $used = $r['approved'] + $r['pending'];
                        $tone = $r['remaining'] < 0 ? 'text-danger font-weight-bold' : ($used ? '' : 'text-muted'); ?>
                      <td class="text-center <?= $tone ?>" title="<?= (int) $r['approved'] ?> approved, <?= (int) $r['pending'] ?> waiting">
                        <?= (int) $r['remaining'] ?>
                        <?php if ($used): ?><div class="small text-muted"><?= (int) $r['approved'] ?> taken<?= $r['pending'] ? ' · ' . (int) $r['pending'] . ' waiting' : '' ?></div><?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$staff): ?><tr><td class="text-center text-muted py-4">No active staff or leave types.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer small text-muted">Each number is days left. A leave type's yearly days are set on <a href="leave-category.php">Leave Categories</a>. Negative means HR allowed leave beyond the entitlement.</div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
