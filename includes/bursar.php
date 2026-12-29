<?php
/**
 * The bursar account: a person in the money office who signs in to the super-admin portal and sees only money pages.
 *
 * It is a super_admin row with type 'bursar', made in Settings > Permissions by the main account.
 * super-admin/settings.php calls bursar_guard() on every request. Everything is closed unless it is in
 * bursar_pages(), so a new page stays closed to the bursar until its address is added to that list.
 * The menu, the search, the home page and the bell show only what is in the list too.
 */
declare(strict_types=1);

if (!function_exists('bursar_pages')) {
    /**
     * Every page and script a bursar may open, written from the super-admin/ folder.
     * true = always; ['type' => ['invoices']] = only with one of these values in the address.
     */
    function bursar_pages(): array
    {
        static $pages = null;
        if ($pages !== null) {
            return $pages;
        }
        $pages = array_fill_keys([
            // Home, own account, help, search, phone notices
            'administration/index.php', 'profile/index.php', 'profile/settings.php', 'profile/notifications.php', 'profile/help.php', 'ui-search.php', 'push.php',
            'search-pupils.php', // finding one pupil on the pages of the services
            // Fees, invoices, payments, discounts, reminders, receipts
            'administration/fees.php', 'administration/add-fee.php', 'administration/update-fee.php', 'administration/remove_fee.php', 'administration/bulk-fees.php',
            'administration/create-invoices.php', 'administration/invoices.php', 'administration/invoice.php', 'administration/update-invoice-status.php',
            'administration/change_invoice_status.php', 'administration/fee-payment.php', 'administration/invoice-reminder.php', 'administration/receipt.php',
            'administration/owed.php', 'administration/student-card.php',
            'administration/family-payment.php', 'administration/family-receipt.php', 'administration/debtors.php', 'administration/payment-slips.php', 'administration/payment-slip-file.php',
            'administration/bill-students.php', 'administration/cancel-invoice.php',
            'administration/club-fees.php',
            // Expenses and other income
            'administration/expenses.php', 'administration/add-expense.php', 'administration/delete-expense.php',
            'administration/other-income.php', 'administration/other-income-save.php', 'administration/money-categories.php', 'administration/money-export.php',
            // School services: plans, prices, members and their payments
            'administration/breakfast.php', 'administration/add-breakfast.php', 'administration/update-breakfast.php', 'administration/breakfast-membership.php',
            'administration/lunch.php', 'administration/add-lunch.php', 'administration/update-lunch.php', 'administration/lunch-membership.php',
            'administration/iep.php', 'administration/add-iep.php', 'administration/update-iep.php', 'administration/iep-membership.php',
            'administration/shadow.php', 'administration/add-shadow.php', 'administration/update-shadow.php', 'administration/shadow-membership.php',
            'administration/shuttle.php', 'administration/route.php', 'administration/add-route.php', 'administration/update-route.php', 'administration/shuttle-membership.php',
            'administration/service-payment.php', 'administration/service-receipt.php',
            'administration/remove-plan.php',
            'administration/islamiyyah-fees.php', 'administration/islamiyyah.php', 'administration/islamiyyah-membership.php',
            // Shop: orders and how they were paid (products, stock and handing over stay with the shop)
            'shop/orders.php', 'shop/search-orders.php', 'shop/get_order_items.php', 'shop/update_payment.php', 'shop/send-receipt.php',
        ], true);
        $pages['export.php'] = ['type' => ['invoices', 'debtors']];
        return $pages;
    }

    /** Is this super_admin.type value a bursar? */
    function bursar_type(?string $type): bool
    {
        return strtolower(trim((string) $type)) === 'bursar';
    }

    /** Is the person using the super-admin portal right now a bursar? (set by bursar_guard) */
    function bursar_active(): bool
    {
        return !empty($GLOBALS['is_bursar']);
    }

    /** May a bursar open this page? $href is written from super-admin/, also with "../" in front and with ?query. */
    function bursar_may(string $href): bool
    {
        $path = (string) preg_replace('#^(\.\./|\./)+#', '', (string) strtok($href, '?#'));
        if ($path === '' || substr($path, -1) === '/') {
            $path .= 'index.php';
        }
        $rule = bursar_pages()[$path] ?? false;
        if (!is_array($rule)) {
            return $rule === true;
        }
        parse_str((string) parse_url('/' . ltrim($href, './'), PHP_URL_QUERY), $query);
        return bursar_rule_ok($rule, $query);
    }

    function bursar_rule_ok(array $rule, array $query): bool
    {
        foreach ($rule as $name => $values) {
            if (!is_string($query[$name] ?? null) || !in_array($query[$name], $values, true)) {
                return false;
            }
        }
        return true;
    }

    /** In the list, and the page is there (some pages of the list belong to newer versions). */
    function bursar_has(string $href): bool
    {
        return bursar_may($href) && is_file(dirname(__DIR__) . '/super-admin/' . strtok($href, '?#'));
    }

    /** The page being opened, from the super-admin/ folder, or '' when that cannot be told (then it stays closed). */
    function bursar_here(): string
    {
        $file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__) . '/super-admin')) . '/';
        return $file !== '' && strncmp($file, $root, strlen($root)) === 0 ? substr($file, strlen($root)) : '';
    }

    /** Runs on every request to the super-admin portal, right after the sign-in check. Stops a bursar at pages that are not theirs. */
    function bursar_guard(PDO $pdo, int $accountId): void
    {
        $GLOBALS['is_bursar'] = false;
        try {
            // Read fresh each time, not from the sign-in
            $st = $pdo->prepare('SELECT type FROM super_admin WHERE id = ?');
            $st->execute([$accountId]);
            $type = (string) $st->fetchColumn();
        } catch (PDOException $e) {
            error_log('bursar_guard: ' . $e->getMessage());
            $type = (string) ($_SESSION['account_type'] ?? '');
        }
        if (!bursar_type($type)) {
            return;
        }
        $GLOBALS['is_bursar'] = true;
        $here = bursar_here();
        $rule = bursar_pages()[$here] ?? false;
        if ($rule === true || (is_array($rule) && bursar_rule_ok($rule, $_GET))) {
            return;
        }
        $card = bursar_card($here);
        require_once __DIR__ . '/session-check.php';
        if ($card !== '' && !account_request_is_ajax()) {
            header('Location: ' . str_repeat('../', substr_count($here, '/')) . $card, true, 303);
            exit;
        }
        bursar_refuse($here);
    }

    /** Links to a student's or parent's own page open the small card with the fees instead. '' for every other page. */
    function bursar_card(string $page): string
    {
        $one = static function (string $key): string {
            $v = $_POST[$key] ?? $_GET[$key] ?? '';
            return is_string($v) ? trim($v) : '';
        };
        if ($page === 'academics/student.php' && $one('admission_no') !== '') {
            return 'administration/student-card.php?admission_no=' . rawurlencode($one('admission_no'));
        }
        if ($page === 'academics/parent.php' && (int) $one('parent_id') > 0) {
            return 'administration/student-card.php?parent_id=' . (int) $one('parent_id');
        }
        return '';
    }

    /** "Not part of this account": JSON for a page's script, else a page with a way back. */
    function bursar_refuse(string $here): void
    {
        $why = 'This is not part of a bursar account. A bursar sees the money pages only.';
        http_response_code(403);
        header('Cache-Control: no-store');
        if (account_request_is_ajax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'ok' => false, 'status' => 'error', 'message' => $why, 'error' => $why]);
            exit;
        }
        $p = str_repeat('../', substr_count($here, '/'));
        require_once __DIR__ . '/ui.php';
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Not part of this account</title>'
            . '<link rel="stylesheet" href="' . $p . 'css/feather.css"><link rel="stylesheet" href="' . $p . 'css/app-light.css">';
        rinda_ui_head();
        echo '</head><body><main class="empty" style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;max-width:30rem;margin:0 auto;padding:1.5rem">'
            . '<span class="empty-ico"><i class="fe fe-lock" aria-hidden="true"></i></span><h1 class="h3">This page is not part of your account</h1>'
            . '<p>You are signed in as a bursar. You see fees, invoices, payments, school services, shop payments and expenses. If you need something else, ask the person who looks after the main school account.</p>'
            . '<div class="btn-row justify-content-center"><a class="btn btn-primary" href="' . $p . 'administration/index.php">Home</a>'
            . '<a class="btn btn-secondary" href="' . $p . 'administration/index.php" onclick="if(history.length>1){history.back();return false}">Go back</a></div></main></body></html>';
        exit;
    }

    /** The super-admin menu with only the bursar's pages in it (used by ui_nav). */
    function bursar_nav(array $nav): array
    {
        $ok = static fn(array $i): bool => !empty($i['href']) && empty($i['locked']) && bursar_may((string) $i['href']);
        foreach ($nav['modules'] as $key => $mod) {
            $menu = [];
            foreach ($mod['menu'] as $i) {
                if (isset($i['children'])) {
                    $i['children'] = array_values(array_filter($i['children'], $ok));
                    if ($i['children']) {
                        $menu[] = $i;
                    }
                } elseif (isset($i['heading']) || $ok($i)) {
                    $menu[] = $i;
                }
                if (($i['href'] ?? '') === 'administration/invoices.php') {
                    $menu[] = ['label' => 'Find a Student', 'href' => 'administration/student-card.php', 'icon' => 'search'];
                }
            }
            if ($key === 'profile') {
                $menu[] = ['label' => 'Help', 'href' => 'profile/help.php', 'icon' => 'help-circle'];
            }
            // No heading with nothing under it, and no section without pages
            $menu = array_values(array_filter($menu, static fn($i, $k) => !isset($i['heading']) || (isset($menu[$k + 1]) && !isset($menu[$k + 1]['heading'])), ARRAY_FILTER_USE_BOTH));
            if ($menu) {
                $nav['modules'][$key]['menu'] = $menu;
            } else {
                unset($nav['modules'][$key]);
            }
        }
        // The Control Panel opens each section at its first page the bursar has
        $nav['panel'] = [];
        foreach (['administration' => 'cpu', 'shop' => 'shopping-bag', 'profile' => 'user'] as $key => $icon) {
            if (isset($nav['modules'][$key])) {
                foreach ($nav['modules'][$key]['menu'] as $first) {
                    if (!isset($first['heading'])) {
                        break;
                    }
                }
                $nav['panel'][] = [$nav['modules'][$key]['label'], $icon, $first['href'] ?? $first['children'][0]['href'], $key];
            }
        }
        $tabs = [
            ['label' => 'Home', 'icon' => 'home', 'href' => 'administration/index.php'],
            ['label' => 'Invoices', 'icon' => 'file-text', 'href' => 'administration/invoices.php',
             'match' => ['administration/invoice.php', 'administration/owed.php', 'administration/create-invoices.php', 'administration/update-invoice-status.php']],
            ['label' => 'Payment', 'icon' => 'plus-circle', 'href' => 'administration/family-payment.php', 'match' => ['administration/family-receipt.php']],
            ['label' => 'Debtors', 'icon' => 'alert-circle', 'href' => 'administration/debtors.php'],
            ['label' => 'Students', 'icon' => 'users', 'href' => 'administration/student-card.php'],
            ['label' => 'Expenses', 'icon' => 'credit-card', 'href' => 'administration/expenses.php'],
        ];
        $nav['tabs'] = array_slice(array_values(array_filter($tabs, static fn($t) => bursar_has($t['href']))), 0, 4);
        $nav['user'] = array_values(array_filter($nav['user'], $ok));
        $nav['user'][] = ['label' => 'Help', 'href' => 'profile/help.php', 'icon' => 'help-circle'];
        return $nav;
    }

    /** Quick actions on the bursar's home page, as dash_quick() wants them. */
    function bursar_quick(): array
    {
        $all = [
            ['family-payment.php', 'plus-circle', 'Take a payment'],
            ['student-card.php', 'search', 'Find a student'],
            ['invoices.php', 'file-text', 'Invoices'],
            ['payment-slips.php', 'image', 'Payment slips'],
            ['debtors.php', 'alert-circle', 'Debtors'],
            ['create-invoices.php', 'plus-square', 'Create invoices'],
            ['fees.php', 'layers', 'Fees'],
            ['expenses.php', 'credit-card', 'Expenses'],
            ['other-income.php', 'trending-up', 'Other income'],
        ];
        $out = array_values(array_filter($all, static fn($a) => bursar_has('administration/' . $a[0])));
        $out[] = ['../shop/orders.php', 'shopping-bag', 'Shop orders'];
        return $out;
    }

    /** "Needs attention" for a bursar: what they can open, and shop orders that are not paid. Others get the list as it is. */
    function bursar_attention(PDO $pdo, array $items): array
    {
        if (!bursar_active()) {
            return $items;
        }
        $items = array_values(array_filter($items, static fn($i) => bursar_may((string) $i['href']) && $i['href'] !== 'shop/orders.php'));
        try {
            require_once __DIR__ . '/shop-orders.php';
            $st = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE TRIM(payment) = ? AND LOWER(COALESCE(status, '')) <> 'cancelled'");
            $st->execute([SHOP_NOT_PAID]);
            if (($n = (int) $st->fetchColumn()) > 0) {
                $items[] = ['level' => 'warning', 'icon' => 'shopping-bag', 'count' => $n, 'href' => 'shop/orders.php', 'text' => "$n shop order" . ($n === 1 ? ' is' : 's are') . ' not paid yet'];
            }
        } catch (Throwable $e) {
            // no shop here
        }
        return $items;
    }

    /**
     * Who of these super-admin accounts gets a notice: a bursar only when it opens one of the bursar's pages, so news
     * about orders and services reaches them, and news about staff, results or applications does not.
     */
    function bursar_notice_ids(PDO $pdo, array $ids, $url): array
    {
        static $bursars = null;
        if ($bursars === null) {
            try {
                $bursars = array_map('intval', $pdo->query("SELECT id FROM super_admin WHERE LOWER(TRIM(type)) = 'bursar'")->fetchAll(PDO::FETCH_COLUMN));
            } catch (Throwable $e) {
                $bursars = [];
            }
        }
        if (is_string($url) && $url !== '' && $url[0] === '{') {
            $url = json_decode($url, true);
        }
        $url = is_array($url) ? (string) ($url['super-admin'] ?? '') : (string) $url;
        return $bursars && !($url !== '' && $url !== './' && bursar_may($url)) ? array_values(array_diff(array_map('intval', $ids), $bursars)) : $ids;
    }

    /**
     * May this person make and change bursar accounts? The main account does that. A school where no account
     * is marked as the main one yet (a new school starts like that) lets its other super admins do it.
     */
    function bursar_may_manage(PDO $pdo, bool $isOwner): bool
    {
        return !bursar_active() && !demo_active()
            && ($isOwner || (int) $pdo->query("SELECT COUNT(*) FROM super_admin WHERE status = 1 AND LOWER(TRIM(type)) = 'super_admin'")->fetchColumn() === 0);
    }

    // ------------------------------------------------------------ salaries under School Expenses

    /**
     * A category is the school's own choice and may be missing, so a salary line is known by its words, in the description or the note. This is the
     * condition for the expenses table. $t: its short name in the query with a dot, or ''.
     */
    function bursar_salary_sql(string $t = ''): string
    {
        $text = "LOWER(CONCAT(COALESCE({$t}description, ''), ' ', COALESCE({$t}note, '')))";
        foreach (['sewage', 'suspension'] as $not) { // they contain "wage" and "pension"
            $text = "REPLACE($text, '$not', '')";
        }
        $words = ['salar', 'wage', 'payroll', 'payslip', 'pay slip', 'pay-slip', 'stipend', 'pension', 'remuneration', 'staff pay', 'staff allowance'];
        return '(' . implode(' OR ', array_map(static fn($w) => "$text LIKE '%$w%'", $words)) . ')';
    }

    /** The same rule for words that are not saved yet. The database decides, so there is one rule only. */
    function bursar_salary_line(PDO $pdo, string $description, string $note): bool
    {
        $st = $pdo->prepare('SELECT ' . bursar_salary_sql('x.') . ' FROM (SELECT ? AS description, ? AS note) x');
        $st->execute([$description, $note]);
        return (bool) $st->fetchColumn();
    }

    /** May bursars see salary lines under School Expenses? Settings > Permissions; yes until the owner says no. */
    function bursar_sees_salaries(PDO $pdo): bool
    {
        try {
            return $pdo->query("SELECT value FROM app_settings WHERE name = 'bursar_sees_salaries'")->fetchColumn() !== '0';
        } catch (PDOException $e) {
            return true; // no settings yet
        }
    }

    /** Must salary lines stay out of what the person who is signed in now sees, totals included? */
    function bursar_hides_salaries(PDO $pdo): bool
    {
        static $hide = null;
        return $hide ??= bursar_active() && !bursar_sees_salaries($pdo);
    }

    /** The switch in the Bursars list. Returns the message to show. */
    function bursar_salaries_save(PDO $pdo, bool $on, bool $may): string
    {
        if (!$may) {
            throw new RuntimeException('Only the main super admin account can change what a bursar sees.');
        }
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the settings table
        $pdo->prepare("INSERT INTO app_settings (name, value) VALUES ('bursar_sees_salaries', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$on ? '1' : '0']);
        return $on ? 'Saved. Bursars see salary lines under School Expenses.' : 'Saved. Bursars no longer see salary lines under School Expenses, and their totals leave them out.';
    }

    /**
     * The buttons of the Bursars list in Settings > Permissions. Returns the message to show; a RuntimeException says what is wrong.
     * $tell($accountId, 'text with %s') tells the other super admins.
     */
    function bursar_accounts_save(PDO $pdo, string $action, array $post, bool $may, callable $tell): string
    {
        if (!$may) {
            throw new RuntimeException('Only the main super admin account can add or change a bursar.');
        }
        $text = static fn(string $k): string => is_string($post[$k] ?? null) ? trim($post[$k]) : '';
        $id = (int) $text('id');
        $old = null;
        if ($action !== 'bursar_add') {
            $st = $pdo->prepare('SELECT * FROM super_admin WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$old || !bursar_type($old['type'])) {
                throw new RuntimeException('That bursar account was not found. Load the page again.');
            }
        }
        $name = $old ? trim($old['first_name'] . ' ' . $old['last_name']) : '';
        $first = mb_substr($text('first_name'), 0, 100);
        $last = mb_substr($text('last_name'), 0, 100);
        $email = mb_strtolower($text('email'));
        $pass = is_string($post['password'] ?? null) ? $post['password'] : '';
        if ($action === 'bursar_add' || $action === 'bursar_edit') {
            if ($first === '' || $last === '') {
                throw new RuntimeException('First and last name are required.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200 || demo_email($email)) {
                throw new RuntimeException('Enter a valid email address.');
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM super_admin WHERE email = ? AND id <> ?');
            $st->execute([$email, $old ? $id : 0]);
            if ($st->fetchColumn()) {
                throw new RuntimeException('Another account already uses that email.');
            }
        }
        if (($action === 'bursar_add' || $action === 'bursar_password') && ($weak = acct_password_problem($pass, $pass, $old ? (string) $old['email'] : $email)) !== null) {
            throw new RuntimeException($weak);
        }
        try {
            switch ($action) {
                case 'bursar_add':
                    $pdo->prepare("INSERT INTO super_admin (first_name, last_name, email, type, password, status) VALUES (?, ?, ?, 'bursar', ?, 1)")
                        ->execute([$first, $last, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                    $tell((int) $pdo->lastInsertId(), '%s was added as a bursar.');
                    return "$first $last can now sign in on the super admin page and sees the money pages only. Give them the email and password.";
                case 'bursar_edit':
                    $pdo->prepare('UPDATE super_admin SET first_name = ?, last_name = ?, email = ? WHERE id = ?')->execute([$first, $last, $email, $id]);
                    if (strcasecmp((string) $old['email'], $email) !== 0) {
                        $tell($id, 'The bursar account of %s has a new email address.');
                    }
                    return "The bursar account of $first $last is saved.";
                case 'bursar_status':
                    $on = $text('status') === '1' ? 1 : 0;
                    $st = $pdo->prepare('UPDATE super_admin SET status = ? WHERE id = ?');
                    $st->execute([$on, $id]);
                    if ($st->rowCount()) {
                        $tell($id, $on ? 'The bursar account of %s was switched on.' : 'The bursar account of %s was switched off.');
                    }
                    return $on ? "$name can sign in again." : "$name can no longer sign in.";
                case 'bursar_password':
                    acct_set_password($pdo, 'super-admin', $id, $pass); // their open pages are signed out, old reset links end
                    $tell($id, 'The bursar account of %s has a new password.');
                    return "New password saved. Give it to $name. They are signed out everywhere until they use it.";
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // two people added the same address at the same moment
                throw new RuntimeException('Another account already uses that email.');
            }
            throw $e;
        }
        throw new RuntimeException('Unknown action.');
    }

    /** The Bursars list and its small windows in Settings > Permissions. $rows: the bursar rows of super_admin. */
    function bursar_accounts_html(array $rows, bool $may, string $csrf, bool $salaries = true): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $hidden = static fn(string $action, $id = ''): string => '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $h($id) . '">';
        ob_start(); ?>
        <div class="card shadow mb-4" id="bursars">
          <div class="card-header d-flex align-items-center">
            <strong class="mr-auto">Bursars</strong>
            <?php if ($may): ?><button type="button" class="btn btn-sm btn-primary bursar-open" data-action="bursar_add"><span class="fe fe-plus mr-1"></span>Add bursar</button><?php endif; ?>
          </div>
          <div class="card-body">
            <p class="text-muted small">A bursar signs in on the super admin sign-in page and sees the money only: fees, invoices, payments, reminders, school services, shop payments and
              expenses. No payroll, staff, results, health details, messages or settings. <a href="../profile/help.php">See what a bursar can do</a>
              <?= $may ? '' : '<br>Only the main super admin account can add or change a bursar.' ?></p>
            <?php if (!$rows): ?>
              <p class="mb-0" id="noBursar">No bursar account yet.</p>
            <?php else: ?>
            <table class="table table-sm mb-0" id="bursarTable">
              <thead><tr><th>Name</th><th>Email</th><th>Status</th><th class="text-right">Action</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $b): $on = (int) $b['status'] === 1; $name = trim($b['first_name'] . ' ' . $b['last_name']); ?>
                  <tr>
                    <td><?= $h($name) ?></td>
                    <td class="text-break"><?= $h($b['email']) ?></td>
                    <td><?= $on ? 'Active' : '<span class="text-muted">Disabled</span>' ?></td>
                    <td class="text-right">
                      <?php if ($may): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary bursar-open" data-action="bursar_edit" data-id="<?= (int) $b['id'] ?>" data-first="<?= $h($b['first_name']) ?>" data-last="<?= $h($b['last_name']) ?>" data-email="<?= $h($b['email']) ?>">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary bursar-open" data-action="bursar_password" data-id="<?= (int) $b['id'] ?>" data-name="<?= $h($name) ?>">New password</button>
                        <form method="post" class="d-inline"<?= $on ? ' data-confirm="' . $h('Disable ' . $name . '? They will be signed out and can no longer sign in.') . '"' : '' ?>>
                          <?= $hidden('bursar_status', (int) $b['id']) ?><input type="hidden" name="status" value="<?= $on ? 0 : 1 ?>">
                          <button type="submit" class="btn btn-sm <?= $on ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $on ? 'Disable' : 'Enable' ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; ?>
            <form method="post" class="border-top mt-3 pt-3" id="bursarSalaries">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="action" value="bursar_salaries">
              <div class="custom-control custom-switch mb-3">
                <input type="checkbox" class="custom-control-input" id="bursarSalOn" name="on" value="1"<?= $salaries ? ' checked' : '' ?><?= $may ? '' : ' disabled' ?>>
                <label class="custom-control-label" for="bursarSalOn">Bursars can see salaries under School Expenses
                  <small class="text-muted d-block">When it is off, bursars do not see these lines and their totals leave them out. Rinda finds them by words such as salary, wages, payroll, stipend or pension, so write one of these in the description.
                    A bursar never sees Payroll or what one person earns there.</small></label>
              </div>
              <?php if ($may): ?><button type="submit" class="btn btn-primary">Save</button><?php endif; ?>
            </form>
          </div>
        </div>
        <?php return (string) ob_get_clean();
    }

    /** The two windows of the Bursars list; printed at the end of the page's <main>. */
    function bursar_accounts_windows(string $csrf): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        ob_start(); ?>
  <div class="modal fade" id="bursarModal" tabindex="-1" role="dialog" aria-labelledby="bursarModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="bursarModalLabel">Add bursar</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
          <input type="hidden" name="action" value="bursar_add">
          <input type="hidden" name="id" value="">
          <div class="form-row bursar-who">
            <div class="form-group col-6"><label for="bursar_first">First name</label><input class="form-control" id="bursar_first" name="first_name" maxlength="100" required></div>
            <div class="form-group col-6"><label for="bursar_last">Last name</label><input class="form-control" id="bursar_last" name="last_name" maxlength="100" required></div>
            <div class="form-group col-12"><label for="bursar_email">Email (used to sign in)</label><input type="email" class="form-control" id="bursar_email" name="email" maxlength="200" required></div>
          </div>
          <div class="form-group mb-0 bursar-pass"><label for="bursar_pass">Password</label>
            <input type="password" class="form-control" id="bursar_pass" name="password" minlength="8" required autocomplete="new-password">
            <small class="form-text text-muted">At least 8 characters, with letters and numbers. They can change it under My account.</small></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button></div>
      </form>
    </div>
  </div>
        <?php return (string) ob_get_clean();
    }

    /** The script of that window. */
    function bursar_accounts_script(): string
    {
        return <<<'JS'
<script>
$(document).on('click', '.bursar-open', function () {
  var b = this.dataset, $m = $('#bursarModal'), add = b.action === 'bursar_add', pass = b.action === 'bursar_password';
  $m.find('[name=action]').val(b.action); $m.find('[name=id]').val(b.id || '');
  $m.find('[name=first_name]').val(b.first || ''); $m.find('[name=last_name]').val(b.last || ''); $m.find('[name=email]').val(b.email || ''); $m.find('[name=password]').val('');
  $m.find('.bursar-who').toggle(!pass).find('input').prop('disabled', pass);
  $m.find('.bursar-pass').toggle(add || pass).find('input').prop('disabled', !add && !pass);
  $('#bursarModalLabel').text(add ? 'Add bursar' : pass ? 'New password for ' + b.name : 'Edit bursar');
  $m.modal('show');
});
</script>
JS;
    }
}
