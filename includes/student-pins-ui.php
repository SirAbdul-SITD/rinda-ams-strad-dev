<?php
/**
 * Student PINs: make them for a class, print the slips, replace a forgotten one, close or open an account.
 * Owner and admin: every class with the portal. Staff: only the classes they are class teacher of.
 * A new PIN can be read only here, straight after it is made (kept 15 minutes in this person's own session for printing).
 */
declare(strict_types=1);

/** Classes this person may manage: [id => row of sp_all_classes()]. */
function pins_classes(PDO $pdo, array $viewer): array
{
    $on = array_filter(sp_all_classes($pdo), static fn($c) => $c['on']);
    return $viewer['office'] ? $on : array_intersect_key($on, array_flip(sp_own_classes($pdo, $viewer['id'])));
}

function pins_students(PDO $pdo, int $classId): array
{
    $st = $pdo->prepare('SELECT s.id, s.firstName, s.lastName, s.admission_no, a.student_id AS has_pin, a.must_change, a.blocked, a.last_login, a.set_at
        FROM students s LEFT JOIN student_accounts a ON a.student_id = s.id WHERE s.class_id = ? AND s.status = 1 ORDER BY s.firstName, s.lastName, s.id');
    $st->execute([$classId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** PINs made in the last 15 minutes by this person: [student id => PIN]. */
function pins_fresh(int $classId): array
{
    $f = $_SESSION['sp_slips'][$classId] ?? null;
    if (!is_array($f) || $f['at'] < time() - 900) {
        unset($_SESSION['sp_slips'][$classId]);
        return [];
    }
    return $f['pins'];
}

/** Tells the parents of one student about the sign-in. $text goes on after the child's name. Never the PIN. */
function pins_tell_parents(PDO $pdo, array $s, string $text): void
{
    require_once __DIR__ . '/notices.php';
    $no = trim((string) $s['admission_no']);
    notice($pdo, 'child_portal', 'parent', notice_parents($pdo, [(int) $s['id']]), 'Student portal', [trim($s['firstName'] . ' ' . $s['lastName']) . $text, 'There is news about your child\'s sign-in.'],
        $no !== '' ? 'dashboard/student.php?admission_no=' . rawurlencode($s['admission_no']) : 'dashboard/students.php', 'pin' . (int) $s['id']);
}

function pins_ui_post(PDO $pdo, array $viewer): void
{
    $classId = (int) ($_POST['class_id'] ?? 0);
    $classes = pins_classes($pdo, $viewer);
    if (!isset($classes[$classId])) {
        sp_back($viewer['self'], 'Choose one of your classes.', 'danger');
    }
    $here = $viewer['self'] . '?class=' . $classId;
    $rows = array_column(pins_students($pdo, $classId), null, 'id');
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'block' || $do === 'open') {
        $s = $rows[(int) ($_POST['student'] ?? 0)] ?? null;
        if (!$s || !$s['has_pin']) {
            sp_back($here, 'That student has no account yet.', 'danger');
        }
        $pdo->prepare('UPDATE student_accounts SET blocked = ? WHERE student_id = ?')->execute([$do === 'block' ? 1 : 0, (int) $s['id']]);
        sp_log($pdo, $viewer, $do === 'block' ? 'Student account closed' : 'Student account opened', 'student #' . (int) $s['id']);
        if ((int) $s['blocked'] !== ($do === 'block' ? 1 : 0)) {
            pins_tell_parents($pdo, $s, $do === 'block' ? ' cannot sign in to the student portal now. Please ask the school office.' : ' can sign in to the student portal again.');
        }
        sp_back($here, trim($s['firstName'] . ' ' . $s['lastName']) . ($do === 'block' ? ' can no longer sign in.' : ' can sign in again.'));
    }
    $named = array_filter($rows, static fn($s) => trim((string) $s['admission_no']) !== '');
    if ($do === 'missing') {
        $who = array_filter($named, static fn($s) => !$s['has_pin']);
    } elseif ($do === 'all') {
        $who = $named;
    } elseif ($do === 'one') {
        $who = array_intersect_key($named, [(int) ($_POST['student'] ?? 0) => 1]);
    } else {
        $who = [];
    }
    if (!$who) {
        sp_back($here, $do === 'one' ? 'This student needs an admission number first.' : 'There was no one to make a PIN for.', 'warning');
    }
    try {
        $new = sp_issue_pins($pdo, array_keys($who), $viewer['name'] ?: 'School');
    } catch (Throwable $e) {
        error_log('student pins: ' . $e->getMessage());
        sp_back($here, 'The PINs could not be saved. Please try again.', 'danger');
    }
    $_SESSION['sp_slips'][$classId] = ['at' => time(), 'pins' => $new + pins_fresh($classId)];
    sp_log($pdo, $viewer, 'Student PINs made', $classes[$classId]['class'] . ': ' . count($new) . (count($new) === 1 ? ' (student #' . array_key_first($new) . ')' : ' students'));
    if ($do === 'one') { // a whole class is told by the slips
        pins_tell_parents($pdo, reset($who), ' has a new PIN for the student portal. The school gives it out on a slip.');
    }
    sp_back($here . '&slips=1', count($new) === 1 ? 'The new PIN is below. The old one no longer works.' : count($new) . ' PINs are ready. Print the slips now: they can be read only for the next 15 minutes.');
}

function pins_ui_html(PDO $pdo, array $viewer): string
{
    $classes = pins_classes($pdo, $viewer);
    $classId = (int) ($_GET['class'] ?? (count($classes) === 1 ? array_key_first($classes) : 0));
    $self = sp_h($viewer['self']);
    if (!isset($classes[$classId])) {
        $out = '<div class="phead"><div><h1 class="page-title">Student PINs</h1><p>Students sign in with their admission number and a PIN of six figures. Choose a class to make PINs or replace a forgotten one.</p></div></div>';
        if (!$classes) {
            return $out . '<section class="block">' . ui_empty('No class yet', $viewer['kind'] === 'super-admin' ? 'Choose which classes use the student portal first.' : 'The school has not opened the student portal for your class.', 'key',
                $viewer['kind'] === 'super-admin' ? '<a class="btn btn-primary" href="../settings/student-portal.php">Student portal settings</a>' : '') . '</section>';
        }
        $n = [];
        foreach ($pdo->query('SELECT s.class_id, COUNT(*) AS pins, SUM(a.last_login IS NOT NULL) AS used FROM student_accounts a JOIN students s ON s.id = a.student_id AND s.status = 1 GROUP BY s.class_id') as $r) {
            $n[(int) $r['class_id']] = $r;
        }
        $out .= '<section class="block"><header class="block-head"><h2>Classes</h2></header><ul class="rows">';
        foreach ($classes as $c) {
            $pins = (int) ($n[$c['id']]['pins'] ?? 0);
            $out .= '<li class="is-link"><span class="row-ico"><i class="fe fe-users" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . $self . '?class=' . $c['id'] . '"><strong>' . sp_h($c['class']) . '</strong></a><small>'
                . $pins . ' of ' . $c['students'] . ' have a PIN · ' . (int) ($n[$c['id']]['used'] ?? 0) . ' signed in</small></span>'
                . ($pins < $c['students'] ? '<span class="badge badge-warning">' . ($c['students'] - $pins) . ' without</span>' : '<span class="badge badge-success">Ready</span>') . '</li>';
        }
        return $out . '</ul></section>';
    }

    $class = $classes[$classId];
    $rows = pins_students($pdo, $classId);
    $fresh = pins_fresh($classId);
    foreach ($rows as $s) { // replaced or changed since: that PIN no longer works
        if (isset($fresh[$s['id']]) && (!$s['must_change'] || strtotime((string) $s['set_at']) > $_SESSION['sp_slips'][$classId]['at'])) {
            unset($fresh[$s['id']]);
        }
    }
    if (isset($_GET['print']) && $fresh) {
        pins_print($viewer, $class['class'], array_filter($rows, static fn($s) => isset($fresh[$s['id']])), $fresh);
        exit;
    }
    $missing = count(array_filter($rows, static fn($s) => !$s['has_pin'] && trim((string) $s['admission_no']) !== ''));
    $noNumber = count(array_filter($rows, static fn($s) => trim((string) $s['admission_no']) === ''));
    $form = static fn(string $do, string $button, string $extra = '', string $ask = '') => '<form method="post" class="d-inline"' . ($ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask)) . ')"' : '') . '>' . sp_token()
        . '<input type="hidden" name="class_id" value="' . $classId . '"><input type="hidden" name="do" value="' . $do . '">' . $extra . $button . '</form>';

    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($class['class']) . ': student PINs</h1><p>Only the student knows their PIN. A forgotten one cannot be looked up, only replaced.</p></div><div class="phead-actions">'
        . (count($classes) > 1 ? '<a class="btn btn-secondary" href="' . $self . '">All classes</a>' : '')
        . ($missing ? $form('missing', '<button class="btn btn-primary">Make ' . $missing . ' PIN' . ($missing === 1 ? '' : 's') . '</button>') : '') . '</div></div>';
    if ($fresh) {
        $out .= '<section class="block"><header class="block-head"><h2>New PINs</h2><a href="' . $self . '?class=' . $classId . '&amp;print=1" target="_blank" rel="noopener">Print slips</a></header><ul class="rows">';
        foreach ($rows as $s) {
            if (isset($fresh[$s['id']])) {
                $out .= '<li><span class="row-main"><strong>' . sp_h(trim($s['firstName'] . ' ' . $s['lastName'])) . '</strong><small>' . sp_h($s['admission_no']) . '</small></span><strong class="h4 mb-0" style="letter-spacing:.15em">' . sp_h($fresh[$s['id']]) . '</strong></li>';
            }
        }
        $out .= '</ul></section>';
    }
    if ($noNumber) {
        $out .= '<div class="alert alert-warning">' . $noNumber . ' student' . ($noNumber === 1 ? ' has' : 's have') . ' no admission number, so they cannot sign in yet. Add it on the student\'s page first.</div>';
    }
    if (!$rows) {
        return $out . '<section class="block">' . ui_empty('No students in this class', '', 'users') . '</section>';
    }
    $out .= '<section class="block"><header class="block-head"><h2>Students</h2></header>';
    foreach ($rows as $s) {
        $sid = '<input type="hidden" name="student" value="' . (int) $s['id'] . '">';
        $state = !$s['has_pin'] ? ['secondary', 'No PIN'] : ($s['blocked'] ? ['danger', 'Closed'] : ($s['must_change'] ? ['warning', 'Not used yet'] : ['success', 'Active']));
        $name = trim($s['firstName'] . ' ' . $s['lastName']);
        $out .= '<details class="fold px-4" id="pin' . (int) $s['id'] . '"' . ((int) ($_GET['student'] ?? 0) === (int) $s['id'] ? ' open' : '') . '><summary><span class="row-main"><strong>' . sp_h($name) . '</strong><small class="d-block text-muted">' . sp_h($s['admission_no'] ?: 'No admission number')
            . ($s['last_login'] ? ' · last signed in ' . date('j M, g:ia', strtotime($s['last_login'])) : '') . '</small></span><span class="badge badge-' . $state[0] . ' ml-auto">' . $state[1] . '</span></summary><div class="pb-3">'
            . (trim((string) $s['admission_no']) === '' ? '<p class="text-muted mb-0">Add an admission number first.</p>'
                : $form('one', '<button class="btn btn-sm btn-primary">' . ($s['has_pin'] ? 'New PIN' : 'Make a PIN') . '</button>', $sid, $s['has_pin'] ? "Give $name a new PIN? The one they use now stops working." : '') . ' '
                . ($s['has_pin'] ? $form($s['blocked'] ? 'open' : 'block', '<button class="btn btn-sm btn-secondary">' . ($s['blocked'] ? 'Open the account' : 'Close the account') . '</button>', $sid, $s['blocked'] ? '' : 'Close the account of ' . trim($s['firstName'] . ' ' . $s['lastName']) . '? They can no longer sign in.') : '')) . '</div></details>';
    }
    return $out . '</section><section class="block"><header class="block-head"><h2>Start again for the whole class</h2></header><div class="block-body"><p>Gives every student of ' . sp_h($class['class'])
        . ' a new PIN, for example at the start of a year. The PINs they use now stop working.</p>' . $form('all', '<button class="btn btn-secondary">New PINs for the whole class</button>', '', 'Replace the PIN of every student in ' . $class['class'] . '? The ones they use now stop working.') . '</div></section>';
}

/** Slips to cut out, eight on a page. */
function pins_print(array $viewer, string $class, array $rows, array $pins): void
{
    require_once __DIR__ . '/account-security.php';
    $school = (string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '');
    // The student portal's address, when it is a folder of this site.
    $url = preg_replace('#^https?://#', '', rtrim(acct_app_url('student'), '/'));
    header('Cache-Control: no-store');
    require_once __DIR__ . '/paper-script.php';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PIN slips · ' . sp_h($class) . '</title><style>'
        . 'body{margin:0;font:14px/1.4 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#111827;background:#eef0f3}.bar{padding:12px 16px;background:#fff;border-bottom:1px solid #d1d5db}'
        . '.bar button{font:inherit;padding:8px 16px;border:0;border-radius:8px;background:#2456d3;color:#fff;cursor:pointer;margin-right:12px}.sheet{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:0;max-width:800px;margin:16px auto;background:#fff}'
        . '.slip{padding:16px 18px;border:1px dashed #9ca3af;break-inside:avoid}.slip h2{margin:0 0 2px;font-size:13px;color:#4b5563}.slip h3{margin:0 0 8px;font-size:17px}.slip dl{display:grid;grid-template-columns:auto 1fr;gap:3px 12px;margin:0 0 8px}'
        . '.slip dt{color:#6b7280}.slip dd{margin:0;font-weight:700;overflow-wrap:anywhere}.slip .pin{font-size:20px;letter-spacing:.18em}.slip p{margin:0;font-size:12px;color:#4b5563}'
        . '@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;max-width:none;grid-template-columns:1fr 1fr}@page{size:A4;margin:10mm}}</style>' . paper_script() . '</head><body>'
        . '<div class="bar"><button type="button" style="min-height:44px" onclick="print()">Print</button>' . count($rows) . ' slip' . (count($rows) === 1 ? '' : 's') . '. Give each student only their own.</div><div class="sheet">';
    foreach ($rows as $s) {
        echo '<div class="slip"><h2>' . sp_h($school) . ' · Student portal</h2><h3>' . sp_h(trim($s['firstName'] . ' ' . $s['lastName'])) . '</h3><dl><dt>Class</dt><dd>' . sp_h($class) . '</dd><dt>Open</dt><dd>' . sp_h($url) . '</dd><dt>Admission number</dt><dd>'
            . sp_h($s['admission_no']) . '</dd><dt>PIN</dt><dd class="pin">' . sp_h($pins[$s['id']]) . '</dd></dl><p>You choose your own PIN the first time you sign in. Do not show it to anyone.</p></div>';
    }
    echo '</div></body></html>';
}
