<?php
/**
 * Configuration Management System
 * Loads environment variables and provides centralized configuration
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/../.env')) {
    $envFile = __DIR__ . '/../.env';
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, '"\'');
            
            if (!defined($key)) {
                define($key, $value);
            }
        }
    }
}

// Database Configuration (with fallbacks)
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'amaderso_pay');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Application Configuration
if (!defined('APP_NAME')) define('APP_NAME', 'Payroll Management System');
if (!defined('APP_ENV')) define('APP_ENV', 'production');
if (!defined('APP_DEBUG')) define('APP_DEBUG', false);
if (!defined('APP_URL')) define('APP_URL', 'http://localhost');
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', 'UTC');

// Security Configuration
if (!defined('SESSION_SECURE')) define('SESSION_SECURE', false);
if (!defined('SESSION_HTTPONLY')) define('SESSION_HTTPONLY', true);
if (!defined('SESSION_SAMESITE')) define('SESSION_SAMESITE', 'Lax');
if (!defined('CSRF_TOKEN_NAME')) define('CSRF_TOKEN_NAME', '_token');
if (!defined('PASSWORD_MIN_LENGTH')) define('PASSWORD_MIN_LENGTH', 8);

// File Upload Configuration
if (!defined('UPLOAD_MAX_SIZE')) define('UPLOAD_MAX_SIZE', 5242880);
if (!defined('ALLOWED_FILE_TYPES')) define('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,gif,pdf,doc,docx');
if (!defined('UPLOAD_PATH')) define('UPLOAD_PATH', 'uploads/');

// Email Configuration
if (!defined('MAIL_HOST')) define('MAIL_HOST', 'smtp.gmail.com');
if (!defined('MAIL_PORT')) define('MAIL_PORT', 587);
if (!defined('MAIL_USERNAME')) define('MAIL_USERNAME', '');
if (!defined('MAIL_PASSWORD')) define('MAIL_PASSWORD', '');
if (!defined('MAIL_ENCRYPTION')) define('MAIL_ENCRYPTION', 'tls');
if (!defined('MAIL_FROM_ADDRESS')) define('MAIL_FROM_ADDRESS', 'noreply@company.com');
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', 'Payroll System');

// PWA Configuration
if (!defined('PWA_ENABLED')) define('PWA_ENABLED', true);
if (!defined('PWA_NAME')) define('PWA_NAME', 'Payroll Management System');
if (!defined('PWA_SHORT_NAME')) define('PWA_SHORT_NAME', 'Payroll');
if (!defined('PWA_DESCRIPTION')) define('PWA_DESCRIPTION', 'Complete Payroll & Salary Slip Management System');
if (!defined('PWA_THEME_COLOR')) define('PWA_THEME_COLOR', '#0d6efd');
if (!defined('PWA_BACKGROUND_COLOR')) define('PWA_BACKGROUND_COLOR', '#0d6efd');
if (!defined('PWA_DISPLAY_MODE')) define('PWA_DISPLAY_MODE', 'standalone');

// Backup Configuration
if (!defined('BACKUP_RETENTION_DAYS')) define('BACKUP_RETENTION_DAYS', 30);
if (!defined('BACKUP_PATH')) define('BACKUP_PATH', 'backups/');
if (!defined('AUTO_BACKUP_ENABLED')) define('AUTO_BACKUP_ENABLED', true);
if (!defined('AUTO_BACKUP_TIME')) define('AUTO_BACKUP_TIME', '02:00');

// Logging Configuration
if (!defined('LOG_LEVEL')) define('LOG_LEVEL', 'error');
if (!defined('LOG_PATH')) define('LOG_PATH', 'logs/');
if (!defined('AUDIT_LOG_ENABLED')) define('AUDIT_LOG_ENABLED', true);

// Performance Configuration
if (!defined('CACHE_ENABLED')) define('CACHE_ENABLED', false);
if (!defined('CACHE_DRIVER')) define('CACHE_DRIVER', 'file');
if (!defined('CACHE_TTL')) define('CACHE_TTL', 3600);

/**
 * Get configuration value
 */
function config($key, $default = null) {
    $config = [
        'db' => [
            'host' => DB_HOST,
            'name' => DB_NAME,
            'user' => DB_USER,
            'pass' => DB_PASS,
        ],
        'app' => [
            'name' => APP_NAME,
            'env' => APP_ENV,
            'debug' => APP_DEBUG,
            'url' => APP_URL,
            'timezone' => APP_TIMEZONE,
        ],
        'security' => [
            'session_secure' => SESSION_SECURE,
            'session_httponly' => SESSION_HTTPONLY,
            'session_samesite' => SESSION_SAMESITE,
            'csrf_token_name' => CSRF_TOKEN_NAME,
            'password_min_length' => PASSWORD_MIN_LENGTH,
        ],
        'upload' => [
            'max_size' => UPLOAD_MAX_SIZE,
            'allowed_types' => ALLOWED_FILE_TYPES,
            'path' => UPLOAD_PATH,
        ],
        'mail' => [
            'host' => MAIL_HOST,
            'port' => MAIL_PORT,
            'username' => MAIL_USERNAME,
            'password' => MAIL_PASSWORD,
            'encryption' => MAIL_ENCRYPTION,
            'from_address' => MAIL_FROM_ADDRESS,
            'from_name' => MAIL_FROM_NAME,
        ],
        'pwa' => [
            'enabled' => PWA_ENABLED,
            'name' => PWA_NAME,
            'short_name' => PWA_SHORT_NAME,
            'description' => PWA_DESCRIPTION,
            'theme_color' => PWA_THEME_COLOR,
            'background_color' => PWA_BACKGROUND_COLOR,
            'display_mode' => PWA_DISPLAY_MODE,
        ],
        'backup' => [
            'retention_days' => BACKUP_RETENTION_DAYS,
            'path' => BACKUP_PATH,
            'auto_enabled' => AUTO_BACKUP_ENABLED,
            'auto_time' => AUTO_BACKUP_TIME,
        ],
        'logging' => [
            'level' => LOG_LEVEL,
            'path' => LOG_PATH,
            'audit_enabled' => AUDIT_LOG_ENABLED,
        ],
        'cache' => [
            'enabled' => CACHE_ENABLED,
            'driver' => CACHE_DRIVER,
            'ttl' => CACHE_TTL,
        ],
    ];
    
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (isset($value[$k])) {
            $value = $value[$k];
        } else {
            return $default;
        }
    }
    
    return $value;
}

/**
 * Check if application is in debug mode
 */
function isDebug() {
    return APP_DEBUG;
}

/**
 * Check if application is in production mode
 */
function isProduction() {
    return APP_ENV === 'production';
}

/**
 * Get application URL
 */
function appUrl($path = '') {
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Get upload path
 */
function uploadPath($filename = '') {
    return rtrim(UPLOAD_PATH, '/') . '/' . ltrim($filename, '/');
}

/**
 * Get backup path
 */
function backupPath($filename = '') {
    return rtrim(BACKUP_PATH, '/') . '/' . ltrim($filename, '/');
}

/**
 * Get log path
 */
function logPath($filename = '') {
    return rtrim(LOG_PATH, '/') . '/' . ltrim($filename, '/');
}
