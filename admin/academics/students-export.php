<?php
// The Excel file of All Students or My Students, with the pupils the list shows (includes/student-list.php).
declare(strict_types=1);

require '../settings.php';
require_once __DIR__ . '/../../includes/student-list.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';

if (!admin_can($pdo, 'student_export')) {
    $_SESSION['student_list_flash'] = 'Admins may not export the student list. The school owner can allow it in Settings > Permissions.';
    header('Location: ' . (($_GET['list'] ?? '') === 'mine' ? 'students.php' : 'all-students.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !(is_string($_POST['csrf_token'] ?? null) && hash_equals((string) $_SESSION['csrf_token'], $_POST['csrf_token']))) {
    header('Location: all-students.php');
    exit;
}
$list = ($_GET['list'] ?? '') === 'mine' ? 'mine' : 'admin';
$filter = student_list_clean($_GET, $list);
$only = student_list_only();
activity_log($pdo, 'admin', (int) $user_id, $full_name, 'Exported', 'academics/students-export.php',
    activity_log_summarise(array_filter($filter) + ['list' => $list === 'mine' ? 'my students' : 'all students'] + ($only !== null ? ['searched' => count($only)] : [])));
student_list_export($pdo, $list, (int) $user_id, $filter, $only);
