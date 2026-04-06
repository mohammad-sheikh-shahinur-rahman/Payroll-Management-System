<?php
require_once '../includes/security.php';
requireAdmin();
$page_title = "PWA Settings";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle PWA settings update
if ($_POST) {
    try {
        // Update PWA settings in company_settings table
        $settings = [
            'pwa_enabled' => $_POST['pwa_enabled'] ?? '0',
            'pwa_name' => sanitizeInput($_POST['pwa_name'] ?? 'Payroll Management System'),
            'pwa_short_name' => sanitizeInput($_POST['pwa_short_name'] ?? 'Payroll'),
            'pwa_description' => sanitizeInput($_POST['pwa_description'] ?? 'Complete Payroll & Salary Slip Management System'),
            'pwa_theme_color' => sanitizeInput($_POST['pwa_theme_color'] ?? '#0d6efd'),
            'pwa_background_color' => sanitizeInput($_POST['pwa_background_color'] ?? '#0d6efd'),
            'pwa_display_mode' => sanitizeInput($_POST['pwa_display_mode'] ?? 'standalone'),
            'pwa_notifications_enabled' => $_POST['pwa_notifications_enabled'] ?? '0',
            'pwa_offline_enabled' => $_POST['pwa_offline_enabled'] ?? '1'
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO company_settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?
            ");
            $stmt->execute([$key, $value, $value]);
        }
        
        $message = "PWA settings updated successfully!";
        logSecurityEvent('Update PWA Settings', 'Updated PWA configuration');
        
    } catch(PDOException $e) {
        $error = "Error updating PWA settings: " . $e->getMessage();
    }
}

