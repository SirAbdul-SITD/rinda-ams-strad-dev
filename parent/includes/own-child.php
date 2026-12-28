<?php
// Ownership checks for the parent portal: a parent may only see or act on
// the children linked to their own account (parent_student, status = 1).

if (!function_exists('parent_owns_student')) {
    /** True when $studentId is one of this parent's linked children. */
    function parent_owns_student(PDO $pdo, $parentId, $studentId): bool
    {
        $studentId = (int) $studentId;
        if ($studentId <= 0 || (int) $parentId <= 0) {
            return false;
        }
        $st = $pdo->prepare('SELECT 1 FROM parent_student WHERE parent_id = ? AND student_id = ? AND status = 1 LIMIT 1');
        $st->execute([(int) $parentId, $studentId]);
        return (bool) $st->fetchColumn();
    }
}

if (!function_exists('parent_child_by_admission')) {
    /** The student id of this parent's linked child with that admission number, or 0. */
    function parent_child_by_admission(PDO $pdo, $parentId, $admissionNo): int
    {
        $admissionNo = trim((string) $admissionNo);
        if ($admissionNo === '' || (int) $parentId <= 0) {
            return 0;
        }
        $st = $pdo->prepare('SELECT s.id FROM students s INNER JOIN parent_student p ON p.student_id = s.id
            WHERE s.admission_no = ? AND p.parent_id = ? AND p.status = 1 LIMIT 1');
        $st->execute([$admissionNo, (int) $parentId]);
        return (int) $st->fetchColumn();
    }
}

if (!function_exists('sub_quote_set')) {
    /**
     * Subscription price quotes. The subscribe-*-proccess.php handlers work
     * out the fee option and amount on the server; they keep that quote in
     * the session so the save step uses it instead of whatever amount the
     * browser sends back (a parent could otherwise edit it to pay less).
     */
    function sub_quote_set(string $type, $studentId, array $quote): void
    {
        $_SESSION['sub_quote'][$type][(int) $studentId] = $quote;
    }

    function sub_quote_get(string $type, $studentId): ?array
    {
        $q = $_SESSION['sub_quote'][$type][(int) $studentId] ?? null;
        return is_array($q) ? $q : null;
    }
}
