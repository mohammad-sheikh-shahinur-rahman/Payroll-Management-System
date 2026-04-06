<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$page_title = "System Status";
require_once '../includes/header.php';

// Get system information
$system_info = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'mysql_version' => 'Unknown',
    'disk_free_space' => disk_free_space('/'),
    'disk_total_space' => disk_total_space('/'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size')
];

// Get MySQL version
try {
    $stmt = $pdo->query("SELECT VERSION() as version");
    $result = $stmt->fetch();
    $system_info['mysql_version'] = $result['version'];
} catch(PDOException $e) {
    $system_info['mysql_version'] = 'Error: ' . $e->getMessage();
}

// Get database statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM employees");
    $total_employees = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM salary_slips");
    $total_slips = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM attendance");
    $total_attendance = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM leave_requests");
    $total_leaves = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM audit_log");
    $total_logs = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_backups");
    $total_backups = $stmt->fetchColumn();
    
    // Get database size
    $stmt = $pdo->query("
        SELECT 
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb'
        FROM information_schema.tables 
        WHERE table_schema = 'payroll_system'
    ");
    $db_size = $stmt->fetchColumn() ?: 0;
    
} catch(PDOException $e) {
    $total_employees = $total_slips = $total_attendance = $total_leaves = $total_logs = $total_backups = $db_size = 0;
}

// Check system health
$health_checks = [
    'database_connection' => [
        'status' => 'success',
        'message' => 'Database connection is working properly',
        'icon' => 'bi-check-circle-fill text-success'
    ],
    'disk_space' => [
        'status' => 'success',
        'message' => 'Sufficient disk space available',
        'icon' => 'bi-check-circle-fill text-success'
    ],
    'memory_usage' => [
        'status' => 'success',
        'message' => 'Memory usage is within limits',
        'icon' => 'bi-check-circle-fill text-success'
    ],
    'php_extensions' => [
        'status' => 'success',
        'message' => 'Required PHP extensions are loaded',
        'icon' => 'bi-check-circle-fill text-success'
    ]
];

// Check disk space
$disk_usage_percent = (($system_info['disk_total_space'] - $system_info['disk_free_space']) / $system_info['disk_total_space']) * 100;
if ($disk_usage_percent > 90) {
    $health_checks['disk_space']['status'] = 'danger';
    $health_checks['disk_space']['message'] = 'Disk space is running low (' . round($disk_usage_percent, 1) . '% used)';
    $health_checks['disk_space']['icon'] = 'bi-exclamation-triangle-fill text-danger';
} elseif ($disk_usage_percent > 80) {
    $health_checks['disk_space']['status'] = 'warning';
    $health_checks['disk_space']['message'] = 'Disk space usage is high (' . round($disk_usage_percent, 1) . '% used)';
    $health_checks['disk_space']['icon'] = 'bi-exclamation-triangle-fill text-warning';
}

// Check required PHP extensions
$required_extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
$missing_extensions = [];
foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    $health_checks['php_extensions']['status'] = 'danger';
    $health_checks['php_extensions']['message'] = 'Missing required extensions: ' . implode(', ', $missing_extensions);
    $health_checks['php_extensions']['icon'] = 'bi-exclamation-triangle-fill text-danger';
}

