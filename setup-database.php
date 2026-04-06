<?php
/**
 * Comprehensive Database Setup for Payroll Management System
 * Enhanced with better error handling and configuration support
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

// Load configuration
require_once __DIR__ . '/includes/config.php';

echo "Setting up Payroll Management System Database...\n\n";

try {
    // Connect to MySQL server
    $pdo = new PDO(
        "mysql:host=" . config('db.host') . ";charset=utf8mb4", 
        config('db.user'), 
        config('db.pass')
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $dbName = config('db.name');
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbName' created/verified.\n";
    
    // Connect to the database
    $pdo = new PDO(
        "mysql:host=" . config('db.host') . ";dbname=" . config('db.name') . ";charset=utf8mb4", 
        config('db.user'), 
        config('db.pass')
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create all tables
    $tables = [
        // Users table
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'employee') DEFAULT 'employee',
            employee_id VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Employees table
        "CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id VARCHAR(20) UNIQUE NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100) UNIQUE,
            phone VARCHAR(20),
            address TEXT,
            department VARCHAR(50),
            position VARCHAR(50),
            hire_date DATE,
            salary DECIMAL(10,2),
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Salaries table
        "CREATE TABLE IF NOT EXISTS salaries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT,
            basic_salary DECIMAL(10,2),
            allowances DECIMAL(10,2) DEFAULT 0,
            deductions DECIMAL(10,2) DEFAULT 0,
            net_salary DECIMAL(10,2),
            month INT,
            year INT,
            status ENUM('pending', 'paid') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )",
        
        // Salary slips table
        "CREATE TABLE IF NOT EXISTS salary_slips (
            slip_id VARCHAR(50) PRIMARY KEY,
            employee_id INT,
            salary_id INT,
            generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (salary_id) REFERENCES salaries(id) ON DELETE CASCADE
        )",
        
        // Attendance table
        "CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT,
            check_in_time DATETIME,
            check_out_time DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )",
        
        // Leave requests table
        "CREATE TABLE IF NOT EXISTS leave_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT,
            leave_type VARCHAR(50),
            start_date DATE,
            end_date DATE,
            days_requested INT,
            reason TEXT,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            approved_by INT NULL,
            approved_at DATETIME NULL,
            rejection_reason TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
        )",
        
        // Leave balances table
        "CREATE TABLE IF NOT EXISTS leave_balances (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT,
            leave_type VARCHAR(50),
            total_days INT DEFAULT 0,
            used_days INT DEFAULT 0,
            remaining_days INT DEFAULT 0,
            year INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )",
        
        // Departments table
        "CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) UNIQUE NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Positions table
        "CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) UNIQUE NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        // Notifications table
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            title VARCHAR(255),
            message TEXT,
            type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        
        // Company settings table
        "CREATE TABLE IF NOT EXISTS company_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        // System backups table
        "CREATE TABLE IF NOT EXISTS system_backups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            backup_name VARCHAR(255),
            backup_path VARCHAR(500),
            backup_size BIGINT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        )",
        
        // Audit log table
        "CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            action VARCHAR(100),
            description TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )"
    ];
    
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    echo "✓ All tables created successfully.\n";
    
    // Insert default data
    echo "\nInserting default data...\n";
    
    // Default admin user
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, role) VALUES (?, ?, 'admin')");
    $stmt->execute(['admin', $adminPassword]);
    echo "✓ Default admin user created (username: admin, password: admin123).\n";
    
    // Sample departments
    $departments = ['IT', 'HR', 'Finance', 'Marketing', 'Operations'];
    foreach ($departments as $dept) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO departments (name) VALUES (?)");
        $stmt->execute([$dept]);
    }
    echo "✓ Sample departments created.\n";
    
    // Sample positions
    $positions = ['Manager', 'Developer', 'Analyst', 'Coordinator', 'Assistant'];
    foreach ($positions as $pos) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO positions (title) VALUES (?)");
        $stmt->execute([$pos]);
    }
    echo "✓ Sample positions created.\n";
    
    // Sample employee
    $stmt = $pdo->prepare("INSERT IGNORE INTO employees (employee_id, first_name, last_name, email, phone, department, position, hire_date, salary) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['EMP001', 'John', 'Doe', 'john@example.com', '1234567890', 'IT', 'Developer', '2023-01-15', 5000.00]);
    
    // Create user for employee
    $empPassword = password_hash('emp123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, role, employee_id) VALUES (?, ?, 'employee', ?)");
    $stmt->execute(['EMP001', $empPassword, 'EMP001']);
    echo "✓ Sample employee created (username: EMP001, password: emp123).\n";
    
    // Company settings
    $settings = [
        ['company_name', 'Payroll Management System'],
        ['company_address', '123 Business Street, City, Country'],
        ['company_phone', '+1 234 567 8900'],
        ['company_email', 'info@payrollsystem.com'],
        ['currency', 'USD'],
        ['tax_rate', '15'],
        ['working_hours', '8'],
        ['pwa_enabled', '1'],
        ['pwa_name', 'Payroll Management System'],
        ['pwa_short_name', 'Payroll'],
        ['pwa_description', 'Complete Payroll & Salary Slip Management System'],
        ['pwa_theme_color', '#0d6efd'],
        ['pwa_background_color', '#0d6efd'],
        ['pwa_display_mode', 'standalone'],
        ['pwa_notifications_enabled', '1'],
        ['pwa_offline_enabled', '1']
    ];
    
    foreach ($settings as $setting) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO company_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute($setting);
    }
    echo "✓ Company settings configured.\n";
    
    echo "\n🎉 Database setup completed successfully!\n";
    echo "You can now use the system with the following credentials:\n";
    echo "Admin: admin / admin123\n";
    echo "Employee: EMP001 / emp123\n\n";
    echo "The system is now ready for production use!\n";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Please make sure MySQL is running and root user has no password.\n";
    echo "If you're using a different database setup, please update the connection details.\n";
}
?>
