<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

// Database backup functionality
function createDatabaseBackup($pdo, $host, $dbname, $username, $password) {
    $backup_dir = '../backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $backup_file = $backup_dir . 'backup_' . $dbname . '_' . $timestamp . '.sql';
    
    // Create backup using mysqldump
    $command = "mysqldump --host=$host --user=$username --password=$password $dbname > $backup_file";
    
    if (system($command) === false) {
        return false;
    }
    
    // Compress the backup file
    $zip_file = $backup_file . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zip_file, ZipArchive::CREATE) === TRUE) {
        $zip->addFile($backup_file, basename($backup_file));
        $zip->close();
        unlink($backup_file); // Remove uncompressed file
        return $zip_file;
    }
    
    return $backup_file;
}

// Get database configuration
$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

// Create backup
$backup_file = createDatabaseBackup($pdo, $host, $dbname, $username, $password);

if ($backup_file) {
    // Log the backup creation
            logSecurityEvent('Database Backup Created', 'Created database backup: ' . basename($backup_file));
    
    // Download the backup file
    if (file_exists($backup_file)) {
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($backup_file) . '"');
        header('Content-Length: ' . filesize($backup_file));
        readfile($backup_file);
        unlink($backup_file); // Delete after download
        exit();
    }
} else {
    echo "Error creating backup. Please check your database configuration and permissions.";
}
?>
