<?php
// Old template picker: now Messages > Templates (templates.php). Kept so older links work.
$tplMap = ['parents' => 'parents', 'parent' => 'parents', 'teachers' => 'teachers', 'teacher' => 'teachers',
           'staff' => 'staff', 'staffs' => 'staff', 'students' => 'students', 'student' => 'students'];
$to = $tplMap[(string) ($_GET['to'] ?? $_COOKIE['type'] ?? '')] ?? 'parents';
header('Location: templates.php?to=' . $to, true, 302);
exit;
