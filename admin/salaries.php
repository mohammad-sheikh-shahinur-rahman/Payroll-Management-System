<?php
/**
 * Salary Management Page
 * Manage employee salaries, process payments, and view salary history
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle salary deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $salary_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM salaries WHERE id = ?");
        $stmt->execute([$salary_id]);
        $message = "Salary record deleted successfully.";
        logSecurityEvent('Delete Salary', "Deleted salary record ID: $salary_id");
    } catch(PDOException $e) {
        $error = "Error deleting salary record: " . $e->getMessage();
    }
}

// Get all salary records with employee details
try {
    $stmt = $pdo->query("
        SELECT s.*, e.name, e.employee_id, e.department, e.designation
        FROM salaries s 
        JOIN employees e ON s.employee_id = e.id 
        ORDER BY s.year DESC, s.month DESC, e.name
    ");
    $salaries = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading salary records: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-cash-stack me-2"></i>Salary Management</h2>
    <div class="btn-group" role="group">
        <a href="add-salary.php" class="btn btn-primary">
            <i class="bi bi-plus me-2"></i>Add Record
        </a>
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="salaryExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="salaryExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportSalariesPDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportSalariesCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
            </ul>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search employees...">
                </div>
            </div>
            <div class="col-md-2">
                <select class="form-select" id="monthFilter">
                    <option value="">All Months</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo getMonthName($i); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" id="yearFilter">
                    <option value="">All Years</option>
                    <?php for ($year = date('Y'); $year >= date('Y') - 5; $year--): ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" id="departmentFilter">
                    <option value="">All Departments</option>
                    <option value="IT">IT</option>
                    <option value="Human Resources">Human Resources</option>
                    <option value="Finance">Finance</option>
                    <option value="Marketing">Marketing</option>
                    <option value="Sales">Sales</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Salary Records Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-table me-2"></i>
            Salary Records (<?php echo count($salaries); ?> records)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover export-table">
                <thead>
                    <tr>
                        <th>Employee</th>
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
                    <?php foreach ($salaries as $salary): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($salary['name']); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($salary['employee_id']); ?> | 
                                        <?php echo htmlspecialchars($salary['designation']); ?>
                                    </small>
                                    <br>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($salary['department']); ?></span>
                                </div>
                            </td>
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
                                <br>
                                <small class="text-muted">
                                    HRA: <?php echo formatCurrency($salary['hra']); ?> | 
                                    Bonus: <?php echo formatCurrency($salary['bonus']); ?>
                                </small>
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
                                <br>
                                <small class="text-muted">
                                    Tax: <?php echo formatCurrency($salary['tax_deduction']); ?> | 
                                    PF: <?php echo formatCurrency($salary['pf_deduction']); ?>
                                </small>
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
                                <div class="btn-group btn-group-sm">
                                    <a href="view-salary.php?id=<?php echo $salary['id']; ?>" 
                                       class="btn btn-outline-primary" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="edit-salary.php?id=<?php echo $salary['id']; ?>" 
                                       class="btn btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="generate-slip.php?salary_id=<?php echo $salary['id']; ?>" 
                                       class="btn btn-outline-info" title="Generate Slip">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </a>
                                    <a href="?delete=<?php echo $salary['id']; ?>" 
                                       class="btn btn-outline-danger delete-btn" title="Delete"
                                       onclick="return confirm('Are you sure you want to delete this salary record?')">
                                        <i class="bi bi-trash"></i>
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

<!-- Summary Cards -->
<div class="row mt-4">
    <div class="col-md-3 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Salary Paid</h6>
                        <h4 class="mb-0">
                            <?php 
                            $total_paid = array_sum(array_column(array_filter($salaries, function($s) { 
                                return $s['status'] == 'paid'; 
                            }), 'net_salary'));
                            echo formatCurrency($total_paid);
                            ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-cash-stack fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Pending Salaries</h6>
                        <h4 class="mb-0">
                            <?php 
                            $pending_count = count(array_filter($salaries, function($s) { 
                                return $s['status'] == 'pending'; 
                            }));
                            echo $pending_count;
                            ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-clock fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Average Salary</h6>
                        <h4 class="mb-0">
                            <?php 
                            $avg_salary = count($salaries) > 0 ? array_sum(array_column($salaries, 'net_salary')) / count($salaries) : 0;
                            echo formatCurrency($avg_salary);
                            ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-graph-up fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Records</h6>
                        <h4 class="mb-0"><?php echo count($salaries); ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-list-ul fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Options -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-download me-2"></i>
            Export Options
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-2">
                <button class="btn btn-outline-success w-100 export-btn" data-format="csv">
                    <i class="bi bi-file-earmark-csv me-2"></i>Export to CSV
                </button>
            </div>
            <div class="col-md-3 mb-2">
                <button class="btn btn-outline-primary w-100 export-btn" data-format="excel">
                    <i class="bi bi-file-earmark-excel me-2"></i>Export to Excel
                </button>
            </div>
            <div class="col-md-3 mb-2">
                <button class="btn btn-outline-warning w-100 print-btn">
                    <i class="bi bi-printer me-2"></i>Print Report
                </button>
            </div>
            <div class="col-md-3 mb-2">
                <a href="salary-report.php" class="btn btn-outline-info w-100">
                    <i class="bi bi-graph-up me-2"></i>Detailed Report
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Filter functionality
$(document).ready(function() {
    // Search functionality
    $('#searchInput').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
    
    // Month filter
    $('#monthFilter').on('change', function() {
        var month = $(this).val();
        $('table tbody tr').each(function() {
            var rowMonth = $(this).find('td:eq(1)').text().toLowerCase();
            if (month === '' || rowMonth.indexOf(month) > -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Year filter
    $('#yearFilter').on('change', function() {
        var year = $(this).val();
        $('table tbody tr').each(function() {
            var rowYear = $(this).find('td:eq(1)').text().toLowerCase();
            if (year === '' || rowYear.indexOf(year) > -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Status filter
    $('#statusFilter').on('change', function() {
        var status = $(this).val().toLowerCase();
        $('table tbody tr').each(function() {
            var rowStatus = $(this).find('td:eq(6)').text().toLowerCase();
            if (status === '' || rowStatus === status) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Department filter
    $('#departmentFilter').on('change', function() {
        var dept = $(this).val().toLowerCase();
        $('table tbody tr').each(function() {
            var rowDept = $(this).find('td:eq(0)').text().toLowerCase();
            if (dept === '' || rowDept.indexOf(dept) > -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
});

function exportSalariesCSV() {
    let csv = 'Employee ID,Name,Department,Designation,Basic Salary,Allowances,Deductions,Net Salary,Status\n';
    $('table tbody tr:visible').each(function() {
        const cells = $(this).find('td');
        const row = Array.from(cells).map(cell => '"' + $(cell).text().trim().replace(/"/g, '""') + '"').join(',');
        csv += row + '\n';
    });
    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = 'salaries_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportSalariesPDF() {
    const month = document.getElementById('monthFilter')?.value || '';
    const year = document.getElementById('yearFilter')?.value || new Date().getFullYear();
    
    let url = '../pdf/generate.php?type=salary_report';
    if (month) {
        url += '&start_date=' + year + '-' + String(month).padStart(2, '0') + '-01';
        url += '&end_date=' + year + '-' + String(month).padStart(2, '0') + '-31';
    } else {
        url += '&start_date=' + year + '-01-01';
        url += '&end_date=' + year + '-12-31';
    }
    url += '&download=1';
    
    window.open(url, '_blank');
}
</script>

<?php require_once '../includes/footer.php'; ?>
