<?php
// Shared "Add New" handler for the Breakfast, Lunch, IEP and Shadow fee plans.
// Each *_fees table has: category, amount, duration, date, updated_by.

function fee_plan_add(PDO $pdo, string $table, ?int $user_id): array
{
    $category = trim($_POST['category'] ?? '');
    $amount = $_POST['amount'] ?? '';
    $duration = trim($_POST['duration'] ?? '');

    if ($category === '' || $duration === '' || !is_numeric($amount) || (float) $amount < 0) {
        return ['success' => false, 'message' => 'Please enter a category, a valid amount and a duration.'];
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO `$table` (category, amount, duration, date, updated_by) VALUES (?, ?, ?, CURDATE(), ?)");
        $stmt->execute([$category, $amount, $duration, (int) $user_id]);
        return ['success' => true, 'message' => 'New fee added successfully.'];
    } catch (PDOException $e) {
        error_log("fee_plan_add($table): " . $e->getMessage());
        return ['success' => false, 'message' => 'Could not add the fee. Please try again.'];
    }
}
