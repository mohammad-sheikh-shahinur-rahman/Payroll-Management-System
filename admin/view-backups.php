<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

// Handle backup deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete_backup') {
    $backup_id = sanitizeInput($_POST['backup_id']);
    
    try {
        // Get backup file info
        $stmt = $pdo->prepare("SELECT filename FROM system_backups WHERE id = ?");
        $stmt->execute([$backup_id]);
        $backup = $stmt->fetch();
        
        if ($backup) {
            $file_path = '../backups/' . $backup['filename'];
            
            // Delete file if exists
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM system_backups WHERE id = ?");
            $stmt->execute([$backup_id]);
            
            logSecurityEvent('Backup Deleted', 'Deleted backup: ' . $backup['filename']);
            header('Location: view-backups.php?success=1');
            exit();
        }
    } catch (Exception $e) {
        header('Location: view-backups.php?error=1');
        exit();
    }
}

// Get all backups
try {
    $stmt = $pdo->prepare("
        SELECT sb.*, u.username as created_by_name 
        FROM system_backups sb 
        LEFT JOIN users u ON sb.created_by = u.id 
        ORDER BY sb.created_at DESC
    ");
    $stmt->execute();
    $backups = $stmt->fetchAll();
} catch (Exception $e) {
    $backups = [];
}

$page_title = "View Database Backups";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-database me-2"></i>Database Backups
        </h1>
        <a href="company-settings.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-2"></i>Back to Settings
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>Backup deleted successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>Error deleting backup. Please try again.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="bi bi-list me-2"></i>Backup History
            </h6>
            <div>
                <a href="create-backup.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus me-2"></i>Create New Backup
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($backups)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-database text-muted" style="font-size: 3rem;"></i>
                    <h5 class="text-muted mt-3">No backups found</h5>
                    <p class="text-muted">Create your first database backup to get started.</p>
                    <a href="create-backup.php" class="btn btn-primary">
                        <i class="bi bi-plus me-2"></i>Create Backup
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="backupsTable">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Filename</th>
                                <th>File Size</th>
                                <th>Created By</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $index => $backup): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <i class="bi bi-file-earmark-zip text-primary me-2"></i>
                                        <?= htmlspecialchars($backup['filename']) ?>
                                    </td>
                                    <td>
                                        <?php
                                        $file_path = '../backups/' . $backup['filename'];
                                        if (file_exists($file_path)) {
                                            $file_size = filesize($file_path);
                                            echo formatFileSize($file_size);
                                        } else {
                                            echo '<span class="text-danger">File not found</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <i class="bi bi-person me-2"></i>
                                        <?= htmlspecialchars($backup['created_by_name'] ?? 'Unknown') ?>
                                    </td>
                                    <td>
                                        <i class="bi bi-calendar me-2"></i>
                                        <?= formatDate($backup['created_at']) ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <?php if (file_exists($file_path)): ?>
                                                <a href="../backups/<?= urlencode($backup['filename']) ?>" 
                                                   class="btn btn-success btn-sm" 
                                                   download="<?= $backup['filename'] ?>"
                                                   title="Download Backup">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <button type="button" 
                                                    class="btn btn-danger btn-sm" 
                                                    onclick="deleteBackup(<?= $backup['id'] ?>, '<?= htmlspecialchars($backup['filename']) ?>')"
                                                    title="Delete Backup">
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

    <!-- Backup Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Backups
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= count($backups) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-database fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Available Files
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $available_files = 0;
                                foreach ($backups as $backup) {
                                    if (file_exists('../backups/' . $backup['filename'])) {
                                        $available_files++;
                                    }
                                }
                                echo $available_files;
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Size
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $total_size = 0;
                                foreach ($backups as $backup) {
                                    $file_path = '../backups/' . $backup['filename'];
                                    if (file_exists($file_path)) {
                                        $total_size += filesize($file_path);
                                    }
                                }
                                echo formatFileSize($total_size);
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-hdd fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Latest Backup
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                if (!empty($backups)) {
                                    echo formatDate($backups[0]['created_at'], 'M d, Y');
                                } else {
                                    echo 'None';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle text-danger me-2"></i>Confirm Delete
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the backup file <strong id="backupFileName"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete_backup">
                    <input type="hidden" name="backup_id" id="backupId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete Backup
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteBackup(backupId, filename) {
    document.getElementById('backupId').value = backupId;
    document.getElementById('backupFileName').textContent = filename;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Initialize DataTable
$(document).ready(function() {
    $('#backupsTable').DataTable({
        order: [[4, 'desc']], // Sort by created date descending
        pageLength: 25,
        language: {
            search: "Search backups:",
            lengthMenu: "Show _MENU_ backups per page",
            info: "Showing _START_ to _END_ of _TOTAL_ backups"
        }
    });
});
</script>

<?php
// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

include '../includes/footer.php';
?>
