<?php
// HR > Message Center: staff messages are sent from the Messages module, which
// delivers to the staff portal inbox and by email, and can pick staff by
// department or designation. This page only forwards there.
require_once __DIR__ . '/../settings.php';
header('Location: ../messages/staff-message.php', true, 302);
exit;
