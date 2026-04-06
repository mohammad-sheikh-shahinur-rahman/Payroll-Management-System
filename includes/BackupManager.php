<?php
/**
 * Backup Manager Class for Payroll Management System
 * Handles database and file backups with scheduling and restoration
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

class BackupManager {
    private $pdo;
    private $backupPath;
    private $maxBackups;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->backupPath = config('backup.path', 'backups/');
        $this->maxBackups = config('backup.retention_days', 30);
        
        // Ensure backup directory exists
        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }
    
    /**
     * Create a complete system backup
     */
    public function createBackup($userId = null) {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $backupId = 'backup_' . $timestamp;
            $backupDir = $this->backupPath . $backupId . '/';
            
            // Create backup directory
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            // Create database backup
            $dbBackup = $this->createDatabaseBackup($backupDir);
            
            // Create file backup
            $fileBackup = $this->createFileBackup($backupDir);
            
            // Create backup manifest
            $manifest = $this->createBackupManifest($backupId, $dbBackup, $fileBackup, $userId);
            
            // Compress backup
            $compressedFile = $this->compressBackup($backupDir, $backupId);
            
            // Clean up temporary files
            $this->cleanupTempFiles($backupDir);
            
            // Record backup in database
            $this->recordBackup($backupId, $compressedFile, $userId);
            
            // Clean old backups
            $this->cleanOldBackups();
            
            return [
                'success' => true,
                'backup_id' => $backupId,
                'file' => $compressedFile,
                'size' => filesize($compressedFile),
                'manifest' => $manifest
            ];
            
        } catch (Exception $e) {
            error_log("Backup creation error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Create database backup
     */
    private function createDatabaseBackup($backupDir) {
        $dbFile = $backupDir . 'database.sql';
        
        // Get database configuration
        $dbHost = config('db.host');
        $dbName = config('db.name');
        $dbUser = config('db.user');
        $dbPass = config('db.pass');
        
        // Create mysqldump command
        $command = sprintf(
            'mysqldump --host=%s --user=%s --password=%s --single-transaction --routines --triggers %s > %s',
            escapeshellarg($dbHost),
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName),
            escapeshellarg($dbFile)
        );
        
        // Execute backup command
        $output = [];
        $returnCode = 0;
        exec($command . ' 2>&1', $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new Exception('Database backup failed: ' . implode("\n", $output));
        }
        
        return $dbFile;
    }
    
    /**
     * Create file backup
     */
    private function createFileBackup($backupDir) {
        $filesDir = $backupDir . 'files/';
        mkdir($filesDir, 0755, true);
        
        $directories = [
            'uploads/',
            'assets/',
            'temp/',
            'cache/'
        ];
        
        $backedUpFiles = [];
        
        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                $destDir = $filesDir . $dir;
                mkdir($destDir, 0755, true);
                
                $this->copyDirectory($dir, $destDir, $backedUpFiles);
            }
        }
        
        return $backedUpFiles;
    }
    
    /**
     * Copy directory recursively
     */
    private function copyDirectory($source, $destination, &$files) {
        $dir = opendir($source);
        
        while (($file = readdir($dir)) !== false) {
            if ($file != '.' && $file != '..') {
                $sourcePath = $source . $file;
                $destPath = $destination . $file;
                
                if (is_dir($sourcePath)) {
                    mkdir($destPath, 0755, true);
                    $this->copyDirectory($sourcePath . '/', $destPath . '/', $files);
                } else {
                    if (copy($sourcePath, $destPath)) {
                        $files[] = [
                            'path' => $sourcePath,
                            'size' => filesize($sourcePath),
                            'modified' => filemtime($sourcePath)
                        ];
                    }
                }
            }
        }
        
        closedir($dir);
    }
    
    /**
     * Create backup manifest
     */
    private function createBackupManifest($backupId, $dbFile, $fileBackup, $userId) {
        $manifest = [
            'backup_id' => $backupId,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $userId,
            'system_info' => [
                'php_version' => PHP_VERSION,
                'mysql_version' => $this->getMySQLVersion(),
                'app_version' => '2.0.0'
            ],
            'database' => [
                'file' => basename($dbFile),
                'size' => filesize($dbFile),
                'tables' => $this->getDatabaseTables()
            ],
            'files' => [
                'count' => count($fileBackup),
                'total_size' => array_sum(array_column($fileBackup, 'size')),
                'directories' => ['uploads/', 'assets/', 'temp/', 'cache/']
            ]
        ];
        
        $manifestFile = dirname($dbFile) . '/manifest.json';
        file_put_contents($manifestFile, json_encode($manifest, JSON_PRETTY_PRINT));
        
        return $manifest;
    }
    
    /**
     * Compress backup directory
     */
    private function compressBackup($backupDir, $backupId) {
        $zipFile = $this->backupPath . $backupId . '.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) {
            throw new Exception('Cannot create ZIP file');
        }
        
        $this->addDirectoryToZip($zip, $backupDir, basename($backupDir));
        $zip->close();
        
        return $zipFile;
    }
    
    /**
     * Add directory to ZIP recursively
     */
    private function addDirectoryToZip($zip, $dir, $basePath) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = $basePath . '/' . substr($filePath, strlen($dir));
                
                $zip->addFile($filePath, $relativePath);
            }
        }
    }
    
    /**
     * Clean up temporary files
     */
    private function cleanupTempFiles($backupDir) {
        $this->removeDirectory($backupDir);
    }
    
    /**
     * Remove directory recursively
     */
    private function removeDirectory($dir) {
        if (is_dir($dir)) {
            $files = array_diff(scandir($dir), ['.', '..']);
            
            foreach ($files as $file) {
                $path = $dir . '/' . $file;
                
                if (is_dir($path)) {
                    $this->removeDirectory($path);
                } else {
                    unlink($path);
                }
            }
            
            rmdir($dir);
        }
    }
    
    /**
     * Record backup in database
     */
    private function recordBackup($backupId, $file, $userId) {
        $stmt = $this->pdo->prepare("
            INSERT INTO system_backups (filename, file_size, created_by) 
            VALUES (?, ?, ?)
        ");
        
        $stmt->execute([
            basename($file),
            filesize($file),
            $userId ?: $_SESSION['user_id'] ?? null
        ]);
    }
    
    /**
     * Clean old backups
     */
    private function cleanOldBackups() {
        $stmt = $this->pdo->prepare("
            SELECT filename, created_at 
            FROM system_backups 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY created_at ASC
        ");
        
        $stmt->execute([$this->maxBackups]);
        $oldBackups = $stmt->fetchAll();
        
        foreach ($oldBackups as $backup) {
            $filePath = $this->backupPath . $backup['filename'];
            
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            // Remove from database
            $stmt = $this->pdo->prepare("DELETE FROM system_backups WHERE filename = ?");
            $stmt->execute([$backup['filename']]);
        }
    }
    
    /**
     * Restore backup
     */
    public function restoreBackup($backupFile) {
        try {
            $tempDir = $this->backupPath . 'temp_restore_' . time() . '/';
            mkdir($tempDir, 0755, true);
            
            // Extract backup
            $zip = new ZipArchive();
            if ($zip->open($backupFile) !== TRUE) {
                throw new Exception('Cannot open backup file');
            }
            
            $zip->extractTo($tempDir);
            $zip->close();
            
            // Read manifest
            $manifestFile = $tempDir . 'manifest.json';
            if (!file_exists($manifestFile)) {
                throw new Exception('Backup manifest not found');
            }
            
            $manifest = json_decode(file_get_contents($manifestFile), true);
            
            // Restore database
            $this->restoreDatabase($tempDir . $manifest['database']['file']);
            
            // Restore files
            $this->restoreFiles($tempDir . 'files/');
            
            // Clean up
            $this->removeDirectory($tempDir);
            
            return [
                'success' => true,
                'backup_id' => $manifest['backup_id'],
                'restored_at' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            error_log("Backup restoration error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Restore database
     */
    private function restoreDatabase($sqlFile) {
        $dbHost = config('db.host');
        $dbName = config('db.name');
        $dbUser = config('db.user');
        $dbPass = config('db.pass');
        
        $command = sprintf(
            'mysql --host=%s --user=%s --password=%s %s < %s',
            escapeshellarg($dbHost),
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName),
            escapeshellarg($sqlFile)
        );
        
        $output = [];
        $returnCode = 0;
        exec($command . ' 2>&1', $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new Exception('Database restoration failed: ' . implode("\n", $output));
        }
    }
    
    /**
     * Restore files
     */
    private function restoreFiles($filesDir) {
        if (is_dir($filesDir)) {
            $this->copyDirectory($filesDir, './', []);
        }
    }
    
    /**
     * Get list of available backups
     */
    public function getBackups() {
        try {
            $stmt = $this->pdo->query("
                SELECT * FROM system_backups 
                ORDER BY created_at DESC
            ");
            
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Get backups error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get backup details
     */
    public function getBackupDetails($backupId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM system_backups 
                WHERE filename LIKE ?
            ");
            
            $stmt->execute(['%' . $backupId . '%']);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            error_log("Get backup details error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Delete backup
     */
    public function deleteBackup($backupId) {
        try {
            $backup = $this->getBackupDetails($backupId);
            
            if ($backup) {
                $filePath = $this->backupPath . $backup['filename'];
                
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                $stmt = $this->pdo->prepare("DELETE FROM system_backups WHERE id = ?");
                $stmt->execute([$backup['id']]);
                
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Backup not found'];
            
        } catch (Exception $e) {
            error_log("Delete backup error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get MySQL version
     */
    private function getMySQLVersion() {
        try {
            $stmt = $this->pdo->query("SELECT VERSION() as version");
            $result = $stmt->fetch();
            return $result['version'];
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
    
    /**
     * Get database tables
     */
    private function getDatabaseTables() {
        try {
            $stmt = $this->pdo->query("SHOW TABLES");
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get backup statistics
     */
    public function getBackupStats() {
        try {
            $stmt = $this->pdo->query("
                SELECT 
                    COUNT(*) as total_backups,
                    SUM(file_size) as total_size,
                    MAX(created_at) as last_backup,
                    MIN(created_at) as first_backup
                FROM system_backups
            ");
            
            return $stmt->fetch();
            
        } catch (Exception $e) {
            return [
                'total_backups' => 0,
                'total_size' => 0,
                'last_backup' => null,
                'first_backup' => null
            ];
        }
    }
}

