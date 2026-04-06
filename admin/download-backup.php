<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

$backup_id = $_GET['id'] ?? '';

if (empty($backup_id)) {
    die('Backup ID is required.');
}

try {
    // Get backup information
    $stmt = $pdo->prepare("SELECT * FROM system_backups WHERE id = ?");
    $stmt->execute([$backup_id]);
    $backup = $stmt->fetch();
    
    if (!$backup) {
        die('Backup not found.');
    }
    
    if (!file_exists($backup['backup_path'])) {
        die('Backup file not found on server.');
    }
    
    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($backup['backup_path']) . '"');
    header('Content-Length: ' . filesize($backup['backup_path']));
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // Output file content
    readfile($backup['backup_path']);
    
    // Log the download
            logSecurityEvent('Download Backup', "Downloaded backup: " . $backup['backup_name']);
    
} catch(PDOException $e) {
    die('Database error: ' . $e->getMessage());
}
?>
