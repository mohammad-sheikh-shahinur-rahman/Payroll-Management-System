<?php
/**
 * Generate Salary Slip Page
 * Create and manage salary slip records for employees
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

$page_title = "Generate Salary Slip";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle salary slip generation
if ($_POST) {
    try {
        if (isset($_POST['action']) && $_POST['action'] == 'generate_slip') {
            // Verify CSRF token
            verifyCSRFToken();
            
            $employee_id = sanitizeInput($_POST['employee_id']);
            $month = sanitizeInput($_POST['month']);
            $year = sanitizeInput($_POST['year']);
            
            // Detailed salary components
            $basic_salary = floatval($_POST['basic_salary']);
            $hra = floatval($_POST['hra']);
            $transport_allowance = floatval($_POST['transport_allowance']);
            $food_allowance = floatval($_POST['food_allowance']);
            $other_allowances = floatval($_POST['other_allowances']);
            $bonus = floatval($_POST['bonus']);
            $overtime = floatval($_POST['overtime']);
            
            // Deductions
            $tax_deduction = floatval($_POST['tax_deduction']);
            $loan_deduction = floatval($_POST['loan_deduction']);
            $pf_deduction = floatval($_POST['pf_deduction']);
            $absence_deduction = floatval($_POST['absence_deduction']);
            $other_deductions = floatval($_POST['other_deductions']);
            
            // Calculate totals
            $total_earnings = $basic_salary + $hra + $transport_allowance + $food_allowance + 
                             $other_allowances + $bonus + $overtime;
            $total_deductions = $tax_deduction + $loan_deduction + $pf_deduction + 
                               $absence_deduction + $other_deductions;
            $net_salary = $total_earnings - $total_deductions;
            
            // Check if salary already exists for this month
            $stmt = $pdo->prepare("SELECT id FROM salaries WHERE employee_id = ? AND month = ? AND year = ?");
            $stmt->execute([$employee_id, $month, $year]);
            
            if ($stmt->fetch()) {
                $error = "Salary slip already exists for this employee and month.";
            } else {
                // Insert salary record
                $stmt = $pdo->prepare("
                    INSERT INTO salaries (
                        employee_id, month, year, basic_salary, hra, transport_allowance, 
                        food_allowance, other_allowances, bonus, overtime, tax_deduction, 
                        loan_deduction, pf_deduction, absence_deduction, other_deductions, net_salary
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $employee_id, $month, $year, $basic_salary, $hra, $transport_allowance,
                    $food_allowance, $other_allowances, $bonus, $overtime, $tax_deduction,
                    $loan_deduction, $pf_deduction, $absence_deduction, $other_deductions, $net_salary
                ]);
                $salary_id = $pdo->lastInsertId();
                
                // Generate slip ID
                $slip_id = 'SLIP' . date('Y') . str_pad($month, 2, '0', STR_PAD_LEFT) . str_pad($salary_id, 4, '0', STR_PAD_LEFT);
                
                // Insert salary slip record
                $stmt = $pdo->prepare("INSERT INTO salary_slips (slip_id, employee_id, salary_id, generated_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$slip_id, $employee_id, $salary_id, $_SESSION['user_id']]);
                
                $message = "Salary slip generated successfully! Slip ID: $slip_id";
                logSecurityEvent('Generate Salary Slip', "Generated slip $slip_id for employee $employee_id");
            }
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get employees for dropdown
try {
    $stmt = $pdo->query("SELECT id, employee_id, CONCAT(first_name, ' ', last_name) as name, salary FROM employees WHERE status = 'active' ORDER BY first_name");
    $employees = $stmt->fetchAll();
} catch(PDOException $e) {
    $employees = [];
}

// Get recent salary slips
try {
    $stmt = $pdo->query("
        SELECT ss.slip_id, ss.generated_at, CONCAT(e.first_name, ' ', e.last_name) as employee_name, 
               e.employee_id as emp_code, s.net_salary, s.month, s.year
        FROM salary_slips ss
        LEFT JOIN employees e ON ss.employee_id = e.id
        LEFT JOIN salaries s ON ss.salary_id = s.id
        ORDER BY ss.generated_at DESC
        LIMIT 10
    ");
    $recent_slips = $stmt->fetchAll();
} catch(PDOException $e) {
    $recent_slips = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-file-earmark-text me-2"></i>Generate Salary Slip</h2>
    <a href="view-slips.php" class="btn btn-secondary">
        <i class="bi bi-eye me-2"></i>View All Slips
    </a>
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

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-plus-circle me-2"></i>
                    Generate New Salary Slip
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" id="salaryForm">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="generate_slip">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id" class="form-label">Select Employee</label>
                            <select class="form-select" id="employee_id" name="employee_id" required>
                                <option value="">Choose an employee...</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>" data-salary="<?php echo $employee['salary']; ?>">
                                        <?php echo htmlspecialchars($employee['name'] . ' (' . $employee['employee_id'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="month" class="form-label">Month</label>
                            <select class="form-select" id="month" name="month" required>
                                <option value="">Month</option>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == date('n') ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="year" class="form-label">Year</label>
                            <select class="form-select" id="year" name="year" required>
                                <option value="">Year</option>
                                <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == date('Y') ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Earnings Section -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0 text-success">
                                <i class="bi bi-plus-circle me-2"></i>Earnings
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="basic_salary" class="form-label">Basic Salary</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="basic_salary" name="basic_salary" step="0.01" min="0" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="hra" class="form-label">House Rent Allowance (HRA)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="hra" name="hra" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="transport_allowance" class="form-label">Transport Allowance</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="transport_allowance" name="transport_allowance" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="food_allowance" class="form-label">Food Allowance</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="food_allowance" name="food_allowance" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="other_allowances" class="form-label">Other Allowances</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="other_allowances" name="other_allowances" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="bonus" class="form-label">Bonus</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="bonus" name="bonus" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="overtime" class="form-label">Overtime</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="overtime" name="overtime" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Deductions Section -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0 text-danger">
                                <i class="bi bi-dash-circle me-2"></i>Deductions
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tax_deduction" class="form-label">Tax Deduction</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="tax_deduction" name="tax_deduction" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="loan_deduction" class="form-label">Loan Deduction</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="loan_deduction" name="loan_deduction" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="pf_deduction" class="form-label">Provident Fund (PF)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="pf_deduction" name="pf_deduction" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="absence_deduction" class="form-label">Absence Deduction</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="absence_deduction" name="absence_deduction" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="other_deductions" class="form-label">Other Deductions</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="other_deductions" name="other_deductions" step="0.01" min="0" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <div class="row">
                                    <div class="col-md-4">
                                        <strong>Total Earnings:</strong>
                                        <span id="total_earnings_display" class="h6 text-success">$0.00</span>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Total Deductions:</strong>
                                        <span id="total_deductions_display" class="h6 text-danger">$0.00</span>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Net Salary:</strong>
                                        <span id="net_salary_display" class="h5 text-primary">$0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-file-earmark-text me-2"></i>Generate Salary Slip
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Recent Salary Slips
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_slips)): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-inbox fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No salary slips generated yet.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_slips as $slip): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($slip['employee_name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo $slip['emp_code']; ?> | 
                                            <?php echo date('M Y', mktime(0, 0, 0, $slip['month'], 1, $slip['year'])); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <strong class="text-success">$<?php echo number_format($slip['net_salary'], 2); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $slip['slip_id']; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="view-slips.php" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-eye me-2"></i>View All Slips
                    </a>
                    <a href="generate-pdf-slip.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-file-pdf me-2"></i>Generate PDF Slips
                    </a>
                    <a href="export-salary.php" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-download me-2"></i>Export Salary Data
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-calculate salary components
function calculateSalary() {
    // Earnings
    const basicSalary = parseFloat(document.getElementById('basic_salary').value) || 0;
    const hra = parseFloat(document.getElementById('hra').value) || 0;
    const transportAllowance = parseFloat(document.getElementById('transport_allowance').value) || 0;
    const foodAllowance = parseFloat(document.getElementById('food_allowance').value) || 0;
    const otherAllowances = parseFloat(document.getElementById('other_allowances').value) || 0;
    const bonus = parseFloat(document.getElementById('bonus').value) || 0;
    const overtime = parseFloat(document.getElementById('overtime').value) || 0;
    
    // Deductions
    const taxDeduction = parseFloat(document.getElementById('tax_deduction').value) || 0;
    const loanDeduction = parseFloat(document.getElementById('loan_deduction').value) || 0;
    const pfDeduction = parseFloat(document.getElementById('pf_deduction').value) || 0;
    const absenceDeduction = parseFloat(document.getElementById('absence_deduction').value) || 0;
    const otherDeductions = parseFloat(document.getElementById('other_deductions').value) || 0;
    
    // Calculate totals
    const totalEarnings = basicSalary + hra + transportAllowance + foodAllowance + otherAllowances + bonus + overtime;
    const totalDeductions = taxDeduction + loanDeduction + pfDeduction + absenceDeduction + otherDeductions;
    const netSalary = totalEarnings - totalDeductions;
    
    // Update displays
    document.getElementById('total_earnings_display').textContent = '$' + totalEarnings.toFixed(2);
    document.getElementById('total_deductions_display').textContent = '$' + totalDeductions.toFixed(2);
    document.getElementById('net_salary_display').textContent = '$' + netSalary.toFixed(2);
}

// Auto-fill basic salary when employee is selected
document.getElementById('employee_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const salary = selectedOption.getAttribute('data-salary');
    if (salary) {
        document.getElementById('basic_salary').value = salary;
        calculateSalary();
    }
});

// Calculate salary when any amount field changes
const salaryFields = [
    'basic_salary', 'hra', 'transport_allowance', 'food_allowance', 'other_allowances', 'bonus', 'overtime',
    'tax_deduction', 'loan_deduction', 'pf_deduction', 'absence_deduction', 'other_deductions'
];

salaryFields.forEach(fieldId => {
    document.getElementById(fieldId).addEventListener('input', calculateSalary);
});

// Initialize calculation
calculateSalary();
</script>

<?php require_once '../includes/footer.php'; ?>
