<?php
declare(strict_types=1);

$pageTitle  = 'Hostel Membership';
$activePage = 'hostel-membership';

require_once __DIR__ . '/../settings.php';

// ---- CSRF ----
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ---- Handle POST: add member ----
$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals($_SESSION['csrf_token'], $posted)) {
        $flash = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } else {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $hostelId  = (int) ($_POST['hostel_id'] ?? 0);
        $roomId    = !empty($_POST['room_id']) ? (int) $_POST['room_id'] : null;
        $checkIn   = $_POST['check_in'] ?? null;

        if ($studentId <= 0 || $hostelId <= 0) {
            $flash = ['type' => 'error', 'message' => 'Please select both a student and a hostel.'];
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO hostel_members (student_id, hostel_id, room_id, session, term, check_in, status)
                     VALUES (:student_id, :hostel_id, :room_id, :session, :term, :check_in, "active")'
                );
                $stmt->execute([
                    ':student_id' => $studentId,
                    ':hostel_id'  => $hostelId,
                    ':room_id'    => $roomId,
                    ':session'    => $curr_session,
                    ':term'       => $term,
                    ':check_in'   => $checkIn ?: date('Y-m-d'),
                ]);
                $flash = ['type' => 'success', 'message' => 'Student assigned to hostel.'];
            } catch (PDOException $e) {
                error_log('hostel-membership add failed: ' . $e->getMessage());
                if ((int) $e->getCode() === 23000) {
                    $flash = ['type' => 'error', 'message' => 'This student is already assigned to a hostel for the current term.'];
                } else {
                    $flash = ['type' => 'error', 'message' => 'Unable to assign student. Please try again.'];
                }
            }
        }
    }
}

// ---- Load data ----
$members = [];
$hostels = [];
$students = [];
$rooms = [];

try {
    $members = $pdo->prepare(
        "SELECT m.id, m.student_id, m.hostel_id, m.room_id, m.check_in, m.status,
                CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                s.admission_no, c.class AS class_name,
                h.hostel_name, h.hostel_type,
                r.room_number
         FROM hostel_members m
         INNER JOIN students s ON s.id = m.student_id
         LEFT JOIN classes c ON c.id = s.class_id
         INNER JOIN hostels h ON h.id = m.hostel_id
         LEFT JOIN hostel_rooms r ON r.id = m.room_id
         WHERE m.session = :session AND m.term = :term AND m.status = 'active'
         ORDER BY h.hostel_name, r.room_number, s.lastName"
    );
    $members->execute([':session' => $curr_session, ':term' => $term]);
    $members = $members->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('hostel-membership list failed: ' . $e->getMessage());
    $members = [];
}

try {
    $hostels = $pdo->query('SELECT id, hostel_name, hostel_type FROM hostels ORDER BY hostel_name')
                   ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('hostels load failed: ' . $e->getMessage());
}

try {
    $students = $pdo->query(
        "SELECT id, admission_no, CONCAT(firstName, ' ', lastName) AS full_name
         FROM students WHERE status = 1 ORDER BY firstName"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('students load failed: ' . $e->getMessage());
}

try {
    $rooms = $pdo->query('SELECT id, hostel_id, room_number, capacity, occupied FROM hostel_rooms ORDER BY room_number')
                 ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // hostel_rooms may not yet exist; degrade gracefully
    $rooms = [];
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
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <div class="row align-items-center my-3">
          <div class="col">
            <h3 class="page-title">Hostel Membership</h3>
            <p class="text-muted mb-0">
              Students currently allocated to hostels for <?= htmlspecialchars((string) $curr_session, ENT_QUOTES, 'UTF-8') ?>
              &middot; Term <?= (int) $term ?>
            </p>
          </div>
          <div class="col-auto">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addMemberModal">
              <span class="fe fe-plus fe-16 mr-2"></span>Assign Student
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="hostelMembersTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Student</th>
                  <th>Admission #</th>
                  <th>Class</th>
                  <th>Hostel</th>
                  <th>Room</th>
                  <th>Check-in</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($members)): ?>
                  <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                      No students allocated to a hostel for this term yet.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($members as $i => $m): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars((string) $m['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($m['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($m['class_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <?= htmlspecialchars((string) $m['hostel_name'], ENT_QUOTES, 'UTF-8') ?>
                        <small class="text-muted d-block"><?= htmlspecialchars((string) $m['hostel_type'], ENT_QUOTES, 'UTF-8') ?></small>
                      </td>
                      <td><?= htmlspecialchars((string) ($m['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) ($m['check_in'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <span class="badge badge-success"><?= htmlspecialchars((string) $m['status'], ENT_QUOTES, 'UTF-8') ?></span>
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

  <!-- Add member modal -->
  <div class="modal fade" id="addMemberModal" tabindex="-1" role="dialog" aria-labelledby="addMemberModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addMemberModalLabel">Assign Student to Hostel</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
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
              <label for="hostel_id">Hostel</label>
              <select class="custom-select" id="hostel_id" name="hostel_id" required>
                <option value="">Select a hostel…</option>
                <?php foreach ($hostels as $h): ?>
                  <option value="<?= (int) $h['id'] ?>">
                    <?= htmlspecialchars((string) $h['hostel_name'], ENT_QUOTES, 'UTF-8') ?>
                    — <?= htmlspecialchars((string) $h['hostel_type'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if (!empty($rooms)): ?>
              <div class="form-group">
                <label for="room_id">Room (optional)</label>
                <select class="custom-select" id="room_id" name="room_id">
                  <option value="">No specific room</option>
                  <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" data-hostel="<?= (int) $r['hostel_id'] ?>">
                      <?= htmlspecialchars((string) $r['room_number'], ENT_QUOTES, 'UTF-8') ?>
                      (<?= (int) $r['occupied'] ?>/<?= (int) $r['capacity'] ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="form-group">
              <label for="check_in">Check-in date</label>
              <input type="date" class="form-control" id="check_in" name="check_in" value="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Assign</button>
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
    $('#hostelMembersTable').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
