<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

function resetSystemSettings() {
    global $pdo;
    
    try {
        // Reset company settings to default
        $default_settings = [
            'company_name' => 'Your Company Name',
            'company_email' => 'info@company.com',
            'company_phone' => '+1234567890',
            'company_website' => 'https://company.com',
            'company_address' => 'Company Address',
            'currency' => 'USD',
            'date_format' => 'Y-m-d',
            'timezone' => 'UTC',
            'working_hours' => '8',
            'overtime_rate' => '1.5',
            'tax_percentage' => '10',
            'pf_percentage' => '5'
        ];
        
        // Clear existing settings
        $stmt = $pdo->prepare("DELETE FROM company_settings");
        $stmt->execute();
        
        // Insert default settings
        $stmt = $pdo->prepare("INSERT INTO company_settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($default_settings as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

try {
    $success = resetSystemSettings();
    
    if ($success) {
        // Log the system reset
        logSecurityEvent('System Reset', 'Reset system to default settings');
        
        echo json_encode([
            'success' => true, 
            'message' => 'System reset successfully to default settings.'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error resetting system settings.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error resetting system: ' . $e->getMessage()
    ]);
}
?>
