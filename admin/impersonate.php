<?php
/**
 * Admin Impersonation Feature
 * Allows admins to view the system as an employee for troubleshooting
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/header.php';

$error = '';
$success = '';

// Handle impersonation start
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCSRFToken();
    
    if ($_POST['action'] === 'start' && isset($_POST['employee_id'])) {
        $employeeId = sanitizeInput($_POST['employee_id'], 'int');
        
        try {
            // Get employee details
            $stmt = $pdo->prepare("
                SELECT e.*, u.id as user_id, u.username 
                FROM employees e 
                LEFT JOIN users u ON e.employee_id = u.employee_id 
                WHERE e.id = ? AND e.status = 'active'
            ");
            $stmt->execute([$employeeId]);
            $employee = $stmt->fetch();
            
            if ($employee) {
                // Store original admin session
                $_SESSION['admin_user_id'] = $_SESSION['user_id'];
                $_SESSION['admin_username'] = $_SESSION['username'];
                $_SESSION['admin_role'] = $_SESSION['user_role'];
                
                // Switch to employee session
                $_SESSION['user_id'] = $employee['user_id'];
                $_SESSION['username'] = $employee['username'];
                $_SESSION['user_role'] = 'employee';
                $_SESSION['employee_id'] = $employee['employee_id'];
                $_SESSION['impersonating'] = true;
                $_SESSION['impersonation_start'] = time();
                
                // Log impersonation
                logSecurityEvent('Impersonation Started', "Admin impersonating employee: {$employee['employee_id']} ({$employee['first_name']} {$employee['last_name']})");
                
                $success = "Now impersonating {$employee['first_name']} {$employee['last_name']} ({$employee['employee_id']})";
            } else {
                $error = 'Employee not found or inactive.';
            }
        } catch (PDOException $e) {
            $error = 'Failed to start impersonation.';
            error_log("Impersonation error: " . $e->getMessage());
        }
    }
    
    // Handle impersonation stop
    if ($_POST['action'] === 'stop') {
        if (isset($_SESSION['impersonating']) && $_SESSION['impersonating']) {
            // Restore admin session
            $_SESSION['user_id'] = $_SESSION['admin_user_id'];
            $_SESSION['username'] = $_SESSION['admin_username'];
            $_SESSION['user_role'] = $_SESSION['admin_role'];
            
            // Clear impersonation data
            unset($_SESSION['admin_user_id']);
            unset($_SESSION['admin_username']);
            unset($_SESSION['admin_role']);
            unset($_SESSION['impersonating']);
            unset($_SESSION['impersonation_start']);
            
            logSecurityEvent('Impersonation Stopped', 'Admin stopped impersonation');
            
            header('Location: impersonate.php');
            exit();
        }
    }
}

// Get list of active employees
try {
    $stmt = $pdo->query("
        SELECT e.id, e.employee_id, e.first_name, e.last_name, e.department, e.position, e.status
        FROM employees e 
        WHERE e.status = 'active' 
        ORDER BY e.first_name, e.last_name
    ");
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load employees.';
    $employees = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-badge me-2"></i>Employee Impersonation</h2>
    <?php if (isset($_SESSION['impersonating']) && $_SESSION['impersonating']): ?>
        <div class="alert alert-warning mb-0">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Currently impersonating: <strong><?php echo escapeOutput($_SESSION['username']); ?></strong>
                            <form method="post" class="d-inline ms-3">
                <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="stop">
                <button type="submit" class="btn btn-warning btn-sm">
                    <i class="bi bi-stop-circle me-1"></i>Stop Impersonation
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo escapeOutput($error); ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>
        <?php echo escapeOutput($success); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-people me-2"></i>
                    Select Employee to Impersonate
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $employee): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary"><?php echo escapeOutput($employee['employee_id']); ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo escapeOutput($employee['first_name'] . ' ' . $employee['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo escapeOutput($employee['department']); ?></td>
                                    <td><?php echo escapeOutput($employee['position']); ?></td>
                                    <td>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="start">
                                            <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                            <button type="submit" class="btn btn-outline-primary btn-sm" 
                                                    onclick="return confirm('Start impersonating <?php echo escapeOutput($employee['first_name'] . ' ' . $employee['last_name']); ?>?')">
                                                <i class="bi bi-person-check me-1"></i>Impersonate
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Impersonation Guidelines
                </h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <h6><i class="bi bi-shield-check me-2"></i>Security Notice</h6>
                    <ul class="mb-0">
                        <li>All actions are logged with your admin credentials</li>
                        <li>Impersonation sessions are automatically tracked</li>
                        <li>Use this feature only for legitimate troubleshooting</li>
                        <li>Stop impersonation when finished</li>
                    </ul>
                </div>
                
                <h6>What you can do:</h6>
                <ul>
                    <li>View employee dashboard</li>
                    <li>Access employee-specific data</li>
                    <li>Test employee workflows</li>
                    <li>Verify permissions and access</li>
                </ul>
                
                <h6>What you cannot do:</h6>
                <ul>
                    <li>Modify system settings</li>
                    <li>Access admin-only features</li>
                    <li>Bypass security measures</li>
                </ul>
            </div>
        </div>
        
        <?php if (isset($_SESSION['impersonating']) && $_SESSION['impersonating']): ?>
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock me-2"></i>
                        Impersonation Status
                    </h5>
                </div>
                <div class="card-body">
                    <p><strong>Started:</strong> <?php echo date('M j, Y H:i:s', $_SESSION['impersonation_start']); ?></p>
                    <p><strong>Duration:</strong> <span id="duration">Calculating...</span></p>
                    
                    <div class="d-grid">
                        <a href="../employee/dashboard.php" class="btn btn-primary">
                            <i class="bi bi-speedometer2 me-2"></i>Go to Employee Dashboard
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Update duration counter
<?php if (isset($_SESSION['impersonating']) && $_SESSION['impersonating']): ?>
function updateDuration() {
    const startTime = <?php echo $_SESSION['impersonation_start']; ?>;
    const now = Math.floor(Date.now() / 1000);
    const duration = now - startTime;
    
    const hours = Math.floor(duration / 3600);
    const minutes = Math.floor((duration % 3600) / 60);
    const seconds = duration % 60;
    
    document.getElementById('duration').textContent = 
        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
}

setInterval(updateDuration, 1000);
updateDuration();
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
