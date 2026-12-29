<?php
/**
 * The activity log in plain sentences: "Ada Obi (teacher) changed 12 marks: Mathematics, JSS 2, First Term 2026/2027".
 * The log itself (includes/activity-log.php) keeps what was sent; everything here happens when it is shown, so old lines read well too.
 *
 *   activity_lines($pdo, $rows)   rows of activity_log, newest first -> lines to show; repeated ones of one person within minutes are one line
 *   activity_safe($text)          the same text without passwords, PINs, tokens and full account numbers
 *
 * A new page needs nothing here: its line is made from the name of the file ("add-leave-category" = "added a leave category").
 * For better words add it to activity_page_words(); for a new name given to activity_log() see activity_named_words().
 */
declare(strict_types=1);

require_once __DIR__ . '/activity-log.php';

/** Lines of one person that say the same are one line when no more than this many seconds lie between them. */
const ACTIVITY_FOLD_GAP = 600;

/** What the areas in the filter mean: words the page or the action starts with. */
const ACTIVITY_AREAS = [
    'money' => ['Fees and money', ['administration/%fee%', 'administration/%invoice%', 'administration/%payment%', 'administration/%expense%', 'administration/%income%', 'administration/debtors%', 'administration/family-%', 'administration/service-%', 'administration/money-%', 'administration/bill-%', 'administration/cancel-invoice%', 'administration/fee-plan%', 'dashboard/cancel-signup%']],
    'marks' => ['Marks and results', ['assessments/%', 'settings/grading%', 'settings/results%']],
    'attendance' => ['Attendance', ['%attendance%']],
    'people' => ['Students and parents', ['academics/%student%', 'academics/%parent%', 'academics/admit%', 'academics/%application%', 'academics/grant-admission%', 'academics/promotion%', 'academics/class_update%', 'academics/class-move%', 'academics/class_management%', 'academics/upload%', 'academics/import-%', 'academics/elections%', 'dashboard/link-child%', 'dashboard/student-pin%', 'dashboard/my-details%', 'confirm-email%']],
    'classes' => ['Classes, subjects and timetable', ['academics/%class%', 'academics/%subject%', 'academics/%section%', 'academics/%group%', 'academics/%teacher%', 'academics/timetable%', 'academics/clubs%']],
    'staff' => ['Staff and pay', ['hr/%', 'academics/staff-%']],
    'messages' => ['Messages and notices', ['messages/%', 'academics/message%', 'academics/student-messages%', '%notice%', 'administration/calendar%', 'academics/support%']],
    'lms' => ['E-learning', ['lms/%', 'resources/%', 'Lesson notes%', 'Assignments%', 'curriculum/%', 'academics/lesson-notes%', 'academics/lesson-library%', 'academics/scheme%', 'academics/assignments%', 'academics/tests%', 'academics/online-classes%', 'academics/library%', 'academics/entrance%', 'academics/practice%']],
    'services' => ['Hostel, transport and meals', ['administration/hostel%', 'administration/room-%', 'administration/vehicles%', 'administration/drivers%', 'administration/%route%', 'administration/%shuttle%', 'administration/%breakfast%', 'administration/%lunch%', 'administration/%iep%', 'administration/%shadow%', 'administration/islamiyyah%', 'administration/membership%', 'administration/remove-plan%', 'academics/subscribe-islamiyyah%']],
    'shop' => ['Shop', ['shop/%', 'dashboard/orders%', 'settings/store%']],
    'settings' => ['Settings and own account', ['settings%', 'profile/%']],
    'files' => ['Downloads', ['%export%', 'settings/backup%']],
    'signin' => ['Sign-ins', ['login']],
];

const ACTIVITY_ROLES = ['super-admin' => 'super admin', 'admin' => 'admin', 'staffs' => 'teacher', 'parent' => 'parent', 'student' => 'student'];

