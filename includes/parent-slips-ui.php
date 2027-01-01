<?php
/**
 * Sign-in slips for parents (Academics > Sign-in slips, super-admin and admin): the parent portal's address, the
 * phone number or email they sign in with and a temporary password, to print, email or send by SMS.
 * Only parents who never chose a password of their own get one. The others already sign in: theirs changes only
 * when someone presses "New password" for that one parent.
 * A temporary password can be read only here, for 15 minutes after it is made (kept in this person's own session).
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-signin.php';
require_once __DIR__ . '/class-list.php';

/** Making passwords and sending takes the server a while: after this many seconds the page answers, and the same button goes on with the rest. */
const PSLIPS_SECONDS = 20;

/** An admin needs the right to edit parents. */
function pslips_allowed(PDO $pdo, array $viewer): bool
{
    if ($viewer['kind'] === 'super-admin') {
        return true;
    }
    require_once __DIR__ . '/admin-permissions.php';
    return $viewer['kind'] === 'admin' && admin_can($pdo, 'edit_parents');
}

/** Which parents the page is about: [address part, title, SQL condition on p, values], or null. $q: class, parent, show or pick. */
function pslips_scope(PDO $pdo, array $q): ?array
{
    $n = static fn(string $k): int => is_scalar($q[$k] ?? null) ? (int) $q[$k] : 0;
    if (($id = $n('parent')) > 0) {
        return ["parent=$id", '', 'p.id = ?', [$id]];
    }
    if (($id = $n('class')) > 0) {
        $name = class_list_names($pdo)[$id] ?? null;
        return $name === null ? null : ["class=$id", $name, 'EXISTS (SELECT 1 FROM parent_student ps JOIN students s ON s.id = ps.student_id WHERE ps.parent_id = p.id AND ps.status = 1 AND s.status = 1 AND s.class_id = ?)', [$id]];
    }
    if (($q['show'] ?? '') === 'new') {
        return ['show=new', 'Added in the last 7 days', 'p.created_at >= NOW() - INTERVAL 7 DAY', []];
    }
    if (($q['show'] ?? '') === 'alone') {
        return ['show=alone', 'Parents without a child in a class', PSLIPS_ALONE, []];
    }
    $ids = $_SESSION['parent_slips_pick'] ?? null;
    if (!empty($q['pick']) && is_array($ids) && $ids) {
        return ['pick=1', 'The parents you ticked', 'p.id IN (' . implode(',', array_map('intval', $ids)) . ')', []];
    }
    return null;
}
const PSLIPS_ALONE = 'NOT EXISTS (SELECT 1 FROM parent_student ps JOIN students s ON s.id = ps.student_id JOIN classes c ON c.id = s.class_id AND c.status = 1 WHERE ps.parent_id = p.id AND ps.status = 1 AND s.status = 1)';

/** The parents of a scope who are in use: [id => row], with 'temp' (their row in parent_temp_passwords) and 'kids'. */
function pslips_parents(PDO $pdo, array $scope): array
{
    $st = $pdo->prepare("SELECT p.id, p.firstName, p.lastName, p.email, p.phoneNumber, p.password FROM parents p
        WHERE COALESCE(p.status, 1) = 1 AND $scope[2] ORDER BY p.firstName, p.lastName, p.id");
    $st->execute($scope[3]);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $rows[(int) $p['id']] = $p + ['name' => trim($p['firstName'] . ' ' . $p['lastName']) ?: 'Parent', 'kids' => [], 'temp' => null, 'way' => pslips_way($p)];
    }
    foreach (array_chunk(array_keys($rows), 500) as $ids) {
        $st = $pdo->prepare('SELECT ps.parent_id, s.id, s.firstName, s.lastName, c.class FROM parent_student ps JOIN students s ON s.id = ps.student_id AND s.status = 1 LEFT JOIN classes c ON c.id = s.class_id
            WHERE ps.status = 1 AND ps.parent_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY s.firstName, s.id');
        $st->execute($ids);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $rows[(int) $s['parent_id']]['kids'][(int) $s['id']] = trim($s['firstName'] . ' ' . $s['lastName']) . (trim((string) $s['class']) !== '' ? ' (' . trim($s['class']) . ')' : '');
        }
    }
    foreach (parent_temp_rows($pdo, $rows) as $id => $t) {
        $rows[$id]['temp'] = $t;
    }
    return $rows;
}

