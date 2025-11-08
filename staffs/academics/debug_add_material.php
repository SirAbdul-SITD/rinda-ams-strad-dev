<?php
session_start();
require_once '../db.php';
require_once '../settings.php';

echo "<h2>Debug Add Material Functionality</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please log in to test this functionality.');
}

$user_id = $_SESSION['user_id'];

// Get a course ID for testing
if (isset($_GET['course_id'])) {
    $courseId = $_GET['course_id'];
} else {
    // Get the first available course for this user
    try {
        $stmt = $pdo->prepare("
            SELECT c.course_id, c.course_name 
            FROM courses c 
            WHERE c.staff_id = ? OR c.created_by = ? 
            LIMIT 1
        ");
        $stmt->execute([$user_id, $user_id]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($course) {
            $courseId = $course['course_id'];
            echo "<p>Using course: " . htmlspecialchars($course['course_name']) . " (ID: $courseId)</p>";
        } else {
            die('No courses found for this user. Please create a course first.');
        }
    } catch (PDOException $e) {
        die('Error finding courses: ' . $e->getMessage());
    }
}

// Test form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<h3>Form Submission Debug</h3>";
    echo "<pre>";
    echo "POST Data:\n";
    print_r($_POST);
    echo "\nFILES Data:\n";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_POST['add_material_direct'])) {
        echo "<p><strong>Processing add_material_direct...</strong></p>";
        
        try {
            // Check if there's a default "General Materials" topic for this course
            $stmt = $pdo->prepare("SELECT id FROM course_topics WHERE course_id = ? AND title = 'General Materials' LIMIT 1");
            $stmt->execute([$courseId]);
            $defaultTopic = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$defaultTopic) {
                echo "<p>Creating default 'General Materials' topic...</p>";
                $stmt = $pdo->prepare("INSERT INTO course_topics (course_id, title, description, `order`) VALUES (?, 'General Materials', 'General lesson materials', 0)");
                $stmt->execute([$courseId]);
                $defaultTopicId = $pdo->lastInsertId();
                echo "<p>Created topic with ID: $defaultTopicId</p>";
            } else {
                $defaultTopicId = $defaultTopic['id'];
                echo "<p>Using existing topic ID: $defaultTopicId</p>";
            }
            
            $uploadPath = null;
            $externalUrl = null;
            
            if ($_POST['material_type'] == 'link') {
                $externalUrl = $_POST['external_url'];
                echo "<p>Using external URL: $externalUrl</p>";
            } else {
                echo "<p>File upload not implemented in debug script</p>";
                $uploadPath = 'debug/test/path.txt';
            }
            
            // Insert into course_materials table
            $stmt = $pdo->prepare("
                INSERT INTO course_materials 
                (topic_id, title, type, file_path, external_url, description, duration, `order`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $defaultTopicId,
                $_POST['material_title'],
                $_POST['material_type'],
                $uploadPath,
                $externalUrl,
                $_POST['material_description'] ?? null,
                $_POST['duration'] ?? null,
                $_POST['material_order'] ?? 0
            ]);
            
            if ($result) {
                echo "<p><strong>✅ SUCCESS: Material added successfully!</strong></p>";
                echo "<p>Material ID: " . $pdo->lastInsertId() . "</p>";
            } else {
                echo "<p><strong>❌ FAILED: Could not insert material</strong></p>";
                print_r($stmt->errorInfo());
            }
            
        } catch (PDOException $e) {
            echo "<p><strong>❌ DATABASE ERROR:</strong> " . $e->getMessage() . "</p>";
        } catch (Exception $e) {
            echo "<p><strong>❌ ERROR:</strong> " . $e->getMessage() . "</p>";
        }
    }
}

// Show existing topics and materials
echo "<h3>Existing Topics and Materials</h3>";
try {
    $stmt = $pdo->prepare("SELECT * FROM course_topics WHERE course_id = ? ORDER BY `order`, created_at");
    $stmt->execute([$courseId]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($topics)) {
        echo "<p>No topics found for this course.</p>";
    } else {
        foreach ($topics as $topic) {
            echo "<h4>Topic: " . htmlspecialchars($topic['title']) . " (ID: {$topic['id']})</h4>";
            
            $stmt = $pdo->prepare("SELECT * FROM course_materials WHERE topic_id = ? ORDER BY `order`, created_at");
            $stmt->execute([$topic['id']]);
            $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($materials)) {
                echo "<p>No materials in this topic.</p>";
            } else {
                echo "<ul>";
                foreach ($materials as $material) {
                    echo "<li>" . htmlspecialchars($material['title']) . " (" . $material['type'] . ")</li>";
                }
                echo "</ul>";
            }
        }
    }
} catch (PDOException $e) {
    echo "<p>Error fetching topics: " . $e->getMessage() . "</p>";
}
?>

<h3>Test Add Material Form</h3>
<form method="post" action="">
    <input type="hidden" name="add_material_direct" value="1">
    
    <div style="margin-bottom: 10px;">
        <label>Material Title:</label><br>
        <input type="text" name="material_title" required style="width: 300px;">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Material Type:</label><br>
        <select name="material_type" required style="width: 300px;">
            <option value="">Select Type</option>
            <option value="video">Video</option>
            <option value="audio">Audio</option>
            <option value="document">Document</option>
            <option value="image">Image</option>
            <option value="presentation">Presentation</option>
            <option value="link">External Link</option>
        </select>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>External URL (for link type):</label><br>
        <input type="url" name="external_url" style="width: 300px;">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Description:</label><br>
        <textarea name="material_description" style="width: 300px; height: 60px;"></textarea>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Duration (minutes):</label><br>
        <input type="number" name="duration" style="width: 100px;">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Order:</label><br>
        <input type="number" name="material_order" value="0" style="width: 100px;">
    </div>
    
    <button type="submit" style="padding: 10px 20px;">Add Material</button>
</form>

<p><a href="course-details.php?id=<?= $courseId ?>">← Back to Course Details</a></p>