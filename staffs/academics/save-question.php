<?php
require '../settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'Invalid request method.'];
    header('Location: index.php');
    exit;
}

$assessment_id = (int) ($_POST['assessment_id'] ?? 0);
$question_text = trim($_POST['question_text'] ?? '');
$question_type = trim($_POST['question_type'] ?? '');
$correct_answer = trim($_POST['correct_answer'] ?? '');
$marks = (int) ($_POST['marks'] ?? 1);
$options = $_POST['options'] ?? [];

// Validation
if ($assessment_id <= 0) {
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'Invalid assessment ID.'];
    header('Location: index.php');
    exit;
}

if (empty($question_text)) {
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'Question text is required.'];
    header("Location: assessment-details.php?id=$assessment_id");
    exit;
}

$valid_types = ['multiple_choice', 'true_false', 'short_answer', 'essay'];
if (!in_array($question_type, $valid_types, true)) {
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'Invalid question type.'];
    header("Location: assessment-details.php?id=$assessment_id");
    exit;
}

if ($marks < 1) {
    $marks = 1;
}

// For multiple choice, filter empty options and encode as JSON
$options_json = null;
if ($question_type === 'multiple_choice') {
    $filtered_options = array_values(array_filter($options, function ($opt) {
        return trim($opt) !== '';
    }));
    if (empty($filtered_options)) {
        $_SESSION['toast'] = ['type' => 'danger', 'message' => 'Multiple choice questions require at least one option.'];
        header("Location: assessment-details.php?id=$assessment_id");
        exit;
    }
    $options_json = json_encode($filtered_options);
}

try {
    // Get the next order number
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(`order`), 0) + 1 AS next_order FROM assessment_questions WHERE assessment_id = :assessment_id");
    $stmt->execute([':assessment_id' => $assessment_id]);
    $next_order = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO assessment_questions (assessment_id, question_text, question_type, options, correct_answer, marks, `order`) VALUES (:assessment_id, :question_text, :question_type, :options, :correct_answer, :marks, :order_num)");
    $stmt->execute([
        ':assessment_id' => $assessment_id,
        ':question_text' => $question_text,
        ':question_type' => $question_type,
        ':options' => $options_json,
        ':correct_answer' => $correct_answer ?: null,
        ':marks' => $marks,
        ':order_num' => $next_order,
    ]);

    // Update total marks on the assessment
    $stmt = $pdo->prepare("UPDATE lesson_assessments SET total_marks = (SELECT COALESCE(SUM(marks), 0) FROM assessment_questions WHERE assessment_id = :aid) WHERE id = :aid");
    $stmt->execute([':aid' => $assessment_id]);

    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Question added successfully.'];
} catch (PDOException $e) {
    error_log('save-question error: ' . $e->getMessage());
    $_SESSION['toast'] = ['type' => 'danger', 'message' => 'An error occurred while saving the question.'];
}

header("Location: assessment-details.php?id=$assessment_id");
exit;
