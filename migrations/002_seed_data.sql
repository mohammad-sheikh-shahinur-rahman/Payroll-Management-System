-- Migration: 002_seed_data.sql
-- Description: Seed initial data for Payroll Management System
-- Created: 2025-01-01

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, role, email, is_active) VALUES 
('admin', '$2y$10$qumJkb3vRSK2iqYTheLO3eup6TFky7IVOom1fhlUqIc1jwL0VWgvy', 'admin', 'admin@payrollsystem.com', TRUE);

-- Insert sample departments
INSERT INTO departments (name, description) VALUES 
('IT', 'Information Technology Department'),
('HR', 'Human Resources Department'),
('Finance', 'Finance and Accounting Department'),
('Marketing', 'Marketing and Sales Department'),
('Operations', 'Operations Department'),
('Customer Support', 'Customer Support and Service Department');

-- Insert sample positions
INSERT INTO positions (title, department_id, description, min_salary, max_salary) VALUES 
('Software Developer', 1, 'Develop and maintain software applications', 5000.00, 15000.00),
('Senior Developer', 1, 'Lead software development projects', 8000.00, 20000.00),
('HR Manager', 2, 'Manage human resources operations', 6000.00, 12000.00),
('HR Assistant', 2, 'Support HR operations and recruitment', 3000.00, 6000.00),
('Accountant', 3, 'Handle financial records and reporting', 4000.00, 10000.00),
('Financial Analyst', 3, 'Analyze financial data and trends', 5000.00, 12000.00),
('Marketing Specialist', 4, 'Develop and execute marketing strategies', 4500.00, 11000.00),
('Sales Representative', 4, 'Generate sales and maintain client relationships', 3500.00, 8000.00),
('Operations Manager', 5, 'Manage daily operations', 5500.00, 13000.00),
('Customer Support Specialist', 6, 'Provide customer support and resolve issues', 3000.00, 7000.00);

-- Insert sample employees
INSERT INTO employees (employee_id, first_name, last_name, email, phone, department, position, hire_date, salary, status) VALUES 
('EMP001', 'John', 'Doe', 'john.doe@company.com', '+1234567890', 'IT', 'Software Developer', '2023-01-15', 5000.00, 'active'),
('EMP002', 'Jane', 'Smith', 'jane.smith@company.com', '+1234567891', 'HR', 'HR Manager', '2023-02-01', 6000.00, 'active'),
('EMP003', 'Mike', 'Johnson', 'mike.johnson@company.com', '+1234567892', 'Finance', 'Accountant', '2023-03-01', 4000.00, 'active'),
('EMP004', 'Sarah', 'Williams', 'sarah.williams@company.com', '+1234567893', 'Marketing', 'Marketing Specialist', '2023-04-01', 4500.00, 'active'),
('EMP005', 'David', 'Brown', 'david.brown@company.com', '+1234567894', 'Operations', 'Operations Manager', '2023-05-01', 5500.00, 'active'),
('EMP006', 'Emily', 'Davis', 'emily.davis@company.com', '+1234567895', 'IT', 'Senior Developer', '2023-06-01', 8000.00, 'active'),
('EMP007', 'Robert', 'Wilson', 'robert.wilson@company.com', '+1234567896', 'Finance', 'Financial Analyst', '2023-07-01', 5000.00, 'active'),
('EMP008', 'Lisa', 'Anderson', 'lisa.anderson@company.com', '+1234567897', 'Marketing', 'Sales Representative', '2023-08-01', 3500.00, 'active'),
('EMP009', 'James', 'Taylor', 'james.taylor@company.com', '+1234567898', 'Customer Support', 'Customer Support Specialist', '2023-09-01', 3000.00, 'active'),
('EMP010', 'Maria', 'Garcia', 'maria.garcia@company.com', '+1234567899', 'HR', 'HR Assistant', '2023-10-01', 3000.00, 'active');

