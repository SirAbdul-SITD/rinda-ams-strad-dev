<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json');

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve the id, name, and description from the form
    $id = (int) ($_POST["id"] ?? 0);
    $name = trim((string) ($_POST["name"] ?? ''));
    $description = trim((string) ($_POST["description"] ?? '')); // optional, as when adding

    // Validate input
    if ($id <= 0 || $name === '') {
        // Handle empty fields
        $response = array(
            "success" => false,
            "message" => "Enter a category name."
        );
    } else {
        try {
            // Prepare SQL statement to update category
            $sql = "UPDATE product_categories SET category_name=?, category_description=? WHERE category_id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $description, $id]);

            // Check if the update was successful
            $exists = $pdo->prepare('SELECT COUNT(*) FROM product_categories WHERE category_id = ?');
            $exists->execute([$id]);
            if ($stmt->rowCount() > 0 || $exists->fetchColumn() > 0) {
                $response = array(
                    "success" => true,
                    "message" => "Category updated successfully."
                );
            } else {
                $response = array(
                    "success" => false,
                    "message" => "No category found with the provided ID."
                );
            }
        } catch (PDOException $e) {
            error_log("update-category.php: " . $e->getMessage());
            $response = array(
                "success" => false,
                "message" => "Could not update the category. Please try again."
            );
        }
    }

    // Send JSON response
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>