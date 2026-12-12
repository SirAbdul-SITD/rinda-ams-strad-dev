<?php
require_once __DIR__ . '/../../includes/school-logo.php';
/**
 * Renders a super-admin module sidebar.
 *
 * Each module owns its menu in its own sidebar.php (e.g. assessments/sidebar.php),
 * which builds a $menu array and calls render_module_sidebar($menu).
 * Pages in the module just do: <?php require __DIR__ . '/sidebar.php'; ?>
 *
 * Menu entries (in order):
 *   ['heading' => 'Results']                                   section heading
 *   ['label' => 'Students', 'href' => 'students.php',          link
 *    'icon' => 'users', 'match' => ['student.php', ...]]        'match' = other pages that belong to this item
 *   ['label' => 'Hostel', 'icon' => 'home', 'children' => [...]]  click-to-expand group
 *
 * The highlighted item is worked out from the current file name, so pages
 * don't need to set anything.
 */

if (!function_exists('render_module_sidebar')) {
    function render_module_sidebar(array $menu): void
    {
        $current = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $isActive = static function (array $item) use ($current): bool {
            if (($item['href'] ?? null) === $current) {
                return true;
            }
            return in_array($current, $item['match'] ?? [], true);
        };

        echo '<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>' . "\n";
        echo '  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">'
            . '<i class="fe fe-x"><span class="sr-only"></span></i></a>' . "\n";
        echo '  <nav class="vertnav navbar navbar-light">' . "\n";
        echo '    <div class="w-100 mb-4 d-flex">'
            . '<a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="index.php">'
            . '<span class="avatar avatar-sm mt-2"><img src="../assets/images/logo.jpg?v=' . school_logo_version() . '" alt="logo" class="avatar-img rounded-circle"></span>'
            . '</a></div>' . "\n";

        $listOpen = false;
        $openList = static function () use (&$listOpen) {
            if (!$listOpen) {
                echo '    <ul class="navbar-nav flex-fill w-100 mb-2">' . "\n";
                $listOpen = true;
            }
        };
        $closeList = static function () use (&$listOpen) {
            if ($listOpen) {
                echo "    </ul>\n";
                $listOpen = false;
            }
        };

        $groupNo = 0;
        foreach ($menu as $item) {
            if (isset($item['heading'])) {
                $closeList();
                echo '    <p class="text-muted nav-heading mt-4 mb-1"><span>' . $e($item['heading']) . "</span></p>\n";
                continue;
            }

            $openList();

            if (isset($item['children'])) {
                $groupNo++;
                $id = 'sbGroup' . $groupNo;
                $open = false;
                foreach ($item['children'] as $child) {
                    if ($isActive($child)) {
                        $open = true;
                        break;
                    }
                }
                echo '      <li class="nav-item dropdown' . ($open ? ' active' : '') . '">' . "\n";
                echo '        <a href="#' . $id . '" data-toggle="collapse" aria-expanded="' . ($open ? 'true' : 'false') . '"'
                    . ' class="dropdown-toggle nav-link' . ($open ? ' text-primary' : '') . '">'
                    . '<i class="fe fe-' . $e($item['icon'] ?? 'folder') . ' fe-16"></i>'
                    . '<span class="ml-3 item-text">' . $e($item['label']) . '</span></a>' . "\n";
                echo '        <ul class="collapse list-unstyled pl-4 w-100' . ($open ? ' show' : '') . '" id="' . $id . '">' . "\n";
                foreach ($item['children'] as $child) {
                    $a = $isActive($child);
                    echo '          <li class="nav-item' . ($a ? ' active' : '') . '">'
                        . '<a class="nav-link' . ($a ? ' text-primary' : '') . '" href="' . $e($child['href']) . '"'
                        . ($a ? ' aria-current="page"' : '') . '>'
                        . '<span class="item-text">' . $e($child['label']) . '</span></a></li>' . "\n";
                }
                echo "        </ul>\n      </li>\n";
                continue;
            }

            $a = $isActive($item);
            if (!empty($item['locked'])) {
                // Greyed out: visible, but only the main super admin account can open it.
                $tip = $e($item['locked_title'] ?? 'Only the main super admin account can open this.');
                echo '      <li class="nav-item" title="' . $tip . '">'
                    . '<span class="nav-link text-muted" style="opacity:.5;cursor:not-allowed" aria-disabled="true">'
                    . '<i class="fe fe-' . $e($item['icon'] ?? 'circle') . ' fe-16"></i>'
                    . '<span class="ml-3 item-text">' . $e($item['label']) . '</span>'
                    . '<i class="fe fe-lock fe-12 ml-2"></i></span></li>' . "\n";
                continue;
            }
            echo '      <li class="nav-item' . ($a ? ' active' : '') . '">'
                . '<a class="nav-link' . ($a ? ' text-primary' : '') . '" href="' . $e($item['href']) . '"'
                . ($a ? ' aria-current="page"' : '') . '>'
                . '<i class="fe fe-' . $e($item['icon'] ?? 'circle') . ' fe-16"></i>'
                . '<span class="ml-3 item-text">' . $e($item['label']) . '</span></a></li>' . "\n";
        }
        $closeList();

        echo "  </nav>\n</aside>\n";
    }
}
