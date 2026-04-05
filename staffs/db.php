<?php
// Database connection for login validation
// This file doesn't include session checks to avoid circular dependencies

require_once __DIR__ . '/../includes/config.php';

$pdo = create_pdo();
