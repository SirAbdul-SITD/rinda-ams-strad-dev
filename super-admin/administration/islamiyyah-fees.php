<?php
// Administration > Islamiyyah Fees: the fees invoiced when a student is enrolled
// into an Islamiyyah class (Academics > Enroll into Islamiyyah).
declare(strict_types=1);

$pageTitle  = 'Islamiyyah Fees';
$activePage = 'islamiyyah-fees';

require_once __DIR__ . '/../settings.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$school_fee_types = ['School Fees (Weekdays & Weekends)', 'School Fees (Weekends)'];

// Islamiyyah classes
$classes = [];
try {
    $classes = $pdo->query("SELECT c.id, c.class FROM classes c
        WHERE c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)
        ORDER BY c.class")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    error_log('islamiyyah-fees classes: ' . $e->getMessage());
}

$flash = $_SESSION['islamiyyah_fee_flash'] ?? null;
unset($_SESSION['islamiyyah_fee_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $result = null;
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $result = ['type' => 'error', 'message' => 'Invalid session. Please refresh and try again.'];
    } elseif ($action === 'delete') {
        try {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM islamiyyah_fees WHERE id = ?')->execute([$id]);
            $result = ['type' => 'success', 'message' => 'Fee deleted. Invoices already issued are not changed.'];
        } catch (PDOException $e) {
            error_log('islamiyyah-fees delete: ' . $e->getMessage());
            $result = ['type' => 'error', 'message' => 'Could not delete the fee. Please try again.'];
        }
    } elseif ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $type = trim((string) ($_POST['type'] ?? ''));
        if ($type === '__other') {
            $type = trim((string) ($_POST['type_other'] ?? ''));
        }
        $class_id = (int) ($_POST['class_id'] ?? 0);
        $amounts = [];
        foreach (['first_term', 'second_term', 'third_term', 'annual'] as $k) {
            $v = $_POST[$k] ?? '';
            $amounts[$k] = $v === '' ? 0.0 : (float) $v;
        }
        // A per-term fee's annual total is the sum of its terms
        if ($amounts['first_term'] + $amounts['second_term'] + $amounts['third_term'] > 0) {
            $amounts['annual'] = $amounts['first_term'] + $amounts['second_term'] + $amounts['third_term'];
        }

        if ($type === '' || !isset($classes[$class_id])) {
            $result = ['type' => 'error', 'message' => 'Please enter the fee type and choose an Islamiyyah class.'];
        } elseif (min($amounts) < 0 || array_sum($amounts) == 0) {
            $result = ['type' => 'error', 'message' => 'Enter an amount for at least one term (or an annual amount). Amounts cannot be negative.'];
        } else {
            try {
                $dup = $pdo->prepare('SELECT id FROM islamiyyah_fees WHERE class_id = ? AND type = ? AND id <> ?');
                $dup->execute([$class_id, $type, $id]);
                if ($dup->fetchColumn()) {
                    $result = ['type' => 'error', 'message' => "\"$type\" is already set for {$classes[$class_id]}. Edit that fee instead."];
                } elseif ($id > 0) {
                    $pdo->prepare('UPDATE islamiyyah_fees SET type = ?, class_id = ?, first_term = ?, second_term = ?, third_term = ?, annual = ?, updated_by = ? WHERE id = ?')
                        ->execute([$type, $class_id, $amounts['first_term'], $amounts['second_term'], $amounts['third_term'], $amounts['annual'], (int) $user_id, $id]);
                    $result = ['type' => 'success', 'message' => 'Fee updated. New enrolments will use the new amounts.'];
                } else {
                    $pdo->prepare('INSERT INTO islamiyyah_fees (type, class_id, first_term, second_term, third_term, annual, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$type, $class_id, $amounts['first_term'], $amounts['second_term'], $amounts['third_term'], $amounts['annual'], (int) $user_id]);
                    $result = ['type' => 'success', 'message' => 'Fee added.'];
                }
            } catch (PDOException $e) {
                error_log('islamiyyah-fees save: ' . $e->getMessage());
                $result = ['type' => 'error', 'message' => 'Could not save the fee. Please try again.'];
            }
        }
    }
    $_SESSION['islamiyyah_fee_flash'] = $result ?? ['type' => 'error', 'message' => 'Unknown action.'];
    header('Location: islamiyyah-fees.php');
    exit;
}

