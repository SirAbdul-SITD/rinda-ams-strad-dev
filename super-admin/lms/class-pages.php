<?php
// Class pages (Settings > Classroom). The page itself: includes/classroom-ui.php
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-school.php';
sp_school_page('super-admin', 'classroom');
