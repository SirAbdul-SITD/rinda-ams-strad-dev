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
require_once __DIR__ . '/../../includes/student-number.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';
require_once __DIR__ . '/../../includes/student-record.php';
require_once __DIR__ . '/../../includes/parent-record.php';
require_once __DIR__ . '/../../includes/student-import.php';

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

/** What the preview says about a parent who is not on the list yet. */
function import_parent_note(array $r): string
{
    return 'Creates a new parent account (' . ($r['parent_email'] !== '' && $r['parent_phone'] !== '' ? 'first password: ' . $r['parent_phone']
        : 'signs in with ' . ($r['parent_email'] ?: $r['parent_phone']) . '; give them a sign-in slip') . ')';
}

/** The new parent of an earlier line who is the same person: the same email address or, when one of the two has none, the same phone number. $list: [[..., email, phone], ...]. Answers with the key, or null. */
function import_same_parent(array $list, array $r): ?int
{
    foreach ($list as $k => [, $email, $phone]) {
        if ($email !== '' && $r['parent_email'] !== '' ? mb_strtolower($email) === mb_strtolower($r['parent_email'])
            : phone_key($phone) !== '' && phone_key($phone) === phone_key($r['parent_phone'])) {
            return $k;
        }
    }
    return null;
}

if (isset($_GET['template'])) {
    sheet_download('student-import-template.csv', array_column(IMPORT_COLUMNS, 0), []);
}
if (($_GET['download'] ?? '') === 'mistakes') { // the rows with mistakes of the last file, with what to correct
    if (!empty($_SESSION['import_problems']['rows'])) {
        simport_problems_download($_SESSION['import_problems'], IMPORT_COLUMNS);
    }
    $_SESSION['import_flash'] = ['type' => 'info', 'message' => 'There are no rows with mistakes now. Upload your file again to see them.'];
    header('Location: import-students.php');
    exit;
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

/** Checks one row; returns [clean values, errors, notes, why it is probably a child already added ('' when it is new)]. */
$checkRow = function (array $r, array &$seenAdm, array &$seenChild, int $line) use ($pdo, $classByName): array {
    $errors = [];
    $notes = [];
    $twinNote = '';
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
    if ($r['dob'] !== '' && ($iso = student_dob_iso($r['dob'])) !== '') {
        if (($wrong = student_dob_error($iso)) !== '') {
            $errors[] = $wrong === 'Please enter a correct date of birth.' ? "Date of birth $iso is not correct" : "Date of birth $iso is in the future";
        } else {
            $age = (new DateTimeImmutable($iso))->diff(new DateTimeImmutable('today'))->y;
            if ($age < 1 || $age > 30) {
                $notes[] = 'Check the date of birth: this child would be ' . ($age < 1 ? 'less than 1 year' : "$age years") . ' old';
            }
        }
    }
    // Excel drops the first 0 of a phone number kept as a number: put it back, and say so.
    foreach (['phone' => 'Phone', 'parent_phone' => 'Parent phone'] as $k => $label) {
        [$tidy, $wrong] = phone_tidy($r[$k]);
        if ($wrong === '') {
            if ($tidy !== preg_replace('/[\s-]+/', '', $r[$k])) {
                $notes[] = "$label corrected from {$r[$k]} to $tidy";
            }
            $r[$k] = $tidy;
        } elseif ($k === 'phone') {
            $errors[] = "$label: $wrong";
        }
    }
    if ($r['email'] !== '' && !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Student email is not valid';
    }
    foreach (['first_name' => 200, 'last_name' => 200, 'phone' => 22, 'blood_group' => 11, 'religion' => 50, 'admission_no' => 30, 'email' => 225,
        'address' => 2000, 'city' => 500, 'state' => 200, 'country' => 1000, 'parent_first_name' => 100, 'parent_last_name' => 100, 'parent_email' => 255,
        'relationship' => 50] as $k => $max) {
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
        if (student_ids_by_number($pdo, $r['admission_no'])) { // also when it was saved with a space around it
            $errors[] = "Admission no {$r['admission_no']} is already used";
        }
    } else {
        $notes[] = 'Admission no will be assigned';
    }
    if ($r['first_name'] !== '' && $r['last_name'] !== '') {
        $key = mb_strtolower($r['first_name'] . '|' . $r['last_name'] . '|' . $r['dob']);
        if ($twin = student_twin($pdo, $r['first_name'], $r['last_name'], student_dob_iso($r['dob']))) {
            $sameDay = $r['dob'] !== '' && student_dob_iso($twin['dob']) === $r['dob'];
            $twinNote = 'Probably on the list already: ' . student_twin_text($twin) . ' has the same name' . ($sameDay ? ' and date of birth' : '');
        } elseif (isset($seenChild[$key])) {
            $twinNote = 'The same child as line ' . $seenChild[$key];
        }
        $seenChild[$key] = $seenChild[$key] ?? $line;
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
            $byPhone = null;
            if ($pid === false && $r['parent_phone'] !== '') { // 0803..., +234803... and 803... are one number
                $byPhone = phone_parents($pdo, $r['parent_phone'])[0] ?? null;
                $pid = $byPhone['id'] ?? false;
            }
            if ($pid !== false) {
                $r['parent_id'] = (int) $pid;
                $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name, COALESCE(status, 1) = 1 AS active FROM parents WHERE id = ?");
                $st->execute([(int) $pid]);
                $p = $st->fetch(PDO::FETCH_ASSOC);
                $notes[] = 'Links to existing parent ' . $p['name'] . ($byPhone ? ', who has the same phone number' : '') . ($p['active'] ? '' : ' (inactive: switch the account on again in Parents)');
            } elseif ($r['parent_first_name'] === '') {
                $errors[] = 'Parent not found; to create one give the parent first name as well';
            } elseif (($wrong = phone_tidy($r['parent_phone'])[1]) !== '') {
                $errors[] = "Parent phone: $wrong";
            } else {
                $r['parent_new'] = true;
                $notes[] = import_parent_note($r);
            }
        }
    } elseif ($r['parent_first_name'] !== '' || $r['parent_last_name'] !== '') {
        $notes[] = 'No parent is added: give a phone number or an email';
    }
    return [$r, $errors, $notes, $twinNote];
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
            $seenAdm = $seenChild = [];
            $out = $wrongRows = [];
            foreach ($rows as $n => $cells) {
                $r = array_fill_keys(array_keys(IMPORT_COLUMNS), '');
                foreach ($map as $i => $k) {
                    $r[$k] = student_text((string) ($cells[$i] ?? ''), $k === 'address');
                }
                $typed = $r;
                [$r, $errors, $notes, $twinNote] = $checkRow($r, $seenAdm, $seenChild, $n + 2);
                if ($errors) { // a line that is not imported does not make the next one a double
                    $seenChild = array_filter($seenChild, fn($l) => $l !== $n + 2);
                    $wrongRows[] = ['line' => $n + 2, 'typed' => $typed, 'errors' => $errors];
                }
                $out[] = ['line' => $n + 2, 'data' => $r, 'errors' => $errors, 'notes' => $notes, 'twin' => $twinNote];
            }
            // Same new parent on several rows (siblings): create once.
            $newParents = [];
            $note = fn(array $notes, string $new) => array_map(fn($x) => str_starts_with($x, 'Creates a new parent') ? $new : $x, $notes);
            foreach ($out as $i => $o) {
                if (!$o['data']['parent_new']) {
                    continue;
                }
                $same = import_same_parent($newParents, $o['data']);
                if ($same === null) {
                    $newParents[] = [$i, $o['data']['parent_email'], $o['data']['parent_phone']];
                    continue;
                }
                $first = $newParents[$same][0];
                $out[$i]['notes'] = $note($o['notes'], 'Same new parent as line ' . $out[$first]['line']);
                if ($newParents[$same][1] === '' && $o['data']['parent_email'] !== '') { // only this line has the email address
                    $newParents[$same][1] = $out[$first]['data']['parent_email'] = $o['data']['parent_email'];
                    $out[$first]['notes'] = $note($out[$first]['notes'], import_parent_note($out[$first]['data']));
                }
            }
            $_SESSION['import_preview'] = ['file' => (string) $f['name'], 'rows' => $out, 'session' => $curr_session];
            $_SESSION['import_problems'] = $wrongRows ? ['file' => (string) $f['name'], 'rows' => $wrongRows] : null;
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
            // The ticked lines, as one list ("2,3,7"): a box per row would pass the server's limit of fields in one form.
            $picked = array_flip(array_filter(explode(',', (string) ($_POST['lines'] ?? '')), 'ctype_digit'));
            $ok = array_values(array_filter($preview['rows'], fn($o) => !$o['errors'] && isset($picked[$o['line']])));
            if (!$ok) {
                throw new RuntimeException('Tick at least one student to import. Rows with errors must be corrected in the file first.');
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
            $needSlip = false;
            $linked = 0;
            @set_time_limit(300); // a first password for every new parent takes the server a moment each
            $sids = $madeParents = $links = []; // for Past imports
            $remember = simport_ensure($pdo); // before the transaction: making a table ends one
            $newIds = $newParents = []; // new parents: by phone number, and as import_same_parent() keeps them
            $pdo->beginTransaction();
            foreach ($ok as $o) {
                $r = $o['data'];
                $adm = $r['admission_no'] !== '' ? $r['admission_no'] : next_admission_no($pdo);
                $insStudent->execute([$adm, $r['first_name'], $r['last_name'], $r['gender'], $nul($r['dob']), $r['class_id'], $r['class_id'],
                    $termId, $preview['session'], $nul($r['address']), $nul($r['phone']), $nul($r['religion']), $nul($r['email']),
                    $nul($r['city']), $nul($r['state']), $nul($r['country']), $nul($r['blood_group']), $nul($r['join_date']), (int) $user_id]);
                $sid = (int) $pdo->lastInsertId();
                $sids[] = $sid;
                $added++;
                $pid = $r['parent_id'];
                if ($pid === null && $r['parent_new']) {
                    $same = import_same_parent($newParents, $r);
                    $pid = $same === null ? null : $newParents[$same][0]; // created for an earlier sibling row
                    if ($pid === null && $r['parent_email'] !== '') {
                        $findParent->execute([$r['parent_email']]);
                        $pid = $findParent->fetchColumn() ?: null;
                    }
                    $pid = $pid ?? (isset($newIds[phone_key($r['parent_phone'])]) ? null : (phone_parents($pdo, $r['parent_phone'])[0]['id'] ?? null)); // added by hand since the preview
                    if ($pid === null) {
                        $insParent->execute([$r['parent_first_name'], $nul($r['parent_last_name']), $nul($r['parent_email']), $nul($r['parent_phone']),
                            $nul($r['relationship']), parent_first_password($r['parent_phone'])]);
                        $pid = (int) $pdo->lastInsertId();
                        $madeParents[] = $pid;
                        $parentsCreated++;
                        $newIds[phone_key($r['parent_phone'])] = $pid;
                        $newParents[] = [$pid, $r['parent_email'], $r['parent_phone']];
                        $needSlip = $needSlip || $r['parent_email'] === '' || $r['parent_phone'] === '';
                    }
                }
                if ($pid !== null) {
                    $link->execute([(int) $pid, $sid, $nul($r['relationship']), (int) $user_id]);
                    $links[] = (int) $pdo->lastInsertId();
                    $linked++;
                }
            }
            $importId = $remember ? simport_record($pdo, (string) $preview['file'], (string) $preview['session'], (int) $user_id, (string) $full_name, $sids, $madeParents, $links) : 0;
            $pdo->commit();
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Students imported', 'academics/import-students.php',
                $added . ' student' . ($added === 1 ? '' : 's') . ', ' . $parentsCreated . ' new parent' . ($parentsCreated === 1 ? '' : 's') . ' from ' . $preview['file']);
            unset($_SESSION['import_preview']);
            $bad = count(array_filter($preview['rows'], fn($o) => (bool) $o['errors']));
            $left = count($preview['rows']) - count($ok) - $bad;
            $_SESSION['import_flash'] = ['type' => 'success', 'message' => "$added student" . ($added === 1 ? '' : 's') . ' imported'
                . ($linked ? ", $linked linked to a parent" : '') . ($parentsCreated ? ", $parentsCreated new parent account" . ($parentsCreated === 1 ? '' : 's') : '')
                . '.' . ($bad ? " $bad row" . ($bad === 1 ? ' was' : 's were') . ' skipped because of errors.' : '')
                . ($left ? " $left row" . ($left === 1 ? ' was' : 's were') . ' left out because ' . ($left === 1 ? 'it was' : 'they were') . ' not ticked.' : '')
                . ($parentsCreated ? ($needSlip ? ' New parents need a sign-in slip: it says how to sign in and has their first password.'
                    : ' New parents sign in with their email, and their phone number (as on their page in Parents) is the first password. You can also give them sign-in slips.') : ''),
                'slips' => $parentsCreated > 0, 'import' => $importId];
            header('Location: import-students.php');
            exit;
        }
        throw new RuntimeException('Unknown action.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('import-students: ' . $e->getMessage());
        $_SESSION['import_flash'] = ['type' => 'danger', 'message' => 'The import failed and nothing was saved. Please check the file and try again.'];
    } catch (RuntimeException $e) {
        $_SESSION['import_flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
    }
    header('Location: import-students.php');
    exit;
}

