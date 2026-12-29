<?php
// After admission: the passport photo the family sent becomes the student's picture (one press on the application page).
// The picture is checked, turned upright and made smaller as with any other student picture (includes/student-photo.php).
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/application-documents.php';
require_once __DIR__ . '/../../includes/student-photo.php';
require_once __DIR__ . '/../../includes/person-picture.php';

$say = static function (bool $ok, string $message, array $more = []): void {
    echo json_encode(['success' => $ok, 'message' => $message] + $more);
    exit;
};
if (demo_active()) {
    $say(false, 'Pictures cannot be changed in the demo. Everything else on this page works.');
}
try {
    $st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? LIMIT 1');
    $st->execute([is_string($_POST['ref'] ?? null) ? $_POST['ref'] : '']);
    $app = $st->fetch(PDO::FETCH_ASSOC);
    if (!$app || $app['status'] !== 'Admitted') {
        $say(false, 'This works once the child has been admitted.');
    }
    $student = application_student($pdo, $app);
    if ($student < 1) {
        $say(false, 'We could not find the student of this application. Please add the picture on the student\'s own page.');
    }
    $photo = application_photo(application_documents($pdo, (string) $app['ref']));
    if (!$photo) {
        $say(false, 'There is no passport photo on this application.');
    }
    $st = $pdo->prepare('SELECT photo FROM students WHERE id = ?');
    $st->execute([$student]);
    if (person_photo((string) $st->fetchColumn()) !== '' && empty($_POST['replace'])) {
        $say(false, 'This student already has a picture. Put the passport photo in its place? The present picture is then removed.', ['code' => 'has_photo']);
    }
    $file = __DIR__ . '/../../application/uploads/' . basename((string) $photo['filename']);
    $r = student_photo_save($pdo, $student, ['error' => UPLOAD_ERR_OK, 'tmp_name' => $file, 'size' => (int) filesize($file)], ['from_disk' => true]);
    if (!$r['ok']) {
        $say(false, $r['message']);
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Passport photo used as picture', 'academics/application-status.php', (string) $app['ref']);
    $say(true, "The passport photo is now the student's picture.");
} catch (Throwable $e) {
    error_log('application-photo: ' . $e->getMessage());
    $say(false, 'The picture could not be saved. Please try again.');
}
