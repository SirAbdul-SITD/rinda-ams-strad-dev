<?php
declare(strict_types=1);

$pageTitle  = 'Vehicles';
$activePage = 'vehicles';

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
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO vehicles (plate_number, model, capacity, vehicle_type, driver_id, status)
                     VALUES (:plate_number, :model, :capacity, :vehicle_type, :driver_id, "active")'
                );
                $stmt->execute([
                    ':plate_number' => trim((string) ($_POST['plate_number'] ?? '')),
                    ':model'        => trim((string) ($_POST['model'] ?? '')),
                    ':capacity'     => (int) ($_POST['capacity'] ?? 0),
                    ':vehicle_type' => $_POST['vehicle_type'] ?? 'bus',
                    ':driver_id'    => !empty($_POST['driver_id']) ? (int) $_POST['driver_id'] : null,
                ]);
                $flash = ['type' => 'success', 'message' => 'Vehicle added.'];
            } elseif ($action === 'update') {
                $status = in_array($_POST['status'] ?? '', ['active', 'maintenance'], true) ? $_POST['status'] : 'active';
                $type = in_array($_POST['vehicle_type'] ?? '', ['bus', 'van', 'car', 'other'], true) ? $_POST['vehicle_type'] : 'bus';
                $stmt = $pdo->prepare(
                    'UPDATE vehicles SET plate_number = :plate_number, model = :model, capacity = :capacity,
                     vehicle_type = :vehicle_type, driver_id = :driver_id, status = :status WHERE id = :id'
                );
                $stmt->execute([
                    ':plate_number' => trim((string) ($_POST['plate_number'] ?? '')),
                    ':model'        => trim((string) ($_POST['model'] ?? '')),
                    ':capacity'     => (int) ($_POST['capacity'] ?? 0),
                    ':vehicle_type' => $type,
                    ':driver_id'    => !empty($_POST['driver_id']) ? (int) $_POST['driver_id'] : null,
                    ':status'       => $status,
                    ':id'           => (int) ($_POST['id'] ?? 0),
                ]);
                $flash = ['type' => 'success', 'message' => 'Vehicle updated.'];
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE vehicles SET status = "retired" WHERE id = :id');
                    $stmt->execute([':id' => $id]);
                    $flash = ['type' => 'success', 'message' => 'Vehicle retired.'];
                }
            }
        } catch (PDOException $e) {
            error_log('vehicles action failed: ' . $e->getMessage());
            if ((int) $e->getCode() === 23000) {
                $flash = ['type' => 'error', 'message' => 'That plate number is already registered.'];
            } else {
                $flash = ['type' => 'error', 'message' => 'Unable to complete the action.'];
            }
        }
    }
}

