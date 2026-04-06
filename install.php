<?php
/**
 * Payroll Management System Installation Script
 * Handles initial setup, dependency checks, and database configuration
 * 
 * ============================================================================
 * PAYROLL MANAGEMENT SYSTEM
 * Version: 2.0 (A4 PDF + Advanced Reports)
 * 
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 * 
 * Features:
 * - Complete Payroll Management
 * - Advanced Reporting & Analytics
 * - PDF Export (A4 Format with Logo Support)
 * - Attendance Tracking
 * - Leave Management
 * - Audit Logging
 * - PWA Support
 * 
 * ============================================================================
 */

// Prevent direct access in production
if (file_exists('.env') && !isset($_GET['force'])) {
    die('Installation already completed. Use ?force=1 to reinstall.');
}

// Set error reporting for installation
error_reporting(E_ALL);
ini_set('display_errors', 1);

$step = $_GET['step'] ?? 1;
$errors = [];
$warnings = [];
$success = [];

// Function to check requirements
function checkRequirements() {
    global $errors, $warnings;
    
    // PHP version check
    if (version_compare(PHP_VERSION, '8.0.0', '<')) {
        $errors[] = 'PHP 8.0 or higher is required. Current version: ' . PHP_VERSION;
    }
    
    // Required PHP extensions
    $requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'fileinfo'];
    foreach ($requiredExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $errors[] = "PHP extension '{$ext}' is required but not installed.";
        }
    }
    
    // Optional extensions
    $optionalExtensions = ['gd', 'zip', 'curl'];
    foreach ($optionalExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $warnings[] = "PHP extension '{$ext}' is recommended for better functionality.";
        }
    }
    
    // Directory permissions
    $directories = ['uploads', 'backups', 'logs', 'temp', 'cache'];
    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                $errors[] = "Cannot create directory '{$dir}'. Check permissions.";
            }
        } elseif (!is_writable($dir)) {
            $errors[] = "Directory '{$dir}' is not writable.";
        }
    }
    
    // Composer check
    if (!file_exists('composer.json')) {
        $errors[] = 'composer.json file not found.';
    }
    
    return empty($errors);
}

// Function to install dependencies
function installDependencies() {
    global $errors, $success;
    
    if (!file_exists('composer.json')) {
        $errors[] = 'composer.json not found.';
        return false;
    }
    
    // Check if composer is available
    $output = [];
    $returnCode = 0;
    exec('composer --version 2>&1', $output, $returnCode);
    
    if ($returnCode !== 0) {
        $errors[] = 'Composer is not installed or not available in PATH.';
        return false;
    }
    
    // Install dependencies
    $output = [];
    $returnCode = 0;
    exec('composer install --no-dev --optimize-autoloader 2>&1', $output, $returnCode);
    
    if ($returnCode !== 0) {
        $errors[] = 'Failed to install dependencies: ' . implode("\n", $output);
        return false;
    }
    
    $success[] = 'Dependencies installed successfully.';
    return true;
}

