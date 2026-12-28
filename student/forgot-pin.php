<?php
// "Forgot your PIN?": only the school or a parent can give a new one, so this page says how to ask.
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/account-security.php';
acct_page(get_school_name(), 'Student portal', 'Forgot your PIN?', '<h2>Forgot your PIN?</h2><p class="muted">A forgotten PIN cannot be read by anyone, but you can get a new one in a minute:</p>'
    . '<p><strong>Ask your parent.</strong> In the parent portal they open your page and choose "New PIN".</p>'
    . '<p><strong>Or ask your class teacher or the school office.</strong> They can give you a new PIN too.</p>'
    . '<p>Then sign in with the new PIN and choose your own.</p><div class="links"><a href="login.php">Back to sign in</a></div>');
