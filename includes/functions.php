<?php
/**
 * Utility functions for the Payroll Management System
 * Enhanced with security features and improved functionality
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/security.php';

/**
 * Sanitize input data (deprecated - use sanitizeInput instead)
 * @deprecated Use sanitizeInput() instead
 */
function sanitize($data) {
    return sanitizeInput($data);
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = 'USD') {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'BDT' => '৳',
        'INR' => '₹'
    ];
    
    $symbol = $symbols[$currency] ?? '$';
    return $symbol . number_format($amount, 2);
}

/**
 * Get company setting
 */
function getCompanySetting($key, $default = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM company_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Log audit trail (deprecated - use logSecurityEvent instead)
 * @deprecated Use logSecurityEvent() instead
 */
function logAudit($user_id, $action, $description = '') {
    logSecurityEvent($action, $description);
}

/**
 * Generate unique ID
 */
function generateUniqueId($prefix = '') {
    return $prefix . uniqid() . '_' . time();
}

/**
 * Calculate net salary
 */
function calculateNetSalary($basic_salary, $allowances = [], $deductions = []) {
    $total_allowances = array_sum($allowances);
    $total_deductions = array_sum($deductions);
    
    return $basic_salary + $total_allowances - $total_deductions;
}

/**
 * Calculate working days in a month
 */
function getWorkingDaysInMonth($year, $month) {
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $working_days = 0;
    
    for ($day = 1; $day <= $days_in_month; $day++) {
        $date = date('N', mktime(0, 0, 0, $month, $day, $year));
        if ($date < 6) { // Monday to Friday
            $working_days++;
        }
    }
    
    return $working_days;
}

/**
 * Send email notification
 */
function sendEmail($to, $subject, $message, $from = null) {
    if (!$from) {
        $from = getCompanySetting('company_email', 'noreply@company.com');
    }
    
    $headers = "From: $from\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Create notification
 */
function createNotification($user_id, $title, $message, $type = 'info') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $title, $message, $type]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get unread notifications count
 */
function getUnreadNotificationsCount($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notification_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $stmt->execute([$notification_id]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Validate date format
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Get employee by ID
 */
function getEmployeeById($employee_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Get employee by employee ID
 */
function getEmployeeByEmployeeId($employee_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_id = ?");
        $stmt->execute([$employee_id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Check if user has permission
 */
function hasPermission($user_id, $permission) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && $user['role'] === 'admin') {
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Generate PDF content
 */
function generatePDFContent($html) {
    // This is a placeholder for PDF generation
    // In production, you would use a library like domPDF
    return $html;
}

/**
 * Export data to CSV
 */
function exportToCSV($data, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
}

/**
 * Export data to Excel
 */
function exportToExcel($data, $filename) {
    // This is a placeholder for Excel export
    // In production, you would use a library like PhpSpreadsheet
    exportToCSV($data, $filename . '.csv');
}

/**
 * Get department employees
 */
function getDepartmentEmployees($department) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE department = ? AND status = 'active'");
        $stmt->execute([$department]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Calculate attendance percentage
 */
function calculateAttendancePercentage($employee_id, $month, $year) {
    global $pdo;
    
    try {
        $working_days = getWorkingDaysInMonth($year, $month);
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as present_days 
            FROM attendance 
            WHERE employee_id = ? AND MONTH(date) = ? AND YEAR(date) = ? AND status = 'present'
        ");
        $stmt->execute([$employee_id, $month, $year]);
        $result = $stmt->fetch();
        
        $present_days = $result['present_days'] ?? 0;
        
        return $working_days > 0 ? ($present_days / $working_days) * 100 : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Get leave balance
 */
function getLeaveBalance($employee_id, $leave_type, $year) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT total_days, used_days 
            FROM leave_balances 
            WHERE employee_id = ? AND leave_type = ? AND year = ?
        ");
        $stmt->execute([$employee_id, $leave_type, $year]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $result['total_days'] - $result['used_days'];
        }
        
        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Update leave balance
 */
function updateLeaveBalance($employee_id, $leave_type, $year, $days_used) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO leave_balances (employee_id, leave_type, year, used_days) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE used_days = used_days + ?
        ");
        $stmt->execute([$employee_id, $leave_type, $year, $days_used, $days_used]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get salary statistics
 */
function getSalaryStatistics($month = null, $year = null) {
    global $pdo;
    
    if (!$month) $month = date('n');
    if (!$year) $year = date('Y');
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT employee_id) as total_employees,
                SUM(net_salary) as total_payroll,
                AVG(net_salary) as avg_salary,
                MAX(net_salary) as max_salary,
                MIN(net_salary) as min_salary
            FROM salaries 
            WHERE month = ? AND year = ?
        ");
        $stmt->execute([$month, $year]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Get attendance statistics
 */
function getAttendanceStatistics($month = null, $year = null) {
    global $pdo;
    
    if (!$month) $month = date('n');
    if (!$year) $year = date('Y');
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_records,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days,
                SUM(overtime_hours) as total_overtime
            FROM attendance 
            WHERE MONTH(date) = ? AND YEAR(date) = ?
        ");
        $stmt->execute([$month, $year]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Format date according to company settings
 */
function formatDate($date, $format = null) {
    if (!$format) {
        $format = getCompanySetting('date_format', 'Y-m-d');
    }
    
    return date($format, strtotime($date));
}

/**
 * Get timezone
 */
function getTimezone() {
    return getCompanySetting('timezone', 'UTC');
}

/**
 * Set timezone
 */
function setTimezone() {
    $timezone = getTimezone();
    date_default_timezone_set($timezone);
}

/**
 * Get month name from number
 */
function getMonthName($month) {
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    
    return $months[$month] ?? 'Unknown';
}

/**
 * Initialize system
 */
function initializeSystem() {
    setTimezone();
    
    // Set error reporting based on environment
    if (getCompanySetting('debug_mode', '0') == '1') {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
    } else {
        error_reporting(0);
        ini_set('display_errors', 0);
    }
}

// Initialize system when this file is included
initializeSystem();
?>
