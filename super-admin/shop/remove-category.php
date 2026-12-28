<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

// Check if the category ID is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) ($_POST["id"] ?? 0) > 0) {
    // Retrieve the category ID from the POST request
    $id = (int) $_POST["id"];

    try {
        // Products in this category would disappear from the shop lists
        $used = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'This category still has products. Move them to another category first.']);
            exit();
        }

        // Prepare SQL statement to delete the category
        $sql = "DELETE FROM product_categories WHERE category_id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        // Check if the deletion was successful
        if ($stmt->rowCount() > 0) {
            $response = array(
                "success" => true,
                "message" => "Category removed successfully."
            );
        } else {
            $response = array(
                "success" => false,
                "message" => "No category found with the provided name."
            );
        }
    } catch (PDOException $e) {
        error_log("remove-category.php: " . $e->getMessage());
        $response = array(
            "success" => false,
            "message" => "Could not remove the category. Please try again."
        );
    }
} else {
    $response = array(
        "success" => false,
        "message" => "Category not provided."
    );
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
exit();
?>
