<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-child.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (isset($_POST['route'], $_POST['type'], $_POST['category'], $_POST['id'])) {
        $id = $_POST['id'];
        $route = $_POST['route'];
        $type = $_POST['type'];
        $category = $_POST['category'];

        // Only this parent's own children (parent_student link).
        if (!parent_owns_student($pdo, $user_id, $id)) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit();
        }



        $query = "SELECT id, fare FROM routes WHERE route = :route AND type = :type AND category = :category";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':route', $route, PDO::PARAM_STR);
        $stmt->bindParam(':type', $type, PDO::PARAM_STR);
        $stmt->bindParam(':category', $category, PDO::PARAM_STR);
        $stmt->execute();
        $routes = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$routes) {
            echo json_encode(['success' => false, 'message' => 'No match found']);
            exit();
        }




        $query = "SELECT status FROM shuttle_members WHERE route_id = :route_id AND student_id = :student_id AND session = :session AND term = :term";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':route_id', $routes['id'], PDO::PARAM_INT);
        $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':session', $session, PDO::PARAM_STR);
        $stmt->bindParam(':term', $term, PDO::PARAM_INT);
        $stmt->execute();
        $routes_available = $stmt->fetchAll(PDO::FETCH_ASSOC);



        if (count($routes_available) > 0) {
            echo json_encode(['success' => false, 'message' => 'A subscription like this already exist']);
            exit();
        }




        $query = "SELECT id, CONCAT(firstName, ' ', lastName) AS  full_name FROM students WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);


        if (!$routes) {
            echo json_encode(['success' => false, 'message' => 'No match found']);
        } else {
            $formatted_amount = '₦ ' . number_format($routes['fare'], 2);
            // Keep the server's price; the save step uses it, not the browser's.
            sub_quote_set('shuttle', $student['id'], ['id' => (int) $routes['id'], 'amount' => $routes['fare']]);
            echo json_encode(['success' => true, 'amount' => $formatted_amount,  'route_id' => $routes['id'],  'student_id' => $student['id'], 'student_name' => $student['full_name'],]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Request']);
    }
} catch (Exception $e) {
    // The details go to the server log; the page gets a plain message.
    error_log('parent subscribe shuttle: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
