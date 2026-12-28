<?php
// The library moved to E-learning. Old links and bookmarks still work.
require __DIR__ . '/../settings.php';
$q = (string) ($_SERVER['QUERY_STRING'] ?? '');
header('Location: ../lms/library.php' . ($q !== '' ? '?' . $q : ''));
exit;
