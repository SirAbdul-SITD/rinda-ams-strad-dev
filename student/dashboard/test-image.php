<?php
// The picture of a test question, for a student who has started that test.
require __DIR__ . '/../settings.php';
student_need('tests');
require_once __DIR__ . '/../../includes/cbt-image.php';
cbt_image_send(cbt_image_for_student($pdo, $student, (int) ($_GET['id'] ?? 0)));
