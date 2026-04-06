<?php
/**
 * Enhanced Audit Log Viewer
 * Provides comprehensive audit log viewing with filtering and export capabilities
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/header.php';

$error = '';
$success = '';

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    verifyCSRFToken();
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                al.created_at,
                COALESCE(u.username, 'System') as username,
                al.action,
                al.description,
                al.ip_address,
                al.user_agent
            FROM audit_log al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
        ");
        $stmt->execute();
        $logs = $stmt->fetchAll();
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="audit_log_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Add CSV headers
        fputcsv($output, ['Date/Time', 'User', 'Action', 'Description', 'IP Address', 'User Agent']);
        
        // Add data
        foreach ($logs as $log) {
            fputcsv($output, [
                $log['created_at'],
                $log['username'],
                $log['action'],
                $log['description'],
                $log['ip_address'],
                $log['user_agent']
            ]);
        }
        
        fclose($output);
        exit();
    } catch (PDOException $e) {
        $error = 'Failed to export audit log.';
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCSRFToken();
    
    if ($_POST['action'] === 'clean_old_logs') {
        $days = sanitizeInput($_POST['days'], 'int') ?: 90;
        $deleted = cleanOldAuditLogs($days);
        $success = "Successfully deleted {$deleted} old audit log entries.";
    }
}

// Build filter query
$whereConditions = [];
$params = [];

// Date range filter
if (!empty($_GET['start_date'])) {
    $startDate = sanitizeInput($_GET['start_date']);
    if (validateDate($startDate)) {
        $whereConditions[] = "al.created_at >= ?";
        $params[] = $startDate . ' 00:00:00';
    }
}

if (!empty($_GET['end_date'])) {
    $endDate = sanitizeInput($_GET['end_date']);
    if (validateDate($endDate)) {
        $whereConditions[] = "al.created_at <= ?";
        $params[] = $endDate . ' 23:59:59';
    }
}

// User filter
if (!empty($_GET['user'])) {
    $user = sanitizeInput($_GET['user']);
    $whereConditions[] = "u.username LIKE ?";
    $params[] = '%' . $user . '%';
}

// Action filter
if (!empty($_GET['action'])) {
    $action = sanitizeInput($_GET['action']);
    $whereConditions[] = "al.action LIKE ?";
    $params[] = '%' . $action . '%';
}

// IP address filter
if (!empty($_GET['ip'])) {
    $ip = sanitizeInput($_GET['ip']);
    $whereConditions[] = "al.ip_address LIKE ?";
    $params[] = '%' . $ip . '%';
}

// Build WHERE clause
$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Get total count
try {
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM audit_log al
        LEFT JOIN users u ON al.user_id = u.id
        {$whereClause}
    ");
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);
} catch (PDOException $e) {
    $error = 'Failed to get audit log count.';
    $totalRecords = 0;
    $totalPages = 0;
}

// Get audit logs
try {
    $stmt = $pdo->prepare("
        SELECT 
            al.id,
            al.created_at,
            COALESCE(u.username, 'System') as username,
            al.action,
            al.description,
            al.ip_address,
            al.user_agent,
            al.affected_table,
            al.affected_record_id
        FROM audit_log al
        LEFT JOIN users u ON al.user_id = u.id
        {$whereClause}
        ORDER BY al.created_at DESC
        LIMIT {$perPage} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load audit logs.';
    $logs = [];
}

// Get unique actions for filter dropdown
try {
    $actionStmt = $pdo->query("SELECT DISTINCT action FROM audit_log ORDER BY action");
    $actions = $actionStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $actions = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-journal-text me-2"></i>Audit Log</h2>
    <div class="btn-group" role="group">
        <div class="dropdown">
            <button class="btn btn-success dropdown-toggle" type="button" id="auditExportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-2"></i>Export
            </button>
            <ul class="dropdown-menu" aria-labelledby="auditExportDropdown">
                <li><a class="dropdown-item" href="javascript:exportAuditLogPDF()"><i class="bi bi-filetype-pdf me-2 text-danger"></i>Export as PDF</a></li>
                <li><a class="dropdown-item" href="?export=csv&_token=<?php echo generateCSRFToken(); ?>"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Export as CSV</a></li>
            </ul>
        </div>
        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#cleanLogsModal">
            <i class="bi bi-trash me-1"></i>Clean Old
        </button>
    </div>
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

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-funnel me-2"></i>Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" 
                       value="<?php echo escapeOutput($_GET['start_date'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" 
                       value="<?php echo escapeOutput($_GET['end_date'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">User</label>
                <input type="text" class="form-control" name="user" 
                       value="<?php echo escapeOutput($_GET['user'] ?? ''); ?>" 
                       placeholder="Username">
            </div>
            <div class="col-md-2">
                <label class="form-label">Action</label>
                <select class="form-select" name="action">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $action): ?>
                        <option value="<?php echo escapeOutput($action); ?>" 
                                <?php echo ($_GET['action'] ?? '') === $action ? 'selected' : ''; ?>>
                            <?php echo escapeOutput($action); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">IP Address</label>
                <input type="text" class="form-control" name="ip" 
                       value="<?php echo escapeOutput($_GET['ip'] ?? ''); ?>" 
                       placeholder="IP Address">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total Records</h5>
                <h3><?php echo number_format($totalRecords); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Showing</h5>
                <h3><?php echo number_format(count($logs)); ?> records</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Page</h5>
                <h3><?php echo $page; ?> of <?php echo $totalPages; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Actions</h5>
                <h3><?php echo count($actions); ?> unique</h3>
            </div>
        </div>
    </div>
</div>

<!-- Audit Log Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-list me-2"></i>Audit Log Entries
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <small><?php echo date('M j, Y', strtotime($log['created_at'])); ?></small><br>
                                <small class="text-muted"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo escapeOutput($log['username']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo escapeOutput($log['action']); ?></span>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 300px;" title="<?php echo escapeOutput($log['description']); ?>">
                                    <?php echo escapeOutput($log['description']); ?>
                                </div>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo escapeOutput($log['ip_address']); ?></small>
                            </td>
                            <td>
                                <?php if ($log['affected_table'] || $log['affected_record_id']): ?>
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            data-bs-toggle="modal" data-bs-target="#logDetailsModal"
                                            data-table="<?php echo escapeOutput($log['affected_table']); ?>"
                                            data-record="<?php echo escapeOutput($log['affected_record_id']); ?>"
                                            data-user-agent="<?php echo escapeOutput($log['user_agent']); ?>">
                                        <i class="bi bi-info-circle"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Audit log pagination">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Log Details Modal -->
<div class="modal fade" id="logDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Entry Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="logDetailsContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Clean Logs Modal -->
<div class="modal fade" id="cleanLogsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Clean Old Audit Logs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="clean_old_logs">
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        This action will permanently delete old audit log entries. This cannot be undone.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Delete logs older than (days)</label>
                        <input type="number" class="form-control" name="days" value="90" min="1" max="365">
                        <div class="form-text">Default is 90 days. Maximum is 365 days.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to delete old audit logs?')">
                        <i class="bi bi-trash me-1"></i>Clean Logs
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Load log details in modal
document.getElementById('logDetailsModal').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const table = button.getAttribute('data-table');
    const record = button.getAttribute('data-record');
    const userAgent = button.getAttribute('data-user-agent');
    
    let content = '<div class="row">';
    
    if (table) {
        content += '<div class="col-md-6"><strong>Affected Table:</strong><br>' + table + '</div>';
    }
    
    if (record) {
        content += '<div class="col-md-6"><strong>Record ID:</strong><br>' + record + '</div>';
    }
    
    content += '</div>';
    
    if (userAgent) {
        content += '<hr><div><strong>User Agent:</strong><br><small>' + userAgent + '</small></div>';
    }
    
    document.getElementById('logDetailsContent').innerHTML = content;
});

function exportAuditLogPDF() {
    const today = new Date();
    const startDate = document.getElementById('start_date')?.value || today.toISOString().split('T')[0];
    const endDate = document.getElementById('end_date')?.value || today.toISOString().split('T')[0];
    
    let url = '../pdf/generate.php?type=audit_log';
    url += '&start_date=' + encodeURIComponent(startDate);
    url += '&end_date=' + encodeURIComponent(endDate);
    url += '&download=1';
    
    window.open(url, '_blank');
}
</script>

<?php require_once '../includes/footer.php'; ?>