-- Create user accounts for employees (password: emp123)
INSERT INTO users (username, password, role, employee_id, email, is_active) VALUES 
('EMP001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP001', 'john.doe@company.com', TRUE),
('EMP002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP002', 'jane.smith@company.com', TRUE),
('EMP003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP003', 'mike.johnson@company.com', TRUE),
('EMP004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP004', 'sarah.williams@company.com', TRUE),
('EMP005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP005', 'david.brown@company.com', TRUE),
('EMP006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP006', 'emily.davis@company.com', TRUE),
('EMP007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP007', 'robert.wilson@company.com', TRUE),
('EMP008', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP008', 'lisa.anderson@company.com', TRUE),
('EMP009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP009', 'james.taylor@company.com', TRUE),
('EMP010', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'EMP010', 'maria.garcia@company.com', TRUE);

-- Insert sample salary records for current month
INSERT INTO salaries (employee_id, month, year, basic_salary, hra, transport_allowance, food_allowance, other_allowances, bonus, overtime, tax, pf, net_salary, status) VALUES 
(1, 12, 2023, 5000.00, 2000.00, 500.00, 300.00, 200.00, 1000.00, 0.00, 500.00, 500.00, 8000.00, 'paid'),
(2, 12, 2023, 6000.00, 2400.00, 500.00, 300.00, 200.00, 1200.00, 0.00, 600.00, 600.00, 9600.00, 'paid'),
(3, 12, 2023, 4000.00, 1600.00, 500.00, 300.00, 200.00, 800.00, 0.00, 400.00, 400.00, 6400.00, 'paid'),
(4, 12, 2023, 4500.00, 1800.00, 500.00, 300.00, 200.00, 900.00, 0.00, 450.00, 450.00, 7200.00, 'paid'),
(5, 12, 2023, 5500.00, 2200.00, 500.00, 300.00, 200.00, 1100.00, 0.00, 550.00, 550.00, 8800.00, 'paid'),
(6, 12, 2023, 8000.00, 3200.00, 500.00, 300.00, 200.00, 1600.00, 0.00, 800.00, 800.00, 12800.00, 'paid'),
(7, 12, 2023, 5000.00, 2000.00, 500.00, 300.00, 200.00, 1000.00, 0.00, 500.00, 500.00, 8000.00, 'paid'),
(8, 12, 2023, 3500.00, 1400.00, 500.00, 300.00, 200.00, 700.00, 0.00, 350.00, 350.00, 5600.00, 'paid'),
(9, 12, 2023, 3000.00, 1200.00, 500.00, 300.00, 200.00, 600.00, 0.00, 300.00, 300.00, 4800.00, 'paid'),
(10, 12, 2023, 3000.00, 1200.00, 500.00, 300.00, 200.00, 600.00, 0.00, 300.00, 300.00, 4800.00, 'paid');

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
(3, '2023-12-03', 'present', '09:00:00', '17:00:00', 0.00),
(4, '2023-12-01', 'present', '09:00:00', '17:00:00', 0.00),
(4, '2023-12-02', 'present', '09:00:00', '17:00:00', 0.00),
(4, '2023-12-03', 'present', '09:00:00', '17:00:00', 0.00),
(5, '2023-12-01', 'present', '09:00:00', '17:00:00', 0.00),
(5, '2023-12-02', 'present', '09:00:00', '17:00:00', 0.00),
(5, '2023-12-03', 'present', '09:00:00', '17:00:00', 0.00);

-- Insert sample leave requests
INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, days_requested, reason, status) VALUES 
(1, 'sick', '2023-12-05', '2023-12-06', 2, 'Not feeling well', 'approved'),
(2, 'casual', '2023-12-10', '2023-12-10', 1, 'Personal work', 'pending'),
(3, 'annual', '2023-12-15', '2023-12-20', 5, 'Family vacation', 'pending'),
(4, 'casual', '2023-12-08', '2023-12-08', 1, 'Doctor appointment', 'approved'),
(5, 'sick', '2023-12-12', '2023-12-13', 2, 'Fever and cold', 'rejected'),
(6, 'annual', '2023-12-25', '2023-12-29', 4, 'Holiday vacation', 'pending'),
(7, 'casual', '2023-12-07', '2023-12-07', 1, 'Personal appointment', 'approved'),
(8, 'sick', '2023-12-14', '2023-12-14', 1, 'Not feeling well', 'approved'),
(9, 'casual', '2023-12-11', '2023-12-11', 1, 'Family event', 'pending'),
(10, 'annual', '2023-12-18', '2023-12-22', 4, 'Personal vacation', 'pending');

-- Insert sample leave balances
INSERT INTO leave_balances (employee_id, leave_type, total_days, used_days, remaining_days, year) VALUES 
(1, 'sick', 10, 2, 8, 2023),
(1, 'casual', 12, 0, 12, 2023),
(1, 'annual', 21, 0, 21, 2023),
(2, 'sick', 10, 0, 10, 2023),
(2, 'casual', 12, 1, 11, 2023),
(2, 'annual', 21, 0, 21, 2023),
(3, 'sick', 10, 0, 10, 2023),
(3, 'casual', 12, 0, 12, 2023),
(3, 'annual', 21, 5, 16, 2023),
(4, 'sick', 10, 0, 10, 2023),
(4, 'casual', 12, 1, 11, 2023),
(4, 'annual', 21, 0, 21, 2023),
(5, 'sick', 10, 0, 10, 2023),
(5, 'casual', 12, 0, 12, 2023),
(5, 'annual', 21, 0, 21, 2023);

