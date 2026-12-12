<?php
// Retired one-off migration. Opening it used to copy subjects.assigned into
// assigned_subjects and then clear subjects.assigned, which the dashboard and
// the assignment handlers still read. It changed data on a plain page visit,
// so it no longer runs; nothing links here.
require('../settings.php');
header('Location: subjects.php');
exit;