/** What this parent can sign in with: ['phone' => ..., 'email' => ...], only what is there. */
function pslips_way(array $p): array
{
    [$tidy, $wrong] = phone_tidy((string) $p['phoneNumber']);
    $email = trim((string) $p['email']);
    return ($wrong === '' && $tidy !== '' ? ['phone' => $tidy] : []) + (filter_var($email, FILTER_VALIDATE_EMAIL) ? ['email' => $email] : []);
}

/** parent_password_kind(), remembered for this sitting: looking at one password takes the server a moment. null: no time left, ask again. */
function pslips_kind(array $p, float $until): ?string
{
    if ($p['temp']) {
        return parent_password_kind($p, $p['temp']);
    }
    $key = substr(hash('sha256', $p['id'] . '|' . $p['phoneNumber'] . '|' . $p['password']), 0, 20);
    if (!isset($_SESSION['parent_slips_kind'][$key])) {
        if (microtime(true) > $until) {
            return null;
        }
        $_SESSION['parent_slips_kind'][$key] = parent_password_kind($p, null);
    }
    return $_SESSION['parent_slips_kind'][$key];
}

/** Passwords made in the last 15 minutes by this person that still work: [parent id => ['pw', 'sig', 'at', 'email', 'sms']]. $rows: pslips_parents(). */
function pslips_fresh(array $rows): array
{
    $all = is_array($_SESSION['parent_slips'] ?? null) ? $_SESSION['parent_slips'] : [];
    $_SESSION['parent_slips'] = array_filter($all, static fn($f) => $f['at'] > time() - 900);
    return array_filter(array_intersect_key($_SESSION['parent_slips'], $rows), static fn($f, $id) => hash_equals($f['sig'], account_password_sig((string) $rows[$id]['password'])), ARRAY_FILTER_USE_BOTH);
}

/** The parent portal as people type it. */
function pslips_address(): string
{
    $url = rtrim((string) ($GLOBALS['SCH']['parent_portal_url'] ?? ''), '/');
    return $url !== '' ? $url : rtrim(acct_app_url('parent'), '/');
}

function pslips_school(): string
{
    return trim((string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '')) ?: 'The school';
}

