<?php
/*
 * One page for every per-term school service: Breakfast, Lunch, Shuttle, IEP and Shadow.
 * The calling page sets $membership (see lunch-membership.php) and includes this file.
 *
 * Staff can enrol a student, mark the enrolment as paid in full (the parents are emailed) and remove an enrolment
 * that has no payment recorded. Part payments, the history and "Set to Unpaid" are on service-payment.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/membership-enroll.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/service-plans.php';
require_once __DIR__ . '/../../includes/service-pay.php';
require_once __DIR__ . '/../../includes/service-fit.php';

if (!isset($membership) || !is_array($membership)) {
    // Opened directly: this file is included by the per-service pages.
    header('Location: index.php');
    exit;
}
$cfg = $membership;
$pageTitle  = $cfg['title'];
$activePage = $cfg['active'];
$table      = $cfg['table'];
$planCol    = $cfg['plan_col'];
$feeCol     = $cfg['fee_col'];

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

/** Plan label shown in lists, e.g. "Term" or "Wuse - Maitama (Both-ways, Weekdays)". */
$planLabel = $cfg['plan_label'];
$kind = str_replace('_members', '', $table); // breakfast, lunch, shuttle, iep or shadow

$again = $_SESSION['membership_again'] ?? null; // the Add member form as it was sent, when the plan does not fit the class
unset($_SESSION['membership_again']);
$flash = $_SESSION['membership_flash'] ?? null;
unset($_SESSION['membership_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? 'enroll';
    if (!is_string($posted) || !hash_equals($_SESSION['csrf_token'], $posted)) {
        $result = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($action === 'enroll') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        $extra = [];
        if (!empty($cfg['plan_duration'])) {
            $d = $pdo->prepare("SELECT duration FROM `{$cfg['plan_table']}` WHERE id = ?");
            $d->execute([$planId]);
            $extra['duration'] = $d->fetchColumn() ?: null;
        }
        $sent = is_scalar($_POST['student_id'] ?? null) ? (int) $_POST['student_id'] : 0;
        // The office may choose any plan, but is asked when it is not one for the child's class.
        $misfit = $sent > 0 && $planId > 0 && ($_POST['fit_ok'] ?? '') !== $sent . '-' . $planId ? service_fit_problem($pdo, $kind, $planId, $sent) : '';
        $result = $misfit !== '' ? ['type' => 'error', 'message' => 'Not saved yet. ' . $misfit . ' Choose another plan, or tick the box to add it anyway.'] : membership_enroll($pdo, [
            'table' => $table, 'plan_col' => $planCol, 'fee_col' => $feeCol,
            'label' => $cfg['service'], 'extra' => $extra,
            'kind' => $kind,
        ], $planId, (int) ($_POST['student_id'] ?? 0), (float) ($_POST['fee'] ?? 0), (string) $curr_session, (int) $term);
        if ($misfit !== '') {
            $_SESSION['membership_again'] = ['kind' => $kind, 'student' => $sent, 'plan' => $planId, 'fee' => (float) ($_POST['fee'] ?? 0)];
        }
        if ($result['type'] === 'success') {
            $sid = (int) $_POST['student_id'];
            $fee = (float) ($_POST['fee'] ?? 0);
            fee_notice_parents($pdo, $sid, null, $kind, $cfg['service'] . ' subscription added',
                fee_student_first($pdo, $sid) . ' was signed up by the school.' . ($fee > 0 ? ' ₦' . number_format($fee, 2) . ' is to be paid.' : ''));
        }
    } elseif ($action === 'set_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if (($_POST['status'] ?? '') !== 'Paid') { // asked first, on the page of the payments: it takes money back
            header('Location: service-payment.php?kind=' . $kind . '&id=' . $id . '&void=all');
            exit;
        }
        $r = service_pay($pdo, $kind, $id, ['quick' => true, 'paid_on' => date('Y-m-d'), 'note' => 'Marked as paid in full',
            'key' => is_string($_POST['key'] ?? null) ? $_POST['key'] : '', 'seen' => is_string($_POST['seen'] ?? null) ? $_POST['seen'] : null],
            ['portal' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name]);
        if ($r['ok'] && !$r['again'] && $r['amount'] > 0) {
            service_pay_tell($pdo, $SCH, $kind, $id, $r, true);
        }
        $result = ['type' => $r['ok'] ? 'success' : 'error', 'message' => (service_item($pdo, $kind, $id)['student'] ?? $cfg['service']) . ': ' . $r['message']];
    } elseif ($action === 'remove') {
        $st = $pdo->prepare("SELECT student_id FROM `$table` WHERE id = ?");
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        $sid = (int) $st->fetchColumn();
        $result = membership_remove($pdo, $table, (int) ($_POST['id'] ?? 0));
        if ($result['type'] === 'success') {
            fee_notice_parents($pdo, $sid, null, $kind, $cfg['service'] . ' subscription ended', fee_student_first($pdo, $sid) . ' was taken off by the school. Nothing is owed for it.');
        }
    } else {
        $result = ['type' => 'error', 'message' => 'Unknown action.'];
    }
    // Post/redirect/get so a refresh doesn't repeat the action
    $_SESSION['membership_flash'] = $result;
    header('Location: ' . basename($_SERVER['PHP_SELF']));
    exit;
}

