<?php
/**
 * Attendance Management Page
 * Track employee attendance, manage records, and generate attendance reports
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

$page_title = "Attendance Management";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle attendance actions
if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'check_in':
                    $employee_id = sanitizeInput($_POST['employee_id']);
                    $check_in_time = date('Y-m-d H:i:s');
                    
                    // Check if already checked in today
                    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND DATE(check_in_time) = CURDATE()");
                    $stmt->execute([$employee_id]);
                    
                    if ($stmt->fetch()) {
                        $error = "Employee already checked in today.";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO attendance (employee_id, check_in_time) VALUES (?, ?)");
                        $stmt->execute([$employee_id, $check_in_time]);
                        $message = "Check-in recorded successfully.";
                        logSecurityEvent('Check In', "Employee $employee_id checked in");
                    }
                    break;
                    
                        case 'check_out':
            $attendance_id = sanitizeInput($_POST['attendance_id']);
                    $check_out_time = date('Y-m-d H:i:s');
                    
                    $stmt = $pdo->prepare("UPDATE attendance SET check_out_time = ? WHERE id = ?");
                    $stmt->execute([$check_out_time, $attendance_id]);
                    $message = "Check-out recorded successfully.";
                    logSecurityEvent('Check Out', "Attendance ID $attendance_id checked out");
                    break;
                    
                        case 'delete':
            $attendance_id = sanitizeInput($_POST['attendance_id']);
                    $stmt = $pdo->prepare("DELETE FROM attendance WHERE id = ?");
                    $stmt->execute([$attendance_id]);
                    $message = "Attendance record deleted successfully.";
                    logSecurityEvent('Delete Attendance', "Deleted attendance ID $attendance_id");
                    break;
            }
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get attendance data
try {
    $stmt = $pdo->query("
        SELECT a.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, e.employee_id as emp_code
        FROM attendance a
        LEFT JOIN employees e ON a.employee_id = e.id
        ORDER BY a.check_in_time DESC
        LIMIT 100
    ");
    $attendance_records = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading attendance data: " . $e->getMessage();
    $attendance_records = [];
}

// Get employees for check-in
try {
    $stmt = $pdo->query("SELECT id, employee_id, CONCAT(first_name, ' ', last_name) as name FROM employees WHERE status = 'active' ORDER BY first_name");
    $employees = $stmt->fetchAll();
} catch(PDOException $e) {
    $employees = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-clock me-2"></i>Attendance Management</h2>
    <div class="btn-group" role="group">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#checkInModal">
            <i class="bi bi-plus-circle me-2"></i>Check In
        </button>
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="attendanceExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="attendanceExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportAttendancePDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportAttendanceCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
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
                        <h4 class="mb-0">
                            <?php 
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(check_in_time) = CURDATE()");
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </h4>
                        <small>Today's Check-ins</small>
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
                        <h4 class="mb-0">
                            <?php 
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(check_in_time) = CURDATE() AND check_out_time IS NOT NULL");
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </h4>
                        <small>Completed Today</small>
                    </div>
                    <i class="bi bi-check-circle-fill fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0">
                            <?php 
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE DATE(check_in_time) = CURDATE() AND check_out_time IS NULL");
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </h4>
                        <small>Currently Working</small>
                    </div>
                    <i class="bi bi-clock-fill fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0">
                            <?php 
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active'");
                                echo $stmt->fetchColumn();
                            } catch(PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </h4>
                        <small>Total Employees</small>
                    </div>
                    <i class="bi bi-person-badge-fill fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Records Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-list-ul me-2"></i>
            Recent Attendance Records
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($attendance_records)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No attendance records found.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($record['employee_name'] ?? 'Unknown'); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($record['emp_code'] ?? ''); ?></small>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($record['check_in_time'])); ?></td>
                                <td><?php echo date('H:i', strtotime($record['check_in_time'])); ?></td>
                                <td>
                                    <?php 
                                    if ($record['check_out_time']) {
                                        echo date('H:i', strtotime($record['check_out_time']));
                                    } else {
                                        echo '<span class="text-warning">-</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($record['check_out_time']) {
                                        $duration = strtotime($record['check_out_time']) - strtotime($record['check_in_time']);
                                        $hours = floor($duration / 3600);
                                        $minutes = floor(($duration % 3600) / 60);
                                        echo "$hoursh $minutesm";
                                    } else {
                                        echo '<span class="text-warning">In Progress</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($record['check_out_time']): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Working</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if (!$record['check_out_time']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="action" value="check_out">
                                                <input type="hidden" name="attendance_id" value="<?php echo $record['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark check-out for this employee?')">
                                                    <i class="bi bi-box-arrow-right"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this attendance record?')">
                                            <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="attendance_id" value="<?php echo $record['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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

<!-- Check In Modal -->
<div class="modal fade" id="checkInModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Check In Employee
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                            <form method="POST">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="modal-body">
                    <input type="hidden" name="action" value="check_in">
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Select Employee</label>
                        <select class="form-select" id="employee_id" name="employee_id" required>
                            <option value="">Choose an employee...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo $employee['id']; ?>">
                                    <?php echo htmlspecialchars($employee['name'] . ' (' . $employee['employee_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Check-in time will be automatically set to current time.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Check In
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function exportAttendanceCSV() {
    let csv = 'Employee Name,Employee ID,Check In,Check Out,Duration\n';
    document.querySelectorAll('table tbody tr').forEach(row => {
        if (row.style.display !== 'none') {
            const cells = row.querySelectorAll('td');
            const rowData = Array.from(cells).slice(0, 5).map(cell => '"' + cell.textContent.trim().replace(/"/g, '""') + '"').join(',');
            csv += rowData + '\n';
        }
    });
    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = 'attendance_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportAttendancePDF() {
    const today = new Date();
    const startDate = '<?php echo $start_date ?? date('Y-m-01'); ?>';
    const endDate = '<?php echo $end_date ?? date('Y-m-t'); ?>';
    
    let url = '../pdf/generate.php?type=attendance_report';
    url += '&start_date=' + encodeURIComponent(startDate || today.toISOString().split('T')[0]);
    url += '&end_date=' + encodeURIComponent(endDate || today.toISOString().split('T')[0]);
    url += '&download=1';
    
    window.open(url, '_blank');
}
</script>

<?php require_once '../includes/footer.php'; ?>
