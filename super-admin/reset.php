<?php
// Replaced by forgot-password.php / reset-password.php. This endpoint changed passwords
// without checking a reset link, so it no longer does anything.
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'Please use the "Forgot password?" link on the sign-in page.']);
