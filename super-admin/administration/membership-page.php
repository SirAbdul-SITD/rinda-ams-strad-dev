<?php
/*
 * One page for every per-term school service: Breakfast, Lunch, Shuttle, IEP and Shadow.
 * The calling page sets $membership (see lunch-membership.php) and includes this file.
 *
 * Staff can enrol a student, mark the enrolment paid/unpaid (the parent is emailed,
 * as before) and remove an enrolment that has no payment recorded.
 */
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/membership-enroll.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/service-plans.php';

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

/** Email the parent when a payment status changes: the one who signed up while still linked to the child, else the first linked one. */
function membership_notify_parent(PDO $pdo, int $parent_id, int $student_id, string $service, string $student, string $status, string $school): void
{
    try {
        $stmt = $pdo->prepare('SELECT p.email FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
            WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1 AND CHAR_LENGTH(p.email) > 0 ORDER BY (p.id = ?) DESC, ps.parent_student_id LIMIT 1');
        $stmt->execute([$student_id, $parent_id]);
        $email = $stmt->fetchColumn();
    } catch (PDOException $e) {
        return;
    }
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $school = $school !== '' ? $school : 'the school';
    $body = $status === 'Paid'
        ? "We have received payment for $student's $service subscription. Thank you. You can view your subscriptions on your dashboard."
        : "The $service subscription for $student is currently unpaid. Please log in to your dashboard to view it and complete payment in good time.";
    $headers = "MIME-Version: 1.0\r\nContent-type: text/plain; charset=UTF-8\r\n";
    app_mail($email, "$service payment update", "Dear Parent,\n\n$body\n\n$school", $headers);
}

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
        $result = membership_enroll($pdo, [
            'table' => $table, 'plan_col' => $planCol, 'fee_col' => $feeCol,
            'label' => $cfg['service'], 'extra' => $extra,
            'kind' => $kind,
        ], $planId, (int) ($_POST['student_id'] ?? 0), (float) ($_POST['fee'] ?? 0), (string) $curr_session, (int) $term);
        if ($result['type'] === 'success') {
            $sid = (int) $_POST['student_id'];
            $fee = (float) ($_POST['fee'] ?? 0);
            fee_notice_parents($pdo, $sid, null, $kind, $cfg['service'] . ' subscription added',
                fee_student_first($pdo, $sid) . ' was signed up by the school.' . ($fee > 0 ? ' ₦' . number_format($fee, 2) . ' is to be paid.' : ''));
        }
    } elseif ($action === 'set_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = ($_POST['status'] ?? '') === 'Paid' ? 'Paid' : 'Unpaid';
        try {
            $row = $pdo->prepare("SELECT m.id, m.student_id, m.status, m.parent_id, m.`$feeCol` AS fee, CONCAT(s.firstName, ' ', s.lastName) AS full_name
                FROM `$table` m INNER JOIN students s ON s.id = m.student_id WHERE m.id = ?");
            $row->execute([$id]);
            $m = $row->fetch(PDO::FETCH_ASSOC);
            if (!$m) {
                $result = ['type' => 'error', 'message' => 'That enrolment no longer exists.'];
            } else {
                $paid = $status === 'Paid';
                $pdo->prepare("UPDATE `$table` SET status = ?, paid_amount = ?, payment_date = ? WHERE id = ?")
                    ->execute([$status, $paid ? (float) $m['fee'] : 0, $paid ? date('Y-m-d') : null, $id]);
                if (!$paid && $m['status'] === 'Paid') { // a family receipt that paid it says so
                    require_once __DIR__ . '/../../includes/fee-pay.php';
                    fee_family_service_unpaid($pdo, $kind, $id, (string) $full_name);
                }
                if ($m['status'] !== $status) {
                    membership_notify_parent($pdo, (int) $m['parent_id'], (int) $m['student_id'], $cfg['service'], (string) $m['full_name'], $status, (string) ($school_name ?? ''));
                    // Also in the parents' bell; it opens this service's page on their portal.
                    fee_notice_parents($pdo, (int) $m['student_id'], null, $kind, $cfg['service'] . ' subscription: ' . $status,
                        $m['full_name'] . ($paid ? ': payment of ₦' . number_format((float) $m['fee'], 2) . ' received.' : ': ₦' . number_format((float) $m['fee'], 2) . ' is still to be paid.'));
                }
                $result = ['type' => 'success', 'message' => $m['full_name'] . ' marked as ' . $status . '.'];
            }
        } catch (PDOException $e) {
            error_log("$table set_status: " . $e->getMessage());
            $result = ['type' => 'error', 'message' => 'Unable to update the payment status. Please try again.'];
        }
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
        "SELECT id, admission_no, CONCAT(firstName, ' ', lastName) AS full_name
         FROM students WHERE status = 1 ORDER BY firstName, lastName"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('students list failed: ' . $e->getMessage());
}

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
            <table class="table table-hover" id="membersTable">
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
                  <?php $isPaid = $m['status'] === 'Paid'; $pd = $m['payment_date'] ?? null; ?>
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
                    <td>&#8358;<?= number_format((float) $m['fee'], 2) ?></td>
                    <td>&#8358;<?= number_format((float) ($m['paid_amount'] ?? 0), 2) ?></td>
                    <td><?= (!$pd || $pd === '0000-00-00') ? '<span class="text-muted">—</span>' : $h($pd) ?></td>
                    <td><span class="badge badge-<?= $isPaid ? 'success' : 'warning' ?>"><?= $h($m['status']) ?></span></td>
                    <td>
                      <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="text-muted sr-only">Action</span>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <form method="post" class="m-0">
                          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                          <input type="hidden" name="action" value="set_status">
                          <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                          <input type="hidden" name="status" value="<?= $isPaid ? 'Unpaid' : 'Paid' ?>">
                          <button type="submit" class="dropdown-item"><?= $isPaid ? 'Mark as Unpaid' : 'Mark as Paid' ?></button>
                        </form>
                        <a class="dropdown-item" href="../academics/student.php?admission_no=<?= rawurlencode((string) ($m['admission_no'] ?? '')) ?>">Student Profile</a>
                        <?php if (!empty($m['parent_id'])): ?>
                          <a class="dropdown-item" href="../academics/parent.php?parent_id=<?= (int) $m['parent_id'] ?>">Parent Profile</a>
                        <?php endif; ?>
                        <?php if (!$isPaid && (float) ($m['paid_amount'] ?? 0) == 0): ?>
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
                  <option value="<?= (int) $s['id'] ?>">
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
                  <option value="<?= (int) $p['id'] ?>" data-amount="<?= $amount ?>">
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
              <input type="number" class="form-control" id="fee" name="fee" min="0" step="0.01" value="0">
              <small class="form-text text-muted">Defaults to the selected plan amount.</small>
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
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
