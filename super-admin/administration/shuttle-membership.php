<?php
declare(strict_types=1);

$pageTitle  = 'Shuttle Subscribers';
$activePage = 'shuttle-membership';

require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals($_SESSION['csrf_token'], $posted)) {
        $flash = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } else {
        $routeId   = (int) ($_POST['route_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $fee       = (float) ($_POST['fee'] ?? 0);

        if ($routeId <= 0 || $studentId <= 0) {
            $flash = ['type' => 'error', 'message' => 'Please select both a student and a route.'];
        } else {
            try {
                $check = $pdo->prepare(
                    'SELECT id FROM shuttle_members
                     WHERE student_id = :student_id AND session = :session AND term = :term'
                );
                $check->execute([
                    ':student_id' => $studentId,
                    ':session'    => $curr_session,
                    ':term'       => $term,
                ]);
                if ($check->fetchColumn()) {
                    $flash = ['type' => 'error', 'message' => 'That student is already subscribed for this term.'];
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO shuttle_members
                             (route_id, parent_id, student_id, fee, session, term, status)
                         VALUES (:route_id, :parent_id, :student_id, :fee, :session, :term, "Unpaid")'
                    );
                    $stmt->execute([
                        ':route_id'   => $routeId,
                        ':parent_id'  => $user_id ?? null,
                        ':student_id' => $studentId,
                        ':fee'        => $fee,
                        ':session'    => $curr_session,
                        ':term'       => $term,
                    ]);
                    $flash = ['type' => 'success', 'message' => 'Student subscribed to shuttle route.'];
                }
            } catch (PDOException $e) {
                error_log('shuttle-membership add failed: ' . $e->getMessage());
                $flash = ['type' => 'error', 'message' => 'Unable to add subscriber. Please try again.'];
            }
        }
    }
}

$subscribers = [];
try {
    $stmt = $pdo->prepare(
        "SELECT m.id, m.status, m.paid_amount, m.payment_date, m.fee,
                s.admission_no,
                CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                r.route, r.type, r.category, r.fare
         FROM shuttle_members m
         INNER JOIN students s ON s.id = m.student_id
         INNER JOIN routes r ON r.id = m.route_id
         WHERE s.status = 1 AND m.session = :session AND m.term = :term
         ORDER BY r.route, s.firstName"
    );
    $stmt->execute([':session' => $curr_session, ':term' => $term]);
    $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('shuttle-membership list failed: ' . $e->getMessage());
}

$routes = [];
try {
    $routes = $pdo->query('SELECT id, route, type, category, fare FROM routes ORDER BY route')
                  ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore
}

$students = [];
try {
    $students = $pdo->query(
        "SELECT id, admission_no, CONCAT(firstName, ' ', lastName) AS full_name
         FROM students WHERE status = 1 ORDER BY firstName"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore
}

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
          </div>
        <?php endif; ?>

        <div class="row align-items-center my-3">
          <div class="col">
            <h3 class="page-title">Shuttle Subscribers</h3>
            <p class="text-muted mb-0">
              Students enrolled in shuttle routes for
              <?= htmlspecialchars((string) $curr_session, ENT_QUOTES, 'UTF-8') ?>
              &middot; Term <?= (int) $term ?>
            </p>
          </div>
          <div class="col-auto">
            <a href="shuttle.php" class="btn btn-outline-secondary mr-2">
              <span class="fe fe-sliders fe-16 mr-2"></span>Manage Routes
            </a>
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addSubscriberModal">
              <span class="fe fe-plus fe-16 mr-2"></span>Add Subscriber
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="shuttleMembersTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Student</th>
                  <th>Admission #</th>
                  <th>Route</th>
                  <th>Type</th>
                  <th>Fee</th>
                  <th>Paid</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($subscribers)): ?>
                  <tr><td colspan="8" class="text-center text-muted py-4">No shuttle subscribers this term yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($subscribers as $i => $m): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars((string) $m['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($m['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($m['route'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <?= htmlspecialchars((string) ($m['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($m['category'])): ?>
                          <small class="text-muted d-block"><?= htmlspecialchars((string) $m['category'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                      </td>
                      <td>&#8358;<?= number_format((float) $m['fee'], 2) ?></td>
                      <td>&#8358;<?= number_format((float) ($m['paid_amount'] ?? 0), 2) ?></td>
                      <td>
                        <span class="badge badge-<?= $m['status'] === 'Paid' ? 'success' : 'warning' ?>">
                          <?= htmlspecialchars((string) $m['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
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
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Add Shuttle Subscriber</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="student_id">Student</label>
              <select class="custom-select" id="student_id" name="student_id" required>
                <option value="">Select a student…</option>
                <?php foreach ($students as $s): ?>
                  <option value="<?= (int) $s['id'] ?>">
                    <?= htmlspecialchars((string) $s['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($s['admission_no'])): ?>
                      (<?= htmlspecialchars((string) $s['admission_no'], ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="route_id">Route</label>
              <select class="custom-select" id="route_id" name="route_id" required>
                <option value="">Select a route…</option>
                <?php foreach ($routes as $r): ?>
                  <option value="<?= (int) $r['id'] ?>" data-amount="<?= (float) $r['fare'] ?>">
                    <?= htmlspecialchars((string) $r['route'], ENT_QUOTES, 'UTF-8') ?>
                    — &#8358;<?= number_format((float) $r['fare'], 2) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="fee">Fee</label>
              <input type="number" class="form-control" id="fee" name="fee" min="0" step="0.01" value="0">
              <small class="form-text text-muted">Defaults to the selected route fare.</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Subscriber</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'HTML'
<script>
  if ($.fn && $.fn.DataTable) {
    $('#shuttleMembersTable').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
  $('#route_id').on('change', function () {
    var amount = $(this).find(':selected').data('amount');
    if (amount) { $('#fee').val(amount); }
  });
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
