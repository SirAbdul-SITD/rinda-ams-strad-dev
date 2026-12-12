<?php
// Admins don't permanently delete students (only the super admin can).
// This used to be a mock-up page with made-up rows; send admins to the
// real page where a student can be disabled instead.
require('../settings.php');
header('Location: disable-student.php');
exit;
