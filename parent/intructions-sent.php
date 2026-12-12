<?php
// Old reset link page: reset links now go to reset-password.php (one-hour, single-use links).
header('Location: forgot-password.php', true, 302);
exit;
