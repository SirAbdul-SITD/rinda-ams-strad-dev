<?php
/**
 * The student portal's pages on the school's side (owner, admin and staff). One small file for each portal calls
 *
 *   sp_school_page('staff', 'clubs');        after that portal's settings.php
 *
 * and the page itself lives once in includes/<file>.php as <x>_ui_post($pdo, $viewer) and <x>_ui_html($pdo, $viewer).
 * Online classes ('online') use the same frame but do not need the student portal.
 * $viewer: kind 'staff' | 'admin' | 'super-admin', id, name, self (this page's file name), office (true for owner and admin).
 * The form token is checked here for every POST, before the page's own code runs.
 */
declare(strict_types=1);

require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/classroom.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/activity-log.php';

if (!function_exists('sp_school_page')) {
    /** page => [title, file, function prefix, feature it needs ('' = only the portal itself, 'oc' = online classes, 'cr' = class pages, 'any' = always there)] */
    define('SP_SCHOOL_PAGES', [
        'pins' => ['Student PINs', 'student-pins-ui.php', 'pins', ''],
        'tests' => ['Online tests', 'cbt-ui.php', 'cbt', 'tests'],
        'entrance' => ['Common Entrance practice', 'entrance-ui.php', 'ce', ''],
        'practice' => ['Exam practice', 'practice-ui.php', 'pr', 'practice'],
        'messages' => ['Student messages', 'student-messages-ui.php', 'smsg', 'messages'],
        'clubs' => ['Clubs and groups', 'clubs-ui.php', 'clubs', 'any'],
        'elections' => ['Elections', 'elections-ui.php', 'elections', 'elections'],
        'library' => ['Library', 'library-ui.php', 'library', 'library'],
        'online' => ['Online classes', 'online-classes-ui.php', 'oc', 'oc'],
        'classroom' => ['Class pages', 'classroom-ui.php', 'cr', 'cr'],
        'parent-slips' => ['Sign-in slips for parents', 'parent-slips-ui.php', 'pslips', 'any'],
        'parent-requests' => ['Requests from parents', 'parent-requests-ui.php', 'preq', 'any'],
        'register' => ['Attendance register', 'attendance-register-ui.php', 'areg', 'any'],
        'notices' => ['Notifications', 'notices.php', 'notices', 'any'],
        'class-move' => ['Change class for many pupils', 'class-move-ui.php', 'cmove', 'any'],
    ]);

    /** Remembers a line for the next page and goes there. */
    function sp_back(string $to, string $text, string $kind = 'success'): void
    {
        $_SESSION['sp_flash'] = [$text, $kind];
        header('Location: ' . $to);
        exit;
    }

    function sp_flash_html(): string
    {
        $f = $_SESSION['sp_flash'] ?? null;
        unset($_SESSION['sp_flash']);
        return is_array($f) ? '<div class="alert alert-' . sp_h($f[1]) . '" role="status">' . sp_h($f[0]) . '</div>' : '';
    }

    function sp_token(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token'] ?? '') . '">';
    }

    /** A line in the school's activity log. */
    function sp_log(PDO $pdo, array $viewer, string $action, string $summary): void
    {
        activity_log($pdo, $viewer['kind'] === 'staff' ? 'staffs' : $viewer['kind'], $viewer['id'], $viewer['name'], $action, $viewer['page'], $summary);
    }

    function sp_school_page(string $kind, string $page): void
    {
        global $pdo, $user_id, $full_name, $school_name;
        [$title, $file, $fn, $feature] = SP_SCHOOL_PAGES[$page];
        if (!($feature === 'any' || ($feature === 'oc' ? oc_ready($pdo) : ($feature === 'cr' ? cr_ready($pdo) : ($feature === '' ? sp_ready($pdo) : sp_feature($pdo, $feature)))))) {
            header('Location: ../' . (ui_nav()['home'] ?? 'index.php'));
            exit;
        }
        $viewer = ['kind' => $kind, 'id' => (int) $user_id, 'name' => trim((string) ($full_name ?? '')), 'self' => basename((string) $_SERVER['SCRIPT_NAME']),
            'office' => $kind !== 'staff', 'page' => basename(dirname((string) $_SERVER['SCRIPT_NAME'])) . '/' . basename((string) $_SERVER['SCRIPT_NAME'])];
        require_once __DIR__ . '/' . $file;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once dirname(__DIR__) . '/' . ($kind === 'staff' ? 'staffs' : $kind) . '/csrf-check.php';
            if (($limit = csrf_post_too_large()) !== '') {
                sp_back($viewer['self'], "That upload is too large: this server accepts at most $limit at a time. Nothing was saved.", 'danger');
            }
            $sent = $_POST['csrf_token'] ?? '';
            if (!is_string($sent) || $sent === '' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $sent)) {
                sp_back($viewer['self'], 'Your session expired. Please try again. Nothing was saved.', 'danger');
            }
            ($fn . '_ui_post')($pdo, $viewer);
        }
        $html = ($fn . '_ui_html')($pdo, $viewer); // may print another document (a file, a print view) and exit
        $extra = $GLOBALS['spScripts'] ?? '';
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title><?= sp_h($title) ?> | <?= sp_h($school_name ?: 'Rinda') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php rinda_ui_head(); ?>
</head>
<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => $title]); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?= sp_flash_html() . $html ?>
      </div>
    </main>
  </div>
  <script src="../js/jquery.min.js"></script>
  <?php include dirname(__DIR__) . '/' . ($kind === 'staff' ? 'staffs' : $kind) . '/csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/apps.js"></script>
  <?= $extra ?>
</body>
</html>
        <?php
    }
}
