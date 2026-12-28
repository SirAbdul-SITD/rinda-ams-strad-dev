<?php
// Links a child to a parent (link-student.php, manage_parents.php, add_parent.php) -> JSON {success, message}.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/parent-record.php';
parent_link_save($pdo, (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1));
