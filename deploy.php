<?php
/**
 * Deployment Script for Payroll Management System
 * Handles installation, configuration, and system setup
 */

// Prevent direct access in production
if (php_sapi_name() !== 'cli' && !isset($_GET['install'])) {
    die('Access denied');
}

class PayrollDeployer {
    private $config = [];
    private $errors = [];
    private $warnings = [];
    
    public function __construct() {
        $this->loadConfig();
    }
    
    /**
     * Load configuration from command line or form
     */
    private function loadConfig() {
        if (php_sapi_name() === 'cli') {
            $this->loadConfigFromCLI();
        } else {
            $this->loadConfigFromForm();
        }
    }
    
    /**
     * Load configuration from command line arguments
     */
    private function loadConfigFromCLI() {
        $options = getopt('', [
            'db-host:',
            'db-name:',
            'db-user:',
            'db-pass:',
            'app-url:',
            'admin-user:',
            'admin-pass:',
            'environment:',
            'skip-deps::'
        ]);
        
        $this->config = [
            'db_host' => $options['db-host'] ?? 'localhost',
            'db_name' => $options['db-name'] ?? 'payroll_system',
            'db_user' => $options['db-user'] ?? 'root',
            'db_pass' => $options['db-pass'] ?? '',
            'app_url' => $options['app-url'] ?? 'http://localhost',
            'admin_user' => $options['admin-user'] ?? 'admin',
            'admin_pass' => $options['admin-pass'] ?? 'admin123',
            'environment' => $options['environment'] ?? 'production',
            'skip_deps' => isset($options['skip-deps'])
        ];
    }
    
