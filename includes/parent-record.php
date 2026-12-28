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
            FROM parents WHERE LOWER(TRIM(email)) = LOWER(?) AND id <> ? ORDER BY active DESC, id LIMIT 1");
        $st->execute([trim($email), $except]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** register_parent.php of both portals: adds a parent account and answers with JSON {success, message, id | parent}. */
    function parent_register(PDO $pdo, array $SCH): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $no = static function (string $message, ?array $there = null, string $field = ''): void {
            $more = $there ? ['parent' => ['id' => (int) $there['id'], 'name' => $there['name']]] : [];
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
            if ($v[$k] === '' && in_array($k, ['firstName', 'lastName', 'phoneNumber', 'email'], true)) {
                $no("Please enter the $label.", null, $k);
            }
            if (mb_strlen($v[$k]) > $max) {
                $no('The ' . $label . " is too long: at most $max letters.", null, $k);
            }
        }
        $v['role'] = $v['role'] !== '' ? $v['role'] : 'Parent';
        [$v['phoneNumber'], $wrong] = phone_tidy($v['phoneNumber']);
        if ($wrong !== '') {
            $no($wrong, null, 'phoneNumber');
        }
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $no('Please enter a valid email address.', null, 'email');
        }
        try {
            $there = parent_by_email($pdo, $v['email']);
            $what = 'email address';
            if (!$there) {
                $there = phone_parents($pdo, $v['phoneNumber'])[0] ?? null;
                $what = 'phone number';
            }
            if ($there) {
                $no(($there['name'] ?: 'A parent') . " is already on the parents list with this $what" . ($there['active'] ? '.' : ', but the account is inactive. Open it and set it to Active again.'), $there);
            }
            $pdo->prepare('INSERT INTO parents (' . implode(', ', array_keys($v)) . ', password) VALUES (' . str_repeat('?, ', count($v)) . '?)')
                ->execute(array_merge(array_values($v), [password_hash($v['phoneNumber'], PASSWORD_DEFAULT)])); // the first password is the phone number
            $id = (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            error_log('register_parent: ' . $e->getMessage());
            $no('The parent was not saved. Please try again.');
        }
        $name = trim($v['firstName'] . ' ' . $v['lastName']);
        $_SESSION['parent_flash'] = "$name is added. They sign in to the parent portal with $v[email], and the first password is their phone number: $v[phoneNumber]. We also send this to their email address.";
        echo json_encode(['success' => true, 'id' => $id, 'message' => "$name is added."]);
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
                . ($url !== '' ? "Sign in here: $url/login.php\n" : '') . "Email: $v[email]\nFirst password: the phone number you gave the school ($v[phoneNumber])\n\n"
                . "Please change the password after you sign in for the first time.\n\n$school", "MIME-Version: 1.0\r\nContent-type: text/plain; charset=UTF-8\r\n");
        } catch (Throwable $e) {
            error_log('register_parent email: ' . $e->getMessage());
        }
        exit;
    }

    /** Edit Parent: what is wrong with the new or changed values. A changed phone number is tidied in $in. */
    function parent_edit_errors(PDO $pdo, array $old, array &$in): array
    {
        $new = static fn(string $k): bool => $in[$k] !== trim((string) ($old[$k] ?? ''));
        $errors = [];
        foreach (['firstName' => 'first name', 'lastName' => 'last name', 'phoneNumber' => 'phone number'] as $k => $label) {
            if ($in[$k] === '' && $new($k)) {
                $errors[] = "Please enter the $label.";
            }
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
