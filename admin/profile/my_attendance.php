<?php
// Admin portal > Profile: the signed-in admin's own attendance (as staffs/profile/my_attendance.php).
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr-self.php';
hr_ensure($pdo);

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$att = hr_self_attendance($pdo, (int) $user_id);
$t = fn($v) => $v ? date('g:i a', strtotime((string) $v)) : '-';
$badge = ['present' => 'success', 'late' => 'warning', 'half-day' => 'warning', 'absent' => 'danger'];

$pageTitle = 'My Attendance';
$sidebarFile = __DIR__ . '/sidebar.php';
require __DIR__ . '/../includes/page-top.php';
?>
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <h2 class="h4 mb-3 page-title">My Attendance</h2>
            <div class="row mb-2">
              <?php foreach ([
                ['Attended', $att['attended'], $att['late'] ? $att['late'] . ' late' : 'days'],
                ['Absent', $att['absent'], 'without approved leave'],
                ['On approved leave', $att['leave'], 'days'],
                ['Attendance', $att['percentage'] . '%', 'of the days marked'],
              ] as [$label, $value, $small]): ?>
                <div class="col-6 col-md-3 mb-3"><div class="card shadow-sm p-3 h-100"><div class="small text-muted"><?= $h($label) ?></div><div class="h4 mb-0"><?= $h($value) ?></div><div class="small text-muted"><?= $h($small) ?></div></div></div>
              <?php endforeach; ?>
            </div>
            <div class="card shadow-sm mb-4">
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead><tr><th>Date</th><th>Status</th><th>Check in</th><th>Check out</th><th>Hours</th><th>Note</th></tr></thead>
                  <tbody>
                    <?php foreach ($att['days'] as $r): ?>
                      <tr>
                        <td class="text-nowrap"><?= $h(date('D j M Y', strtotime($r['date']))) ?></td>
                        <td><span class="badge badge-<?= $r['leave'] ? 'info' : ($badge[$r['status']] ?? 'secondary') ?>"><?= $h($r['leave'] ? 'On leave' : ucfirst($r['status'])) ?></span></td>
                        <td class="text-nowrap"><?= $h($t($r['check_in'])) ?></td>
                        <td class="text-nowrap"><?= $h($t($r['check_out'])) ?></td>
                        <td><?= $h($r['working_hours'] ?? '-') ?></td>
                        <td class="small text-muted"><?= $h($r['notes']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$att['days']): ?><tr><td colspan="6" class="text-center text-muted py-4">No attendance has been recorded for you yet.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
<?php require __DIR__ . '/../includes/page-bottom.php';
