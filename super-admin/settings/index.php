<?php
// Settings > School & Term: school details, the current academic year and
// term, days opened/closed (printed on report cards) and term dates.
declare(strict_types=1);

$pageTitle  = 'School & Term';
$activePage = 'settings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/school-logo.php';
require_once __DIR__ . '/../../includes/term-change.php';
require_once __DIR__ . '/../../includes/result-lock.php';
require_once __DIR__ . '/../../includes/setup-guide.php';
require_once __DIR__ . '/../../includes/academic-year.php';
result_blank_from($pdo); // kept before the current term can be changed here
require_once __DIR__ . '/../academics/admission-number.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

const TERM_NAMES = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

// Payments & links: column => [label, max length, kind, help]
const LINK_FIELDS = [
    'bank_name' => ['Bank name', 100, 'text', ''],
    'bank_account_name' => ['Account name', 200, 'text', 'The name on the bank account, as the bank writes it.'],
    'bank_account_number' => ['Account number', 30, 'text', 'Shown to parents in payment instructions and emails.'],
    'site_url' => ['Main website address', 255, 'url', 'The address of your school\'s Rinda website, e.g. https://www.yourschool.com. Pictures in the parent portal come from here.'],
    'parent_portal_url' => ['Parent portal address', 255, 'url', 'The page where parents sign in. It is the link in emails to parents, e.g. https://www.yourschool.com/parent.'],
    'application_portal_url' => ['Application portal address', 255, 'url', 'The page where families apply for a place. It is the link in admission emails, e.g. https://www.yourschool.com/application.'],
    'mail_from_email' => ['Send emails from', 255, 'email', 'The address families see as the sender, e.g. office@yourschool.com. If your website technician has set up a mailbox for sending (see Email sending below), that one is used instead.'],
    'notify_emails' => ['Notify about new applications', 1000, 'emails', 'Who gets an email when a family applies. One or more email addresses, separated by commas. Left empty, the school email above gets it.'],
];

$flash = $_SESSION['school_settings_flash'] ?? null;
unset($_SESSION['school_settings_flash']);
$flashAt = $flash['at'] ?? ''; // the card a message belongs to; '' = top of the page
$errors = [];

