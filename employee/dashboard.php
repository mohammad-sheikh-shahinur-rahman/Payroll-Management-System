<?php
/**
 * Employee Dashboard
 * Personal dashboard for employees to view salary slips and statistics
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/header.php';

// Check if user is employee
if ($_SESSION['user_role'] != 'employee') {
    header('Location: ../login.php');
    exit();
}

$employee_id = $_SESSION['employee_id'];

try {
    // Get employee details
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        die('Employee not found.');
    }
    
    // Get salary statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_slips,
            SUM(net_salary) as total_earned,
            AVG(net_salary) as avg_salary,
            MAX(net_salary) as highest_salary,
            MIN(net_salary) as lowest_salary
        FROM salaries 
        WHERE employee_id = ?
    ");
    $stmt->execute([$employee_id]);
    $salary_stats = $stmt->fetch();
    
    // Get recent salary records
    $stmt = $pdo->prepare("
        SELECT s.*, ss.slip_id, ss.generated_at
        FROM salaries s 
        LEFT JOIN salary_slips ss ON s.id = ss.salary_id 
        WHERE s.employee_id = ? 
        ORDER BY s.year DESC, s.month DESC 
        LIMIT 6
    ");
    $stmt->execute([$employee_id]);
    $recent_salaries = $stmt->fetchAll();
    
    // Get salary trend data for chart
    $stmt = $pdo->prepare("
        SELECT month, year, net_salary 
        FROM salaries 
        WHERE employee_id = ? 
        ORDER BY year DESC, month DESC 
        LIMIT 12
    ");
    $stmt->execute([$employee_id]);
    $salary_trend = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Employee Dashboard</h2>
    <div class="text-muted">
        <i class="bi bi-calendar me-1"></i>
        <?php echo date('F j, Y'); ?>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Welcome Section -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4 class="mb-2">
                    Welcome back, <?php echo htmlspecialchars($employee['name']); ?>! 👋
                </h4>
                <p class="text-muted mb-0">
                    Employee ID: <?php echo htmlspecialchars($employee['employee_id']); ?> | 
                    <?php echo htmlspecialchars($employee['designation']); ?> | 
                    <?php echo htmlspecialchars($employee['department']); ?>
                </p>
                <p class="text-muted mb-0">
                    Joined: <?php echo date('M j, Y', strtotime($employee['joining_date'])); ?> | 
                    Status: <span class="badge bg-success">Active</span>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <?php if ($employee['photo']): ?>
                    <img src="../uploads/photos/<?php echo htmlspecialchars($employee['photo']); ?>" 
                         alt="Employee Photo" class="rounded-circle" width="80" height="80">
                <?php else: ?>
                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                         style="width: 80px; height: 80px;">
                        <i class="bi bi-person text-white fs-1"></i>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Total Salary Slips</div>
                    <div class="card-number"><?php echo $salary_stats['total_slips']; ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="dashboard-card orange">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Total Earned</div>
                    <div class="card-number"><?php echo formatCurrency($salary_stats['total_earned']); ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="dashboard-card green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Average Salary</div>
                    <div class="card-number"><?php echo formatCurrency($salary_stats['avg_salary']); ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="dashboard-card purple">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Highest Salary</div>
                    <div class="card-number"><?php echo formatCurrency($salary_stats['highest_salary']); ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-trophy"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Salary Trend Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>
                    Salary Trend (Last 12 Months)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="salaryTrendChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-lightning me-2"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="view-slip.php" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text me-2"></i>
                        View My Salary Slips
                    </a>
                    <a href="profile.php" class="btn btn-outline-info">
                        <i class="bi bi-person me-2"></i>
                        Update Profile
                    </a>
                    <a href="change-password.php" class="btn btn-outline-warning">
                        <i class="bi bi-lock me-2"></i>
                        Change Password
                    </a>
                    <a href="../logout.php" class="btn btn-outline-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Salary Records -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Recent Salary Records
                </h5>
                <a href="view-slip.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-eye me-1"></i>View All
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Basic Salary</th>
                                <th>Allowances</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_salaries as $salary): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo getMonthName($salary['month']) . ' ' . $salary['year']; ?></strong>
                                            <br>
                                            <small class="text-muted">ID: <?php echo $salary['id']; ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-primary">
                                            <?php echo formatCurrency($salary['basic_salary']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total_allowances = $salary['hra'] + $salary['transport_allowance'] + 
                                                          $salary['food_allowance'] + $salary['other_allowances'] + 
                                                          $salary['bonus'] + $salary['overtime'];
                                        ?>
                                        <span class="fw-bold text-success">
                                            <?php echo formatCurrency($total_allowances); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total_deductions = $salary['tax_deduction'] + $salary['loan_deduction'] + 
                                                           $salary['pf_deduction'] + $salary['absence_deduction'] + 
                                                           $salary['other_deductions'];
                                        ?>
                                        <span class="fw-bold text-danger">
                                            <?php echo formatCurrency($total_deductions); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold fs-5 text-success">
                                            <?php echo formatCurrency($salary['net_salary']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($salary['status'] == 'paid'): ?>
                                            <span class="badge bg-success">Paid</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($salary['slip_id']): ?>
                                            <div class="btn-group btn-group-sm">
                                                <a href="../pdf/generate.php?slip_id=<?php echo $salary['slip_id']; ?>" 
                                                   class="btn btn-outline-primary" target="_blank" title="View Slip">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="../pdf/generate.php?slip_id=<?php echo $salary['slip_id']; ?>&download=1" 
                                                   class="btn btn-outline-success" title="Download PDF">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">No slip generated</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Salary trend chart data
var chartData = {
    labels: [<?php echo implode(',', array_map(function($salary) { 
        return '"' . getMonthName($salary['month']) . ' ' . $salary['year'] . '"'; 
    }, array_reverse($salary_trend))); ?>],
    datasets: [{
        label: 'Net Salary',
        data: [<?php echo implode(',', array_map(function($salary) { 
            return $salary['net_salary']; 
        }, array_reverse($salary_trend))); ?>],
        backgroundColor: 'rgba(13, 110, 253, 0.2)',
        borderColor: 'rgba(13, 110, 253, 1)',
        borderWidth: 2,
        fill: true,
        tension: 0.4
    }]
};

// Initialize chart when page loads
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('salaryTrendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
