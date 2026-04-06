<?php
/**
 * PDF Report Generation Endpoint
 * Handles generation and download of PDF reports (salaries, attendance, etc.)
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
require_once '../includes/db.php';
require_once '../includes/PDFGenerator.php';

// Verify user is authenticated
if (!isAuthenticated()) {
    header('Location: ../login.php');
    exit();
}

// Get report type from request
$report_type = sanitizeInput($_GET['type'] ?? 'slip');
$download = isset($_GET['download']) && $_GET['download'] == 1;

// Verify CSRF token for download requests
if ($download) {
    verifyCSRFToken();
}

try {
    // Initialize PDF generator
    $pdfGenerator = new PDFGenerator();
    
    // Check if PDF generation is available
    if (!$pdfGenerator->isAvailable()) {
        $instructions = $pdfGenerator->getInstallationInstructions();
        throw new Exception('PDF generation is not available. ' . implode(', ', $instructions));
    }
    
    switch ($report_type) {
        case 'slip':
            if (!isset($_GET['slip_id'])) {
                throw new Exception('Salary slip ID is required.');
            }
            $slip_id = sanitizeInput($_GET['slip_id']);
            $pdfGenerator->generateSalarySlip($slip_id);
            $filename = $slip_id . '_salary_slip.pdf';
            break;
            
        case 'salary_report':
            requireAdmin();
            
            $start_date = sanitizeInput($_GET['start_date'] ?? date('Y-m-01'));
            $end_date = sanitizeInput($_GET['end_date'] ?? date('Y-m-t'));
            
            // Get salary data from database
            $stmt = $pdo->prepare("
                SELECT e.employee_id, e.name, e.department, e.designation,
                       s.basic_salary,
                       (s.hra + s.transport_allowance + s.food_allowance + s.other_allowances) as allowances,
                       (s.basic_salary + s.hra + s.transport_allowance + s.food_allowance + s.other_allowances + s.bonus + COALESCE(s.overtime, 0)) as total_earnings,
                       (s.tax_deduction + s.loan_deduction + s.pf_deduction + s.absence_deduction + COALESCE(s.other_deductions, 0)) as total_deductions,
                       s.basic_salary + s.hra + s.transport_allowance + s.food_allowance + s.other_allowances + s.bonus + COALESCE(s.overtime, 0) - 
                       (s.tax_deduction + s.loan_deduction + s.pf_deduction + s.absence_deduction + COALESCE(s.other_deductions, 0)) as net_salary
                FROM employees e
                LEFT JOIN salaries s ON e.id = s.employee_id
                WHERE e.status = 'active'
                ORDER BY e.name
            ");
            $stmt->execute();
            $salary_data = $stmt->fetchAll();
            
            $filters = ['start_date' => $start_date, 'end_date' => $end_date];
            $pdfGenerator->generateSalaryReport($salary_data, $filters);
            $filename = 'Salary_Report_' . date('m-d-Y') . '.pdf';
            break;
            
        case 'attendance_report':
            requireAdmin();
            
            $start_date = sanitizeInput($_GET['start_date'] ?? date('Y-m-01'));
            $end_date = sanitizeInput($_GET['end_date'] ?? date('Y-m-t'));
            
            // Get attendance data
            $stmt = $pdo->prepare("
                SELECT e.name, e.employee_id, e.department,
                       COALESCE(SUM(CASE WHEN a.check_out_time IS NOT NULL THEN 1 ELSE 0 END), 0) as present_days,
                       COALESCE(SUM(CASE WHEN a.check_out_time IS NULL AND DATE(a.check_in_time) < CURDATE() THEN 1 ELSE 0 END), 0) as absent_days,
                       COALESCE(SUM(CASE WHEN lr.status = 'approved' THEN DATEDIFF(lr.end_date, lr.start_date) + 1 ELSE 0 END), 0) as leave_days
                FROM employees e
                LEFT JOIN attendance a ON e.id = a.employee_id AND DATE(a.check_in_time) BETWEEN ? AND ?
                LEFT JOIN leave_requests lr ON e.id = lr.employee_id AND lr.status = 'approved' AND DATE(lr.start_date) BETWEEN ? AND ?
                WHERE e.status = 'active'
                GROUP BY e.id, e.name, e.employee_id, e.department
                ORDER BY e.name
            ");
            $stmt->execute([$start_date, $end_date, $start_date, $end_date]);
            $attendance_data = $stmt->fetchAll();
            
            $filters = ['start_date' => $start_date, 'end_date' => $end_date];
            $pdfGenerator->generateAttendanceReport($attendance_data, $filters);
            $filename = 'Attendance_Report_' . date('m-d-Y') . '.pdf';
            break;
            
        case 'leave_report':
            requireAdmin();
            
            $start_date = sanitizeInput($_GET['start_date'] ?? date('Y-m-01'));
            $end_date = sanitizeInput($_GET['end_date'] ?? date('Y-m-t'));
            
            // Get leave statistics
            $stmt = $pdo->prepare("
                SELECT lr.leave_type,
                       COUNT(*) as total_requests,
                       SUM(CASE WHEN lr.status = 'approved' THEN 1 ELSE 0 END) as approved,
                       SUM(CASE WHEN lr.status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                       SUM(CASE WHEN lr.status = 'pending' THEN 1 ELSE 0 END) as pending
                FROM leave_requests lr
                WHERE DATE(lr.created_at) BETWEEN ? AND ?
                GROUP BY lr.leave_type
                ORDER BY total_requests DESC
            ");
            $stmt->execute([$start_date, $end_date]);
            $leave_data = $stmt->fetchAll();
            
            $filters = ['start_date' => $start_date, 'end_date' => $end_date];
            $pdfGenerator->generateLeaveReport($leave_data, $filters);
            $filename = 'Leave_Report_' . date('m-d-Y') . '.pdf';
            break;
            
        case 'department_analysis':
            requireAdmin();
            
            $start_date = sanitizeInput($_GET['start_date'] ?? date('Y-m-01'));
            $end_date = sanitizeInput($_GET['end_date'] ?? date('Y-m-t'));
            
            // Get department analysis
            $stmt = $pdo->prepare("
                SELECT e.department,
                       COUNT(DISTINCT e.id) as employee_count,
                       AVG(s.basic_salary + s.hra + s.transport_allowance + s.food_allowance + s.other_allowances) as avg_salary,
                       SUM(s.basic_salary + s.hra + s.transport_allowance + s.food_allowance + s.other_allowances) as total_salary
                FROM employees e
                LEFT JOIN salaries s ON e.id = s.employee_id
                WHERE e.status = 'active'
                GROUP BY e.department
                ORDER BY total_salary DESC
            ");
            $stmt->execute();
            $dept_data = $stmt->fetchAll();
            
            // Calculate total payroll for percentage
            $total_payroll = 0;
            foreach ($dept_data as &$dept) {
                $total_payroll += floatval($dept['total_salary'] ?? 0);
            }
            unset($dept);
            
            // Add percentage calculation
            foreach ($dept_data as &$dept) {
                $dept['percentage_of_payroll'] = $total_payroll > 0 ? (floatval($dept['total_salary'] ?? 0) / $total_payroll) * 100 : 0;
            }
            unset($dept);
            
            $filters = ['start_date' => $start_date, 'end_date' => $end_date];
            $pdfGenerator->generateDepartmentAnalysis($dept_data, $filters);
            $filename = 'Department_Analysis_' . date('m-d-Y') . '.pdf';
            break;
            
        case 'audit_log':
            requireAdmin();
            
            $start_date = sanitizeInput($_GET['start_date'] ?? date('Y-m-01'));
            $end_date = sanitizeInput($_GET['end_date'] ?? date('Y-m-t'));
            
            // Get audit log data
            $stmt = $pdo->prepare("
                SELECT al.timestamp, u.username, al.action, al.entity_type, al.entity_id, 
                       al.changes, al.ip_address
                FROM audit_log al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE DATE(al.timestamp) BETWEEN ? AND ?
                ORDER BY al.timestamp DESC
                LIMIT 1000
            ");
            $stmt->execute([$start_date, $end_date]);
            $audit_data = $stmt->fetchAll();
            
            $filters = ['start_date' => $start_date, 'end_date' => $end_date];
            $pdfGenerator->generateAuditLogReport($audit_data, $filters);
            $filename = 'Audit_Log_' . date('m-d-Y_His') . '.pdf';
            break;
            
        case 'employee_list':
            requireAdmin();
            
            // Get all active employees
            $stmt = $pdo->query("
                SELECT employee_id, CONCAT(first_name, ' ', last_name) as name, 
                       department, designation, email, phone, status, hire_date
                FROM employees
                WHERE status = 'active'
                ORDER BY first_name, last_name
            ");
            $employees = $stmt->fetchAll();
            
            $pdfGenerator->generateEmployeeList($employees);
            $filename = 'Employee_List_' . date('m-d-Y') . '.pdf';
            break;
            
        default:
            throw new Exception('Invalid report type requested.');
    }
    
    // Set proper headers
    if ($download) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
    } else {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
    }
    
    // Output the PDF
    $pdfGenerator->outputPDF($filename, $download);
    
} catch (Exception $e) {
    error_log("PDF generation error: " . $e->getMessage());
    
    if (isDebug()) {
        die('PDF generation error: ' . $e->getMessage());
    } else {
        http_response_code(500);
        die('Error generating PDF. Please try again later.');
    }
}
?>
