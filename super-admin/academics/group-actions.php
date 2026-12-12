<?php
// Academics > Student Groups: save (add/edit) or delete a group (JSON).
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json');

function group_reply(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    group_reply(false, 'Invalid request.');
}
$id = (int) ($_POST['id'] ?? 0);

try {
    if (($_POST['action'] ?? '') === 'delete') {
        $del = $pdo->prepare('DELETE FROM `groups` WHERE id = ?');
        $del->execute([$id]);
        group_reply($del->rowCount() > 0, $del->rowCount() > 0 ? 'Group deleted.' : 'Group not found.');
    }

    $name = trim((string) ($_POST['group'] ?? ''));
    $from = trim((string) ($_POST['from'] ?? ''));
    $to = trim((string) ($_POST['to'] ?? ''));
    $fees = trim((string) ($_POST['fees'] ?? ''));
    if ($name === '') {
        group_reply(false, 'Enter a group name.');
    }
    $range = $from !== '' && $to !== '' ? "$from - $to" : ($from !== '' ? $from : $to);
    $fees = $fees === '' ? null : mb_substr($fees, 0, 22);

    $dup = $pdo->prepare('SELECT COUNT(*) FROM `groups` WHERE `group` = ? AND id <> ?');
    $dup->execute([$name, $id]);
    if ($dup->fetchColumn() > 0) {
        group_reply(false, 'A group with that name already exists.');
    }

    if ($id > 0) {
        $pdo->prepare('UPDATE `groups` SET `group` = ?, `range` = ?, fees = ? WHERE id = ?')
            ->execute([$name, $range ?: null, $fees, $id]);
        group_reply(true, 'Group updated.');
    }
    $pdo->prepare('INSERT INTO `groups` (`group`, `range`, fees, create_datetime) VALUES (?, ?, ?, NOW())')
        ->execute([$name, $range ?: null, $fees]);
    group_reply(true, 'Group added.');
} catch (PDOException $e) {
    error_log('group-actions.php: ' . $e->getMessage());
    group_reply(false, 'Could not save the group. Please try again.');
}
