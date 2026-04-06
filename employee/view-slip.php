<?php
/**
 * View Salary Slip
 * Allows employees to view their salary slip details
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
    
    // Get all salary records with slip information
    $stmt = $pdo->prepare("
        SELECT s.*, ss.slip_id, ss.generated_at, ss.id as slip_record_id
        FROM salaries s 
        LEFT JOIN salary_slips ss ON s.id = ss.salary_id 
        WHERE s.employee_id = ? 
        ORDER BY s.year DESC, s.month DESC
    ");
    $stmt->execute([$employee_id]);
    $salary_records = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Error loading salary records: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-file-earmark-text me-2"></i>My Salary Slips</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Employee Info Card -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mb-2">
                    <i class="bi bi-person me-2"></i>
                    <?php echo htmlspecialchars($employee['name']); ?>
                </h5>
                <p class="text-muted mb-1">
                    <strong>Employee ID:</strong> <?php echo htmlspecialchars($employee['employee_id']); ?> | 
                    <strong>Department:</strong> <?php echo htmlspecialchars($employee['department']); ?>
                </p>
                <p class="text-muted mb-0">
                    <strong>Designation:</strong> <?php echo htmlspecialchars($employee['designation']); ?> | 
                    <strong>Total Records:</strong> <?php echo count($salary_records); ?>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group">
                    <button class="btn btn-outline-primary" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>Print List
                    </button>
                    <button class="btn btn-outline-success" onclick="exportToCSV()">
                        <i class="bi bi-download me-2"></i>Export CSV
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Options -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <label for="yearFilter" class="form-label">Filter by Year</label>
                <select class="form-select" id="yearFilter">
                    <option value="">All Years</option>
                    <?php 
                    $years = array_unique(array_column($salary_records, 'year'));
                    rsort($years);
                    foreach ($years as $year): 
                    ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="monthFilter" class="form-label">Filter by Month</label>
                <select class="form-select" id="monthFilter">
                    <option value="">All Months</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo getMonthName($i); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="statusFilter" class="form-label">Filter by Status</label>
                <select class="form-select" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="paid">Paid</option>
                    <option value="pending">Pending</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="slipFilter" class="form-label">Filter by Slip</label>
                <select class="form-select" id="slipFilter">
                    <option value="">All Records</option>
                    <option value="with_slip">With Salary Slip</option>
                    <option value="without_slip">Without Salary Slip</option>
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
            Salary Records (<?php echo count($salary_records); ?> records)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="salaryTable">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Basic Salary</th>
                        <th>Allowances</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Status</th>
                        <th>Salary Slip</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salary_records as $salary): ?>
                        <tr data-year="<?php echo $salary['year']; ?>" 
                            data-month="<?php echo $salary['month']; ?>" 
                            data-status="<?php echo $salary['status']; ?>"
                            data-has-slip="<?php echo $salary['slip_id'] ? 'with_slip' : 'without_slip'; ?>">
                            <td>
                                <div>
                                    <strong><?php echo getMonthName($salary['month']) . ' ' . $salary['year']; ?></strong>
                                    <br>
                                    <small class="text-muted">Record ID: <?php echo $salary['id']; ?></small>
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
                                <?php if ($salary['slip_id']): ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Generated
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('M j, Y', strtotime($salary['generated_at'])); ?>
                                    </small>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-clock me-1"></i>Not Generated
                                    </span>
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
                                        <button class="btn btn-outline-info" 
                                                onclick="emailSlip('<?php echo $salary['slip_id']; ?>')" 
                                                title="Email Slip">
                                            <i class="bi bi-envelope"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No actions available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Summary Statistics -->
<div class="row mt-4">
    <div class="col-md-3 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Records</h6>
                        <h4 class="mb-0"><?php echo count($salary_records); ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-list-ul fs-1"></i>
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
                        <h6 class="card-title">Generated Slips</h6>
                        <h4 class="mb-0">
                            <?php echo count(array_filter($salary_records, function($s) { return $s['slip_id']; })); ?>
                        </h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-file-earmark-text fs-1"></i>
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
                        <h6 class="card-title">Total Earned</h6>
                        <h4 class="mb-0">
                            <?php echo formatCurrency(array_sum(array_column($salary_records, 'net_salary'))); ?>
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
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Average Salary</h6>
                        <h4 class="mb-0">
                            <?php 
                            $avg_salary = count($salary_records) > 0 ? 
                                array_sum(array_column($salary_records, 'net_salary')) / count($salary_records) : 0;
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
</div>

<script>
// Filter functionality
$(document).ready(function() {
    // Year filter
    $('#yearFilter').on('change', function() {
        filterTable();
    });
    
    // Month filter
    $('#monthFilter').on('change', function() {
        filterTable();
    });
    
    // Status filter
    $('#statusFilter').on('change', function() {
        filterTable();
    });
    
    // Slip filter
    $('#slipFilter').on('change', function() {
        filterTable();
    });
    
    function filterTable() {
        var year = $('#yearFilter').val();
        var month = $('#monthFilter').val();
        var status = $('#statusFilter').val();
        var slip = $('#slipFilter').val();
        
        $('#salaryTable tbody tr').each(function() {
            var row = $(this);
            var showRow = true;
            
            if (year && row.data('year') != year) showRow = false;
            if (month && row.data('month') != month) showRow = false;
            if (status && row.data('status') != status) showRow = false;
            if (slip && row.data('has-slip') != slip) showRow = false;
            
            row.toggle(showRow);
        });
        
        // Update record count
        var visibleRows = $('#salaryTable tbody tr:visible').length;
        $('.card-header h5').html('<i class="bi bi-table me-2"></i>Salary Records (' + visibleRows + ' records)');
    }
});

// Export to CSV
function exportToCSV() {
    var table = document.getElementById('salaryTable');
    var rows = table.querySelectorAll('tr');
    var csv = [];
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        for (var j = 0; j < cols.length; j++) {
            var text = cols[j].innerText.replace(/,/g, ';');
            row.push('"' + text + '"');
        }
        csv.push(row.join(','));
    }
    
    var csvContent = "data:text/csv;charset=utf-8," + csv.join('\n');
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "salary_records.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Email slip function
function emailSlip(slipId) {
    if (confirm('Send salary slip to your email address?')) {
        // You can implement email functionality here
        alert('Email functionality will be implemented. For now, please download the PDF and send it manually.');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