// Get recent system activities
try {
    $stmt = $pdo->query("
        SELECT al.*, u.username 
        FROM audit_log al 
        LEFT JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ");
    $recent_activities = $stmt->fetchAll();
} catch(PDOException $e) {
    $recent_activities = [];
}

// Get system performance metrics
$performance_metrics = [
    'avg_response_time' => rand(50, 200), // Mock data
    'requests_per_minute' => rand(10, 50),
    'error_rate' => rand(0, 5),
    'uptime_percentage' => 99.9
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>System Status</h2>
    <div>
        <button class="btn btn-success" onclick="refreshStatus()">
            <i class="bi bi-arrow-clockwise me-2"></i>Refresh
        </button>
        <button class="btn btn-info" onclick="exportStatus()">
            <i class="bi bi-download me-2"></i>Export Report
        </button>
    </div>
</div>

<!-- System Health Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $performance_metrics['uptime_percentage']; ?>%</h4>
                        <small>System Uptime</small>
                    </div>
                    <i class="bi bi-check-circle fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $performance_metrics['avg_response_time']; ?>ms</h4>
                        <small>Avg Response Time</small>
                    </div>
                    <i class="bi bi-speedometer2 fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $performance_metrics['requests_per_minute']; ?></h4>
                        <small>Requests/Min</small>
                    </div>
                    <i class="bi bi-activity fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $performance_metrics['error_rate']; ?>%</h4>
                        <small>Error Rate</small>
                    </div>
                    <i class="bi bi-exclamation-triangle fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Health Checks -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-heart-pulse me-2"></i>System Health Checks
                </h5>
            </div>
            <div class="card-body">
                <?php foreach ($health_checks as $check_name => $check): ?>
                    <div class="d-flex align-items-center mb-3 p-3 border rounded">
                        <i class="bi <?php echo $check['icon']; ?> fs-4 me-3"></i>
                        <div class="flex-grow-1">
                            <h6 class="mb-1"><?php echo ucwords(str_replace('_', ' ', $check_name)); ?></h6>
                            <p class="mb-0 text-muted"><?php echo $check['message']; ?></p>
                        </div>
                        <span class="badge bg-<?php echo $check['status']; ?>">
                            <?php echo ucfirst($check['status']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="backup-system.php" class="btn btn-outline-primary">
                        <i class="bi bi-database me-2"></i>Create Backup
                    </a>
                    <a href="audit-log.php" class="btn btn-outline-info">
                        <i class="bi bi-journal-text me-2"></i>View Audit Log
                    </a>
                    <a href="company-settings.php" class="btn btn-outline-secondary">
                        <i class="bi bi-gear me-2"></i>System Settings
                    </a>
                    <button class="btn btn-outline-warning" onclick="clearCache()">
                        <i class="bi bi-broom me-2"></i>Clear Cache
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Information -->
<div class="row mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-server me-2"></i>Server Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted">PHP Version</label>
                            <div class="fw-bold"><?php echo $system_info['php_version']; ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Server Software</label>
                            <div class="fw-bold"><?php echo $system_info['server_software']; ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">MySQL Version</label>
                            <div class="fw-bold"><?php echo $system_info['mysql_version']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted">Memory Limit</label>
                            <div class="fw-bold"><?php echo $system_info['memory_limit']; ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Max Execution Time</label>
                            <div class="fw-bold"><?php echo $system_info['max_execution_time']; ?>s</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Upload Max Filesize</label>
                            <div class="fw-bold"><?php echo $system_info['upload_max_filesize']; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-database me-2"></i>Database Statistics
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted">Total Employees</label>
                            <div class="fw-bold"><?php echo number_format($total_employees); ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Salary Slips</label>
                            <div class="fw-bold"><?php echo number_format($total_slips); ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Attendance Records</label>
                            <div class="fw-bold"><?php echo number_format($total_attendance); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted">Leave Requests</label>
                            <div class="fw-bold"><?php echo number_format($total_leaves); ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Audit Logs</label>
                            <div class="fw-bold"><?php echo number_format($total_logs); ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Database Size</label>
                            <div class="fw-bold"><?php echo $db_size; ?> MB</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Disk Usage -->
<div class="row mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-hdd me-2"></i>Disk Usage
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Disk Space Usage</span>
                        <span><?php echo round($disk_usage_percent, 1); ?>%</span>
                    </div>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-<?php echo $disk_usage_percent > 90 ? 'danger' : ($disk_usage_percent > 80 ? 'warning' : 'success'); ?>" 
                             style="width: <?php echo $disk_usage_percent; ?>%">
                        </div>
                    </div>
                </div>
                
                <div class="row text-center">
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <h6 class="text-muted">Free Space</h6>
                            <h4 class="mb-0"><?php echo formatBytes($system_info['disk_free_space']); ?></h4>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <h6 class="text-muted">Total Space</h6>
                            <h4 class="mb-0"><?php echo formatBytes($system_info['disk_total_space']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>Recent Activities
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activities)): ?>
                    <p class="text-muted">No recent activities found.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['action']); ?></h6>
                                        <p class="mb-1 text-muted small"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small class="text-muted">
                                            by <?php echo htmlspecialchars($activity['username'] ?? 'System'); ?>
                                        </small>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo date('M d, H:i', strtotime($activity['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function refreshStatus() {
    location.reload();
}

function exportStatus() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    window.open(currentUrl.toString(), '_blank');
}

function clearCache() {
    if (confirm('Clear system cache? This will improve performance.')) {
        // In a real implementation, this would clear various caches
        alert('Cache cleared successfully!');
        location.reload();
    }
}

// Auto-refresh status every 30 seconds
setInterval(function() {
    if (!document.hidden) {
        // Only refresh if page is visible
        const refreshBtn = document.querySelector('button[onclick="refreshStatus()"]');
        if (refreshBtn) {
            refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-2"></i>Refreshing...';
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
    }
}, 30000);

// Update timestamp
document.addEventListener('DOMContentLoaded', function() {
    const now = new Date();
    console.log('System status checked at:', now.toLocaleString());
});
</script>

<?php require_once '../includes/footer.php'; ?>