// Function to test database connection
function testDatabaseConnection($host, $name, $user, $pass) {
    try {
        $dsn = "mysql:host={$host};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        // Check if database exists
        $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '{$name}'");
        if (!$stmt->fetch()) {
            // Create database
            $pdo->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
        
        return ['success' => true, 'message' => 'Database connection successful.'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()];
    }
}

// Function to create .env file
function createEnvFile($data) {
    $envContent = "# Payroll Management System Environment Configuration\n";
    $envContent .= "# Generated on " . date('Y-m-d H:i:s') . "\n\n";
    
    foreach ($data as $key => $value) {
        $envContent .= "{$key}={$value}\n";
    }
    
    if (file_put_contents('.env', $envContent)) {
        return true;
    }
    return false;
}

// Function to import database schema
function importDatabaseSchema($host, $name, $user, $pass) {
    try {
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        // Read and execute SQL file
        $sqlFile = 'database.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception('Database schema file not found.');
        }
        
        $sql = file_get_contents($sqlFile);
        $pdo->exec($sql);
        
        return ['success' => true, 'message' => 'Database schema imported successfully.'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to import schema: ' . $e->getMessage()];
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($step) {
        case 2:
            if (installDependencies()) {
                $step = 3;
            }
            break;
            
        case 3:
            $dbHost = $_POST['db_host'] ?? 'localhost';
            $dbName = $_POST['db_name'] ?? 'payroll_system';
            $dbUser = $_POST['db_user'] ?? 'root';
            $dbPass = $_POST['db_pass'] ?? '';
            
            $testResult = testDatabaseConnection($dbHost, $dbName, $dbUser, $dbPass);
            if ($testResult['success']) {
                $success[] = $testResult['message'];
                $step = 4;
            } else {
                $errors[] = $testResult['message'];
            }
            break;
            
        case 4:
            $dbHost = $_POST['db_host'] ?? 'localhost';
            $dbName = $_POST['db_name'] ?? 'payroll_system';
            $dbUser = $_POST['db_user'] ?? 'root';
            $dbPass = $_POST['db_pass'] ?? '';
            
            $importResult = importDatabaseSchema($dbHost, $dbName, $dbUser, $dbPass);
            if ($importResult['success']) {
                $success[] = $importResult['message'];
                
                // Create .env file
                $envData = [
                    'DB_HOST' => $dbHost,
                    'DB_NAME' => $dbName,
                    'DB_USER' => $dbUser,
                    'DB_PASS' => $dbPass,
                    'APP_NAME' => '"Payroll Management System"',
                    'APP_ENV' => 'production',
                    'APP_DEBUG' => 'false',
                    'APP_URL' => 'http://' . $_SERVER['HTTP_HOST'],
                    'APP_TIMEZONE' => 'UTC'
                ];
                
                if (createEnvFile($envData)) {
                    $success[] = 'Configuration file created successfully.';
                    $step = 5;
                } else {
                    $errors[] = 'Failed to create configuration file.';
                }
            } else {
                $errors[] = $importResult['message'];
            }
            break;
    }
}

// Check requirements on step 1
if ($step == 1) {
    checkRequirements();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Payroll Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .step-indicator { margin-bottom: 2rem; }
        .step-indicator .step { 
            display: inline-block; 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            background: #e9ecef; 
            color: #6c757d; 
            text-align: center; 
            line-height: 40px; 
            margin: 0 10px; 
        }
        .step-indicator .step.active { 
            background: #0d6efd; 
            color: white; 
        }
        .step-indicator .step.completed { 
            background: #198754; 
            color: white; 
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header text-center">
                        <h3 class="mb-0">
                            <i class="bi bi-gear text-primary me-2"></i>
                            Payroll System Installation
                        </h3>
                    </div>
                    <div class="card-body">
                        <!-- Step Indicator -->
                        <div class="step-indicator text-center">
                            <span class="step <?php echo $step >= 1 ? 'completed' : 'active'; ?>">1</span>
                            <span class="step <?php echo $step >= 2 ? 'completed' : ($step == 2 ? 'active' : ''); ?>">2</span>
                            <span class="step <?php echo $step >= 3 ? 'completed' : ($step == 3 ? 'active' : ''); ?>">3</span>
                            <span class="step <?php echo $step >= 4 ? 'completed' : ($step == 4 ? 'active' : ''); ?>">4</span>
                            <span class="step <?php echo $step >= 5 ? 'completed' : ($step == 5 ? 'active' : ''); ?>">5</span>
                        </div>
                        
                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>Errors Found:</h6>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Warning Messages -->
                        <?php if (!empty($warnings)): ?>
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>Warnings:</h6>
                                <ul class="mb-0">
                                    <?php foreach ($warnings as $warning): ?>
                                        <li><?php echo htmlspecialchars($warning); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Success Messages -->
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success">
                                <h6><i class="bi bi-check-circle me-2"></i>Success:</h6>
                                <ul class="mb-0">
                                    <?php foreach ($success as $msg): ?>
                                        <li><?php echo htmlspecialchars($msg); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Step Content -->
                        <?php if ($step == 1): ?>
                            <h5>Step 1: System Requirements Check</h5>
                            <p>Checking if your system meets the requirements for the Payroll Management System.</p>
                            
                            <?php if (empty($errors)): ?>
                                <div class="text-center">
                                    <a href="?step=2" class="btn btn-primary">Continue to Step 2</a>
                                </div>
                            <?php else: ?>
                                <div class="text-center">
                                    <p class="text-danger">Please fix the errors above before continuing.</p>
                                    <a href="?step=1" class="btn btn-secondary">Recheck Requirements</a>
                                </div>
                            <?php endif; ?>
                            
                        <?php elseif ($step == 2): ?>
                            <h5>Step 2: Install Dependencies</h5>
                            <p>Installing required PHP packages and libraries.</p>
                            
                            <form method="post">
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Install Dependencies</button>
                                </div>
                            </form>
                            
                        <?php elseif ($step == 3): ?>
                            <h5>Step 3: Database Configuration</h5>
                            <p>Configure your database connection settings.</p>
                            
                            <form method="post">
                                <div class="mb-3">
                                    <label for="db_host" class="form-label">Database Host</label>
                                    <input type="text" class="form-control" id="db_host" name="db_host" value="localhost" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_name" class="form-label">Database Name</label>
                                    <input type="text" class="form-control" id="db_name" name="db_name" value="payroll_system" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_user" class="form-label">Database Username</label>
                                    <input type="text" class="form-control" id="db_user" name="db_user" value="root" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_pass" class="form-label">Database Password</label>
                                    <input type="password" class="form-control" id="db_pass" name="db_pass">
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Test Connection</button>
                                </div>
                            </form>
                            
                        <?php elseif ($step == 4): ?>
                            <h5>Step 4: Import Database Schema</h5>
                            <p>Creating database tables and initial data.</p>
                            
                            <form method="post">
                                <input type="hidden" name="db_host" value="<?php echo htmlspecialchars($_POST['db_host'] ?? ''); ?>">
                                <input type="hidden" name="db_name" value="<?php echo htmlspecialchars($_POST['db_name'] ?? ''); ?>">
                                <input type="hidden" name="db_user" value="<?php echo htmlspecialchars($_POST['db_user'] ?? ''); ?>">
                                <input type="hidden" name="db_pass" value="<?php echo htmlspecialchars($_POST['db_pass'] ?? ''); ?>">
                                
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Import Schema</button>
                                </div>
                            </form>
                            
                        <?php elseif ($step == 5): ?>
                            <h5>Step 5: Installation Complete</h5>
                            <div class="text-center">
                                <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
                                <h4 class="mt-3">Installation Successful!</h4>
                                <p class="text-muted">Your Payroll Management System has been installed successfully.</p>
                                
                                <div class="alert alert-info">
                                    <h6>Next Steps:</h6>
                                    <ol class="text-start">
                                        <li>Delete this installation file for security</li>
                                        <li>Set up your admin account</li>
                                        <li>Configure your company settings</li>
                                        <li>Start using the system</li>
                                    </ol>
                                </div>
                                
                                <a href="login.php" class="btn btn-primary">Go to Login</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Developer Attribution -->
                <div class="text-center mt-4 text-muted" style="font-size: 12px;">
                    <hr>
                    <p class="mb-1">
                        <strong>Payroll Management System</strong> v2.0
                    </p>
                    <p class="mb-1">
                        Developed by <strong>Mohammad Sheikh Shahinur Rahman</strong>
                    </p>
                    <p class="mb-0">
                        <a href="https://shahinurrahman.com/" target="_blank" class="text-muted" style="text-decoration: none;">
                            <i class="bi bi-globe me-1"></i>shahinurrahman.com
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
