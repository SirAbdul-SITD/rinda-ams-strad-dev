<?php
// Adds a parent (add_parent.php) -> JSON {success, message, id}.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/parent-record.php';
parent_register($pdo, $SCH ?? []);
