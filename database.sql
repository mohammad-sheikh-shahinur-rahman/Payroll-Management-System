-- ============================================================================
-- Payroll & Salary Slip Management System Database Schema
-- Version: 2.0 (A4 PDF + Advanced Reports)
-- 
-- Developed by: Mohammad Sheikh Shahinur Rahman
-- Website: https://shahinurrahman.com/
-- Email: info@shahinurrahman.com
-- 
-- Features:
-- - Complete Payroll Management
-- - Employee Attendance Tracking
-- - Leave Management System
-- - Salary Slip Generation
-- - Comprehensive Audit Logging
-- - Two-Factor Authentication Support
-- - Backup & Restore Functionality
-- 
-- Compatible with cPanel and XAMPP
-- ============================================================================

-- ============================================================================

-- Create database
CREATE DATABASE IF NOT EXISTS amaderso_pay;
USE amaderso_pay;

-- TABLE STRUCTURE
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
    employee_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
);

-- Create employees table
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    name VARCHAR(100) GENERATED ALWAYS AS (CONCAT(first_name, ' ', last_name)) STORED,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    department VARCHAR(50),
    designation VARCHAR(50),
    position VARCHAR(50),
    hire_date DATE,
    joining_date DATE,
    salary DECIMAL(10,2) DEFAULT 0.00,
    photo VARCHAR(255),
    bank_account VARCHAR(50),
    tax_id VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create salaries table
CREATE TABLE IF NOT EXISTS salaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    month INT NOT NULL,
    year INT NOT NULL,
    basic_salary DECIMAL(10,2) DEFAULT 0.00,
    hra DECIMAL(10,2) DEFAULT 0.00,
    transport_allowance DECIMAL(10,2) DEFAULT 0.00,
    food_allowance DECIMAL(10,2) DEFAULT 0.00,
    other_allowances DECIMAL(10,2) DEFAULT 0.00,
    bonus DECIMAL(10,2) DEFAULT 0.00,
    overtime DECIMAL(10,2) DEFAULT 0.00,
    tax_deduction DECIMAL(10,2) DEFAULT 0.00,
    loan_deduction DECIMAL(10,2) DEFAULT 0.00,
    pf_deduction DECIMAL(10,2) DEFAULT 0.00,
    absence_deduction DECIMAL(10,2) DEFAULT 0.00,
    other_deductions DECIMAL(10,2) DEFAULT 0.00,
    net_salary DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('pending', 'paid') DEFAULT 'pending',
    payment_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_salary (employee_id, month, year)
);

-- Create salary_slips table
CREATE TABLE IF NOT EXISTS salary_slips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slip_id VARCHAR(50) UNIQUE NOT NULL,
    employee_id INT NOT NULL,
    salary_id INT NOT NULL,
    generated_by INT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (salary_id) REFERENCES salaries(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Create attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'leave') NOT NULL,
    check_in TIME,
    check_out TIME,
    overtime_hours DECIMAL(4,2) DEFAULT 0.00,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (employee_id, date)
);

-- Create leave_requests table
CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type ENUM('sick', 'casual', 'annual', 'maternity', 'paternity', 'unpaid') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    days_requested INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Create company_settings table
CREATE TABLE IF NOT EXISTS company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create audit_log table
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Create departments table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    manager_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES employees(id) ON DELETE SET NULL
);

-- Create positions table
CREATE TABLE IF NOT EXISTS positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    department_id INT,
    description TEXT,
    min_salary DECIMAL(10,2),
    max_salary DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- Create leave_balances table
CREATE TABLE IF NOT EXISTS leave_balances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type ENUM('sick', 'casual', 'annual', 'maternity', 'paternity') NOT NULL,
    total_days INT NOT NULL DEFAULT 0,
    used_days INT NOT NULL DEFAULT 0,
    year INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_leave_balance (employee_id, leave_type, year)
);

