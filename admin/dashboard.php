<?php
/**
 * Admin Dashboard
 * Main dashboard for administrators with system statistics and metrics
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/header.php';

// Get dashboard statistics
try {
    // Test database connection first
    $pdo->query("SELECT 1");
    
    // Total employees
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
    $totalEmployees = $stmt->fetch()['total'];
    
    // Total salary paid this month
    $currentMonth = date('n');
    $currentYear = date('Y');
    $stmt = $pdo->prepare("SELECT SUM(net_salary) as total FROM salaries WHERE month = ? AND year = ? AND status = 'paid'");
    $stmt->execute([$currentMonth, $currentYear]);
    $totalPaid = $stmt->fetch()['total'] ?? 0;
    
    // Pending salaries
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM salaries WHERE month = ? AND year = ? AND status = 'pending'");
    $stmt->execute([$currentMonth, $currentYear]);
    $pendingSalaries = $stmt->fetch()['total'];
    
    // Total salary slips generated
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM salary_slips");
    $totalSlips = $stmt->fetch()['total'];
    
    // Recent salary slips
    $stmt = $pdo->query("
        SELECT ss.slip_id, ss.generated_at, CONCAT(e.first_name, ' ', e.last_name) as name, e.employee_id, s.net_salary 
        FROM salary_slips ss 
        JOIN employees e ON ss.employee_id = e.id 
        JOIN salaries s ON ss.salary_id = s.id 
        ORDER BY ss.generated_at DESC 
        LIMIT 5
    ");
    $recentSlips = $stmt->fetchAll();
    
    // Department-wise salary distribution
    $stmt = $pdo->prepare("
        SELECT e.department, SUM(s.net_salary) as total_salary 
        FROM salaries s 
        JOIN employees e ON s.employee_id = e.id 
        WHERE s.month = ? AND s.year = ? 
        GROUP BY e.department
    ");
    $stmt->execute([$currentMonth, $currentYear]);
    $deptSalaries = $stmt->fetchAll();
    
    // Recent audit logs
    $stmt = $pdo->query("
        SELECT al.action, al.description, al.created_at, COALESCE(u.username, 'System') as username 
        FROM audit_log al 
        LEFT JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ");
    $recentLogs = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $errorCode = $e->getCode();
    if ($errorCode == 2002 || $errorCode == 2003) {
        $error = "Database connection failed. Please check if the MySQL server is running and accessible.";
    } elseif ($errorCode == 1045) {
        $error = "Database access denied. Please check the database credentials.";
    } elseif ($errorCode == 1049) {
        $dbName = config('db.name', 'amaderso_pay');
        $error = "Database '{$dbName}' does not exist. Please run the installation script.";
    } else {
        $error = "Error loading dashboard data: " . $e->getMessage();
    }

    // Initialize empty arrays to prevent further errors
    $totalEmployees = 0;
    $totalPaid = 0;
    $pendingSalaries = 0;
    $totalSlips = 0;
    $recentSlips = [];
    $deptSalaries = [];
    $recentLogs = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>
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

<!-- KPI Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Total Employees</div>
                    <div class="card-number"><?php echo $totalEmployees; ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="dashboard-card orange">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Total Paid (<?php echo getMonthName($currentMonth); ?>)</div>
                    <div class="card-number"><?php echo formatCurrency($totalPaid); ?></div>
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
                    <div class="card-label">Pending Salaries</div>
                    <div class="card-number"><?php echo $pendingSalaries; ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-clock"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="dashboard-card purple">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="card-label">Salary Slips Generated</div>
                    <div class="card-number"><?php echo $totalSlips; ?></div>
                </div>
                <div class="card-icon">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Tables Row -->
<div class="row">
    <!-- Department Salary Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>
                    Salary Distribution by Department (<?php echo getMonthName($currentMonth); ?>)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="salaryChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-activity me-2"></i>
                    Recent Activity
                </h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="list-group-item border-0 px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <small class="text-muted"><?php echo htmlspecialchars($log['action']); ?></small>
                                    <div class="small"><?php echo htmlspecialchars($log['description']); ?></div>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M j, H:i', strtotime($log['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Salary Slips -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    Recent Salary Slips
                </h5>
                <a href="generate-slip.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus me-1"></i>Generate New Slip
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Slip ID</th>
                                <th>Employee</th>
                                <th>Net Salary</th>
                                <th>Generated On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSlips as $slip): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary"><?php echo escapeOutput($slip['slip_id']); ?></span>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo escapeOutput($slip['name']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo escapeOutput($slip['employee_id']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-success">
                                            <?php echo formatCurrency($slip['net_salary']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('M j, Y H:i', strtotime($slip['generated_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="../pdf/generate.php?slip_id=<?php echo $slip['slip_id']; ?>" 
                                               class="btn btn-outline-primary" target="_blank">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="../pdf/generate.php?slip_id=<?php echo $slip['slip_id']; ?>&download=1" 
                                               class="btn btn-outline-success">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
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

<!-- Quick Actions -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-lightning me-2"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="employees.php" class="btn btn-outline-primary w-100">
                            <i class="bi bi-person-plus me-2"></i>
                            Add Employee
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="salaries.php" class="btn btn-outline-success w-100">
                            <i class="bi bi-cash-stack me-2"></i>
                            Manage Salaries
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="generate-slip.php" class="btn btn-outline-warning w-100">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Generate Slips
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="reports.php" class="btn btn-outline-info w-100">
                            <i class="bi bi-graph-up me-2"></i>
                            View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Chart data for department salary distribution
var chartData = {
    labels: [<?php 
        if (!empty($deptSalaries)) {
            echo implode(',', array_map(function($dept) { 
                return '"' . addslashes($dept['department']) . '"'; 
            }, $deptSalaries)); 
        } else {
            echo '"No Data"';
        }
    ?>],
    datasets: [{
        label: 'Total Salary',
        data: [<?php 
            if (!empty($deptSalaries)) {
                echo implode(',', array_map(function($dept) { 
                    return $dept['total_salary'] ?? 0; 
                }, $deptSalaries)); 
            } else {
                echo '0';
            }
        ?>],
        backgroundColor: [
            'rgba(13, 110, 253, 0.8)',
            'rgba(253, 126, 20, 0.8)',
            'rgba(40, 167, 69, 0.8)',
            'rgba(111, 66, 193, 0.8)',
            'rgba(220, 53, 69, 0.8)'
        ],
        borderColor: [
            'rgba(13, 110, 253, 1)',
            'rgba(253, 126, 20, 1)',
            'rgba(40, 167, 69, 1)',
            'rgba(111, 66, 193, 1)',
            'rgba(220, 53, 69, 1)'
        ],
        borderWidth: 1
    }]
};

// Initialize chart when page loads
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('salaryChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
