<?php
// Where the test page (student/js/student-test.js) sends answers: saves them, hands in, and says how many seconds are left.
require __DIR__ . '/../settings.php';
student_need('tests');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/practice.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tests.php');
    exit;
}
[$do, $answers] = quiz_request();
try {
    $a = cbt_attempt($pdo, $student, (int) (is_scalar($_POST['id'] ?? null) ? $_POST['id'] : 0));
    if (!$a) {
        quiz_answer(['ok' => false, 'message' => 'This test was not found.'], 404);
    }
    if ($a['submitted_at'] === null && (int) (is_scalar($_POST['left'] ?? null) ? $_POST['left'] : 0) > 0) {
        cbt_left_page($pdo, $a, (int) $_POST['left']);
    }
    $lost = 0;
    try {
        $saved = cbt_save_answers($pdo, $a, $answers, preg_match('/^p[a-z0-9]{1,12}$/', $p = is_string($_POST['page'] ?? null) ? $_POST['page'] : '') ? $p : '', (int) (is_scalar($_POST['n'] ?? null) ? $_POST['n'] : 0),
            (array) json_decode(is_string($_POST['ages'] ?? null) ? $_POST['ages'] : '', true));
    } catch (CbtError $e) {
        // Handed in or over. Answers that are stored already (the reply was lost on the way) are not lost.
        $questions = cbt_questions($pdo, (int) $a['test_id']);
        $layout = cbt_layout_of($a);
        $have = cbt_stored($pdo, (int) $a['id']);
        foreach ($answers as $id => $value) {
            $lost += isset($questions[$id]) && cbt_answer_in($questions[$id], (array) ($layout['o'][$id] ?? []), $value)[1] !== ($have[$id] ?? null) ? 1 : 0;
        }
        $do = 'submit';
    }
    if ($do === 'submit' || ($do === 'time' && $saved['left'] <= 0)) {
        cbt_submit($pdo, $a);
        quiz_answer(['ok' => true, 'done' => true, 'lost' => $lost, 'message' => 'This test is handed in already', 'to' => 'test-result.php?id=' . (int) $a['id']]);
    }
    $out = ['ok' => true, 'left' => $saved['left'], 'refused' => array_map('strval', $saved['refused'])];
    if (!empty($_POST['full']) || !empty($saved['older'])) {
        $out['values'] = (object) array_column(cbt_paper($pdo, $a)['questions'], 'value', 'id');
    }
    quiz_answer($out);
} catch (Throwable $e) {
    error_log('student test-save: ' . $e->getMessage());
    quiz_answer(['ok' => false, 'message' => 'Please try again.'], 500);
}