if (!function_exists('activity_lines')) {
    // ------------------------------------------------------------ nothing secret

    /** Passwords, PINs, tokens, card and account numbers never show, also not in lines written long ago. */
    function activity_safe(string $text): string
    {
        // "password=abc", "new_pin=1234", "api_key=...": all up to the next field, as a password can have a comma
        $value = '\s*=(?:(?!,\s*[A-Za-z_][\w-]*(?:\[\d+\]|(?: file)?=)).)*';
        $text = preg_replace('/\b([\w\[\]-]*(?:pass(?:word|code|wd)?|pwd|csrf|token|secret|otp|cvv|iban|signature|api_?key|auth(?!or))(?<!pass(?=port))[\w\[\]-]*|[\w-]*_key)' . $value . '/is', '$1=hidden', $text);
        $text = preg_replace('/\b((?:[\w-]*_)?pins?(?:_[\w-]*)?|card[\w-]*)' . $value . '/is', '$1=hidden', $text);
        $text = preg_replace('/\b([A-Za-z]*[a-z]P(?:in|IN)s?)' . $value . '/s', '$1=hidden', $text);
        // in a sentence: "Your PIN is 4821", "password: Abc123", "PIN for Ada: 4821", "login code 482190"
        $text = preg_replace('/\b(password|passcode)"?\s*[:=]?\s*"(?!hidden")[^"]*"/iu', '$1 hidden', $text);
        $text = preg_replace('/\b(password|passcode|pin|pin code|otp|token)(\s*(?::|=)\s*|\s+(?:is|was)\s+(?:now\s+)?|\s+(?=\d{4,}\b))(?!hidden|made|sent)\S+/iu', '$1 hidden', $text);
        $text = preg_replace('/\b(pins?|otp|(?:login|sign-in|verification|security|access) code)\b([^\d,;#]{0,60})(?<!\d)\d{4,8}\b(?:\s*,\s*\d{4,8}\b)*/iu', '$1$2hidden', $text);
        // account numbers: only the last four digits. A number inside a reference (RMS_1791552589_5F) is no account.
        $text = preg_replace_callback('/\b((?:[\w-]*(?:account|acct|nuban)[\w-]*)\s*[=:]\s*)([\d][\d\s-]{5,}\d)/i', static fn($m) => $m[1] . activity_end($m[2]), $text);
        return preg_replace_callback('/(?<![\w.#+])(?<!amount=|seen=)(?:\d{10}|\d{12,19}|\d{4}(?:[ -]\d{4}){2,3})(?!\w)/', static fn($m) => activity_end($m[0]), $text) ?? '';
    }

    function activity_end(string $number): string
    {
        return 'ending ' . substr(preg_replace('/\D/', '', $number), -4);
    }

    // ------------------------------------------------------------ what was sent

    /** "action=save, class_id=3, on[60]" -> ['action' => 'save', 'class_id' => '3', 'on' => 60]. Empty for a line in words. */
    function activity_fields(string $summary): array
    {
        $out = [];
        if (!preg_match_all('/(?:^|, | )([A-Za-z_][\w-]*)(?:\[(\d+)\]|( file)?=)/', $summary, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) || $m[0][0][1] !== 0) {
            return [];
        }
        // "staff=5 amount=200": a space parts the fields only in lines without commas
        $comma = strpos($summary, ', ') !== false;
        $m = array_values(array_filter($m, static fn($x) => $x[0][1] === 0 || !$comma || $x[0][0][0] === ','));
        foreach ($m as $i => $x) {
            if (isset($out[$x[1][0]])) { // "class_id=5" typed inside a message is not the field
                continue;
            }
            $from = $x[0][1] + strlen($x[0][0]);
            $to = isset($m[$i + 1]) ? $m[$i + 1][0][1] : strlen($summary);
            $out[$x[1][0]] = isset($x[2]) && $x[2][0] !== '' && $x[2][1] >= 0 ? (int) $x[2][0] : trim(substr($summary, $from, $to - $from));
        }
        return $out;
    }

    // ------------------------------------------------------------ names for numbers

    /**
     * Which fields hold the number of what. 'id' is only read for the pages that say so.
     * @return array kind => id, of one line
     */
    function activity_ids(array $f, ?string $id = null): array
    {
        $keys = ['student' => ['student_id', 'studentId', 'student'], 'class' => ['class_id', 'class', 'to_class'], 'subject' => ['subject_id', 'subject'],
            'staff' => ['staff_id', 'teacher_id', 'teacher', 'staff', 'user_id'], 'parent' => ['parent_id', 'parent'], 'assessment' => ['assessment_id'],
            'loan' => ['loan', 'loan_id'], 'leave' => ['leave', 'leave_id'], 'ticket' => ['ticket_id'], 'ref' => ['ref']];
        $out = [];
        foreach ($keys as $kind => $names) {
            foreach ($names as $k) {
                $v = $f[$k] ?? null;
                if (is_string($v) && ($kind === 'ref' ? $v !== '' : ctype_digit($v) && strlen($v) < 10 && (int) $v > 0)) {
                    $out[$kind] = $v;
                    break;
                }
            }
        }
        if ($id !== null && !isset($out[$id]) && isset($f['id']) && is_string($f['id']) && ctype_digit($f['id']) && strlen($f['id']) < 10) {
            $out[$id] = $f['id'];
        }
        return $out;
    }

    /** Looks up all names of a page of lines at once. $want: kind => [id => true]. A thing that is gone has no name. */
    function activity_names(PDO $pdo, array $want): array
    {
        $person = static fn(string $a, string $b) => "TRIM(CONCAT(COALESCE($a, ''), ' ', COALESCE($b, '')))";
        $sql = [
            'student' => "SELECT id, {$person('firstName', 'lastName')} FROM students WHERE id IN (?)",
            'class' => 'SELECT id, class FROM classes WHERE id IN (?)',
            'subject' => 'SELECT id, subject FROM subjects WHERE id IN (?)',
            'staff' => "SELECT id, {$person('first_name', 'last_name')} FROM staffs WHERE id IN (?)",
            'parent' => "SELECT id, {$person('firstName', 'lastName')} FROM parents WHERE id IN (?)",
            'assessment' => 'SELECT assessment_id, assessment_type FROM assessment_types WHERE assessment_id IN (?)',
            'loan' => "SELECT l.id, {$person('s.first_name', 's.last_name')} FROM staff_loans l INNER JOIN staffs s ON s.id = l.staff_id WHERE l.id IN (?)",
            'leave' => "SELECT l.id, {$person('s.first_name', 's.last_name')} FROM leave_applications l INNER JOIN staffs s ON s.id = l.staff_id WHERE l.id IN (?)",
            'ticket' => 'SELECT id, subject FROM support_tickets WHERE id IN (?)',
            'ref' => "SELECT ref, {$person('student_firstName', 'student_lastName')} FROM applications WHERE ref IN (?)",
            'owner' => "SELECT id, {$person('first_name', 'last_name')} FROM super_admin WHERE id IN (?)",
            'bursar' => "SELECT id, 1 FROM super_admin WHERE type = 'bursar' AND id IN (?)",
        ];
        $out = [];
        foreach ($want as $kind => $ids) {
            $out[$kind] = [];
            foreach (array_chunk(array_keys($ids), 500) as $some) {
                try {
                    $st = $pdo->prepare(str_replace('?', implode(',', array_fill(0, count($some), '?')), $sql[$kind]));
                    $st->execute(array_map('strval', $some));
                    $out[$kind] += array_filter(array_map('trim', array_map('strval', $st->fetchAll(PDO::FETCH_KEY_PAIR))), static fn($n) => $n !== '');
                } catch (Throwable $e) {
                    error_log('activity_names ' . $kind . ': ' . $e->getMessage()); // a school without that table: the line goes without the name
                }
            }
        }
        return $out;
    }

    // ------------------------------------------------------------ the words

    /**
     * What a sent form of a page means: [words for one, words for several ({n}), what 'id' is, what is said after the colon].
     * After the colon: 'student', 'class', 'subject', 'staff', 'parent', 'term', 'date', 'ref', or a field in quotes ('"title').
     * A page with actions has "page:action".
     */
    function activity_page_words(): array
    {
        static $w = null;
        return $w ?? $w = [
            'save-marks' => ['changed a mark', 'changed {n} marks', null, ['student', 'subject', 'class', 'term']],
            'save-student-marks' => ['changed a mark', 'changed {n} marks', null, ['student', 'subject', 'class', 'term']],
            'update-result-remarks' => ['wrote a remark', 'wrote {n} remarks', null, ['student', 'class', 'term']],
            'update-result-info' => ['changed the result details of a student', 'changed the result details of students {n} times', null, ['student', 'class', 'term']],
            'mark_attendance:clear_day' => ['cleared the attendance of a day', '', null, ['class', 'date']], 'academics/mark_attendance' => ['marked attendance', 'marked attendance {n} times', null, ['class', 'date', 'pupils']],
            'hr/save-attendance' => ['marked staff attendance', 'marked staff attendance {n} times', null, ['staff', 'date']],
            'hr/attendance-import' => ['used the import of staff attendance', '', null, []], 'attendance-import:save' => ['imported staff attendance', '', null, []],
            'admit' => ['admitted a student', 'admitted {n} students', null, ['"firstName', '"first_name', 'class']],
            'grant-admission' => ['admitted a student', 'admitted {n} students', null, ['"name', 'class']],
            'change_application_status' => ['changed an application', 'changed {n} applications', null, ['ref', 'to']],
            'application-interview' => ['changed the interview day of an application', '', null, ['ref']],
            'application-photo' => ['used the passport photo of an application', '', null, ['ref']],
            'update-student-info' => ['changed the details of a student', 'changed the details of students {n} times', 'student', ['student', '"firstName', '"lastName']],
            'switch_student_status' => ['turned a student on or off', 'turned students on or off {n} times', 'student', ['student']],
            'delete-student' => ['deleted a student for good', 'deleted {n} students for good', 'student', ['student']],
            'student' => ['opened the page of a student', 'opened the page of a student {n} times', 'student', ['student', '"admission_no']],
            'edit_student' => ['opened the details of a student', 'opened the details of a student {n} times', 'student', ['student', '"admission_no']],
            'parent' => ['opened the page of a parent', 'opened the page of a parent {n} times', 'parent', ['parent']],
            'manage_parents' => ['opened the parents of a student', '', 'student', ['student', '"admission_no']],
            'add_student_parent' => ['opened Link a parent', '', null, ['student']],
            'class_management' => ['opened Class Management', '', null, ['class']],
            'students' => ['opened the list of students', '', null, ['class']],
            'register_parent' => ['added a parent', 'added {n} parents', null, ['"firstName', '"lastName']],
            'edit_parent' => ['changed the details of a parent', 'changed the details of parents {n} times', 'parent', ['parent']],
            'proccess_link' => ['linked a parent to a student', 'linked parents to students {n} times', null, ['parent', 'student']],
            'link-student' => ['linked a parent to a student', 'linked parents to students {n} times', null, ['parent', 'student']],
            'unlink-student' => ['unlinked a parent from a student', 'unlinked parents from students {n} times', 'student', ['parent', 'student']],
            'class_update' => ['moved students to a class', '', null, ['class']],
            'promotion' => ['used Promote Students', '', null, []], 'promotion:promote' => ['promoted students', '', null, []], 'promotion:undo' => ['undid a promotion', '', null, []], 'promotion:preview' => ['looked at a promotion before doing it', '', null, []],
            'import-students' => ['used Import Students', '', null, ['class']], 'import-students:confirm' => ['imported students', '', null, ['class']], 'student-imports' => ['used Past Imports', '', null, []],
            'resources/upload' => ['added learning material', 'added learning material {n} times', null, ['"name', '"title']], 'lms/upload' => ['added learning material', 'added learning material {n} times', null, ['"name', '"title']],
            'upload' => ['uploaded a picture', 'uploaded {n} pictures', null, ['student']],
            'add_class' => ['added a class', 'added {n} classes', null, ['"class', '"class_name']], 'edit_class' => ['changed the name of a class', '', 'class', ['class']], 'remove_class' => ['removed a class', 'removed {n} classes', 'class', ['class']],
            'add_subject' => ['added a subject', 'added {n} subjects', null, ['"subject', 'class']], 'edit_subject' => ['changed the name of a subject', '', 'subject', ['subject']], 'remove_subject' => ['removed a subject', 'removed {n} subjects', 'subject', ['subject']],
            'add_section' => ['added a section', '', null, ['"section']], 'add_section:delete' => ['deleted a section', '', null, []], 'add_section:rename' => ['changed the name of a section', '', null, ['"section']],
            'group-actions:delete' => ['deleted a student group', '', null, []], 'group-actions:save' => ['saved a student group', '', null, ['"group']],
            'assign_class_teacher' => ['chose a class teacher', 'chose {n} class teachers', null, ['staff', 'class']], 'force_assign_class_teacher' => ['changed a class teacher', 'changed {n} class teachers', null, ['staff', 'class']], 'remove_class_teacher' => ['removed a class teacher', 'removed {n} class teachers', null, ['staff', 'class']],
            'assign_subject_form' => ['chose a subject teacher', 'chose {n} subject teachers', null, ['staff', 'subject', 'class']], 'force_assign_subject_teacher' => ['changed a subject teacher', 'changed {n} subject teachers', null, ['staff', 'subject', 'class']], 'remove_subject_teacher' => ['removed a subject teacher', 'removed {n} subject teachers', null, ['staff', 'subject']],
            'timetable:slot_save' => ['changed a lesson in the timetable', 'changed {n} lessons in the timetable', null, ['subject', 'class', 'staff']], 'timetable:slot_clear' => ['took a lesson out of the timetable', 'took {n} lessons out of the timetable', null, ['class']],
            'timetable:copy_class' => ['copied the timetable of another class', '', null, ['class']], 'timetable:period_save' => ['changed a period of the school day', 'changed {n} periods of the school day', null, ['"label']], 'timetable:period_delete' => ['deleted a period of the school day', '', null, []],
            'send-message' => ['sent a message', 'sent {n} messages', null, ['audience', '"subject']], 'message-parent' => ['wrote to a parent', 'wrote to parents {n} times', null, ['parent', '"subject']], 'message-class' => ['wrote to the parents of a class', 'wrote to parents {n} times', null, ['class', '"subject']],
            'support-tickets' => ['changed a help request', 'changed help requests {n} times', 'ticket', ['ticket']], 'support-tickets:reply' => ['answered a help request', 'answered {n} help requests', 'ticket', ['ticket']], 'support-tickets:delete' => ['deleted a help request', '', null, []],
            'student-messages' => ['wrote to a student or a class', 'wrote to students {n} times', null, []],
            'templates' => ['changed the message templates', '', null, ['"title']],
            'add-notice' => ['posted a notice', 'posted {n} notices', null, ['"subject', '"title']], 'add-notice:edit' => ['changed a notice', 'changed notices {n} times', null, ['"subject', '"title']], 'delete-notice' => ['deleted a notice', 'deleted {n} notices', null, []],
            'calendar:add_event' => ['added an event to the calendar', 'added {n} events to the calendar', null, ['"title']], 'calendar:update_event' => ['changed an event in the calendar', 'changed {n} events in the calendar', null, ['"title']], 'calendar:delete_event' => ['deleted an event from the calendar', '', null, []],
            'fee-payment' => ['used Payments and discounts', '', null, ['student']], 'family-payment' => ['used Family Payment', '', null, ['parent']], 'family-receipt' => ['used a family receipt', '', null, []], 'service-payment' => ['used payments of a school service', '', null, []],
            'debtors' => ['used the list of debtors', '', null, []], 'payment-slips' => ['checked a payment slip', 'checked {n} payment slips', null, []], 'invoice' => ['opened an invoice', '', null, []], 'update-invoice-status' => ['opened an invoice', 'opened {n} invoices', null, []],
            'change_invoice_status' => ['changed an invoice', 'changed {n} invoices', null, []], 'invoice-reminder' => ['sent a fee reminder', 'sent {n} fee reminders', null, []], 'cancel-invoice' => ['used Cancel invoices', '', null, []], 'create-invoices' => ['used Create Invoices', '', null, ['class', 'term']], 'bill-students' => ['used Bill Students', '', null, []],
            'membership-page:remove' => ['took a student out of a school service', '', null, []], 'membership-page:set_status' => ['changed a payment of a school service', '', null, []], 'membership-page' => ['added a student to a school service', '', null, ['student']],
            'hostel-membership:checkout' => ['checked a student out of the hostel', 'checked {n} students out of the hostel', null, []], 'hostel-membership:charge' => ['used Create hostel invoices', '', null, []], 'hostel-membership' => ['checked a student in to the hostel', 'checked {n} students in to the hostel', null, ['student']],
            'hostel' => ['changed the hostels', '', null, ['"hostel_name']], 'room-types' => ['changed the hostel rooms', '', null, ['"room_number']], 'vehicles' => ['changed the vehicles', '', null, ['"plate_number']], 'drivers' => ['changed the drivers', '', null, ['"first_name', '"last_name']],
            'expenses' => ['changed the expenses', '', null, []], 'add-expense' => ['saved an expense', 'saved {n} expenses', null, ['"description']], 'delete-expense' => ['deleted an expense', '', null, []], 'other-income-save' => ['saved other income', '', null, ['"description']], 'money-categories' => ['changed the money categories', '', null, ['"name']],
            'save-staff' => ['saved a staff member', 'saved {n} staff members', 'staff', ['staff', '"first_name', '"last_name']], 'staff-login' => ['changed the sign-in of a staff member', '', 'staff', ['staff']], 'staff-files' => ['changed the files of a staff member', '', null, ['staff']],
            'add-penalty' => ['gave a penalty', 'gave {n} penalties', null, ['staff', 'date']], 'update-penalty' => ['changed a penalty', '', null, ['staff']], 'delete-penalty' => ['deleted a penalty', 'deleted {n} penalties', null, []], 'resolve-penalty' => ['marked a penalty settled', 'marked {n} penalties settled', null, []],
            'change-request-status' => ['answered a leave request', 'answered {n} leave requests', 'leave', ['leave']], 'leave-application' => ['used Leave Applications', '', 'leave', ['staff', 'leave']], 'submit_leave' => ['asked for leave', '', null, []], 'cancel_leave' => ['took back a leave request', '', null, []], 'apply-leave' => ['entered leave for a staff member', '', null, ['staff']],
            'loans' => ['used Loans and advances', '', 'loan', ['staff', 'loan']], 'payroll' => ['used Payroll', '', null, ['"month']], 'payroll-settings' => ['changed the payroll settings', '', null, []], 'salary-structure' => ['changed a salary', '', null, ['staff']], 'salary-structure:add_item' => ['added a pay item', '', null, ['"name']], 'salary-structure:edit_item' => ['changed a pay item', '', null, ['"name']], 'save-fingerprint' => ['saved a fingerprint number', '', null, ['staff']],
            'assessment-types' => ['changed the assessment types', '', null, ['"name', '"assessment_type', 'class']], 'assessment-types:delete' => ['deleted an assessment type', '', null, []], 'question-bank' => ['saved a question in the question bank', 'saved {n} questions in the question bank', null, []], 'question-bank:delete' => ['deleted a question from the question bank', '', null, []],
            'release-results' => ['changed which results parents see', '', null, []], 'grading' => ['changed the grading', '', null, []], 'result-format-edit' => ['changed a report card format', '', null, ['"name']], 'result-formats' => ['changed the report card formats', '', null, []],
            'add_product' => ['added a product to the shop', 'added {n} products to the shop', null, ['"product_name', '"name']], 'update_product' => ['changed a product of the shop', '', null, ['"product_name', '"name']], 'delete_product' => ['deleted a product from the shop', '', null, []], 'update_status' => ['changed a shop order', 'changed {n} shop orders', null, []], 'update_payment' => ['changed the payment of a shop order', '', null, []], 'send-receipt' => ['sent a shop receipt', '', null, []],
            'edit_profile' => ['changed their own details', '', null, []], 'profile/settings' => ['changed their own account', '', null, []], 'profile/index' => ['changed their own account', '', null, []], 'request_reason' => ['asked a staff member for a reason', '', null, ['staff']],
            'settings/index' => ['changed the school settings', '', null, []], 'sessions' => ['changed the academic years', '', null, ['"session', '"name']], 'sessions:delete' => ['deleted an academic year', '', null, []], 'next-term' => ['used Start next term', '', null, []], 'next-term:dates' => ['changed the term dates', '', null, []], 'logo' => ['changed the school logo', '', null, []],
            'permissions' => ['changed who may do what', '', null, []], 'permissions:admin_status' => ['turned a super admin on or off', '', null, []], 'permissions:admin_password' => ['gave a super admin a new password', '', null, []], 'permissions:add_admin' => ['added a super admin', '', null, ['"first_name', '"last_name']], 'permissions:staff_access' => ['changed what a staff member may open', '', 'staff', ['staff']], 'permissions:admin_portal_perms' => ['changed what admins may do', '', null, []],
            'notifications' => ['changed the notifications', '', null, []], 'appearance' => ['changed the look and colours', '', null, []], 'messaging' => ['used the SMS and WhatsApp settings', '', null, []], 'settings/results' => ['changed the settings for results', '', null, []], 'settings/ai' => ['changed the AI settings', '', null, []], 'ai:test' => ['tried AI drafting', '', null, []], 'db-update' => ['used Database update', '', null, []], 'settings/student-portal' => ['changed the settings of the student portal', '', null, []], 'settings/online-classes' => ['changed the settings of online classes', '', null, []], 'settings/admissions' => ['changed the admission settings', '', null, []], 'email-design' => ['changed the design of emails', '', null, []], 'email-design:test' => ['sent a sample email', '', null, []],
            'settings/lesson-notes' => ['changed the settings for lesson notes', '', null, []], 'lesson-library:lib_use' => ['used a ready-made lesson note', 'used {n} ready-made lesson notes', null, ['subject']], 'lesson-library:lib_term' => ['made drafts from the ready-made lesson notes', '', null, ['subject', 'term']], 'lesson-library:lib_choose' => ['chose the ready-made lesson notes for a subject', '', null, ['subject']],
            'lesson-notes' => ['used Lesson notes', '', null, ['subject', '"topic']], 'assignments' => ['used Assignments', '', null, ['"title']], 'materials' => ['changed the learning materials', '', null, ['"title', '"name']], 'scheme' => ['changed a scheme of work', '', null, ['subject']], 'print' => ['printed results', 'printed results {n} times', null, ['student', 'class', 'term']],
            'staff' => ['opened the page of a staff member', '', 'staff', ['staff']], 'edit_staff' => ['opened the details of a staff member', '', 'staff', ['staff']],
            'student-assessment' => ['opened the marks of a student', '', null, ['student', 'class']], 'past-student-assessment' => ['opened old marks of a student', '', null, ['student', 'class']], 'subject-assessment' => ['opened the marks of a subject', '', 'subject', ['subject', 'class']], 'past-subject-assessment' => ['opened old marks of a subject', '', 'subject', ['subject', 'class']], 'student-remark' => ['opened the remarks of a student', '', null, ['student', 'class']], 'past-students' => ['opened old marks', '', null, ['class']], 'past-subjects' => ['opened old marks', '', null, ['class']],
        ];
    }

    /** Names given to activity_log() that do not read well by the rule in activity_action_words(). */
    function activity_named_words(): array
    {
        return [
            'Signed in' => ['signed in', 'signed in {n} times'], 'Sign-in failed' => ['Someone could not sign in', 'Someone could not sign in, {n} times'],
            'Fee payment recorded' => ['recorded a payment', 'recorded {n} payments'], 'Fee payment voided' => ['cancelled a payment', 'cancelled {n} payments'], 'Fee discount given' => ['gave a discount', 'gave {n} discounts'],
            'Fee extra charge added' => ['added an extra charge', 'added {n} extra charges'], 'Family payment recorded' => ['recorded a payment for a family', 'recorded payments for families {n} times'], 'Family payment cancelled' => ['cancelled a payment of a family', 'cancelled payments of families {n} times'],
            'Service payment recorded' => ['recorded a payment for a school service', 'recorded {n} payments for school services'], 'Service payment cancelled' => ['cancelled a payment for a school service', 'cancelled {n} payments for school services'],
            'Fee reminder sent' => ['sent a fee reminder', 'sent {n} fee reminders'], 'Fee reminders sent' => ['sent fee reminders', 'sent fee reminders {n} times'], 'Invoice put back' => ['put back a cancelled invoice', 'put back {n} cancelled invoices'],
            'Students billed' => ['billed students', 'billed students {n} times'], 'Payment slip accepted' => ['accepted a payment slip', 'accepted {n} payment slips'], 'Payment slip not accepted' => ['did not accept a payment slip', 'did not accept {n} payment slips'],
            'Mark removed' => ['removed a mark', 'removed {n} marks'], 'Mark of a past term changed' => ['changed a mark of a past term', 'changed {n} marks of a past term'], 'Class remarks saved' => ['wrote result remarks', 'wrote result remarks {n} times'],
            'Marks reminder sent' => ['reminded teachers of missing marks', ''], 'Grading changed' => ['changed the grading', ''], 'Grading of a past term changed' => ['changed the grading of a past term', ''], 'Current term changed' => ['changed the current term', ''],
            'Moved to another class' => ['moved students to another class', ''], 'Parent changed own details' => ['changed their own details', ''], 'Parent changed own email address' => ['changed their own email address', ''], 'Own bank details changed' => ['changed their own bank details', ''],
            'Parent asked to link a child' => ['asked to link a child', 'asked to link {n} children'], 'Parent request accepted' => ['accepted the request of a parent', 'accepted {n} requests of parents'], 'Parent request declined' => ['declined the request of a parent', 'declined {n} requests of parents'],
            'Parent given a new password' => ['gave a parent a new password', 'gave parents a new password {n} times'], 'Parent sign-in slips made' => ['made sign-in slips for parents', ''], 'Parent sign-in details sent' => ['sent sign-in details to parents', 'sent sign-in details to parents {n} times'],
            'Reset staff password' => ['gave a staff member a new password', 'gave staff members a new password {n} times'], 'Student PIN made' => ['made a new PIN for a student', 'made new PINs for students {n} times'], 'Student PINs made' => ['made PINs for students', ''],
            'Exported' => ['downloaded a list', 'downloaded {n} lists'], 'Backup downloaded' => ['downloaded a backup of the database', 'downloaded {n} backups of the database'], 'Exported attendance summary' => ['downloaded the attendance summary', ''], 'Exported leave balances' => ['downloaded the leave balances', ''],
            'Imported fingerprint log' => ['imported the fingerprint log', ''], 'Fingerprint sync' => ['read attendance from the fingerprint machine', ''], 'Payroll prepared' => ['prepared the payroll', ''], 'Payroll discarded' => ['threw away an unpaid payroll', ''], 'Payroll paid' => ['marked salaries as paid', ''], 'Payment undone' => ['set a paid salary back to unpaid', ''],
            'Salaries in School Expenses' => ['wrote the salaries in School Expenses', ''], 'Salary changed' => ['changed a salary', 'changed {n} salaries'], 'Leave filed' => ['entered leave for a staff member', ''],
            'Leave approved' => ['approved a leave request', 'approved {n} leave requests'], 'Leave rejected' => ['rejected a leave request', 'rejected {n} leave requests'], 'Leave cancelled' => ['cancelled a leave request', 'cancelled {n} leave requests'],
            'Passport photo used as picture' => ['used the passport photo of an application as the picture of the student', ''], 'Notice sent again' => ['sent a notice again', ''], 'Promotion undone' => ['undid a promotion', ''], 'Student import undone' => ['took back an import of students', ''], 'Published' => ['published a report card format', ''], 'Message sent to students' => ['wrote to students', 'wrote to students {n} times'], 'Read a student conversation' => ['read the messages between a student and a teacher', ''],
            'Service sign-up cancelled' => ['cancelled a sign-up for a school service', ''], 'Order payment changed' => ['changed the payment of a shop order', 'changed the payment of shop orders {n} times'], 'Test email' => ['sent a test email', 'sent {n} test emails'], 'Set-up guide hidden' => ['hid the set-up guide', ''],
            'Look & colours changed' => ['changed the look and colours', ''], 'Ready-made notes setting' => ['changed the settings for lesson notes', ''], 'Online classes turned on' => ['turned online classes on', ''], 'Online classes turned off' => ['turned online classes off', ''], 'Acceptance letter set back to the usual words' => ['set the acceptance letter back to the usual words', ''],
            'Online test marked' => ['marked an online test', 'marked online tests {n} times'], 'Online test copied to marks' => ['copied online test scores to C.A. marks', ''], 'Term dates saved' => ['saved the term dates', ''], 'Material added' => ['added learning material', 'added learning material {n} times'],
        ];
    }

    /** "Library book lent" -> "lent a library book"; "Copied fees to classes" stays as it is, with a small letter. */
    function activity_action_words(string $action): string
    {
        $action = trim($action);
        if (preg_match('/^(.+?) (added|changed|deleted|removed|opened|closed|reopened|lent|returned|hidden|shown|made|set|cancelled|recorded|accepted|declined|created|saved|downloaded|sent|imported|turned on|turned off|converted to JPG|copied|given)$/u', $action, $m) && !preg_match('/[:.]/', $m[1])) {
            $thing = preg_match('/^(PIN|SMS|AI|C\.A)/', $m[1]) ? $m[1] : mb_strtolower(mb_substr($m[1], 0, 1)) . mb_substr($m[1], 1);
            $verb = ['hidden' => 'hid', 'shown' => 'showed again', 'given' => 'gave', 'converted to JPG' => 'converted to JPG:'][$m[2]] ?? $m[2];
            $many = preg_match('/(s|[^aeiou]ies|income|people)$/i', $thing) && !preg_match('/(ss|status|bus)$/i', $thing);
            return $verb . ' ' . ($many ? '' : activity_a($thing) . ' ') . $thing;
        }
        return mb_strtolower(mb_substr($action, 0, 1)) . mb_substr($action, 1);
    }

    function activity_a(string $thing): string
    {
        return preg_match('/^([aeio]|umb|unp|und)/i', $thing) && !preg_match('/^one/i', $thing) ? 'an' : 'a';
    }

    /** A page nobody wrote words for: "add-leave-category" -> "added a leave category", else "used the page "..."". */
    function activity_file_words(string $page, string $do): string
    {
        $done = ['add' => 'added', 'new' => 'added', 'create' => 'made', 'register' => 'added', 'save' => 'saved', 'edit' => 'changed', 'update' => 'changed', 'change' => 'changed', 'switch' => 'changed', 'set' => 'set', 'remove' => 'removed',
            'delete' => 'deleted', 'assign' => 'chose', 'unlink' => 'unlinked', 'link' => 'linked', 'send' => 'sent', 'upload' => 'uploaded', 'import' => 'imported', 'export' => 'downloaded', 'download' => 'downloaded', 'cancel' => 'cancelled', 'generate' => 'made', 'mark' => 'marked',
            'reset' => 'reset', 'submit' => 'sent in', 'copy' => 'copied', 'print' => 'printed', 'approve' => 'approved', 'reject' => 'rejected', 'release' => 'released', 'open' => 'opened', 'close' => 'closed', 'move' => 'moved', 'publish' => 'published', 'hide' => 'hid', 'show' => 'showed', 'restore' => 'restored'];
        $words = preg_split('/[-_\s]+/', strtolower(basename($page, '.php')), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) > 1 && isset($done[$words[0]])) {
            $thing = implode(' ', array_slice($words, 1));
            return $done[$words[0]] . ' ' . (preg_match('/s$/', $thing) && !preg_match('/(ss|status)$/', $thing) ? '' : activity_a($thing) . ' ') . $thing;
        }
        $first = preg_split('/[-_]/', strtolower($do))[0];
        $label = activity_page_label($page);
        return isset($done[$first]) ? $done[$first] . ' something on the page "' . $label . '"' : 'used the page "' . $label . '"';
    }

    /** The name of a page as the menu has it. */
    function activity_page_label(string $page): string
    {
        static $menu = null;
        if ($menu === null) {
            $menu = [];
            foreach (function_exists('ui_nav') ? (ui_nav()['modules'] ?? []) : [] as $m) {
                foreach ($m['menu'] as $i) {
                    foreach (!empty($i['children']) ? $i['children'] : [$i] as $x) {
                        if (isset($x['href'])) {
                            $menu[$x['href']] = ($x['label'] ?? '') === 'Dashboard' ? ($m['label'] ?? '') : (string) $x['label'];
                        }
                    }
                }
            }
        }
        $file = basename($page, '.php');
        return $menu[$page] ?? ucfirst(str_replace(['-', '_'], ' ', $file === 'index' && strpos($page, '/') ? basename(dirname($page)) : $file));
    }

    // ------------------------------------------------------------ one row

    /**
     * One row of the log, taken apart: what was done (one, many), what it was about and what is the same for lines that can be folded.
     * The numbers of students, classes and so on are looked up later, all at once.
     */
    function activity_read(array $r): array
    {
        $action = trim((string) $r['action']);
        $page = (string) $r['page'];
        $summary = trim((string) ($r['summary'] ?? ''));
        $form = $action === 'Form submitted';
        $f = activity_fields($summary);
        $refused = ($form && $r['status'] !== null && (int) $r['status'] >= 400) || strncmp($summary, 'result=not saved, ', 18) === 0;
        $x = ['form' => $form, 'fields' => $f, 'refused' => $refused, 'parts' => [], 'text' => '', 'one' => '', 'many' => '', 'ids' => []];

        if ($form || (in_array($action, ['create', 'update', 'delete'], true) && $f)) {
            $path = preg_replace('/\.php$/', '', $page);
            $do = '';
            foreach (['action', 'do', 'ln_action', 'asg_action', 'lms_action'] as $k) {
                if (is_string($f[$k] ?? null) && $f[$k] !== '') {
                    $do = $f[$k];
                    break;
                }
            }
            $words = activity_page_words();
            $file = basename($path);
            if (preg_match('/^(breakfast|lunch|shuttle|iep|shadow)-membership$/', $file)) { // five pages, one form
                $file = 'membership-page';
            } elseif ($file === 'add-notice' && !empty($f['id'])) { // the same form changes one that is there
                $do = 'edit';
            }
            $w = $words["$file:$do"] ?? $words[$path] ?? null;
            // a page that is known only for some of its actions, or whose words are about another thing than this action
            $w = $w ?? ($do === '' || !preg_match('/^(delete|remove|discard|clear)/', $do) || preg_match('/^(delete|remove)[-_]/', $file) ? ($words[$file] ?? null) : null);
            if ($w) {
                [$x['one'], $x['many'], $id, $x['parts']] = $w;
            } else {
                $id = null;
                $x['one'] = activity_file_words($page, $do);
                $x['parts'] = ['student', 'staff', 'parent', 'subject', 'class', 'term', '"name', '"title'];
            }
            if ($file === 'switch_student_status' && in_array($f['status'] ?? '', ['0', '1'], true)) {
                $w = $f['status'] === '1' ? 'enabled' : 'disabled';
                [$x['one'], $x['many'], $x['parts']] = ["$w a student", "$w {n} students", ['student']];
            }
            $x['ids'] = activity_ids($f, $id);
            return $x;
        }
        if (in_array($action, ['create', 'update', 'delete'], true)) { // the summary is the sentence
            $x['one'] = $summary === '' ? activity_file_words($page, $action) : mb_strtolower(mb_substr($summary, 0, 1)) . mb_substr($summary, 1);
            return $x;
        }
        static $cut = null; // the log keeps 40 letters of a name
        $cut = $cut ?? array_combine(array_map(static fn($k) => mb_substr($k, 0, 40), array_keys(activity_named_words())), activity_named_words());
        $named = $cut[$action] ?? null;
        if (is_string($f['staff'] ?? null) && preg_match('/^(\d{1,9}) (.+)$/', $f['staff'], $m)) { // "staff=5 2027-01-13 to 2027-01-14"
            [$f['staff'], $f['']] = [$m[1], $m[2]];
            $x['fields'] = $f;
        }
        $x['one'] = $named[0] ?? activity_action_words($action);
        $x['many'] = $named[1] ?? '';
        if ($action === 'Sign-in failed' || $f) {
            $x['ids'] = activity_ids($f);
            $x['parts'] = $action === 'Sign-in failed' ? ['with'] : ['student', 'staff', 'parent', 'loan', 'leave', 'subject', 'class', 'term', 'rest'];
        } else {
            $x['text'] = $summary;
        }
        return $x;
    }

    /** What stands after the colon: names in place of numbers. $folded leaves out what differs from line to line. */
    function activity_about(array $x, array $names, bool $folded): string
    {
        $f = $x['fields'];
        $name = static fn(string $k): string => isset($x['ids'][$k]) ? ($names[$k][$x['ids'][$k]] ?? '') : '';
        $out = [];
        foreach ($x['parts'] as $p) {
            if ($folded && in_array($p, ['student', 'to', 'pupils', 'ref', 'rest', 'loan', 'leave', 'ticket'], true) || $folded && $p[0] === '"') {
                continue;
            }
            if ($p[0] === '"') {
                $v = $f[substr($p, 1)] ?? '';
                $v = is_string($v) && !ctype_digit($v) ? activity_safe($v) : '';
                if ($v !== '' && in_array($p, ['"lastName', '"last_name'], true) && is_string($f[$p === '"lastName' ? 'firstName' : 'first_name'] ?? null) && $out) {
                    $out[] = array_pop($out) . ' ' . $v; // one name
                } elseif ($v !== '') {
                    $out[] = in_array($p, ['"subject', '"title', '"topic', '"description', '"group'], true) ? '"' . $v . '"' : $v;
                }
            } elseif ($p === 'term') {
                $term = ['1' => 'First Term', '2' => 'Second Term', '3' => 'Third Term'][(string) ($f['term'] ?? $f['term_id'] ?? '')] ?? '';
                $year = is_string($f['session'] ?? null) && preg_match('#^\d{4}/\d{4}$#', $f['session']) ? $f['session'] : '';
                if ($term . $year !== '') {
                    $out[] = trim("$term $year");
                }
            } elseif ($p === 'date') {
                $d = $f['attendance_date'] ?? $f['date'] ?? '';
                if (is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}/', $d) && strtotime($d)) {
                    $out[] = date('j M Y', (int) strtotime($d));
                }
            } elseif ($p === 'pupils') {
                if (is_int($f['attendance'] ?? null)) {
                    $out[] = $f['attendance'] . ($f['attendance'] === 1 ? ' pupil' : ' pupils');
                }
            } elseif ($p === 'to') {
                if (is_string($f['status'] ?? null) && $f['status'] !== '') {
                    $out[] = 'now ' . $f['status'];
                }
            } elseif ($p === 'audience') {
                $to = ['parents' => 'parents', 'teachers' => 'teachers', 'staff' => 'staff', 'students' => 'students', 'admins' => 'admins'][$f['audience'] ?? ''] ?? '';
                if ($to !== '') {
                    $out[] = ($f['whom'] ?? '') === 'all' ? "all $to" : $to;
                }
            } elseif ($p === 'with') {
                $out[] = trim((string) ($f['email'] ?? $f['phone'] ?? ''));
            } elseif ($p === 'rest') { // "amount=5000", "month=2026-11"
                foreach ($f as $k => $v) {
                    if (is_string($v) && $v !== '' && !in_array($v, $x['ids'], true) && !in_array($k, ['session', 'term', 'action', 'result', 'database'], true)) {
                        $out[] = $k === 'amount' && is_numeric($v) ? "\u{20A6}" . number_format((float) $v, fmod((float) $v, 1.0) ? 2 : 0) : (in_array($k, ['list', ''], true) ? '' : str_replace('_', ' ', $k) . ' ') . activity_safe($v);
                    }
                }
            } elseif (($n = $name($p)) !== '') {
                $out[] = $p === 'ticket' ? '"' . $n . '"' : $n;
            }
        }
        // a mark: which test, and from what to what
        if (!$folded && isset($f['marks']) && is_string($f['marks']) && in_array($x['one'], ['changed a mark'], true)) {
            $mark = static fn(string $v): string => $v === '' ? 'empty' : (is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : $v);
            $out[] = trim($name('assessment') . ' ' . (is_string($f['before'] ?? null) && $f['before'] !== '' && $mark($f['before']) !== $mark($f['marks']) ? $mark($f['before']) . ' to ' : '') . $mark($f['marks']));
        }
        $text = implode(', ', array_filter($out, static fn($v) => $v !== ''));
        if ($x['text'] !== '' && !$folded) {
            $text = activity_text_names($x['text'], $names);
        }
        return $text;
    }

    /** "student #12" and "staff #5" in a line of words get their names. */
    function activity_text_names(string $text, array $names): string
    {
        return activity_safe((string) preg_replace_callback('/\b(student|staff|parent) #(\d{1,9})\b/i', static function ($m) use ($names) {
            return $names[strtolower($m[1])][$m[2]] ?? strtolower($m[1]) . ' no longer in Rinda';
        }, $text));
    }

    /** The rows of one area: [part of a WHERE, values]. */
    function activity_area_sql(string $area): array
    {
        $likes = ACTIVITY_AREAS[$area][1] ?? [];
        $sql = implode(' OR ', array_fill(0, count($likes), 'page LIKE ?')) . ($area === 'files' ? " OR action LIKE 'Export%'" : '');
        return ['(' . ($sql ?: '1 = 1') . ')', $likes];
    }

    // ------------------------------------------------------------ the lines

    /**
     * Rows of activity_log (newest first) as lines to show, newest first:
     *   who, role, words, n, rows (all rows in it), refused, first and last time.
     * Rows from the id $before up were on the page before this one; they only lend their form to a line of this page.
     * $max lines at most; 'next' in the answer is the id to go on below, null when all rows were used.
     * @return array{lines: array, next: ?int}
     */
    function activity_lines(PDO $pdo, array $rows, int $max = PHP_INT_MAX, bool $fold = true, int $before = PHP_INT_MAX): array
    {
        $rows = array_values($rows);
        foreach ($rows as &$r) { // lesson notes and homework were written as "staff"
            $r['portal'] = $r['portal'] === 'staff' ? 'staffs' : $r['portal'];
        }
        unset($r);
        $read = [];
        $want = [];
        foreach ($rows as $i => $r) {
            $x = $read[$i] = activity_read($r);
            foreach ($x['ids'] as $kind => $id) {
                $want[$kind][$id] = true;
            }
            if (preg_match_all('/\b(student|staff|parent) #(\d{1,9})\b/i', $x['text'] . ' ' . $x['one'], $m, PREG_SET_ORDER)) {
                foreach ($m as $y) {
                    $want[strtolower($y[1])][$y[2]] = true;
                }
            }
            if ((int) $r['user_id'] > 0) {
                if ($r['portal'] === 'super-admin') {
                    $want['bursar'][(int) $r['user_id']] = true;
                }
                if ((string) $r['user_name'] === '' && isset(['super-admin' => 1, 'admin' => 1, 'staffs' => 1, 'parent' => 1, 'student' => 1][$r['portal']])) {
                    $want[['super-admin' => 'owner', 'admin' => 'staff', 'staffs' => 'staff'][$r['portal']] ?? $r['portal']][(int) $r['user_id']] = true;
                }
            }
        }
        $names = activity_names($pdo, $want);

        // The form and the line its page wrote about it are one thing: the form goes to that line.
        $home = [];
        $taken = [];
        $file = static fn(string $page): string => basename($page, '.php');
        if ($fold) {
            foreach ($rows as $i => $r) {
                if (!$read[$i]['form'] || $read[$i]['refused']) {
                    continue;
                }
                for ($k = $i + 1; $k < count($rows) && $k <= $i + 8; $k++) {
                    if (strtotime($r['created_at']) - strtotime($rows[$k]['created_at']) > 3) {
                        break;
                    }
                    if ($rows[$k]['portal'] !== $r['portal'] || (int) $rows[$k]['user_id'] !== (int) $r['user_id']) {
                        continue;
                    }
                    $here = $rows[$k]['page'];
                    // the same page, or a line that names no script ("messages/compose" for messages/send-message.php)
                    if ($read[$k]['form'] || isset($taken[$k]) || !($file($here) === $file($r['page']) || (substr($here, -4) !== '.php' && $here !== 'login' && explode('/', $here)[0] === explode('/', $r['page'])[0]))) {
                        continue;
                    }
                    $home[$i] = $k;
                    $taken[$k] = true;
                    break;
                }
            }
        }

        $lines = [];
        $open = [];
        $waiting = [];
        $next = null;
        foreach ($rows as $i => $r) {
            if (isset($home[$i])) {
                $waiting[$home[$i]][] = $r;
                continue;
            }
            if ((int) $r['id'] >= $before) {
                continue;
            }
            $x = $read[$i];
            $who = (string) $r['user_name'];
            if ($who === '' && (int) $r['user_id'] > 0) {
                $who = $names[['super-admin' => 'owner', 'admin' => 'staff', 'staffs' => 'staff'][$r['portal']] ?? $r['portal']][(int) $r['user_id']] ?? '';
            }
            $time = (int) strtotime($r['created_at']);
            $about = activity_about($x, $names, true);
            $key = implode("\n", [$r['portal'], $r['user_id'], $who, $x['many'] ?: $x['one'], $x['refused'] ? 1 : 0, $x['many'] !== '' || $x['parts'] ? $about : $x['text'], $r['action'] === 'Sign-in failed' ? $r['summary'] : '']);
            // rows without words for several are one line only when they say exactly the same
            if ($x['many'] === '') {
                $key .= "\n" . activity_about($x, $names, false);
            }
            if ($fold && isset($open[$key]) && $lines[$open[$key]]['first'] - $time <= ACTIVITY_FOLD_GAP) {
                $l = &$lines[$open[$key]];
                $l['first'] = $time;
                $l['n']++;
                $l['rows'] = array_merge($l['rows'], $waiting[$i] ?? [], [$r]);
                $l['ids'] += [$i => 1];
                unset($l);
                continue;
            }
            if (count($lines) >= $max) {
                $next = (int) $r['id'] + 1;
                break;
            }
            $open[$key] = count($lines);
            $lines[] = ['who' => $who, 'portal' => (string) $r['portal'], 'role' => isset($names['bursar'][(int) $r['user_id']]) && $r['portal'] === 'super-admin' ? 'bursar' : (ACTIVITY_ROLES[$r['portal']] ?? (string) $r['portal']),
                'x' => $x, 'about' => $about, 'refused' => $x['refused'], 'signin' => $r['page'] === 'login', 'failed' => $r['action'] === 'Sign-in failed',
                'first' => $time, 'last' => $time, 'n' => 1, 'rows' => array_merge($waiting[$i] ?? [], [$r]), 'ids' => [$i => 1]];
        }
        foreach ($lines as &$l) {
            $l['n'] = activity_count($l['rows'], $l['x'], $l['n']);
            $l['words'] = activity_sentence($l, $names);
        }
        return ['lines' => $lines, 'next' => $next];
    }

    /** The same mark sent twice (a slow connection, a second thought) is one mark. */
    function activity_count(array $rows, array $x, int $n): int
    {
        if ($x['one'] !== 'changed a mark' || $n < 2) {
            return $n;
        }
        $seen = [];
        foreach ($rows as $r) {
            $f = activity_fields((string) $r['summary']);
            $seen[($f['student_id'] ?? '') . '-' . ($f['subject_id'] ?? '') . '-' . ($f['assessment_id'] ?? '')] = 1;
        }
        return count($seen);
    }

    function activity_sentence(array $l, array $names): string
    {
        $x = $l['x'];
        $several = $l['n'] > 1 && $x['many'] !== '';
        $say = $several ? str_replace('{n}', number_format($l['n']), $x['many']) : activity_text_names($x['one'], $names);
        // the same mark changed twice: the newest line tells it
        $about = $several ? $l['about'] : activity_about($x, $names, false);
        if (!$several && count($l['ids']) > 1 && $l['n'] > 1) {
            $say .= ', ' . number_format($l['n']) . ' times';
        }
        if ($l['refused']) {
            $say = 'tried, but it was not saved: ' . $say;
        }
        return $say . ($about !== '' ? ($l['refused'] ? ', ' : ': ') . $about : '');
    }
}