$subscribers = [];
try {
    // A whole-session subscription bought in an earlier term still counts this term.
    $whole = !empty($cfg['plan_duration']) ? service_session_durations($kind) : [];
    $orWhole = $whole ? " OR (m.term < :term2 AND m.duration IN ('" . implode("', '", $whole) . "'))" : '';
    $stmt = $pdo->prepare(
        "SELECT m.id, m.status, m.paid_amount, m.payment_date, m.`$feeCol` AS fee, m.student_id, m.parent_id, m.term," . (!empty($cfg['plan_duration']) ? ' m.duration AS member_duration,' : '') . "
                s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                r.id AS plan_id, {$cfg['plan_select']}
         FROM `$table` m
         INNER JOIN students s ON s.id = m.student_id
         LEFT JOIN `{$cfg['plan_table']}` r ON r.id = m.`$planCol`
         WHERE s.status = 1 AND m.session = :session AND (m.term = :term$orWhole)
         ORDER BY s.firstName, s.lastName"
    );
    $stmt->execute([':session' => $curr_session, ':term' => $term] + ($whole ? [':term2' => $term] : []));
    $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("$table list failed: " . $e->getMessage());
}

$plans = [];
try {
    $plans = $pdo->query("SELECT r.id, {$cfg['plan_select']} FROM `{$cfg['plan_table']}` r ORDER BY r.id")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("{$cfg['plan_table']} list failed: " . $e->getMessage());
}

