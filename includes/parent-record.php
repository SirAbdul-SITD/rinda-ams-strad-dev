<?php
/**
 * A parent's own record, shared by the super-admin and admin portals: adding a parent, the checks on what is
 * typed in Edit Parent, and linking a child. What is already saved and sent back unchanged is never questioned.
 */
declare(strict_types=1);

require_once __DIR__ . '/phone.php';

const PARENT_RELATIONS = ['Father', 'Mother', 'Guardian'];

if (!function_exists('parent_register')) {
    /** The parent with this email address (any capitals), or null: id, name, active. */
    function parent_by_email(PDO $pdo, string $email, int $except = 0): ?array
    {
        $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name, COALESCE(status, 1) = 1 AS active
            FROM parents WHERE email <> '' AND LOWER(TRIM(email)) = LOWER(?) AND id <> ? ORDER BY active DESC, id LIMIT 1");
        $st->execute([trim($email), $except]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * What is stored as the password of a new parent: their phone number, which opens the account only together with
     * the email address (includes/parent-signin.php). Without a phone number nothing fits until they choose one or get a slip.
     */
    function parent_first_password(string $phone): string
    {
        return $phone !== '' ? password_hash($phone, PASSWORD_DEFAULT) : '';
    }

    /** After adding a parent: a link to their sign-in slip, next to the message in $_SESSION['parent_flash']. Shown once. */
    function parent_flash_slip(string $flash, bool $may = true): string
    {
        [$id, $for] = $_SESSION['parent_flash_slip'] ?? [0, ''];
        unset($_SESSION['parent_flash_slip']);
        return $id > 0 && $for === $flash && $may ? ' <a class="alert-link" href="parent-slips.php?parent=' . $id . '">Sign-in slip</a>' : '';
    }

    /** Parents: the button above the list for sign-in slips. With ticks it opens the page for those parents, else to choose a class. */
    function parent_slips_button(): string
    {
        return '<form method="post" action="parent-slips.php" class="d-inline" id="slipForm"><input type="hidden" name="csrf_token" value="' . htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') . '">'
            . '<input type="hidden" name="do" value="pick"><input type="hidden" name="ids" value=""><button class="btn btn-outline-primary mr-2 mb-2 mb-md-0" type="submit"><span class="fe fe-key fe-16 mr-2"></span>Sign-in slips<span id="slipCount"></span></button></form>';
    }

    /** The tick box of one parent, or of the whole list ($id 0). */
    function parent_tick(int $id = 0, string $name = '', bool $active = true): string
    {
        if ($id > 0 && !$active) {
            return ''; // an inactive parent cannot sign in
        }
        return '<label class="m-0 d-inline-flex align-items-center justify-content-center" style="min-width:44px;min-height:44px;cursor:pointer"><input type="checkbox" class="parent-tick" value="' . $id . '" aria-label="'
            . ($id > 0 ? 'Choose ' . htmlspecialchars($name !== '' ? $name : 'this parent', ENT_QUOTES, 'UTF-8') : 'Choose all parents found') . '"></label>';
    }

    /** After the list is made (#dataTable-1): ticks on every page of the list count, the box in the heading ticks all that the search finds. */
    function parent_tick_script(): string
    {
        return <<<'HTML'
<script>
    (function () {
      var table = $('#dataTable-1').DataTable(), form = document.getElementById('slipForm'), count = document.getElementById('slipCount');
      if (!form) { return; }
      function ticked() { return $(table.rows().nodes()).find('.parent-tick:checked').map(function () { return this.value; }).get(); }
      function show() { var n = ticked().length; count.textContent = n ? ' (' + n + ')' : ''; }
      $('#dataTable-1').on('change', '.parent-tick', function () {
        if (this.value === '0') { $(table.rows({ search: 'applied' }).nodes()).find('.parent-tick').prop('checked', this.checked); }
        show();
      });
      $(form).on('submit', function (e) {
        var ids = ticked();
        if (!ids.length) { e.preventDefault(); location.href = 'parent-slips.php'; return; }
        form.ids.value = ids.join(',');
      });
      show();
    })();
  </script>
HTML;
    }

    /** register_parent.php of both portals: adds a parent account with the chosen children (child[], child_as[]), all or nothing, and answers with JSON {success, message, id | parent}. */
    function parent_register(PDO $pdo, array $SCH): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $no = static function (string $message, ?array $there = null, string $field = ''): void {
            $more = $there ? ['parent' => ['id' => (int) $there['id'], 'name' => $there['name'], 'active' => (bool) $there['active']]] : [];
            echo json_encode(['success' => false, 'message' => $message] + $more + ($field !== '' ? ['field' => $field] : []));
            exit;
        };
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $no('Invalid request method.');
        }
        $in = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        $v = [];
        // column => [name in messages, longest text]
        $fields = ['firstName' => ['first name', 100], 'lastName' => ['last name', 100], 'phoneNumber' => ['phone number', 200], 'email' => ['email address', 255],
            'address' => ['address', 5000], 'state' => ['state', 200], 'city' => ['city', 255], 'state_of_origin' => ['state of origin', 100],
            'occupation' => ['job description', 255], 'role' => ['relationship', 50], 'office_address' => ['office address', 2500], 'ps' => ['parenting style', 5000]];
        foreach ($fields as $k => [$label, $max]) {
            // An older form calls the phone number "number".
            $v[$k] = $k === 'phoneNumber' && isset($_POST['number']) ? $in('number') : $in($k);
            if ($v[$k] === '' && in_array($k, ['firstName', 'lastName'], true)) {
                $no("Please enter the $label.", null, $k);
            }
            if (mb_strlen($v[$k]) > $max) {
                $no('The ' . $label . " is too long: at most $max letters.", null, $k);
            }
        }
        // They sign in with either; many parents have no email address.
        if ($v['phoneNumber'] === '' && $v['email'] === '') {
            $no('Please enter a phone number or an email address. The parent signs in with it.', null, 'phoneNumber');
        }
        $v['role'] = $v['role'] !== '' ? $v['role'] : 'Parent';
        [$v['phoneNumber'], $wrong] = phone_tidy($v['phoneNumber']);
        if ($wrong !== '') {
            $no($wrong, null, 'phoneNumber');
        }
        if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $no('Please enter a valid email address.', null, 'email');
        }
        try {
            require_once __DIR__ . '/parent-children.php';
            [$children, $wrong] = parent_children_input($pdo, $_POST);
            if ($wrong !== '') {
                $no($wrong, null, 'children');
            }
            if ($v['role'] === 'Parent' && count(array_unique($children)) === 1) {
                $v['role'] = reset($children);
            }
            if (!parent_contact_lock($pdo)) {
                $no('Another parent is being saved at this moment. Please press the button again.');
            }
            $there = $v['email'] !== '' ? parent_by_email($pdo, $v['email']) : null;
            $what = 'email address';
            if (!$there) {
                $there = phone_parents($pdo, $v['phoneNumber'])[0] ?? null;
                $what = 'phone number';
            }
            if ($there) {
                $no(($there['name'] ?: 'A parent') . " is already on the parents list with this $what" . ($there['active'] ? '.' : ', but the account is inactive. Open it and set it to Active again.'), $there);
            }
            $save = ['phoneNumber' => $v['phoneNumber'] ?: null, 'email' => $v['email'] ?: null] + $v;
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO parents (' . implode(', ', array_keys($save)) . ', password) VALUES (' . str_repeat('?, ', count($save)) . '?)')
                ->execute(array_merge(array_values($save), [parent_first_password($v['phoneNumber'])]));
            $id = (int) $pdo->lastInsertId();
            parent_children_link($pdo, $id, $children, (int) ($_SESSION['user_id'] ?? 0));
            $pdo->commit();
            parent_contact_lock($pdo, false);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('register_parent: ' . $e->getMessage());
            $no('The parent was not saved. Please try again.');
        }
        $name = trim($v['firstName'] . ' ' . $v['lastName']);
        $with = '';
        if ($children) {
            $with = ' and linked to ' . (count($children) === 1 ? array_values(parent_child_rows($pdo, array_keys($children)))[0]['name'] : count($children) . ' children');
            require_once __DIR__ . '/parent-notify.php';
            foreach (array_keys($children) as $child) {
                child_linked_notice($pdo, $child, $id);
            }
        }
        $_SESSION['parent_flash'] = "$name is added$with. " . ($v['email'] === ''
            ? "They sign in to the parent portal with their phone number, $v[phoneNumber]. Give them a sign-in slip: it has their first password."
            : ($v['phoneNumber'] === '' ? "They sign in to the parent portal with $v[email]. We send them an email that says how to choose a password. You can also give them a sign-in slip."
                : "They sign in to the parent portal with $v[email], and the first password is their phone number: $v[phoneNumber]. We also send this to their email address."));
        $_SESSION['parent_flash_slip'] = [$id, $_SESSION['parent_flash']];
        echo json_encode(['success' => true, 'id' => $id, 'message' => "$name is added$with."]);
        if ($v['email'] === '') {
            exit;
        }
        // The page does not wait for the email.
        session_write_close();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        try {
            require_once __DIR__ . '/smtp-mail.php';
            $school = trim((string) ($SCH['name'] ?? '')) ?: 'the school';
            $url = rtrim((string) ($SCH['parent_portal_url'] ?? ''), '/');
            app_mail($v['email'], "Your parent account at $school", "Dear $name,\n\n$school has opened a parent account for you. There you can see your child's results, fees and messages.\n\n"
                . ($url !== '' ? "Sign in here: $url/login.php\n" : '') . "Email: $v[email]\n" . ($v['phoneNumber'] !== '' ? "First password: the phone number you gave the school ($v[phoneNumber])\n\nPlease change the password after you sign in for the first time."
                    : "\nTo choose your password, press \"Forgot password?\" on the sign-in page and type this email address.") . "\n\n$school", "MIME-Version: 1.0\r\nContent-type: text/plain; charset=UTF-8\r\n");
        } catch (Throwable $e) {
            error_log('register_parent email: ' . $e->getMessage());
        }
        exit;
    }

    /** Edit Parent: a short mark of what is saved now, to notice that somebody else (or the parent) changed it while the page was open. */
    function parent_edit_stamp(array $p): string
    {
        return substr(hash('sha256', json_encode(array_map('strval', array_intersect_key($p, array_flip(['firstName', 'lastName', 'email', 'phoneNumber', 'address', 'state', 'city', 'state_of_origin',
            'occupation', 'office_address', 'ps', 'role', 'status']))), JSON_INVALID_UTF8_SUBSTITUTE)), 0, 24);
    }

    /** Edit Parent: what was changed since the page was opened ($seen), so that nothing is saved over it unseen. An older form sends no mark. */
    function parent_edit_changed(array $old, array $in, $seen): array
    {
        if (!is_string($seen) || $seen === '' || hash_equals(parent_edit_stamp($old), $seen)) {
            return [];
        }
        $diff = [];
        foreach (['firstName' => 'First name', 'lastName' => 'Last name', 'email' => 'Email', 'phoneNumber' => 'Phone number', 'address' => 'Address', 'state' => 'State', 'city' => 'City', 'occupation' => 'Occupation',
            'office_address' => 'Office address'] as $k => $label) {
            $now = str_replace("\r\n", "\n", trim((string) ($old[$k] ?? '')));
            if ($now !== str_replace("\r\n", "\n", $in[$k])) {
                $diff[] = $label . ' is now: ' . ($now !== '' ? $now : 'empty') . '.';
            }
        }
        return ['This parent was changed by someone else while you had the page open. Nothing was saved. ' . implode(' ', $diff) . ' What you typed is still below: check it, and press Save Changes again.'];
    }

    /** Edit Parent: what is wrong with the new or changed values. A changed phone number is tidied in $in. */
    function parent_edit_errors(PDO $pdo, array $old, array &$in): array
    {
        $new = static fn(string $k): bool => $in[$k] !== trim((string) ($old[$k] ?? ''));
        $errors = [];
        if ($new('phoneNumber') || $new('email')) { // one at a time, so that two parents never get the same one unseen; free again when this page ends
            require_once __DIR__ . '/parent-children.php';
            if (!parent_contact_lock($pdo)) {
                return ['Another parent is being saved at this moment. Please press Save Changes again.'];
            }
        }
        foreach (['firstName' => 'first name', 'lastName' => 'last name'] as $k => $label) {
            if ($in[$k] === '' && $new($k)) {
                $errors[] = "Please enter the $label.";
            }
        }
        if ($in['phoneNumber'] === '' && $in['email'] === '' && ($new('phoneNumber') || $new('email'))) {
            $errors[] = 'Please enter a phone number or an email address. The parent signs in with it.';
        }
        if ($in['phoneNumber'] !== '' && $new('phoneNumber')) {
            [$in['phoneNumber'], $wrong] = phone_tidy($in['phoneNumber']);
            if ($wrong !== '') {
                $errors[] = $wrong;
            }
        }
        if ($in['email'] !== '' && $new('email')) {
            if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            } elseif ($other = parent_by_email($pdo, $in['email'], (int) $old['id'])) {
                $errors[] = ($other['name'] ?: 'Another parent') . ' already uses this email address' . ($other['active'] ? '.' : ' (an inactive account).');
            }
        }
        return $errors;
    }

    /**
     * Edit Parent: names of the other parents who already have the new phone number, until the office has ticked that they
     * share it. The tick ($shared) counts for that number only.
     */
    function parent_edit_same_phone(PDO $pdo, array $old, array $in, $shared): array
    {
        $key = phone_key($in['phoneNumber']);
        if ($key === '' || $key === phone_key((string) ($old['phoneNumber'] ?? '')) || $shared === $key) {
            return [];
        }
        $names = [];
        foreach (phone_parents($pdo, $in['phoneNumber']) as $p) {
            if ((int) $p['id'] !== (int) $old['id']) {
                $names[] = ($p['name'] !== '' ? $p['name'] : 'A parent without a name') . ($p['active'] ? '' : ' (inactive account)');
            }
        }
        return $names;
    }

    /** Edit Parent, under the phone number: who has it already, what that means at sign-in, and the tick to save it anyway. */
    function parent_edit_same_phone_box(array $names, string $phone): string
    {
        if (!$names) {
            return '';
        }
        $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $more = count($names) - 3;
        $who = implode(', ', array_slice($names, 0, 3)) . ($more > 0 ? " and $more more" : '');
        return '<div class="alert alert-warning mt-2 mb-0" id="samePhone" role="alert"><strong>' . $h($who) . (count($names) > 1 ? ' already have' : ' already has') . ' this phone number.</strong> Nothing is saved yet.'
            . '<p class="mt-2 mb-2">If it is a mistake, correct the number. If they share one phone, for example husband and wife, you can save it. They can then both sign in with this number, each with their own password. '
            . 'If both choose the same password, the number does not work: they must sign in with their email address, or get a new sign-in slip.</p>'
            . '<label class="d-flex align-items-center m-0" style="min-height:44px;cursor:pointer"><input type="checkbox" name="same_phone" value="' . $h(phone_key($phone)) . '" class="mr-2" style="width:20px;height:20px;flex:none"> They share this phone. Save it.</label></div>';
    }

    /** proccess_link.php of both portals: links a child to a parent, or (change=1) corrects the relationship of a link. JSON {success, message}. */
    function parent_link_save(PDO $pdo, int $user): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $say = static function (bool $ok, string $message): void {
            echo json_encode(['success' => $ok, 'message' => $message]);
            exit;
        };
        $student = (int) ($_POST['id'] ?? 0);
        $parent = (int) ($_POST['parent_id'] ?? 0);
        $as = is_string($_POST['relationship'] ?? null) ? trim($_POST['relationship']) : '';
        if ($student < 1 || $parent < 1) {
            $say(false, 'Invalid request.');
        }
        if ($as === '' || mb_strlen($as) > 50) {
            $say(false, 'Please choose the relationship.');
        }
        try {
            $st = $pdo->prepare("SELECT (SELECT TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) FROM students WHERE id = ?) AS child, (SELECT TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) FROM parents WHERE id = ?) AS parent");
            $st->execute([$student, $parent]);
            $who = $st->fetch(PDO::FETCH_ASSOC);
            if ($who['child'] === null || $who['parent'] === null) {
                $say(false, 'This student or parent is no longer on the list.');
            }
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT relationship_type FROM parent_student WHERE status = 1 AND parent_id = ? AND student_id = ? LIMIT 1 FOR UPDATE');
            $st->execute([$parent, $student]);
            $now = $st->fetchColumn();
            if ($now === false) {
                $pdo->prepare('INSERT INTO parent_student (parent_id, student_id, relationship_type, modified_by) VALUES (?, ?, ?, ?)')->execute([$parent, $student, $as, $user]);
            } elseif (!empty($_POST['change'])) {
                $pdo->prepare('UPDATE parent_student SET relationship_type = ?, modified_by = ? WHERE parent_id = ? AND student_id = ? AND status = 1')->execute([$as, $user, $parent, $student]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('proccess_link: ' . $e->getMessage());
            $say(false, 'The link was not saved. Please try again.');
        }
        if ($now === false) {
            require_once __DIR__ . '/parent-notify.php';
            child_linked_notice($pdo, $student, $parent);
            $say(true, "$who[child] is linked to $who[parent].");
        }
        if (!empty($_POST['change'])) {
            $say(true, "$who[parent] is now recorded as " . mb_strtolower($as) . " of $who[child].");
        }
        // Never change a link without being asked to.
        $same = strcasecmp((string) $now, $as) === 0;
        $say($same, "$who[parent] is already linked to $who[child]" . ((string) $now !== '' ? ' as ' . mb_strtolower((string) $now) : '') . ($same ? '.' : ". To correct the relationship, open the parent and choose Manage children."));
    }
}
