<?php
// Finds one pupil by name or admission number while typing, for the office pages -> JSON. See includes/pupil-picker.php.
require __DIR__ . '/settings.php';
require_once __DIR__ . '/../includes/pupil-picker.php';
pupil_search_page($pdo);
