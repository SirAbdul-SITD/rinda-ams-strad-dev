<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';

// Validate penalty ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid penalty ID');
}

$penalty_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

try {
    // Fetch penalty details with staff and department information
    $query = "SELECT p.*, s.first_name, s.last_name, s.email, d.department 
              FROM penalties p 
              JOIN staffs s ON p.staff_id = s.id 
              LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id)) 
              WHERE p.id = ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$penalty_id]);
    $penalty = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$penalty) {
        die('Penalty not found');
    }
} catch (PDOException $e) {
    error_log('view-penalty.php: ' . $e->getMessage());
    die('Could not load the penalty. Please try again.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>View Penalty | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="icon" href="<?php require_once __DIR__ . '/../../includes/school-logo.php'; echo school_logo_src('../assets/images/logo.jpg'); ?>">
    <link rel="stylesheet" href="../css/simplebar.css">
    <link href="../overpass-font.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/feather.css">
    <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
    <style>
        .card {
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        .status-pending {
            background-color: #fff3e0;
            color: #ef6c00;
        }
        .status-resolved {
            background-color: #e3f2fd;
            color: #1565c0;
        }
    </style>
    <?php require_once __DIR__ . '/../../includes/ask-ui.php'; echo ask_head_script('../ui/', (string) @filemtime(__DIR__ . '/../ui/ask.js')); ?>
</head>
<body class="vertical light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Penalty Details</h4>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="text-muted">Employee</h6>
                                <p class="mb-0"><?= htmlspecialchars($penalty['first_name'] . ' ' . $penalty['last_name']) ?></p>
                                <small class="text-muted"><?= htmlspecialchars($penalty['email']) ?></small>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">Department</h6>
                                <p class="mb-0"><?= htmlspecialchars($penalty['department'] ?? 'N/A') ?></p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="text-muted">Penalty Type</h6>
                                <p class="mb-0"><?= ucfirst(htmlspecialchars($penalty['type'])) ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">Amount</h6>
                                <p class="mb-0">&#8358;<?= number_format((float) $penalty['amount'], 2) ?></p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="text-muted">Date</h6>
                                <p class="mb-0"><?= date('F d, Y', strtotime($penalty['date'])) ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">Status</h6>
                                <span class="status-badge status-<?= $penalty['status'] === 'resolved' ? 'resolved' : 'pending' ?>">
                                    <?= htmlspecialchars(hr_penalty_word((string) $penalty['status']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-muted">Description</h6>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($penalty['description'])) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-secondary" onclick="window.close()">Close</button>
                        <?php if ($penalty['status'] !== 'resolved'): ?>
                        <button type="button" class="btn btn-success" onclick="resolvePenalty(<?= $penalty_id ?>)">Mark settled</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
    <script src="../js/bootstrap.min.js"></script>
    <script>
        function resolvePenalty(id) {
            if (confirm('Mark this penalty settled? Use this when it was paid or you let it go.')) {
                $.ajax({
                    url: 'resolve-penalty.php',
                    type: 'POST',
                    data: { id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            location.reload();
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function() {
                        alert('The penalty could not be settled. Please try again.');
                    }
                });
            }
        }
    </script>
</body>
</html> 