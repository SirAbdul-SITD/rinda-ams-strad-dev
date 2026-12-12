<?php
// Old page, replaced by compose.php (one place to write every message).
declare(strict_types=1);
require_once __DIR__ . '/../settings.php';
header('Location: compose.php?to=parents', true, 303);
exit;
