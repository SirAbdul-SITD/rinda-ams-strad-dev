<?php
// Old HR-only copy of the super-admin settings. It let any signed-in user through
// (no admin check), hard-coded placeholder school details and set a stray session
// flag. Nothing includes it now; anything that still does gets the real
// super-admin settings (sign-in + admin rights check, DB, school info).
require_once __DIR__ . '/../settings.php';
