<?php
// Academics > Sign-in slips for parents. The page itself: includes/parent-slips-ui.php
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-school.php';
sp_school_page('super-admin', 'parent-slips');
