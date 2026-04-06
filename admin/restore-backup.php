<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

$page_title = "Restore Backup";
require_once '../includes/header.php';

$backup_id = $_GET['id'] ?? '';
$message = '';
$error = '';

if (empty($backup_id)) {
    $error = 'Backup ID is required.';
} else {
    try {
        // Get backup information
        $stmt = $pdo->prepare("SELECT * FROM system_backups WHERE id = ?");
        $stmt->execute([$backup_id]);
        $backup = $stmt->fetch();
        
        if (!$backup) {
            $error = 'Backup not found.';
        } elseif (!file_exists($backup['backup_path'])) {
            $error = 'Backup file not found on server.';
        } else {
            // Handle restore confirmation
            if (isset($_POST['confirm_restore'])) {
                // Get database configuration
                $host = 'localhost';
                $dbname = 'payroll_system';
                $username = 'root';
                $password = '';
                
                // Create restore command
                $command = "mysql --host=$host --user=$username";
                if (!empty($password)) {
                    $command .= " --password=$password";
                }
                $command .= " $dbname < " . escapeshellarg($backup['backup_path']);
                
                exec($command, $output, $return_var);
                
                if ($return_var === 0) {
                    $message = "Database restored successfully from backup: " . $backup['backup_name'];
                    logSecurityEvent('Restore Backup', "Restored database from backup: " . $backup['backup_name']);
                    
                    // Redirect after successful restore
                    header('Refresh: 3; URL=backup-system.php');
                } else {
                    $error = "Failed to restore database. Please check server configuration.";
                }
            }
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-arrow-clockwise me-2"></i>Restore Backup</h2>
    <a href="backup-system.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Backup System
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

<?php if (!empty($backup)): ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-exclamation-triangle me-2 text-warning"></i>
                        Restore Confirmation
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-exclamation-triangle me-2"></i>WARNING: This action will overwrite the current database!</h6>
                        <p class="mb-0">All current data will be lost and replaced with the backup data. This action cannot be undone.</p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Backup Details:</h6>
                            <ul class="list-unstyled">
                                <li><strong>Name:</strong> <?php echo htmlspecialchars($backup['backup_name']); ?></li>
                                <li><strong>Size:</strong> <?php echo formatBytes($backup['backup_size']); ?></li>
                                <li><strong>Created:</strong> <?php echo date('M d, Y H:i:s', strtotime($backup['created_at'])); ?></li>
                                <li><strong>File:</strong> <?php echo basename($backup['backup_path']); ?></li>
                            </ul>
                        </div>
                        
                        <div class="col-md-6">
                            <h6>Current Database:</h6>
                            <ul class="list-unstyled">
                                <li><strong>Database:</strong> payroll_system</li>
                                <li><strong>Host:</strong> localhost</li>
                                <li><strong>Current Time:</strong> <?php echo date('M d, Y H:i:s'); ?></li>
                                <li><strong>Status:</strong> <span class="badge bg-success">Active</span></li>
                            </ul>
                        </div>
                    </div>
                    
                    <form method="POST" onsubmit="return confirmRestore()">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="confirm_restore" value="1">
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirm_restore_check" required>
                            <label class="form-check-label" for="confirm_restore_check">
                                I understand that this will overwrite all current data
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirm_backup" required>
                            <label class="form-check-label" for="confirm_backup">
                                I have created a backup of the current database
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirm_final" required>
                            <label class="form-check-label" for="confirm_final">
                                I am absolutely sure I want to proceed
                            </label>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="backup-system.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-arrow-clockwise me-2"></i>Restore Database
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
                        <i class="bi bi-info-circle me-2"></i>Important Notes
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6>Before Restoring:</h6>
                        <ul class="mb-0">
                            <li>Create a backup of current data</li>
                            <li>Ensure no users are active</li>
                            <li>Close all database connections</li>
                            <li>Have sufficient disk space</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6>After Restoring:</h6>
                        <ul class="mb-0">
                            <li>Verify data integrity</li>
                            <li>Check system functionality</li>
                            <li>Update any cached data</li>
                            <li>Notify users of changes</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-shield-check me-2"></i>Safety Measures
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="backup-system.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-plus-circle me-2"></i>Create New Backup
                        </a>
                        <a href="audit-log.php" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-journal-text me-2"></i>View Audit Log
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-house me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function confirmRestore() {
    const checks = [
        document.getElementById('confirm_restore_check'),
        document.getElementById('confirm_backup'),
        document.getElementById('confirm_final')
    ];
    
    if (!checks.every(check => check.checked)) {
        alert('Please check all confirmation boxes before proceeding.');
        return false;
    }
    
    return confirm('FINAL WARNING: This will permanently overwrite all current database data. Are you absolutely sure you want to proceed?');
}

// Auto-refresh page after successful restore
<?php if ($message): ?>
setTimeout(function() {
    window.location.href = 'backup-system.php';
}, 3000);
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