function pslips_ui_post(PDO $pdo, array $viewer): void
{
    $self = $viewer['self'];
    if (!pslips_allowed($pdo, $viewer)) {
        header('Location: parents.php');
        exit;
    }
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
    if ($do === 'pick') { // from the ticks on Parents: one list, "3,8,12"
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', is_string($_POST['ids'] ?? null) ? $_POST['ids'] : '')), static fn($i) => $i > 0)));
        if (!$ids) {
            sp_back($self, 'Tick at least one parent first, or choose a class here.', 'warning');
        }
        $_SESSION['parent_slips_pick'] = array_slice($ids, 0, 5000);
        header('Location: ' . $self . '?pick=1');
        exit;
    }
    parse_str(is_string($_POST['scope'] ?? null) ? $_POST['scope'] : '', $q);
    $scope = pslips_scope($pdo, $q);
    if (!$scope) {
        sp_back($self, 'Choose a class first.', 'warning');
    }
    $here = $self . '?' . $scope[0];
    $rows = pslips_parents($pdo, $scope);
    $fresh = pslips_fresh($rows);
    @set_time_limit(120);
    $until = microtime(true) + PSLIPS_SECONDS;

    if ($do === 'make' || $do === 'one' || $do === 'new') {
        $one = (int) ($_POST['id'] ?? 0);
        $who = $do === 'make' ? array_diff_key($rows, $fresh) : array_intersect_key($rows, [$one => 1]);
        $who = array_filter($who, static fn($p) => $p['way']);
        $made = $left = $lastId = $others = 0;
        $last = $other = '';
        $seen = is_string($_POST['seen'] ?? null) && (int) $_POST['seen'] > 0 ? (int) $_POST['seen'] : PHP_INT_MAX; // when this page was opened
        try {
            foreach ($who as $id => $p) {
                if (microtime(true) > $until) {
                    $left++;
                    continue;
                }
                if ($do !== 'new' && pslips_kind($p, INF) === 'own') {
                    continue;
                }
                $pw = parent_issue_temp($pdo, $id, $viewer['name'] ?: 'School office', $do === 'new', $sig, $seen, $taken);
                if ($taken !== null && !isset($fresh[$id])) { // a colleague made one meanwhile: their slip may be printed already
                    $others++;
                    $other = $p['name'] . ' was made a moment ago' . ($taken !== '' ? ' by ' . $taken : '');
                }
                if ($pw !== null) {
                    $_SESSION['parent_slips'][$id] = ['pw' => $pw, 'sig' => $sig, 'at' => time(), 'email' => 0, 'sms' => 0];
                    $made++;
                    [$last, $lastId] = [$p['name'], $id];
                }
            }
        } catch (Throwable $e) {
            error_log('parent slips: ' . $e->getMessage());
            if (!$made) {
                sp_back($here, 'The passwords could not be saved. Please try again.', 'danger');
            }
        }
        $meanwhile = $others ? ($others === 1 ? "A new slip for $other, in another window. That slip still works, so it was left as it is."
            : "$others parents were left as they are: slips for them were made a moment ago in another window, and those still work.") : '';
        if (!$made && $others) {
            sp_back($here, $meanwhile . ' If it is lost, press the button again.', 'warning');
        }
        if (!$made && $fresh && ($do !== 'new' || isset($fresh[$one]))) { // pressed twice
            sp_back($here, 'The slips are ready. Print or send them now.');
        }
        if (!$made) {
            sp_back($here, $do === 'make' ? 'There was no one to make a slip for.' : 'No new password was made. This parent already signs in with a password of their own, or has no phone number or email.', 'warning');
        }
        sp_log($pdo, $viewer, $do === 'new' ? 'Parent given a new password' : 'Parent sign-in slips made',
            $made === 1 ? "parent #$lastId" : $made . ' parents' . ($scope[1] !== '' ? ', ' . $scope[1] : ''));
        sp_back($here, ($made === 1 ? 'The slip for ' . $last . ' is ready.' : "$made slips are ready.") . ' Print or send ' . ($made === 1 ? 'it' : 'them') . ' now: the password' . ($made === 1 ? '' : 's') . ' can be read only for the next 15 minutes.'
            . ($left ? " $left more are waiting: press Make slips again." : '') . ($meanwhile !== '' ? ' ' . $meanwhile : ''));
    }

    if ($do === 'email' || $do === 'sms') {
        if ($do === 'sms') {
            require_once __DIR__ . '/channels.php';
            if (!sms_configured()) {
                sp_back($here, 'SMS is not set up yet (Settings > SMS & WhatsApp).', 'danger');
            }
        }
        $one = (int) ($_POST['id'] ?? 0);
        $todo = array_filter($fresh, static fn($f, $id) => !$f[$do] && (!$one || $id === $one) && isset($rows[$id]['way'][$do === 'sms' ? 'phone' : 'email']), ARRAY_FILTER_USE_BOTH);
        if (!$todo) {
            sp_back($here, 'There was nothing to send. Slips can be sent for 15 minutes after they are made.', 'warning');
        }
        $sent = $failed = $left = 0;
        foreach ($todo as $id => $f) {
            if (microtime(true) > $until) {
                $left++;
                continue;
            }
            $ok = $do === 'email' ? pslips_email($rows[$id], $f['pw']) : pslips_sms($rows[$id], $f['pw']);
            if ($ok) {
                $_SESSION['parent_slips'][$id][$do] = time();
                $sent++;
            } else {
                $failed++;
            }
        }
        $how = $do === 'sms' ? 'by SMS' : 'by email';
        if ($sent) {
            sp_log($pdo, $viewer, 'Parent sign-in details sent', $sent === 1 && count($todo) === 1 ? "parent #$id $how" : "$sent parents $how");
        }
        sp_back($here, trim(($sent ? "Sign-in details sent to $sent parent" . ($sent === 1 ? '' : 's') . " $how." : '') . ($failed ? " $failed could not be sent. Print " . ($failed === 1 ? 'that slip' : 'those slips') . ' instead.' : '')
            . ($left ? " $left more are waiting: press the button again." : '')), $failed ? 'warning' : 'success');
    }
    sp_back($here, 'Nothing was changed.', 'warning');
}

