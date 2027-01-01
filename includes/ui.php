<?php
/**
 * The platform's look, shared by every portal: what goes in <head>, the menu, the top
 * bar, the phone tab bar, and a few small building blocks for pages.
 *
 *   <head> ... <?php rinda_ui_head(); ?></head>      last thing in <head>
 *   <?php rinda_ui_top(); ?>                         the top bar
 *   <?php rinda_ui_menu(); ?>                        side menu, phone tab bar, bell pop-up
 *
 * The menu itself lives in one file per portal (super-admin/includes/nav.php,
 * admin/includes/nav.php, staffs/nav.php, parent/includes/nav.php).
 * Styles and scripts are in each portal's own ui/ folder, because a portal may be
 * served from its own web address. super-admin/ui/ is the original; after changing it
 * run "php includes/ui-sync.php" to copy it to the others.
 *
 * Settings > Look & colours saves two values in app_settings: ui_accent (one colour
 * for every portal; empty = each portal keeps its own) and ui_rail (brand|light|dark).
 */

require_once __DIR__ . '/ui-colors.php';
require_once __DIR__ . '/ask-ui.php';
require_once __DIR__ . '/demo.php';
require_once __DIR__ . '/person-picture.php'; // and school-logo.php

if (!function_exists('rinda_ui_head')) {

    function ui_e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** Which portal and page this is: ['portal' => 'staffs', 'path' => 'academics/index.php', 'prefix' => '../']. */
    function ui_here(): array
    {
        static $here = null;
        if ($here === null) {
            $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
            $file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
            $parts = strpos($file, $root . '/') === 0 ? explode('/', substr($file, strlen($root) + 1)) : [basename($file)];
            $portal = count($parts) > 1 ? (string) array_shift($parts) : '';
            $here = ['portal' => $portal, 'path' => implode('/', $parts), 'prefix' => str_repeat('../', max(0, count($parts) - 1))];
        }
        return $here;
    }

    /** The colour each portal starts with: the same family as its sign-in page. */
    function ui_portal_seed(string $portal): string
    {
        return ['super-admin' => '#2456d3', 'admin' => '#0b6e99', 'staffs' => '#0f766e', 'parent' => '#7a3fc4', 'student' => '#4f46e5',
                'application' => '#7a3fc4', 'signup' => '#2456d3'][$portal] ?? '#2456d3';
    }

    /** The school's choice in Settings > Look & colours: ['accent' => '' or '#rrggbb', 'rail' => brand|light|dark]. */
    function ui_look(): array
    {
        static $look = null;
        if ($look !== null) {
            return $look;
        }
        $look = ['accent' => '', 'rail' => 'light'];
        $pdo = $GLOBALS['pdo'] ?? null;
        if ($pdo instanceof PDO) {
            try {
                foreach ($pdo->query("SELECT name, value FROM app_settings WHERE name IN ('ui_accent', 'ui_rail')") as $r) {
                    if ($r['name'] === 'ui_accent' && ui_color_valid($r['value'])) {
                        $look['accent'] = strtolower($r['value']);
                    } elseif ($r['name'] === 'ui_rail' && in_array($r['value'], ['brand', 'light', 'dark'], true)) {
                        $look['rail'] = $r['value'];
                    }
                }
            } catch (Throwable $e) {
                // app_settings does not exist yet: the starting look is used
            }
        }
        return $look;
    }

    /** The colour values as CSS, for one portal and look. */
    function ui_look_css(string $seed): string
    {
        $c = ui_color_set($seed);
        $vars = static function (array $a): string {
            $s = '';
            foreach ($a as $k => $v) {
                $s .= "--$k:$v;";
            }
            return $s;
        };
        return ':root{' . $vars($c['light']) . "--rail-brand:{$c['rail']}}"
            . 'html[data-theme="dark"]{' . $vars($c['dark']) . "--rail-brand:{$c['rail-dark']}}";
    }

    /** Changes when the style or script files change, so browsers never keep an old copy. */
    function ui_version(): string
    {
        static $v = null;
        if ($v === null) {
            $dir = dirname(__DIR__) . '/' . (ui_here()['portal'] ?: 'super-admin') . '/ui/';
            $sum = '';
            foreach (['rinda.css', 'theme.js', 'rinda.js', 'ask.js', 'app.js'] as $f) {
                $sum .= (int) @filemtime($dir . $f) . '.' . (int) @filesize($dir . $f) . ',';
            }
            $v = substr(md5($sum), 0, 8);
        }
        return $v;
    }

    /**
     * Everything the look needs inside <head>. Print it last, so that it wins over the
     * theme's and the page's own styles.
     */
    function rinda_ui_head(): void
    {
        $here = ui_here();
        $p = ui_e($here['prefix'] . 'ui/');
        $v = ui_version();
        $look = ui_look();
        echo function_exists('page_return_script') ? page_return_script() : '';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' . "\n"
            . '<meta name="theme-color" content="#ffffff">' . "\n"
            . '<script>(function(d){d.setAttribute("data-rail","' . $look['rail'] . '");'
            . 'try{var s=localStorage;d.setAttribute("data-theme",s.getItem("mode")==="dark"?"dark":"light");'
            . 'if(s.getItem("rinda-menu")==="mini")d.setAttribute("data-menu","mini")}catch(e){d.setAttribute("data-theme","light")}})(document.documentElement)</script>' . "\n"
            . '<link rel="preload" href="' . $p . 'inter.woff2" as="font" type="font/woff2" crossorigin>' . "\n"
            . '<link rel="stylesheet" href="' . $p . 'rinda.css?v=' . $v . '">' . "\n"
            . '<style id="rinda-look">' . ui_look_css($look['accent'] ?: ui_portal_seed($here['portal'])) . '</style>' . "\n"
            . '<script src="' . $p . 'theme.js?v=' . $v . '"></script>' . "\n"
            . '<script defer src="' . $p . 'rinda.js?v=' . $v . '"></script>' . "\n"
            . ask_head_script($p, $v)
            . (school_logo_neutral() ? ui_neutral_logo_script() : '')
            . (demo_quiet() ? demo_head_script(demo_active()) : '')
            . ui_app_head($here['prefix'], (int) ($_SESSION['user_id'] ?? 0));
    }

    /** No logo of its own yet: the pages that name logo.jpg directly (tab icon, "please wait" windows) show the plain drawing too. */
    function ui_neutral_logo_script(): string
    {
        return '<script>(function(d,u){d.querySelectorAll(\'link[rel="icon"]\').forEach(function(l){l.href=u});d.addEventListener("DOMContentLoaded",function(){'
            . 'd.querySelectorAll(\'img[src*="logo.jpg"]\').forEach(function(i){i.src=u})})})(document,"' . neutral_picture('logo.svg') . '")</script>' . "\n";
    }

    /** What makes a portal installable as an app (see includes/app-files.php and ui/app.js). $user 0 = the sign-in page. */
    function ui_app_head(string $prefix, int $user = 0): string
    {
        $portal = ui_here()['portal'];
        if (!in_array($portal, ['super-admin', 'admin', 'staffs', 'parent', 'student'], true)) {
            return '';
        }
        require_once __DIR__ . '/paper-script.php';
        $p = ui_e($prefix);
        $more = '';
        if ($user > 0) {
            require_once __DIR__ . '/push.php';
            $ok = ($GLOBALS['pdo'] ?? null) instanceof PDO && push_ready($GLOBALS['pdo']);
            if ($ok) {
                push_check_owner($GLOBALS['pdo'], $portal, $user);
            }
            $more = ' data-token="' . ui_e($_SESSION['csrf_token'] ?? '') . '" data-sign="' . substr(hash('sha256', ($_SESSION['csrf_token'] ?? '') . ($_SESSION['pw_sig'] ?? '')), 0, 12) . '" data-push="' . ($ok ? 1 : 0) . '" data-home="' . (int) (ui_nav()['home'] === ui_here()['path']) . '"';
        }
        return '<link rel="manifest" href="' . $p . 'app.php?f=manifest">' . "\n"
            . '<link rel="apple-touch-icon" href="' . $p . 'app.php?f=icon&amp;s=180">' . "\n"
            . '<meta name="mobile-web-app-capable" content="yes">' . "\n"
            . '<meta name="rinda-app" content="' . ($user > 0 ? ui_e("$portal-$user") : '') . '" data-root="' . ($p ?: './') . '"' . $more . '>' . "\n"
            . '<script defer src="' . $p . 'ui/app.js?v=' . ui_version() . '"></script>' . "\n" . paper_script();
    }

    /** The portal's menu (see the nav.php files). */
    function ui_nav(): array
    {
        static $nav = null;
        if ($nav === null) {
            $files = ['super-admin' => 'super-admin/includes/nav.php', 'admin' => 'admin/includes/nav.php',
                      'staffs' => 'staffs/nav.php', 'parent' => 'parent/includes/nav.php', 'student' => 'student/includes/nav.php'];
            $f = $files[ui_here()['portal']] ?? '';
            $nav = $f !== '' ? require dirname(__DIR__) . '/' . $f : [];
            if ($nav && demo_active()) { // demo visitors do not see the pages kept for the main account
                foreach ($nav['modules'] as &$mod) {
                    $menu = array_values(array_filter($mod['menu'], static fn($i) => empty($i['locked']) && empty($i['no_demo'])));
                    // and no heading left with nothing under it
                    $mod['menu'] = array_values(array_filter($menu, static fn($i, $k) => !isset($i['heading']) || (isset($menu[$k + 1]) && !isset($menu[$k + 1]['heading'])), ARRAY_FILTER_USE_BOTH));
                }
                unset($mod);
            }
            if ($nav && ui_here()['portal'] === 'super-admin' && function_exists('bursar_active') && bursar_active()) {
                $nav = bursar_nav($nav); // a bursar sees the money pages only
            }
            $nav += ['home' => 'index.php', 'tabs' => [], 'modules' => [], 'user' => [], 'logout' => 'logout.php'];
        }
        return $nav;
    }

    /** Does this menu item stand for the page being shown? 2 = it is the page, 1 = the page belongs to it. */
    function ui_is_active(array $item): int
    {
        $path = ui_here()['path'];
        if (($item['href'] ?? '') === $path) {
            return 2;
        }
        foreach ($item['match'] ?? [] as $m) {
            if ($m === $path || (substr($m, -1) === '/' && strpos($path, $m) === 0)) {
                return 1;
            }
        }
        return 0;
    }

    /** ['module' => key, 'item' => menu entry or null, 'exact' => bool] for the page being shown. */
    function ui_active(): array
    {
        static $a = null;
        if ($a !== null) {
            return $a;
        }
        $best = 0;
        $a = ['module' => '', 'item' => null, 'exact' => false];
        foreach (ui_nav()['modules'] as $key => $m) {
            foreach ($m['menu'] as $item) {
                foreach ($item['children'] ?? [$item] as $one) {
                    $n = isset($one['href']) ? ui_is_active($one) : 0;
                    if ($n > $best) {
                        $best = $n;
                        $a = ['module' => (string) $key, 'item' => $one, 'exact' => $n === 2];
                    }
                }
            }
        }
        if ($a['module'] === '') {
            $dir = explode('/', ui_here()['path'])[0];
            $a['module'] = isset(ui_nav()['modules'][$dir]) ? $dir : (string) (array_key_first(ui_nav()['modules']) ?? '');
        }
        return $a;
    }

    /** Unread counts shown next to menu items: ['messages' => 3]. */
    function ui_counts(): array
    {
        static $c = null;
        if ($c !== null) {
            return $c;
        }
        $c = [];
        $pdo = $GLOBALS['pdo'] ?? null;
        $uid = (int) ($GLOBALS['user_id'] ?? 0);
        $portal = ui_here()['portal'];
        if ($pdo instanceof PDO && $uid > 0) {
            try {
                if ($portal === 'staffs' || $portal === 'admin') {
                    $st = $pdo->prepare('SELECT COUNT(*) FROM staff_messages WHERE staff_id = ? AND is_read = 0');
                    $st->execute([$uid]);
                    $c['messages'] = (int) $st->fetchColumn();
                } elseif ($portal === 'parent') {
                    require_once __DIR__ . '/messages.php';
                    $c['messages'] = (int) msg_parent_unread($pdo, $uid);
                } elseif ($portal === 'student') {
                    require_once __DIR__ . '/student-bell.php';
                    $c = student_counts($pdo, $uid);
                } elseif ($portal === 'super-admin') { // slips of parents who say "I have paid"
                    try {
                        $c['slips'] = (int) $pdo->query("SELECT COUNT(*) FROM fee_payment_slips WHERE status = 'waiting'")->fetchColumn();
                    } catch (PDOException $e) {
                        // no parent has sent one yet, so the table is not there
                    }
                }
                if ($portal === 'staffs') { // messages from students, when the school uses the student portal
                    $c['all_messages'] = $c['messages'];
                    require_once __DIR__ . '/student-portal.php';
                    if (sp_feature($pdo, 'messages')) {
                        $st = $pdo->prepare('SELECT COUNT(DISTINCT student_id) FROM student_messages WHERE staff_id = ? AND from_student = 1 AND read_at IS NULL');
                        $st->execute([$uid]);
                        $c['student_messages'] = (int) $st->fetchColumn();
                        $c['all_messages'] += $c['student_messages'];
                    }
                }
            } catch (Throwable $e) {
                error_log('ui_counts: ' . $e->getMessage());
            }
        }
        return $c;
    }

    function ui_count_html(?string $key): string
    {
        $n = $key ? (ui_counts()[$key] ?? 0) : 0;
        return $n > 0 ? '<span class="nav-count">' . ($n > 99 ? '99+' : $n) . '</span>' : '';
    }

    /** "Aisha Bello" to "AB". */
    function ui_initials(string $name): string
    {
        $w = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $i = mb_strtoupper(mb_substr($w[0] ?? '', 0, 1) . (count($w) > 1 ? mb_substr((string) end($w), 0, 1) : ''));
        return $i !== '' ? $i : '?';
    }

    /** A round photo, or the person's initials when there is no photo (or it cannot be loaded). */
    function ui_avatar(string $name, string $photoUrl = '', string $size = ''): string
    {
        $tone = (int) (abs(crc32(mb_strtolower(trim($name)))) % 6) + 1;
        return '<span class="ava' . ($size !== '' ? ' ava-' . ui_e($size) : '') . ' ava-t' . $tone . '" aria-hidden="true"><span>' . ui_e(ui_initials($name)) . '</span>'
            . ($photoUrl !== '' ? '<img src="' . ui_e($photoUrl) . '" alt="" loading="lazy" decoding="async" onerror="this.remove()">' : '') . '</span>';
    }

    /** The signed-in person's photo address, or '' (initials are shown then). */
    function ui_my_photo(): string
    {
        $portal = ui_here()['portal'];
        $p = ui_here()['prefix'];
        $pdo = $GLOBALS['pdo'] ?? null;
        $uid = (int) ($GLOBALS['user_id'] ?? 0);
        if (($portal === 'staffs' || $portal === 'admin') && $pdo instanceof PDO && $uid > 0) {
            try {
                $st = $pdo->prepare('SELECT profile_image FROM staffs WHERE id = ?');
                $st->execute([$uid]);
                $f = person_photo((string) $st->fetchColumn(), 'staff');
                return $f !== '' ? $p . '../uploads/staff-profiles/' . rawurlencode($f) : '';
            } catch (Throwable $e) {
                return '';
            }
        }
        if ($portal === 'parent' && !empty($GLOBALS['photo'])) {
            return rtrim((string) ($GLOBALS['SCH']['site_url'] ?? ''), '/') . '/uploads/parent-profiles/' . rawurlencode(basename((string) $GLOBALS['photo']));
        }
        if ($portal === 'student' && !empty($GLOBALS['student'])) {
            return sp_photo($GLOBALS['student'], $p . '../');
        }
        return '';
    }

    function ui_school_name(): string
    {
        return trim((string) ($GLOBALS['SCH']['name'] ?? '')) ?: (trim((string) ($GLOBALS['school_name'] ?? '')) ?: 'Rinda AMS');
    }

    function ui_logo_url(): string
    {
        return school_logo_src(ui_here()['prefix'] . (['student' => 'app.php?f=logo&v=', 'parent' => 'app.php?f=logo&s=96&v='][ui_here()['portal']] ?? 'assets/images/logo.jpg?v=') . rawurlencode((string) school_logo_version()));
    }

    /** The small red dot on the bell, worked out by each portal. */
    function ui_bell_dot(): string
    {
        $pdo = $GLOBALS['pdo'] ?? null;
        switch (ui_here()['portal']) {
            case 'super-admin':
                require_once dirname(__DIR__) . '/super-admin/includes/attention.php';
                return attention_dot_html($pdo);
            case 'parent':
                require_once __DIR__ . '/parent-notify.php';
                return parent_notif_dot_html($pdo, (int) ($GLOBALS['user_id'] ?? 0));
            case 'student':
                require_once __DIR__ . '/student-bell.php';
                return student_bell_dot($pdo, (int) ($GLOBALS['user_id'] ?? 0));
            case 'staffs':
            case 'admin':
                require_once __DIR__ . '/notices.php';
                $n = (ui_counts()['messages'] ?? 0) + ($pdo instanceof PDO ? count(notice_unread($pdo, ui_here()['portal'], (int) ($GLOBALS['user_id'] ?? 0))) : 0);
                return $n > 0 ? '<span class="dot bg-danger notification-badge" title="' . $n . ' unread"></span>' : '';
        }
        return '';
    }

    /** The panel the bell opens. */
    function ui_bell_panel(): void
    {
        $pdo = $GLOBALS['pdo'] ?? null;
        switch (ui_here()['portal']) {
            case 'super-admin':
                echo attention_modal_html($pdo);
                break;
            case 'parent':
                echo parent_notif_modal_html($pdo, (int) ($GLOBALS['user_id'] ?? 0));
                break;
            case 'student':
                require_once __DIR__ . '/student-bell.php';
                echo student_bell_panel($pdo, (int) ($GLOBALS['user_id'] ?? 0));
                break;
            case 'staffs':
            case 'admin':
                require_once __DIR__ . '/staff-bell.php';
                $p = ui_here()['prefix'] . (ui_here()['portal'] === 'admin' ? 'profile/' : 'academics/');
                echo staff_bell_html($pdo, (int) ($GLOBALS['user_id'] ?? 0), $p . 'messages.php?id=', $p . 'messages.php', $p . 'mark-messages-read.php');
                break;
        }
    }

    /**
     * The top bar. The page's name comes from the menu; give one to override it:
     *   rinda_ui_top(['title' => 'Aisha Bello', 'back' => 'academics/students.php'])
     */
    function rinda_ui_top(array $o = []): void
    {
        $p = ui_here()['prefix'];
        $nav = ui_nav();
        $a = ui_active();
        $mod = $nav['modules'][$a['module']] ?? ['label' => ''];
        $title = (string) ($o['title'] ?? ($a['item']['label'] ?? ''));
        $module = (string) $mod['label'];
        if ($title === '' || $title === 'Dashboard') {
            $title = $title === '' ? $module : $title;
        }
        $back = $o['back'] ?? (!$a['exact'] && $a['item'] ? $a['item']['href'] : '');
        $name = trim((string) ($GLOBALS['full_name'] ?? '')) ?: 'My account';
        $role = trim((string) ($GLOBALS['account_type'] ?? ''));
        ?>
<header class="rtop" role="banner">
  <a class="rtop-skip" href="#rinda-main">Skip to the page</a>
  <button type="button" class="rtop-btn rtop-toggle" data-menu-toggle aria-label="Show or hide the menu" aria-controls="leftSidebar"><i class="fe fe-sidebar" aria-hidden="true"></i></button>
<?php if ($back !== ''): ?>
  <a class="rtop-btn rtop-back" href="<?= ui_e($p . $back) ?>" aria-label="Back"><i class="fe fe-chevron-left" aria-hidden="true"></i></a>
<?php else: ?>
  <a class="rtop-logo" href="<?= ui_e($p . $nav['home']) ?>" aria-label="<?= ui_e(ui_school_name()) ?>, home"><img src="<?= ui_e(ui_logo_url()) ?>" alt=""></a>
<?php endif; ?>
  <div class="rtop-title">
<?php if ($module !== '' && $module !== $title): ?>
    <span class="rtop-mod"><?= ui_e($module) ?></span><i class="fe fe-chevron-right rtop-sep" aria-hidden="true"></i>
<?php endif; ?>
    <span class="rtop-page"><?= ui_e($title !== '' ? $title : ui_school_name()) ?></span>
  </div>
  <button type="button" class="rtop-search" data-palette aria-label="Search or jump to a page"<?= ui_here()['portal'] === 'student' ? ' data-hint="Homework, tests, books, pages…" data-none="Try a word of the title, a subject or the name of a page."' : '' ?>><i class="fe fe-search" aria-hidden="true"></i><span>Search or jump to…</span><kbd>Ctrl K</kbd></button>
  <a class="rtop-btn rtop-panel" href="#" role="button" data-toggle="modal" data-target=".modal-shortcut" aria-label="Control Panel" title="Control Panel"><i class="fe fe-grid" aria-hidden="true"></i></a>
  <a class="rtop-btn rtop-mode" href="#" id="modeSwitcher" role="button" aria-label="Switch between light and dark"><i class="fe fe-moon" aria-hidden="true"></i><i class="fe fe-sun" aria-hidden="true"></i></a>
  <a class="rtop-btn nav-notif" href="#" role="button" data-toggle="modal" data-target=".modal-notif" aria-label="Notifications"><i class="fe fe-bell" aria-hidden="true"></i><?= ui_bell_dot() ?></a>
  <div class="dropdown rtop-user">
    <a class="rtop-me" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="<?= ui_e($name) ?>: account menu"><?= ui_avatar($name, ui_my_photo(), 'sm') ?></a>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
      <div class="rtop-who"><strong><?= ui_e($name) ?></strong><span><?= ui_e($role) ?></span></div>
<?php foreach ($nav['user'] as $l): ?>
      <a class="dropdown-item" href="<?= ui_e($p . $l['href']) ?>"><i class="fe fe-<?= ui_e($l['icon']) ?>" aria-hidden="true"></i><?= ui_e($l['label']) ?></a>
<?php endforeach; ?>
      <a class="dropdown-item rtop-mode-item" href="#" data-mode-toggle><i class="fe fe-moon" aria-hidden="true"></i><span class="when-light">Dark mode</span><span class="when-dark">Light mode</span></a>
      <a class="dropdown-item" href="#" data-app="install" hidden><i class="fe fe-download" aria-hidden="true"></i>Install the app</a>
      <a class="dropdown-item" href="#" data-app="push-on" hidden><i class="fe fe-bell" aria-hidden="true"></i>Turn on notifications</a>
      <a class="dropdown-item" href="#" data-app="push-off" hidden><i class="fe fe-bell-off" aria-hidden="true"></i>Turn off notifications</a>
      <div class="dropdown-divider"></div>
      <a class="dropdown-item" href="<?= ui_e($p . $nav['logout']) ?>"><i class="fe fe-log-out" aria-hidden="true"></i>Log out</a>
    </div>
  </div>
</header>
<?php
    }

    /** The Control Panel the grid button opens: one tile for each section, the current one highlighted. */
    function ui_control_panel(): string
    {
        $nav = ui_nav();
        if (empty($nav['panel'])) {
            return '';
        }
        $here = ui_here();
        $module = ui_active()['module'];
        $out = '<div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="controlPanelLabel" aria-hidden="true">'
            . '<div class="modal-dialog" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="controlPanelLabel">Control Panel</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="cpanel">' . "\n";
        foreach ($nav['panel'] as [$label, $icon, $href, $for]) {
            $on = is_array($for) ? in_array($here['path'], $for, true) : $for === $module;
            $badge = is_array($for) ? ($label === 'Messages' ? 'messages' : null) : ($nav['modules'][$for]['badge'] ?? null);
            $out .= '<a class="cpanel-item' . ($on ? ' active' : '') . '" href="' . ui_e($here['prefix'] . $href) . '"' . ($on ? ' aria-current="true"' : '') . '>'
                . '<span class="cpanel-ico"><i class="fe fe-' . ui_e($icon) . '" aria-hidden="true"></i>' . ui_count_html($badge) . '</span><span>' . ui_e($label) . "</span></a>\n";
        }
        return $out . "</div></div></div></div></div>\n";
    }

    /** One link of the side menu. */
    function ui_menu_link(array $item, string $p, bool $child = false): string
    {
        $on = ui_is_active($item);
        $icon = $child ? '' : '<i class="fe fe-' . ui_e($item['icon'] ?? 'circle') . '" aria-hidden="true"></i>';
        if (!empty($item['locked'])) {
            // Greyed out: visible, but only the main super admin account can open it.
            return '<li><span class="rnav-link is-locked" aria-disabled="true" title="' . ui_e($item['locked_title'] ?? 'Only the main super admin account can open this.') . '">'
                . $icon . '<span>' . ui_e($item['label']) . '</span><i class="fe fe-lock" aria-hidden="true"></i></span></li>';
        }
        return '<li><a class="rnav-link' . ($on ? ' active' : '') . '" href="' . ui_e($p . $item['href']) . '"' . ($on === 2 ? ' aria-current="page"' : ($on ? ' aria-current="true"' : '')) . '>'
            . $icon . '<span>' . ui_e($item['label']) . '</span>' . ui_count_html($item['badge'] ?? null) . '</a></li>';
    }

    /** The side menu (the pages of the current section), the phone tab bar, the Control Panel and the bell pop-up. */
    function rinda_ui_menu(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        $p = ui_here()['prefix'];
        $nav = ui_nav();
        $a = ui_active();
        $mod = $nav['modules'][$a['module']] ?? ['label' => '', 'menu' => []];
        echo '<aside class="rnav" id="leftSidebar" aria-label="Menu">' . "\n"
            . '  <nav class="rpanel" aria-label="' . ui_e($mod['label'] !== '' ? $mod['label'] : 'Pages') . '">' . "\n"
            . '    <a class="rpanel-school" href="' . ui_e($p . $nav['home']) . '"><img src="' . ui_e(ui_logo_url()) . '" alt=""><span>' . ui_e(ui_school_name()) . '</span></a>' . "\n";
        // On a phone the top bar has no room for these two: they stand here
        echo '    <div class="rpanel-tools"><button type="button" data-palette data-from-menu><i class="fe fe-search" aria-hidden="true"></i>Search</button>'
            . (empty($nav['panel']) ? '' : '<button type="button" data-toggle="modal" data-target=".modal-shortcut" data-from-menu><i class="fe fe-grid" aria-hidden="true"></i>Sections</button>') . "</div>\n";
        if ($mod['label'] !== '') {
            echo '    <div class="rpanel-head"><span>' . ui_e($mod['label']) . '</span></div>' . "\n";
        }
        $open = false;
        $n = 0;
        foreach ($mod['menu'] as $item) {
            if (isset($item['heading'])) {
                echo $open ? "    </ul>\n" : '';
                $open = false;
                echo '    <p class="rpanel-group">' . ui_e($item['heading']) . "</p>\n";
                continue;
            }
            if (!$open) {
                echo '    <ul class="rnav-list">' . "\n";
                $open = true;
            }
            if (isset($item['children'])) {
                $id = 'rnavGroup' . (++$n);
                $on = (bool) array_filter($item['children'], 'ui_is_active');
                echo '      <li><a class="rnav-link rnav-more' . ($on ? '' : ' collapsed') . '" href="#' . $id . '" data-toggle="collapse" role="button" aria-expanded="' . ($on ? 'true' : 'false') . '" aria-controls="' . $id . '">'
                    . '<i class="fe fe-' . ui_e($item['icon'] ?? 'folder') . '" aria-hidden="true"></i><span>' . ui_e($item['label']) . '</span><i class="fe fe-chevron-down" aria-hidden="true"></i></a>'
                    . '<ul class="rnav-sub collapse' . ($on ? ' show' : '') . '" id="' . $id . '">';
                foreach ($item['children'] as $c) {
                    echo ui_menu_link($c, $p, true);
                }
                echo "</ul></li>\n";
                continue;
            }
            echo '      ' . ui_menu_link($item, $p) . "\n";
        }
        echo $open ? "    </ul>\n" : '';
        echo "  </nav>\n</aside>\n";

        if ($nav['tabs']) {
            echo '<nav class="tabbar" aria-label="Main pages">' . "\n";
            $any = false;
            foreach ($nav['tabs'] as $t) {
                $on = !$any && ui_is_active($t) > 0;
                $any = $any || $on;
                echo '  <a class="tabbar-item' . ($on ? ' active' : '') . '" href="' . ui_e($p . $t['href']) . '"' . ($on ? ' aria-current="page"' : '') . (preg_match('/message/', $t['href']) ? '' : ' data-early') . '>' // opening messages marks them read: never early
                    . '<span class="tabbar-ico"><i class="fe fe-' . ui_e($t['icon']) . '" aria-hidden="true"></i>' . ui_count_html($t['badge'] ?? null) . '</span><span>' . ui_e($t['label']) . "</span></a>\n";
            }
            echo '  <button type="button" class="tabbar-item' . ($any ? '' : ' active') . '" data-menu-toggle aria-controls="leftSidebar"><span class="tabbar-ico"><i class="fe fe-menu" aria-hidden="true"></i></span><span>Menu</span></button>' . "\n</nav>\n";
        }
        echo ui_control_panel();
        ui_bell_panel();
        if (ui_here()['portal'] === 'super-admin' && $a['module'] === 'messages') {
            ui_send_due_messages();
        }
        if (($GLOBALS['pdo'] ?? null) instanceof PDO) { // reminders, for schools without a cron job
            require_once __DIR__ . '/notice-reminders.php';
            notice_tick_after_page($GLOBALS['pdo']);
        }
    }

    /** Opening a Messages page also sends scheduled messages that are due, once the page has gone to the browser
     *  (a backup for the cron job in cron/send-scheduled-messages.php). */
    function ui_send_due_messages(): void
    {
        if (($GLOBALS['pdo'] ?? null) instanceof PDO) {
            require_once __DIR__ . '/message-send.php';
            $school = $GLOBALS['SCH'] ?? [];
            msg_schedule_tick($GLOBALS['pdo'], ['name' => ($school['name'] ?? '') ?: ($GLOBALS['school_name'] ?? '')] + $school);
        }
    }

    /* ---------- building blocks for pages ---------- */

    /** "Good morning" by the school's clock. */
    function ui_greeting(): string
    {
        $h = (int) date('G');
        return $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
    }

    /**
     * The welcome band at the top of a dashboard. $actions is ready-made HTML (buttons).
     *   ui_hero('Good morning, Aisha', 'Sunday 27 December, First Term 2026/2027', $buttons)
     */
    function ui_hero(string $title, string $sub = '', string $actions = ''): string
    {
        // "Friday, 1 January 2027 · First Term 2026/2027": a phone has room for the day only
        $parts = mb_strlen($sub) > 42 ? explode(' · ', $sub, 2) : [$sub];
        $subHtml = ui_e($parts[0]) . (isset($parts[1]) ? '<span class="hero-more"> · ' . ui_e($parts[1]) . '</span>' : '');
        return '<section class="hero"><div class="hero-text"><p class="hero-school">' . ui_e(ui_school_name()) . '</p>'
            . '<h1 class="hero-title">' . ui_e($title) . '</h1>' . ($sub !== '' ? '<p class="hero-sub">' . $subHtml . '</p>' : '') . '</div>'
            . ($actions !== '' ? '<div class="hero-actions">' . $actions . '</div>' : '')
            . ui_doodles() . '</section>';
    }

    /** The hand-drawn school doodles of the sign-in page, as a quiet background. */
    function ui_doodles(): string
    {
        return '<svg class="doodles" viewBox="0 0 420 140" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
            . '<g transform="translate(28 74) rotate(-24)"><path d="M0 0h54l13 8-13 8H0z"/><path d="M54 0v16M10 0v16M64 6.3l3 1.7-3 1.7"/></g>'
            . '<g transform="translate(140 34)"><ellipse rx="27" ry="10"/><ellipse rx="27" ry="10" transform="rotate(60)"/><ellipse rx="27" ry="10" transform="rotate(120)"/><circle r="3.2" fill="currentColor"/></g>'
            . '<g transform="translate(196 78)"><path d="M32 8C24 1 11 0 0 3v34c11-3 24-2 32 5 8-7 21-8 32-5V3C53 0 40 1 32 8z"/><path d="M32 8v34M8 12c6-1 11 0 16 2M8 21c6-1 11 0 16 2M56 12c-6-1-11 0-16 2M56 21c-6-1-11 0-16 2"/></g>'
            . '<g transform="translate(300 40)"><circle r="21"/><path d="M-21 0h42M0-21v42M0-21c-14 12-14 30 0 42M0-21c14 12 14 30 0 42"/></g>'
            . '<g transform="translate(352 86)"><path d="M12 30V6l22-5v24"/><circle cx="7" cy="30" r="5"/><circle cx="29" cy="25" r="5"/></g>'
            . '<path d="M84 22l3 7 7 3-7 3-3 7-3-7-7-3 7-3zM384 26l2.4 5.6 5.6 2.4-5.6 2.4L384 42l-2.4-5.6L376 34l5.6-2.4zM262 24l2 4.6 4.6 2-4.6 2-2 4.6-2-4.6-4.6-2 4.6-2z"/></svg>';
    }

    /**
     * The first screen of a dashboard on a phone: cards swiped sideways, then up to four round buttons.
     * Computers show the figures (.stats.has-phone-home) instead. Print it straight after those figures.
     *   $cards   [[label, value, one short line, words of the link, href], ...]
     *   $actions [[href, icon, label], ...]
     */
    function ui_phone_home(array $cards, array $actions): string
    {
        $out = '<section class="phone-home" aria-label="At a glance"><div class="deck">';
        foreach ($cards as [$label, $value, $line, $go, $href]) {
            $n = mb_strlen((string) $value);
            $out .= '<a class="deck-card' . ($n > 14 ? ' is-longest' : ($n > 9 ? ' is-long' : '')) . '" href="' . ui_e($href) . '">' . ui_doodles()
                . '<span class="deck-label">' . ui_e($label) . '</span><strong>' . ui_e($value) . '</strong><span class="deck-line">' . ui_e($line) . '</span>'
                . '<span class="deck-go">' . ui_e($go) . '<i class="fe fe-chevron-right" aria-hidden="true"></i></span></a>';
        }
        $out .= '</div>' . (count($cards) > 1 ? '<div class="deck-dots" aria-hidden="true"><i class="on"></i>' . str_repeat('<i></i>', count($cards) - 1) . '</div>' : '');
        if ($actions) {
            $out .= '<nav class="acts" aria-label="Shortcuts">';
            foreach (array_slice($actions, 0, 4) as [$href, $icon, $label]) {
                $out .= '<a href="' . ui_e($href) . '"><i class="fe fe-' . ui_e($icon) . '" aria-hidden="true"></i>' . ui_e($label) . '</a>';
            }
            $out .= '</nav>';
        }
        return $out . '</section>';
    }

    /** A friendly "nothing here yet" block. $action is ready-made HTML (one button). */
    function ui_empty(string $title, string $text = '', string $icon = 'inbox', string $action = ''): string
    {
        return '<div class="empty"><span class="empty-ico"><i class="fe fe-' . ui_e($icon) . '" aria-hidden="true"></i></span><h3>' . ui_e($title) . '</h3>'
            . ($text !== '' ? '<p>' . ui_e($text) . '</p>' : '') . $action . '</div>';
    }
}
