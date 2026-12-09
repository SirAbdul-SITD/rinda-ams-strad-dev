<?php
// Saves an upload from E-Learning > Upload into the File Manager (files table, lms/uploads/).
require '../settings.php';
require_once __DIR__ . '/../../includes/lms-materials.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload.php');
    exit();
}

try {
    lms_save_upload($pdo, $_FILES['file'] ?? null, $_POST, 'super-admin', (int) ($_SESSION['user_id'] ?? 0));
    $title = trim((string) ($_POST['name'] ?? ''));
    $_SESSION['toast'] = ['type' => 'success', 'message' => '"' . $title . '" was uploaded.'];
} catch (RuntimeException $e) {
    $_SESSION['toast'] = ['type' => 'danger', 'message' => $e->getMessage()];
} catch (Throwable $e) {
    error_log('upload-item.php: ' . $e->getMessage());
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'The upload could not be saved. Please try again.'];
}

header('Location: upload.php');
exit();
