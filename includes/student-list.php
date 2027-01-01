<?php
/**
 * The student lists of the owner and the admins: which pupils a list shows (class, gender, active or not), and the
 * Excel file of the same pupils. Used by student-list-page.php, super-admin/export.php and admin/academics/students-export.php.
 *
 * A list is one of: 'owner' (Academics > Students), 'admin' (All Students), 'mine' (My Students: the classes this
 * member of staff is class teacher of or teaches a subject in).
 */
declare(strict_types=1);

require_once __DIR__ . '/class-list.php';

if (!function_exists('student_list_filter')) {
    /** What a list shows before anybody chooses: the same pupils as always. */
    function student_list_start(string $list): array
    {
        return ['class' => '', 'gender' => '', 'status' => $list === 'admin' ? 'all' : 'active'];
    }

    /** key => words of the "Students" box. */
    function student_list_states(): array
    {
        return ['active' => 'Active', 'disabled' => 'Disabled', 'left' => 'Left the school', 'all' => 'All students'];
    }

    /** The filter in this address (class or class_id, gender, status), with nothing that is not on offer. */
    function student_list_clean(array $in, string $list): array
    {
        $f = student_list_start($list);
        $text = static fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $class = $text('class') !== '' ? $text('class') : $text('class_id');
        if ($class === 'none' || (ctype_digit($class) && (int) $class > 0)) {
            $f['class'] = $class === 'none' ? 'none' : (string) (int) $class;
        }
        if (in_array($text('gender'), ['Male', 'Female', 'none'], true)) {
            $f['gender'] = $text('gender');
        }
        if (isset(student_list_states()[$text('status')])) {
            $f['status'] = $text('status');
        }
        return $f;
    }

    /** The filter to use now. It is kept while the person is signed in, so the list looks the same when they come back to it. */
    function student_list_filter(string $list): array
    {
        if (isset($_GET['clear'])) {
            unset($_SESSION['student_list'][$list]);
            return student_list_start($list);
        }
        $asked = array_intersect_key($_GET + (is_string($_POST['class_id'] ?? null) ? ['class_id' => $_POST['class_id']] : []), ['class' => 1, 'class_id' => 1, 'gender' => 1, 'status' => 1]);
        if ($asked) {
            $_SESSION['student_list'][$list] = student_list_clean($asked, $list);
        }
        return student_list_clean((array) ($_SESSION['student_list'][$list] ?? []), $list);
    }

    /** Pupils who left with Promote Students ("Graduated / left school"): [id => true]. Nobody when that page was never used here. */
    function student_left_ids(PDO $pdo): array
    {
        try {
            $rows = $pdo->query("SELECT l.student_id, l.new_status FROM student_promotion_log l INNER JOIN student_promotion_batches b ON b.id = l.batch_id
                WHERE b.undone_at IS NULL AND l.field = 'class_id' ORDER BY l.id")->fetchAll(PDO::FETCH_KEY_PAIR); // the latest move counts
            return array_map(static fn() => true, array_filter($rows, static fn($s) => $s !== null && (int) $s !== 1));
        } catch (PDOException $e) {
            return [];
        }
    }

    /** WHERE for one of the lists: [sql, values]. */
    function student_list_scope(string $list, int $userId): array
    {
        if ($list !== 'mine') {
            return ['1 = 1', []];
        }
        // As on My Classes and My Subjects.
        return ['EXISTS (SELECT 1 FROM classes m WHERE m.status = 1 AND m.id IN (s.class_id, s.`2ndClass_id`)
               AND (m.id IN (SELECT a.class_id FROM assigned_classes a WHERE a.teacher_id = ?)
                 OR m.id IN (SELECT b.class_id FROM subjects b WHERE b.status = 1
                   AND (b.assigned = ? OR b.id IN (SELECT t.subject_id FROM assigned_subjects t WHERE t.teacher_id = ?)))))', [$userId, $userId, $userId]];
    }

    /** WHERE for the pupils a list shows with this filter: [sql, values]. */
    function student_list_where(PDO $pdo, string $list, int $userId, array $f): array
    {
        [$where, $args] = student_list_scope($list, $userId);
        if ($f['class'] === 'none') {
            $where .= ' AND c.id IS NULL';
        } elseif ($f['class'] !== '') {
            $where .= ' AND (s.class_id = ? OR s.`2ndClass_id` = ?)';
            array_push($args, (int) $f['class'], (int) $f['class']);
        }
        if ($f['gender'] === 'none') {
            $where .= " AND COALESCE(TRIM(s.gender), '') NOT IN ('Male', 'Female')";
        } elseif ($f['gender'] !== '') {
            $where .= ' AND TRIM(s.gender) = ?';
            $args[] = $f['gender'];
        }
        if ($f['status'] !== 'all') {
            $where .= $f['status'] === 'active' ? ' AND s.status = 1' : ' AND COALESCE(s.status, 0) <> 1 AND s.id ' . ($f['status'] === 'left' ? '' : 'NOT ') . 'IN (' . implode(',', array_keys(student_left_ids($pdo)) ?: [0]) . ')';
        }
        return [$where, $args];
    }

    /** One pupil with 'state': active, disabled or left. */
    function student_list_state(PDO $pdo, array $r): array
    {
        static $left = null;
        $left = $left ?? student_left_ids($pdo);
        return $r + ['state' => (int) $r['status'] === 1 ? 'active' : (isset($left[(int) $r['id']]) ? 'left' : 'disabled')];
    }

    /** The pupils a list shows, each with 'state', for list_page(). */
    function student_list_spec(PDO $pdo, string $list, int $userId, array $f): array
    {
        [$where, $args] = student_list_where($pdo, $list, $userId, $f);
        $left = implode(',', array_keys(student_left_ids($pdo)) ?: [0]);
        $name = "TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, '')))";
        return [
            'select' => 's.id, s.admission_no, s.firstName, s.lastName, s.gender, s.religion, s.address, s.status, s.class_id, TRIM(c.class) AS class, TRIM(c2.class) AS second_class',
            'from' => 'students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id` WHERE ' . $where,
            'args' => $args,
            'order' => $list === 'mine' ? ['c.section_id + 0 ASC', 'c.class ASC', 's.firstName ASC', 's.lastName ASC', 's.id ASC'] : ['s.id ASC'],
            'cols' => [1 => 's.admission_no', 2 => ['sort' => $name, 'find' => "CONCAT($name, CASE WHEN s.status = 1 THEN '' WHEN s.id IN ($left) THEN ' Left' ELSE ' Disabled' END)"],
                3 => ['sort' => 'c.class', 'find' => "CONCAT(COALESCE(c.class, 'No class'), COALESCE(CONCAT(' Also ', c2.class), ''))"], 4 => 's.gender', 5 => 's.religion', 6 => 's.address'],
            'url' => $f,
            'ids' => 's.id',
            'map' => static fn(array $r): array => student_list_state($pdo, $r),
        ];
    }

    /** All the pupils a list shows, each with 'state'. */
    function student_list_rows(PDO $pdo, string $list, int $userId, array $f): array
    {
        [$where, $args] = student_list_where($pdo, $list, $userId, $f);
        $st = $pdo->prepare("SELECT s.id, s.admission_no, s.firstName, s.lastName, s.gender, s.religion, s.address, s.status, s.class_id,
                TRIM(c.class) AS class, TRIM(c2.class) AS second_class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
            WHERE $where ORDER BY " . ($list === 'mine' ? 'c.section_id + 0, c.class, s.firstName, s.lastName, s.id' : 's.id'));
        $st->execute($args);
        return array_map(static fn(array $r): array => student_list_state($pdo, $r), $st->fetchAll(PDO::FETCH_ASSOC));
    }

    /** "JSS 2, Female, Disabled": the filter in words, or '' when nothing is chosen. */
    function student_list_words(array $f, array $classes, string $list): string
    {
        $start = student_list_start($list);
        return implode(', ', array_filter([
            $f['class'] === 'none' ? 'No class' : ($f['class'] !== '' ? ($classes[(int) $f['class']] ?? 'A class that was removed') : ''),
            $f['gender'] === 'none' ? 'Gender not filled in' : $f['gender'],
            $f['status'] !== $start['status'] ? student_list_states()[$f['status']] : '',
        ]));
    }

    /** Sends the pupils of a list as an Excel file. $only: the ids the person sees after typing in the search box, null for all. */
    function student_list_export(PDO $pdo, string $list, int $userId, array $f, ?array $only = null): void
    {
        require_once __DIR__ . '/sheet-excel.php';
        $rows = student_list_rows($pdo, $list, $userId, $f);
        $state = array_column($rows, 'state', 'id');
        if ($only !== null) {
            $state = array_intersect_key($state, array_flip($only));
        }
        $all = $pdo->query("SELECT s.id, s.admission_no, s.firstName, s.lastName, s.gender, s.dob, c.class, c2.class AS second_class,
                s.religion, s.phoneNumber, s.email, s.address, s.city, s.state, s.country, s.bloodGroup, s.join_date,
                par.parents, par.parent_phones, par.parent_emails
            FROM students s
            LEFT JOIN classes c ON c.id = s.class_id
            LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
            LEFT JOIN (SELECT ps.student_id, GROUP_CONCAT(TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) ORDER BY ps.parent_student_id SEPARATOR '; ') AS parents,
                    GROUP_CONCAT(p.phoneNumber ORDER BY ps.parent_student_id SEPARATOR '; ') AS parent_phones,
                    GROUP_CONCAT(p.email ORDER BY ps.parent_student_id SEPARATOR '; ') AS parent_emails
                FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id WHERE ps.status = 1 GROUP BY ps.student_id) par ON par.student_id = s.id
            ORDER BY c.class, s.firstName, s.lastName, s.id");
        $head = ['Admission no', 'First name', 'Last name', 'Gender', 'Date of birth', 'Class', 'Second class', 'Religion', 'Phone',
            'Email', 'Address', 'City', 'State', 'Country', 'Blood group', 'Join date', 'Parents', 'Parent phones', 'Parent emails'];
        $words = ['active' => 'Active', 'disabled' => 'Disabled', 'left' => 'Left'];
        $mixed = $f['status'] !== 'active'; // then the file says who is still in the school
        if ($mixed) {
            $head[] = 'Status';
        }
        $out = [];
        while ($r = $all->fetch(PDO::FETCH_ASSOC)) {
            if (!isset($state[$r['id']])) {
                continue;
            }
            $s = $words[$state[$r['id']]];
            unset($r['id']);
            $r['dob'] = sheet_day($r['dob']);
            $r['join_date'] = sheet_day($r['join_date']);
            $out[] = array_values($r + ($mixed ? ['now' => $s] : []));
        }
        sheet_excel('students-' . date('Y-m-d') . '.xlsx', $head, $out);
    }

    /** The ids a list page sends along with the search box in use ("12,15,40"), or null. */
    function student_list_only(): ?array
    {
        $ids = $_POST['ids'] ?? null;
        return is_string($ids) && $ids !== '' ? array_map('intval', explode(',', $ids)) : null;
    }
}
