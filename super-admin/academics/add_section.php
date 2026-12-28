<?php
// Academics > Sections: add, rename or delete a section (JSON).
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json');

function section_reply(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    section_reply(false, 'Invalid request.');
}

$action = $_POST['action'] ?? 'add';
$id = (int) ($_POST['id'] ?? 0);
$name = trim((string) ($_POST['section'] ?? ''));

try {
    if ($action === 'delete') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE section_id = ?');
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            section_reply(false, 'This section still has classes. Move or remove its classes first.');
        }
        $del = $pdo->prepare('DELETE FROM sections WHERE id = ?');
        $del->execute([$id]);
        section_reply($del->rowCount() > 0, $del->rowCount() > 0 ? 'Section deleted.' : 'Section not found.');
    }

    if ($name === '' || mb_strlen($name) > 255) {
        section_reply(false, 'Enter a section name.');
    }
    $dup = $pdo->prepare('SELECT COUNT(*) FROM sections WHERE section = ? AND id <> ?');
    $dup->execute([$name, $id]);
    if ($dup->fetchColumn() > 0) {
        section_reply(false, 'A section with that name already exists.');
    }

    if ($action === 'rename') {
        $upd = $pdo->prepare('UPDATE sections SET section = ? WHERE id = ?');
        $upd->execute([$name, $id]);
        section_reply(true, 'Section renamed.');
    }

    $ins = $pdo->prepare('INSERT INTO sections (section, added_by) VALUES (?, ?)');
    $ins->execute([$name, (int) ($user_id ?? 0)]);
    section_reply(true, 'New Section Added Successfully.');
} catch (PDOException $e) {
    error_log('add_section.php: ' . $e->getMessage());
    section_reply(false, 'Could not save the section. Please try again.');
}
