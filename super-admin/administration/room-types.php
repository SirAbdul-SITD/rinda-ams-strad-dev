<?php
// Administration > Hostel > Rooms: the rooms in each hostel (used when
// assigning a student in Hostel Membership).
declare(strict_types=1);

$pageTitle  = 'Hostel Rooms';
$activePage = 'room-types';

require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$flash = $_SESSION['room_flash'] ?? null;
unset($_SESSION['room_flash']);

/** How many live in the room this term, when a new, lower number of beds is too few for them; otherwise 0. */
$tooSmall = function (int $id, int $capacity) use ($pdo, $curr_session, $term): int {
    $st = $pdo->prepare("SELECT capacity, (SELECT COUNT(*) FROM hostel_members m WHERE m.room_id = r.id AND m.status = 'active' AND m.session = ? AND m.term = ?) AS living
        FROM hostel_rooms r WHERE r.id = ?");
    $st->execute([$curr_session, $term, $id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r && $capacity !== (int) $r['capacity'] && $capacity < (int) $r['living'] ? (int) $r['living'] : 0;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $result = null;
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $result = ['type' => 'danger', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($action === 'delete') {
        try {
            $used = $pdo->prepare("SELECT COUNT(*) FROM hostel_members WHERE room_id = ? AND status = 'active'");
            $used->execute([$id]);
            if ($used->fetchColumn() > 0) {
                $result = ['type' => 'danger', 'message' => 'Students are still in this room. Check them out or move them first.'];
            } else {
                $pdo->prepare('UPDATE hostel_members SET room_id = NULL WHERE room_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM hostel_rooms WHERE id = ?')->execute([$id]);
                $result = ['type' => 'success', 'message' => 'Room deleted.'];
            }
        } catch (PDOException $e) {
            error_log('room-types delete: ' . $e->getMessage());
            $result = ['type' => 'danger', 'message' => 'Could not delete the room.'];
        }
    } elseif ($action === 'save') {
        $hostel = (int) ($_POST['hostel_id'] ?? 0);
        $number = trim((string) ($_POST['room_number'] ?? ''));
        $capacity = (int) ($_POST['capacity'] ?? 0);
        $status = (int) ($_POST['status'] ?? 1) === 1 ? 1 : 0;
        if ($hostel <= 0 || $number === '' || mb_strlen($number) > 20 || $capacity < 1) {
            $result = ['type' => 'danger', 'message' => 'Choose a hostel, enter a room number (up to 20 characters) and a capacity of at least 1.'];
        } else {
            try {
                $dup = $pdo->prepare('SELECT COUNT(*) FROM hostel_rooms WHERE hostel_id = ? AND room_number = ? AND id <> ?');
                $dup->execute([$hostel, $number, $id]);
                if ($dup->fetchColumn() > 0) {
                    $result = ['type' => 'danger', 'message' => 'That hostel already has a room with this number.'];
                } elseif ($id > 0 && ($living = $tooSmall($id, $capacity)) > 0) {
                    $result = ['type' => 'danger', 'message' => $living . ($living === 1 ? ' student lives' : ' students live') . " in this room, so it cannot have fewer beds than that. Check students out or move them first."];
                } elseif ($id > 0) {
                    $pdo->prepare('UPDATE hostel_rooms SET hostel_id = ?, room_number = ?, capacity = ?, status = ? WHERE id = ?')
                        ->execute([$hostel, $number, $capacity, $status, $id]);
                    $result = ['type' => 'success', 'message' => 'Room updated.'];
                } else {
                    $pdo->prepare('INSERT INTO hostel_rooms (hostel_id, room_number, capacity, status) VALUES (?, ?, ?, ?)')
                        ->execute([$hostel, $number, $capacity, $status]);
                    $result = ['type' => 'success', 'message' => 'Room added.'];
                }
            } catch (PDOException $e) {
                error_log('room-types save: ' . $e->getMessage());
                $result = ['type' => 'danger', 'message' => 'Could not save the room.'];
            }
        }
    }
    $_SESSION['room_flash'] = $result;
    header('Location: room-types.php');
    exit;
}

$hostels = [];
$rooms = [];
try {
    $hostels = $pdo->query('SELECT id, hostel_name, hostel_type FROM hostels ORDER BY hostel_name')->fetchAll(PDO::FETCH_ASSOC);
    // Occupancy comes from the students checked in this term
    $rooms = $pdo->prepare("SELECT r.*, h.hostel_name,
            (SELECT COUNT(*) FROM hostel_members m WHERE m.room_id = r.id AND m.status = 'active' AND m.session = ? AND m.term = ?) AS in_room
        FROM hostel_rooms r LEFT JOIN hostels h ON h.id = r.hostel_id
        ORDER BY h.hostel_name, r.room_number");
    $rooms->execute([$curr_session, $term]);
    $rooms = $rooms->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('room-types list: ' . $e->getMessage());
    $rooms = [];
    $flash = ['type' => 'danger', 'message' => 'Could not load rooms. Has the latest database migration been run?'];
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col"><h2 class="page-title mb-0">Rooms</h2></div>
          <div class="col-auto">
            <button type="button" class="btn btn-primary" id="newRoomBtn" <?= $hostels ? '' : 'disabled title="Add a hostel first"' ?>>
              <span class="fe fe-plus fe-16 mr-2"></span>New Room</button>
          </div>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?php if (!$hostels): ?>
          <div class="alert alert-info">Add a hostel under <a href="hostel.php">Hostels</a> before adding rooms.</div>
        <?php endif; ?>
        <div class="card shadow">
          <div class="card-body">
            <table class="table datatables" id="roomsTable">
              <thead>
                <tr><th>#</th><th>Room</th><th>Hostel</th><th>Capacity</th><th>Occupied</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($rooms as $i => $r): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= $h($r['room_number']) ?></strong></td>
                    <td class="text-muted"><?= $h($r['hostel_name'] ?? 'Unknown hostel') ?></td>
                    <td class="text-muted"><?= (int) $r['capacity'] ?></td>
                    <td class="text-muted"><?= (int) $r['in_room'] ?> / <?= (int) $r['capacity'] ?></td>
                    <?php $full = (int) $r['in_room'] >= (int) $r['capacity']; ?>
                    <td><span class="badge badge-<?= $r['status'] ? ($full ? 'warning' : 'success') : 'secondary' ?>"><?= $r['status'] ? ($full ? 'Full' : 'Available') : 'Closed' ?></span></td>
                    <td>
                      <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item edit-room" href="#" data-id="<?= (int) $r['id'] ?>" data-hostel="<?= (int) $r['hostel_id'] ?>"
                          data-number="<?= $h($r['room_number']) ?>" data-capacity="<?= (int) $r['capacity'] ?>" data-status="<?= (int) $r['status'] ?>">Edit</a>
                        <form method="post" class="d-inline delete-room-form">
                          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                          <button type="submit" class="dropdown-item text-danger" data-number="<?= $h($r['room_number']) ?>">Delete</button>
                        </form>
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

  <div class="modal fade" id="roomModal" tabindex="-1" role="dialog" aria-labelledby="roomModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content" id="roomForm">
        <div class="modal-header">
          <h5 class="modal-title" id="roomModalLabel">New Room</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="">
          <div class="form-group">
            <label for="hostel_id">Hostel</label>
            <select class="custom-select" id="hostel_id" name="hostel_id" required>
              <option value="">Select hostel</option>
              <?php foreach ($hostels as $hs): ?>
                <option value="<?= (int) $hs['id'] ?>"><?= $h($hs['hostel_name']) ?> (<?= $h($hs['hostel_type']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group col-6">
              <label for="room_number">Room number / name</label>
              <input type="text" class="form-control" id="room_number" name="room_number" maxlength="20" required>
            </div>
            <div class="form-group col-6">
              <label for="capacity">Beds (capacity)</label>
              <input type="number" class="form-control" id="capacity" name="capacity" min="1" value="1" required>
            </div>
          </div>
          <div class="form-group mb-0">
            <label for="status">Status</label>
            <select class="custom-select" id="status" name="status">
              <option value="1">Available</option>
              <option value="0">Closed</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="roomSave">Add Room</button>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#roomsTable').DataTable({ pageLength: 25, order: [] });
  $('#newRoomBtn').on('click', function () {
    var f = $('#roomForm')[0]; f.reset(); $(f).find('[name=id]').val('');
    $('#roomModalLabel').text('New Room'); $('#roomSave').text('Add Room'); $('#roomModal').modal('show');
  });
  $(document).on('click', '.edit-room', function (e) {
    e.preventDefault();
    var d = $(this).data(), f = $('#roomForm');
    f.find('[name=id]').val(d.id); $('#hostel_id').val(String(d.hostel)); $('#room_number').val(d.number);
    $('#capacity').val(d.capacity); $('#status').val(String(d.status));
    $('#roomModalLabel').text('Edit Room'); $('#roomSave').text('Save Changes'); $('#roomModal').modal('show');
  });
  $(document).on('submit', '.delete-room-form', function () {
    return confirm('Delete room ' + $(this).find('button').data('number') + '? A room where students live now cannot be deleted.');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
