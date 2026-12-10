<?php
// Administration > Student Invoices > Create invoices.
// Creates the term's fee invoices from General Fees (compulsory_fees) for every
// active student, by class. It only ever ADDS invoices: a student who already
// has an invoice of that fee type for the same year and term is skipped, so
// running it twice (or after admissions already created some) adds nothing twice.
// Nothing is created until the preview has been confirmed.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$csrf = (string) ($_SESSION['csrf_token'] ?? '');

// Year choices: the sessions table, the current year, and years that already have invoices.
$years = array_map('strval', $sessions ?? []);
$years[] = (string) ($curr_session ?? '');
try {
    $years = array_merge($years, $pdo->query("SELECT session FROM fees_invoices WHERE session <> '' GROUP BY session")->fetchAll(PDO::FETCH_COLUMN));
} catch (Throwable $e) {
}
$years = array_values(array_filter(array_unique($years), fn($y) => $y !== ''));
rsort($years);

$classes = $pdo->query('SELECT id, class FROM classes WHERE status = 1 ORDER BY class')->fetchAll(PDO::FETCH_KEY_PAIR);
$feeTypes = $pdo->query("SELECT type FROM compulsory_fees GROUP BY type ORDER BY MIN(id)")->fetchAll(PDO::FETCH_COLUMN);

$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$year = (string) ($src['session'] ?? ($curr_session ?? ''));
$term = (int) ($src['term'] ?? ($term ?? 1));
$classId = (int) ($src['class_id'] ?? 0);
$types = array_values(array_intersect($feeTypes, (isset($src['preview']) || isset($src['action'])) ? (array) ($src['types'] ?? []) : $feeTypes));
$valid = in_array($year, $years, true) && in_array($term, [1, 2, 3], true) && ($classId === 0 || isset($classes[$classId])) && $types;
$termCol = [1 => 'first_term', 2 => 'second_term', 3 => 'third_term'][$term] ?? 'first_term';

/**
 * Invoices that would be created now: active students x their class's fees,
 * minus those that already exist (same student, year, term and fee type).
 */
$plan = function () use ($pdo, $year, $term, $classId, $types, $termCol): array {
    $in = implode(',', array_fill(0, count($types), '?'));
    $sql = "SELECT s.id AS student_id, CONCAT(s.firstName, ' ', s.lastName) AS student, s.class_id, f.id AS fee_id, f.type, f.$termCol AS amount,
            EXISTS(SELECT 1 FROM fees_invoices i WHERE i.student_id = s.id AND i.session = ? AND i.term = ? AND i.type = f.type) AS has_invoice
        FROM students s
        INNER JOIN compulsory_fees f ON f.class_id = s.class_id
        WHERE s.status = 1 AND f.type IN ($in)" . ($classId ? ' AND s.class_id = ?' : '') . '
        ORDER BY s.class_id, student, f.id';
    $params = array_merge([$year, $term], $types, $classId ? [$classId] : []);
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $out = ['create' => [], 'existing' => 0, 'zero' => 0];
    $seen = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $key = $r['student_id'] . '|' . $r['type'];
        if ($r['has_invoice'] || isset($seen[$key])) {
            $out['existing']++; // a class with the same fee type listed twice only gets one
            continue;
        }
        if ((float) $r['amount'] <= 0) {
            $out['zero']++;
            continue;
        }
        $seen[$key] = true;
        $out['create'][] = $r;
    }
    return $out;
};

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['danger', 'Your session expired. Reload the page and try again.'];
    } elseif (!$valid) {
        $flash = ['danger', 'Choose the year, term and at least one fee.'];
    } else {
        $lock = (int) $pdo->query("SELECT GET_LOCK('rinda_create_invoices', 20)")->fetchColumn();
        if ($lock !== 1) {
            $flash = ['danger', 'Invoices are being created by someone else right now. Try again in a minute.'];
        } else {
            try {
                $p = $plan(); // worked out again, so nothing created since the preview is duplicated
                $ins = $pdo->prepare("INSERT INTO fees_invoices (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term, updated_by)
                    VALUES (?, ?, ?, ?, ?, ?, 'Per Term', ?, ?, ?)");
                $pdo->beginTransaction();
                $total = 0.0;
                foreach ($p['create'] as $r) {
                    $ins->execute([(int) $r['fee_id'], 'GHA_inv' . time() . bin2hex(random_bytes(3)), (int) $r['student_id'], (int) $r['class_id'],
                        $r['type'], (float) $r['amount'], $year, $term, (int) $user_id]);
                    $total += (float) $r['amount'];
                }
                $pdo->commit();
                $made = count($p['create']);
                activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Invoices created', 'administration/create-invoices.php',
                    sprintf('%d invoices (₦%s) for %s, %s, %s; fees: %s; %d already had one', $made, number_format($total, 2), $year, fee_term_name($term),
                        $classId ? $classes[$classId] : 'all classes', implode(', ', $types), $p['existing']));
                $_SESSION['invoice_session'] = $year;
                $_SESSION['invoice_term'] = $term;
                $_SESSION['invoice_flash'] = ['type' => 'success', 'message' => $made
                    ? sprintf('%d invoices created for %s, %s (₦%s). %d students already had theirs and were skipped.', $made, fee_term_name($term), $year, number_format($total, 2), $p['existing'])
                    : 'No new invoices were needed: every student already has these invoices.'];
                $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')");
                header('Location: invoices.php');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')");
                error_log('create-invoices: ' . $e->getMessage());
                $flash = ['danger', 'Could not create the invoices. Nothing was saved.'];
            }
        }
    }
}

