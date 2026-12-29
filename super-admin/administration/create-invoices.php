<?php
// Administration > Student Invoices > Create invoices.
// Creates the term's fee invoices from General Fees (compulsory_fees) for every
// active student, by class. It only ever ADDS invoices: a student who already
// has an invoice of that fee for the same year and term is skipped, also when the
// fee was renamed since, so running it twice (or after admissions already created
// some) adds nothing twice.
// Nothing is created until the preview has been confirmed.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/school-refs.php';
require_once __DIR__ . '/../../includes/fee-totals.php';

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
 * minus those that already exist (same student, year, term and fee).
 * An invoice keeps the name its fee had. It belongs to a fee when it has that name, or when the fee it
 * was made from (fee_id, of the same class) has that name now. Islamiyyah and hostel invoices use
 * fee_id for other lists; their class or number never fits a General Fee.
 */
$plan = function () use ($pdo, $year, $term, $classId, $types, $termCol): array {
    $in = implode(',', array_fill(0, count($types), '?'));
    $st = $pdo->prepare('SELECT i.student_id, i.type, f.type AS type_now FROM fees_invoices i
        LEFT JOIN compulsory_fees f ON f.id = i.fee_id AND f.class_id = i.class_id WHERE i.session = ? AND i.term = ?');
    $st->execute([$year, $term]);
    $billed = []; // "student|fee name" => '' or, for a fee renamed since, the name on the invoice
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $billed[$r['student_id'] . '|' . fee_name_key($r['type'])] = '';
        if ($r['type_now'] !== null) {
            $billed[$r['student_id'] . '|' . fee_name_key($r['type_now'])] ??= (string) $r['type'];
        }
    }
    $sql = "SELECT s.id AS student_id, CONCAT(s.firstName, ' ', s.lastName) AS student, s.class_id, f.id AS fee_id, f.type, f.$termCol AS amount
        FROM students s
        INNER JOIN compulsory_fees f ON f.class_id = s.class_id
        WHERE s.status = 1 AND f.type IN ($in)" . ($classId ? ' AND s.class_id = ?' : '') . '
        ORDER BY s.class_id, student, f.id';
    $params = array_merge($types, $classId ? [$classId] : []);
    $st = $pdo->prepare($sql);
    $st->execute($params);
    // renamed: "old name|name now" => students. twice: "class id|fee name" => the fees listed twice for that class
    $out = ['create' => [], 'existing' => 0, 'zero' => 0, 'renamed' => [], 'twice' => []];
    $seen = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $key = $r['student_id'] . '|' . fee_name_key($r['type']);
        if (isset($seen[$key])) { // the same fee listed twice for the class: only the first is used
            $twice = $r['class_id'] . '|' . fee_name_key($r['type']);
            if ($seen[$key]['amount'] !== null || !isset($out['twice'][$twice])) { // rather a child who is charged now, to show the amount
                $out['twice'][$twice] = $seen[$key] + ['also' => (float) $r['amount']];
            }
            continue;
        }
        if (isset($billed[$key])) {
            $out['existing']++;
            $seen[$key] = ['type' => $r['type'], 'class_id' => (int) $r['class_id'], 'amount' => null];
            if ($billed[$key] !== '') {
                $name = $billed[$key] . '|' . $r['type'];
                $out['renamed'][$name] = ($out['renamed'][$name] ?? 0) + 1;
            }
            continue;
        }
        if ((float) $r['amount'] <= 0) {
            $out['zero']++;
            continue;
        }
        $seen[$key] = ['type' => $r['type'], 'class_id' => (int) $r['class_id'], 'amount' => (float) $r['amount']];
        $out['create'][] = $r;
    }
    return $out;
};