function pslips_email(array $p, string $pw): bool
{
    $school = pslips_school();
    return acct_mail(is_array($GLOBALS['SCH'] ?? null) ? $GLOBALS['SCH'] : [], $p['way']['email'], "$school: your parent portal sign-in", [
        'title' => 'Your parent portal sign-in',
        'preheader' => "How to sign in to the $school parent portal.",
        'greeting' => 'Dear ' . $p['name'] . ',',
        'text' => "Here is how to sign in to the $school parent portal, where you see results, fees and messages.",
        'rows' => [['Sign in with', implode(' or ', $p['way'])], ['Temporary password', $pw]],
        'button' => ['label' => 'Sign in to the parent portal', 'url' => pslips_address() . '/login.php'],
        'note' => "You choose your own password when you sign in. The temporary one then stops working.\nIf you did not expect this email, please contact the school office.",
    ]);
}

function pslips_sms_text(array $p, string $pw): string
{
    return sms_text('full', pslips_school(), 'parent portal sign-in', preg_replace('#^https?://#', '', pslips_address()) . "\nPhone number: " . $p['way']['phone'] . "\nTemporary password: $pw\nYou choose your own when you sign in.");
}

function pslips_sms(array $p, string $pw): bool
{
    $r = chan_send([['id' => $p['id'], 'name' => $p['name'], 'phone' => $p['way']['phone'], 'sms_text' => pslips_sms_text($p, $pw)]], ['sms' => true, 'school' => pslips_school(), 'subject' => '', 'body' => '']);
    return ($r['sms']['sent'] ?? 0) > 0;
}

