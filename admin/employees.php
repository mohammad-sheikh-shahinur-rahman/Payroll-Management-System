<?php
/**
 * Employee Management Page
 * Create, edit, delete, and manage employee records
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
$page_title = "Employee Management";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle employee deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $employee_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $message = "Employee deleted successfully.";
        logSecurityEvent('Delete Employee', "Deleted employee ID: $employee_id");
    } catch(PDOException $e) {
        $error = "Error deleting employee: " . $e->getMessage();
    }
}

// Get all employees
try {
    $stmt = $pdo->query("
        SELECT e.*, 
               CONCAT(e.first_name, ' ', e.last_name) as name,
               COUNT(s.id) as salary_records,
               MAX(s.net_salary) as latest_salary
        FROM employees e 
        LEFT JOIN salaries s ON e.id = s.employee_id 
        GROUP BY e.id 
        ORDER BY e.first_name, e.last_name
    ");
    $employees = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading employees: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people me-2"></i>Employee Management</h2>
    <div class="btn-group" role="group">
        <a href="add-employee.php" class="btn btn-primary">
            <i class="bi bi-person-plus me-2"></i>Add Employee
        </a>
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="employeeExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="employeeExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportEmployeesPDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportEmployeesCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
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
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search employees...">
                </div>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="departmentFilter">
                    <option value="">All Departments</option>
                    <option value="IT">IT</option>
                    <option value="Human Resources">Human Resources</option>
                    <option value="Finance">Finance</option>
                    <option value="Marketing">Marketing</option>
                    <option value="Sales">Sales</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Employees Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-table me-2"></i>
            Employee List (<?php echo count($employees); ?> employees)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover export-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Phone</th>
                        <th>Hire Date</th>
                        <th>Latest Salary</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                        <tr>
                            <td>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($employee['employee_id']); ?></span>
                            </td>
                            <td>
                                <?php if ($employee['photo']): ?>
                                    <img src="../uploads/photos/<?php echo htmlspecialchars($employee['photo']); ?>" 
                                         alt="Employee Photo" class="rounded-circle" width="40" height="40">
                                <?php else: ?>
                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" 
                                         style="width: 40px; height: 40px;">
                                        <i class="bi bi-person text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($employee['name']); ?></strong>
                                    <?php if ($employee['email']): ?>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($employee['email']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($employee['position']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo htmlspecialchars($employee['department']); ?></span>
                            </td>
                            <td>
                                <?php if ($employee['phone']): ?>
                                    <i class="bi bi-telephone me-1"></i>
                                    <?php echo htmlspecialchars($employee['phone']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($employee['hire_date'])); ?>
                                <br>
                                <small class="text-muted">
                                    <?php 
                                    $joining = new DateTime($employee['hire_date']);
                                    $now = new DateTime();
                                    $diff = $joining->diff($now);
                                    echo $diff->y . 'y ' . $diff->m . 'm';
                                    ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($employee['latest_salary']): ?>
                                    <span class="fw-bold text-success">
                                        <?php echo formatCurrency($employee['latest_salary']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">No salary data</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($employee['status'] == 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view-employee.php?id=<?php echo $employee['id']; ?>" 
                                       class="btn btn-outline-primary" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="edit-employee.php?id=<?php echo $employee['id']; ?>" 
                                       class="btn btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="add-salary.php?employee_id=<?php echo $employee['id']; ?>" 
                                       class="btn btn-outline-success" title="Add Salary">
                                        <i class="bi bi-cash-stack"></i>
                                    </a>
                                    <a href="?delete=<?php echo $employee['id']; ?>" 
                                       class="btn btn-outline-danger delete-btn" title="Delete"
                                       onclick="return confirm('Are you sure you want to delete this employee?')">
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
                    <i class="bi bi-printer me-2"></i>Print List
                </button>
            </div>
            <div class="col-md-3 mb-2">
                <a href="employee-report.php" class="btn btn-outline-info w-100">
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
    
    // Department filter
    $('#departmentFilter').on('change', function() {
        var dept = $(this).val().toLowerCase();
        $('table tbody tr').each(function() {
            var rowDept = $(this).find('td:eq(4)').text().toLowerCase();
            if (dept === '' || rowDept === dept) {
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
            var rowStatus = $(this).find('td:eq(7)').text().toLowerCase();
            if (status === '' || rowStatus === status) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
});

function exportEmployeesCSV() {
    let csv = 'Employee ID,First Name,Last Name,Email,Phone,Department,Designation,Status\n';
    document.querySelectorAll('table tbody tr').forEach(row => {
        if (row.style.display !== 'none') {
            const cells = row.querySelectorAll('td');
            const rowData = Array.from(cells).slice(0, 8).map(cell => '"' + cell.textContent.trim().replace(/"/g, '""') + '"').join(',');
            csv += rowData + '\n';
        }
    });
    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = 'employees_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportEmployeesPDF() {
    // Fetch employee list and generate PDF
    fetch('../pdf/generate.php?type=employee_list&download=1')
        .then(response => response.blob())
        .then(blob => {
            const link = document.createElement('a');
            link.href = window.URL.createObjectURL(blob);
            link.download = 'employees_' + new Date().toISOString().split('T')[0] + '.pdf';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
}
</script>

<?php require_once '../includes/footer.php'; ?>
