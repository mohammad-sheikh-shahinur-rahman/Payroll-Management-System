<?php
/**
 * Security Utilities for Payroll Management System
 * Comprehensive security functions for session management, CSRF protection, and input validation
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/config.php';

/**
 * Initialize secure session
 */
function initSecureSession() {
    // Only initialize if headers haven't been sent
    if (headers_sent()) {
        return;
    }
    
    // Set secure session parameters
    $secure = config('security.session_secure', false);
    $httponly = config('security.session_httponly', true);
    $samesite = config('security.session_samesite', 'Lax');
    
    // Set session cookie parameters
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => $samesite
    ]);
    
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Regenerate session ID if not set
    if (!isset($_SESSION['initialized'])) {
        session_regenerate_id(true);
        $_SESSION['initialized'] = true;
        $_SESSION['created_at'] = time();
    }
    
    // Check session timeout
    $timeout = config('security.session_timeout', 3600);
    if (isset($_SESSION['created_at']) && (time() - $_SESSION['created_at']) > $timeout) {
        session_destroy();
        if (!headers_sent()) {
            header('Location: /login.php?timeout=1');
            exit();
        }
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Verify CSRF token from POST request
 */
function verifyCSRFToken() {
    $tokenName = config('security.csrf_token_name', '_token');
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST[$tokenName] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        
        if (!$token || !validateCSRFToken($token)) {
            http_response_code(419); // CSRF token mismatch
            die('CSRF token validation failed. Please refresh the page and try again.');
        }
    }
}

/**
 * Sanitize input data
 */
function sanitizeInput($data, $type = 'string') {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    
    switch ($type) {
        case 'email':
            return filter_var($data, FILTER_SANITIZE_EMAIL);
        case 'url':
            return filter_var($data, FILTER_SANITIZE_URL);
        case 'int':
            return filter_var($data, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return filter_var($data, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'string':
        default:
            return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Validate email address
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 */
function validatePassword($password) {
    $minLength = config('security.password_min_length', 8);
    
    if (strlen($password) < $minLength) {
        return false;
    }
    
    // Check for at least one uppercase letter, one lowercase letter, and one number
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        return false;
    }
    
    return true;
}

/**
 * Hash password securely
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate secure random token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowedTypes = null, $maxSize = null) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['valid' => false, 'error' => 'No file uploaded'];
    }
    
    // Check file size
    $maxSize = $maxSize ?: config('upload.max_size', 5242880); // 5MB default
    if ($file['size'] > $maxSize) {
        return ['valid' => false, 'error' => 'File size exceeds limit'];
    }
    
    // Check file type
    $allowedTypes = $allowedTypes ?: explode(',', config('upload.allowed_types', 'jpg,jpeg,png,gif,pdf,doc,docx'));
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['valid' => false, 'error' => 'File type not allowed'];
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowedMimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    if (isset($allowedMimes[$fileExtension]) && $mimeType !== $allowedMimes[$fileExtension]) {
        return ['valid' => false, 'error' => 'Invalid file type'];
    }
    
    return ['valid' => true, 'extension' => $fileExtension, 'mime' => $mimeType];
}

/**
 * Secure file upload
 */
function secureFileUpload($file, $destination, $allowedTypes = null, $maxSize = null) {
    $validation = validateFileUpload($file, $allowedTypes, $maxSize);
    
    if (!$validation['valid']) {
        return ['success' => false, 'error' => $validation['error']];
    }
    
    // Generate secure filename
    $extension = $validation['extension'];
    $secureFilename = generateSecureToken(16) . '.' . $extension;
    $filepath = rtrim($destination, '/') . '/' . $secureFilename;
    
    // Ensure destination directory exists and is writable
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $secureFilename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'error' => 'Failed to save file'];
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has admin role
 */
function isAdmin() {
    return isAuthenticated() && $_SESSION['user_role'] === 'admin';
}

/**
 * Require authentication
 */
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: /login.php');
        exit();
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireAuth();
    
    if (!isAdmin()) {
        http_response_code(403);
        die('Access denied. Admin privileges required.');
    }
}

/**
 * Log security event
 */
function logSecurityEvent($event, $details = '', $level = 'info') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $userId = $_SESSION['user_id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt->execute([$userId, $event, $details, $ipAddress, $userAgent]);
    } catch (Exception $e) {
        error_log("Failed to log security event: " . $e->getMessage());
    }
}

/**
 * Rate limiting for login attempts
 */
function checkLoginAttempts($username) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as attempts, MAX(created_at) as last_attempt 
            FROM audit_log 
            WHERE action = 'Login Failed' 
            AND description LIKE ? 
            AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        
        $stmt->execute(['%' . $username . '%']);
        $result = $stmt->fetch();
        
        $maxAttempts = config('security.max_login_attempts', 5);
        $lockoutDuration = config('security.lockout_duration', 900); // 15 minutes
        
        if ($result['attempts'] >= $maxAttempts) {
            $lastAttempt = strtotime($result['last_attempt']);
            $timeRemaining = $lockoutDuration - (time() - $lastAttempt);
            
            if ($timeRemaining > 0) {
                return ['blocked' => true, 'time_remaining' => $timeRemaining];
            }
        }
        
        return ['blocked' => false];
    } catch (Exception $e) {
        error_log("Failed to check login attempts: " . $e->getMessage());
        return ['blocked' => false];
    }
}

/**
 * Clean old audit logs
 */
function cleanOldAuditLogs($days = 90) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM audit_log 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        
        $stmt->execute([$days]);
        return $stmt->rowCount();
    } catch (Exception $e) {
        error_log("Failed to clean old audit logs: " . $e->getMessage());
        return 0;
    }
}

/**
 * Escape output for HTML
 */
function escapeOutput($data) {
    if (is_array($data)) {
        return array_map('escapeOutput', $data);
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate and sanitize SQL input
 */
function sanitizeSQL($value) {
    if (is_array($value)) {
        return array_map('sanitizeSQL', $value);
    }
    
    // Remove SQL injection patterns
    $patterns = [
        '/\b(union|select|insert|update|delete|drop|create|alter|exec|execute|script)\b/i',
        '/[;\'"]/',
        '/--/',
        '/\/\*.*?\*\//',
        '/xp_cmdshell/',
        '/sp_/',
        '/@@/'
    ];
    
    foreach ($patterns as $pattern) {
        $value = preg_replace($pattern, '', $value);
    }
    
    return trim($value);
}

/**
 * Initialize security headers
 */
function setSecurityHeaders() {
    // Only set headers if they haven't been sent
    if (headers_sent()) {
        return;
    }
    
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Enable XSS protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com; " .
           "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
           "img-src 'self' data: https:; " .
           "font-src 'self' https://cdn.jsdelivr.net; " .
           "connect-src 'self'; " .
           "frame-ancestors 'none';";
    
    header("Content-Security-Policy: " . $csp);
}



/**
 * Validate time format
 */
function validateTime($time, $format = 'H:i:s') {
    $d = DateTime::createFromFormat($format, $time);
    return $d && $d->format($format) === $time;
}

/**
 * Validate numeric range
 */
function validateNumericRange($value, $min = null, $max = null) {
    if (!is_numeric($value)) {
        return false;
    }
    
    if ($min !== null && $value < $min) {
        return false;
    }
    
    if ($max !== null && $value > $max) {
        return false;
    }
    
    return true;
}

// Initialize security when this file is included
initSecureSession();
setSecurityHeaders();
