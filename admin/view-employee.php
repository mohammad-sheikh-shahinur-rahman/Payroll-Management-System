<?php
$page_title = "View Employee";
require_once '../includes/header.php';

// Check if user is admin
if ($_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

// Get employee ID from URL
$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$employee_id) {
    header('Location: employees.php');
    exit();
}

// Get employee data
try {
    $stmt = $pdo->prepare("
        SELECT e.*, 
               CONCAT(e.first_name, ' ', e.last_name) as full_name,
               COUNT(s.id) as salary_records,
               AVG(s.net_salary) as avg_salary,
               MAX(s.net_salary) as max_salary,
               MIN(s.net_salary) as min_salary
        FROM employees e 
        LEFT JOIN salaries s ON e.id = s.employee_id 
        WHERE e.id = ?
        GROUP BY e.id
    ");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        header('Location: employees.php');
        exit();
    }
    
    // Get salary history
    $stmt = $pdo->prepare("
        SELECT * FROM salaries 
        WHERE employee_id = ? 
        ORDER BY year DESC, month DESC 
        LIMIT 12
    ");
    $stmt->execute([$employee_id]);
    $salary_history = $stmt->fetchAll();
    
    // Get attendance statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
            SUM(overtime_hours) as total_overtime
        FROM attendance 
        WHERE employee_id = ? AND YEAR(date) = YEAR(CURDATE())
    ");
    $stmt->execute([$employee_id]);
    $attendance_stats = $stmt->fetch();
    
    // Get leave requests
    $stmt = $pdo->prepare("
        SELECT * FROM leave_requests 
        WHERE employee_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$employee_id]);
    $leave_requests = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Error loading employee: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person me-2"></i>Employee Details</h2>
    <div>
        <a href="edit-employee.php?id=<?= $employee['id'] ?>" class="btn btn-warning">
            <i class="bi bi-pencil me-2"></i>Edit Employee
        </a>
        <a href="employees.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-2"></i>Back to Employees
        </a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Employee Information -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-person-circle me-2"></i>Employee Profile
                </h5>
            </div>
            <div class="card-body text-center">
                <?php if (!empty($employee['photo']) && file_exists('../uploads/photos/' . $employee['photo'])): ?>
                    <img src="../uploads/photos/<?= htmlspecialchars($employee['photo']) ?>" 
                         alt="Employee Photo" class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 150px; height: 150px;">
                        <i class="bi bi-person text-muted" style="font-size: 4rem;"></i>
                    </div>
                <?php endif; ?>
                
                <h4><?= htmlspecialchars($employee['full_name']) ?></h4>
                <p class="text-muted"><?= htmlspecialchars($employee['position']) ?></p>
                <span class="badge <?= $employee['status'] == 'active' ? 'bg-success' : 'bg-danger' ?> fs-6">
                    <?= ucfirst($employee['status']) ?>
                </span>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-info-circle me-2"></i>Basic Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-4"><strong>Employee ID:</strong></div>
                    <div class="col-8"><?= htmlspecialchars($employee['employee_id']) ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4"><strong>Department:</strong></div>
                    <div class="col-8"><?= htmlspecialchars($employee['department']) ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4"><strong>Hire Date:</strong></div>
                    <div class="col-8"><?= date('M j, Y', strtotime($employee['hire_date'])) ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4"><strong>Basic Salary:</strong></div>
                    <div class="col-8"><?= formatCurrency($employee['salary']) ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4"><strong>Email:</strong></div>
                    <div class="col-8"><?= htmlspecialchars($employee['email']) ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4"><strong>Phone:</strong></div>
                    <div class="col-8"><?= htmlspecialchars($employee['phone']) ?: 'N/A' ?></div>
                </div>
                <?php if ($employee['address']): ?>
                <div class="row mb-2">
                    <div class="col-4"><strong>Address:</strong></div>
                    <div class="col-8"><?= nl2br(htmlspecialchars($employee['address'])) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Statistics and History -->
    <div class="col-lg-8">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card border-left-primary">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Salary Records
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?= $employee['salary_records'] ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-cash-stack fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card border-left-success">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Avg Salary
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?= formatCurrency($employee['avg_salary'] ?? 0) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-graph-up fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card border-left-info">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Present Days
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?= $attendance_stats['present_days'] ?? 0 ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card border-left-warning">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Overtime Hours
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?= number_format($attendance_stats['total_overtime'] ?? 0, 1) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="bi bi-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Salary History -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-cash-stack me-2"></i>Salary History
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($salary_history)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Month/Year</th>
                                    <th>Basic Salary</th>
                                    <th>Allowances</th>
                                    <th>Deductions</th>
                                    <th>Net Salary</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($salary_history as $salary): ?>
                                    <tr>
                                        <td><?= date('M Y', mktime(0, 0, 0, $salary['month'], 1, $salary['year'])) ?></td>
                                        <td><?= formatCurrency($salary['basic_salary']) ?></td>
                                        <td><?= formatCurrency($salary['hra'] + $salary['transport_allowance'] + $salary['food_allowance'] + $salary['other_allowances'] + $salary['bonus'] + $salary['overtime']) ?></td>
                                        <td><?= formatCurrency($salary['tax'] + $salary['loan'] + $salary['pf'] + $salary['absence_deduction'] + $salary['other_deductions']) ?></td>
                                        <td><strong><?= formatCurrency($salary['net_salary']) ?></strong></td>
                                        <td>
                                            <span class="badge <?= $salary['status'] == 'paid' ? 'bg-success' : 'bg-warning' ?>">
                                                <?= ucfirst($salary['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No salary records found.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Leave Requests -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-calendar-event me-2"></i>Recent Leave Requests
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($leave_requests)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Days</th>
                                    <th>Status</th>
                                    <th>Applied On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leave_requests as $leave): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-info"><?= ucfirst($leave['leave_type']) ?></span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($leave['start_date'])) ?></td>
                                        <td><?= date('M j, Y', strtotime($leave['end_date'])) ?></td>
                                        <td><?= $leave['days_requested'] ?></td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch ($leave['status']) {
                                                case 'approved': $status_class = 'bg-success'; break;
                                                case 'rejected': $status_class = 'bg-danger'; break;
                                                default: $status_class = 'bg-warning'; break;
                                            }
                                            ?>
                                            <span class="badge <?= $status_class ?>">
                                                <?= ucfirst($leave['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($leave['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No leave requests found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
