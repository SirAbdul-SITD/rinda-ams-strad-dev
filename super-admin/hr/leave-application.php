<?php
// HR > Leave: every leave request in one place. pending-leave.php and
// approved-leave.php include this file with a different starting filter.
//   - file a request for a staff member (optionally approve it at once)
//   - approve / reject pending requests with a note; the staff member is emailed
//   - cancel approved leave that has not finished
// Requests have a first and last day; only Monday-Friday count, and each
// category's days are a yearly entitlement (see Leave Balances).
declare(strict_types=1);

$leaveView = $leaveView ?? 'all';
$pageTitle  = ['pending' => 'Pending Requests', 'current' => 'Approved Leave'][$leaveView] ?? 'Leave Applications';
$activePage = 'leave';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../includes/dash.php';

hr_ensure($pdo);
$h = 'dash_h';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$self = basename($_SERVER['SCRIPT_NAME']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'add') {
                $sid = (int) ($_POST['staff_id'] ?? 0);
                $cat = (int) ($_POST['category_id'] ?? 0);
                $start = (string) ($_POST['start_date'] ?? '');
                $end = (string) ($_POST['end_date'] ?? '') ?: $start;
                $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 2500);
                $chk = hr_leave_check($pdo, $sid, $cat, $start, $end);
                $exists = $pdo->prepare('SELECT email, first_name FROM staffs WHERE id = ?');
                $exists->execute([$sid]);
                $staff = $exists->fetch(PDO::FETCH_ASSOC);
                if (!$staff) {
                    $chk['errors'][] = 'Choose the staff member.';
                }
                if ($note === '') {
                    $chk['errors'][] = 'Add a short reason.';
                }
                if ($chk['over'] && empty($_POST['allow_over'])) {
                    $chk['errors'][] = "That is {$chk['days']} working days but only " . max(0, (int) $chk['remaining'])
                        . " {$chk['category']} days are left this year. Tick \"Allow beyond entitlement\" to file it anyway.";
                }
                if ($chk['errors']) {
                    $flash = ['type' => 'danger', 'message' => implode(' ', $chk['errors'])];
                } else {
                    $approve = !empty($_POST['approve_now']);
                    hr_leave_save($pdo, $sid, $cat, $start, $end, $chk['days'], $note, $approve ? (int) $user_id : null);
                    $span = hr_leave_span($start, $end, $chk['days']);
                    hr_notify_staff($pdo, $sid, $approve ? 'Leave approved' : 'Leave request recorded for you',
                        'The school has recorded ' . ($approve ? 'approved ' : '') . "{$chk['category']} for you ($span)." . ($approve ? '' : ' It is waiting for a decision.'),
                        'leave_answer', 'Leave recorded', 'The school recorded leave for you.');
                    unset($_SESSION['attention_cache']);
                    if ($approve) {
                        hr_mail($SCH, [(string) $staff['email']], 'Leave approved',
                            'Dear ' . $staff['first_name'] . ",\n\nThe school has recorded approved {$chk['category']} for you ($span).\n\n" . $SCH['name']);
                    }
                    $flash = ['type' => 'success', 'message' => "{$chk['category']} recorded ($span)" . ($approve ? ' and approved.' : '. It is waiting for a decision.')];
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Leave filed', 'hr/' . $self, "staff=$sid $start to $end" . ($approve ? ' approved' : ''));
                }
            } elseif (in_array($action, ['approved', 'rejected', 'cancelled'], true)) {
                [$ok, $msg, $emailed] = hr_leave_decide($pdo, (int) ($_POST['id'] ?? 0), $action, (int) $user_id, (string) ($_POST['note'] ?? ''), $SCH) + [2 => false];
                $flash = ['type' => $ok ? 'success' : 'danger', 'message' => $msg . ($ok ? ($emailed ? ' They have been emailed.' : ' No email could be sent; the answer is in their inbox.') : '')];
                if ($ok) {
                    unset($_SESSION['attention_cache']); // the bell counts what is waiting
                    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Leave ' . $action, 'hr/' . $self, 'leave=' . (int) $_POST['id']);
                }
            }
        } catch (Throwable $e) {
            error_log('leave: ' . $e->getMessage());
            $flash = ['type' => 'danger', 'message' => 'Could not save. Please try again.'];
        }
    }
    $_SESSION['leave_flash'] = $flash;
    header('Location: ' . $self . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
    exit;
}
$flash = $_SESSION['leave_flash'] ?? null;
unset($_SESSION['leave_flash']);