-- Create notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create system_backups table
CREATE TABLE IF NOT EXISTS system_backups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Create two_factor_auth table for 2FA support
CREATE TABLE IF NOT EXISTS two_factor_auth (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    secret_key VARCHAR(32) NOT NULL,
    backup_codes TEXT,
    is_enabled BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$qumJkb3vRSK2iqYTheLO3eup6TFky7IVOom1fhlUqIc1jwL0VWgvy', 'admin');

-- Insert default company settings
INSERT INTO company_settings (setting_key, setting_value) VALUES 
('company_name', 'Your Company Name'),
('company_email', 'info@company.com'),
('company_phone', '+1234567890'),
('company_website', 'https://company.com'),
('company_address', 'Company Address'),
('company_tax_id', ''),
('company_registration', ''),
('company_description', ''),
('currency', 'USD'),
('currency_symbol', '$'),
('currency_code_bdt', 'BDT'),
('currency_symbol_bdt', '৳'),
('currency_code_inr', 'INR'),
('currency_symbol_inr', '₹'),
('supported_currencies', 'USD,BDT,INR'),
('date_format', 'Y-m-d'),
('timezone', 'UTC'),
('working_hours', '8'),
('overtime_rate', '1.5'),
('tax_percentage', '10'),
('pf_percentage', '5');

-- Insert sample departments
INSERT INTO departments (name, description) VALUES 
('IT', 'Information Technology Department'),
('HR', 'Human Resources Department'),
('Finance', 'Finance and Accounting Department'),
('Marketing', 'Marketing and Sales Department'),
('Operations', 'Operations Department');

-- Insert sample positions
INSERT INTO positions (title, department_id, description, min_salary, max_salary) VALUES 
('Software Developer', 1, 'Develop and maintain software applications', 5000.00, 15000.00),
('HR Manager', 2, 'Manage human resources operations', 6000.00, 12000.00),
('Accountant', 3, 'Handle financial records and reporting', 4000.00, 10000.00),
('Marketing Specialist', 4, 'Develop and execute marketing strategies', 4500.00, 11000.00),
('Operations Manager', 5, 'Manage daily operations', 5500.00, 13000.00);

-- Insert sample employee
INSERT INTO employees (employee_id, first_name, last_name, email, phone, department, designation, position, hire_date, joining_date, salary) VALUES 
('EMP001', 'John', 'Doe', 'john.doe@company.com', '+1234567890', 'IT', 'Software Developer', 'Software Developer', '2023-01-15', '2023-01-15', 5000.00),
('EMP002', 'Jane', 'Smith', 'jane.smith@company.com', '+1234567891', 'HR', 'HR Manager', 'HR Manager', '2023-02-01', '2023-02-01', 6000.00),
('EMP003', 'Mike', 'Johnson', 'mike.johnson@company.com', '+1234567892', 'Finance', 'Accountant', 'Accountant', '2023-03-01', '2023-03-01', 4000.00),
('EMP004', 'Sarah', 'Williams', 'sarah.williams@company.com', '+1234567893', 'Marketing', 'Marketing Specialist', 'Marketing Specialist', '2023-04-01', '2023-04-01', 4500.00),
('EMP005', 'David', 'Brown', 'david.brown@company.com', '+1234567894', 'Operations', 'Operations Manager', 'Operations Manager', '2023-05-01', '2023-05-01', 5500.00);

-- Insert sample user for employee
INSERT INTO users (username, password, role, employee_id) VALUES 
('EMP001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 1),
('EMP002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 2),
('EMP003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 3),
('EMP004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 4),
('EMP005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 5);

-- Insert sample salary records
INSERT INTO salaries (employee_id, month, year, basic_salary, hra, transport_allowance, food_allowance, other_allowances, bonus, overtime, tax_deduction, pf_deduction, net_salary, status) VALUES 
(1, 12, 2023, 5000.00, 2000.00, 500.00, 300.00, 200.00, 1000.00, 0.00, 500.00, 500.00, 8000.00, 'paid'),
(2, 12, 2023, 6000.00, 2400.00, 500.00, 300.00, 200.00, 1200.00, 0.00, 600.00, 600.00, 9600.00, 'paid'),
(3, 12, 2023, 4000.00, 1600.00, 500.00, 300.00, 200.00, 800.00, 0.00, 400.00, 400.00, 6400.00, 'paid'),
(4, 12, 2023, 4500.00, 1800.00, 500.00, 300.00, 200.00, 900.00, 0.00, 450.00, 450.00, 7200.00, 'paid'),
(5, 12, 2023, 5500.00, 2200.00, 500.00, 300.00, 200.00, 1100.00, 0.00, 550.00, 550.00, 8800.00, 'paid');

-- Insert sample attendance records
INSERT INTO attendance (employee_id, date, status, check_in, check_out, overtime_hours) VALUES 
(1, '2023-12-01', 'present', '09:00:00', '17:00:00', 0.00),
(1, '2023-12-02', 'present', '08:55:00', '17:30:00', 0.50),
(1, '2023-12-03', 'late', '09:15:00', '17:00:00', 0.00),
(2, '2023-12-01', 'present', '09:00:00', '17:00:00', 0.00),
(2, '2023-12-02', 'present', '09:00:00', '17:00:00', 0.00),
(2, '2023-12-03', 'absent', NULL, NULL, 0.00),
(3, '2023-12-01', 'present', '09:00:00', '17:00:00', 0.00),
(3, '2023-12-02', 'present', '09:00:00', '17:00:00', 0.00),
(3, '2023-12-03', 'present', '09:00:00', '17:00:00', 0.00);

-- Insert sample leave requests
INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, days_requested, reason, status) VALUES 
(1, 'sick', '2023-12-05', '2023-12-06', 2, 'Not feeling well', 'approved'),
(2, 'casual', '2023-12-10', '2023-12-10', 1, 'Personal work', 'pending'),
(3, 'annual', '2023-12-15', '2023-12-20', 5, 'Family vacation', 'pending'),
(4, 'casual', '2023-12-08', '2023-12-08', 1, 'Doctor appointment', 'approved'),
(5, 'sick', '2023-12-12', '2023-12-13', 2, 'Fever and cold', 'rejected');

-- Insert sample leave balances
INSERT INTO leave_balances (employee_id, leave_type, total_days, used_days, year) VALUES 
(1, 'sick', 10, 2, 2023),
(1, 'casual', 12, 0, 2023),
(1, 'annual', 21, 0, 2023),
(2, 'sick', 10, 0, 2023),
(2, 'casual', 12, 1, 2023),
(2, 'annual', 21, 0, 2023),
(3, 'sick', 10, 0, 2023),
(3, 'casual', 12, 0, 2023),
(3, 'annual', 21, 5, 2023);

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type) VALUES 
(1, 'Salary Slip Generated', 'Your salary slip for December 2023 has been generated.', 'success'),
(2, 'Leave Request Approved', 'Your leave request for December 5-6 has been approved.', 'success'),
(3, 'Leave Request Pending', 'Your leave request for December 15-20 is pending approval.', 'info'),
(4, 'Attendance Alert', 'You were late on December 3, 2023.', 'warning'),
(5, 'Leave Request Rejected', 'Your leave request for December 12-13 has been rejected.', 'error');

-- Insert sample audit logs
INSERT INTO audit_log (user_id, action, description) VALUES 
(1, 'Login', 'User logged in successfully'),
(1, 'Salary Slip Generated', 'Generated salary slip for December 2023'),
(2, 'Leave Applied', 'Applied for sick leave on December 5-6'),
(3, 'Attendance Marked', 'Marked attendance for December 1, 2023'),
(4, 'Profile Updated', 'Updated personal information');

-- ============================================================================
-- END OF DATABASE SCHEMA
-- This database schema is part of the Payroll Management System v2.0
-- Developed by Mohammad Sheikh Shahinur Rahman
-- Website: https://shahinurrahman.com/
-- For support and updates, visit the project website
-- ============================================================================
