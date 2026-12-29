<?php
declare(strict_types=1);

$pageTitle  = 'Hostel Membership';
$activePage = 'hostel-membership';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/school-refs.php';
require_once __DIR__ . '/../../includes/fee-totals.php';

// ---- CSRF ----
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ---- Handle POST: assign or check out ----
// Rooms' "occupied" and each hostel's current student count follow the
// students actually assigned this term. Checking out keeps the record.
$flash = $_SESSION['hostel_member_flash'] ?? null;
unset($_SESSION['hostel_member_flash']);
$hostelRecount = function (array $hostelIds) use ($pdo, $curr_session, $term): void {
    $pdo->prepare("UPDATE hostel_rooms r SET occupied = (SELECT COUNT(*) FROM hostel_members m
        WHERE m.room_id = r.id AND m.status = 'active' AND m.session = ? AND m.term = ?)")->execute([$curr_session, $term]);
    $st = $pdo->prepare("UPDATE hostels h SET current_students = (SELECT COUNT(*) FROM hostel_members m
        WHERE m.hostel_id = h.id AND m.status = 'active' AND m.session = ? AND m.term = ?),
        occupancy_percentage = IF(h.capacity > 0, LEAST(255, 100 * (SELECT COUNT(*) FROM hostel_members m2
        WHERE m2.hostel_id = h.id AND m2.status = 'active' AND m2.session = ? AND m2.term = ?) / h.capacity), 0) WHERE h.id = ?");
    foreach (array_unique(array_filter($hostelIds)) as $hid) {
        $st->execute([$curr_session, $term, $curr_session, $term, (int) $hid]);
    }
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? 'assign');
    if (!is_string($posted) || !hash_equals($_SESSION['csrf_token'], $posted)) {
        $flash = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($action === 'charge') {
        // Hostels have no price of their own: this adds one "Hostel" fee invoice for each student in the hostel
        // this term who has none yet. It only ever adds, so pressing it again (or after new students) is safe.
        $amount = round((float) ($_POST['amount'] ?? 0), 2);
        $hostelId = (int) ($_POST['hostel_id'] ?? 0);
        if ($amount <= 0 || $amount > 99999999) {
            $flash = ['type' => 'error', 'message' => 'Enter the hostel fee for the term.'];
        } elseif ((int) $pdo->query("SELECT GET_LOCK('rinda_create_invoices', 20)")->fetchColumn() !== 1) {
            $flash = ['type' => 'error', 'message' => 'Invoices are being created by someone else right now. Try again in a minute.'];
        } else {
            try {
                $st = $pdo->prepare("SELECT s.id, s.class_id FROM hostel_members m INNER JOIN students s ON s.id = m.student_id
                    WHERE m.status = 'active' AND m.session = ? AND m.term = ? AND s.status = 1" . ($hostelId ? ' AND m.hostel_id = ?' : '') . "
                      AND NOT EXISTS (SELECT 1 FROM fees_invoices i WHERE i.student_id = s.id AND i.session = m.session AND i.term = m.term AND " . fee_invoice_shown_sql($pdo) . "
                                      AND (i.type LIKE '%hostel%' OR i.type LIKE '%boarding%'))");
                $st->execute(array_merge([$curr_session, $term], $hostelId ? [$hostelId] : []));
                $due = $st->fetchAll(PDO::FETCH_ASSOC);
                // Cancelled for a student before: not made again without being asked for (Bill students can).
                $st = $pdo->prepare("SELECT DISTINCT i.student_id FROM fees_invoices i WHERE i.session = ? AND i.term = ? AND " . fee_invoice_cancelled_sql() . " AND (i.type LIKE '%hostel%' OR i.type LIKE '%boarding%')");
                $st->execute([$curr_session, $term]);
                $gone = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
                $wanted = count($due);
                $due = array_values(array_filter($due, fn($d) => !isset($gone[$d['id']])));
                $gone = $wanted - count($due);
                $pdo->beginTransaction();
                $ins = $pdo->prepare("INSERT INTO fees_invoices (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term, updated_by)
                    VALUES (0, ?, ?, ?, 'Hostel', ?, 'Per Term', ?, ?, ?)");
                foreach ($due as $d) {
                    $ins->execute([new_invoice_ref($pdo), (int) $d['id'], (int) $d['class_id'], $amount, $curr_session, $term, (int) $user_id]);
                }
                $pdo->commit();
                $flash = ['type' => 'success', 'message' => $due
                    ? count($due) . (count($due) === 1 ? ' hostel invoice' : ' hostel invoices') . ' of ₦' . number_format($amount, 2) . ' created. Record payments under Invoices.'
                    : 'No new invoices were needed: every student here already has a hostel invoice this term.'];
                if ($gone) {
                    $flash['message'] = ($due ? $flash['message'] : 'No hostel invoices were created.') . ' ' . $gone . ($gone === 1 ? ' student was' : ' students were')
                        . ' left out because their hostel invoice was cancelled before. To charge them again, use Bill students.';
                }
                if ($due) {
                    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Hostel invoices created', 'administration/hostel-membership.php',
                        sprintf('%d invoices of ₦%s for %s, term %d', count($due), number_format($amount, 2), $curr_session, $term));
                    foreach ($due as $d) {
                        fee_notice_parents($pdo, (int) $d['id'], null, 'invoice', 'New invoice: Hostel', fee_student_first($pdo, (int) $d['id']) . ': hostel fee for this term, ₦' . number_format($amount, 2) . '.', false);
                    }
                    require_once __DIR__ . '/../../includes/notices.php';
                    fee_notice_phone($pdo, notice_parents($pdo, array_column($due, 'id')), 'invoice'); // once for each parent
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('hostel-membership charge failed: ' . $e->getMessage());
                $flash = ['type' => 'error', 'message' => 'The hostel invoices could not be created. Please try again.'];
            }
            $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')");
        }
    } elseif ($action === 'checkout') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $st = $pdo->prepare("SELECT m.student_id, m.hostel_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name FROM hostel_members m
                INNER JOIN students s ON s.id = m.student_id WHERE m.id = ? AND m.status = 'active'");
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $flash = ['type' => 'error', 'message' => 'That student is not checked in.'];
            } else {
                $pdo->prepare("UPDATE hostel_members SET status = 'checked_out', check_out = CURDATE() WHERE id = ?")->execute([$id]);
                $hostelRecount([(int) $row['hostel_id']]);
                fee_notice_parents($pdo, (int) $row['student_id'], null, 'hostel', 'Checked out of the hostel', $row['full_name'] . ' was checked out of the school hostel today.');
                $flash = ['type' => 'success', 'message' => $row['full_name'] . ' checked out of the hostel.'];
            }
        } catch (PDOException $e) {
            error_log('hostel-membership checkout failed: ' . $e->getMessage());
            $flash = ['type' => 'error', 'message' => 'Unable to check the student out. Please try again.'];
        }
    } else {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $hostelId  = (int) ($_POST['hostel_id'] ?? 0);
        $roomId    = !empty($_POST['room_id']) ? (int) $_POST['room_id'] : null;
        $checkIn   = (string) ($_POST['check_in'] ?? '');
        $checkIn   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) ? $checkIn : date('Y-m-d');

        if ($studentId <= 0 || $hostelId <= 0) {
            $flash = ['type' => 'error', 'message' => 'Please select both a student and a hostel.'];
        } else {
            try {
                $room = null;
                if ($roomId) {
                    $st = $pdo->prepare("SELECT r.id, r.hostel_id, r.capacity, r.room_number, (SELECT COUNT(*) FROM hostel_members m
                        WHERE m.room_id = r.id AND m.status = 'active' AND m.session = ? AND m.term = ?) AS used FROM hostel_rooms r WHERE r.id = ?");
                    $st->execute([$curr_session, $term, $roomId]);
                    $room = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                $st = $pdo->prepare('SELECT id, status, hostel_id FROM hostel_members WHERE student_id = ? AND session = ? AND term = ?');
                $st->execute([$studentId, $curr_session, $term]);
                $existing = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                $st = $pdo->prepare("SELECT h.hostel_name, h.hostel_type, h.capacity, s.gender, (SELECT COUNT(*) FROM hostel_members m
                    WHERE m.hostel_id = h.id AND m.status = 'active' AND m.session = ? AND m.term = ?) AS used
                    FROM hostels h INNER JOIN students s ON s.id = ? WHERE h.id = ?");
                $st->execute([$curr_session, $term, $studentId, $hostelId]);
                $hostel = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                $wrongType = $hostel && in_array([strtolower((string) $hostel['gender']), $hostel['hostel_type']], [['male', 'Girls'], ['female', 'Boys']], true);
                if (!$hostel) {
                    $flash = ['type' => 'error', 'message' => 'That student or hostel was not found.'];
                } elseif ($roomId && (!$room || (int) $room['hostel_id'] !== $hostelId)) {
                    $flash = ['type' => 'error', 'message' => 'That room is not in the chosen hostel.'];
                } elseif ($room && (int) $room['capacity'] > 0 && (int) $room['used'] >= (int) $room['capacity']) {
                    $flash = ['type' => 'error', 'message' => 'Room ' . $room['room_number'] . ' is full.'];
                } elseif ($existing && $existing['status'] === 'active') {
                    $flash = ['type' => 'error', 'message' => 'This student is already assigned to a hostel for the current term. Check them out first to move them.'];
                } elseif ($wrongType) {
                    $flash = ['type' => 'error', 'message' => $hostel['hostel_name'] . ' is a ' . strtolower($hostel['hostel_type']) . "' hostel. Choose another hostel, or correct the student's gender."];
                } elseif ((int) $hostel['capacity'] > 0 && (int) $hostel['used'] >= (int) $hostel['capacity']) {
                    $flash = ['type' => 'error', 'message' => $hostel['hostel_name'] . ' is full (' . (int) $hostel['capacity'] . ' places). Raise its capacity under Hostels to add more students.'];
                } elseif ($existing) {
                    // Checked out earlier this term: check them back in (the record is reused).
                    $pdo->prepare("UPDATE hostel_members SET hostel_id = ?, room_id = ?, check_in = ?, check_out = NULL, status = 'active' WHERE id = ?")
                        ->execute([$hostelId, $roomId, $checkIn, (int) $existing['id']]);
                    $hostelRecount([$hostelId, (int) $existing['hostel_id']]);
                    $flash = ['type' => 'success', 'message' => 'Student assigned to hostel.'];
                } else {
                    $pdo->prepare('INSERT INTO hostel_members (student_id, hostel_id, room_id, session, term, check_in, status)
                         VALUES (?, ?, ?, ?, ?, ?, "active")')
                        ->execute([$studentId, $hostelId, $roomId, $curr_session, $term, $checkIn]);
                    $hostelRecount([$hostelId]);
                    $flash = ['type' => 'success', 'message' => 'Student assigned to hostel.'];
                }
                if ($flash['type'] === 'success') {
                    fee_notice_parents($pdo, $studentId, null, 'hostel', 'Hostel place', fee_student_first($pdo, $studentId) . ' has a place in ' . $hostel['hostel_name']
                        . ($room ? ', room ' . $room['room_number'] : '') . ', from ' . date('j M Y', strtotime($checkIn)) . '.');
                }
            } catch (PDOException $e) {
                error_log('hostel-membership add failed: ' . $e->getMessage());
                $flash = ['type' => 'error', 'message' => 'Unable to assign student. Please try again.'];
            }
        }
    }
    $_SESSION['hostel_member_flash'] = $flash;
    header('Location: hostel-membership.php');
    exit;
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
    // Counted from the students in the room this term, not from the number kept with the room.
    $rooms = $pdo->prepare("SELECT r.id, r.hostel_id, r.room_number, r.capacity, (SELECT COUNT(*) FROM hostel_members m
        WHERE m.room_id = r.id AND m.status = 'active' AND m.session = ? AND m.term = ?) AS occupied FROM hostel_rooms r WHERE r.status = 1 ORDER BY r.room_number");
    $rooms->execute([$curr_session, $term]);
    $rooms = $rooms->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // hostel_rooms may not yet exist; degrade gracefully
    $rooms = [];
}

// Which of them have been charged for the hostel this term
$hostelInvoice = [];
try {
    $st = $pdo->prepare("SELECT i.student_id, i.status FROM fees_invoices i WHERE i.session = ? AND i.term = ? AND " . fee_invoice_shown_sql($pdo) . " AND (i.type LIKE '%hostel%' OR i.type LIKE '%boarding%')");
    $st->execute([$curr_session, $term]);
    $hostelInvoice = $st->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    error_log('hostel-membership invoices: ' . $e->getMessage());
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
            <?php if ($members): ?>
              <button type="button" class="btn btn-outline-primary mr-2" data-toggle="modal" data-target="#chargeHostelModal">
                <span class="fe fe-file-text fe-16 mr-2"></span>Charge hostel fee
              </button>
            <?php endif; ?>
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
                  <th></th>
                </tr>
              </thead>
              <tbody>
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
                        <?php $paidState = (string) ($hostelInvoice[$m['student_id']] ?? ''); ?>
                        <small class="d-block text-nowrap <?= $paidState === '' ? 'text-muted' : (strpos($paidState, 'Paid') === 0 ? 'text-success' : 'text-danger') ?>">Fee: <?= htmlspecialchars($paidState === '' ? 'not charged' : $paidState, ENT_QUOTES, 'UTF-8') ?></small>
                      </td>
                      <td class="text-right">
                        <form method="post" class="m-0" data-confirm="<?= htmlspecialchars('Check ' . $m['full_name'] . ' out of the hostel? The bed is free from today and the parents are told.', ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="action" value="checkout">
                          <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-secondary">Check out</button>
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

  <!-- Charge hostel fee -->
  <div class="modal fade" id="chargeHostelModal" tabindex="-1" role="dialog" aria-labelledby="chargeHostelLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="" class="modal-content">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="charge">
        <div class="modal-header">
          <h5 class="modal-title" id="chargeHostelLabel">Charge hostel fee</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="text-muted">Creates one Hostel invoice for this term for each student in the hostel. Students who already have a hostel invoice are skipped. Parents see it with their other fees.</p>
          <div class="form-group">
            <label for="charge_hostel">Hostel</label>
            <select class="custom-select" id="charge_hostel" name="hostel_id">
              <option value="0">All hostels</option>
              <?php foreach ($hostels as $h): ?>
                <option value="<?= (int) $h['id'] ?>"><?= htmlspecialchars((string) $h['hostel_name'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group mb-0">
            <label for="charge_amount">Fee for the term (₦)</label>
            <input type="number" class="form-control" id="charge_amount" name="amount" min="1" step="0.01" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create invoices</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Add member modal -->
  <div class="modal fade" id="addMemberModal" tabindex="-1" role="dialog" aria-labelledby="addMemberModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="assign">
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
                    <?php $full = (int) $r['capacity'] > 0 && (int) $r['occupied'] >= (int) $r['capacity']; ?>
                    <option value="<?= (int) $r['id'] ?>" data-hostel="<?= (int) $r['hostel_id'] ?>"<?= $full ? ' disabled' : '' ?>>
                      <?= htmlspecialchars((string) $r['room_number'], ENT_QUOTES, 'UTF-8') ?>
                      (<?= (int) $r['occupied'] ?>/<?= (int) $r['capacity'] ?><?= $full ? ', full' : '' ?>)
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
  // Only show the rooms of the chosen hostel.
  $('#hostel_id').on('change', function () {
    var h = $(this).val();
    $('#room_id').val('').find('option[data-hostel]').each(function () { $(this).prop('hidden', $(this).data('hostel') + '' !== h); });
  }).trigger('change');
  if ($.fn && $.fn.DataTable) {
    $('#hostelMembersTable').DataTable({
      language: { emptyTable: 'No students allocated to a hostel for this term yet.' },
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
