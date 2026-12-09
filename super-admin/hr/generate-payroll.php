<?php
require '../settings.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$month = $_POST['month'] ?? '';
$payment_date = $_POST['payment_date'] ?? '';
$department = $_POST['department'] ?? '';

// "2025-01" from <input type="month">; payroll.month stores the 1st of that month.
$month_date = preg_match('/^\d{4}-\d{2}$/', $month) ? $month . '-01' : '';

if (empty($month_date) || empty($payment_date)) {
    echo json_encode(['success' => false, 'message' => 'Required fields are missing']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Get staff members based on department filter
    // Active staff (status = 1). A staff member's own salary wins over their
    // designation's default; the department may be set on either record.
    $staff_query = "SELECT s.*, d.department,
                          COALESCE(s.salary, ds.salary, 0) AS basic_salary
                   FROM staffs s
                   LEFT JOIN designations ds ON s.designation_id = ds.id
                   LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
                   WHERE s.status = 1";

    if (!empty($department)) {
        $staff_query .= " AND COALESCE(s.department_id, ds.department_id) = ?";
    }
    
    $stmt = $pdo->prepare($staff_query);
    if (!empty($department)) {
        $stmt->execute([$department]);
    } else {
        $stmt->execute();
    }
    
    $staff_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $generated_count = 0;
    foreach ($staff_members as $staff) {
        // Check if payroll already exists for this staff member and month
        $check_query = "SELECT id FROM payroll WHERE staff_id = ? AND month = ?";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute([$staff['id'], $month_date]);

        if ($check_stmt->fetchColumn()) {
            continue; // Skip if payroll already exists
        }
        
        // Calculate allowances
        $allowances_query = "SELECT SUM(amount) as total 
                           FROM staff_allowances 
                           WHERE staff_id = ? 
                           AND status = 'active'";
        $allowances_stmt = $pdo->prepare($allowances_query);
        $allowances_stmt->execute([$staff['id']]);
        $total_allowances = $allowances_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Calculate deductions
        $deductions_query = "SELECT SUM(amount) as total 
                           FROM staff_deductions 
                           WHERE staff_id = ? 
                           AND status = 'active'";
        $deductions_stmt = $pdo->prepare($deductions_query);
        $deductions_stmt->execute([$staff['id']]);
        $total_deductions = $deductions_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Calculate net salary
        $net_salary = $staff['basic_salary'] + $total_allowances - $total_deductions;
        
        // Insert payroll record
        $insert_query = "INSERT INTO payroll (
            staff_id, 
            month,
            basic_salary, 
            total_allowances, 
            total_deductions, 
            net_salary, 
            payment_date, 
            status, 
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        
        $insert_stmt = $pdo->prepare($insert_query);
        $insert_stmt->execute([
            $staff['id'],
            $month_date,
            $staff['basic_salary'],
            $total_allowances,
            $total_deductions,
            $net_salary,
            $payment_date
        ]);
        
        $generated_count++;
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully generated payroll for $generated_count staff members"
    ]);
    
} catch (PDOException $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('generate-payroll: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Could not generate payroll. Please try again.'
    ]);
} 