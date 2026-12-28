<?php
// Student portal, staff side. The page itself: includes/student-messages-ui.php
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/student-school.php';
sp_school_page('staff', 'messages');
