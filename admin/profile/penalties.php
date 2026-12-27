<?php
// Admin portal > Profile: the signed-in admin's own penalties (as staffs/profile/penalties.php).
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr-self.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$penalties = hr_self_penalties($pdo, (int) $user_id);

$pageTitle = 'My Penalties';
$sidebarFile = __DIR__ . '/sidebar.php';
require __DIR__ . '/../includes/page-top.php';
?>
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <h2 class="h4 mb-3 page-title">My Penalties</h2>
            <div class="card shadow-sm mb-4">
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead><tr><th>Date</th><th>Type</th><th>Description</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($penalties as $p): ?>
                      <tr>
                        <td class="text-nowrap"><?= $h(date('j M Y', strtotime((string) $p['date']))) ?></td>
                        <td><?= $h($p['type']) ?></td>
                        <td><?= $h($p['description']) ?></td>
                        <td class="text-right text-nowrap">&#8358;<?= number_format((float) $p['amount'], 2) ?><?php if (!empty($p['payroll_month'])): ?><div class="small text-muted">From <?= $h($p['payroll_month']) ?> pay</div><?php endif; ?></td>
                        <td><span class="badge badge-<?= ['resolved' => 'success', 'not charged' => 'secondary'][$p['status']] ?? 'warning' ?>"><?= $h(ucfirst((string) $p['status'])) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$penalties): ?><tr><td colspan="5" class="text-center text-muted py-4">You have no penalties.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
<?php require __DIR__ . '/../includes/page-bottom.php';
