<?php
// Shop > Categories: add a category (JSON).
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
// No JSON content type: categories.php parses the reply text itself (JSON.parse).

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$categoryName = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
if ($categoryName === '') {
    echo json_encode(['success' => false, 'message' => 'Enter a category name.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO product_categories (category_name, category_description) VALUES (:category_name, :category_description)");
    $stmt->execute([':category_name' => $categoryName, ':category_description' => $description]);
    $response = ['success' => true, 'message' => 'Category added successfully!'];
} catch (PDOException $e) {
    error_log('add_category.php: ' . $e->getMessage());
    $response = ['success' => false, 'message' => 'Could not add the category. Please try again.'];
}
echo json_encode($response);