-- Insert company settings
INSERT INTO company_settings (setting_key, setting_value, setting_type, description) VALUES 
('company_name', 'Payroll Management System', 'string', 'Company name'),
('company_email', 'info@payrollsystem.com', 'string', 'Company email address'),
('company_phone', '+1 234 567 8900', 'string', 'Company phone number'),
('company_website', 'https://payrollsystem.com', 'string', 'Company website'),
('company_address', '123 Business Street, City, Country', 'string', 'Company address'),
('company_tax_id', 'TAX123456789', 'string', 'Company tax ID'),
('company_registration', 'REG987654321', 'string', 'Company registration number'),
('company_description', 'Complete Payroll & Salary Slip Management System', 'string', 'Company description'),
('currency', 'USD', 'string', 'Default currency'),
('date_format', 'Y-m-d', 'string', 'Date format'),
('timezone', 'UTC', 'string', 'Default timezone'),
('working_hours', '8', 'integer', 'Standard working hours per day'),
('overtime_rate', '1.5', 'string', 'Overtime rate multiplier'),
('tax_percentage', '10', 'string', 'Default tax percentage'),
('pf_percentage', '5', 'string', 'Provident fund percentage'),
('pwa_enabled', '1', 'boolean', 'Enable Progressive Web App'),
('pwa_name', 'Payroll Management System', 'string', 'PWA application name'),
('pwa_short_name', 'Payroll', 'string', 'PWA short name'),
('pwa_description', 'Complete Payroll & Salary Slip Management System', 'string', 'PWA description'),
('pwa_theme_color', '#0d6efd', 'string', 'PWA theme color'),
('pwa_background_color', '#0d6efd', 'string', 'PWA background color'),
('pwa_display_mode', 'standalone', 'string', 'PWA display mode'),
('pwa_notifications_enabled', '1', 'boolean', 'Enable PWA notifications'),
('pwa_offline_enabled', '1', 'boolean', 'Enable PWA offline mode'),
('backup_retention_days', '30', 'integer', 'Backup retention period in days'),
('auto_backup_enabled', '1', 'boolean', 'Enable automatic backups'),
('auto_backup_time', '02:00', 'string', 'Automatic backup time'),
('log_level', 'error', 'string', 'Application log level'),
('audit_log_enabled', '1', 'boolean', 'Enable audit logging'),
('session_timeout', '3600', 'integer', 'Session timeout in seconds'),
('password_min_length', '8', 'integer', 'Minimum password length'),
('max_login_attempts', '5', 'integer', 'Maximum login attempts'),
('lockout_duration', '900', 'integer', 'Account lockout duration in seconds');

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type) VALUES 
(1, 'Salary Slip Generated', 'Your salary slip for December 2023 has been generated.', 'success'),
(2, 'Leave Request Approved', 'Your leave request for December 5-6 has been approved.', 'success'),
(3, 'Leave Request Pending', 'Your leave request for December 15-20 is pending approval.', 'info'),
(4, 'Attendance Alert', 'You were late on December 3, 2023.', 'warning'),
(5, 'Leave Request Rejected', 'Your leave request for December 12-13 has been rejected.', 'error'),
(6, 'Salary Slip Generated', 'Your salary slip for December 2023 has been generated.', 'success'),
(7, 'Leave Request Approved', 'Your leave request for December 7 has been approved.', 'success'),
(8, 'Leave Request Approved', 'Your leave request for December 14 has been approved.', 'success'),
(9, 'Leave Request Pending', 'Your leave request for December 11 is pending approval.', 'info'),
(10, 'Leave Request Pending', 'Your leave request for December 18-22 is pending approval.', 'info');

-- Insert sample audit logs
INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) VALUES 
(1, 'Login', 'User logged in successfully', '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(1, 'Salary Slip Generated', 'Generated salary slip for December 2023', '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, 'Leave Applied', 'Applied for sick leave on December 5-6', '192.168.1.101', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(3, 'Attendance Marked', 'Marked attendance for December 1, 2023', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(4, 'Profile Updated', 'Updated personal information', '192.168.1.103', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(5, 'Leave Applied', 'Applied for sick leave on December 12-13', '192.168.1.104', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(6, 'Login', 'User logged in successfully', '192.168.1.105', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(7, 'Leave Applied', 'Applied for casual leave on December 7', '192.168.1.106', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(8, 'Leave Applied', 'Applied for sick leave on December 14', '192.168.1.107', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(9, 'Leave Applied', 'Applied for casual leave on December 11', '192.168.1.108', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
