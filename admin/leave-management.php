<?php
/**
 * Leave Management Page
 * Manage employee leave requests, approvals, and leave balance tracking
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

$page_title = "Leave Management";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle leave actions
if ($_POST) {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'approve':
                    $leave_id = sanitizeInput($_POST['leave_id']);
                    $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id'], $leave_id]);
                    $message = "Leave request approved successfully.";
                    logSecurityEvent('Approve Leave', "Approved leave request ID $leave_id");
                    break;
                    
                case 'reject':
                    $leave_id = sanitizeInput($_POST['leave_id']);
                    $reason = sanitizeInput($_POST['rejection_reason']);
                    $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'rejected', rejection_reason = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
                    $stmt->execute([$reason, $_SESSION['user_id'], $leave_id]);
                    $message = "Leave request rejected successfully.";
                    logSecurityEvent('Reject Leave', "Rejected leave request ID $leave_id");
                    break;
                    
                case 'delete':
                    $leave_id = sanitizeInput($_POST['leave_id']);
                    $stmt = $pdo->prepare("DELETE FROM leave_requests WHERE id = ?");
                    $stmt->execute([$leave_id]);
                    $message = "Leave request deleted successfully.";
                    logSecurityEvent('Delete Leave', "Deleted leave request ID $leave_id");
                    break;
            }
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get leave requests
try {
    $stmt = $pdo->query("
        SELECT lr.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, e.employee_id as emp_code
        FROM leave_requests lr
        LEFT JOIN employees e ON lr.employee_id = e.id
        ORDER BY lr.created_at DESC
        LIMIT 100
    ");
    $leave_requests = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading leave data: " . $e->getMessage();
    $leave_requests = [];
}

// Get leave statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM leave_requests");
    $total_requests = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM leave_requests WHERE status = 'pending'");
    $pending_requests = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as approved FROM leave_requests WHERE status = 'approved'");
    $approved_requests = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as rejected FROM leave_requests WHERE status = 'rejected'");
    $rejected_requests = $stmt->fetchColumn();
} catch(PDOException $e) {
    $total_requests = $pending_requests = $approved_requests = $rejected_requests = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-calendar-x me-2"></i>Leave Management</h2>
    <div class="btn-group" role="group">
        <a href="add-leave-request.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Add Request
        </a>
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="leaveExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="leaveExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportLeavePDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="javascript:exportLeaveCSV()"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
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
                        <h4 class="mb-0"><?php echo $total_requests; ?></h4>
                        <small>Total Requests</small>
                    </div>
                    <i class="bi bi-calendar-check fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $pending_requests; ?></h4>
                        <small>Pending</small>
                    </div>
                    <i class="bi bi-clock fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $approved_requests; ?></h4>
                        <small>Approved</small>
                    </div>
                    <i class="bi bi-check-circle fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $rejected_requests; ?></h4>
                        <small>Rejected</small>
                    </div>
                    <i class="bi bi-x-circle fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leave Requests Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-list-ul me-2"></i>
            Leave Requests
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($leave_requests)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No leave requests found.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leave_requests as $request): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($request['employee_name'] ?? 'Unknown'); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($request['emp_code'] ?? ''); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($request['leave_type'] ?? 'Unknown'); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($request['start_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($request['end_date'])); ?></td>
                                <td><?php echo $request['days_requested']; ?></td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo htmlspecialchars($request['reason']); ?>">
                                        <?php echo htmlspecialchars($request['reason']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $status_class = '';
                                    switch ($request['status']) {
                                        case 'pending': $status_class = 'warning'; break;
                                        case 'approved': $status_class = 'success'; break;
                                        case 'rejected': $status_class = 'danger'; break;
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $status_class; ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($request['status'] == 'pending'): ?>
                                            <button class="btn btn-success btn-sm" onclick="approveLeave(<?php echo $request['id']; ?>)">
                                                <i class="bi bi-check"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="rejectLeave(<?php echo $request['id']; ?>)">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this leave request?')">
                                            <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="leave_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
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

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-x-circle me-2"></i>Reject Leave Request
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                            <form method="POST">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="leave_id" id="rejectLeaveId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Rejection Reason</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle me-2"></i>Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveLeave(leaveId) {
    if (confirm('Approve this leave request?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="leave_id" value="${leaveId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectLeave(leaveId) {
    document.getElementById('rejectLeaveId').value = leaveId;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function exportLeaveCSV() {
    let csv = 'Employee Name,Leave Type,Start Date,End Date,Days,Status,Applied Date\n';
    document.querySelectorAll('table tbody tr').forEach(row => {
        if (row.style.display !== 'none') {
            const cells = row.querySelectorAll('td');
            const rowData = Array.from(cells).slice(0, 7).map(cell => '"' + cell.textContent.trim().replace(/"/g, '""') + '"').join(',');
            csv += rowData + '\n';
        }
    });
    const link = document.createElement('a');
    link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    link.download = 'leave_requests_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportLeavePDF() {
    const today = new Date();
    const startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
    const endDate = today.toISOString().split('T')[0];
    
    let url = '../pdf/generate.php?type=leave_report';
    url += '&start_date=' + encodeURIComponent(startDate);
    url += '&end_date=' + encodeURIComponent(endDate);
    url += '&download=1';
    
    window.open(url, '_blank');
}
</script>

<?php require_once '../includes/footer.php'; ?>
