<?php
/*
 * Deletes a course. Called by AJAX from courses.php (expects JSON) and by a
 * plain form post from course-details.php (redirected back to courses.php).
 * Topics, lessons and enrolments are removed by ON DELETE CASCADE; File
 * Manager folders are not (RESTRICT), so those must be removed first.
 */
require_once '../settings.php';

$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

function finish(bool $success, string $message, bool $isAjax): void
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message]);
    } else {
        $_SESSION['flash'] = ['success' => $success, 'message' => $message];
        header('Location: courses.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    finish(false, 'Invalid request method.', $isAjax);
}

$courseId = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
if (!$courseId) {
    finish(false, 'Course ID is required.', $isAjax);
}

try {
    $stmt = $pdo->prepare('SELECT thumbnail FROM courses WHERE course_id = ?');
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$course) {
        finish(false, 'Course not found.', $isAjax);
    }

    $stmt = $pdo->prepare('DELETE FROM courses WHERE course_id = ?');
    $stmt->execute([$courseId]);

    // Remove the thumbnail, but only if it really lives under our uploads folder.
    if (!empty($course['thumbnail'])) {
        $uploads = realpath(__DIR__ . '/../uploads');
        $file = realpath(__DIR__ . '/../' . ltrim($course['thumbnail'], '/'));
        if ($uploads && $file && strpos($file, $uploads . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
            @unlink($file);
        }
    }

    finish(true, 'Course deleted successfully.', $isAjax);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        finish(false, 'This course still has folders in the File Manager. Remove them first, then delete the course.', $isAjax);
    }
    error_log('delete-course: ' . $e->getMessage());
    finish(false, 'Could not delete the course. Please try again.', $isAjax);
}
