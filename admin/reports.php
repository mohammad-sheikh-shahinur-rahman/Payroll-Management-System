<?php
/**
 * Reports & Analytics Dashboard
 * Comprehensive reporting and analytical views for administrators
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$page_title = "Reports & Analytics";
require_once '../includes/header.php';

// Get date range filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_type = $_GET['report_type'] ?? 'overview';

try {
    // Get overview statistics
    $stmt = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active'");
    $total_employees = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM salary_slips");
    $total_slips = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT SUM(s.net_salary) FROM salary_slips ss JOIN salaries s ON ss.salary_id = s.id");
    $total_payroll = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'");
    $pending_leaves = $stmt->fetchColumn();
    
    // Get monthly salary data for chart
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(ss.generated_at, '%Y-%m') as month,
               SUM(s.net_salary) as total_salary,
               COUNT(*) as slip_count
        FROM salary_slips ss
        JOIN salaries s ON ss.salary_id = s.id
        WHERE ss.generated_at BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(ss.generated_at, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$start_date, $end_date]);
    $monthly_data = $stmt->fetchAll();
    
    // Get department-wise salary distribution
    $stmt = $pdo->prepare("
        SELECT e.department,
               COUNT(DISTINCT e.id) as employee_count,
               AVG(s.net_salary) as avg_salary,
               SUM(s.net_salary) as total_salary
        FROM employees e
        LEFT JOIN salaries s ON e.id = s.employee_id
        LEFT JOIN salary_slips ss ON s.id = ss.salary_id
        WHERE e.status = 'active'
        AND (ss.generated_at BETWEEN ? AND ? OR ss.generated_at IS NULL)
        GROUP BY e.department
        ORDER BY total_salary DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $department_data = $stmt->fetchAll();
    
    // Get attendance statistics
    $stmt = $pdo->prepare("
        SELECT DATE(a.check_in_time) as date,
               COUNT(*) as check_ins,
               COUNT(a.check_out_time) as check_outs
        FROM attendance a
        WHERE a.check_in_time BETWEEN ? AND ?
        GROUP BY DATE(a.check_in_time)
        ORDER BY date DESC
        LIMIT 30
    ");
    $stmt->execute([$start_date, $end_date]);
    $attendance_data = $stmt->fetchAll();
    
    // Get leave statistics
    $stmt = $pdo->prepare("
        SELECT lr.leave_type,
               COUNT(*) as total_requests,
               SUM(CASE WHEN lr.status = 'approved' THEN 1 ELSE 0 END) as approved,
               SUM(CASE WHEN lr.status = 'rejected' THEN 1 ELSE 0 END) as rejected,
               SUM(CASE WHEN lr.status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM leave_requests lr
        WHERE lr.created_at BETWEEN ? AND ?
        GROUP BY lr.leave_type
    ");
    $stmt->execute([$start_date, $end_date]);
    $leave_data = $stmt->fetchAll();
    
    // Get top earners
    $stmt = $pdo->prepare("
        SELECT CONCAT(e.first_name, ' ', e.last_name) as employee_name,
               e.employee_id,
               e.department,
               AVG(s.net_salary) as avg_salary,
               COUNT(ss.slip_id) as slip_count
        FROM employees e
        JOIN salaries s ON e.id = s.employee_id
        JOIN salary_slips ss ON s.id = ss.salary_id
        WHERE ss.generated_at BETWEEN ? AND ?
        GROUP BY e.id
        ORDER BY avg_salary DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $top_earners = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $total_employees = $total_slips = $total_payroll = $pending_leaves = 0;
    $monthly_data = $department_data = $attendance_data = $leave_data = $top_earners = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up me-2"></i>Reports & Analytics</h2>
    <div class="btn-group" role="group">
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="exportDropdown">
                <li><a class="dropdown-item" href="javascript:exportPDF('salary_report')"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><h6 class="dropdown-header">Specific Reports</h6></li>
                <li><a class="dropdown-item" href="javascript:exportPDF('attendance_report')"><i class="bi bi-file-pdf me-2"></i>Attendance PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportPDF('leave_report')"><i class="bi bi-file-pdf me-2"></i>Leave PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportPDF('department_analysis')"><i class="bi bi-file-pdf me-2"></i>Department PDF</a></li>
            </ul>
        </div>
        <button class="btn btn-primary" onclick="printReport()">
            <i class="bi bi-printer me-2"></i>Print
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-funnel me-2"></i>Report Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row">
            <div class="col-md-3">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" 
                       value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" 
                       value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-3">
                <label for="report_type" class="form-label">Report Type</label>
                <select class="form-select" id="report_type" name="report_type">
                    <option value="overview" <?php echo $report_type == 'overview' ? 'selected' : ''; ?>>Overview</option>
                    <option value="salary" <?php echo $report_type == 'salary' ? 'selected' : ''; ?>>Salary Analysis</option>
                    <option value="attendance" <?php echo $report_type == 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                    <option value="leave" <?php echo $report_type == 'leave' ? 'selected' : ''; ?>>Leave Analysis</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bi bi-search me-2"></i>Generate Report
                </button>
                <a href="reports.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Overview Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $total_employees; ?></h4>
                        <small>Total Employees</small>
                    </div>
                    <i class="bi bi-people-fill fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $total_slips; ?></h4>
                        <small>Salary Slips</small>
                    </div>
                    <i class="bi bi-file-earmark-text fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0">$<?php echo number_format($total_payroll, 2); ?></h4>
                        <small>Total Payroll</small>
                    </div>
                    <i class="bi bi-currency-dollar fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $pending_leaves; ?></h4>
                        <small>Pending Leaves</small>
                    </div>
                    <i class="bi bi-clock fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>Monthly Salary Trend
                </h5>
            </div>
            <div class="card-body">
                <canvas id="salaryChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-pie-chart me-2"></i>Department Distribution
                </h5>
            </div>
            <div class="card-body">
                <canvas id="departmentChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Reports -->
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-trophy me-2"></i>Top Earners
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($top_earners)): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-inbox fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No data available.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th>Avg Salary</th>
                                    <th>Slips</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_earners as $earner): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($earner['employee_name']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($earner['employee_id']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($earner['department']); ?></td>
                                        <td>
                                            <strong class="text-success">$<?php echo number_format($earner['avg_salary'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $earner['slip_count']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-calendar-check me-2"></i>Leave Statistics
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($leave_data)): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-inbox fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No leave data available.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Leave Type</th>
                                    <th>Total</th>
                                    <th>Approved</th>
                                    <th>Rejected</th>
                                    <th>Pending</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leave_data as $leave): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($leave['leave_type']); ?></span>
                                        </td>
                                        <td><?php echo $leave['total_requests']; ?></td>
                                        <td>
                                            <span class="badge bg-success"><?php echo $leave['approved']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger"><?php echo $leave['rejected']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning"><?php echo $leave['pending']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Department Analysis -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-building me-2"></i>Department Analysis
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($department_data)): ?>
            <div class="text-center py-3">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No department data available.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Employees</th>
                            <th>Average Salary</th>
                            <th>Total Salary</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_dept_salary = array_sum(array_column($department_data, 'total_salary'));
                        foreach ($department_data as $dept): 
                            $percentage = $total_dept_salary > 0 ? ($dept['total_salary'] / $total_dept_salary) * 100 : 0;
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($dept['department']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $dept['employee_count']; ?></span>
                                </td>
                                <td>
                                    <strong>$<?php echo number_format($dept['avg_salary'], 2); ?></strong>
                                </td>
                                <td>
                                    <strong class="text-success">$<?php echo number_format($dept['total_salary'], 2); ?></strong>
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo $percentage; ?>%">
                                            <?php echo number_format($percentage, 1); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Salary Trend Chart
const salaryCtx = document.getElementById('salaryChart').getContext('2d');
const salaryChart = new Chart(salaryCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column(array_reverse($monthly_data), 'month')); ?>,
        datasets: [{
            label: 'Total Salary',
            data: <?php echo json_encode(array_column(array_reverse($monthly_data), 'total_salary')); ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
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

// Department Distribution Chart
const deptCtx = document.getElementById('departmentChart').getContext('2d');
const deptChart = new Chart(deptCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($department_data, 'department')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($department_data, 'total_salary')); ?>,
            backgroundColor: [
                '#0d6efd',
                '#198754',
                '#ffc107',
                '#dc3545',
                '#6f42c1',
                '#fd7e14'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
            }
        }
    }
});


function exportPDF(reportType) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    let url = '../pdf/generate.php?type=' + reportType;
    url += '&start_date=' + encodeURIComponent(startDate);
    url += '&end_date=' + encodeURIComponent(endDate);
    url += '&download=1';
    
    // Add CSRF token if available
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value;
    if (csrfToken) {
        url += '&csrf_token=' + encodeURIComponent(csrfToken);
    }
    
    window.open(url, '_blank');
}

function exportCSV() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    window.open(currentUrl.toString(), '_blank');
}

function exportReport() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    window.open(currentUrl.toString(), '_blank');
}

function printReport() {
    window.print();
}
</script>

<?php require_once '../includes/footer.php'; ?>