// ---------------------------------------------------------------- Data
$status = (string) ($_GET['status'] ?? ($leaveView === 'all' ? 'all' : $leaveView));
if (!in_array($status, ['all', 'pending', 'approved', 'rejected', 'cancelled', 'current'], true)) {
    $status = 'all';
}
$staffFilter = (int) ($_GET['staff'] ?? 0);
$rows = dash_rows($pdo,
    "SELECT la.*, LOWER(la.status) AS st, lc.category, lc.days AS cat_days, s.first_name, s.last_name,
            CONCAT(d.first_name, ' ', d.last_name) AS decided_name
       FROM leave_applications la
       JOIN staffs s ON s.id = la.staff_id
       LEFT JOIN leave_categories lc ON lc.id = la.category_id
       LEFT JOIN super_admin d ON d.id = la.decided_by
      WHERE (? = 0 OR la.staff_id = ?)
      ORDER BY (LOWER(la.status) = 'pending') DESC, la.start_date DESC, la.id DESC", [$staffFilter, $staffFilter]);
$today = date('Y-m-d');
$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'current' => 0];
foreach ($rows as &$r) {
    $valid = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r['start_date']);
    $r['end'] = $valid ? hr_leave_end($r['start_date'], $r['end_date'] ?: null, $r['days'] !== null ? (int) $r['days'] : null, $r['cat_days'] !== null ? (int) $r['cat_days'] : null) : null;
    $r['n'] = $valid ? hr_leave_row_days($r) : 0;
    $r['current'] = $r['st'] === 'approved' && $r['end'] && $r['end'] >= $today;
    $counts['all']++;
    $counts[$r['st']] = ($counts[$r['st']] ?? 0) + 1;
    if ($r['current']) {
        $counts['current']++;
    }
}
unset($r);
$list = array_values(array_filter($rows, fn($r) => $status === 'all' || ($status === 'current' ? $r['current'] : $r['st'] === $status)));
$staff = dash_rows($pdo, "SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name");
$cats = dash_rows($pdo, 'SELECT id, category, days FROM leave_categories WHERE status = 1 ORDER BY category');
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'];

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header($pageTitle, 'Requests, decisions and who is away', '<a class="btn btn-outline-primary mr-2" href="leave-balances.php"><span class="fe fe-pie-chart mr-1"></span>Balances</a><button class="btn btn-primary" data-toggle="modal" data-target="#addLeave"><span class="fe fe-plus mr-1"></span>Record leave</button>') ?>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>

        <div class="card shadow-sm mb-4">
          <div class="card-header d-flex flex-wrap align-items-center">
            <ul class="nav nav-pills small mr-auto">
              <?php foreach (['pending' => 'Waiting', 'current' => 'On leave / upcoming', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $label): ?>
                <li class="nav-item"><a class="nav-link py-1 <?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?><?= $staffFilter ? '&staff=' . $staffFilter : '' ?>"><?= $label ?> <span class="badge badge-light"><?= (int) ($counts[$k] ?? 0) ?></span></a></li>
              <?php endforeach; ?>
            </ul>
            <form class="form-inline mt-2 mt-md-0"><input type="hidden" name="status" value="<?= $h($status) ?>">
              <select name="staff" class="custom-select custom-select-sm" onchange="this.form.submit()" aria-label="Staff">
                <option value="0">All staff</option>
                <?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $staffFilter === (int) $s['id'] ? 'selected' : '' ?>><?= $h($s['name']) ?></option><?php endforeach; ?>
              </select></form>
          </div>
          <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
              <thead><tr><th>Staff</th><th>Type</th><th>Dates</th><th class="text-right">Days</th><th>Reason</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($list as $r): $id = (int) $r['id']; ?>
                  <tr>
                    <td><?= $h($r['first_name'] . ' ' . $r['last_name']) ?></td>
                    <td><?= $h($r['category'] ?? '—') ?></td>
                    <td class="text-nowrap"><?php if ($r['end']): ?><?= $h(date('j M', strtotime($r['start_date']))) ?> – <?= $h(date('j M Y', strtotime($r['end']))) ?><?php if (!$r['end_date']): ?> <span class="fe fe-info text-muted" title="No end date was given; using the category's days"></span><?php endif; ?><?php else: ?><span class="text-muted"><?= $h($r['start_date']) ?></span><?php endif; ?>
                      <?php if ($r['current'] && $r['start_date'] <= $today): ?><span class="badge badge-info">away now</span><?php endif; ?></td>
                    <td class="text-right"><?= (int) $r['n'] ?></td>
                    <td style="max-width:280px"><div class="text-truncate" title="<?= $h($r['explanatory_note']) ?>"><?= $h($r['explanatory_note']) ?></div>
                      <?php if ($r['decided_name'] || $r['decision_note']): ?><div class="small text-muted"><?= $h(ucfirst($r['st'])) ?><?= $r['decided_name'] ? ' by ' . $h($r['decided_name']) : '' ?><?= $r['decided_at'] ? ' on ' . $h(date('j M', strtotime($r['decided_at']))) : '' ?><?= $r['decision_note'] ? ': ' . $h($r['decision_note']) : '' ?></div><?php endif; ?></td>
                    <td><span class="badge badge-<?= $badge[$r['st']] ?? 'light' ?>"><?= $h(ucfirst($r['st'])) ?></span></td>
                    <td class="text-right text-nowrap">
                      <?php if ($r['st'] === 'pending'): ?>
                        <button class="btn btn-sm btn-success js-decide" data-id="<?= $id ?>" data-act="approved" data-who="<?= $h($r['first_name'] . ' ' . $r['last_name']) ?>">Approve</button>
                        <button class="btn btn-sm btn-outline-danger js-decide" data-id="<?= $id ?>" data-act="rejected" data-who="<?= $h($r['first_name'] . ' ' . $r['last_name']) ?>">Reject</button>
                      <?php elseif ($r['current']): ?>
                        <button class="btn btn-sm btn-outline-secondary js-decide" data-id="<?= $id ?>" data-act="cancelled" data-who="<?= $h($r['first_name'] . ' ' . $r['last_name']) ?>">Cancel</button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted py-4">No leave requests here.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<div class="modal fade" id="addLeave" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><form method="post" class="modal-content">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="add">
  <div class="modal-header"><h5 class="modal-title">Record leave for a staff member</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
  <div class="modal-body">
    <div class="form-group"><label for="aStaff">Staff member</label><select class="custom-select" id="aStaff" name="staff_id" required><option value="">Choose…</option><?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>"><?= $h($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="aCat">Leave type</label><select class="custom-select" id="aCat" name="category_id" required><option value="">Choose…</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"><?= $h($c['category']) ?> (<?= (int) $c['days'] ?> days a year)</option><?php endforeach; ?></select></div>
    <div class="form-row">
      <div class="form-group col-6"><label for="aStart">First day</label><input type="date" class="form-control" id="aStart" name="start_date" required></div>
      <div class="form-group col-6"><label for="aEnd">Last day</label><input type="date" class="form-control" id="aEnd" name="end_date" required></div>
    </div>
    <p class="small text-muted" id="aDays"></p>
    <div class="form-group"><label for="aNote">Reason</label><textarea class="form-control" id="aNote" name="note" rows="2" maxlength="2500" required></textarea></div>
    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="aApprove" name="approve_now" value="1" checked><label class="custom-control-label" for="aApprove">Approve now</label></div>
    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="aOver" name="allow_over" value="1"><label class="custom-control-label" for="aOver">Allow beyond the yearly entitlement</label></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="decideModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog" role="document"><form method="post" class="modal-content">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" id="dAct"><input type="hidden" name="id" id="dId">
  <div class="modal-header"><h5 class="modal-title" id="dTitle"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
  <div class="modal-body">
    <div class="form-group mb-0"><label for="dNote">Note to the staff member <span class="text-muted" id="dOpt">(optional)</span></label><textarea class="form-control" id="dNote" name="note" rows="3" maxlength="500"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Back</button><button class="btn btn-primary" id="dBtn"></button></div>
</form></div></div>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  function days() {
    var s = $('#aStart').val(), e = $('#aEnd').val() || s;
    if (!s || e < s) { $('#aDays').text(''); return; }
    var d = new Date(s + 'T00:00:00'), end = new Date(e + 'T00:00:00'), n = 0;
    while (d <= end) { if (d.getDay() % 6) n++; d.setDate(d.getDate() + 1); }
    $('#aDays').text(n + ' working day' + (n === 1 ? '' : 's') + ' (weekends not counted)');
  }
  $('#aStart').on('change', function () { if (!$('#aEnd').val() || $('#aEnd').val() < this.value) $('#aEnd').val(this.value); $('#aEnd').attr('min', this.value); days(); });
  $('#aEnd').on('change', days);
  $('.js-decide').on('click', function () {
    var b = $(this).data(), words = {approved: 'Approve', rejected: 'Reject', cancelled: 'Cancel leave'};
    $('#dId').val(b.id); $('#dAct').val(b.act); $('#dNote').val('').prop('required', b.act === 'rejected');
    $('#dOpt').text(b.act === 'rejected' ? '(required: say why)' : '(optional)');
    $('#dTitle').text(words[b.act] + ': ' + b.who);
    $('#dBtn').text(words[b.act]).attr('class', 'btn ' + (b.act === 'approved' ? 'btn-success' : 'btn-danger'));
    $('#decideModal').modal('show');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
