<?php
/**
 * Company Settings Page
 * Configure company information, branding, and system settings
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

$page_title = "Company Settings";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle form submission
if ($_POST) {
    try {
        // Handle logo upload
        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (in_array($_FILES['company_logo']['type'], $allowed_types) && $_FILES['company_logo']['size'] <= $max_size) {
                $upload_dir = '../assets/uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION);
                $filename = 'company_logo_' . time() . '.' . $file_extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $filepath)) {
                    $_POST['company_logo'] = 'assets/uploads/' . $filename;
                }
            }
        }
        
        // Update settings
        $settings = [
            'company_name', 'company_address', 'company_phone', 'company_email',
            'company_website', 'company_tax_id', 'currency', 'tax_rate',
            'working_hours', 'company_logo', 'pwa_name', 'pwa_short_name',
            'pwa_description', 'pwa_theme_color', 'pwa_background_color',
            'pwa_display_mode', 'pwa_notifications_enabled', 'pwa_offline_enabled'
        ];
        
        foreach ($settings as $setting) {
            if (isset($_POST[$setting])) {
                $value = sanitizeInput($_POST[$setting]);
                $stmt = $pdo->prepare("INSERT INTO company_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$setting, $value, $value]);
            }
        }
        
        $message = "Company settings updated successfully!";
        logSecurityEvent('Update Company Settings', 'Updated company configuration');
        
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get current settings
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM company_settings");
    $current_settings = [];
    while ($row = $stmt->fetch()) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch(PDOException $e) {
    $current_settings = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-gear me-2"></i>Company Settings</h2>
    <div>
        <button class="btn btn-success" onclick="exportSettings()">
            <i class="bi bi-download me-2"></i>Export Settings
        </button>
        <button class="btn btn-warning" onclick="resetSettings()">
            <i class="bi bi-arrow-clockwise me-2"></i>Reset to Default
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

        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
    <div class="row">
        <div class="col-lg-8">
            <!-- Company Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-building me-2"></i>Company Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="company_name" class="form-label">Company Name *</label>
                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                   value="<?php echo htmlspecialchars($current_settings['company_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="company_phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="company_phone" name="company_phone" 
                                   value="<?php echo htmlspecialchars($current_settings['company_phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="company_address" class="form-label">Company Address</label>
                        <textarea class="form-control" id="company_address" name="company_address" rows="3"><?php echo htmlspecialchars($current_settings['company_address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="company_email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="company_email" name="company_email" 
                                   value="<?php echo htmlspecialchars($current_settings['company_email'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="company_website" class="form-label">Website</label>
                            <input type="url" class="form-control" id="company_website" name="company_website" 
                                   value="<?php echo htmlspecialchars($current_settings['company_website'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="company_tax_id" class="form-label">Tax ID</label>
                            <input type="text" class="form-control" id="company_tax_id" name="company_tax_id" 
                                   value="<?php echo htmlspecialchars($current_settings['company_tax_id'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="currency" class="form-label">Currency</label>
                            <select class="form-select" id="currency" name="currency">
                                <option value="USD" <?php echo ($current_settings['currency'] ?? '') == 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                                <option value="EUR" <?php echo ($current_settings['currency'] ?? '') == 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                                <option value="GBP" <?php echo ($current_settings['currency'] ?? '') == 'GBP' ? 'selected' : ''; ?>>GBP (£)</option>
                                <option value="INR" <?php echo ($current_settings['currency'] ?? '') == 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- System Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-sliders me-2"></i>System Settings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tax_rate" class="form-label">Default Tax Rate (%)</label>
                            <input type="number" class="form-control" id="tax_rate" name="tax_rate" 
                                   value="<?php echo htmlspecialchars($current_settings['tax_rate'] ?? '15'); ?>" min="0" max="100" step="0.01">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="working_hours" class="form-label">Working Hours per Day</label>
                            <input type="number" class="form-control" id="working_hours" name="working_hours" 
                                   value="<?php echo htmlspecialchars($current_settings['working_hours'] ?? '8'); ?>" min="1" max="24">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- PWA Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-phone me-2"></i>Progressive Web App Settings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pwa_name" class="form-label">App Name</label>
                            <input type="text" class="form-control" id="pwa_name" name="pwa_name" 
                                   value="<?php echo htmlspecialchars($current_settings['pwa_name'] ?? 'Payroll Management System'); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pwa_short_name" class="form-label">Short Name</label>
                            <input type="text" class="form-control" id="pwa_short_name" name="pwa_short_name" 
                                   value="<?php echo htmlspecialchars($current_settings['pwa_short_name'] ?? 'Payroll'); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="pwa_description" class="form-label">App Description</label>
                        <textarea class="form-control" id="pwa_description" name="pwa_description" rows="2"><?php echo htmlspecialchars($current_settings['pwa_description'] ?? 'Complete Payroll & Salary Slip Management System'); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="pwa_theme_color" class="form-label">Theme Color</label>
                            <input type="color" class="form-control form-control-color" id="pwa_theme_color" name="pwa_theme_color" 
                                   value="<?php echo htmlspecialchars($current_settings['pwa_theme_color'] ?? '#0d6efd'); ?>">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="pwa_background_color" class="form-label">Background Color</label>
                            <input type="color" class="form-control form-control-color" id="pwa_background_color" name="pwa_background_color" 
                                   value="<?php echo htmlspecialchars($current_settings['pwa_background_color'] ?? '#0d6efd'); ?>">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="pwa_display_mode" class="form-label">Display Mode</label>
                            <select class="form-select" id="pwa_display_mode" name="pwa_display_mode">
                                <option value="standalone" <?php echo ($current_settings['pwa_display_mode'] ?? '') == 'standalone' ? 'selected' : ''; ?>>Standalone</option>
                                <option value="fullscreen" <?php echo ($current_settings['pwa_display_mode'] ?? '') == 'fullscreen' ? 'selected' : ''; ?>>Fullscreen</option>
                                <option value="minimal-ui" <?php echo ($current_settings['pwa_display_mode'] ?? '') == 'minimal-ui' ? 'selected' : ''; ?>>Minimal UI</option>
                                <option value="browser" <?php echo ($current_settings['pwa_display_mode'] ?? '') == 'browser' ? 'selected' : ''; ?>>Browser</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="pwa_notifications_enabled" name="pwa_notifications_enabled" value="1" 
                                       <?php echo ($current_settings['pwa_notifications_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="pwa_notifications_enabled">
                                    Enable Push Notifications
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="pwa_offline_enabled" name="pwa_offline_enabled" value="1" 
                                       <?php echo ($current_settings['pwa_offline_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="pwa_offline_enabled">
                                    Enable Offline Mode
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Company Logo -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-image me-2"></i>Company Logo
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($current_settings['company_logo'])): ?>
                        <div class="text-center mb-3">
                            <img src="../<?php echo htmlspecialchars($current_settings['company_logo']); ?>" 
                                 alt="Company Logo" class="img-fluid rounded" style="max-height: 150px;">
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="company_logo" class="form-label">Upload New Logo</label>
                        <input type="file" class="form-control" id="company_logo" name="company_logo" accept="image/*">
                        <div class="form-text">Recommended size: 512x512px, Max size: 5MB</div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-lightning me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Save Settings
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-house me-2"></i>Back to Dashboard
                        </a>
                        <a href="pwa-settings.php" class="btn btn-outline-info">
                            <i class="bi bi-phone me-2"></i>PWA Settings
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- System Information -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle me-2"></i>System Info
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted">PHP Version:</small>
                        <div class="fw-bold"><?php echo PHP_VERSION; ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Database:</small>
                        <div class="fw-bold">MySQL</div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Last Updated:</small>
                        <div class="fw-bold"><?php echo date('M d, Y H:i'); ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Settings Count:</small>
                        <div class="fw-bold"><?php echo count($current_settings); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function exportSettings() {
    // Create a JSON export of current settings
    const settings = <?php echo json_encode($current_settings); ?>;
    const dataStr = JSON.stringify(settings, null, 2);
    const dataBlob = new Blob([dataStr], {type: 'application/json'});
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'company_settings_' + new Date().toISOString().slice(0,10) + '.json';
    link.click();
}

function resetSettings() {
    if (confirm('Are you sure you want to reset all settings to default values? This action cannot be undone.')) {
        // Redirect to reset settings page
        window.location.href = 'reset-settings.php';
    }
}

// Preview logo before upload
document.getElementById('company_logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.createElement('img');
            preview.src = e.target.result;
            preview.className = 'img-fluid rounded mt-2';
            preview.style.maxHeight = '150px';
            
            const container = document.getElementById('company_logo').parentElement;
            const existingPreview = container.querySelector('img');
            if (existingPreview) {
                existingPreview.remove();
            }
            container.appendChild(preview);
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
