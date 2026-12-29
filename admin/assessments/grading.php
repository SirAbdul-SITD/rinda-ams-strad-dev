<?php
// Assessments > Grading (admin portal): grade bands and the "best N C.A.s" rule used on
// every report card. Same page and rules as super-admin Settings > Grading (shared data).
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!admin_can($pdo, 'grading')) {
    $GLOBALS['activity_refused'] = true;
    $_SESSION['assess_flash'] = 'Changing grading is not allowed for admins. Ask the super admin to allow it in Settings > Permissions.';
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../includes/term-grading.php';
require_once __DIR__ . '/../../includes/result-marks.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = fn($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

grading_ensure($pdo);
// An earlier term chosen above the form, or null: the grading in use, from the current term on.
$one = grading_term_asked($pdo, $_POST['for'] ?? $_GET['term'] ?? '');
$here = 'grading.php' . ($one ? '?' . http_build_query(['term' => $one['session'] . '|' . $one['term']]) : '');

$flash = $_SESSION['grading_flash'] ?? null;
unset($_SESSION['grading_flash']);
$old = $_SESSION['grading_old'] ?? null;
unset($_SESSION['grading_old']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $result = ['type' => 'danger', 'message' => 'Unknown action.'];
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        if (!$one && isset($_POST['for'])) {
            throw new RuntimeException('That term was not found. Nothing was saved.'); // never save it as the grading of now
        }
        if ($action === 'save') {
            $best = (int) ($_POST['ca_best_count'] ?? 0);
            if ($best < 1 || $best > 20) {
                throw new RuntimeException('The number of C.A.s that count must be between 1 and 20.');
            }
            $bands = [];
            $mins = (array) ($_POST['min'] ?? []);
            foreach ($mins as $i => $minRaw) {
                $minRaw = trim((string) $minRaw);
                $maxRaw = trim((string) ($_POST['max'][$i] ?? ''));
                $grade = trim((string) ($_POST['grade'][$i] ?? ''));
                $remark = trim((string) ($_POST['remark'][$i] ?? ''));
                if ($minRaw === '' && $maxRaw === '' && $grade === '' && $remark === '') {
                    continue; // empty row
                }
                if (!is_numeric($minRaw) || !is_numeric($maxRaw)) {
                    throw new RuntimeException("Enter a number for both the lowest and highest score of grade \"$grade\".");
                }
                $min = (float) $minRaw;
                $max = (float) $maxRaw;
                if ($min < 0 || $max > 1000 || $min > $max) {
                    throw new RuntimeException("Grade \"$grade\": the lowest score ($minRaw) must not be above the highest ($maxRaw).");
                }
                if ($grade === '' || mb_strlen($grade) > 10) {
                    throw new RuntimeException('Every band needs a grade of up to 10 characters (e.g. A+).');
                }
                if (mb_strlen($remark) > 60) {
                    throw new RuntimeException("The remark for grade \"$grade\" is too long (60 characters at most).");
                }
                $bands[] = ['min' => $min, 'max' => $max, 'grade' => $grade, 'remark' => $remark];
            }
            if (!$bands) {
                throw new RuntimeException('Add at least one grade band.');
            }
            usort($bands, fn($a, $b) => $b['min'] <=> $a['min']);
            $grades = [];
            for ($i = 0; $i < count($bands); $i++) {
                $g = mb_strtolower($bands[$i]['grade']);
                if (isset($grades[$g])) {
                    throw new RuntimeException("Grade \"{$bands[$i]['grade']}\" is listed twice.");
                }
                $grades[$g] = true;
                if ($i > 0 && $bands[$i]['max'] >= $bands[$i - 1]['min']) {
                    throw new RuntimeException("Grades \"{$bands[$i]['grade']}\" and \"{$bands[$i - 1]['grade']}\" overlap. "
                        . 'Each score must fall in one band only.');
                }
            }
            // What looks like a slip is asked about once; what was already saved like that is not asked again.
            $typed = md5(json_encode([$bands, $best]));
            $when = $one ? [$one['session'], $one['term']] : [null, null];
            $before = array_map(fn($b) => ['min' => $b['min_score'], 'max' => $b['max_score'], 'grade' => $b['grade']], grading_scale($pdo, ...$when));
            $questions = array_diff(grading_questions($pdo, $bands, $best), grading_questions($pdo, $before, grading_best_ca($pdo, ...$when)));
            if ($questions && ($_POST['sure'] ?? '') !== $typed) {
                $ask = $typed;
                throw new RuntimeException('Not saved yet. ' . implode(' ', $questions) . ' Correct it, or press "Save anyway" if this is right.');
            }
            $msg = $one ? grading_save_term($pdo, $one['session'], $one['term'], $bands, $best, 'admin', (int) $user_id, (string) $full_name)
                : grading_save($pdo, $bands, $best, 'admin', (int) $user_id, (string) $full_name);
            unset($_SESSION['grading_old']);
            $result = ['type' => 'success', 'message' => $msg];
        } elseif ($action === 'absent') { // the rule for ABS (includes/mark-absent.php)
            if (!in_array($_POST['absent'] ?? '', ['empty', 'zero'], true)) {
                throw new RuntimeException('Choose what an absent exam does to the total.');
            }
            $result = ['type' => 'success', 'message' => absent_rule_save($pdo, $_POST['absent'] === 'zero', $one, 'admin', (int) $user_id, (string) $full_name)];
        } elseif ($action === 'reset' && !$one) {
            $msg = grading_save($pdo, grading_default_scale(), 4, 'admin', (int) $user_id, (string) $full_name);
            $result = ['type' => 'success', 'message' => 'These are the original bands and best 4 C.A.s again. ' . $msg];
        }
    } catch (RuntimeException $e) {
        $result = ['type' => isset($ask) ? 'warning' : 'danger', 'message' => $e->getMessage()];
        if ($action === 'save') {
            $rows = [];
            foreach ((array) ($_POST['min'] ?? []) as $i => $v) {
                $rows[] = ['min_score' => (string) $v, 'max_score' => (string) ($_POST['max'][$i] ?? ''),
                    'grade' => (string) ($_POST['grade'][$i] ?? ''), 'remark' => (string) ($_POST['remark'][$i] ?? '')];
            }
            $_SESSION['grading_old'] = ['best' => (string) ($_POST['ca_best_count'] ?? ''), 'rows' => $rows, 'sure' => $ask ?? ''];
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('grading: ' . $e->getMessage());
        $result = ['type' => 'danger', 'message' => 'Could not save the grading.'];
    }
    $_SESSION['grading_flash'] = $result;
    header('Location: ' . $here);
    exit;
}

$nowTerm = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_NUM) ?: [null, null];
$shown = $one ? [$one['session'], $one['term']] : $nowTerm;
$scale = $old['rows'] ?? grading_scale($pdo, ...$shown);
$best = $old['best'] ?? grading_best_ca($pdo, ...$shown);
$fmtVal = fn($v) => is_numeric($v) ? $num($v) : (string) $v;

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Grading - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-9">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Grading</h2>
            <p class="text-muted mb-0">How report cards turn a subject total into a grade. A change counts from the current term on.
              Report cards of earlier terms stay as they are.</p>
          </div>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <?= grading_term_picker($pdo, $one) ?>
        <?php if ($one): ?><h2 class="h5 mb-3">Grading of <?= $h(term_words($one['session'], $one['term'])) ?></h2><?php endif; ?>

        <form method="post" id="gradingForm"<?= $one ? ' data-question="' . $h(grading_term_question($one)) . '"' : '' ?>>
          <?php if ($one): ?><input type="hidden" name="for" value="<?= $h($one['session'] . '|' . $one['term']) ?>"><?php endif; ?>
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="save">
          <?php if (!empty($old['sure'])): ?><input type="hidden" name="sure" value="<?= $h($old['sure']) ?>"><?php endif; ?>

          <div class="card shadow mb-4">
            <div class="card-body">
              <h5 class="card-title mb-1">Subject total</h5>
              <p class="text-muted small">Each subject total is the student's best C.A. scores plus the exam.<?php if ($from = result_blank_from($pdo)): ?>
                An empty exam box means the mark is not entered yet: the subject gets no grade and is left out of the average and position until it is typed. Type 0 for a student who scored 0.
                This applies from <?= $h([1 => 'First Term', 'Second Term', 'Third Term'][$from['term']] . ' ' . $from['session']) ?>; report cards of earlier terms stay as they were.<?php endif; ?></p>
              <div class="form-inline">
                <label for="ca_best_count" class="mr-2">Count the best</label>
                <input type="number" class="form-control mr-2" style="width:90px" id="ca_best_count" name="ca_best_count"
                  min="1" max="20" required value="<?= $h($best) ?>">
                <span>C.A. scores, plus the exam.</span>
              </div>
            </div>
          </div>

          <div class="card shadow mb-4">
            <div class="card-body">
              <h5 class="card-title mb-1">Grade bands</h5>
              <p class="text-muted small">A total that falls between two bands (e.g. 89.5) takes the lower band. A total
                above the top band takes the top band.</p>
              <div class="table-responsive">
                <table class="table table-sm" id="bandsTable">
                  <thead><tr><th style="width:18%">From</th><th style="width:18%">To</th><th style="width:16%">Grade</th>
                    <th>Remark</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($scale as $b): ?>
                      <tr>
                        <td><input class="form-control form-control-sm" name="min[]" inputmode="decimal" value="<?= $h($fmtVal($b['min_score'])) ?>" aria-label="Lowest score"></td>
                        <td><input class="form-control form-control-sm" name="max[]" inputmode="decimal" value="<?= $h($fmtVal($b['max_score'])) ?>" aria-label="Highest score"></td>
                        <td><input class="form-control form-control-sm" name="grade[]" maxlength="10" value="<?= $h($b['grade']) ?>" aria-label="Grade"></td>
                        <td><input class="form-control form-control-sm" name="remark[]" maxlength="60" value="<?= $h($b['remark']) ?>" aria-label="Remark"></td>
                        <td class="text-right"><button type="button" class="btn btn-sm btn-outline-danger remove-band" title="Remove band">
                          <span class="fe fe-trash-2"></span></button></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <button type="button" class="btn btn-sm btn-outline-primary" id="addBand"><span class="fe fe-plus mr-1"></span>Add band</button>
            </div>
          </div>

          <div class="d-flex flex-wrap justify-content-between mb-5">
            <button type="submit" class="btn btn-primary mb-2"><span class="fe fe-save mr-2"></span><span id="saveWord"><?= !empty($old['sure']) ? 'Save anyway' : ($one ? 'Save for this term only' : 'Save grading') ?></span></button>
            <?php if (!$one): ?><button type="submit" form="resetForm" class="btn btn-outline-secondary mb-2">Reset to original</button><?php endif; ?>
          </div>
        </form>
        <form method="post" id="resetForm">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="reset">
        </form>
        <?= absent_rule_card($pdo, $one, (string) $csrf) ?>
      </div>
    </div>
  </div>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/apps.js"></script>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#addBand').on('click', function () {
    var row = '<tr>'
      + '<td><input class="form-control form-control-sm" name="min[]" inputmode="decimal" aria-label="Lowest score"></td>'
      + '<td><input class="form-control form-control-sm" name="max[]" inputmode="decimal" aria-label="Highest score"></td>'
      + '<td><input class="form-control form-control-sm" name="grade[]" maxlength="10" aria-label="Grade"></td>'
      + '<td><input class="form-control form-control-sm" name="remark[]" maxlength="60" aria-label="Remark"></td>'
      + '<td class="text-right"><button type="button" class="btn btn-sm btn-outline-danger remove-band" title="Remove band"><span class="fe fe-trash-2"></span></button></td>'
      + '</tr>';
    $('#bandsTable tbody').append(row).find('tr:last input:first').focus();
  });
  $(document).on('click', '.remove-band', function () { $(this).closest('tr').remove(); });
  // Changed after the question: it is a new save, checked again.
  $('#gradingForm').on('input', function () { $(this).find('[name=sure]').remove(); $('#saveWord').text(this.dataset.question ? 'Save for this term only' : 'Save grading'); });
  $('#gradingForm').on('submit', function () { return !this.dataset.question || confirm(this.dataset.question); });
  $('#resetForm').on('submit', function () {
    return confirm('Replace the bands with the original A+ to E scale and count the best 4 C.A.s? This counts from the current term on.');
  });
});
</script>
JS;
echo $extraScripts;
?>
</body>

</html>
