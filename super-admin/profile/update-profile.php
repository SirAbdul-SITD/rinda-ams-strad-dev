<?php
require_once '../settings.php';

$profile_img = '../../uploads/staff-profiles/' . (!empty($admin['gender']) && $admin['gender'] === 'Female' ? '2.jpeg' : '1.jpeg');
if (!empty($admin['photo']) && file_exists('../../uploads/staff-profiles/' . $admin['photo'])) {
    $profile_img = '../../uploads/staff-profiles/' . $admin['photo'];
} elseif (file_exists('../../uploads/staff-profiles/' . $admin_id . '.jpeg')) {
    $profile_img = '../../uploads/staff-profiles/' . $admin_id . '.jpeg';
}
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => ''];

try {
    // Validate input
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    
    if (empty($first_name) || empty($last_name)) {
        throw new Exception('First name and last name are required');
    }

    // Handle file upload if present
    $photo_name = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_image'];
        $upload_dir = '../uploads/staff-profiles/';
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Validate file type
        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception('Invalid file type. Allowed types: ' . implode(', ', $allowed_extensions));
        }
        
        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('File size exceeds 2MB limit');
        }
        
        // Create uploads directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate unique filename
        $photo_name = $user_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $photo_name;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            throw new Exception('Failed to upload file');
        }
        
        // Delete old photo if exists
        $stmt = $pdo->prepare("SELECT photo FROM staffs WHERE id = ?");
        $stmt->execute([$user_id]);
        $old_photo = $stmt->fetchColumn();
        
        if ($old_photo && file_exists($upload_dir . $old_photo)) {
            @unlink($upload_dir . $old_photo);
        }
    }
    
    // Update user data
    $params = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'id' => $user_id
    ];
    
    $sql = "UPDATE staffs SET first_name = :first_name, last_name = :last_name";
    
    if ($photo_name) {
        $sql .= ", photo = :photo";
        $params['photo'] = $photo_name;
    }
    
    $sql .= " WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute($params);
    
    if ($success) {
        $response = [
            'success' => true,
            'message' => 'Profile updated successfully',
            'photo' => $photo_name ? '../uploads/staff-profiles/' . $photo_name : null
        ];
    } else {
        throw new Exception('Failed to update profile');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>
