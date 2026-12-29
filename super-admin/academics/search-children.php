<?php
// Finds children by name or admission number while typing (add_parent.php, parent-requests.php) -> JSON.
require '../settings.php';
require_once __DIR__ . '/../../includes/parent-children.php';
parent_child_search_page($pdo);
