<?php
// Old location of Academics > Update Class. The page lives in academics/ now;
// keep this address working for bookmarks and old links.
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: academics/update_students_class.php' . ($query !== '' ? '?' . $query : ''), true, 301);
exit;
