<?php
// Academics > Import Students: add many students at once from an Excel (.xlsx)
// or CSV file. Upload -> preview with row-by-row checks -> confirm. Nothing is
// saved until the preview is confirmed. Rows can optionally link (or create)
// a parent account by the parent's email / phone.
declare(strict_types=1);

$pageTitle  = 'Import Students';
$activePage = 'import-students';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/admission-number.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Column key => [heading in the template, required?]
const IMPORT_COLUMNS = [
    'first_name' => ['First name', true],
    'last_name' => ['Last name', true],
    'gender' => ['Gender', true],
    'class' => ['Class', true],
    'dob' => ['Date of birth', false],
    'admission_no' => ['Admission no', false],
    'join_date' => ['Join date', false],
    'religion' => ['Religion', false],
    'phone' => ['Phone', false],
    'email' => ['Email', false],
    'address' => ['Address', false],
    'city' => ['City', false],
    'state' => ['State', false],
    'country' => ['Country', false],
    'blood_group' => ['Blood group', false],
    'parent_first_name' => ['Parent first name', false],
    'parent_last_name' => ['Parent last name', false],
    'parent_email' => ['Parent email', false],
    'parent_phone' => ['Parent phone', false],
    'relationship' => ['Relationship', false],
];
const IMPORT_MAX_ROWS = 1000;

if (isset($_GET['template'])) {
    sheet_download('student-import-template.csv', array_column(IMPORT_COLUMNS, 0), []);
}

