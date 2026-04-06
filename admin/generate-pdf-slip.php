<?php
require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';

// Get slip ID from URL and sanitize
$slip_id = sanitizeInput($_GET['slip_id'] ?? '');
$download = isset($_GET['download']) && $_GET['download'] == '1';

if (empty($slip_id)) {
    logSecurityEvent('PDF Generation Error', 'Empty slip ID provided');
    die('Slip ID is required.');
}

try {
    // Get salary slip data
    $stmt = $pdo->prepare("
        SELECT ss.slip_id, ss.generated_at,
               CONCAT(e.first_name, ' ', e.last_name) as employee_name,
               e.employee_id as emp_code, e.department, e.position, e.hire_date,
               s.basic_salary, s.allowances, s.deductions, s.net_salary,
               s.month, s.year, s.status
        FROM salary_slips ss
        LEFT JOIN employees e ON ss.employee_id = e.id
        LEFT JOIN salaries s ON ss.salary_id = s.id
        WHERE ss.slip_id = ?
    ");
    $stmt->execute([$slip_id]);
    $slip_data = $stmt->fetch();
    
    if (!$slip_data) {
        logSecurityEvent('PDF Generation Error', 'Salary slip not found: ' . $slip_id);
        die('Salary slip not found.');
    }
    
    // Get company settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM company_settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
} catch(PDOException $e) {
    logSecurityEvent('PDF Generation Error', 'Database error: ' . $e->getMessage());
    die('Database error occurred.');
}

// Generate PDF content
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Salary Slip - ' . htmlspecialchars($slip_data['employee_name']) . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .company-name {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .company-details {
            font-size: 14px;
            opacity: 0.9;
        }
        .slip-title {
            background: #f8f9fa;
            padding: 20px 30px;
            border-bottom: 2px solid #e9ecef;
        }
        .slip-title h1 {
            margin: 0;
            color: #495057;
            font-size: 24px;
            text-align: center;
        }
        .employee-info {
            padding: 30px;
            border-bottom: 1px solid #e9ecef;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f3f4;
        }
        .info-label {
            font-weight: bold;
            color: #495057;
        }
        .info-value {
            color: #6c757d;
        }
        .salary-details {
            padding: 30px;
            border-bottom: 1px solid #e9ecef;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .salary-table th,
        .salary-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        .salary-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #495057;
        }
        .earnings {
            color: #198754;
        }
        .deductions {
            color: #dc3545;
        }
        .net-salary {
            background-color: #e8f5e8;
            font-weight: bold;
            font-size: 18px;
            color: #198754;
        }
        .footer {
            padding: 30px;
            background-color: #f8f9fa;
            text-align: center;
        }
        .signature-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 40px;
        }
        .signature-box {
            text-align: center;
        }
        .signature-line {
            border-top: 2px solid #495057;
            margin-top: 50px;
            padding-top: 10px;
        }
        .slip-id {
            background: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .generated-info {
            font-size: 12px;
            color: #6c757d;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="slip-container">
        <div class="header">
            <div class="company-name">' . htmlspecialchars($settings['company_name'] ?? 'Payroll Management System') . '</div>
            <div class="company-details">
                ' . htmlspecialchars($settings['company_address'] ?? '123 Business Street, City, Country') . '<br>
                Phone: ' . htmlspecialchars($settings['company_phone'] ?? '+1 234 567 8900') . ' | 
                Email: ' . htmlspecialchars($settings['company_email'] ?? 'info@company.com') . '
            </div>
        </div>
        
        <div class="slip-title">
            <h1>Salary Slip</h1>
        </div>
        
        <div class="employee-info">
            <div class="slip-id">Slip ID: ' . htmlspecialchars($slip_data['slip_id']) . '</div>
            
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Employee Name:</span>
                    <span class="info-value">' . htmlspecialchars($slip_data['employee_name']) . '</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Employee ID:</span>
                    <span class="info-value">' . htmlspecialchars($slip_data['emp_code']) . '</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Department:</span>
                    <span class="info-value">' . htmlspecialchars($slip_data['department']) . '</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Position:</span>
                    <span class="info-value">' . htmlspecialchars($slip_data['position']) . '</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Hire Date:</span>
                    <span class="info-value">' . date('M d, Y', strtotime($slip_data['hire_date'])) . '</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Pay Period:</span>
                    <span class="info-value">' . date('F Y', mktime(0, 0, 0, $slip_data['month'], 1, $slip_data['year'])) . '</span>
                </div>
            </div>
        </div>
        
        <div class="salary-details">
            <h3>Salary Breakdown</h3>
            <table class="salary-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Basic Salary</td>
                        <td class="earnings">$' . number_format($slip_data['basic_salary'], 2) . '</td>
                    </tr>
                    <tr>
                        <td>Allowances</td>
                        <td class="earnings">$' . number_format($slip_data['allowances'], 2) . '</td>
                    </tr>
                    <tr>
                        <td>Deductions</td>
                        <td class="deductions">-$' . number_format($slip_data['deductions'], 2) . '</td>
                    </tr>
                    <tr class="net-salary">
                        <td><strong>Net Salary</strong></td>
                        <td><strong>$' . number_format($slip_data['net_salary'], 2) . '</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="footer">
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line">Employee Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line">Authorized Signature</div>
                </div>
            </div>
            
            <div class="generated-info">
                Generated on: ' . date('M d, Y g:i A', strtotime($slip_data['generated_at'])) . '<br>
                Status: ' . ucfirst($slip_data['status']) . '<br>
                This is a computer generated document and does not require a physical signature.
            </div>
        </div>
    </div>
</body>
</html>';

// Set headers for PDF download
if ($download) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="salary_slip_' . $slip_id . '.pdf"');
} else {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="salary_slip_' . $slip_id . '.pdf"');
}

// Use a simple HTML to PDF conversion (you can replace this with domPDF or similar library)
// For now, we'll output the HTML which can be converted to PDF by the browser
echo $html;

// Log the PDF generation
    logSecurityEvent('Generate PDF Slip', "Generated PDF for slip $slip_id");
?>
