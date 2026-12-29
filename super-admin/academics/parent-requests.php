<?php
// Academics > Parents > Requests: parents who ask to link their child. The page itself: includes/parent-requests-ui.php
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-school.php';
sp_school_page('super-admin', 'parent-requests');