function pslips_ui_html(PDO $pdo, array $viewer): string
{
    if (!pslips_allowed($pdo, $viewer)) {
        $_SESSION['parent_flash'] = 'Sign-in slips are made by people who may edit parents. Ask the super admin to allow it in Settings > Permissions.';
        header('Location: parents.php');
        exit;
    }
    $self = sp_h($viewer['self']);
    $scope = pslips_scope($pdo, $_GET);
    if (!$scope) {
        return pslips_choose($pdo, $self);
    }
    $rows = pslips_parents($pdo, $scope);
    $fresh = pslips_fresh($rows);
    $one = strncmp($scope[0], 'parent=', 7) === 0;
    if (isset($_GET['print']) && $fresh) {
        pslips_print(array_intersect_key($rows, $fresh), $fresh);
        exit;
    }
    if (!$rows) {
        $gone = $one ? ui_empty('This parent cannot sign in', 'The account is inactive or no longer there. Set it to Active under Edit Details first.', 'user-check')
            : ui_empty('No parents here', 'Link parents to the students first, or choose another class.', 'users');
        return '<div class="phead"><div><h1 class="page-title">' . sp_h($scope[1] ?: 'Sign-in slip') . '</h1></div><div class="phead-actions"><a class="btn btn-secondary" href="' . $self . '">All classes</a></div></div><section class="block">' . $gone . '</section>';
    }

    // Who needs a slip? Looking at the passwords takes a moment, so a long list is done in a few goes.
    $until = microtime(true) + 6;
    $need = $own = $noWay = [];
    $unknown = 0;
    foreach ($rows as $id => $p) {
        if (!$p['way']) {
            $noWay[$id] = $p;
        } elseif (isset($fresh[$id])) {
            continue;
        } elseif (($kind = pslips_kind($p, $until)) === null) {
            $unknown++;
        } elseif ($kind === 'own') {
            $own[$id] = $p;
        } else {
            $need[$id] = $p + ['kind' => $kind];
        }
    }
    $form = static fn(string $do, string $button, string $extra = '', string $ask = '') => '<form method="post" class="d-inline"' . ($ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask, JSON_UNESCAPED_UNICODE)) . ')"' : '') . '>' . sp_token()
        . '<input type="hidden" name="scope" value="' . sp_h($scope[0]) . '"><input type="hidden" name="seen" value="' . time() . '"><input type="hidden" name="do" value="' . $do . '">' . $extra . $button . '</form>';
    $s = static fn(int $n): string => $n === 1 ? '' : 's';
    $sub = static fn(array $p): string => '<small class="d-block text-muted" style="overflow-wrap:anywhere">' . implode(' · ', array_map(static fn($w) => str_replace('@', '<wbr>@', sp_h($w)), $p['way'])) . '</small>'
        . ($p['kids'] ? '<small class="d-block text-muted">Parent of ' . sp_h(implode(', ', $p['kids'])) . '</small>' : '');

    if ($unknown) { // the page opens again by itself and goes on
        $GLOBALS['spScripts'] = '<script>setTimeout(function () { location.reload(); }, 400);</script>';
        return '<div class="phead"><div><h1 class="page-title">' . sp_h($scope[1]) . ': sign-in slips</h1></div></div><section class="block">'
            . ui_empty('Looking who needs a slip', 'Done for ' . (count($rows) - $unknown) . ' of ' . count($rows) . ' parents. This page opens by itself when it is ready.', 'loader') . '</section>';
    }

    $title = $one ? reset($rows)['name'] . ': sign-in slip' : $scope[1] . ': sign-in slips';
    $waiting = count(array_filter($need, static fn($p) => $p['kind'] === 'temp'));
    $ask = $waiting ? ($one ? 'The slip made on ' . date('j M Y', strtotime(reset($need)['temp']['made_at'])) . ' stops working. Make a new one?'
        : "$waiting of these parents have a slip they have not used yet. That slip stops working and they need the new one. Go on?") : '';
    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($title) . '</h1><p>Each slip has the parent portal address, the phone number or email to sign in with, and a temporary password. The parent then chooses their own.</p></div><div class="phead-actions">'
        . ($one ? '<a class="btn btn-secondary" href="parent.php?parent_id=' . (int) array_key_first($rows) . '">Back to the parent</a>' : '<a class="btn btn-secondary" href="' . $self . '">All classes</a>')
        . ($need ? $form('make', '<button class="btn ' . ($fresh ? 'btn-secondary' : 'btn-primary') . '">Make ' . ($one ? 'the slip' : count($need) . ' slip' . $s(count($need))) . '</button>', '', $ask) : '') . '</div></div>';

    if ($fresh) {
        require_once __DIR__ . '/channels.php';
        require_once __DIR__ . '/message-send.php'; // sms_page_price()
        $mail = count(array_filter($fresh, static fn($f, $id) => !$f['email'] && isset($rows[$id]['way']['email']), ARRAY_FILTER_USE_BOTH));
        $text = sms_configured() ? array_filter($fresh, static fn($f, $id) => !$f['sms'] && isset($rows[$id]['way']['phone']), ARRAY_FILTER_USE_BOTH) : [];
        $cost = 0;
        foreach ($text as $id => $f) {
            $cost += sms_pages(pslips_sms_text($rows[$id], $f['pw'])) * sms_page_price();
        }
        $out .= '<section class="block"><header class="block-head"><h2>Ready to give out</h2></header><div class="block-body"><p>These passwords can be read here for 15 minutes only. Give each parent only their own slip.</p><div class="btn-row">'
            . '<a class="btn btn-primary" href="' . $self . '?' . sp_h($scope[0]) . '&amp;print=1" target="_blank" rel="noopener"><i class="fe fe-printer" aria-hidden="true"></i> Print ' . count($fresh) . ' slip' . $s(count($fresh)) . '</a> '
            . ($mail ? $form('email', '<button class="btn btn-secondary"><i class="fe fe-mail" aria-hidden="true"></i> Send by email (' . $mail . ')</button>', '', "Email the sign-in details to $mail parent" . $s($mail) . '?') . ' ' : '')
            . ($text ? $form('sms', '<button class="btn btn-secondary"><i class="fe fe-message-square" aria-hidden="true"></i> Send by SMS (' . count($text) . ')</button>', '', 'Send the sign-in details by SMS to ' . count($text) . ' parent' . $s(count($text)) . '? It costs about ₦' . number_format($cost, 2) . '.') : '')
            . '</div></div><ul class="rows">';
        foreach ($fresh as $id => $f) {
            $p = $rows[$id];
            $told = array_filter([$f['email'] ? 'Emailed' : '', $f['sms'] ? 'Sent by SMS' : '']);
            $out .= '<li><span class="row-main"><strong>' . sp_h($p['name']) . '</strong>' . $sub($p) . '</span>' . ($told ? '<span class="badge badge-success">' . implode(', ', $told) . '</span>' : '')
                . '<strong class="h5 mb-0 text-nowrap" style="user-select:all">' . sp_h($f['pw']) . '</strong></li>';
        }
        $out .= '</ul></section>';
    }
    if ($need) {
        $out .= '<section class="block"><header class="block-head"><h2>Need a slip</h2><span class="text-muted">' . count($need) . '</span></header>';
        foreach ($need as $id => $p) {
            $was = $p['kind'] === 'temp' ? 'Slip made ' . date('j M Y', strtotime($p['temp']['made_at'])) . ', not used yet' : 'Never chose a password';
            $out .= '<details class="fold px-4"' . ($one ? ' open' : '') . '><summary><span class="row-main"><strong>' . sp_h($p['name']) . '</strong>' . $sub($p) . '</span><span class="badge badge-' . ($p['kind'] === 'temp' ? 'warning' : 'secondary') . ' ml-auto">'
                . ($p['kind'] === 'temp' ? 'Not used yet' : 'No slip yet') . '</span></summary><div class="pb-3"><p class="text-muted mb-2">' . sp_h($was) . '.</p>'
                . $form('one', '<button class="btn btn-sm btn-primary" style="min-height:44px">' . ($p['kind'] === 'temp' ? 'Make a new slip' : 'Make a slip') . '</button>', '<input type="hidden" name="id" value="' . $id . '">', $p['kind'] === 'temp' ? 'The slip ' . $p['name'] . ' has now stops working. Make a new one?' : '') . '</div></details>';
        }
        $out .= '</section>';
    }
    if ($noWay) {
        $out .= '<section class="block"><header class="block-head"><h2>Cannot sign in yet</h2></header><p class="px-4 text-muted mb-2">These parents have no email address and no correct phone number. Add one of the two first.</p><ul class="rows">';
        foreach ($noWay as $id => $p) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($p['name']) . '</strong><small>' . sp_h($p['kids'] ? 'Parent of ' . implode(', ', $p['kids']) : 'No child linked') . '</small></span><a class="btn btn-sm btn-secondary" style="min-height:44px" href="edit_parent.php?parent_id=' . $id . '">Edit details</a></li>';
        }
        $out .= '</ul></section>';
    }
    if ($own) {
        $out .= '<section class="block"><header class="block-head"><h2>Already sign' . ($one ? 's' : '') . ' in</h2><span class="text-muted">' . ($one ? '' : count($own)) . '</span></header><p class="px-4 text-muted mb-2">'
            . ($one ? 'This parent chose their own password, so no slip is needed.' : 'These parents chose their own password, so they get no slip.') . ' Give a new password only when a parent has forgotten theirs.</p>';
        foreach ($own as $id => $p) {
            $out .= '<details class="fold px-4"' . ($one ? ' open' : '') . '><summary><span class="row-main"><strong>' . sp_h($p['name']) . '</strong>' . $sub($p) . '</span><span class="badge badge-success ml-auto">Already signs in</span></summary><div class="pb-3">'
                . $form('new', '<button class="btn btn-sm btn-secondary" style="min-height:44px">New password</button>', '<input type="hidden" name="id" value="' . $id . '">', 'Give ' . $p['name'] . ' a new password? The one they use now stops working and they are signed out.') . '</div></details>';
        }
        $out .= '</section>';
    }
    return $out;
}

