<?php
// Admin-only action: teachers can't change classes, subjects, teacher
// assignments or student status from the staff portal. Admins and the
// super admin do this in their own portals.
require_once '../settings.php';
header('Content-Type: application/json; charset=utf-8');
http_response_code(403);
echo json_encode(['success' => false, 'message' => 'Only an admin can do this. Please ask the school admin.']);
