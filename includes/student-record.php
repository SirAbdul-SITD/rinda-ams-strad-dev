<?php
/**
 * A student's own record, shared by the super-admin and admin portals: the choices offered, the checks on what
 * the office types, saving Edit Student, finding a child who is already on the list, and the Health and pick-up
 * card. Used by Admit New Student, Edit Student, Import Students and the student page.
 *
 * The checks are for what is typed now. A value that is already saved and is sent back unchanged is left alone,
 * whatever it looks like, so an old record can always be edited.
 */
declare(strict_types=1);

require_once __DIR__ . '/phone.php';

const STUDENT_GENDERS = ['Male', 'Female'];
const STUDENT_RELIGIONS = ['Muslim', 'Christian', 'Other'];
const STUDENT_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const STUDENT_COUNTRIES = ['Nigeria', 'Benin', 'Cameroon', 'Chad', 'Ghana', 'Niger', 'Togo', 'Other'];
const STUDENT_STATES = ['Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta',
    'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
    'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara'];

/** column => [name on the form, longest text, kind]. Only these can be changed from Edit Student. */
const STUDENT_FIELDS = [
    'firstName' => ['First name', 200, 'needed'],
    'lastName' => ['Last name', 200, 'needed'],
    'gender' => ['Gender', 10, 'gender'],
    'dob' => ['Date of birth', 50, 'dob'],
    'religion' => ['Religion', 50, 'religion'],
    'phoneNumber' => ['Phone number', 22, 'phone'],
    'email' => ['Email', 225, 'email'],
    'class_id' => ['Class', 11, 'class'],
    'address' => ['Address', 2000, 'long'],
    'country' => ['Country', 100, 'text'],
    'state' => ['State', 200, 'text'],
    'city' => ['City', 200, 'text'],
    'bloodGroup' => ['Blood group', 11, 'blood'],
    'height' => ['Height', 11, 'height'],
    'weight' => ['Weight', 11, 'weight'],
    'likes' => ['Likes', 5000, 'long'],
    'dislikes' => ['Dislikes', 5000, 'long'],
    'allergies' => ['Allergies', 5000, 'long'],
    'disorder' => ['Learning difficulty', 5000, 'long'],
    'health_info' => ['Health information', 5000, 'long'],
    'pickup_name1' => ['Name of pick-up person 1', 200, 'text'],
    'pickup_relationship1' => ['Relationship of pick-up person 1', 100, 'text'],
    'pickup_number1' => ['Phone number of pick-up person 1', 50, 'phone'],
    'pickup_name2' => ['Name of pick-up person 2', 200, 'text'],
    'pickup_relationship2' => ['Relationship of pick-up person 2', 100, 'text'],
    'pickup_number2' => ['Phone number of pick-up person 2', 50, 'phone'],
    'pickup_name3' => ['Name of pick-up person 3', 200, 'text'],
    'pickup_relationship3' => ['Relationship of pick-up person 3', 100, 'text'],
    'pickup_number3' => ['Phone number of pick-up person 3', 50, 'phone'],
];

