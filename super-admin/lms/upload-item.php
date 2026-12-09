<?php
// Saves an upload from E-Learning > Upload into the File Manager (files table, lms/uploads/).
require '../settings.php';
require_once __DIR__ . '/upload-paths.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload.php');
    exit();
}

$saved_rel = null;
try {
    $title = trim($_POST['name'] ?? '');
    if ($title === '') {
        throw new Exception('Please enter a title.');
    }

    $file = $_FILES['file'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('Please choose a file to upload.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new Exception("The file is larger than the server's upload limit.");
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('The file could not be uploaded (error ' . (int) $file['error'] . '). Please try again.');
    }
    if ($file['size'] > 100 * 1024 * 1024) {
        throw new Exception('File is too large. Maximum size is 100MB.');
    }

    $ext = lms_check_upload_name($file['name']);

    // The Type list comes from upload_type (Video, Audio, Picture, Document)
    $allowed = [
        'video'    => ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'mkv', 'm4v', '3gp'],
        'audio'    => ['mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac'],
        'image'    => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf', 'odt', 'ods', 'odp'],
    ];
    $type_label = strtolower(trim($_POST['type'] ?? ''));
    $category = ['picture' => 'image', 'image' => 'image', 'photo' => 'image', 'video' => 'video',
                 'audio' => 'audio', 'document' => 'document'][$type_label] ?? 'other';
    if (isset($allowed[$category]) && !in_array($ext, $allowed[$category], true)) {
        throw new Exception('A ' . ucfirst($type_label) . ' upload must be one of: ' . implode(', ', $allowed[$category]) . '.');
    }

    $folder_id = ($_POST['folder'] ?? '') !== '' ? (int) $_POST['folder'] : null;
    $sub_dir = '';
    if ($folder_id) {
        $stmt = $pdo->prepare('SELECT name FROM folders WHERE id = ?');
        $stmt->execute([$folder_id]);
        $folder_name = $stmt->fetchColumn();
        if ($folder_name === false) {
            throw new Exception('The selected folder no longer exists.');
        }
        $sub_dir = lms_clean_folder_name($folder_name);
    }

    $dir = lms_ensure_dir($sub_dir);
    $unique = uniqid('file_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $unique)) {
        throw new Exception('Failed to save the uploaded file on the server.');
    }
    $saved_rel = ($sub_dir === '' ? '' : $sub_dir . '/') . $unique;

    $permission = ($_POST['permission'] ?? '') === 'public' ? 'public' : 'private';

    $stmt = $pdo->prepare('INSERT INTO files
        (title, file_name, file_path, type, size, folder, uploaded_by, permission, class, subject, for_teachers, for_parents, for_students)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $title,
        basename($file['name']),
        $saved_rel,
        $category,
        (int) $file['size'],
        $folder_id,
        $_SESSION['user_id'] ?? null,
        $permission,
        trim($_POST['class'] ?? '') ?: null,
        trim($_POST['subject'] ?? '') ?: null,
        empty($_POST['for_teachers']) ? 0 : 1,
        empty($_POST['for_parents']) ? 0 : 1,
        empty($_POST['for_students']) ? 0 : 1,
    ]);

    $_SESSION['toast'] = ['type' => 'success', 'message' => '"' . $title . '" was uploaded.'];
} catch (Exception $e) {
    if ($saved_rel !== null) {
        lms_delete_file($saved_rel);
    }
    error_log('upload-item.php: ' . $e->getMessage());
    $_SESSION['toast'] = [
        'type' => 'danger',
        'message' => $e instanceof PDOException ? 'The upload could not be saved. Please try again.' : $e->getMessage(),
    ];
}

header('Location: upload.php');
exit();