    /**
     * Load configuration from form submission
     */
    private function loadConfigFromForm() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->config = [
                'db_host' => $_POST['db_host'] ?? 'localhost',
                'db_name' => $_POST['db_name'] ?? 'payroll_system',
                'db_user' => $_POST['db_user'] ?? 'root',
                'db_pass' => $_POST['db_pass'] ?? '',
                'app_url' => $_POST['app_url'] ?? 'http://localhost',
                'admin_user' => $_POST['admin_user'] ?? 'admin',
                'admin_pass' => $_POST['admin_pass'] ?? 'admin123',
                'environment' => $_POST['environment'] ?? 'production',
                'skip_deps' => isset($_POST['skip_deps'])
            ];
        }
    }
    
    /**
     * Run deployment
     */
    public function deploy() {
        echo "🚀 Starting Payroll Management System Deployment...\n\n";
        
        // Check system requirements
        $this->checkSystemRequirements();
        
        // Install dependencies
        if (!$this->config['skip_deps']) {
            $this->installDependencies();
        }
        
        // Create environment file
        $this->createEnvironmentFile();
        
        // Setup database
        $this->setupDatabase();
        
        // Create directories
        $this->createDirectories();
        
        // Set permissions
        $this->setPermissions();
        
        // Create admin user
        $this->createAdminUser();
        
        // Run migrations
        $this->runMigrations();
        
        // Generate security keys
        $this->generateSecurityKeys();
        
        // Finalize installation
        $this->finalizeInstallation();
        
        $this->displayResults();
    }
    
    /**
     * Check system requirements
     */
    private function checkSystemRequirements() {
        echo "📋 Checking system requirements...\n";
        
        $requirements = [
            'PHP Version >= 8.0' => version_compare(PHP_VERSION, '8.0.0', '>='),
            'PDO MySQL Extension' => extension_loaded('pdo_mysql'),
            'JSON Extension' => extension_loaded('json'),
            'MBString Extension' => extension_loaded('mbstring'),
            'OpenSSL Extension' => extension_loaded('openssl'),
            'ZIP Extension' => extension_loaded('zip'),
            'GD Extension' => extension_loaded('gd'),
            'cURL Extension' => extension_loaded('curl')
        ];
        
        $allMet = true;
        
        foreach ($requirements as $requirement => $met) {
            $status = $met ? '✅' : '❌';
            echo "  {$status} {$requirement}\n";
            
            if (!$met) {
                $allMet = false;
                $this->errors[] = "System requirement not met: {$requirement}";
            }
        }
        
        if (!$allMet) {
            throw new Exception("System requirements not met. Please install missing extensions.");
        }
        
        echo "✅ All system requirements met!\n\n";
    }
    
    /**
     * Install dependencies
     */
    private function installDependencies() {
        echo "📦 Installing dependencies...\n";
        
        if (!file_exists('composer.json')) {
            throw new Exception("composer.json not found");
        }
        
        $command = 'composer install --no-dev --optimize-autoloader';
        $output = [];
        $returnCode = 0;
        
        exec($command . ' 2>&1', $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new Exception("Failed to install dependencies: " . implode("\n", $output));
        }
        
        echo "✅ Dependencies installed successfully!\n\n";
    }
    
    /**
     * Create environment file
     */
    private function createEnvironmentFile() {
        echo "⚙️  Creating environment configuration...\n";
        
        $envContent = "# Database Configuration\n";
        $envContent .= "DB_HOST={$this->config['db_host']}\n";
        $envContent .= "DB_NAME={$this->config['db_name']}\n";
        $envContent .= "DB_USER={$this->config['db_user']}\n";
        $envContent .= "DB_PASS={$this->config['db_pass']}\n\n";
        
        $envContent .= "# Application Configuration\n";
        $envContent .= "APP_NAME=\"Payroll Management System\"\n";
        $envContent .= "APP_ENV={$this->config['environment']}\n";
        $envContent .= "APP_DEBUG=false\n";
        $envContent .= "APP_URL={$this->config['app_url']}\n";
        $envContent .= "APP_TIMEZONE=UTC\n\n";
        
        $envContent .= "# Security Configuration\n";
        $envContent .= "SESSION_SECURE=false\n";
        $envContent .= "SESSION_HTTPONLY=true\n";
        $envContent .= "SESSION_SAMESITE=Lax\n";
        $envContent .= "CSRF_TOKEN_NAME=_token\n";
        $envContent .= "PASSWORD_MIN_LENGTH=8\n\n";
        
        $envContent .= "# File Upload Configuration\n";
        $envContent .= "UPLOAD_MAX_SIZE=5242880\n";
        $envContent .= "ALLOWED_FILE_TYPES=jpg,jpeg,png,gif,pdf,doc,docx\n";
        $envContent .= "UPLOAD_PATH=uploads/\n\n";
        
        $envContent .= "# Backup Configuration\n";
        $envContent .= "BACKUP_RETENTION_DAYS=30\n";
        $envContent .= "BACKUP_PATH=backups/\n";
        $envContent .= "AUTO_BACKUP_ENABLED=true\n";
        $envContent .= "AUTO_BACKUP_TIME=02:00\n\n";
        
        $envContent .= "# Logging Configuration\n";
        $envContent .= "LOG_LEVEL=error\n";
        $envContent .= "LOG_PATH=logs/\n";
        $envContent .= "AUDIT_LOG_ENABLED=true\n\n";
        
        $envContent .= "# Performance Configuration\n";
        $envContent .= "CACHE_ENABLED=false\n";
        $envContent .= "CACHE_DRIVER=file\n";
        $envContent .= "CACHE_TTL=3600\n";
        
        if (file_put_contents('.env', $envContent) === false) {
            throw new Exception("Failed to create .env file");
        }
        
        echo "✅ Environment configuration created!\n\n";
    }
    
    /**
     * Setup database
     */
    private function setupDatabase() {
        echo "🗄️  Setting up database...\n";
        
        try {
            // Test database connection
            $dsn = "mysql:host={$this->config['db_host']};charset=utf8mb4";
            $pdo = new PDO($dsn, $this->config['db_user'], $this->config['db_pass']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->config['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Connect to the database
            $pdo = new PDO(
                "mysql:host={$this->config['db_host']};dbname={$this->config['db_name']};charset=utf8mb4",
                $this->config['db_user'],
                $this->config['db_pass']
            );
            
            // Import database schema
            $sqlFile = 'database.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                
                // Replace database name in SQL
                $sql = str_replace('payroll_system', $this->config['db_name'], $sql);
                
                $pdo->exec($sql);
                echo "✅ Database schema imported successfully!\n";
            } else {
                throw new Exception("Database schema file not found: {$sqlFile}");
            }
            
        } catch (PDOException $e) {
            throw new Exception("Database setup failed: " . $e->getMessage());
        }
        
        echo "✅ Database setup completed!\n\n";
    }
    
    /**
     * Create necessary directories
     */
    private function createDirectories() {
        echo "📁 Creating directories...\n";
        
        $directories = [
            'uploads',
            'uploads/photos',
            'backups',
            'cache',
            'temp',
            'logs',
            'pdfs'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                if (mkdir($dir, 0755, true)) {
                    echo "  ✅ Created directory: {$dir}\n";
                } else {
                    $this->warnings[] = "Failed to create directory: {$dir}";
                }
            } else {
                echo "  ℹ️  Directory already exists: {$dir}\n";
            }
        }
        
        echo "✅ Directory creation completed!\n\n";
    }
    
    /**
     * Set proper permissions
     */
    private function setPermissions() {
        echo "🔐 Setting permissions...\n";
        
        $permissions = [
            'uploads' => 0755,
            'backups' => 0755,
            'cache' => 0755,
            'temp' => 0755,
            'logs' => 0755,
            '.env' => 0644
        ];
        
        foreach ($permissions as $path => $permission) {
            if (file_exists($path)) {
                if (chmod($path, $permission)) {
                    echo "  ✅ Set permissions {$permission} on {$path}\n";
                } else {
                    $this->warnings[] = "Failed to set permissions on {$path}";
                }
            }
        }
        
        echo "✅ Permissions set successfully!\n\n";
    }
    
    /**
     * Create admin user
     */
    private function createAdminUser() {
        echo "👤 Creating admin user...\n";
        
        try {
            $dsn = "mysql:host={$this->config['db_host']};dbname={$this->config['db_name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $this->config['db_user'], $this->config['db_pass']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Hash password
            $hashedPassword = password_hash($this->config['admin_pass'], PASSWORD_BCRYPT, ['cost' => 12]);
            
            // Check if admin user exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$this->config['admin_user']]);
            
            if ($stmt->fetch()) {
                // Update existing admin user
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
                $stmt->execute([$hashedPassword, $this->config['admin_user']]);
                echo "  ✅ Updated existing admin user\n";
            } else {
                // Create new admin user
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
                $stmt->execute([$this->config['admin_user'], $hashedPassword]);
                echo "  ✅ Created new admin user\n";
            }
            
        } catch (PDOException $e) {
            throw new Exception("Failed to create admin user: " . $e->getMessage());
        }
        
        echo "✅ Admin user setup completed!\n\n";
    }
    
    /**
     * Run database migrations
     */
    private function runMigrations() {
        echo "🔄 Running database migrations...\n";
        
        if (file_exists('migrate.php')) {
            $command = 'php migrate.php migrate';
            $output = [];
            $returnCode = 0;
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            if ($returnCode === 0) {
                echo "✅ Database migrations completed!\n";
            } else {
                $this->warnings[] = "Database migrations failed: " . implode("\n", $output);
            }
        } else {
            echo "ℹ️  No migration script found, skipping...\n";
        }
        
        echo "\n";
    }
    
    /**
     * Generate security keys
     */
    private function generateSecurityKeys() {
        echo "🔑 Generating security keys...\n";
        
        // Generate CSRF token secret
        $csrfSecret = bin2hex(random_bytes(32));
        
        // Update .env file with security keys
        $envContent = file_get_contents('.env');
        $envContent .= "\n# Security Keys\n";
        $envContent .= "CSRF_SECRET={$csrfSecret}\n";
        $envContent .= "APP_KEY=" . bin2hex(random_bytes(32)) . "\n";
        
        file_put_contents('.env', $envContent);
        
        echo "✅ Security keys generated!\n\n";
    }
    
    /**
     * Finalize installation
     */
    private function finalizeInstallation() {
        echo "🎉 Finalizing installation...\n";
        
        // Create installation lock file
        $lockData = [
            'installed_at' => date('Y-m-d H:i:s'),
            'version' => '2.0.0',
            'environment' => $this->config['environment'],
            'admin_user' => $this->config['admin_user']
        ];
        
        file_put_contents('install.lock', json_encode($lockData, JSON_PRETTY_PRINT));
        
        // Create .htaccess for security
        $htaccess = "RewriteEngine On\n";
        $htaccess .= "RewriteCond %{REQUEST_FILENAME} !-f\n";
        $htaccess .= "RewriteCond %{REQUEST_FILENAME} !-d\n";
        $htaccess .= "RewriteRule ^(.*)$ index.php [QSA,L]\n\n";
        $htaccess .= "# Security Headers\n";
        $htaccess .= "<IfModule mod_headers.c>\n";
        $htaccess .= "    Header always set X-Frame-Options DENY\n";
        $htaccess .= "    Header always set X-Content-Type-Options nosniff\n";
        $htaccess .= "    Header always set X-XSS-Protection \"1; mode=block\"\n";
        $htaccess .= "</IfModule>\n\n";
        $htaccess .= "# Protect sensitive files\n";
        $htaccess .= "<Files \".env\">\n";
        $htaccess .= "    Order allow,deny\n";
        $htaccess .= "    Deny from all\n";
        $htaccess .= "</Files>\n\n";
        $htaccess .= "<Files \"install.lock\">\n";
        $htaccess .= "    Order allow,deny\n";
        $htaccess .= "    Deny from all\n";
        $htaccess .= "</Files>\n";
        
        file_put_contents('.htaccess', $htaccess);
        
        echo "✅ Installation finalized!\n\n";
    }
    
    /**
     * Display deployment results
     */
    private function displayResults() {
        echo "🎯 Deployment Summary:\n";
        echo "=====================\n\n";
        
        echo "✅ Installation completed successfully!\n\n";
        
        echo "📋 System Information:\n";
        echo "  • Database: {$this->config['db_name']} on {$this->config['db_host']}\n";
        echo "  • Admin User: {$this->config['admin_user']}\n";
        echo "  • Environment: {$this->config['environment']}\n";
        echo "  • Application URL: {$this->config['app_url']}\n\n";
        
        if (!empty($this->warnings)) {
            echo "⚠️  Warnings:\n";
            foreach ($this->warnings as $warning) {
                echo "  • {$warning}\n";
            }
            echo "\n";
        }
        
        echo "🔐 Security Notes:\n";
        echo "  • Change default admin password immediately\n";
        echo "  • Configure HTTPS in production\n";
        echo "  • Set up regular backups\n";
        echo "  • Monitor audit logs\n\n";
        
        echo "🚀 Next Steps:\n";
        echo "  1. Access the system at: {$this->config['app_url']}\n";
        echo "  2. Login with admin credentials\n";
        echo "  3. Configure company settings\n";
        echo "  4. Add employees and departments\n";
        echo "  5. Set up salary structures\n\n";
        
        echo "📚 Documentation:\n";
        echo "  • README.md - System overview and setup\n";
        echo "  • CHANGELOG.md - Version history\n";
        echo "  • DEPLOYMENT_RUNBOOK.md - Deployment guide\n\n";
        
        echo "🎉 Payroll Management System is ready to use!\n";
    }
    
    /**
     * Display installation form
     */
    public function displayForm() {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Payroll System Installation</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="bg-light">
            <div class="container">
                <div class="row justify-content-center mt-5">
                    <div class="col-md-8">
                        <div class="card shadow">
                            <div class="card-header text-center">
                                <h3>🚀 Payroll Management System Installation</h3>
                                <p class="text-muted">Complete the form below to install the system</p>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?install=1">
                                    <h5>Database Configuration</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label>Database Host</label>
                                            <input type="text" name="db_host" class="form-control" value="localhost" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label>Database Name</label>
                                            <input type="text" name="db_name" class="form-control" value="payroll_system" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label>Database User</label>
                                            <input type="text" name="db_user" class="form-control" value="root" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label>Database Password</label>
                                            <input type="password" name="db_pass" class="form-control">
                                        </div>
                                    </div>
                                    
                                    <h5 class="mt-4">Application Configuration</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label>Application URL</label>
                                            <input type="url" name="app_url" class="form-control" value="http://localhost" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label>Environment</label>
                                            <select name="environment" class="form-control">
                                                <option value="production">Production</option>
                                                <option value="development">Development</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <h5 class="mt-4">Admin Account</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label>Admin Username</label>
                                            <input type="text" name="admin_user" class="form-control" value="admin" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label>Admin Password</label>
                                            <input type="password" name="admin_pass" class="form-control" value="admin123" required>
                                        </div>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input type="checkbox" name="skip_deps" class="form-check-input" id="skipDeps">
                                        <label class="form-check-label" for="skipDeps">
                                            Skip dependency installation (if already installed)
                                        </label>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            🚀 Install Payroll System
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}

// Run deployment
try {
    $deployer = new PayrollDeployer();
    
    if (php_sapi_name() === 'cli') {
        $deployer->deploy();
    } else {
        if (isset($_GET['install']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
            $deployer->deploy();
        } else {
            $deployer->displayForm();
        }
    }
} catch (Exception $e) {
    if (php_sapi_name() === 'cli') {
        echo "❌ Deployment failed: " . $e->getMessage() . "\n";
        exit(1);
    } else {
        echo "<div class='alert alert-danger'>❌ Deployment failed: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>
