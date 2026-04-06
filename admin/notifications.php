<?php
require_once '../includes/security.php';
requireAdmin();
$page_title = "System Notifications";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle notification creation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verifyCSRFToken();
    
    $title = sanitizeInput($_POST['title']);
    $message_text = sanitizeInput($_POST['message']);
    $type = sanitizeInput($_POST['type']);
    $priority = sanitizeInput($_POST['priority']);
    $target_users = sanitizeInput($_POST['target_users']);
    
    // Validation
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Notification title is required.";
    }
    
    if (empty($message_text)) {
        $errors[] = "Notification message is required.";
    }
    
    if (empty($type)) {
        $errors[] = "Notification type is required.";
    }
    
    if (empty($priority)) {
        $errors[] = "Priority level is required.";
    }
    
    if (empty($errors)) {
        try {
            // Insert notification
            $stmt = $pdo->prepare("
                INSERT INTO system_notifications (title, message, type, priority, target_users, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([$title, $message_text, $type, $priority, $target_users, $_SESSION['user_id']]);
            
            $notification_id = $pdo->lastInsertId();
            
            // Log the notification creation
            logSecurityEvent('Create Notification', "Created system notification: $title");
            
            $message = "Notification sent successfully!";
            
            // Clear form data
            $_POST = array();
            
        } catch(PDOException $e) {
            $error = "Error creating notification: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get recent notifications
try {
    $stmt = $pdo->query("
        SELECT sn.*, u.username as created_by_name
        FROM system_notifications sn
        LEFT JOIN users u ON sn.created_by = u.id
        ORDER BY sn.created_at DESC
        LIMIT 50
    ");
    $notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading notifications: " . $e->getMessage();
    $notifications = [];
}

// Get notification statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_notifications");
    $total_notifications = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_notifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recent_notifications = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_notifications WHERE priority = 'high'");
    $high_priority = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_notifications WHERE type = 'announcement'");
    $announcements = $stmt->fetchColumn();
    
} catch(PDOException $e) {
    $total_notifications = $recent_notifications = $high_priority = $announcements = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-bell me-2"></i>System Notifications</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newNotificationModal">
        <i class="bi bi-plus-circle me-2"></i>Send Notification
    </button>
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
                        <h4 class="mb-0"><?php echo $total_notifications; ?></h4>
                        <small>Total Notifications</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-bell fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $recent_notifications; ?></h4>
                        <small>This Week</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-calendar-week fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $high_priority; ?></h4>
                        <small>High Priority</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-exclamation-triangle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?php echo $announcements; ?></h4>
                        <small>Announcements</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-megaphone fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Notifications -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-clock-history me-2"></i>Recent Notifications
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($notifications)): ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-bell-slash fs-1"></i>
                <p class="mt-2">No notifications sent yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Priority</th>
                            <th>Target</th>
                            <th>Sent By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notifications as $notification): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($notification['message'], 0, 100)); ?>...</small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $notification['type'] == 'announcement' ? 'primary' : ($notification['type'] == 'reminder' ? 'warning' : 'info'); ?>">
                                        <?php echo ucfirst($notification['type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $notification['priority'] == 'high' ? 'danger' : ($notification['priority'] == 'medium' ? 'warning' : 'success'); ?>">
                                        <?php echo ucfirst($notification['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo ucfirst($notification['target_users']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($notification['created_by_name'] ?? 'System'); ?></small>
                                </td>
                                <td>
                                    <small><?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewNotification(<?php echo $notification['id']; ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Notification Modal -->
<div class="modal fade" id="newNotificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-bell-plus me-2"></i>Send New Notification
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="title" class="form-label">Notification Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo isset($_POST['title']) ? escapeOutput($_POST['title']) : ''; ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="type" class="form-label">Type *</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Select Type</option>
                                <option value="announcement" <?php echo (isset($_POST['type']) && $_POST['type'] == 'announcement') ? 'selected' : ''; ?>>Announcement</option>
                                <option value="reminder" <?php echo (isset($_POST['type']) && $_POST['type'] == 'reminder') ? 'selected' : ''; ?>>Reminder</option>
                                <option value="update" <?php echo (isset($_POST['type']) && $_POST['type'] == 'update') ? 'selected' : ''; ?>>Update</option>
                                <option value="alert" <?php echo (isset($_POST['type']) && $_POST['type'] == 'alert') ? 'selected' : ''; ?>>Alert</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label">Priority *</label>
                            <select class="form-select" id="priority" name="priority" required>
                                <option value="">Select Priority</option>
                                <option value="low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="target_users" class="form-label">Target Users *</label>
                            <select class="form-select" id="target_users" name="target_users" required>
                                <option value="">Select Target</option>
                                <option value="all" <?php echo (isset($_POST['target_users']) && $_POST['target_users'] == 'all') ? 'selected' : ''; ?>>All Employees</option>
                                <option value="active" <?php echo (isset($_POST['target_users']) && $_POST['target_users'] == 'active') ? 'selected' : ''; ?>>Active Employees</option>
                                <option value="admin" <?php echo (isset($_POST['target_users']) && $_POST['target_users'] == 'admin') ? 'selected' : ''; ?>>Administrators Only</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message *</label>
                        <textarea class="form-control" id="message" name="message" rows="5" 
                                  required placeholder="Enter your notification message here..."><?php echo isset($_POST['message']) ? escapeOutput($_POST['message']) : ''; ?></textarea>
                        <div class="form-text">Maximum 500 characters</div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Notifications will be sent to all target users immediately.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-2"></i>Send Notification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Notification Modal -->
<div class="modal fade" id="viewNotificationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-bell me-2"></i>Notification Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="notificationDetails">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewNotification(id) {
    // This would typically load notification details via AJAX
    // For now, we'll show a placeholder
    document.getElementById('notificationDetails').innerHTML = `
        <div class="text-center">
            <i class="bi bi-bell fs-1 text-primary mb-3"></i>
            <p>Notification details would be loaded here for ID: ${id}</p>
        </div>
    `;
    
    new bootstrap.Modal(document.getElementById('viewNotificationModal')).show();
}

// Auto-close alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php require_once '../includes/footer.php'; ?>
