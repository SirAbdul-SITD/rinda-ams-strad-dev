<?php
/**
 * Lists where a teacher is chosen: the teachers first, everybody else below under "Other staff".
 *
 * A teacher is a member of staff who has a class or a subject now, or whose designation says so ("Class Teacher").
 * It is the rule of Messages > Teachers (message_teacher_condition), with a few more words for the designation.
 * Nobody is left out of a list: a school may still choose the librarian for a club.
 */
declare(strict_types=1);

if (!function_exists('teacher_ids')) {
    /** Ids of the teachers: [id => true]. Read once for each page. */
    function teacher_ids(PDO $pdo): array
    {
        static $ids = null;
        if ($ids !== null) {
            return $ids;
        }
        $ids = [];
        foreach ([
            "SELECT s.id FROM staffs s JOIN designations d ON d.id = s.designation_id
                WHERE d.designation LIKE '%teach%' OR d.designation LIKE '%tutor%' OR d.designation LIKE '%lecturer%' OR d.designation LIKE '%instructor%'",
            'SELECT teacher_id FROM assigned_classes',
            'SELECT teacher_id FROM assigned_subjects',
            'SELECT assigned FROM subjects WHERE status = 1 AND assigned IS NOT NULL',
        ] as $sql) {
            try {
                foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $id) {
                    $ids[(int) $id] = true;
                }
            } catch (PDOException $e) { // an old school may miss one of the tables
                error_log('teacher_ids: ' . $e->getMessage());
            }
        }
        unset($ids[0]);
        return $ids;
    }

    /**
     * Splits a list [staff id => anything] in two, each in the order it had: [teachers, others].
     * When the school has only one kind, all are in the first list and no heading is needed.
     */
    function teacher_split(PDO $pdo, array $staff): array
    {
        $teachers = array_intersect_key($staff, teacher_ids($pdo));
        return $teachers ? [$teachers, array_diff_key($staff, $teachers)] : [$staff, []];
    }

    /** The <option>s of a list [staff id => name], in two groups when there are other staff. */
    function teacher_options(PDO $pdo, array $names, int $selected = 0): string
    {
        [$teachers, $others] = teacher_split($pdo, $names);
        $list = static function (array $names) use ($selected): string {
            $out = '';
            foreach ($names as $id => $name) {
                $out .= '<option value="' . (int) $id . '"' . ((int) $id === $selected ? ' selected' : '') . '>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</option>';
            }
            return $out;
        };
        return $others ? '<optgroup label="Teachers">' . $list($teachers) . '</optgroup><optgroup label="Other staff">' . $list($others) . '</optgroup>' : $list($teachers);
    }

    /** The same for rows of the staffs table: "Ada Obi - ada@school.example". */
    function teacher_options_email(PDO $pdo, array $rows): string
    {
        $names = [];
        foreach ($rows as $r) {
            $email = trim((string) ($r['email'] ?? ''));
            $names[(int) $r['id']] = trim($r['first_name'] . ' ' . $r['last_name']) . ($email !== '' ? ' - ' . $email : '');
        }
        return teacher_options($pdo, $names);
    }
}
