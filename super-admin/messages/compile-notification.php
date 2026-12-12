<?php
// Old "Compile Notification" page. Messages are now written on compose.php;
// links and bookmarks that still point here are sent there.
declare(strict_types=1);
require_once __DIR__ . '/../settings.php';

$map  = ['parent' => 'parents', 'parents' => 'parents', 'teacher' => 'teachers', 'teachers' => 'teachers',
         'staff' => 'staff', 'staffs' => 'staff', 'student' => 'students', 'students' => 'students'];
$type = (string) ($_POST['type'] ?? $_GET['type'] ?? $_COOKIE['type'] ?? '');
$to   = $map[$type] ?? 'parents';
$id   = (int) ($_POST['x_id'] ?? $_GET['x_id'] ?? 0);
header('Location: compose.php?to=' . $to . ($id > 0 ? '&ids=' . $id : ''), true, 303);
exit;