$fees = [];
try {
    $fees = $pdo->query('SELECT f.*, c.class FROM islamiyyah_fees f LEFT JOIN classes c ON c.id = f.class_id ORDER BY c.class, f.type')
                ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('islamiyyah-fees list: ' . $e->getMessage());
}
$known_types = array_values(array_unique(array_merge($school_fee_types, array_column($fees, 'type'))));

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
            <h3 class="page-title">Islamiyyah Fees</h3>
            <p class="text-muted mb-0">
              Charged when a student is enrolled into Islamiyyah. "School Fees (Weekdays &amp; Weekends)" or
              "School Fees (Weekends)" is chosen by the days selected; every other fee applies to all.
            </p>
          </div>
          <div class="col-auto">
            <?php if (!bursar_active()): ?><a href="../academics/enroll_student.php" class="btn btn-outline-secondary mr-2">
              <span class="fe fe-user-plus fe-16 mr-2"></span>Enroll a Student
            </a><?php endif; ?>

            <button type="button" class="btn btn-primary" id="addFeeBtn">
              <span class="fe fe-plus fe-16 mr-2"></span>Add Fee
            </button>
          </div>
        </div>

        <div class="card shadow">
          <div class="card-body">
            <table class="table table-hover" id="feesTable">
              <thead>
                <tr>
                  <th>Class</th>
                  <th>Fee</th>
                  <th>First Term</th>
                  <th>Second Term</th>
                  <th>Third Term</th>
                  <th>Annual</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($fees as $f): ?>
                  <tr>
                    <td><?= $h($f['class'] ?? 'Class removed') ?></td>
                    <td><?= $h($f['type']) ?></td>
                    <?php foreach (['first_term', 'second_term', 'third_term', 'annual'] as $k): ?>
                      <td>&#8358;<?= number_format((float) $f[$k], 2) ?></td>
                    <?php endforeach; ?>
                    <td>
                      <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="text-muted sr-only">Action</span>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item edit-fee" href="#"
                           data-id="<?= (int) $f['id'] ?>" data-type="<?= $h($f['type']) ?>" data-class="<?= (int) $f['class_id'] ?>"
                           data-first="<?= (float) $f['first_term'] ?>" data-second="<?= (float) $f['second_term'] ?>"
                           data-third="<?= (float) $f['third_term'] ?>" data-annual="<?= (float) $f['annual'] ?>">Edit</a>
                        <form method="post" class="m-0" data-confirm="<?= $h('Delete the fee ' . $f['type'] . ' of ' . ($f['class'] ?? 'a removed class') . '? Invoices already issued are not changed.') ?>">
                          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                          <button type="submit" class="dropdown-item text-danger">Delete</button>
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

  <div class="modal fade" id="feeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="fee_id" value="0">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="feeModalTitle">Add Islamiyyah Fee</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="fee_class">Class</label>
              <select class="custom-select" id="fee_class" name="class_id" required>
                <option value="">Select a class…</option>
                <?php foreach ($classes as $cid => $cname): ?>
                  <option value="<?= (int) $cid ?>"><?= $h($cname) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$classes): ?>
                <small class="form-text text-danger">No Islamiyyah classes yet. Add classes in the Islamiyyah section under Academics &gt; Classes.</small>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label for="fee_type">Fee</label>
              <select class="custom-select" id="fee_type" name="type" required>
                <?php foreach ($known_types as $t): ?>
                  <option value="<?= $h($t) ?>"><?= $h($t) ?></option>
                <?php endforeach; ?>
                <option value="__other">Other…</option>
              </select>
              <input type="text" class="form-control mt-2 d-none" id="fee_type_other" name="type_other" placeholder="Fee name, e.g. Essentials" maxlength="255">
            </div>
            <div class="form-row">
              <div class="form-group col-4">
                <label for="fee_first">First Term</label>
                <input type="number" class="form-control" id="fee_first" name="first_term" min="0" step="0.01" value="0">
              </div>
              <div class="form-group col-4">
                <label for="fee_second">Second Term</label>
                <input type="number" class="form-control" id="fee_second" name="second_term" min="0" step="0.01" value="0">
              </div>
              <div class="form-group col-4">
                <label for="fee_third">Third Term</label>
                <input type="number" class="form-control" id="fee_third" name="third_term" min="0" step="0.01" value="0">
              </div>
            </div>
            <div class="form-group">
              <label for="fee_annual">Annual (only for a once-a-year fee)</label>
              <input type="number" class="form-control" id="fee_annual" name="annual" min="0" step="0.01" value="0">
              <small class="form-text text-muted">Leave the terms at 0 to charge this once, in the term the student enrols. If terms are filled, annual is their total.</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save</button>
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
    $('#feesTable').DataTable({ language: { emptyTable: 'No Islamiyyah fees yet.' }, autoWidth: true, order: [] });
  }
  function toggleOther() {
    var other = $('#fee_type').val() === '__other';
    $('#fee_type_other').toggleClass('d-none', !other).prop('required', other);
  }
  $('#fee_type').on('change', toggleOther);
  $('#addFeeBtn').on('click', function () {
    $('#feeModalTitle').text('Add Islamiyyah Fee');
    $('#fee_id').val(0); $('#fee_class').val(''); $('#fee_type').prop('selectedIndex', 0); $('#fee_type_other').val('');
    $('#fee_first, #fee_second, #fee_third, #fee_annual').val(0);
    toggleOther(); $('#feeModal').modal('show');
  });
  $('#feesTable').on('click', '.edit-fee', function (ev) {
    ev.preventDefault();
    var d = $(this).data();
    $('#feeModalTitle').text('Edit Islamiyyah Fee');
    $('#fee_id').val(d.id); $('#fee_class').val(String(d['class']));
    if ($('#fee_type option').filter(function () { return this.value === String(d.type); }).length) {
      $('#fee_type').val(String(d.type)); $('#fee_type_other').val('');
    } else {
      $('#fee_type').val('__other'); $('#fee_type_other').val(d.type);
    }
    $('#fee_first').val(d.first); $('#fee_second').val(d.second); $('#fee_third').val(d.third); $('#fee_annual').val(d.annual);
    toggleOther(); $('#feeModal').modal('show');
  });
</script>
HTML;
require_once __DIR__ . '/../includes/foot.php';