// Get current PWA settings
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM company_settings WHERE setting_key LIKE 'pwa_%'");
    $pwaSettings = [];
    while ($row = $stmt->fetch()) {
        $pwaSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch(PDOException $e) {
    $error = "Error loading PWA settings: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-phone me-2"></i>PWA Settings</h2>
    <a href="dashboard.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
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

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-gear me-2"></i>
                    Progressive Web App Configuration
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pwa_enabled" class="form-label">Enable PWA</label>
                            <select class="form-select" id="pwa_enabled" name="pwa_enabled">
                                <option value="1" <?php echo ($pwaSettings['pwa_enabled'] ?? '0') == '1' ? 'selected' : ''; ?>>Enabled</option>
                                <option value="0" <?php echo ($pwaSettings['pwa_enabled'] ?? '0') == '0' ? 'selected' : ''; ?>>Disabled</option>
                            </select>
                            <div class="form-text">Enable Progressive Web App features</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pwa_display_mode" class="form-label">Display Mode</label>
                            <select class="form-select" id="pwa_display_mode" name="pwa_display_mode">
                                <option value="standalone" <?php echo ($pwaSettings['pwa_display_mode'] ?? 'standalone') == 'standalone' ? 'selected' : ''; ?>>Standalone</option>
                                <option value="fullscreen" <?php echo ($pwaSettings['pwa_display_mode'] ?? 'standalone') == 'fullscreen' ? 'selected' : ''; ?>>Fullscreen</option>
                                <option value="minimal-ui" <?php echo ($pwaSettings['pwa_display_mode'] ?? 'standalone') == 'minimal-ui' ? 'selected' : ''; ?>>Minimal UI</option>
                                <option value="browser" <?php echo ($pwaSettings['pwa_display_mode'] ?? 'standalone') == 'browser' ? 'selected' : ''; ?>>Browser</option>
                            </select>
                            <div class="form-text">How the app appears when launched</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pwa_name" class="form-label">App Name</label>
                            <input type="text" class="form-control" id="pwa_name" name="pwa_name" 
                                   value="<?php echo htmlspecialchars($pwaSettings['pwa_name'] ?? 'Payroll Management System'); ?>">
                            <div class="form-text">Full name of the application</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pwa_short_name" class="form-label">Short Name</label>
                            <input type="text" class="form-control" id="pwa_short_name" name="pwa_short_name" 
                                   value="<?php echo htmlspecialchars($pwaSettings['pwa_short_name'] ?? 'Payroll'); ?>">
                            <div class="form-text">Short name for home screen</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="pwa_description" class="form-label">Description</label>
                        <textarea class="form-control" id="pwa_description" name="pwa_description" rows="3"><?php echo htmlspecialchars($pwaSettings['pwa_description'] ?? 'Complete Payroll & Salary Slip Management System'); ?></textarea>
                        <div class="form-text">App description for app stores</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pwa_theme_color" class="form-label">Theme Color</label>
                            <input type="color" class="form-control form-control-color" id="pwa_theme_color" name="pwa_theme_color" 
                                   value="<?php echo htmlspecialchars($pwaSettings['pwa_theme_color'] ?? '#0d6efd'); ?>">
                            <div class="form-text">Primary theme color</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pwa_background_color" class="form-label">Background Color</label>
                            <input type="color" class="form-control form-control-color" id="pwa_background_color" name="pwa_background_color" 
                                   value="<?php echo htmlspecialchars($pwaSettings['pwa_background_color'] ?? '#0d6efd'); ?>">
                            <div class="form-text">Splash screen background</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pwa_notifications_enabled" class="form-label">Push Notifications</label>
                            <select class="form-select" id="pwa_notifications_enabled" name="pwa_notifications_enabled">
                                <option value="1" <?php echo ($pwaSettings['pwa_notifications_enabled'] ?? '0') == '1' ? 'selected' : ''; ?>>Enabled</option>
                                <option value="0" <?php echo ($pwaSettings['pwa_notifications_enabled'] ?? '0') == '0' ? 'selected' : ''; ?>>Disabled</option>
                            </select>
                            <div class="form-text">Enable push notifications</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pwa_offline_enabled" class="form-label">Offline Mode</label>
                            <select class="form-select" id="pwa_offline_enabled" name="pwa_offline_enabled">
                                <option value="1" <?php echo ($pwaSettings['pwa_offline_enabled'] ?? '1') == '1' ? 'selected' : ''; ?>>Enabled</option>
                                <option value="0" <?php echo ($pwaSettings['pwa_offline_enabled'] ?? '1') == '0' ? 'selected' : ''; ?>>Disabled</option>
                            </select>
                            <div class="form-text">Enable offline functionality</div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Save Settings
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
                    PWA Information
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6>Current Status</h6>
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-<?php echo ($pwaSettings['pwa_enabled'] ?? '0') == '1' ? 'success' : 'secondary'; ?> me-2">
                            <?php echo ($pwaSettings['pwa_enabled'] ?? '0') == '1' ? 'Enabled' : 'Disabled'; ?>
                        </span>
                        <small class="text-muted">PWA Features</small>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h6>Features</h6>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check-circle text-success me-2"></i>Install to Home Screen</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Offline Functionality</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Push Notifications</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Background Sync</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>App-like Experience</li>
                    </ul>
                </div>
                
                <div class="mb-3">
                    <h6>Quick Actions</h6>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="testPWA()">
                            <i class="bi bi-play-circle me-2"></i>Test PWA
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="clearCache()">
                            <i class="bi bi-trash me-2"></i>Clear Cache
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="updateManifest()">
                            <i class="bi bi-arrow-clockwise me-2"></i>Update Manifest
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-phone me-2"></i>
                    Installation Guide
                </h5>
            </div>
            <div class="card-body">
                <h6>Android (Chrome)</h6>
                <ol class="small">
                    <li>Open the website in Chrome</li>
                    <li>Tap the menu (⋮)</li>
                    <li>Select "Add to Home screen"</li>
                    <li>Follow the prompts</li>
                </ol>
                
                <h6>iOS (Safari)</h6>
                <ol class="small">
                    <li>Open the website in Safari</li>
                    <li>Tap the share button</li>
                    <li>Select "Add to Home Screen"</li>
                    <li>Tap "Add"</li>
                </ol>
                
                <h6>Desktop (Chrome/Edge)</h6>
                <ol class="small">
                    <li>Open the website</li>
                    <li>Click the install icon in address bar</li>
                    <li>Click "Install"</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script>
function testPWA() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(registrations => {
            if (registrations.length > 0) {
                alert('Service Worker is registered and PWA is working!');
            } else {
                alert('Service Worker not found. PWA may not be working properly.');
            }
        });
    } else {
        alert('Service Worker not supported in this browser.');
    }
}

function clearCache() {
    if ('caches' in window) {
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => caches.delete(cacheName))
            );
        }).then(() => {
            alert('Cache cleared successfully!');
        });
    } else {
        alert('Cache API not supported.');
    }
}

function updateManifest() {
    // Force reload to update manifest
    location.reload();
}
</script>

<?php require_once '../includes/footer.php'; ?>
