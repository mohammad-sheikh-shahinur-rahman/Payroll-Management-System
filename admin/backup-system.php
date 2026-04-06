<?php
require_once '../includes/security.php';
requireAdmin();

$page_title = "System Backup";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle backup creation
if (isset($_POST['action']) && $_POST['action'] == 'create_backup') {
    try {
        $backup_name = 'backup_' . date('Y-m-d_H-i-s');
        $backup_dir = '../backups/';
        
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $backup_file = $backup_dir . $backup_name . '.sql';
        
        // Get database configuration
        $host = 'localhost';
        $dbname = 'payroll_system';
        $username = 'root';
        $password = '';
        
        // Create backup using mysqldump
        $command = "mysqldump --host=$host --user=$username";
        if (!empty($password)) {
            $command .= " --password=$password";
        }
        $command .= " $dbname > $backup_file";
        
        exec($command, $output, $return_var);
        
        if ($return_var === 0) {
            $backup_size = filesize($backup_file);
            
            // Record backup in database
            $stmt = $pdo->prepare("INSERT INTO system_backups (backup_name, backup_path, backup_size, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$backup_name, $backup_file, $backup_size, $_SESSION['user_id']]);
            
            $message = "Backup created successfully! File: $backup_name.sql";
            logSecurityEvent('Create Backup', "Created backup: $backup_name");
        } else {
            $error = "Failed to create backup. Please check server configuration.";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Handle backup deletion
if (isset($_POST['action']) && $_POST['action'] == 'delete_backup') {
    try {
        $backup_id = sanitizeInput($_POST['backup_id'], 'int');
        
        // Get backup file path
        $stmt = $pdo->prepare("SELECT backup_path FROM system_backups WHERE id = ?");
        $stmt->execute([$backup_id]);
        $backup = $stmt->fetch();
        
        if ($backup && file_exists($backup['backup_path'])) {
            unlink($backup['backup_path']);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM system_backups WHERE id = ?");
        $stmt->execute([$backup_id]);
        
        $message = "Backup deleted successfully!";
        logSecurityEvent('Delete Backup', "Deleted backup ID: $backup_id");
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get existing backups
try {
    $stmt = $pdo->query("
        SELECT sb.*, CONCAT(u.username) as created_by_name
        FROM system_backups sb
        LEFT JOIN users u ON sb.created_by = u.id
        ORDER BY sb.created_at DESC
    ");
    $backups = $stmt->fetchAll();
} catch(PDOException $e) {
    $backups = [];
}

// Get backup statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_backups");
    $total_backups = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT SUM(backup_size) FROM system_backups");
    $total_size = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_backups WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recent_backups = $stmt->fetchColumn();
} catch(PDOException $e) {
    $total_backups = $total_size = $recent_backups = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-database me-2"></i>System Backup</h2>
    <div>
        <button class="btn btn-success" onclick="createBackup()">
            <i class="bi bi-plus-circle me-2"></i>Create Backup
        </button>
        <button class="btn btn-info" onclick="exportBackupList()">
            <i class="bi bi-download me-2"></i>Export List
        </button>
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

<!-- Backup Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $total_backups; ?></h4>
                        <small>Total Backups</small>
                    </div>
                    <i class="bi bi-database fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $recent_backups; ?></h4>
                        <small>This Week</small>
                    </div>
                    <i class="bi bi-calendar-week fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo formatBytes($total_size); ?></h4>
                        <small>Total Size</small>
                    </div>
                    <i class="bi bi-hdd fs-1"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $total_backups > 0 ? round($total_size / $total_backups / 1024, 1) : 0; ?> KB</h4>
                        <small>Avg Size</small>
                    </div>
                    <i class="bi bi-graph-up fs-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Backup Options -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-gear me-2"></i>Backup Options
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" id="backupForm">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="create_backup">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Backup Type</label>
                            <select class="form-select" id="backup_type">
                                <option value="full">Full Database Backup</option>
                                <option value="structure">Structure Only</option>
                                <option value="data">Data Only</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Compression</label>
                            <select class="form-select" id="compression">
                                <option value="none">No Compression</option>
                                <option value="gzip">GZIP Compression</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="include_logs" checked>
                            <label class="form-check-label" for="include_logs">
                                Include audit logs
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="include_settings" checked>
                            <label class="form-check-label" for="include_settings">
                                Include system settings
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="include_uploads">
                            <label class="form-check-label" for="include_uploads">
                                Include uploaded files
                            </label>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Full database backup includes all tables and data. This may take several minutes depending on database size.
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>Backup Schedule
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Auto Backup</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="auto_backup">
                        <label class="form-check-label" for="auto_backup">
                            Enable automatic backups
                        </label>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Frequency</label>
                    <select class="form-select" id="backup_frequency">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Retention</label>
                    <select class="form-select" id="retention_period">
                        <option value="7">7 days</option>
                        <option value="30">30 days</option>
                        <option value="90">90 days</option>
                        <option value="365">1 year</option>
                    </select>
                </div>
                
                <div class="d-grid">
                    <button class="btn btn-outline-primary" onclick="saveSchedule()">
                        <i class="bi bi-save me-2"></i>Save Schedule
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Backup History -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2"></i>
                Backup History (<?php echo count($backups); ?>)
            </h5>
            <div>
                <button class="btn btn-outline-danger btn-sm" onclick="deleteOldBackups()">
                    <i class="bi bi-trash me-2"></i>Delete Old
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($backups)): ?>
            <div class="text-center py-4">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No backups found. Create your first backup to get started.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Backup Name</th>
                            <th>Size</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $backup): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($backup['backup_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo basename($backup['backup_path']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo formatBytes($backup['backup_size']); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($backup['created_by_name'] ?? 'System'); ?>
                                </td>
                                <td>
                                    <small><?php echo date('M d, Y H:i', strtotime($backup['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php if (file_exists($backup['backup_path'])): ?>
                                        <span class="badge bg-success">Available</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Missing</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if (file_exists($backup['backup_path'])): ?>
                                            <a href="download-backup.php?id=<?php echo $backup['id']; ?>" 
                                               class="btn btn-primary" title="Download">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <button type="button" class="btn btn-info" onclick="restoreBackup(<?php echo $backup['id']; ?>)" title="Restore">
                                                <i class="bi bi-arrow-clockwise"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-danger" onclick="deleteBackup(<?php echo $backup['id']; ?>)" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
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

<script>
function createBackup() {
    if (confirm('Create a new database backup? This may take several minutes.')) {
        document.getElementById('backupForm').submit();
    }
}

function deleteBackup(backupId) {
    if (confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_backup">
            <input type="hidden" name="backup_id" value="${backupId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreBackup(backupId) {
    if (confirm('WARNING: This will restore the database to a previous state. All current data will be lost. Are you sure?')) {
        if (confirm('Are you absolutely sure? This action cannot be undone.')) {
            window.location.href = `restore-backup.php?id=${backupId}`;
        }
    }
}

function deleteOldBackups() {
    const days = prompt('Delete backups older than how many days?', '30');
    if (days && !isNaN(days)) {
        if (confirm(`Delete backups older than ${days} days?`)) {
            window.location.href = `delete-old-backups.php?days=${days}`;
        }
    }
}

function exportBackupList() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('export', '1');
    window.open(currentUrl.toString(), '_blank');
}

function saveSchedule() {
    const autoBackup = document.getElementById('auto_backup').checked;
    const frequency = document.getElementById('backup_frequency').value;
    const retention = document.getElementById('retention_period').value;
    
    // Save to localStorage for demo purposes
    // In production, this would be saved to database
    localStorage.setItem('backup_schedule', JSON.stringify({
        autoBackup,
        frequency,
        retention
    }));
    
    alert('Backup schedule saved successfully!');
}

// Load saved schedule
document.addEventListener('DOMContentLoaded', function() {
    const saved = localStorage.getItem('backup_schedule');
    if (saved) {
        const schedule = JSON.parse(saved);
        document.getElementById('auto_backup').checked = schedule.autoBackup;
        document.getElementById('backup_frequency').value = schedule.frequency;
        document.getElementById('retention_period').value = schedule.retention;
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
