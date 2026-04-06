<?php
/**
 * View Salary Slips Page
 * Display and manage salary slip records with download and print options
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

$page_title = "View Salary Slips";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle actions
if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'delete':
                    $slip_id = sanitizeInput($_POST['slip_id']);
                    $stmt = $pdo->prepare("DELETE FROM salary_slips WHERE slip_id = ?");
                    $stmt->execute([$slip_id]);
                    $message = "Salary slip deleted successfully.";
                    logSecurityEvent('Delete Salary Slip', "Deleted slip $slip_id");
                    break;
                    
                case 'bulk_delete':
                    $slip_ids = $_POST['slip_ids'] ?? [];
                    if (!empty($slip_ids)) {
                        $placeholders = str_repeat('?,', count($slip_ids) - 1) . '?';
                        $stmt = $pdo->prepare("DELETE FROM salary_slips WHERE slip_id IN ($placeholders)");
                        $stmt->execute($slip_ids);
                        $message = count($slip_ids) . " salary slips deleted successfully.";
                        logSecurityEvent('Bulk Delete Salary Slips', "Deleted " . count($slip_ids) . " slips");
                    }
                    break;
            }
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get filters
$month_filter = $_GET['month'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');
$employee_filter = $_GET['employee'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($month_filter) {
    $where_conditions[] = "s.month = ?";
    $params[] = $month_filter;
}

if ($year_filter) {
    $where_conditions[] = "s.year = ?";
    $params[] = $year_filter;
}

if ($employee_filter) {
    $where_conditions[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)";
    $params[] = "%$employee_filter%";
    $params[] = "%$employee_filter%";
    $params[] = "%$employee_filter%";
}

if ($status_filter) {
    $where_conditions[] = "s.status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get salary slips
try {
    $sql = "
        SELECT ss.slip_id, ss.generated_at, 
               CONCAT(e.first_name, ' ', e.last_name) as employee_name,
               e.employee_id as emp_code, e.department,
               s.basic_salary, s.allowances, s.deductions, s.net_salary,
               s.month, s.year, s.status
        FROM salary_slips ss
        LEFT JOIN employees e ON ss.employee_id = e.id
        LEFT JOIN salaries s ON ss.salary_id = s.id
        $where_clause
        ORDER BY ss.generated_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $salary_slips = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading salary slips: " . $e->getMessage();
    $salary_slips = [];
}

// Get statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM salary_slips");
    $total_slips = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM salary_slips ss JOIN salaries s ON ss.salary_id = s.id WHERE s.status = 'paid'");
    $paid_slips = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM salary_slips ss JOIN salaries s ON ss.salary_id = s.id WHERE s.status = 'pending'");
    $pending_slips = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT SUM(s.net_salary) FROM salary_slips ss JOIN salaries s ON ss.salary_id = s.id");
    $total_amount = $stmt->fetchColumn() ?: 0;
} catch(PDOException $e) {
    $total_slips = $paid_slips = $pending_slips = $total_amount = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-file-earmark-text me-2"></i>View Salary Slips</h2>
    <div class="btn-group" role="group">
        <a href="generate-slip.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Generate New
        </a>
        <a href="download-slips.php" class="btn btn-info" title="Bulk download with filters">
            <i class="bi bi-download me-2"></i>Bulk Download
        </a>
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="slipExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="slipExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportSlipsAsPDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportSlipsAsCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
                <li><a class="dropdown-item" href="javascript:exportSlips()"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Export as Excel</a></li>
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

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $total_slips; ?></h4>
                        <small>Total Slips</small>
                    </div>
                    <i class="bi bi-file-earmark-text fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $paid_slips; ?></h4>
                        <small>Paid Slips</small>
                    </div>
                    <i class="bi bi-check-circle fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $pending_slips; ?></h4>
                        <small>Pending Slips</small>
                    </div>
                    <i class="bi bi-clock fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0">$<?php echo number_format($total_amount, 2); ?></h4>
                        <small>Total Amount</small>
                    </div>
                    <i class="bi bi-currency-dollar fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-funnel me-2"></i>Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row">
            <div class="col-md-2">
                <label for="month" class="form-label">Month</label>
                <select class="form-select" id="month" name="month">
                    <option value="">All Months</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $month_filter == $i ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="year" class="form-label">Year</label>
                <select class="form-select" id="year" name="year">
                    <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $year_filter == $i ? 'selected' : ''; ?>>
                            <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="employee" class="form-label">Employee</label>
                <input type="text" class="form-control" id="employee" name="employee" 
                       value="<?php echo htmlspecialchars($employee_filter); ?>" placeholder="Search employee...">
            </div>
            
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bi bi-search me-2"></i>Filter
                </button>
                <a href="view-slips.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Salary Slips Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2"></i>
                Salary Slips (<?php echo count($salary_slips); ?>)
            </h5>
            <div>
                <button class="btn btn-outline-danger btn-sm" onclick="bulkDelete()" id="bulkDeleteBtn" style="display: none;">
                    <i class="bi bi-trash me-2"></i>Delete Selected
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($salary_slips)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No salary slips found.</p>
            </div>
        <?php else: ?>
            <form id="bulkForm" method="POST">
                <input type="hidden" name="action" value="bulk_delete">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>
                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                </th>
                                <th>Employee</th>
                                <th>Slip ID</th>
                                <th>Period</th>
                                <th>Basic Salary</th>
                                <th>Allowances</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th>Generated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salary_slips as $slip): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="slip_ids[]" value="<?php echo $slip['slip_id']; ?>" 
                                               class="form-check-input slip-checkbox">
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($slip['employee_name']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($slip['emp_code']); ?> | 
                                                <?php echo htmlspecialchars($slip['department']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($slip['slip_id']); ?></code>
                                    </td>
                                    <td>
                                        <?php echo date('M Y', mktime(0, 0, 0, $slip['month'], 1, $slip['year'])); ?>
                                    </td>
                                    <td>$<?php echo number_format($slip['basic_salary'], 2); ?></td>
                                    <td>$<?php echo number_format($slip['allowances'], 2); ?></td>
                                    <td>$<?php echo number_format($slip['deductions'], 2); ?></td>
                                    <td>
                                        <strong class="text-success">$<?php echo number_format($slip['net_salary'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $slip['status'] == 'paid' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($slip['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y', strtotime($slip['generated_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="../pdf/generate.php?type=slip&slip_id=<?php echo urlencode($slip['slip_id']); ?>" 
                                               class="btn btn-primary" target="_blank" title="View PDF (A4)">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="../pdf/generate.php?type=slip&slip_id=<?php echo urlencode($slip['slip_id']); ?>&download=1" 
                                               class="btn btn-success" title="Download PDF (A4)">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <button type="button" class="btn btn-info" onclick="printSlip('<?php echo $slip['slip_id']; ?>')" title="Print">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="More options">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item" href="javascript:emailSlip('<?php echo $slip['slip_id']; ?>')"><i class="bi bi-envelope me-2"></i>Email Slip</a></li>
                                                <li><a class="dropdown-item" href="javascript:deleteSlip('<?php echo $slip['slip_id']; ?>')"><i class="bi bi-trash me-2"></i>Delete</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Select all functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.slip-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
    updateBulkDeleteButton();
});

// Update bulk delete button visibility
document.querySelectorAll('.slip-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkDeleteButton);
});

function updateBulkDeleteButton() {
    const checkedBoxes = document.querySelectorAll('.slip-checkbox:checked');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    
    if (checkedBoxes.length > 0) {
        bulkDeleteBtn.style.display = 'inline-block';
        bulkDeleteBtn.innerHTML = `<i class="bi bi-trash me-2"></i>Delete Selected (${checkedBoxes.length})`;
    } else {
        bulkDeleteBtn.style.display = 'none';
    }
}

function bulkDelete() {
    const checkedBoxes = document.querySelectorAll('.slip-checkbox:checked');
    if (checkedBoxes.length === 0) {
        alert('Please select slips to delete.');
        return;
    }
    
    if (confirm(`Are you sure you want to delete ${checkedBoxes.length} salary slip(s)?`)) {
        document.getElementById('bulkForm').submit();
    }
}

function deleteSlip(slipId) {
    if (confirm('Are you sure you want to delete this salary slip?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="slip_id" value="${slipId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function printSlip(slipId) {
    const printWindow = window.open('../pdf/generate.php?type=slip&slip_id=' + encodeURIComponent(slipId), 'PrintSlip', 'width=800,height=600');
    printWindow.addEventListener('load', function() {
        setTimeout(() => {
            printWindow.print();
        }, 250);
    });
}

function emailSlip(slipId) {
    // Implement email functionality
    alert('Email functionality will be implemented in the next version.');
}

function exportSlips() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    window.open(currentUrl.toString(), '_blank');
}

function exportSlipsAsCSV() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    currentUrl.searchParams.set('format', 'csv');
    window.open(currentUrl.toString(), '_blank');
}

function exportSlipsAsPDF() {
    const month = document.getElementById('month_filter')?.value || '';
    const year = document.getElementById('year_filter')?.value || new Date().getFullYear();
    const employee = document.getElementById('employee_filter')?.value || '';
    
    let url = '../pdf/generate.php?type=salary_report';
    url += '&start_date=' + year + '-' + String(month || '01').padStart(2, '0') + '-01';
    url += '&end_date=' + year + '-' + String(month || '12').padStart(2, '0') + '-31';
    url += '&download=1';
    
    window.open(url, '_blank');
}
</script>

<?php require_once '../includes/footer.php'; ?>
