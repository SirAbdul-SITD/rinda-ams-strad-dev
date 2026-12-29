<?php
/**
 * Public demo logins: five accounts anyone may use to try Rinda.
 *
 * They can use the school's pages, but the server refuses, for them:
 *  - saving anything in Settings, and opening the settings pages kept for the main account;
 *  - adding, approving, disabling or deleting people, and changing any sign-in details or student PIN
 *    (those forms open and can be filled in: only saving is refused, see demo_people_forms());
 *  - uploading files (strangers would otherwise publish them on this website).
 * Emails, SMS, WhatsApp and phone notices look sent to them, but nothing leaves the server. The pages say so
 * (demo_head_script, and the forgotten password page).
 *
 * demo_guard() runs from create_pdo() in config.php, so it covers every page and every script a page
 * calls, not only the buttons. While the demo school is on, the same limits apply to every parent, staff
 * and admin session.
 *
 * The accounts are part of the made-up school that Settings > Demo school puts in place (demo website only; includes/demo-data).
 */
declare(strict_types=1);

if (!function_exists('demo_active')) {
    /** Portal marker (as in $_SESSION['portal']) => sign-in email. */
    define('DEMO_LOGINS', [
        'parent' => 'parent@rinda.strad.africa',
        'staff' => 'staff@rinda.strad.africa',
        'admin' => 'admin@rinda.strad.africa',
        'super-admin' => 'superadmin@rinda.strad.africa',
    ]);
    /** Not a secret: the demo website shows it on its sign-in pages. */
    define('DEMO_PASSWORD', 'RindaDemo1');
    /** The demo student signs in with an admission number and this PIN. */
    define('DEMO_PIN', '274913');
    /** Seconds given to pages that are still saving something before the data is swapped. */
    define('DEMO_PAUSE', 3);

    /** Is this copy of Rinda the public demo? It is when its folder is called demo, or with DEMO_SITE=1 in .env. */
    function demo_site(): bool
    {
        $set = strtolower(trim((string) ($GLOBALS['_ENV_CONFIG']['DEMO_SITE'] ?? '')));
        if ($set !== '') {
            return in_array($set, ['1', 'true', 'yes', 'on'], true);
        }
        return basename(dirname(__DIR__)) === 'demo'
            || strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/demo/') === 0; // never by the address: a visitor chooses that
    }

    /** Is the demo school in place of this website's own data right now? (Settings > Demo school) */
    function demo_on(): bool
    {
        if (!isset($GLOBALS['demo_on'])) {
            if (!demo_site()) {
                return false;
            }
            create_pdo(); // looks: demo_attach()
        }
        return $GLOBALS['demo_on'];
    }

    /** From create_pdo(): sees whether the demo is on, waits out a switch, starts the nightly reset, then guards the request. */
    function demo_attach(PDO $pdo): void
    {
        if (demo_site()) {
            $made = 0;
            try {
                $made = (int) $pdo->query('SELECT made_at FROM demo_info')->fetchColumn(); // only the demo school has this table
            } catch (PDOException $e) {
            }
            $GLOBALS['demo_on'] = $made > 0;
            if (PHP_SAPI !== 'cli') {
                $busy = 0;
                try {
                    $busy = (int) $pdo->query('SELECT busy_until FROM demo_switch')->fetchColumn();
                } catch (PDOException $e) {
                }
                if ($busy > time()) {
                    demo_say(503, 'One moment', 'The demo school is being set up. This page opens by itself in a few seconds.', true);
                }
                if ($busy > 0 && $made === 0) { // the server stopped in the middle of a switch
                    require_once __DIR__ . '/demo-data/swap.php';
                    try {
                        demo_swap_recover($pdo);
                    } catch (Throwable $e) {
                        error_log('demo recover: ' . $e->getMessage());
                    }
                }
                if ($made > 0 && $made < demo_reset_due()) {
                    demo_reset_later($pdo);
                }
                if ($made > 0 && demo_page() === 'student/validate_login.php') {
                    register_shutdown_function('demo_student_fresh', $pdo);
                }
            }
        }
        demo_guard();
    }

    /** The last time it was 2 in the morning: a demo school older than this is replaced. */
    function demo_reset_due(): int
    {
        $t = strtotime('today 02:00');
        return $t <= time() ? $t : strtotime('yesterday 02:00');
    }

    /** Resets the demo after this page has been sent, so no scheduled job is needed. Tried at most every 15 minutes. */
    function demo_reset_later(PDO $pdo): void
    {
        static $once = false;
        if ($once) {
            return;
        }
        $once = true;
        register_shutdown_function(static function () use ($pdo): void {
            try {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $f) {
                    if (function_exists($f)) {
                        $f();
                    }
                }
                // made_at again: someone else may have reset it while this page was loading
                $st = $pdo->prepare('UPDATE demo_info SET tried_at = ? WHERE tried_at < ? AND made_at < ?');
                $st->execute([time(), time() - 900, demo_reset_due()]);
                if ($st->rowCount() === 1) {
                    require_once __DIR__ . '/demo-data/swap.php';
                    demo_reset($pdo, 0);
                }
            } catch (Throwable $e) {
                error_log('demo reset: ' . $e->getMessage());
            }
        });
    }

    /** Everyone shares the demo student: after signing in, a visitor can take the open tests and vote, also when an earlier visitor did. */
    function demo_student_fresh(PDO $pdo): void
    {
        if (($_SESSION['portal'] ?? '') !== 'student' || empty($_SESSION['user_id'])) {
            return; // the sign-in failed
        }
        try {
            $id = (int) $_SESSION['user_id'];
            $st = $pdo->prepare("SELECT s.class_id FROM student_accounts a JOIN students s ON s.id = a.student_id WHERE a.student_id = ? AND a.set_by = 'Demo login'");
            $st->execute([$id]);
            if (!($class = (int) $st->fetchColumn())) {
                return;
            }
            $pdo->prepare("UPDATE cbt_attempts a JOIN cbt_tests t ON t.id = a.test_id SET a.again = 1 WHERE a.student_id = ? AND a.submitted_at IS NOT NULL
                AND t.kind = 'test' AND t.status = 'open' AND t.released_at IS NULL AND (t.closes_at IS NULL OR t.closes_at > ?)
                AND NOT EXISTS (SELECT 1 FROM (SELECT test_id, student_id, number FROM cbt_attempts) l WHERE l.test_id = a.test_id AND l.student_id = a.student_id AND l.number > a.number)")->execute([$id, time()]);
            // The votes stay counted: a classmate who has not voted takes the place on the list of voters.
            $voted = $pdo->prepare("SELECT v.election_id FROM election_voters v JOIN elections e ON e.id = v.election_id WHERE v.student_id = ? AND e.status = 'open'");
            $voted->execute([$id]);
            foreach ($voted->fetchAll(PDO::FETCH_COLUMN) as $e) {
                $pdo->prepare('UPDATE election_voters SET student_id = (SELECT id FROM students s WHERE s.class_id = ? AND s.status = 1 AND s.id <> ?
                    AND NOT EXISTS (SELECT 1 FROM (SELECT election_id, student_id FROM election_voters) v WHERE v.election_id = ? AND v.student_id = s.id) ORDER BY s.id LIMIT 1)
                    WHERE election_id = ? AND student_id = ?')->execute([$class, $id, $e, $e, $id]);
            }
        } catch (PDOException $e) {
            error_log('demo student: ' . $e->getMessage()); // e.g. every classmate has voted
        }
    }

    function demo_email(?string $email): bool
    {
        return in_array(strtolower(trim((string) $email)), DEMO_LOGINS, true);
    }

    /** Is the signed-in person limited to what a demo visitor may do? */
    function demo_active(): bool
    {
        if (!empty($GLOBALS['demo_sending'])) { // a message a demo visitor scheduled, sent later by the server
            return true;
        }
        if (empty($_SESSION['user_id']) || !is_string($_SESSION['email'] ?? null)) {
            return false;
        }
        return demo_email($_SESSION['email'])
            || (($_SESSION['portal'] ?? '') !== 'super-admin' && demo_on());
    }

    /** Should messages only look sent? Demo visitors always, and everyone while the demo school is on: its people are made up. */
    function demo_quiet(): bool
    {
        if (!empty($GLOBALS['demo_real_send'])) { // the main account's own password reset
            return false;
        }
        return demo_active() || demo_on();
    }

    /** Was this message written by a demo visitor? ($type and $id as kept in message_schedule.) */
    function demo_sender(PDO $pdo, string $type, int $id): bool
    {
        if ($type !== 'super-admin') {
            if (demo_on()) {
                return true;
            }
            $table = 'staffs';
        } else {
            $table = 'super_admin';
        }
        $st = $pdo->prepare("SELECT email FROM $table WHERE id = ?");
        $st->execute([$id]);
        return demo_email((string) $st->fetchColumn());
    }

    /** This request's page, from the top folder, e.g. "super-admin/hr/save-staff.php". */
    function demo_page(): string
    {
        $file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__))) . '/';
        return strncmp($file, $root, strlen($root)) === 0 ? substr($file, strlen($root)) : '';
    }

    /** Forms about people that a demo visitor may open. Each of them only shows something when it is opened (GET). */
    function demo_people_forms(): array
    {
        return ['hr/add-staff.php', 'academics/add_parent.php', 'academics/admit_student.php', 'academics/import-students.php',
            'academics/update-application-status.php', 'academics/disable-student.php', 'academics/delete-student.php'];
    }

    /** What would have happened in a real school, for someone who pressed Save on one of those forms. */
    function demo_people_words(string $path): string
    {
        $file = basename($path, '.php');
        if ($file === 'import-students') {
            return 'In your own school Rinda would now read this file and show you every student in it before anything is saved. The demo takes no files.';
        }
        $edit = $file === 'save-staff' && !empty($_POST['staff_id']);
        $would = ['admit' => 'this student would now be added', 'admit_student' => 'this student would now be added', 'grant-admission' => 'this child would now be admitted',
            'save-staff' => $edit ? 'the changes to this member of staff would now be saved' : 'this member of staff would now be added', 'add-staff' => 'this member of staff would now be added',
            'staff-login' => 'this member of staff would now get a new password', 'register_parent' => 'this parent would now be added', 'add_parent' => 'this parent would now be added',
            'change_application_status' => 'this application would now be changed', 'update-application-status' => 'this application would now be changed',
            'switch_student_status' => 'this student would now be switched on or off', 'disable-student' => 'this student would now be switched on or off',
            'delete-student' => 'this student would now be deleted, if nothing is on record for them', 'add_student_parent_dump' => 'this parent would now be linked to the student',
            'proccess_link' => 'this parent would now be linked to the student', 'unlink-student' => 'this parent would no longer be linked to the student'][$file] ?? 'this would now be saved';
        return "In your own school $would. The demo keeps its people as they are, so nothing was saved.";
    }

    /** Why a demo visitor may not make this request, or ''. */
    function demo_refusal(): string
    {
        $page = demo_page();
        // Public pages, signed in or not.
        if ($page === 'parent/register_parent.php') {
            return 'New accounts cannot be made in the demo. Use the demo login on the sign-in page.';
        }
        if ($page === 'application/upload.php') {
            return 'Files cannot be uploaded in the demo.';
        }
        if (!demo_active()) {
            return ''; // not signed in: the portals ask for that themselves
        }
        if (!preg_match('#^(super-admin|admin|staffs|parent|student)/(.+)$#', $page, $m)) {
            return '';
        }
        [, $portal, $path] = $m;
        // Signing in and out always works.
        if (in_array($path, ['login.php', 'validate_login.php', 'logout.php', 'app.php'], true)) {
            return '';
        }

        // Closed completely.
        if ($portal === 'super-admin'
            && preg_match('#^settings/(messaging|ai|backup|photos|db-update|permissions|activity-log|email-test|demo-logins)\.php$#', $path)) {
            return 'This page is only for the main super admin account.';
        }
        $looking = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
        if (preg_match('#^(hr/(add-staff|save-staff|staff-login)|academics/(add_parent|register_parent|admit_student|admit|import-students|grant-admission'
            . '|change_application_status|update-application-status|switch_student_status|disable-student|delete-student|add_student_parent_dump|proccess_link|unlink-student))\.php$#', $path)) {
            // The forms themselves may be opened and filled in; everything that saves stays closed, however it is asked.
            return $looking && in_array($path, demo_people_forms(), true) ? '' : demo_people_words($path);
        }

        if ($looking) {
            return '';
        }

        // May be looked at, not saved.
        if (strncmp($path, 'settings/', 9) === 0 || $path === 'hr/payroll-settings.php' || $path === 'assessments/grading.php') {
            return 'Settings cannot be changed in the demo.';
        }
        if (preg_match('#^(academics/student-pins|dashboard/student-pin|change-pin)\.php$#', $path)) {
            return 'Student PINs cannot be made or changed in the demo.';
        }
        if (preg_match('#^((change|forgot|reset)[-_]password\.php|profile/(index|settings|edit_profile|profile)\.php|push\.php)$#', $path)) {
            return 'This demo account is shared, so its details and password cannot be changed.';
        }
        if ($path === 'dashboard/my-details.php') {
            return 'This demo account is shared, so its details and password cannot be changed.';
        }
        if ($path === 'dashboard/link-child.php' || $path === 'academics/parent-requests.php') {
            return 'The demo cannot add, approve, disable or remove people. Everything else is yours to try.';
        }
        if ($path === 'academics/parent-slips.php' && ($_POST['do'] ?? '') !== 'pick') {
            return 'Account details cannot be changed in the demo.';
        }
        if ($path === 'academics/edit_parent.php' && array_diff(array_keys($_POST), ['parent_id', 'csrf_token'])) {
            return 'Account details cannot be changed in the demo.';
        }
        if ($path === 'academics/update-student-info.php' && array_key_exists('status', $_POST)) {
            return 'The demo cannot disable people.';
        }
        // Another class would take the timetable, tests and homework away from the demo student every visitor shares.
        if ((($path === 'academics/update-student-info.php' && isset($_POST['class_id'])) || $path === 'academics/class_update.php') && demo_moves_student()) {
            return 'This student is the demo student, who stays in this class. Try it with another student.';
        }
        if ($path === 'academics/student-imports.php') {
            return 'In your own school these students and parents would now be removed. The demo keeps its people as they are, so nothing was changed.';
        }
        if ($path === 'academics/promotion.php' && in_array($_POST['action'] ?? '', ['promote', 'undo'], true)) {
            return 'The demo shows the promotion preview, but does not move the whole school.';
        }
        if ($path === 'messages/whatsapp-replies.php' && !empty($_POST['save_number'])) {
            return 'Account details cannot be changed in the demo.';
        }
        // Report cards: design one and save the draft, but not change what the school uses.
        if (($path === 'assessments/result-format.php' && !in_array($_POST['action'] ?? '', ['create', 'copy'], true))
            || ($path === 'assessments/draft-result-format.php' && !in_array($_POST['action'] ?? '', ['card', 'save'], true))
            || ($path === 'assessments/release-results.php' && isset($_POST['hold']))) {
            return 'In the demo you can design a report card and save the draft. How the school uses it cannot be changed.';
        }
        if ($path === 'assessments/class-remarks.php' && isset($_POST['sentence'])) { // remarks themselves can be tried
            return 'Settings cannot be changed in the demo.';
        }
        if (preg_match('#(^|/)staff-files\.php$#', $path)) {
            return 'Staff files cannot be changed in the demo.';
        }
        foreach ($_FILES as $f) {
            foreach ((array) ($f['error'] ?? []) as $err) {
                if (is_array($err) || (int) $err !== UPLOAD_ERR_NO_FILE) {
                    return 'Files cannot be uploaded in the demo. Everything else on this page works without one.';
                }
            }
        }
        return '';
    }

    /** Would this request put the demo student in another class? */
    function demo_moves_student(): bool
    {
        try {
            $row = demo_on() ? create_pdo()->query("SELECT s.id, s.admission_no, s.class_id FROM student_accounts a JOIN students s ON s.id = a.student_id WHERE a.set_by = 'Demo login' LIMIT 1")->fetch(PDO::FETCH_ASSOC) : null;
        } catch (PDOException $e) {
            return false;
        }
        $number = is_string($_POST['admission_no'] ?? null) ? trim($_POST['admission_no']) : '';
        return $row && ((int) ($_POST['id'] ?? 0) === (int) $row['id'] || strcasecmp($number, trim((string) $row['admission_no'])) === 0)
            && (int) ($_POST['section'] ?? 1) === 1 && (int) ($_POST['class_id'] ?? 0) !== (int) $row['class_id'];
    }

    /** [email, password] to show on a portal's sign-in page ($folder: parent, staffs, admin, super-admin), or null. */
    function demo_login_offer(string $folder): ?array
    {
        if ($folder === 'student') {
            try {
                // the account the demo school was made with (includes/demo-data/parts/80-student-portal.php)
                $row = demo_on() ? create_pdo()->query("SELECT s.admission_no, a.pin_hash FROM student_accounts a JOIN students s ON s.id = a.student_id WHERE a.set_by = 'Demo login' LIMIT 1")->fetch(PDO::FETCH_ASSOC) : null;
                return $row && password_verify(DEMO_PIN, (string) $row['pin_hash']) ? [(string) $row['admission_no'], DEMO_PIN] : null;
            } catch (Throwable $e) {
                return null;
            }
        }
        $portal = $folder === 'staffs' ? 'staff' : $folder;
        if (!isset(DEMO_LOGINS[$portal]) || !demo_on()) {
            return null;
        }
        try {
            $row = demo_login_row(create_pdo(), $portal);
        } catch (Throwable $e) {
            return null;
        }
        return $row && (int) $row['status'] === 1 && password_verify(DEMO_PASSWORD, (string) $row['password'])
            ? [DEMO_LOGINS[$portal], DEMO_PASSWORD] : null;
    }

    /** The account behind a demo login, or null when it has not been made. */
    function demo_login_row(PDO $pdo, string $portal): ?array
    {
        $table = ['parent' => 'parents', 'super-admin' => 'super_admin'][$portal] ?? 'staffs';
        $st = $pdo->prepare("SELECT * FROM $table WHERE email = ? LIMIT 1");
        $st->execute([DEMO_LOGINS[$portal]]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Stops a request a demo visitor may not make. */
    function demo_guard(): void
    {
        static $done = null;
        $who = ($_SESSION['portal'] ?? '') . ' ' . ($_SESSION['user_id'] ?? ''); // once for each person: "Stay logged in" makes the session later in the same request
        if ($done === $who || PHP_SAPI === 'cli' || !(demo_active() || (empty($_SESSION['user_id']) && demo_on()))) {
            return;
        }
        $done = $who;
        $why = demo_refusal();
        if ($why === '') {
            return;
        }
        require_once __DIR__ . '/session-check.php';
        http_response_code(403);
        header('Cache-Control: no-store');
        if (account_request_is_ajax() || !preg_match('#^(super-admin|admin|staffs|parent|student)/(?!register_parent)#', demo_page())) {
            header('Content-Type: application/json; charset=utf-8');
            header('X-Rinda-Demo: ' . $why);
            echo json_encode(['success' => false, 'ok' => false, 'status' => 'error', 'message' => $why, 'error' => $why]);
            exit;
        }
        demo_say(403, strncmp($why, 'In your own school', 18) === 0 ? 'This is the demo' : 'Not in the demo', $why);
    }

    /** A small page of its own (or JSON for a page's script), then stops. $wait: opens again by itself. */
    function demo_say(int $status, string $title, string $text, bool $wait = false): void
    {
        require_once __DIR__ . '/session-check.php';
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($wait) {
            header('Retry-After: 5');
        }
        if (account_request_is_ajax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'ok' => false, 'message' => $text, 'error' => $text]);
            exit;
        }
        header('Content-Type: text/html; charset=utf-8');
        $home = ['super-admin' => 'administration/', 'admin' => 'academics/', 'staff' => 'academics/', 'parent' => 'dashboard/', 'student' => 'dashboard/'][$_SESSION['portal'] ?? ''] ?? '';
        $home = str_repeat('../', max(0, substr_count(demo_page(), '/') - 1)) . $home;
        $h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        // A page that was being saved is not sent again by itself: it goes back to the page's address.
        $again = $wait ? '<script>setTimeout(function(){location.replace(location.href)},5000)</script>' : '';
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $h($title) . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F7F8F4;color:#4C5246;font:400 1.0625rem/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
            . 'main{width:min(440px,100% - 40px);box-sizing:border-box;background:#fff;border:1px solid #E1E5D9;border-radius:24px;padding:32px}i{display:block;width:14px;height:14px;border-radius:50%;background:#A4D93A}'
            . 'h1{margin:16px 0 8px;font-size:1.75rem;line-height:1.15;letter-spacing:-.02em;color:#12150F}p{margin:0}'
            . 'a{display:inline-block;margin-top:24px;padding:12px 20px;border-radius:12px;font-weight:600;text-decoration:none;color:#12150F}a.go{background:#12150F;color:#fff}'
            . '.dark{color-scheme:dark}.dark body{background:#121316;color:#a8abb0}.dark main{background:#17181b;border-color:#2b2c30}.dark h1,.dark a{color:#edeef0}.dark a.go{background:#edeef0;color:#12150F}</style>'
            . '<script>try{if(localStorage.getItem("mode")==="dark")document.documentElement.className="dark"}catch(e){}</script></head><body><main><i></i>'
            . '<h1>' . $h($title) . '</h1><p>' . $h($text) . '</p>'
            . ($wait ? '' : '<a class="go" href="' . $h($home) . '" onclick="if(history.length>1){history.back();return false}">Go back</a><a href="' . $h($home) . '">Home</a>')
            . '</main>' . $again . '</body></html>';
        exit;
    }

    /**
     * For <head> on every page while messages only look sent. For a demo visitor ($visitor) it also says why
     * when the server refuses, and labels the pages whose forms are not saved.
     */
    function demo_head_script(bool $visitor = true): string
    {
        $js = <<<'HTML'
<script>(function(){
var MINE=1,SENT="This is the demo: no email or SMS really leaves.",FORMS=/\/hr\/add-staff\.php$|\/academics\/(add_parent|admit_student|import-students|update-application-status|disable-student|delete-student)\.php$/;
var last=0;function toast(w){(window.rindaToast||window.alert)(w,w.indexOf("In your own school")===0?"ok":"bad")}
/* most forms show the server's answer themselves: then it is not said twice */
function say(w){if(!w||Date.now()-last<800)return;last=Date.now();setTimeout(function(){
var shown=false,own=w.indexOf("In your own school")===0;[].forEach.call(document.querySelectorAll(".popup,.alert,[role=alert]"),function(e){if(e.textContent.indexOf(w)<0||!e.getClientRects().length)return;shown=true;
if(own){e.classList.replace("alert-danger","alert-info");if(e.classList.replace("error","success")){var i=e.querySelector("i");if(i)i.className="fe fe-info"}}});if(!shown)toast(w)},150)}
if(MINE){var send=XMLHttpRequest.prototype.send;XMLHttpRequest.prototype.send=function(){this.addEventListener("load",function(){if(this.status===403)say(this.getResponseHeader("X-Rinda-Demo"))});return send.apply(this,arguments)};
var f=window.fetch;if(f)window.fetch=function(){return f.apply(this,arguments).then(function(r){if(r.status===403)say(r.headers.get("X-Rinda-Demo"));return r})}}
function note(t){var h=document.querySelector(".phead");if(!h){h=document.querySelector(".main-content .page-title");h=h&&(h.closest(".row.align-items-center")||h)}if(!h)return;
var d=document.createElement("div");d.className="alert alert-info";d.setAttribute("role","note");d.setAttribute("data-demo","");d.textContent=t;h.parentNode.insertBefore(d,h.nextSibling)}
/* an answer such as "emailed 133" gets a line that says what really happened */
function tag(e){if(e.nodeType!==1)return;var s=".alert,.rtoast,.popup",l=e.closest(s),a=[].slice.call(e.querySelectorAll(s));if(l)a.push(l);a.forEach(function(x){var t=x.textContent;
if(/\bdemo\b/i.test(t)||!/\b(emailed|texted|(message|reminder|receipt|reply|sample|request|notice|details)s?\b[^.]{0,60}\bsent)\b|\bsent (to|by)\b|\btold by (e-?mail|sms)\b|\b(e-?mails?|sms|whatsapp)\b[^.]{0,30}\bsent\b/i.test(t)||/\bnot (sent|emailed)\b|could not/i.test(t)&&!/emailed \d/.test(t))return;
var m=document.createElement("span");m.style.cssText="display:block;margin-top:4px;font-weight:600";m.textContent=SENT;(x.classList.contains("rtoast")&&x.querySelector("span")||x).appendChild(m)})}
document.addEventListener("DOMContentLoaded",function(){var p=location.pathname;
if(MINE&&/\/settings\/[^\/]*$|\/payroll-settings\.php$|\/assessments\/grading\.php$/.test(p))note("You are in the demo. Look around these settings; changes are not saved.");
else if(MINE&&FORMS.test(p))note(/import/.test(p)?"You are in the demo. See how it works and download the template; no file is taken here.":/able-student|delete/.test(p)?"You are in the demo. Look around; no student is changed.":"You are in the demo. Fill in the form as you would in your own school; nothing is saved.");
else if(/\/messages\/|\/(message-(class|parent)|parent-slips|debtors|add-notice|invoice-reminder)\.php$/.test(p))note(SENT+" A message only shows inside the portals.");
tag(document.body);new MutationObserver(function(l){l.forEach(function(r){[].forEach.call(r.addedNodes,function(n){tag(n.nodeType===3?n.parentNode||n:n)})})}).observe(document.body,{childList:true,subtree:true})})
})()</script>

HTML;
        return $visitor ? $js : str_replace('var MINE=1', 'var MINE=0', $js);
    }
}