// Load vehicles with driver info
$vehicles = [];
try {
    $vehicles = $pdo->query(
        "SELECT v.id, v.plate_number, v.model, v.capacity, v.vehicle_type, v.status,
                v.driver_id,
                CASE WHEN d.id IS NULL THEN NULL
                     ELSE CONCAT(d.first_name, ' ', d.last_name) END AS driver_name
         FROM vehicles v
         LEFT JOIN drivers d ON d.id = v.driver_id
         WHERE v.status != 'retired'
         ORDER BY v.plate_number"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('vehicles list failed: ' . $e->getMessage());
}

// Load drivers for the select
$drivers = [];
try {
    $drivers = $pdo->query(
        "SELECT id, CONCAT(first_name, ' ', last_name) AS full_name
         FROM drivers WHERE status = 1 ORDER BY first_name"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore
}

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
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
          </div>
        <?php endif; ?>

        <div class="row align-items-center my-3">
          <div class="col">
            <h3 class="page-title">Vehicles</h3>
            <p class="text-muted mb-0">Registered school transport vehicles.</p>
          </div>
          <div class="col-auto">
            <button class="btn btn-primary" data-toggle="modal" data-target="#addVehicleModal">
              <span class="fe fe-plus fe-16 mr-2"></span>Add Vehicle
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="vehiclesTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Plate #</th>
                  <th>Model</th>
                  <th>Type</th>
                  <th>Capacity</th>
                  <th>Assigned Driver</th>
                  <th>Status</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                  <?php foreach ($vehicles as $i => $v): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><strong><?= htmlspecialchars((string) $v['plate_number'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) ($v['model'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $v['vehicle_type'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= (int) $v['capacity'] ?></td>
                      <td><?= htmlspecialchars((string) ($v['driver_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <span class="badge badge-<?= $v['status'] === 'active' ? 'success' : 'warning' ?>">
                          <?= htmlspecialchars((string) $v['status'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td class="text-right">
                        <button type="button" class="btn btn-sm btn-outline-primary edit-vehicle"
                          data-vehicle="<?= htmlspecialchars(json_encode($v), ENT_QUOTES, 'UTF-8') ?>">
                          <span class="fe fe-edit-2"></span> Edit
                        </button>
                        <form method="post" class="d-inline"
                          data-confirm="<?= htmlspecialchars('Retire the vehicle ' . $v['plate_number'] . '? It can no longer be chosen. Its record is kept.', ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">
                            <span class="fe fe-x"></span> Retire
                          </button>
                        </form>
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

  <div class="modal fade" id="addVehicleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="" id="vehicleForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="id" value="">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="vehicleModalTitle">Add Vehicle</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label>Plate Number</label>
                <input type="text" name="plate_number" class="form-control" required maxlength="20">
              </div>
              <div class="form-group col-md-6">
                <label>Model</label>
                <input type="text" name="model" class="form-control" maxlength="100">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-4">
                <label>Type</label>
                <select name="vehicle_type" class="custom-select">
                  <option value="bus">Bus</option>
                  <option value="van">Van</option>
                  <option value="car">Car</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="form-group col-md-4">
                <label>Capacity</label>
                <input type="number" name="capacity" class="form-control" min="1" max="200" value="1">
              </div>
              <div class="form-group col-md-4">
                <label>Driver</label>
                <select name="driver_id" class="custom-select" id="vehicleDriver">
                  <option value="">Unassigned</option>
                  <?php foreach ($drivers as $d): ?>
                    <option value="<?= (int) $d['id'] ?>">
                      <?= htmlspecialchars((string) $d['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-group d-none" id="vehicleStatusGroup">
              <label>Status</label>
              <select name="status" class="custom-select">
                <option value="active">Active</option>
                <option value="maintenance">Under maintenance</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="vehicleSave">Add Vehicle</button>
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
    $('#vehiclesTable').DataTable({
      language: { emptyTable: 'No vehicles on file yet.' },
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
  $('[data-target="#addVehicleModal"]').on('click', function () {
    var f = $('#vehicleForm'); f[0].reset(); f.find('[name=action]').val('create'); f.find('[name=id]').val('');
    $('#vehicleStatusGroup').addClass('d-none'); $('#vehicleModalTitle, #vehicleSave').text('Add Vehicle');
  });
  $(document).on('click', '.edit-vehicle', function () {
    var v = $(this).data('vehicle'), f = $('#vehicleForm');
    f.find('[name=action]').val('update'); f.find('[name=id]').val(v.id);
    f.find('[name=plate_number]').val(v.plate_number); f.find('[name=model]').val(v.model || '');
    f.find('[name=vehicle_type]').val(v.vehicle_type); f.find('[name=capacity]').val(v.capacity);
    var drv = v.driver_id ? String(v.driver_id) : '';
    if (drv && !$('#vehicleDriver option[value="' + drv + '"]').length) {
      $('#vehicleDriver').append($('<option>').val(drv).text(v.driver_name || 'Current driver'));
    }
    $('#vehicleDriver').val(drv); f.find('[name=status]').val(v.status);
    $('#vehicleStatusGroup').removeClass('d-none');
    $('#vehicleModalTitle').text('Edit Vehicle'); $('#vehicleSave').text('Save Changes');
    $('#addVehicleModal').modal('show');
  });
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