$row = $pdo->query('SELECT * FROM general_settings ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];

// days_closed and academic_terms come from the migration; until it has run,
// the page still saves everything else.
$hasDaysClosed = (bool) $pdo->query("SHOW COLUMNS FROM general_settings LIKE 'days_closed'")->fetch();
$hasTerms = (bool) $pdo->query("SHOW TABLES LIKE 'academic_terms'")->fetch();
$hasTermDays = $hasTerms && $hasDaysClosed && term_days_ready($pdo); // days opened and closed kept per term
$hasLinks = (bool) $pdo->query("SHOW COLUMNS FROM general_settings LIKE 'notify_emails'")->fetch();
$hasAppFees = (bool) $pdo->query("SHOW COLUMNS FROM general_settings LIKE 'application_fees'")->fetch();
// Application fee: one amount per school section, plus one for any section left blank.
$feeSections = $pdo->query('SELECT id, section FROM sections ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$appFees = school_application_fee_list((string) ($row['application_fees'] ?? ''));
$feeIn = ['default' => (string) $appFees['default']];
foreach ($feeSections as $sec) {
    $feeIn[(int) $sec['id']] = isset($appFees[(int) $sec['id']]) ? (string) $appFees[(int) $sec['id']] : '';
}
$feeShow = fn($v) => $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
// Admission number prefix (app_settings). Blank = the automatic one.
$admPrefixIn = admission_prefix_saved($pdo);
$sessionRows = $pdo->query('SELECT session, status FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_ASSOC);
$sessionNames = array_column($sessionRows, 'session');

$in = [
    'school_name' => (string) ($row['school_name'] ?? ''),
    'email' => (string) ($row['email'] ?? ''),
    'address' => (string) ($row['address'] ?? ''),
    'curr_session' => (string) ($row['curr_session'] ?? ''),
    'term_id' => (int) ($row['term_id'] ?? 1),
    'days_opened' => $row['days_opened'] ?? '',
    'days_closed' => $row['days_closed'] ?? '',
];
foreach (array_keys(LINK_FIELDS) as $k) {
    $in[$k] = (string) ($row[$k] ?? '');
}
// The first school's bank account and web addresses were once copied into every school's empty
// settings. For any other school such a copied value is not its own: it counts as "not set"
// everywhere (includes/school-info.php), so the form shows it empty and asks for the school's
// own details. The saved row is only changed when the owner saves this page.
$isFirstSchool = school_info_is_first_school($row['school_name'] ?? '');
$copied = $isFirstSchool ? [] : school_info_not_own($pdo, $row);
foreach ($copied as $k) {
    $in[$k] = $k === 'notify_emails'
        ? trim(str_ireplace(school_info_legacy()['notify_emails'], '', $in[$k]), " ,;\t\r\n")
        : '';
}

// Earlier terms and their days: every term before the current one with dates or results.
$termRows = $earlier = [];
if ($hasTermDays) {
    foreach ($pdo->query('SELECT * FROM academic_terms') as $r) {
        $termRows[$r['session'] . '|' . (int) $r['term_id']] = $r;
    }
    $now = [$in['curr_session'], $in['term_id']];
    foreach ($pdo->query('SELECT session, term_id AS term FROM academic_terms UNION SELECT session, term FROM assessment_marks
                          UNION SELECT session, CAST(term AS UNSIGNED) FROM result_info WHERE session IS NOT NULL') as $r) {
        if (isset(TERM_NAMES[(int) $r['term']]) && $r['session'] !== '' && [$r['session'], (int) $r['term']] < $now) {
            $old = $termRows[$r['session'] . '|' . (int) $r['term']] ?? null;
            $earlier[$r['session'] . '|' . (int) $r['term']] = ['session' => $r['session'], 'term' => (int) $r['term'], 'dated' => $old !== null,
                'opened' => (string) ($old['days_opened'] ?? ''), 'closed' => (string) ($old['days_closed'] ?? ''), 'start' => '', 'end' => ''];
        }
    }
    uasort($earlier, fn($a, $b) => [$b['session'], $b['term']] <=> [$a['session'], $a['term']]);
}

$dateOk = function (string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid session. Please refresh and try again.';
    }
    foreach (['school_name' => 200, 'email' => 225, 'address' => 2000, 'curr_session' => 30] as $k => $max) {
        $in[$k] = mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
    }
    $in['term_id'] = (int) ($_POST['term_id'] ?? 0);
    foreach (['days_opened', 'days_closed'] as $k) {
        $v = trim((string) ($_POST[$k] ?? ''));
        if ($v !== '' && (!ctype_digit($v) || (int) $v > 366)) {
            $errors[] = 'Days opened and days closed must be whole numbers between 0 and 366.';
        }
        $in[$k] = $v;
    }
    $oldKey = (string) ($row['curr_session'] ?? '') . '|' . (int) ($row['term_id'] ?? 0);
    if (is_string($_POST['term_was'] ?? null) && $_POST['term_was'] !== $oldKey && $row) {
        // The term was changed elsewhere while this page was open: saving it would quietly put the old one back.
        $errors[] = 'The current term is now ' . term_change_name((string) $row['curr_session'], (int) $row['term_id']) . '. It was changed while this page was open. Please check this page and save again.';
        foreach (['curr_session' => '', 'term_id' => 1, 'days_opened' => '', 'days_closed' => ''] as $k => $none) {
            $in[$k] = $row[$k] ?? $none;
        }
        $_POST['days_for'] = (string) $in['curr_session'] . '|' . (int) $in['term_id'];
        unset($_POST['days_ending'], $_POST['term_start'], $_POST['term_end']);
    }
    $newKey = $in['curr_session'] . '|' . $in['term_id'];
    $ending = null; // the days just typed for the term that is ending, when another term is chosen in the same save
    if ($newKey !== $oldKey && ($_POST['days_for'] ?? '') === $oldKey) {
        $ending = [$in['days_opened'], $in['days_closed']];
    } elseif (is_string($_POST['days_ending'] ?? null) && preg_match('/^(\d{0,3})\|(\d{0,3})$/D', $_POST['days_ending'], $m) && max((int) $m[1], (int) $m[2]) <= 366) {
        $ending = [$m[1], $m[2]];
    }
    // (A school that has not chosen its first term yet has no term that is ending.)
    if ($hasTermDays && $newKey !== $oldKey && trim((string) ($row['curr_session'] ?? '')) !== '' && ($_POST['days_for'] ?? '') !== $newKey) {
        // The boxes still hold the days of the term that is ending: the new term starts with its own.
        foreach (['days_opened', 'days_closed'] as $k) {
            $in[$k] = (string) ($termRows[$newKey][$k] ?? '');
        }
    }
    $daysToSave = [];
    foreach ($earlier as $key => $e) {
        $p = $_POST['earlier'][$key] ?? null;
        if (!is_array($p) || $key === $newKey) {
            continue;
        }
        $label = TERM_NAMES[$e['term']] . ' ' . $e['session'];
        foreach (['opened', 'closed', 'start', 'end'] as $k) {
            $earlier[$key][$k] = is_string($p[$k] ?? null) ? trim($p[$k]) : $e[$k];
        }
        $n = $earlier[$key];
        if ($n['opened'] === $e['opened'] && $n['closed'] === $e['closed']) {
            continue;
        }
        foreach (['opened', 'closed'] as $k) {
            if ($n[$k] !== '' && $n[$k] !== $e[$k] && (!ctype_digit($n[$k]) || (int) $n[$k] > 366)) {
                $errors[] = "$label: days $k must be a whole number from 0 to 366.";
            }
        }
        if (!$e['dated'] && $e['session'] !== $in['curr_session']) {
            if (!$dateOk($n['start']) || !$dateOk($n['end']) || $n['end'] < $n['start']) {
                $errors[] = "$label: enter the date it opened and the date it closed, so its days can be kept.";
            }
        } elseif ($e['session'] === $in['curr_session'] && (string) ($_POST['term_start'][$e['term']] ?? '') === '') {
            $errors[] = "$label needs its term dates (above) before its days can be kept.";
        }
        $daysToSave[$key] = $n;
    }
    if ($hasLinks) {
        foreach (LINK_FIELDS as $k => [$label, $max, $kind]) {
            $v = mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
            if ($k === 'bank_account_number' && $v !== '' && $v !== trim((string) ($row[$k] ?? ''))) {
                // Checked when it is typed or changed; a number saved before stays.
                $digits = preg_replace('/[\s\-]+/', '', $v);
                if (preg_match('/^\d{10}$/', $digits)) {
                    $v = $digits;
                } else {
                    $errors[] = 'Account number must have exactly 10 digits' . (preg_match('/^\d+$/', $digits) ? ' (this one has ' . strlen($digits) . ').' : '.');
                }
            }
            $in[$k] = $v;
            if ($v === '') {
                continue;
            }
            if ($kind === 'url' && (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $v))) {
                $errors[] = "$label must be a full web address starting with https://";
            } elseif ($kind === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "$label must be a valid email address.";
            } elseif ($kind === 'emails') {
                foreach (preg_split('/[,;\s]+/', $v, -1, PREG_SPLIT_NO_EMPTY) as $addr) {
                    if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "$label: \"$addr\" is not a valid email address.";
                    }
                }
            }
        }
    }
    if (is_string($_POST['admission_prefix'] ?? null)) {
        $admPrefixIn = trim($_POST['admission_prefix']);
        $admError = admission_prefix_error($admPrefixIn);
        if ($admError !== '') {
            $errors[] = $admError;
        }
    }
    $appFeesJson = null;
    if ($hasAppFees) {
        $posted = (array) ($_POST['app_fee'] ?? []);
        $num = fn($v) => str_replace([',', ' ', '₦'], '', trim((string) $v));
        $feeIn['default'] = $num($posted['default'] ?? '');
        if ($feeIn['default'] === '' || !is_numeric($feeIn['default']) || (float) $feeIn['default'] < 0) {
            $errors[] = 'Enter the usual application fee (0 if there is none).';
        }
        $save = ['default' => (float) $feeIn['default']];
        foreach ($feeSections as $sec) {
            $id = (int) $sec['id'];
            $v = $num($posted[$id] ?? '');
            $feeIn[$id] = $v;
            if ($v === '') {
                continue; // uses the usual fee
            }
            if (!is_numeric($v) || (float) $v < 0) {
                $errors[] = 'Application fee for ' . $sec['section'] . ' must be an amount, or left blank.';
            } else {
                $save[(string) $id] = (float) $v;
            }
        }
        $appFeesJson = json_encode($save);
    }
    if ($in['school_name'] === '') {
        $errors[] = 'School name is required.';
    }
    if ($in['email'] === '' || !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid school email is required.';
    }
    if (!in_array($in['curr_session'], $sessionNames, true)) {
        $errors[] = 'Choose the current academic year. If it is not in the list, press "Add an academic year".';
    }
    if (!isset(TERM_NAMES[$in['term_id']])) {
        $errors[] = 'Choose the current term.';
    }

    // Term dates for the chosen academic year (optional, but both or neither).
    $terms = [];
    foreach (TERM_NAMES as $t => $label) {
        $start = trim((string) ($_POST['term_start'][$t] ?? ''));
        $end = trim((string) ($_POST['term_end'][$t] ?? ''));
        if ($start === '' && $end === '') {
            $terms[$t] = null;
            continue;
        }
        if (!$dateOk($start) || !$dateOk($end)) {
            $errors[] = "$label needs both an opening and a closing date.";
        } elseif ($end < $start) {
            $errors[] = "$label closes before it opens.";
        } else {
            $terms[$t] = [$start, $end];
        }
    }
    $prevEnd = null;
    foreach ($terms as $t => $range) {
        if ($range && $prevEnd && $range[0] <= $prevEnd) {
            $errors[] = TERM_NAMES[$t] . ' must open after the previous term closes.';
        }
        $prevEnd = $range[1] ?? $prevEnd;
        // The days are kept with the dates, so emptied dates would lose them. The current term's are in general_settings too.
        $was = $termRows[$in['curr_session'] . '|' . $t] ?? null;
        if ($hasTermDays && isset($_POST['term_start']) && !$range && array_key_exists($t, $terms) && $was && $in['curr_session'] . '|' . $t !== $newKey
            && (isset($was['days_opened']) || isset($was['days_closed']) || $in['curr_session'] . '|' . $t === $oldKey)) {
            $errors[] = TERM_NAMES[$t] . ' has its days saved, so its dates can\'t be emptied. Change them instead.';
        }
    }

    if (!$errors) {
        term_change_begin($pdo, $row, $in['curr_session'], $in['term_id']); // keeps the class teachers of a term that is ending
        try {
            if ($admPrefixIn !== admission_prefix_saved($pdo)) {
                // Made here, before the transaction: creating a table ends an open one.
                require_once __DIR__ . '/../../includes/admin-permissions.php';
                admin_perm_ensure($pdo);
            }
            $pdo->beginTransaction();
            if ($admPrefixIn !== admission_prefix_saved($pdo)) {
                $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')
                    ->execute([ADMISSION_PREFIX_SETTING, $admPrefixIn]);
            }
            $fields = [
                'school_name' => $in['school_name'], 'email' => $in['email'], 'address' => $in['address'],
                'curr_session' => $in['curr_session'], 'curr_term' => TERM_NAMES[$in['term_id']],
                'term_id' => $in['term_id'],
                'days_opened' => $in['days_opened'] === '' ? null : (int) $in['days_opened'],
            ];
            if ($hasLinks) {
                foreach (array_keys(LINK_FIELDS) as $k) {
                    $fields[$k] = $in[$k] === '' ? null : $in[$k];
                }
            }
            if ($hasAppFees && $appFeesJson !== null) {
                $fields['application_fees'] = $appFeesJson;
            }
            if ($hasDaysClosed) {
                $fields['days_closed'] = $in['days_closed'] === '' ? null : (int) $in['days_closed'];
            }
            $cols = array_keys($fields);
            if ($row) {
                // Updates the existing settings row in place; other columns are untouched.
                $pdo->prepare('UPDATE general_settings SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')
                    ->execute(array_merge(array_values($fields), [(int) $row['id']]));
            } else {
                $pdo->prepare('INSERT INTO general_settings (' . implode(', ', $cols) . ') VALUES ('
                    . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute(array_values($fields));
            }
            if ($hasTerms) {
                $save = $pdo->prepare('INSERT INTO academic_terms (session, term_id, start_date, end_date) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), end_date = VALUES(end_date)');
                $clear = $pdo->prepare('DELETE FROM academic_terms WHERE session = ? AND term_id = ?');
                foreach ($terms as $t => $range) {
                    $range ? $save->execute([$in['curr_session'], $t, $range[0], $range[1]])
                           : $clear->execute([$in['curr_session'], $t]);
                }
            }
            $lost = '';
            if ($hasTermDays) {
                $set = $pdo->prepare('UPDATE academic_terms SET days_opened = ?, days_closed = ? WHERE session = ? AND term_id = ?');
                $lost = term_change_days($pdo, $row, $in['curr_session'], $in['term_id'], $ending, $fields['days_opened'], $fields['days_closed']);
                foreach ($daysToSave as $n) {
                    if (!$n['dated'] && $n['session'] !== $in['curr_session']) {
                        $pdo->prepare('INSERT IGNORE INTO academic_terms (session, term_id, start_date, end_date) VALUES (?, ?, ?, ?)')->execute([$n['session'], $n['term'], $n['start'], $n['end']]);
                    }
                    $set->execute([$n['opened'] === '' ? null : (int) $n['opened'], $n['closed'] === '' ? null : (int) $n['closed'], $n['session'], $n['term']]);
                }
            }
            $pdo->commit();
            term_change_done($pdo, $row, $in['curr_session'], $in['term_id'], (int) $user_id, $full_name);
            if ($hasLinks) {
                school_info_mark_saved($pdo); // what is saved now is this school's own choice (school_info_not_own)
            }
            $_SESSION['school_settings_flash'] = ['type' => $lost === '' ? 'success' : 'warning', 'message' => 'Settings saved.' . $lost];
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('settings save: ' . $e->getMessage());
            $errors[] = 'The settings were not saved. Please try again. If it happens again, open Settings > Database update (main account) and run it.';
        }
    }
}

// Term dates shown: what was typed after a failed save, else the stored ones.
$termDates = [];
try {
    $st = $pdo->prepare('SELECT term_id, start_date, end_date FROM academic_terms WHERE session = ?');
    $st->execute([$in['curr_session']]);
    foreach ($st as $r) {
        $termDates[(int) $r['term_id']] = [$r['start_date'], $r['end_date']];
    }
} catch (PDOException $e) {
    error_log('settings terms: ' . $e->getMessage());
}
if ($errors && isset($_POST['term_start'])) {
    foreach (TERM_NAMES as $t => $_) {
        $termDates[$t] = [(string) ($_POST['term_start'][$t] ?? ''), (string) ($_POST['term_end'][$t] ?? '')];
    }
}
$allTerms = [];
try {
    foreach ($pdo->query('SELECT session, term_id, start_date, end_date FROM academic_terms') as $r) {
        $allTerms[$r['session']][(int) $r['term_id']] = [$r['start_date'], $r['end_date']];
    }
} catch (PDOException $e) {
    error_log('settings all terms: ' . $e->getMessage());
}
if (demo_active()) { // private addresses are not for demo visitors
    $in['notify_emails'] = $in['mail_from_email'] = '';
}
$savedSession = (string) ($row['curr_session'] ?? '');
$savedTerm = (int) ($row['term_id'] ?? 0);
// The addresses this site is opened with now, offered for an address box that is still empty. Nothing is saved until the owner does.
$siteIs = $hasLinks && !demo_active() ? school_info_request_urls() : [];
// Payment details and web addresses this school has not filled in yet (the first school has its
// built-in ones). Shown as a prompt at the top of the page.
$notFilled = [];
if ($hasLinks && !$isFirstSchool && !demo_active()) {
    foreach (['bank_account_number', 'site_url', 'parent_portal_url', 'application_portal_url', 'mail_from_email'] as $k) {
        if (trim($in[$k]) === '') {
            $notFilled[$k] = LINK_FIELDS[$k][0];
        }
    }
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-9">
        <div class="phead"><h1 class="page-title">School &amp; Term</h1></div>
        <?php if ($flash && !$flashAt): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><?= $h($err) ?></div>
        <?php endforeach; ?>
        <?= setup_first($pdo, 'year') ?>
        <?php if ($notFilled): $noBank = isset($notFilled['bank_account_number']); ?>
          <div class="alert alert-warning" id="fillDetails">
            <strong><?= count($notFilled) === 1 ? '1 detail is missing' : count($notFilled) . ' details are missing' ?>:</strong>
            <?php $sep = ''; foreach ($notFilled as $k => $label): ?><?= $sep ?><a class="alert-link" href="#<?= $h($k) ?>"><?= $h($label) ?></a><?php $sep = ', '; endforeach; ?>.
            <?php if ($noBank): ?>Until the account number is saved, parents are told to ask the school office where to pay.<?php endif; ?>
          </div>
        <?php elseif (!$hasLinks && !$isFirstSchool): ?>
          <div class="alert alert-warning" id="fillDetails">Your school's bank details and web addresses can be saved here once <a href="db-update.php" class="alert-link">Database update</a> has been run. Until then, invoices, receipts and emails ask parents to get the account details from the school office.</div>
        <?php endif; ?>

        <nav class="chips" aria-label="Sections of this page">
          <a class="chip" href="#term">Term</a>
          <a class="chip" href="#school">School</a>
          <?php if ($hasLinks): ?><a class="chip" href="#payments">Payments &amp; links</a><?php endif; ?>
          <a class="chip" href="#applicationFee">Application fee</a>
          <a class="chip" href="#admissionNumbers">Admission numbers</a>
          <?php if (!demo_active()): ?><a class="chip" href="#emailSending">Email</a><?php endif; ?>
          <a class="chip" href="#logo">Logo</a>
        </nav>

        <form method="post" action="index.php" id="schoolSettingsForm" class="save-form<?= $errors ? ' is-changed' : '' ?>" data-lock="<?= result_lock_settings($pdo)['all'] ? 0 : 1 ?>" data-session="<?= $h($savedSession) ?>" data-term="<?= $savedTerm ?>">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="term_was" value="<?= $h($savedSession . '|' . $savedTerm) ?>">

          <div class="card shadow mb-4" id="term">
            <div class="card-header"><strong>Current academic year &amp; term</strong></div>
            <div class="card-body">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="curr_session">Academic year</label>
                  <select class="custom-select" id="curr_session" name="curr_session" required>
                    <?php if (!$sessionNames): ?><option value="">Add an academic year first</option><?php endif; ?>
                    <?php foreach ($sessionRows as $s): ?>
                      <option value="<?= $h($s['session']) ?>"<?= $s['session'] === $in['curr_session'] ? ' selected' : '' ?>>
                        <?= $h($s['session']) ?><?= (int) $s['status'] === 1 ? '' : ' (closed)' ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="d-flex flex-wrap"><a class="d-inline-flex align-items-center mr-4" style="min-height:44px" href="#addYear">Add an academic year</a><a class="d-inline-flex align-items-center" style="min-height:44px" href="sessions.php">All academic years</a></div>
                  <small class="form-text text-success" role="status" id="yearAdded"></small>
                </div>
                <div class="form-group col-md-6">
                  <label for="term_id">Term</label>
                  <select class="custom-select" id="term_id" name="term_id" required>
                    <?php foreach (TERM_NAMES as $t => $label): ?>
                      <option value="<?= $t ?>"<?= $t === $in['term_id'] ? ' selected' : '' ?>><?= $h($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <p class="text-muted small mb-0">Fees, attendance, results and invoices are recorded against the current
                academic year and term. When a term ends, use <a href="next-term.php">Start next term</a>: it shows what is left to do first.</p>
            </div>
          </div>

          <?php if ($hasTerms): ?>
          <div class="card shadow mb-4">
            <div class="card-header"><strong>Term dates</strong> <span class="text-muted small">for the academic year above</span></div>
            <div class="card-body">
              <p class="text-muted small">The day school resumes and the day it closes for the holiday, each term. Used by the
                calendar, attendance and report cards.</p>
              <?php foreach (TERM_NAMES as $t => $label):
                  [$s, $e] = $termDates[$t] ?? ['', '']; ?>
                <div class="form-row align-items-end">
                  <div class="form-group col-md-3"><label class="mb-0 font-weight-bold"><?= $h($label) ?></label></div>
                  <div class="form-group col-md-4">
                    <label for="term_start_<?= $t ?>" class="small">Opens</label>
                    <input type="date" class="form-control" id="term_start_<?= $t ?>" name="term_start[<?= $t ?>]" value="<?= $h($s) ?>">
                  </div>
                  <div class="form-group col-md-4">
                    <label for="term_end_<?= $t ?>" class="small">Closes</label>
                    <input type="date" class="form-control" id="term_end_<?= $t ?>" name="term_end[<?= $t ?>]" value="<?= $h($e) ?>">
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <?php endif; ?>
          <div class="card shadow mb-4">
            <div class="card-header"><strong>Days this term</strong> <span class="text-muted small"><?php if ($hasTermDays): ?><span id="daysTerm"><?= $h((TERM_NAMES[$in['term_id']] ?? '') . ' ' . $in['curr_session']) ?></span>, <?php endif; ?>printed on report cards</span></div>
            <div class="card-body">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="days_opened">Days school opened</label>
                  <input type="number" class="form-control" id="days_opened" name="days_opened" min="0" max="366" value="<?= $h($in['days_opened']) ?>">
                  <small class="form-text text-muted">How many days the school was open for lessons in this term.</small>
                </div>
                <?php if ($hasDaysClosed): ?>
                <div class="form-group col-md-6">
                  <label for="days_closed">Days school closed</label>
                  <input type="number" class="form-control" id="days_closed" name="days_closed" min="0" max="366" value="<?= $h($in['days_closed']) ?>">
                  <small class="form-text text-muted">Holidays and other closures during the term.</small>
                </div>
                <?php endif; ?>
              </div>
              <?php if ($hasTermDays): ?>
              <input type="hidden" name="days_for" id="days_for" value="<?= $h($in['curr_session'] . '|' . $in['term_id']) ?>">
              <input type="hidden" name="days_ending" id="days_ending">
              <?php if ($earlier): ?>
              <details class="more-info" id="earlierTerms"<?= $errors && !empty($daysToSave) ? ' open' : '' ?>>
                <summary>Earlier terms</summary>
                <p class="text-muted small mb-3">The report cards of an earlier term print that term's own days. A term left empty prints a dash.</p>
                <?php foreach ($earlier as $key => $e): $f = 'earlier[' . $key . ']'; $fid = 'et' . md5($key); $name = TERM_NAMES[$e['term']] . ' ' . $e['session']; ?>
                  <div class="form-row align-items-end">
                    <div class="form-group col-12 col-md-4"><span class="font-weight-bold"><?= $h($name) ?></span></div>
                    <div class="form-group col-6 col-md-4"><label class="small" for="<?= $fid ?>o">Days opened</label>
                      <input type="number" class="form-control" id="<?= $fid ?>o" name="<?= $h($f) ?>[opened]" min="0" max="366" value="<?= $h($e['opened']) ?>" aria-label="<?= $h("$name, days school opened") ?>"></div>
                    <div class="form-group col-6 col-md-4"><label class="small" for="<?= $fid ?>c">Days closed</label>
                      <input type="number" class="form-control" id="<?= $fid ?>c" name="<?= $h($f) ?>[closed]" min="0" max="366" value="<?= $h($e['closed']) ?>" aria-label="<?= $h("$name, days school closed") ?>"></div>
                    <?php if (!$e['dated'] && $e['session'] !== $savedSession): ?>
                      <div class="form-group col-6 col-md-4 offset-md-4"><label class="small" for="<?= $fid ?>s">Opened on</label>
                        <input type="date" class="form-control" id="<?= $fid ?>s" name="<?= $h($f) ?>[start]" value="<?= $h($e['start']) ?>"></div>
                      <div class="form-group col-6 col-md-4"><label class="small" for="<?= $fid ?>e">Closed on</label>
                        <input type="date" class="form-control" id="<?= $fid ?>e" name="<?= $h($f) ?>[end]" value="<?= $h($e['end']) ?>"></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </details>
              <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>

          <div class="card shadow mb-4" id="school">
            <div class="card-header"><strong>School</strong></div>
            <div class="card-body">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="school_name">School name</label>
                  <input class="form-control" id="school_name" name="school_name" maxlength="200" required value="<?= $h($in['school_name']) ?>">
                  <small class="form-text text-muted">Shown on every page title, emails and report cards.</small>
                </div>
                <div class="form-group col-md-6">
                  <label for="email">School email</label>
                  <input type="email" class="form-control" id="email" name="email" maxlength="225" required value="<?= $h($in['email']) ?>">
                </div>
              </div>
              <div class="form-group mb-0">
                <label for="address">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2" maxlength="2000"><?= $h($in['address']) ?></textarea>
              </div>
            </div>
          </div>

          <?php if ($hasLinks): ?>
          <div class="card shadow mb-4" id="payments">
            <div class="card-header"><strong>Payments &amp; links</strong> <span class="text-muted small">used in emails and the parent portal</span></div>
            <div class="card-body">
              <div class="form-row">
                <?php foreach (LINK_FIELDS as $k => [$label, $max, $kind, $help]): ?>
                  <div class="form-group <?= in_array($k, ['bank_name', 'bank_account_name', 'bank_account_number'], true) ? 'col-md-4' : 'col-md-6' ?>">
                    <label for="<?= $k ?>"><?= $h($label) ?></label>
                    <input type="<?= $kind === 'url' ? 'url' : ($kind === 'email' ? 'email' : 'text') ?>" class="form-control"
                      id="<?= $k ?>" name="<?= $k ?>" maxlength="<?= $max ?>"<?= $k === 'bank_account_number' ? ' inputmode="numeric"' : '' ?> value="<?= $h($in[$k]) ?>">
                    <?php if ($help !== ''): ?><small class="form-text text-muted"><?= $h($help) ?></small><?php endif; ?>
                    <?php if ($in[$k] === '' && isset($siteIs[$k])): ?><button type="button" class="btn btn-sm btn-outline-primary mt-2 text-left use-address" style="white-space:normal;overflow-wrap:anywhere" data-for="<?= $k ?>" data-value="<?= $h($siteIs[$k]) ?>">Use <?= $h($siteIs[$k]) ?></button><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <div class="card shadow mb-4" id="applicationFee">
            <div class="card-header"><strong>Application fee</strong> <span class="text-muted small">shown to families when they submit an admission application</span></div>
            <div class="card-body">
              <?php if (!$hasAppFees): ?>
                <p class="mb-0 text-muted">Using the built-in amounts: ₦<?= $h(number_format($appFees[3] ?? 5000)) ?> for <?= $h(array_column($feeSections, 'section', 'id')[3] ?? 'section 3') ?> and ₦<?= $h(number_format($appFees['default'])) ?> for every other section. To change them, run <a href="db-update.php">Database update</a> first (main account).</p>
              <?php else: ?>
                <div class="form-row">
                  <div class="form-group col-md-4">
                    <label for="app_fee_default">Usual fee (₦)</label>
                    <input type="text" inputmode="decimal" class="form-control" id="app_fee_default" name="app_fee[default]" required value="<?= $h($feeShow($feeIn['default'])) ?>">
                    <small class="form-text text-muted">For any section below that is left blank.</small>
                  </div>
                  <?php foreach ($feeSections as $sec): $id = (int) $sec['id']; ?>
                    <div class="form-group col-md-4">
                      <label for="app_fee_<?= $id ?>"><?= $h($sec['section']) ?> (₦)</label>
                      <input type="text" inputmode="decimal" class="form-control" id="app_fee_<?= $id ?>" name="app_fee[<?= $id ?>]" placeholder="Usual fee" value="<?= $h($feeShow($feeIn[$id] ?? '')) ?>">
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="card shadow mb-4" id="admissionNumbers">
            <div class="card-header"><strong>Admission numbers</strong> <span class="text-muted small">for pupils admitted from now on</span></div>
            <div class="card-body">
              <div class="form-row">
                <div class="form-group col-md-6 mb-0">
                  <label for="admission_prefix">Prefix</label>
                  <input type="text" class="form-control" id="admission_prefix" name="admission_prefix" maxlength="20"
                    pattern="[A-Za-z0-9][A-Za-z0-9\/._\-]*" title="Letters, numbers, and / - . _"
                    placeholder="<?= $h(admission_prefix_default($pdo)) ?>" value="<?= $h($admPrefixIn) ?>">
                  <small class="form-text text-muted">The next pupil gets <strong><?= $h(next_admission_no($pdo)) ?></strong>. Leave blank to use <?= $h(admission_prefix_default($pdo)) ?>. Pupils who already have a number keep it.</small>
                </div>
              </div>
            </div>
          </div>

          <?php if (!$hasDaysClosed || !$hasTerms || !$hasLinks): ?>
            <p class="text-muted small">Term dates, days closed and payment details appear here after <a href="db-update.php">Database update</a> has been run (main account).</p>
          <?php endif; ?>
          <div class="form-actions">
            <span class="unsaved" role="status"><span<?= $errors ? '' : ' hidden' ?>>Changes not saved yet</span></span>
            <button type="submit" class="btn btn-primary" id="saveSettings">Save settings</button>
          </div>
        </form>

        <?php
          $smtp = smtp_config();
          $smtpOn = smtp_configured();
          $nativeMail = !$smtpOn && !in_array('mail', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true);
        ?>
        <?php if (!demo_active()): // the server's mail set-up is not for demo visitors ?>
        <div class="card shadow mb-4" id="emailSending">
          <div class="card-header"><strong>Email sending</strong> <span class="text-muted small">receipts, password resets, messages and notices</span></div>
          <div class="card-body">
            <?php if ($flash && $flashAt === 'emailSending'): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
            <?php if ($smtpOn): ?>
              <p class="mb-2"><span class="fe fe-check-circle text-success mr-1"></span>Emails are sent from <strong><?= $h($smtp['from']) ?></strong>, through <?= $h($smtp['host']) ?>.</p>
            <?php elseif ($nativeMail): ?>
              <p class="mb-2"><span class="fe fe-info text-primary mr-1"></span>Rinda sends emails in the simplest way your website allows. Send a test below. If it does not arrive, show your website technician the note below.</p>
            <?php else: ?>
              <p class="mb-2"><span class="fe fe-alert-triangle text-warning mr-1"></span><strong>Emails are not being sent.</strong> Your website technician can turn them on with the note below.</p>
            <?php endif; ?>
            <details class="more-info mb-3">
              <summary>For your website technician</summary>
              <?php if ($smtpOn): ?><p class="small text-muted mb-2">Now in use: <?= $h($smtp['host']) ?>, port <?= (int) $smtp['port'] ?>, <?= $h(strtoupper($smtp['secure'])) ?>.</p><?php elseif (!$nativeMail): ?><p class="small text-muted mb-2">This server has PHP mail() switched off, so SMTP must be set up.</p><?php endif; ?>
              <p class="small text-muted mb-0">SMTP is set in the <code>.env</code> file on the server (the password is never stored in the database):
                <code>SMTP_HOST</code>, <code>SMTP_PORT</code> (465 or 587), <code>SMTP_SECURE</code> (ssl or tls), <code>SMTP_USERNAME</code>, <code>SMTP_PASSWORD</code> and <code>MAIL_FROM</code>. The hosting provider gives you these for a mailbox.</p>
            </details>
            <form method="post" action="email-test.php" class="form-inline">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <label class="mr-2 mb-2" for="testTo">Send a test email to</label>
              <input type="email" class="form-control mr-2 mb-2" id="testTo" name="to" required value="<?= $h((string) ($_SESSION['email'] ?? '')) ?>" placeholder="you@example.com">
              <button class="btn btn-outline-primary mb-2"><span class="fe fe-send mr-1"></span>Send test</button>
            </form>
            <p class="small mb-0"><span class="fe fe-mail mr-1"></span>To change how emails look (design, colour, footer line), open <a href="email-design.php">Email design</a>.</p>
          </div>
        </div>
        <?php endif; ?>

        <div class="card shadow mb-4" id="logo">
          <div class="card-header"><strong>School logo</strong> <span class="text-muted small">sidebars, login pages, report cards and the browser tab, in every portal</span></div>
          <div class="card-body">
            <?php if ($flash && $flashAt === 'logo'): ?><div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div><?php endif; ?>
            <div class="d-flex flex-wrap align-items-center">
              <img src="<?= $h(school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version())) ?>" alt="Current logo"
                class="rounded-circle border mr-4 mb-3" style="width:96px;height:96px;object-fit:cover">
              <form method="post" action="logo.php" enctype="multipart/form-data" class="flex-fill mb-3" id="logoForm">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                <div class="form-row align-items-end">
                  <div class="form-group col-md-8 mb-2">
                    <label for="logoFile">New logo</label>
                    <input type="file" class="form-control-file" id="logoFile" name="logo" accept="image/jpeg,image/png,image/gif,image/webp" required>
                    <small class="form-text text-muted">JPG, PNG, GIF or WebP, under 5 MB. A square image of 512 &times; 512 pixels or more looks best, because the sidebar shows it in a circle.</small>
                  </div>
                  <div class="form-group col-md-4 mb-2">
                    <button type="submit" class="btn btn-primary btn-block" id="uploadLogo">Upload logo</button>
                  </div>
                </div>
              </form>
            </div>
            <?php if (is_file(school_logo_root() . '/uploads/school/logo-original.jpg')): ?>
              <form method="post" action="logo.php" class="mb-0"
                onsubmit="return confirm('Put the original logo back in every portal?');">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                <input type="hidden" name="action" value="restore">
                <button type="submit" class="btn btn-link p-0" id="restoreLogo">Restore the original logo</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?= year_window($pdo, $csrf, 'term') ?>
</main>
<?php
$termDays = [];
foreach ($termRows as $key => $r) {
    $termDays[$key] = [$r['days_opened'], $r['days_closed']];
}
$daysJson = json_encode($hasTermDays ? (object) $termDays : null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$termsJson = json_encode($allTerms, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$extraScripts = <<<JS
<script>
var TERM_DATES = $termsJson, TERM_DAYS = $daysJson;
document.querySelectorAll('.use-address').forEach(function (b) {
  b.addEventListener('click', function () {
    var box = document.getElementById(b.dataset.for);
    box.value = b.dataset.value;
    box.dispatchEvent(new Event('input', { bubbles: true }));
    box.dispatchEvent(new Event('change', { bubbles: true }));
    b.hidden = true;
    box.focus();
  });
});
</script>
JS;
$extraScripts .= <<<'JS'
<script>
$(function () {
  // A year added in the small window joins the list. It is chosen at once only when the school has no year yet: changing the year is a step of its own.
  document.addEventListener('rinda:year', function (e) {
    e.preventDefault();
    var y = e.detail, list = $('#curr_session'), first = !$('#schoolSettingsForm').data('session');
    TERM_DATES[y.name] = y.terms || {};
    $('#setupFirst').remove();
    list.find('option[value=""]').remove();
    var after = list.find('option').filter(function () { return this.value > y.name; }).last(), o = $('<option>').val(y.name).text(y.name);
    after.length ? after.after(o) : list.prepend(o);
    if (first) list.val(y.name).trigger('change');
    $('#yearAdded').text(first ? y.name + ' is added and chosen. Press Save settings when this page is ready.' : y.name + ' is added. It becomes the current year only when you choose it here and save.');
  });
  // Show the chosen academic year's own term dates.
  $('#curr_session').on('change', function () {
    var d = TERM_DATES[this.value] || {};
    [1, 2, 3].forEach(function (t) {
      $('#term_start_' + t).val(d[t] ? d[t][0] : '');
      $('#term_end_' + t).val(d[t] ? d[t][1] : '');
    });
  });
  // The days belong to one term: each term chosen above shows its own, and a new one starts empty.
  if (TERM_DAYS) {
    var typed = {};
    $('#curr_session, #term_id').on('change', function () {
      var was = $('#days_for').val(), key = $('#curr_session').val() + '|' + $('#term_id').val();
      if (key === was) return;
      typed[was] = [$('#days_opened').val(), $('#days_closed').val()];
      var f = $('#schoolSettingsForm'), now = typed[f.data('session') + '|' + f.data('term')];
      if (now) $('#days_ending').val(now.join('|'));
      var d = typed[key] || TERM_DAYS[key] || ['', ''];
      $('#days_opened').val(d[0] === null ? '' : d[0]);
      $('#days_closed').val(d[1] === null ? '' : d[1]);
      $('#days_for').val(key);
      $('#daysTerm').text($('#term_id option:selected').text().trim() + ' ' + $('#curr_session').val());
    });
  }
  $('#schoolSettingsForm').on('submit', function () {
    var f = $(this);
    var changed = $('#curr_session').val() !== String(f.data('session')) || $('#term_id').val() !== String(f.data('term'));
    if (changed) {
      return leaving = confirm('Change the current academic year/term to ' + $('#curr_session').val() + ', '
        + $('#term_id option:selected').text() + '? New fees, attendance and results will be recorded against it.' + (f.data('lock') ? ' Teachers can then only change the results of that term.' : ''));
    }
    return leaving = true;
  });

  // A field that differs from what was loaded brings up the Save bar and the warning on leaving.
  var form = $('#schoolSettingsForm'), leaving = false, failed = form.hasClass('is-changed'), start = form.serialize();
  function unsaved() { return failed || form.serialize() !== start; }
  form.on('input change', function () {
    var on = unsaved();
    form.toggleClass('is-changed', on).find('.unsaved > span').prop('hidden', !on);
  });
  window.addEventListener('beforeunload', function (e) {
    if (!leaving && unsaved()) { e.preventDefault(); e.returnValue = ''; }
  });
  window.addEventListener('pageshow', function () { leaving = false; });
  $('#fillDetails').on('click', 'a[href^="#"]', function () {
    var box = $(this.getAttribute('href'));
    setTimeout(function () { box.trigger('focus'); }, 0);
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';
