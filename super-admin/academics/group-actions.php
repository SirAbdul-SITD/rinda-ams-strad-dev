<?php
// Academics > Clubs and groups: save (add/edit) or delete a group of the list (JSON), for a page opened before the new one.
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/club-extra.php';
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        [$ok, $message] = [false, 'Invalid request.'];
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $ok = club_group_delete($pdo, (int) ($_POST['id'] ?? 0));
        $message = $ok ? 'Group deleted.' : 'Group not found.';
    } else {
        [$ok, $message] = club_group_save($pdo, $_POST);
    }
} catch (PDOException $e) {
    error_log('group-actions.php: ' . $e->getMessage());
    [$ok, $message] = [false, 'Could not save the group. Please try again.'];
}
echo json_encode(['success' => $ok, 'message' => $message]);