/** The first page: choose a class. */
function pslips_choose(PDO $pdo, string $self): string
{
    $out = '<div class="phead"><div><h1 class="page-title">Sign-in slips for parents</h1><p>Parents sign in with their phone number or email address. Print a slip with a temporary password for those who have not signed in yet. No email address is needed.</p></div>'
        . '<div class="phead-actions"><a class="btn btn-secondary" href="parents.php">Choose from the parents list</a></div></div>';
    $n = [];
    foreach ($pdo->query('SELECT s.class_id, COUNT(DISTINCT p.id) AS n FROM parent_student ps JOIN students s ON s.id = ps.student_id AND s.status = 1 JOIN parents p ON p.id = ps.parent_id AND COALESCE(p.status, 1) = 1
        WHERE ps.status = 1 GROUP BY s.class_id') as $r) {
        $n[(int) $r['class_id']] = (int) $r['n'];
    }
    $row = static fn(string $q, string $ico, string $name, string $sub): string => '<li class="is-link"><span class="row-ico"><i class="fe fe-' . $ico . '" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . $self . '?' . $q . '"><strong>' . sp_h($name) . '</strong></a><small>' . $sub . '</small></span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></li>';
    $say = static fn(int $k): string => $k === 0 ? 'No parents linked yet' : number_format($k) . ' parent' . ($k === 1 ? '' : 's');
    $new = (int) $pdo->query('SELECT COUNT(*) FROM parents p WHERE COALESCE(p.status, 1) = 1 AND p.created_at >= NOW() - INTERVAL 7 DAY')->fetchColumn();
    $alone = (int) $pdo->query('SELECT COUNT(*) FROM parents p WHERE COALESCE(p.status, 1) = 1 AND ' . PSLIPS_ALONE)->fetchColumn();
    if ($new || $alone) {
        $out .= '<section class="block"><ul class="rows">' . ($new ? $row('show=new', 'user-plus', 'Added in the last 7 days', $say($new)) : '') . ($alone ? $row('show=alone', 'user-x', 'Without a child in a class', $say($alone)) : '') . '</ul></section>';
    }
    $classes = class_list($pdo);
    if (!$classes) {
        return $out . '<section class="block">' . ui_empty('No classes yet', 'Add the classes of the school first.', 'home') . '</section>';
    }
    $out .= '<section class="block"><header class="block-head"><h2>Classes</h2></header><ul class="rows">';
    foreach ($classes as $c) {
        $out .= $row('class=' . (int) $c['id'], 'users', (string) $c['class'], $say($n[(int) $c['id']] ?? 0));
    }
    return $out . '</ul></section>';
}

/** Slips to cut out, eight on a page. */
function pslips_print(array $rows, array $fresh): void
{
    $school = sp_h(pslips_school());
    $url = sp_h(preg_replace('#^https?://#', '', pslips_address()));
    header('Cache-Control: no-store');
    require_once __DIR__ . '/paper-script.php';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Parent sign-in slips</title><style>'
        . 'body{margin:0;font:14px/1.4 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#111827;background:#eef0f3}.bar{padding:12px 16px;background:#fff;border-bottom:1px solid #d1d5db}'
        . '.bar button{font:inherit;min-height:44px;padding:8px 16px;border:0;border-radius:8px;background:#2456d3;color:#fff;cursor:pointer;margin-right:12px}.sheet{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:0;max-width:800px;margin:16px auto;background:#fff}'
        . '.slip{padding:14px 18px;border:1px dashed #9ca3af;break-inside:avoid}.slip h2{margin:0 0 2px;font-size:13px;color:#4b5563}.slip h3{margin:0;font-size:17px}.slip .kids{margin:0 0 8px}.slip dl{display:grid;grid-template-columns:auto 1fr;gap:3px 12px;margin:0 0 8px}'
        . '.slip dt{color:#4b5563}.slip dd{margin:0;font-weight:700;overflow-wrap:anywhere}.slip .pw{font:700 19px/1.3 ui-monospace,Consolas,"Courier New",monospace;letter-spacing:.06em}.slip p{margin:0;font-size:12px;color:#4b5563}'
        . '@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;max-width:none;grid-template-columns:1fr 1fr}@page{size:A4;margin:10mm}}</style>' . paper_script() . '</head><body>'
        . '<div class="bar"><button type="button" onclick="print()">Print</button>' . count($rows) . ' slip' . (count($rows) === 1 ? '' : 's') . '. Give each parent only their own.</div><div class="sheet">';
    foreach ($rows as $id => $p) {
        $names = [];
        foreach ($p['way'] as $v) {
            $names[] = sp_h($v);
        }
        echo '<div class="slip"><h2>' . $school . ' · Parent portal</h2><h3>' . sp_h($p['name']) . '</h3><p class="kids">' . sp_h($p['kids'] ? 'Parent of ' . implode(', ', $p['kids']) : '') . '</p><dl><dt>Open</dt><dd>' . $url
            . '</dd><dt>Sign in with</dt><dd>' . implode('<br>or ', $names) . '</dd><dt>Password</dt><dd class="pw">' . sp_h($fresh[$id]['pw']) . '</dd></dl><p>This password is temporary. When you sign in, the page asks you to choose your own. Do not show it to anyone.</p></div>';
    }
    echo '</div></body></html>';
}
