<?php
// Admin portal > Profile: the signed-in admin asks for leave and follows the requests
// (as staffs/profile/request_leave.php). HR decides them on the same list as teachers' requests.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr-self.php';
hr_ensure($pdo);

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$balances = hr_leave_balances($pdo, (int) date('Y'), (int) $user_id);
$st = $pdo->prepare('SELECT la.*, LOWER(la.status) AS status, lc.category, lc.days AS cat_days
    FROM leave_applications la LEFT JOIN leave_categories lc ON lc.id = la.category_id
    WHERE la.staff_id = ? ORDER BY la.id DESC');
$st->execute([(int) $user_id]);
$requests = $st->fetchAll(PDO::FETCH_ASSOC);
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];

$pageTitle = 'Request Leave';
require __DIR__ . '/../includes/page-top.php';
?>
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead"><h1 class="page-title">Request Leave</h1></div>
            <div id="leaveMessage" role="status"></div>
            <div class="card shadow-sm mb-4">
              <div class="card-header"><strong class="card-title mb-0">New request</strong></div>
              <div class="card-body">
                <form id="requestLeaveForm" method="post" action="submit_leave.php">
                  <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label for="category_id">Leave type</label>
                      <select class="form-control" id="category_id" name="category_id" required>
                        <option value="">Choose</option>
                        <?php foreach ($balances as $b): ?>
                          <option value="<?= (int) $b['category_id'] ?>"><?= $h($b['category']) ?> (<?= max(0, (int) $b['remaining']) ?> of <?= (int) $b['entitled'] ?> days left)</option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group col-md-3">
                      <label for="start_date">First day</label>
                      <input type="date" class="form-control" id="start_date" name="start_date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group col-md-3">
                      <label for="end_date">Last day</label>
                      <input type="date" class="form-control" id="end_date" name="end_date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="explanatory_note">Reason</label>
                    <textarea class="form-control" id="explanatory_note" name="explanatory_note" rows="3" maxlength="2500" required></textarea>
                  </div>
                  <button type="submit" class="btn btn-primary">Send request</button>
                  <span class="small text-muted ml-2">Only Monday to Friday are counted.</span>
                </form>
              </div>
            </div>
            <div class="card shadow-sm mb-4">
              <div class="card-header"><strong class="card-title mb-0">My requests</strong></div>
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead><tr><th>Type</th><th>Dates</th><th class="text-right">Days</th><th>Reason</th><th>Status</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($requests as $r): $end = hr_self_leave_end($r); ?>
                      <tr>
                        <td><?= $h($r['category'] ?? 'Leave') ?></td>
                        <td class="text-nowrap"><?= $end ? $h(date('j M', strtotime($r['start_date'])) . ' - ' . date('j M Y', strtotime($end))) : $h($r['start_date']) ?></td>
                        <td class="text-right"><?= $end ? hr_leave_row_days($r) : '' ?></td>
                        <td><?= $h($r['explanatory_note']) ?><?php if (!empty($r['decision_note'])): ?><div class="small text-muted">School's note: <?= $h($r['decision_note']) ?></div><?php endif; ?></td>
                        <td><span class="badge badge-<?= $badge[$r['status']] ?? 'secondary' ?>"><?= $h(ucfirst((string) $r['status'])) ?></span></td>
                        <td class="text-right"><?php if ($r['status'] === 'pending'): ?><button type="button" class="btn btn-sm btn-outline-danger cancel-leave" data-id="<?= (int) $r['id'] ?>">Withdraw</button><?php endif; ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$requests): ?><tr><td colspan="6" class="text-center text-muted py-4">You have not asked for leave yet.</td></tr><?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  function say(ok, text) {
    $('#leaveMessage').empty().append($('<div class="alert">').addClass(ok ? 'alert-success' : 'alert-danger').text(text));
    $('#leaveMessage')[0].scrollIntoView({ block: 'center' });
  }
  function send(url, data) {
    $.ajax({ url: url, type: 'POST', data: data, dataType: 'json' }).done(function (r) {
      say(r.success, r.message);
      if (r.success) { setTimeout(function () { location.reload(); }, 1500); }
    }).fail(function (x) {
      say(false, (x.responseJSON && x.responseJSON.message) || 'Could not send. Please try again.');
    });
  }
  $('#start_date').on('change', function () {
    if (!$('#end_date').val() || $('#end_date').val() < this.value) { $('#end_date').val(this.value); }
    $('#end_date').attr('min', this.value);
  });
  $('#requestLeaveForm').on('submit', function (e) { e.preventDefault(); send(this.action, $(this).serialize()); });
  $('.cancel-leave').on('click', function () {
    if (confirm('Withdraw this leave request? The school no longer decides on it.')) {
      send('cancel_leave.php', { id: $(this).data('id'), csrf_token: $('#requestLeaveForm [name=csrf_token]').val() });
    }
  });
});
</script>
JS;
require __DIR__ . '/../includes/page-bottom.php';
