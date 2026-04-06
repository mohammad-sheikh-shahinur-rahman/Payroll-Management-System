<?php
/**
 * Test Bootstrap File
 * Handles test environment setup and configuration
 */

// Prevent direct access
if (!defined('PHPUNIT_COMPOSER_INSTALL')) {
    die('Direct access not allowed');
}

// Set test environment
define('APP_ENV', 'testing');
define('APP_DEBUG', true);

// Load configuration
require_once __DIR__ . '/../includes/config.php';

// Create test database connection
try {
    $testDbHost = getenv('TEST_DB_HOST') ?: 'localhost';
    $testDbName = getenv('TEST_DB_NAME') ?: 'payroll_system_test';
    $testDbUser = getenv('TEST_DB_USER') ?: 'root';
    $testDbPass = getenv('TEST_DB_PASS') ?: '';
    
    $pdo = new PDO(
        "mysql:host={$testDbHost};dbname={$testDbName};charset=utf8mb4",
        $testDbUser,
        $testDbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    // Make PDO available globally for tests
    $GLOBALS['pdo'] = $pdo;
    
} catch (PDOException $e) {
    // For tests, we'll create a mock PDO if database is not available
    $pdo = null;
    $GLOBALS['pdo'] = $pdo;
}

// Load security functions (without session initialization for tests)
require_once __DIR__ . '/../includes/security.php';

// Load utility functions
require_once __DIR__ . '/../includes/functions.php';

// Set up test directories
$testDirs = ['uploads', 'backups', 'logs', 'temp', 'cache'];
foreach ($testDirs as $dir) {
    $testPath = __DIR__ . '/../' . $dir . '/test';
    if (!is_dir($testPath)) {
        mkdir($testPath, 0755, true);
    }
}

// Disable session management for tests
if (!function_exists('initSecureSession')) {
    function initSecureSession() {
        // Mock function for tests
        return true;
    }
}

// Disable security headers for tests
if (!function_exists('setSecurityHeaders')) {
    function setSecurityHeaders() {
        // Mock function for tests
        return true;
    }
}

// Mock functions for testing
if (!function_exists('logSecurityEvent')) {
    function logSecurityEvent($event, $details = '', $level = 'info') {
        // Mock logging for tests
        return true;
    }
}

if (!function_exists('getCompanySetting')) {
    function getCompanySetting($key, $default = null) {
        // Mock company settings for tests
        $settings = [
            'company_name' => 'Test Company',
            'company_address' => 'Test Address',
            'timezone' => 'UTC'
        ];
        return $settings[$key] ?? $default;
    }
}
