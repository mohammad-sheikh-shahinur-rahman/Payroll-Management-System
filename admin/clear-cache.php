<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

function clearSystemCache() {
    $cache_dirs = [
        '../cache/',
        '../temp/',
        '../uploads/temp/'
    ];
    
    $cleared_files = 0;
    
    foreach ($cache_dirs as $dir) {
        if (is_dir($dir)) {
            $files = glob($dir . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                    $cleared_files++;
                }
            }
        }
    }
    
    // Clear session cache
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
    
    return $cleared_files;
}

try {
    $cleared_files = clearSystemCache();
    
    // Log the cache clearing
    logSecurityEvent('Cache Cleared', "Cleared $cleared_files cache files");
    
    echo json_encode([
        'success' => true, 
        'message' => "Cache cleared successfully. $cleared_files files removed."
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error clearing cache: ' . $e->getMessage()
    ]);
}
?>
