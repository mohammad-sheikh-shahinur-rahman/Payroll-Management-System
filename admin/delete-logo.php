<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($input['action'] === 'delete_logo') {
    try {
        // Get current logo path
        $stmt = $pdo->prepare("SELECT setting_value FROM company_settings WHERE setting_key = 'company_logo'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result && !empty($result['setting_value'])) {
            $logo_path = '../' . $result['setting_value'];
            
            // Delete file if exists
            if (file_exists($logo_path)) {
                unlink($logo_path);
            }
            
            // Remove from database
            $stmt = $pdo->prepare("DELETE FROM company_settings WHERE setting_key = 'company_logo'");
            $stmt->execute();
            
            logSecurityEvent('Company Logo Deleted', 'Deleted company logo');
            
            echo json_encode(['success' => true, 'message' => 'Logo deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No logo found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting logo: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
