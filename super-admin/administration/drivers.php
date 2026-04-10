<?php
declare(strict_types=1);

$pageTitle  = 'Drivers';
$activePage = 'drivers';

require_once __DIR__ . '/../settings.php';

// CSRF
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash = null;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals($_SESSION['csrf_token'], $posted)) {
        $flash = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO drivers (first_name, last_name, phone, license_no, address, status)
                     VALUES (:first_name, :last_name, :phone, :license_no, :address, 1)'
                );
                $stmt->execute([
                    ':first_name' => trim((string) ($_POST['first_name'] ?? '')),
                    ':last_name'  => trim((string) ($_POST['last_name'] ?? '')),
                    ':phone'      => trim((string) ($_POST['phone'] ?? '')),
                    ':license_no' => trim((string) ($_POST['license_no'] ?? '')),
                    ':address'    => trim((string) ($_POST['address'] ?? '')),
                ]);
                $flash = ['type' => 'success', 'message' => 'Driver added.'];
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE drivers SET status = 0 WHERE id = :id');
                    $stmt->execute([':id' => $id]);
                    $flash = ['type' => 'success', 'message' => 'Driver retired.'];
                }
            }
        } catch (PDOException $e) {
            error_log('drivers action failed: ' . $e->getMessage());
            if ((int) $e->getCode() === 23000) {
                $flash = ['type' => 'error', 'message' => 'That license number is already registered.'];
            } else {
                $flash = ['type' => 'error', 'message' => 'Unable to complete the action.'];
            }
        }
    }
}

// Load drivers
$drivers = [];
try {
    $drivers = $pdo->query(
        'SELECT id, first_name, last_name, phone, license_no, address, status, created_at
         FROM drivers WHERE status = 1 ORDER BY first_name, last_name'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('drivers list failed: ' . $e->getMessage());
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
            <h3 class="page-title">Drivers</h3>
            <p class="text-muted mb-0">School drivers available for transport duty.</p>
          </div>
          <div class="col-auto">
            <button class="btn btn-primary" data-toggle="modal" data-target="#addDriverModal">
              <span class="fe fe-plus fe-16 mr-2"></span>Add Driver
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="driversTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Phone</th>
                  <th>License #</th>
                  <th>Address</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($drivers)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">No drivers on file yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($drivers as $i => $d): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($d['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($d['license_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($d['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-right">
                        <form method="post" class="d-inline"
                          onsubmit="return confirm('Retire this driver?');">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">
                            <span class="fe fe-x"></span> Retire
                          </button>
                        </form>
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

  <div class="modal fade" id="addDriverModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Add Driver</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label>First Name</label>
                <input type="text" name="first_name" class="form-control" required maxlength="100">
              </div>
              <div class="form-group col-md-6">
                <label>Last Name</label>
                <input type="text" name="last_name" class="form-control" required maxlength="100">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label>Phone</label>
                <input type="tel" name="phone" class="form-control" maxlength="30">
              </div>
              <div class="form-group col-md-6">
                <label>License #</label>
                <input type="text" name="license_no" class="form-control" maxlength="50">
              </div>
            </div>
            <div class="form-group">
              <label>Address</label>
              <textarea name="address" class="form-control" rows="2"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Driver</button>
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
    $('#driversTable').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
