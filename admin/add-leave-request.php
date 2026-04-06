<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$page_title = "Add Leave Request";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle form submission
if ($_POST) {
    try {
        // Verify CSRF token
        verifyCSRFToken();
        
        $employee_id = sanitizeInput($_POST['employee_id']);
        $leave_type = sanitizeInput($_POST['leave_type']);
        $start_date = sanitizeInput($_POST['start_date']);
        $end_date = sanitizeInput($_POST['end_date']);
        $reason = sanitizeInput($_POST['reason']);
        $status = sanitizeInput($_POST['status']);
        
        // Calculate days requested
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = $start->diff($end);
        $days_requested = $interval->days + 1;
        
        // Check if dates are valid
        if ($start_date > $end_date) {
            $error = "End date cannot be before start date.";
        } else {
            // Insert leave request
            $stmt = $pdo->prepare("INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, days_requested, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$employee_id, $leave_type, $start_date, $end_date, $days_requested, $reason, $status]);
            
            $message = "Leave request added successfully!";
            logSecurityEvent('Add Leave Request', "Added leave request for employee $employee_id");
            
            // Redirect to leave management page
            header('Location: leave-management.php?success=1');
            exit();
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get employees for dropdown
try {
    $stmt = $pdo->query("SELECT id, employee_id, CONCAT(first_name, ' ', last_name) as name, department FROM employees WHERE status = 'active' ORDER BY first_name");
    $employees = $stmt->fetchAll();
} catch(PDOException $e) {
    $employees = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-plus-circle me-2"></i>Add Leave Request</h2>
    <a href="leave-management.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Leave Management
    </a>
</div>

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
                    <i class="bi bi-calendar-plus me-2"></i>
                    New Leave Request
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" id="leaveForm">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id" class="form-label">Employee *</label>
                            <select class="form-select" id="employee_id" name="employee_id" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>">
                                        <?php echo htmlspecialchars($employee['name'] . ' (' . $employee['employee_id'] . ') - ' . $employee['department']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="leave_type" class="form-label">Leave Type *</label>
                            <select class="form-select" id="leave_type" name="leave_type" required>
                                <option value="">Select Leave Type</option>
                                <option value="Sick Leave">Sick Leave</option>
                                <option value="Casual Leave">Casual Leave</option>
                                <option value="Annual Leave">Annual Leave</option>
                                <option value="Maternity Leave">Maternity Leave</option>
                                <option value="Paternity Leave">Paternity Leave</option>
                                <option value="Unpaid Leave">Unpaid Leave</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date *</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date *</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason *</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" required placeholder="Please provide a reason for the leave request..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Days will be calculated automatically based on start and end dates.
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="leave-management.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Add Leave Request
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
                    <i class="bi bi-info-circle me-2"></i>
                    Leave Information
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6>Leave Types:</h6>
                    <ul class="list-unstyled">
                        <li><span class="badge bg-danger">Sick Leave</span> - Medical emergencies</li>
                        <li><span class="badge bg-info">Casual Leave</span> - Personal matters</li>
                        <li><span class="badge bg-success">Annual Leave</span> - Vacation time</li>
                        <li><span class="badge bg-warning">Maternity Leave</span> - Pregnancy</li>
                        <li><span class="badge bg-primary">Paternity Leave</span> - New father</li>
                        <li><span class="badge bg-secondary">Unpaid Leave</span> - Without pay</li>
                    </ul>
                </div>
                
                <div class="mb-3">
                    <h6>Quick Actions:</h6>
                    <div class="d-grid gap-2">
                        <a href="leave-management.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-list me-2"></i>View All Requests
                        </a>
                        <a href="reports.php?report_type=leave" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-graph-up me-2"></i>Leave Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-calculator me-2"></i>
                    Days Calculator
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Calculated Days:</label>
                    <div class="alert alert-success" id="daysDisplay">
                        <strong>0 days</strong>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Working Days:</label>
                    <div class="alert alert-info" id="workingDaysDisplay">
                        <strong>0 working days</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Calculate days when dates change
function calculateDays() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const diffTime = Math.abs(end - start);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        
        document.getElementById('daysDisplay').innerHTML = `<strong>${diffDays} days</strong>`;
        
        // Calculate working days (excluding weekends)
        let workingDays = 0;
        const current = new Date(start);
        while (current <= end) {
            const dayOfWeek = current.getDay();
            if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Not Sunday (0) or Saturday (6)
                workingDays++;
            }
            current.setDate(current.getDate() + 1);
        }
        
        document.getElementById('workingDaysDisplay').innerHTML = `<strong>${workingDays} working days</strong>`;
    }
}

// Add event listeners
document.getElementById('start_date').addEventListener('change', calculateDays);
document.getElementById('end_date').addEventListener('change', calculateDays);

// Form validation
document.getElementById('leaveForm').addEventListener('submit', function(e) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate && startDate > endDate) {
        e.preventDefault();
        alert('End date cannot be before start date.');
        return false;
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
