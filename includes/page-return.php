<?php
/**
 * Going back to a page that was opened by sending a form.
 *
 * Browsers will not show such a page again (Back, refresh) without sending the form once more: they show
 * "Confirm Form Resubmission". Here the page gets a normal address as soon as it is open:
 *
 *  - Pages that only OPEN something (a student, a class; the list below): what was chosen is remembered in the
 *    session, and the address becomes student.php?open=<key>. Back or refresh shows the same student again.
 *  - Every other page answered to a sent form: the address becomes the plain page. Back or refresh opens it
 *    afresh and never saves a second time.
 *
 * Called by the four portals' settings.php; ui.php prints page_return_script() in <head>.
 */

if (!function_exists('page_return_begin')) {
    /**
     * Pages that only show something, with the fields that say what, and where to go when that is no longer
     * known (signed in again since). NEVER list a field that makes the page save, send or delete: what is
     * remembered is given to the page again on Back. A form with any other field is not remembered.
     */
    function page_return_list(): array
    {
        return [
            'academics/student.php' => [['admission_no'], 'students.php'],
            'academics/edit_student.php' => [['admission_no'], 'students.php'],
            'academics/students.php' => [['class_id'], 'index.php'],
            'academics/parent.php' => [['parent_id'], 'parents.php'],
            'academics/edit_parent.php' => [['parent_id'], 'parents.php'],
            'academics/link-student.php' => [['parent_id', 'parent_name'], 'parents.php'],
            'academics/message-parent.php' => [['parent_id'], 'index.php'],
            'academics/manage_parents.php' => [['id'], 'index.php'],
            'academics/add_student_parent.php' => [['id'], 'index.php'],
            'academics/class_management.php' => [['id', 'name', 'class', 'section'], 'index.php'],
            'administration/update-invoice-status.php' => [['invoice_id', 'ref'], 'invoices.php'],
            'hr/staff.php' => [['staff_id'], 'staffs.php'],
            'hr/edit_staff.php' => [['staff_id'], 'staffs.php'],
            'assessments/students.php' => [['class_id'], 'index.php'],
            'assessments/subject-assessment.php' => [['subject', 'session', 'term'], 'index.php'],
            'assessments/student-assessment.php' => [['student', 'class_id'], 'index.php'],
            'assessments/past-subject-assessment.php' => [['subject', 'session', 'term'], 'index.php'],
            'assessments/past-student-assessment.php' => [['student', 'class_id'], 'index.php'],
            'assessments/student-remark.php' => [['student'], 'index.php'],
            'assessments/print.php' => [['student'], 'compile.php'],
            'dashboard/student.php' => [['admission_no'], 'index.php'],
            'dashboard/past-results.php' => [['id'], 'index.php'],
            'dashboard/results.php' => [['id', 'session', 'term'], 'past-results.php'],
            'dashboard/invoice.php' => [['student_id'], 'invoices.php'],
        ];
    }

    function page_return_begin(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $page = implode('/', array_slice(explode('/', str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''))), -2));
        $rule = page_return_list()[$page] ?? null;
        $GLOBALS['page_return'] = null;
        if ($method === 'POST') {
            $GLOBALS['page_return'] = '';
            $sent = $_POST;
            unset($sent['csrf_token']);
            if (!$rule || !$sent || $_FILES || array_diff(array_keys($sent), $rule[0])) {
                return;
            }
            foreach ($sent as $v) {
                if (!is_string($v) || strlen($v) > 200) {
                    return;
                }
            }
            ksort($sent);
            $path = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
            /* the same choice keeps the same key, so going to and fro does not fill the session */
            $key = substr(hash_hmac('sha256', $path . json_encode($sent), (string) ($_SESSION['csrf_token'] ?? '')), 0, 20);
            $kept = is_array($_SESSION['page_return'] ?? null) ? $_SESSION['page_return'] : [];
            unset($kept[$key]);
            $kept[$key] = [$path, $sent];
            $_SESSION['page_return'] = array_slice($kept, -60, null, true);
            $GLOBALS['page_return'] = $key;
            return;
        }
        $key = $_GET['open'] ?? null;
        if ($method !== 'GET' || !$rule || !is_string($key)) {
            return;
        }
        $kept = $_SESSION['page_return'][$key] ?? null;
        if (!is_array($kept) || $kept[0] !== ($_SERVER['SCRIPT_NAME'] ?? '') || array_diff(array_keys($kept[1]), $rule[0])) {
            header('Location: ' . $rule[1]);
            exit;
        }
        unset($_GET['open'], $_REQUEST['open']);
        /* the page is told what was chosen just as the form told it */
        $_POST = $kept[1] + ['csrf_token' => (string) ($_SESSION['csrf_token'] ?? '')];
        $_REQUEST = $_POST + $_REQUEST;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    /** For <head>: gives a page that answers a sent form its normal address. Empty for all other pages. */
    function page_return_script(): string
    {
        $key = $GLOBALS['page_return'] ?? null;
        if ($key === null) {
            return '';
        }
        return '<script>(function(){try{var u=new URL(location.href);'
            . ($key !== '' ? 'u.searchParams.set("open","' . $key . '");' : '')
            . 'history.replaceState(history.state,"",u.href)}catch(e){}})()</script>' . "\n";
    }
}