if (!function_exists('student_record_save')) {
    /** Typed text without stray control characters. Lines are kept in a long box and become a space in a short one. */
    function student_text(string $v, bool $lines = false): string
    {
        $v = str_replace(["\r\n", "\r"], "\n", mb_scrub($v, 'UTF-8'));
        $v = (string) preg_replace($lines ? '/[\x00-\x09\x0B-\x1F\x7F]+/u' : '/[\x00-\x1F\x7F]+/u', ' ', $v);
        return trim($v);
    }

    /** A saved birth date as 2015-03-27, or '' when it is not a full date in that order. */
    function student_dob_iso(?string $raw): string
    {
        return preg_match('/^\s*(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]|\s*$)/', (string) $raw, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : '';
    }

    /** What is wrong with a birth date (2015-03-27), or ''. */
    function student_dob_error(string $iso): string
    {
        if (student_dob_iso($iso) !== $iso || $iso < '1900-01-01') {
            return 'Please enter a correct date of birth.';
        }
        return $iso > date('Y-m-d') ? 'The date of birth cannot be in the future.' : '';
    }

    /** Height (cm) or weight (kg): [value to save, what is wrong or '']. */
    function student_measure(string $kind, string $v): array
    {
        [$min, $max, $unit] = $kind === 'height' ? [30, 250, 'cm'] : [2, 250, 'kg'];
        $v = (string) preg_replace('/\s*' . $unit . '\.?$/i', '', trim($v));
        if ($v === '') {
            return ['', ''];
        }
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $v) || (float) $v < $min || (float) $v > $max) {
            return [$v, ucfirst($kind) . " must be a number from $min to $max ($unit)."];
        }
        return [$v, ''];
    }

    /**
     * A student who is probably the same child: the same names and birth date, or the same names where one of the two
     * has no birth date. Null when there is none. Row: id, admission_no, name, dob, status, class.
     */
    function student_twin(PDO $pdo, string $first, string $last, string $dob, int $except = 0): ?array
    {
        if (trim($first) === '' || trim($last) === '') {
            return null;
        }
        $st = $pdo->prepare("SELECT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.dob, s.status, c.class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id
            WHERE LOWER(TRIM(s.firstName)) = LOWER(?) AND LOWER(TRIM(s.lastName)) = LOWER(?) AND s.id <> ? ORDER BY s.status = 1 DESC, s.id");
        $st->execute([trim($first), trim($last), $except]);
        $maybe = null;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $his = student_dob_iso($s['dob']);
            if ($dob !== '' && $his === $dob) {
                return $s;
            }
            if (($dob === '' || $his === '') && (int) $s['status'] === 1) {
                $maybe = $maybe ?? $s;
            }
        }
        return $maybe;
    }

    /** "Ada Obi (RMS/2023/0002, Basic 4)" for a row from student_twin(). */
    function student_twin_text(array $s): string
    {
        return $s['name'] . ' (' . implode(', ', array_filter([(string) $s['admission_no'], (string) $s['class'], (int) $s['status'] === 1 ? '' : 'disabled'])) . ')';
    }

    /** Checks one changed field: [value to save, what is wrong or '']. */
    function student_field_check(string $col, string $v): array
    {
        [$label, $max, $kind] = STUDENT_FIELDS[$col];
        if (mb_strlen($v) > $max) {
            return [$v, "$label is too long: at most $max letters."];
        }
        if ($v === '') {
            return ['', in_array($kind, ['needed', 'gender', 'dob'], true) ? 'Please enter the ' . mb_strtolower($label) . '.' : ''];
        }
        $lists = ['gender' => STUDENT_GENDERS, 'religion' => STUDENT_RELIGIONS, 'blood' => STUDENT_BLOOD_GROUPS];
        if (isset($lists[$kind])) {
            return [$v, in_array($v, $lists[$kind], true) ? '' : 'Please choose the ' . mb_strtolower($label) . ' from the list.'];
        }
        switch ($kind) {
            case 'dob':
                return [$v, student_dob_error($v)];
            case 'height':
            case 'weight':
                return student_measure($kind, $v);
            case 'phone':
                [$v, $error] = phone_tidy($v);
                return [$v, $error === '' ? '' : "$label: $error"];
            case 'email':
                return [$v, filter_var($v, FILTER_VALIDATE_EMAIL) ? '' : 'Please enter a valid email address.'];
        }
        return [$v, ''];
    }

    /** A saved value the way Edit Student sends it back when nobody touched the box. */
    function student_field_was(array $student, string $col): string
    {
        $was = student_text((string) ($student[$col] ?? ''), STUDENT_FIELDS[$col][2] === 'long');
        // An old birth date in another shape cannot be shown in the date box: an empty box changes nothing.
        return STUDENT_FIELDS[$col][2] === 'dob' ? student_dob_iso($was) : $was;
    }

    /** update-student-info.php of both portals: saves what Edit Student sent and answers with JSON. */
    function student_record_save(PDO $pdo): void
    {
        $say = static function (bool $ok, string $message, int $code = 200, string $field = '', array $more = []) use ($pdo): void {
            if ($pdo->inTransaction()) {
                $pdo->rollBack(); // refused: nothing is kept
            }
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($code);
            echo json_encode(['success' => $ok, 'message' => $message] + ($field !== '' ? ['field' => $field] : []) + $more);
            exit;
        };
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $say(false, 'Invalid request method.', 405);
        }
        $csrf = $_POST['csrf_token'] ?? '';
        if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            $say(false, 'Invalid session. Please refresh and try again.', 419);
        }
        $no = $_POST['admission_no'] ?? '';
        if (!is_string($no) || trim($no) === '') {
            $say(false, 'Unknown student.', 400);
        }
        try {
            require_once __DIR__ . '/student-number.php';
            $id = student_id_by_number($pdo, $no);
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM students WHERE id = ? FOR UPDATE'); // two people saving at once wait for each other
            $st->execute([$id]);
            $old = $st->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                $say(false, 'Student not found.', 404);
            }
            $set = $was = [];
            $seen = is_array($_POST['was'] ?? null) ? $_POST['was'] : [];
            foreach (STUDENT_FIELDS as $col => [$label, , $kind]) {
                // A field the form does not send keeps what is saved.
                if (!isset($_POST[$col]) || !is_string($_POST[$col]) || !array_key_exists($col, $old)) {
                    continue;
                }
                $new = student_text($_POST[$col], $kind === 'long');
                $now = student_field_was($old, $col);
                $opened = isset($seen[$col]) && is_string($seen[$col]) ? student_text($seen[$col], $kind === 'long') : $now;
                $was[$col] = $new === $now ? $now : $opened; // what the page compares with from now on
                if ($new === $now || $new === $opened) {
                    continue; // nothing to save, or not touched on this page: what somebody else saved meanwhile stays
                }
                if ($opened !== $now) {
                    $say(false, $label . ' was changed by someone else while this page was open' . ($kind === 'class' ? '' : ($now === '' ? ': it is empty now' : ', to "' . mb_strimwidth($now, 0, 120, '...') . '"'))
                        . '. Press Save again to use what is in the box here.', 409, $col, ['now' => $now]);
                }
                if ($kind === 'class') {
                    $cls = $pdo->prepare('SELECT 1 FROM classes WHERE id = ? AND status = 1');
                    $cls->execute([(int) $new]);
                    if (!ctype_digit($new) || !$cls->fetchColumn()) {
                        $say(false, 'Please choose a class from the list.', 422, $col);
                    }
                    $set[$col] = (int) $new;
                    continue;
                }
                [$new, $error] = student_field_check($col, $new);
                if ($error !== '') {
                    $say(false, $error, 422, $col);
                }
                $set[$col] = $new;
            }
            if ($set) {
                $pdo->prepare('UPDATE students SET ' . implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($set))) . ' WHERE id = ? LIMIT 1')
                    ->execute(array_merge(array_values($set), [(int) $old['id']]));
            }
            $pdo->commit();
            if (isset($set['class_id']) && (int) $old['class_id'] !== $set['class_id']) {
                require_once __DIR__ . '/parent-notify.php';
                child_notice($pdo, 'child_class', (int) $old['id'], 'Class changed', '{name} is now in {class}.', 'Your child\'s class has changed.', 'dashboard/student.php?admission_no={no}', 'class' . (int) $old['id']);
            }
            foreach ($set as $col => $v) {
                $was[$col] = student_field_was($set, $col);
            }
            $say(true, 'Student info updated successfully.', 200, '', ['saved' => $set, 'was' => $was]); // saved: a corrected phone number is shown as it was saved
        } catch (Throwable $e) {
            error_log('update-student-info: ' . $e->getMessage());
            $say(false, 'Update failed. Please try again.', 500);
        }
    }

    /** <option>s for a list; a saved value that is not on the list stays there to be chosen. $empty: text of the empty choice, null for none. */
    function student_options(array $list, string $now, ?string $empty): string
    {
        $h = static fn(string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $out = $empty === null ? '' : '<option value="">' . $h($empty) . '</option>';
        if ($now !== '' && !in_array($now, $list, true)) {
            $list[] = $now;
        }
        foreach ($list as $v) {
            $out .= '<option value="' . $h($v) . '"' . ($v === $now ? ' selected' : '') . '>' . $h($v) . '</option>';
        }
        return $out;
    }

    /** The allergies worth a warning ('' for "None", "Nil", "No allergies" and the like). */
    function student_allergy(array $student): string
    {
        $a = (string) preg_replace('/\s*[,;.]?\s*\n\s*/', ', ', student_text((string) ($student['allergies'] ?? ''), true));
        return preg_match('/^(no|none|nil|null|n\/?a|nothing|0|-+|(no|none) (known )?(allerg(y|ies)|reported|known))\.?$/i', $a) ? '' : $a;
    }

    /** A warning to stand beside the student's name, or ''. */
    function student_allergy_badge(array $student): string
    {
        $a = student_allergy($student);
        return $a === '' ? '' : '<span class="badge badge-danger ml-1" style="white-space:normal">Allergy: ' . htmlspecialchars(mb_strimwidth($a, 0, 80, '…'), ENT_QUOTES, 'UTF-8') . '</span>';
    }

    /**
     * Allergies, health notes and who may collect the child. For the office only: never print it in the student,
     * parent or staff portal. $student is a full row of students.
     */
    function student_health_card(array $student, string $csrf): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $text = static fn(string $col): string => student_text((string) ($student[$col] ?? ''), true);
        $facts = '';
        foreach (['allergies' => 'Allergies', 'health_info' => 'Health information'] as $col => $label) {
            $facts .= '<dt>' . $label . '</dt><dd>' . ($text($col) !== '' ? nl2br($h($text($col))) : '<span class="text-muted">Nothing recorded</span>') . '</dd>';
        }
        $people = '';
        foreach ([1, 2, 3] as $n) {
            [$name, $as, $phone] = [$text("pickup_name$n"), $text("pickup_relationship$n"), $text("pickup_number$n")];
            if ($name === '' && $phone === '') {
                continue;
            }
            $tel = preg_replace('/[^0-9+]/', '', $phone);
            $people .= '<div><span class="row-main"><strong>' . $h($name !== '' ? $name : 'No name') . '</strong><small>' . $h(implode(', ', array_filter([$as, $phone]))) . '</small></span>'
                . ($tel !== '' ? '<a class="btn btn-sm btn-outline-primary" href="tel:' . $h($tel) . '" aria-label="Call ' . $h($name !== '' ? $name : $phone) . '"><i class="fe fe-phone" aria-hidden="true"></i>Call</a>' : '') . '</div>';
        }
        return '<section class="block" id="studentHealth"><header class="block-head"><h2>Health and pick-up</h2>'
            . '<form action="edit_student.php" method="post"><input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="admission_no" value="' . $h($student['admission_no'] ?? '') . '">'
            . '<button type="submit" class="link-btn">Edit</button></form></header>'
            . '<div class="block-body"><dl class="kv">' . $facts . '</dl><h3 class="h6 mt-4 mb-0">Who may collect this child</h3></div>'
            . '<div class="rows">' . ($people !== '' ? $people : '<div><span class="row-main text-muted">No pick-up person is recorded.</span></div>') . '</div></section>';
    }
}