$preview = ($valid && isset($src['preview'])) || ($flash && $valid) ? $plan() : null;
$byClass = [];
if ($preview) {
    foreach ($preview['create'] as $r) {
        $c = (int) $r['class_id'];
        $byClass[$c] ??= ['students' => [], 'count' => 0, 'total' => 0.0];
        $byClass[$c]['students'][$r['student_id']] = true;
        $byClass[$c]['count']++;
        $byClass[$c]['total'] += (float) $r['amount'];
    }
}

$pageTitle = 'Create Invoices';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="d-flex align-items-center my-3">
          <h2 class="page-title mb-0 mr-auto">Create invoices</h2>
          <a href="invoices.php" class="btn btn-sm btn-outline-secondary">Back to Student Invoices</a>
        </div>
        <?php if ($flash): ?><div class="alert alert-<?= $h($flash[0]) ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
        <p class="text-muted">Creates the term's invoices from <a href="fees.php">General Fees</a> for every active student in each class.
          Students who already have an invoice for a fee in that year and term are skipped, so nothing is ever created twice.
          Existing invoices are not changed.</p>

        <form method="get" class="card shadow-sm mb-3" id="ciForm">
          <div class="card-body">
            <div class="form-row">
              <div class="form-group col-md-3">
                <label for="ciYear">Academic year</label>
                <select class="form-control" id="ciYear" name="session">
                  <?php foreach ($years as $y): ?><option <?= $y === $year ? 'selected' : '' ?>><?= $h($y) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label for="ciTerm">Term</label>
                <select class="form-control" id="ciTerm" name="term">
                  <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $t === $term ? 'selected' : '' ?>><?= $h(fee_term_name($t)) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-md-6">
                <label for="ciClass">Class</label>
                <select class="form-control" id="ciClass" name="class_id">
                  <option value="0">All classes</option>
                  <?php foreach ($classes as $id => $name): ?><option value="<?= (int) $id ?>" <?= $id === $classId ? 'selected' : '' ?>><?= $h($name) ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
            <label class="d-block">Fees to invoice</label>
            <?php foreach ($feeTypes as $i => $t): ?>
              <div class="custom-control custom-checkbox custom-control-inline">
                <input type="checkbox" class="custom-control-input" id="ciType<?= $i ?>" name="types[]" value="<?= $h($t) ?>" <?= in_array($t, $types, true) ? 'checked' : '' ?>>
                <label class="custom-control-label" for="ciType<?= $i ?>"><?= $h($t) ?></label>
              </div>
            <?php endforeach; ?>
            <div class="mt-3"><button type="submit" name="preview" value="1" class="btn btn-primary">Preview</button></div>
          </div>
        </form>

        <?php if ($preview): $count = count($preview['create']); $sum = array_sum(array_map(fn($r) => (float) $r['amount'], $preview['create'])); ?>
          <div class="card shadow-sm mb-4" id="ciPreview">
            <div class="card-header"><strong>Preview: <?= $h(fee_term_name($term)) ?>, <?= $h($year) ?><?= $classId ? ', ' . $h($classes[$classId]) : '' ?></strong></div>
            <div class="card-body">
              <div class="row text-center mb-3">
                <div class="col-6 col-md-3"><div class="h4 mb-0" id="ciCount"><?= number_format($count) ?></div><small class="text-muted">invoices to create</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0">₦<?= number_format($sum, 2) ?></div><small class="text-muted">total</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0" id="ciExisting"><?= number_format($preview['existing']) ?></div><small class="text-muted">already exist (skipped)</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0"><?= number_format($preview['zero']) ?></div><small class="text-muted">₦0 fees (skipped)</small></div>
              </div>
              <?php if ($byClass): ?>
                <table class="table table-sm">
                  <thead><tr><th>Class</th><th class="text-right">Students</th><th class="text-right">Invoices</th><th class="text-right">Total</th></tr></thead>
                  <tbody>
                    <?php foreach ($byClass as $c => $b): ?>
                      <tr><td><?= $h($classes[$c] ?? ('Class ' . $c)) ?></td><td class="text-right"><?= count($b['students']) ?></td>
                        <td class="text-right"><?= $b['count'] ?></td><td class="text-right">₦<?= number_format($b['total'], 2) ?></td></tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
                <form method="post" onsubmit="this.querySelector('button').disabled = true; return true;">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="action" value="create">
                  <input type="hidden" name="session" value="<?= $h($year) ?>">
                  <input type="hidden" name="term" value="<?= (int) $term ?>">
                  <input type="hidden" name="class_id" value="<?= (int) $classId ?>">
                  <?php foreach ($types as $t): ?><input type="hidden" name="types[]" value="<?= $h($t) ?>"><?php endforeach; ?>
                  <button type="submit" class="btn btn-success" id="ciCreate">Create <?= number_format($count) ?> invoices</button>
                </form>
              <?php else: ?>
                <p class="mb-0 text-success">Nothing to create: every active student already has these invoices.</p>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';