// Classes by lower-cased name (and "name (section)").
$classes = [];
$classByName = [];
foreach ($pdo->query("SELECT c.id, TRIM(c.class) AS class, s.section FROM classes c
        LEFT JOIN sections s ON s.id = c.section_id WHERE c.status = 1 ORDER BY c.section_id, c.class") as $c) {
    $classes[(int) $c['id']] = $c;
    $classByName[mb_strtolower($c['class'])][] = (int) $c['id'];
    if ($c['section'] !== null) {
        $classByName[mb_strtolower($c['class'] . ' (' . trim($c['section']) . ')')][] = (int) $c['id'];
    }
}
$termId = (int) ($pdo->query('SELECT term_id FROM general_settings LIMIT 1')->fetchColumn() ?: 1);

$flash = $_SESSION['import_flash'] ?? null;
unset($_SESSION['import_flash']);
$preview = $_SESSION['import_preview'] ?? null;

$norm = fn(string $s) => preg_replace('/[^a-z]/', '', mb_strtolower($s));

/** Checks one row; returns [clean values, errors, notes]. */
$checkRow = function (array $r, array &$seenAdm) use ($pdo, $classByName): array {
    $errors = [];
    $notes = [];
    foreach (IMPORT_COLUMNS as $k => [$label, $req]) {
        if ($req && ($r[$k] ?? '') === '') {
            $errors[] = "$label is missing";
        }
    }
    $g = mb_strtolower($r['gender']);
    if ($r['gender'] !== '') {
        if (in_array($g, ['m', 'male', 'boy'], true)) {
            $r['gender'] = 'Male';
        } elseif (in_array($g, ['f', 'female', 'girl'], true)) {
            $r['gender'] = 'Female';
        } else {
            $errors[] = 'Gender must be Male or Female';
        }
    }
    $r['class_id'] = null;
    if ($r['class'] !== '') {
        $ids = $classByName[mb_strtolower($r['class'])] ?? [];
        if (count($ids) === 1) {
            $r['class_id'] = $ids[0];
        } elseif (count($ids) > 1) {
            $errors[] = "More than one class is called \"{$r['class']}\"; add the section, e.g. \"{$r['class']} (Primary)\"";
        } else {
            $errors[] = "No class called \"{$r['class']}\"";
        }
    }
    foreach (['dob' => 'Date of birth', 'join_date' => 'Join date'] as $k => $label) {
        $d = sheet_date($r[$k]);
        if ($d === null) {
            $errors[] = "$label \"{$r[$k]}\" is not a date (use 2015-03-27 or 27/03/2015)";
        } else {
            $r[$k] = $d;
        }
    }
    if ($r['email'] !== '' && !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Student email is not valid';
    }
    foreach (['first_name' => 200, 'last_name' => 200, 'phone' => 22, 'blood_group' => 11, 'religion' => 50, 'admission_no' => 30] as $k => $max) {
        if (mb_strlen($r[$k]) > $max) {
            $errors[] = IMPORT_COLUMNS[$k][0] . " is too long ($max characters at most)";
        }
    }
    if ($r['admission_no'] !== '') {
        $key = mb_strtolower($r['admission_no']);
        if (isset($seenAdm[$key])) {
            $errors[] = "Admission no {$r['admission_no']} appears twice in the file";
        }
        $seenAdm[$key] = true;
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE admission_no = ?');
        $st->execute([$r['admission_no']]);
        if ($st->fetchColumn()) {
            $errors[] = "Admission no {$r['admission_no']} is already used";
        }
    } else {
        $notes[] = 'Admission no will be assigned';
    }
    if ($r['first_name'] !== '' && $r['last_name'] !== '') {
        $st = $pdo->prepare('SELECT admission_no FROM students WHERE firstName = ? AND lastName = ? AND status = 1'
            . ($r['dob'] !== '' ? ' AND dob = ?' : '') . ' LIMIT 1');
        $st->execute($r['dob'] !== '' ? [$r['first_name'], $r['last_name'], $r['dob']] : [$r['first_name'], $r['last_name']]);
        if (($dup = $st->fetchColumn()) !== false) {
            $notes[] = 'A student with this name' . ($r['dob'] !== '' ? ' and date of birth' : '') . ' already exists (' . ($dup ?: 'no adm. no') . ')';
        }
    }
    // Parent
    $r['parent_id'] = null;
    $r['parent_new'] = false;
    if ($r['parent_email'] !== '' || $r['parent_phone'] !== '') {
        if ($r['parent_email'] !== '' && !filter_var($r['parent_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Parent email is not valid';
        } else {
            $pid = false;
            if ($r['parent_email'] !== '') {
                $st = $pdo->prepare('SELECT id FROM parents WHERE email = ? LIMIT 1');
                $st->execute([$r['parent_email']]);
                $pid = $st->fetchColumn();
            }
            if ($pid === false && $r['parent_phone'] !== '') {
                $st = $pdo->prepare('SELECT id FROM parents WHERE phoneNumber = ? LIMIT 1');
                $st->execute([$r['parent_phone']]);
                $pid = $st->fetchColumn();
            }
            if ($pid !== false) {
                $r['parent_id'] = (int) $pid;
                $notes[] = 'Links to existing parent';
            } elseif ($r['parent_first_name'] === '' || $r['parent_phone'] === '' || $r['parent_email'] === '') {
                $errors[] = 'Parent not found; to create one give the parent first name, email and phone';
            } else {
                $r['parent_new'] = true;
                $notes[] = 'Creates a new parent account (password: parent phone)';
            }
        }
    }
    return [$r, $errors, $notes];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        // A file above the server's request limit arrives as an empty form (no token, no file).
        require_once __DIR__ . '/../csrf-check.php';
        $tooLarge = csrf_post_too_large();
        if ($tooLarge !== '') {
            throw new RuntimeException('That file is too large: this server accepts at most ' . $tooLarge . ' at a time. Please choose a smaller file and try again.');
        }
        if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Invalid session. Please refresh and try again.');
        }
        if ($action === 'upload') {
            $f = $_FILES['file'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Choose a file to upload.');
            }
            if ($f['size'] > 5 * 1024 * 1024) {
                throw new RuntimeException('The file is larger than 5 MB.');
            }
            $rows = sheet_read($f['tmp_name'], (string) $f['name']);
            if (count($rows) < 2) {
                throw new RuntimeException('The file has no students under the heading row.');
            }
            // Match headings to columns, whatever their order.
            $map = [];
            $want = [];
            foreach (IMPORT_COLUMNS as $k => [$label]) {
                $want[$norm($label)] = $k;
            }
            $want += ['firstname' => 'first_name', 'surname' => 'last_name', 'sex' => 'gender', 'dateofbirth' => 'dob',
                'dob' => 'dob', 'admissionnumber' => 'admission_no', 'admno' => 'admission_no', 'phonenumber' => 'phone'];
            foreach (array_shift($rows) as $i => $head) {
                $key = $want[$norm($head)] ?? null;
                if ($key !== null && !in_array($key, $map, true)) {
                    $map[$i] = $key;
                }
            }
            foreach (['first_name', 'last_name', 'gender', 'class'] as $k) {
                if (!in_array($k, $map, true)) {
                    throw new RuntimeException('The heading row needs a "' . IMPORT_COLUMNS[$k][0] . '" column. Download the template to see the headings.');
                }
            }
            if (count($rows) > IMPORT_MAX_ROWS) {
                throw new RuntimeException('Import at most ' . IMPORT_MAX_ROWS . ' students at a time. Split the file and upload each part.');
            }
            $seenAdm = [];
            $out = [];
            foreach ($rows as $n => $cells) {
                $r = array_fill_keys(array_keys(IMPORT_COLUMNS), '');
                foreach ($map as $i => $k) {
                    $r[$k] = trim((string) ($cells[$i] ?? ''));
                }
                [$r, $errors, $notes] = $checkRow($r, $seenAdm);
                $out[] = ['line' => $n + 2, 'data' => $r, 'errors' => $errors, 'notes' => $notes];
            }
            // Same new parent on several rows (siblings): create once.
            $newParents = [];
            foreach ($out as &$o) {
                if ($o['data']['parent_new']) {
                    $key = mb_strtolower($o['data']['parent_email']);
                    if (isset($newParents[$key])) {
                        $o['notes'] = array_map(fn($x) => str_starts_with($x, 'Creates a new parent') ? 'Same new parent as line ' . $newParents[$key] : $x, $o['notes']);
                    } else {
                        $newParents[$key] = $o['line'];
                    }
                }
            }
            unset($o);
            $_SESSION['import_preview'] = ['file' => (string) $f['name'], 'rows' => $out, 'session' => $curr_session];
            header('Location: import-students.php');
            exit;
        }
        if ($action === 'cancel') {
            unset($_SESSION['import_preview']);
            header('Location: import-students.php');
            exit;
        }
        if ($action === 'confirm') {
            if (!$preview) {
                throw new RuntimeException('Nothing to import. Upload the file again.');
            }
            $ok = array_values(array_filter($preview['rows'], fn($o) => !$o['errors']));
            if (!$ok) {
                throw new RuntimeException('No rows are ready to import. Fix the file and upload it again.');
            }
            $insStudent = $pdo->prepare('INSERT INTO students (admission_no, firstName, lastName, gender, dob, class_id, init_class_id,
                term, session, address, phoneNumber, religion, email, city, state, country, bloodGroup, join_date, status, modified_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
            $insParent = $pdo->prepare('INSERT INTO parents (firstName, lastName, email, phoneNumber, role, password, status)
                VALUES (?, ?, ?, ?, ?, ?, 1)');
            $findParent = $pdo->prepare('SELECT id FROM parents WHERE email = ? LIMIT 1');
            $link = $pdo->prepare('INSERT INTO parent_student (parent_id, student_id, relationship_type, status, modified_by) VALUES (?, ?, ?, 1, ?)');
            $nul = fn($v) => $v === '' ? null : $v;
            $added = 0;
            $parentsCreated = 0;
            $linked = 0;
            $pdo->beginTransaction();
            foreach ($ok as $o) {
                $r = $o['data'];
                $adm = $r['admission_no'] !== '' ? $r['admission_no'] : next_admission_no($pdo);
                $insStudent->execute([$adm, $r['first_name'], $r['last_name'], $r['gender'], $nul($r['dob']), $r['class_id'], $r['class_id'],
                    $termId, $preview['session'], $nul($r['address']), $nul($r['phone']), $nul($r['religion']), $nul($r['email']),
                    $nul($r['city']), $nul($r['state']), $nul($r['country']), $nul($r['blood_group']), $nul($r['join_date']), (int) $user_id]);
                $sid = (int) $pdo->lastInsertId();
                $added++;
                $pid = $r['parent_id'];
                if ($pid === null && $r['parent_new']) {
                    $findParent->execute([$r['parent_email']]);
                    $pid = $findParent->fetchColumn() ?: null; // created for an earlier sibling row
                    if ($pid === null) {
                        $insParent->execute([$r['parent_first_name'], $nul($r['parent_last_name']), $r['parent_email'], $r['parent_phone'],
                            $nul($r['relationship']), password_hash($r['parent_phone'], PASSWORD_DEFAULT)]);
                        $pid = (int) $pdo->lastInsertId();
                        $parentsCreated++;
                    }
                }
                if ($pid !== null) {
                    $link->execute([(int) $pid, $sid, $nul($r['relationship']), (int) $user_id]);
                    $linked++;
                }
            }
            $pdo->commit();
            unset($_SESSION['import_preview']);
            $skipped = count($preview['rows']) - count($ok);
            $_SESSION['import_flash'] = ['type' => 'success', 'message' => "$added student" . ($added === 1 ? '' : 's') . ' imported'
                . ($linked ? ", $linked linked to a parent" : '') . ($parentsCreated ? ", $parentsCreated new parent account" . ($parentsCreated === 1 ? '' : 's') : '')
                . ($skipped ? ". $skipped row" . ($skipped === 1 ? ' was' : 's were') . ' skipped because of errors.' : '.')];
            header('Location: import-students.php');
            exit;
        }
        throw new RuntimeException('Unknown action.');
    } catch (RuntimeException $e) {
        $_SESSION['import_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('import-students: ' . $e->getMessage());
        $_SESSION['import_flash'] = ['type' => 'danger', 'message' => 'The import failed and nothing was saved. Please check the file and try again.'];
    }
    header('Location: import-students.php');
    exit;
}

$okCount = $preview ? count(array_filter($preview['rows'], fn($o) => !$o['errors'])) : 0;
$badCount = $preview ? count($preview['rows']) - $okCount : 0;

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Import Students</h2>
            <p class="text-muted mb-0">Add many students at once from an Excel or CSV file. You see a preview before anything is saved.</p>
          </div>
          <div class="col-auto mt-2 mt-md-0">
            <a class="btn btn-outline-primary" href="import-students.php?template=1"><span class="fe fe-download mr-2"></span>Download template</a>
          </div>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (!$preview): ?>
          <div class="row">
            <div class="col-lg-6 mb-4">
              <div class="card shadow h-100">
                <div class="card-body">
                  <h5 class="card-title">1. Upload the file</h5>
                  <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="upload">
                    <div class="form-group">
                      <label for="file">Excel (.xlsx) or CSV file</label>
                      <input type="file" class="form-control-file" id="file" name="file" accept=".csv,.xlsx" required>
                    </div>
                    <p class="text-muted small">Students are added to <strong><?= $h($curr_session) ?></strong>, the current
                      academic year. Up to <?= IMPORT_MAX_ROWS ?> students per file.</p>
                    <button type="submit" class="btn btn-primary"><span class="fe fe-upload mr-2"></span>Upload and check</button>
                  </form>
                </div>
              </div>
            </div>
            <div class="col-lg-6 mb-4">
              <div class="card shadow h-100">
                <div class="card-body">
                  <h5 class="card-title">How to fill the file</h5>
                  <ul class="small pl-3 mb-2">
                    <li>Keep the heading row from the template. Columns can be in any order; extra columns are ignored.</li>
                    <li><strong>Required:</strong> First name, Last name, Gender (Male/Female), Class.</li>
                    <li><strong>Class</strong> must match a class name below exactly (spelling, not capitals).</li>
                    <li><strong>Dates:</strong> 2015-03-27 or 27/03/2015 (day first).</li>
                    <li>Leave <strong>Admission no</strong> blank to have one assigned automatically.</li>
                    <li><strong>Parent:</strong> give the parent's email or phone to link an existing parent. For a new parent,
                      give their first name, email and phone; their first password is their phone number.</li>
                  </ul>
                  <details class="small">
                    <summary>Class names (<?= count($classes) ?>)</summary>
                    <div class="mt-2"><?php foreach ($classes as $c): ?><span class="badge badge-light mr-1 mb-1"><?= $h($c['class']) ?></span><?php endforeach; ?></div>
                  </details>
                </div>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="card shadow mb-4">
            <div class="card-body">
              <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div class="mb-2">
                  <h5 class="card-title mb-1">2. Check and confirm</h5>
                  <div class="text-muted"><?= $h($preview['file']) ?> &middot;
                    <span class="text-success"><?= $okCount ?> ready</span>
                    <?php if ($badCount): ?>&middot; <span class="text-danger"><?= $badCount ?> with errors (will be skipped)</span><?php endif; ?>
                  </div>
                </div>
                <div class="mb-2">
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-outline-secondary">Cancel</button>
                  </form>
                  <form method="post" class="d-inline" id="confirmForm">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button class="btn btn-primary" <?= $okCount ? '' : 'disabled' ?>>
                      <span class="fe fe-check mr-2"></span>Import <?= $okCount ?> student<?= $okCount === 1 ? '' : 's' ?></button>
                  </form>
                </div>
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-hover">
                  <thead><tr><th>Line</th><th>Name</th><th>Gender</th><th>Class</th><th>Date of birth</th><th>Adm. no</th><th>Parent</th><th>Check</th></tr></thead>
                  <tbody>
                    <?php foreach ($preview['rows'] as $o): $d = $o['data']; ?>
                      <tr class="<?= $o['errors'] ? 'table-danger' : '' ?>">
                        <td><?= (int) $o['line'] ?></td>
                        <td><?= $h($d['first_name'] . ' ' . $d['last_name']) ?></td>
                        <td><?= $h($d['gender']) ?></td>
                        <td><?= $h($d['class']) ?></td>
                        <td><?= $h($d['dob']) ?></td>
                        <td><?= $d['admission_no'] !== '' ? $h($d['admission_no']) : '<span class="text-muted">auto</span>' ?></td>
                        <td><?= $h(trim($d['parent_first_name'] . ' ' . $d['parent_last_name']) ?: ($d['parent_email'] ?: $d['parent_phone'])) ?></td>
                        <td class="small">
                          <?php foreach ($o['errors'] as $e): ?><div class="text-danger"><span class="fe fe-x-circle mr-1"></span><?= $h($e) ?></div><?php endforeach; ?>
                          <?php foreach ($o['notes'] as $n): ?><div class="text-muted"><?= $h($n) ?></div><?php endforeach; ?>
                          <?php if (!$o['errors'] && !$o['notes']): ?><span class="text-success"><span class="fe fe-check"></span> Ready</span><?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#confirmForm').on('submit', function () {
    $(this).find('button').prop('disabled', true).text('Importing…');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
