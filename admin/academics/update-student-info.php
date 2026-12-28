<?php
// Saves Edit Student (edit_student.php) -> JSON {success, message, field}.
require '../settings.php';
require_once __DIR__ . '/../../includes/student-record.php';
student_record_save($pdo);