// Ready rows are ticked, probable doubles are not (the office may tick them), rows with errors cannot be.
$badCount = $preview ? count(array_filter($preview['rows'], fn($o) => (bool) $o['errors'])) : 0;
$twinCount = $preview ? count(array_filter($preview['rows'], fn($o) => !$o['errors'] && !empty($o['twin']))) : 0;
$okCount = $preview ? count($preview['rows']) - $badCount - $twinCount : 0;
$ticked = $preview ? implode(',', array_column(array_filter($preview['rows'], fn($o) => !$o['errors'] && empty($o['twin'])), 'line')) : '';

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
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
            <a class="btn btn-outline-primary" href="student-imports.php"><span class="fe fe-clock mr-2"></span>Past imports</a>
            <a class="btn btn-outline-primary" href="import-students.php?template=1"><span class="fe fe-download mr-2"></span>Download template</a>
          </div>
        </div>
        <?php require_once __DIR__ . '/../../includes/setup-guide.php'; echo setup_first($pdo, 'year') ?: setup_first($pdo, 'classes'); ?>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?><?php if (!empty($flash['slips'])): ?> <a class="alert-link" href="parent-slips.php?show=new">Make sign-in slips</a><?php endif; ?><?php if (!empty($flash['import'])): ?><?= !empty($flash['slips']) ? ' &middot;' : '' ?> <a class="alert-link" href="student-imports.php?id=<?= (int) $flash['import'] ?>">See or undo this import</a><?php endif; ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['import_problems']['rows'])): $wrong = count($_SESSION['import_problems']['rows']); ?>
          <div class="alert alert-warning d-flex flex-wrap align-items-center" style="gap:.75rem">
            <span class="mr-auto" style="flex:1 1 16rem"><strong><?= $wrong ?> row<?= $wrong === 1 ? '' : 's' ?> with mistakes</strong> in <?= $h($_SESSION['import_problems']['file']) ?>.
              The Excel file says what to correct in each row. Correct it and upload the same file here.</span>
            <a class="btn btn-secondary" href="import-students.php?download=mistakes"><span class="fe fe-download mr-2"></span>Download <?= $wrong === 1 ? 'this row' : 'these rows' ?></a>
          </div>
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
                      give their first name and a phone number, an email or both. Afterwards you print their sign-in slips.</li>
                    <li><strong>Phone numbers:</strong> Excel often drops the first 0. Rinda puts it back and shows you.</li>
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
                    <?php if ($twinCount): ?>&middot; <?= $twinCount ?> probably on the list already (not ticked)<?php endif; ?>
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
                    <input type="hidden" name="lines" id="lines" value="<?= $h($ticked) ?>">
                    <button class="btn btn-primary" id="importBtn" <?= $okCount ? '' : 'disabled' ?>>
                      <span class="fe fe-check mr-2"></span><span id="importText">Import <?= $okCount ?> student<?= $okCount === 1 ? '' : 's' ?></span></button>
                  </form>
                </div>
              </div>
              <p class="text-muted">Only ticked rows are imported.<?= $twinCount ? ' A child who is probably on the list already is not ticked: tick the box only if it is a different child.' : '' ?></p>
              <div class="table-responsive">
                <table class="table table-sm table-hover" id="importRows">
                  <thead><tr><th>Import</th><th>Line</th><th>Name</th><th>Gender</th><th>Class</th><th>Date of birth</th><th>Adm. no</th><th>Parent</th><th>Check</th></tr></thead>
                  <tbody>
                    <?php foreach ($preview['rows'] as $o): $d = $o['data']; ?>
                      <tr class="<?= $o['errors'] ? 'table-danger' : '' ?>">
                        <td><input type="checkbox" class="pick" value="<?= (int) $o['line'] ?>" aria-label="Import <?= $h($d['first_name'] . ' ' . $d['last_name']) ?>, line <?= (int) $o['line'] ?>"<?= $o['errors'] ? ' disabled' : (empty($o['twin']) ? ' checked' : '') ?>></td>
                        <td><?= (int) $o['line'] ?></td>
                        <td><?= $h($d['first_name'] . ' ' . $d['last_name']) ?><?php if (!$o['errors'] && !empty($o['twin'])): ?> <small class="text-warning d-block d-md-none">Probably on the list already</small><?php endif; ?></td>
                        <td><?= $h($d['gender']) ?></td>
                        <td><?= $h($d['class']) ?></td>
                        <td><?= $h($d['dob']) ?></td>
                        <td><?= $d['admission_no'] !== '' ? $h($d['admission_no']) : '<span class="text-muted">auto</span>' ?></td>
                        <td><?= $h(trim($d['parent_first_name'] . ' ' . $d['parent_last_name']) ?: $d['parent_email']) ?><?php if ($d['parent_phone'] !== ''): ?> <span class="text-muted text-nowrap"><?= $h($d['parent_phone']) ?></span><?php endif; ?></td>
                        <td class="small">
                          <?php foreach ($o['errors'] as $e): ?><div class="text-danger"><span class="fe fe-x-circle mr-1"></span><?= $h($e) ?></div><?php endforeach; ?>
                          <?php if (!empty($o['twin'])): ?><div class="text-warning"><span class="fe fe-alert-triangle mr-1"></span><?= $h($o['twin']) ?></div><?php endif; ?>
                          <?php foreach ($o['notes'] as $n): ?><div class="text-muted"><?= $h($n) ?></div><?php endforeach; ?>
                          <?php if (!$o['errors'] && !$o['notes'] && empty($o['twin'])): ?><span class="text-success"><span class="fe fe-check"></span> Ready</span><?php endif; ?>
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
  function count() {
    var on = $('#importRows .pick:checked').map(function () { return this.value; }).get();
    $('#lines').val(on.join(','));
    $('#importText').text('Import ' + on.length + ' student' + (on.length === 1 ? '' : 's'));
    $('#importBtn').prop('disabled', !on.length);
  }
  if ($('#importRows').length) { count(); }
  $('#importRows').on('change', '.pick', count);
  $('#confirmForm').on('submit', function () {
    $(this).find('button').prop('disabled', true).text('Importing…');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
