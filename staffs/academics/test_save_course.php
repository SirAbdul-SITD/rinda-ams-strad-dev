<?php
// Simple test for save-course.php
session_start();

// Set a test session
$_SESSION['user_id'] = 1; // Change this to a valid user ID

// Simulate POST data
$_POST = [
    'course_name' => 'Test Lesson',
    'subject' => 'Mathematics',
    'class_level' => 'Grade 1',
    'description' => 'This is a test lesson'
];

echo "<h2>Testing save-course.php</h2>";
echo "<p><strong>Simulated POST data:</strong></p>";
echo "<pre>" . print_r($_POST, true) . "</pre>";

echo "<p><strong>Session data:</strong></p>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

echo "<p><strong>Calling save-course.php...</strong></p>";

// Capture output
ob_start();
include 'save-course.php';
$output = ob_get_clean();

echo "<p><strong>Output:</strong></p>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Check if it's valid JSON
$json = json_decode($output, true);
if ($json) {
    echo "<p><strong>Parsed JSON:</strong></p>";
    echo "<pre>" . print_r($json, true) . "</pre>";
} else {
    echo "<p><strong>Not valid JSON or empty output</strong></p>";
}
?>