$students = [];
try {
    $students = $pdo->query(
        "SELECT id, admission_no, COALESCE(class_id, 0) AS class_id, CONCAT(firstName, ' ', lastName) AS full_name
         FROM students WHERE status = 1 ORDER BY firstName, lastName"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('students list failed: ' . $e->getMessage());
}

$fits = service_fit_classes($pdo, $kind); // which plans are for which class
$again = is_array($again) && $again['kind'] === $kind ? $again : ['student' => 0, 'plan' => 0, 'fee' => 0];

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <?= $h($flash['message']) ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
          </div>
        <?php endif; ?>

        <div class="row align-items-center my-3">
          <div class="col">
            <h3 class="page-title"><?= $h($cfg['title']) ?></h3>
            <p class="text-muted mb-0">
              Students enrolled in <?= $h($cfg['service']) ?> for <?= $h($curr_session) ?> &middot; Term <?= (int) $term ?>
            </p>
          </div>
          <div class="col-auto">
            <a href="<?= $h($cfg['manage_href']) ?>" class="btn btn-outline-secondary mr-2">
              <span class="fe fe-sliders fe-16 mr-2"></span><?= $h($cfg['manage_label']) ?>
            </a>
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addSubscriberModal">
              <span class="fe fe-plus fe-16 mr-2"></span>Add member
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover sum-wrap" id="membersTable" data-title="Student" data-sum="<?= $h($cfg['plan_heading']) ?>,Fee,Status">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Student</th>
                  <th>Admission #</th>
                  <th><?= $h($cfg['plan_heading']) ?></th>
                  <th>Fee</th>
                  <th>Paid</th>
                  <th>Payment Date</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($subscribers as $i => $m): ?>
                  <?php $now = service_state($m); $isPaid = $now['settled']; $pd = service_paid_on($m); $payHref = 'service-payment.php?kind=' . $kind . '&id=' . (int) $m['id']; ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= $h($m['full_name']) ?></td>
                    <td><?= $h($m['admission_no'] ?? '') ?></td>
                    <td><?= $m['plan_id'] !== null ? $h($planLabel($m)) : '<span class="text-muted">Plan removed</span>' ?><?php
                      if (in_array((string) ($m['member_duration'] ?? ''), ['1', '2'], true)): /* length the parent chose */ ?>
                        <small class="d-block text-muted">For <?= $h(strtolower(service_duration_label($kind, $m['member_duration']))) ?><?= (int) $m['term'] !== (int) $term ? ', from term ' . (int) $m['term'] : '' ?></small>
                      <?php elseif ((int) $m['term'] !== (int) $term): ?>
                        <small class="d-block text-muted">Whole session, from term <?= (int) $m['term'] ?></small>
                      <?php endif; ?></td>
                    <td>&#8358;<?= number_format($now['amount'], 2) ?></td>
                    <td>&#8358;<?= number_format($now['paid'], 2) ?><?php if ($now['owed'] > 0 && $now['paid'] > 0): ?><small class="d-block text-muted"><?= $h(fee_money($now['owed'])) ?> left</small><?php endif; ?></td>
                    <td data-order="<?= $h($pd) ?>"><?= !$pd ? '<span class="text-muted">—</span>' : $h(date('j M Y', strtotime($pd))) ?></td>
                    <td><span class="badge badge-<?= $isPaid ? 'success' : 'warning' ?>"><?= $h($m['status']) ?></span></td>
                    <td>
                      <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="text-muted sr-only">Action</span>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="<?= $h($payHref) ?>"><?= $now['owed'] > 0 ? 'Record a payment' : 'Payments' ?></a>
                        <?php if (!$isPaid): ?>
                          <form method="post" class="m-0" onsubmit="return confirm(this.dataset.ask);" data-ask="<?= $h('Record ' . fee_money($now['owed']) . ' from ' . $m['full_name'] . ' as received today? The parents are told.') ?>">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                            <input type="hidden" name="action" value="set_status">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="status" value="Paid">
                            <input type="hidden" name="key" value="<?= bin2hex(random_bytes(12)) ?>">
                            <input type="hidden" name="seen" value="<?= $h(number_format($now['paid'], 2, '.', '')) ?>">
                            <button type="submit" class="dropdown-item">Mark as paid in full</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($now['paid'] > 0): ?>
                          <a class="dropdown-item" href="service-receipt.php?kind=<?= $h($kind) ?>&amp;id=<?= (int) $m['id'] ?>" target="_blank" rel="noopener">Receipt</a>
                        <?php endif; ?>
                        <?php if ($isPaid || $now['paid'] > 0): ?>
                          <a class="dropdown-item" href="<?= $h($payHref) ?>&amp;void=all">Set to Unpaid</a>
                        <?php endif; ?>
                        <a class="dropdown-item" href="../academics/student.php?admission_no=<?= rawurlencode((string) ($m['admission_no'] ?? '')) ?>">Student Profile</a>
                        <?php if (!empty($m['parent_id'])): ?>
                          <a class="dropdown-item" href="../academics/parent.php?parent_id=<?= (int) $m['parent_id'] ?>">Parent Profile</a>
                        <?php endif; ?>
                        <?php if (!$isPaid && $now['paid'] <= 0): ?>
                          <form method="post" class="m-0" onsubmit="return confirm('Remove <?= $h(addslashes((string) $m['full_name'])) ?> from <?= $h($cfg['service']) ?>?');">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="dropdown-item text-danger">Remove</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="addSubscriberModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="enroll">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Add <?= $h($cfg['service']) ?> member</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="student_id">Student</label>
              <select class="custom-select" id="student_id" name="student_id" required>
                <option value="">Select a student…</option>
                <?php foreach ($students as $s): ?>
                  <option value="<?= (int) $s['id'] ?>" data-class="<?= (int) $s['class_id'] ?>"<?= (int) $s['id'] === $again['student'] ? ' selected' : '' ?>>
                    <?= $h($s['full_name']) ?><?= !empty($s['admission_no']) ? ' (' . $h($s['admission_no']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="plan_id"><?= $h($cfg['plan_heading']) ?></label>
              <select class="custom-select" id="plan_id" name="plan_id" required>
                <option value="">Select…</option>
                <?php foreach ($plans as $p): ?>
                  <?php $amount = (float) ($p['amount'] ?? 0); ?>
                  <option value="<?= (int) $p['id'] ?>" data-amount="<?= $amount ?>"<?= (int) $p['id'] === $again['plan'] ? ' selected' : '' ?>>
                    <?= $h($planLabel($p)) ?> — &#8358;<?= number_format($amount, 2) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (!$plans): ?>
                <small class="form-text text-danger">No plans yet. <a href="<?= $h($cfg['manage_href']) ?>">Add one first.</a></small>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label for="fee">Fee (&#8358;)</label>
              <input type="number" class="form-control" id="fee" name="fee" min="0" step="0.01" value="<?= $h($again['fee']) ?>">
              <small class="form-text text-muted">Defaults to the selected plan amount.</small>
            </div>
            <div class="alert alert-warning mb-0" id="fitWarn" role="alert" hidden>
              <p class="mb-2" id="fitText"></p>
              <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="fitOk" name="fit_ok" value="">
                <label class="custom-control-label" for="fitOk">Add this plan anyway</label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add member</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$fitJson = json_encode($fits, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
$reopen = $again['student'] ? 'true' : 'false';
$emptyText = json_encode('No ' . $cfg['service'] . ' members this term yet.');
$extraScripts = <<<HTML
<script>
  if ($.fn && $.fn.DataTable) {
    $('#membersTable').DataTable({
      language: { emptyTable: $emptyText },
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
  $('#plan_id').on('change', function () {
    var amount = $(this).find(':selected').data('amount');
    if (amount !== undefined) { $('#fee').val(amount); }
  });
  // A plan that is not for the child's class: say so while choosing. The server asks too.
  (function () {
    var fits = $fitJson, student = document.getElementById('student_id'), plan = document.getElementById('plan_id');
    var warn = document.getElementById('fitWarn'), ok = document.getElementById('fitOk');
    function name(o) { return o.textContent.replace(/\s+/g, ' ').trim(); }
    function plans(ids) {
      return [].filter.call(plan.options, function (o) { return ids.indexOf(Number(o.value)) > -1; }).map(name).join('; ');
    }
    function check() {
      var s = student.selectedOptions[0], p = plan.selectedOptions[0], c = s && s.value && p && p.value ? fits[s.dataset.class] : null;
      var ids = c ? Object.values(c.plans) : [], bad = !!c && ids.indexOf(Number(p.value)) < 0;
      warn.hidden = !bad;
      ok.required = bad;
      ok.checked = false;
      ok.value = bad ? s.value + '-' + p.value : '';
      if (bad) document.getElementById('fitText').textContent = '"' + name(p) + '" is not a plan for ' + (c.name || 'a child without a class') + '. '
        + (ids.length ? 'Plans for this class: ' + plans(ids) + '.' : 'There is no plan for this class yet.');
    }
    student.addEventListener('change', check);
    plan.addEventListener('change', check);
    check();
    if ($reopen) $('#addSubscriberModal').modal('show');
  })();
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
