<?php
// HR > Staff: photo and documents for one staff member (see staff_files_endpoint()).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/staff-files.php';

staff_files_endpoint($pdo);
