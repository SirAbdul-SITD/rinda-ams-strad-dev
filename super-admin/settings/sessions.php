<?php
// Settings > Academic Years: add, edit and delete academic years (sessions).
declare(strict_types=1);

$pageTitle  = 'Academic Years';
$activePage = 'sessions';

require_once __DIR__ . '/../settings.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Records kept per academic year; a year in use can't be deleted.
const SESSION_TABLES = [
    'students' => 'students', 'result_info' => 'results', 'assessment_marks' => 'assessment marks',
    'invoices' => 'invoices', 'fees_invoices' => 'fee invoices', 'expenses' => 'expenses',
    'calendar_events' => 'calendar events', 'hostel_members' => 'hostel records',
    'islamiyyah_members' => 'Islamiyyah records',
];
require_once __DIR__ . '/../../includes/money-lines.php';
$sessionTables = SESSION_TABLES + (money_ready($pdo) ? ['other_income' => 'other income'] : []);

$flash = $_SESSION['sessions_flash'] ?? null;
unset($_SESSION['sessions_flash']);

$dateOk = function (string $d): bool {
    if ($d === '') {
        return true;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $result = ['type' => 'danger', 'message' => 'Unknown action.'];
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        if ($action === 'save') {
            $name = trim((string) ($_POST['session'] ?? ''));
            $start = trim((string) ($_POST['start_date'] ?? ''));
            $end = trim((string) ($_POST['end_date'] ?? ''));
            $status = ($_POST['status'] ?? '1') === '0' ? 0 : 1;
            if (!preg_match('#^(\d{4})/(\d{4})$#', $name, $m) || (int) $m[2] !== (int) $m[1] + 1) {
                throw new RuntimeException('Write the academic year like 2025/2026.');
            }
            if (!$dateOk($start) || !$dateOk($end) || ($start !== '' && $end !== '' && $end < $start)) {
                throw new RuntimeException('Check the start and end dates.');
            }
            $dup = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE session = ? AND id <> ?');
            $dup->execute([$name, $id]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException("$name already exists.");
            }
            // Two years can't run at the same time. Dates saved before are left alone: only new or changed ones are checked.
            $was = $pdo->prepare('SELECT start_date, end_date FROM sessions WHERE id = ?');
            $was->execute([$id]);
            $was = $was->fetch(PDO::FETCH_ASSOC) ?: ['start_date' => '', 'end_date' => ''];
            if ($start !== '' && $end !== '' && [$start, $end] !== [substr((string) $was['start_date'], 0, 10), substr((string) $was['end_date'], 0, 10)]) {
                $hit = $pdo->prepare('SELECT session, start_date, end_date FROM sessions WHERE id <> ? AND start_date <= ? AND end_date >= ? ORDER BY start_date LIMIT 1');
                $hit->execute([$id, $end, $start]);
                if ($x = $hit->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException("These dates overlap $x[session], which runs from " . date('j M Y', strtotime($x['start_date'])) . ' to ' . date('j M Y', strtotime($x['end_date'])) . '. Change the dates.');
                }
            }
            if ($id > 0) {
                $old = $pdo->prepare('SELECT session FROM sessions WHERE id = ?');
                $old->execute([$id]);
                $oldName = $old->fetchColumn();
                if ($oldName === false) {
                    throw new RuntimeException('Academic year not found.');
                }
                if ($oldName !== $name) {
                    // Renaming would orphan everything recorded under the old name.
                    foreach (array_keys($sessionTables) as $t) {
                        $c = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE session = ?");
                        $c->execute([$oldName]);
                        if ($c->fetchColumn()) {
                            throw new RuntimeException("$oldName already has records, so it can't be renamed.");
                        }
                    }
                    require_once __DIR__ . '/../../includes/mark-absent.php';
                    if (absent_read($pdo, 'SELECT id FROM mark_absences WHERE session = ? LIMIT 1', [$oldName])) {
                        throw new RuntimeException("$oldName already has records, so it can't be renamed.");
                    }
                    if ($oldName === $curr_session) {
                        throw new RuntimeException("$oldName is the current academic year, so it can't be renamed.");
                    }
                }
                if ($status === 0 && $oldName === $curr_session) {
                    throw new RuntimeException('The current academic year must stay open.');
                }
                $pdo->prepare('UPDATE sessions SET session = ?, status = ?, start_date = ?, end_date = ? WHERE id = ?')
                    ->execute([$name, $status, $start ?: null, $end ?: null, $id]);
                if ($oldName !== $name) {
                    $pdo->prepare('UPDATE academic_terms SET session = ? WHERE session = ?')->execute([$name, $oldName]);
                }
                $result = ['type' => 'success', 'message' => "$name saved."];
            } else {
                $pdo->prepare('INSERT INTO sessions (session, status, start_date, end_date, create_datetime) VALUES (?, ?, ?, ?, NOW())')
                    ->execute([$name, $status, $start ?: null, $end ?: null]);
                $result = ['type' => 'success', 'message' => "$name added. Make it current under School & Term when it starts."];
            }
        } elseif ($action === 'delete') {
            $st = $pdo->prepare('SELECT session FROM sessions WHERE id = ?');
            $st->execute([$id]);
            $name = $st->fetchColumn();
            if ($name === false) {
                throw new RuntimeException('Academic year not found.');
            }
            if ($name === $curr_session) {
                throw new RuntimeException("$name is the current academic year and can't be deleted.");
            }
            $used = [];
            foreach ($sessionTables as $t => $label) {
                $c = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE session = ?");
                $c->execute([$name]);
                if ($c->fetchColumn()) {
                    $used[] = $label;
                }
            }
            require_once __DIR__ . '/../../includes/mark-absent.php';
            if (absent_read($pdo, 'SELECT id FROM mark_absences WHERE session = ? LIMIT 1', [$name])) {
                $used[] = 'pupils marked absent (ABS)';
            }
            if ($used) {
                throw new RuntimeException("$name has " . implode(', ', $used) . ' recorded against it, so it can\'t be deleted. Close it instead.');
            }
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM academic_terms WHERE session = ?')->execute([$name]);
            $pdo->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
            $pdo->commit();
            $result = ['type' => 'success', 'message' => "$name deleted."];
        }
    } catch (RuntimeException $e) {
        $result = ['type' => 'danger', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('sessions: ' . $e->getMessage());
        $result = ['type' => 'danger', 'message' => 'Could not save the academic year.'];
    }
    $_SESSION['sessions_flash'] = $result;
    header('Location: sessions.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_ASSOC);
$y = (int) date('Y');
$suggest = (date('n') >= 8 ? $y : $y - 1) . '/' . (date('n') >= 8 ? $y + 1 : $y);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-9">
        <div class="phead">
          <h1 class="page-title">Academic Years</h1>
          <div class="phead-actions"><button type="button" class="btn btn-primary" id="newSessionBtn">
            <span class="fe fe-plus fe-16 mr-2"></span>New Academic Year</button></div>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <div class="card shadow">
          <div class="card-body">
            <table class="table" id="sessionsTable">
              <thead><tr><th>Academic year</th><th>Starts</th><th>Ends</th><th>Status</th><th class="text-right">Action</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><?= $h($r['session']) ?>
                      <?= $r['session'] === $curr_session ? '<span class="badge badge-success ml-1">Current</span>' : '' ?></td>
                    <td><?= $h($r['start_date'] ?: '—') ?></td>
                    <td><?= $h($r['end_date'] ?: '—') ?></td>
                    <td><?= (int) $r['status'] === 1 ? 'Open' : '<span class="text-muted">Closed</span>' ?></td>
                    <td class="text-right text-nowrap">
                      <button type="button" class="btn btn-sm btn-outline-primary edit-session" data-id="<?= (int) $r['id'] ?>"
                        data-session="<?= $h($r['session']) ?>" data-start="<?= $h($r['start_date']) ?>"
                        data-end="<?= $h($r['end_date']) ?>" data-status="<?= (int) $r['status'] ?>">Edit</button>
                      <form method="post" class="d-inline delete-session-form" data-name="<?= $h($r['session']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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

  <div class="modal fade" id="sessionModal" tabindex="-1" role="dialog" aria-labelledby="sessionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content" id="sessionForm">
        <div class="modal-header">
          <h5 class="modal-title" id="sessionModalLabel">New Academic Year</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="">
          <div class="form-group">
            <label for="session_name">Academic year</label>
            <input class="form-control" id="session_name" name="session" required pattern="\d{4}/\d{4}" placeholder="<?= $h($suggest) ?>">
          </div>
          <div class="form-row">
            <div class="form-group col-6"><label for="start_date">Starts</label><input type="date" class="form-control" id="start_date" name="start_date"></div>
            <div class="form-group col-6"><label for="end_date">Ends</label><input type="date" class="form-control" id="end_date" name="end_date"></div>
          </div>
          <div class="form-group mb-0">
            <label for="status">Status</label>
            <select class="custom-select" id="status" name="status">
              <option value="1">Open</option>
              <option value="0">Closed</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="sessionSave">Add</button>
        </div>
      </form>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#newSessionBtn').on('click', function () {
    var f = $('#sessionForm')[0]; f.reset(); $(f).find('[name=id]').val('');
    $('#sessionModalLabel').text('New Academic Year'); $('#sessionSave').text('Add'); $('#sessionModal').modal('show');
  });
  $(document).on('click', '.edit-session', function () {
    var d = $(this).data(), f = $('#sessionForm');
    f.find('[name=id]').val(d.id); $('#session_name').val(d.session); $('#start_date').val(d.start || '');
    $('#end_date').val(d.end || ''); $('#status').val(String(d.status));
    $('#sessionModalLabel').text('Edit Academic Year'); $('#sessionSave').text('Save'); $('#sessionModal').modal('show');
  });
  $(document).on('submit', '.delete-session-form', function () {
    return confirm('Delete academic year ' + $(this).data('name') + '?');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
