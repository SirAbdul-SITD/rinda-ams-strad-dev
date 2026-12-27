<?php
// Shared by compose.php and send-message.php: who each audience is.

const MESSAGE_AUDIENCES = [
    'parents'  => ['label' => 'Parents',  'singular' => 'parent'],
    'teachers' => ['label' => 'Teachers', 'singular' => 'teacher'],
    'staff'    => ['label' => 'Staff',    'singular' => 'staff member'],
    'students' => ['label' => 'Students', 'singular' => 'student'],
];

/** Teachers: staff with a teaching designation or a class/subject assigned to them. */
function message_teacher_condition(): string
{
    return "(d.designation LIKE '%teach%'
             OR s.id IN (SELECT assigned FROM subjects WHERE status = 1 AND assigned IS NOT NULL)
             OR s.id IN (SELECT teacher_id FROM assigned_subjects)
             OR s.id IN (SELECT teacher_id FROM assigned_classes))";
}

/**
 * Active recipients of an audience: [id, name, email, phone].
 * $ids limits the list to those ids (null = everyone).
 */
function message_recipients(PDO $pdo, string $audience, ?array $ids = null): array
{
    $ids = $ids === null ? null : array_values(array_filter(array_map('intval', $ids)));
    if ($ids !== null && !$ids) {
        return [];
    }
    $in = $ids === null ? '' : ' AND x.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';

    switch ($audience) {
        case 'parents':
            $sql = "SELECT x.id, CONCAT(x.firstName, ' ', x.lastName) AS name, x.email, x.phoneNumber AS phone
                    FROM parents x WHERE COALESCE(x.status, 1) = 1$in ORDER BY x.firstName, x.lastName";
            break;
        case 'students':
            $sql = "SELECT x.id, CONCAT(x.firstName, ' ', x.lastName) AS name, x.email, x.phoneNumber AS phone
                    FROM students x WHERE x.status = 1$in ORDER BY x.firstName, x.lastName";
            break;
        case 'teachers':
        case 'staff':
            $where = $audience === 'teachers' ? ' AND ' . message_teacher_condition() : '';
            $sql = "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name, s.email, s.mobile_number AS phone,
                           COALESCE(s.department_id, d.department_id) AS department_id, s.designation_id
                    FROM staffs s LEFT JOIN designations d ON d.id = s.designation_id
                    WHERE s.status = 1$where" . str_replace('x.id', 's.id', $in) . " ORDER BY s.first_name, s.last_name";
            break;
        default:
            return [];
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids ?? []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // assigned_subjects / assigned_classes may be missing on older databases
        if ($audience === 'teachers') {
            error_log('message_recipients(teachers): ' . $e->getMessage());
            $stmt = $pdo->prepare(str_replace(message_teacher_condition(), "(d.designation LIKE '%teach%')", $sql));
            $stmt->execute($ids ?? []);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        throw $e;
    }
}