$count = fn(int $n) => number_format($n) . ($n === 1 ? ' invoice' : ' invoices');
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
                    $ins->execute([(int) $r['fee_id'], new_invoice_ref($pdo), (int) $r['student_id'], (int) $r['class_id'],
                        $r['type'], (float) $r['amount'], $year, $term, (int) $user_id]);
                    $total += (float) $r['amount'];
                }
                $pdo->commit();
                $made = count($p['create']);
                activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Invoices created', 'administration/create-invoices.php',
                    sprintf('%d invoices (₦%s) for %s, %s, %s; fees: %s; %d already existed', $made, number_format($total, 2), $year, fee_term_name($term),
                        $classId ? $classes[$classId] : 'all classes', implode(', ', $types), $p['existing']));
                $_SESSION['invoice_session'] = $year;
                $_SESSION['invoice_term'] = $term;
                $_SESSION['invoice_flash'] = ['type' => 'success', 'message' => $made
                    ? sprintf('%s created for %s, %s (₦%s).', $count($made), fee_term_name($term), $year, number_format($total, 2))
                        . ($p['existing'] ? ' ' . $count($p['existing']) . ' already existed and ' . ($p['existing'] === 1 ? 'was' : 'were') . ' skipped.' : '')
                    : 'No new invoices were needed: every student already has these invoices.'];
                $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')");

                // Tell the parents: one notice (and email) per student, listing that student's new fees.
                $byStudent = [];
                foreach ($p['create'] as $r) {
                    $sid = (int) $r['student_id'];
                    $byStudent[$sid]['name'] = (string) $r['student'];
                    $byStudent[$sid]['fees'][] = [(string) $r['type'], (float) $r['amount']];
                }
                $what = fee_term_name($term) . ' ' . $year;
                $nf = fn(float $v) => '₦' . number_format($v, 2);
                $bell = !empty($_POST['notify_bell']);
                $mail = !empty($_POST['notify_email']);
                if ($bell) {
                    foreach ($byStudent as $sid => $b) {
                        $sum = array_sum(array_column($b['fees'], 1));
                        fee_notice_parents($pdo, $sid, null, 'invoice', 'New invoice: ' . $what,
                            fee_student_first($pdo, $sid) . ': ' . implode(', ', array_column($b['fees'], 0)) . '. Total ' . $nf($sum) . '.', false);
                    }
                    require_once __DIR__ . '/../../includes/notices.php';
                    fee_notice_phone($pdo, notice_parents($pdo, array_keys($byStudent)), 'invoice'); // once for each parent
                }
                if ($mail && $byStudent) {
                    $_SESSION['invoice_flash']['message'] .= ' Parents are being emailed now.';
                    $schM = $SCH;
                    // Send after the page has gone back to the browser, so a big batch doesn't hold it up.
                    register_shutdown_function(function () use ($pdo, $schM, $byStudent, $what, $nf) {
                        if (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        }
                        @ignore_user_abort(true);
                        @set_time_limit(0);
                        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                        $headers = 'From: ' . $schM['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
                        foreach ($byStudent as $sid => $b) {
                            try {
                                $emails = fee_parent_emails($pdo, $sid);
                                if (!$emails) {
                                    continue;
                                }
                                $rows = '';
                                foreach ($b['fees'] as [$type, $amt]) {
                                    $rows .= '<tr><td style="padding:4px 12px 4px 0">' . $h($type) . '</td><td style="padding:4px 0;text-align:right">' . $nf($amt) . '</td></tr>';
                                }
                                $sum = array_sum(array_column($b['fees'], 1));
                                $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
                                    <h2>New invoice: " . $h($what) . "</h2>
                                    <p>The school fees for " . $h($b['name']) . " for " . $h($what) . " are now ready.</p>
                                    <table>$rows<tr><td style='padding:4px 12px 4px 0'><strong>Total</strong></td><td style='padding:4px 0;text-align:right'><strong>" . $nf($sum) . "</strong></td></tr></table>
                                    <p>Please pay to " . $h($schM['bank_sentence']) . ".</p>
                                    <p>You can follow <a href='" . $h($schM['parent_portal_url']) . "/dashboard/invoices.php'>this link</a> to log in and view all invoices.</p>
                                    </body></html>";
                                foreach ($emails as $email) {
                                    app_mail($email, 'New invoice: ' . $what, $body, $headers);
                                }
                            } catch (Throwable $e) {
                                error_log('create-invoices email: ' . $e->getMessage());
                            }
                        }
                    });
                }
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
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="d-flex align-items-center my-3">
          <h2 class="page-title mb-0 mr-auto">Create Invoices</h2>
          <a href="invoices.php" class="btn btn-sm btn-outline-secondary">Back to Student Invoices</a>
        </div>
        <?php require_once __DIR__ . '/../../includes/setup-guide.php'; echo setup_first($pdo, 'fees'); ?>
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

        <?php if ($preview): $new = count($preview['create']); $sum = array_sum(array_map(fn($r) => (float) $r['amount'], $preview['create'])); ?>
          <div class="card shadow-sm mb-4" id="ciPreview">
            <div class="card-header"><strong>Preview: <?= $h(fee_term_name($term)) ?>, <?= $h($year) ?><?= $classId ? ', ' . $h($classes[$classId]) : '' ?></strong></div>
            <div class="card-body">
              <div class="row text-center mb-3">
                <div class="col-6 col-md-3"><div class="h4 mb-0" id="ciCount"><?= number_format($new) ?></div><small class="text-muted">invoices to create</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0">₦<?= number_format($sum, 2) ?></div><small class="text-muted">total</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0" id="ciExisting"><?= number_format($preview['existing']) ?></div><small class="text-muted">already exist (skipped)</small></div>
                <div class="col-6 col-md-3"><div class="h4 mb-0"><?= number_format($preview['zero']) ?></div><small class="text-muted">₦0 fees (skipped)</small></div>
              </div>
              <?php foreach ($preview['twice'] as $t): ?>
                <div class="alert alert-warning mb-2"><?= $h(trim($t['type'])) ?> is listed twice for <?= $h($classes[$t['class_id']] ?? 'this class') ?>.
                  <?= $t['amount'] !== null ? 'Only the first one, ' . $h(fee_money($t['amount'])) . ', is used, not ' . $h(fee_money($t['also'])) . '.' : 'Each child is only charged for one of them.' ?>
                  Correct or delete one under <a href="fees.php">General Fees</a>.</div>
              <?php endforeach; ?>
              <?php foreach ($preview['renamed'] as $names => $n): [$was, $is] = explode('|', $names, 2) + ['', '']; ?>
                <div class="alert alert-info mb-2"><?= $h($is) ?> was called <?= $h($was) ?> when <?= $n === 1 ? '1 student was' : number_format($n) . ' students were' ?> charged for it,
                  so <?= $n === 1 ? 'this student is' : 'they are' ?> skipped. If it is a different fee, add it as a new fee under <a href="fees.php">General Fees</a>.</div>
              <?php endforeach; ?>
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
                <form method="post" onsubmit="this.querySelector('button[type=submit]').disabled = true; return true;">
                  <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="action" value="create">
                  <input type="hidden" name="session" value="<?= $h($year) ?>">
                  <input type="hidden" name="term" value="<?= (int) $term ?>">
                  <input type="hidden" name="class_id" value="<?= (int) $classId ?>">
                  <?php foreach ($types as $t): ?><input type="hidden" name="types[]" value="<?= $h($t) ?>"><?php endforeach; ?>
                  <div class="custom-control custom-checkbox mb-1">
                    <input type="checkbox" class="custom-control-input" id="ciBell" name="notify_bell" value="1" checked>
                    <label class="custom-control-label" for="ciBell">Show it in the parents' notifications on their portal</label>
                  </div>
                  <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="ciEmail" name="notify_email" value="1">
                    <label class="custom-control-label" for="ciEmail">Also email the parents (one email per child, listing the fees and total)</label>
                  </div>
                  <button type="submit" class="btn btn-success" id="ciCreate">Create <?= $count($new) ?></button>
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
