<?php
/**
 * PDF Generator Class for Payroll Management System
 * Handles generation of salary slips, reports, and other documents
 * Enhanced with better error handling and fallback mechanisms
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

class PDFGenerator {
    private $dompdf;
    private $options;
    private $isAvailable;
    
    public function __construct() {
        $this->isAvailable = $this->checkDependencies();
        
        if ($this->isAvailable) {
            $this->initializeDompdf();
        }
    }
    
    /**
     * Check if required dependencies are available
     */
    private function checkDependencies() {
        // Check if domPDF is available via Composer autoloader
        if (class_exists('Dompdf\Dompdf')) {
            return true;
        }
        
        // Check if domPDF is available via manual include
        $dompdfPath = __DIR__ . '/../vendor/dompdf/dompdf/src/Dompdf.php';
        if (file_exists($dompdfPath)) {
            require_once $dompdfPath;
            return true;
        }
        
        // Check if domPDF is available in the system
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            if (class_exists('Dompdf\Dompdf')) {
                return true;
            }
        }
        
        // Check if we can install domPDF automatically
        if ($this->canInstallDompdf()) {
            return $this->installDompdf();
        }
        
        return false;
    }
    
    /**
     * Check if we can install domPDF automatically
     */
    private function canInstallDompdf() {
        // Check if composer is available
        $composerPath = __DIR__ . '/../composer.json';
        if (!file_exists($composerPath)) {
            return false;
        }
        
        // Check if we have write permissions
        $vendorPath = __DIR__ . '/../vendor/';
        if (!is_dir($vendorPath)) {
            return mkdir($vendorPath, 0755, true);
        }
        
        return is_writable($vendorPath);
    }
    
    /**
     * Install domPDF via Composer
     */
    private function installDompdf() {
        try {
            $composerPath = __DIR__ . '/../composer.json';
            $composerData = json_decode(file_get_contents($composerPath), true);
            
            // Check if dompdf is already in composer.json
            if (isset($composerData['require']['dompdf/dompdf'])) {
                // Try to run composer install
                $output = [];
                $returnCode = 0;
                exec('composer install --no-dev --optimize-autoloader 2>&1', $output, $returnCode);
                
                if ($returnCode === 0 && class_exists('Dompdf\Dompdf')) {
                    return true;
                }
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Failed to install domPDF: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Initialize domPDF with proper configuration
     */
    private function initializeDompdf() {
        try {
            // Configure domPDF options
            $this->options = new \Dompdf\Options();
            $this->options->set('isHtml5ParserEnabled', true);
            $this->options->set('isPhpEnabled', true);
            $this->options->set('isRemoteEnabled', false);
            $this->options->set('defaultFont', 'Arial');
            $this->options->set('defaultPaperSize', 'A4');
            $this->options->set('debugKeepTemp', false);
            $this->options->set('debugCss', false);
            $this->options->set('debugLayout', false);
            
            $this->dompdf = new \Dompdf\Dompdf($this->options);
            
        } catch (Exception $e) {
            error_log("domPDF initialization error: " . $e->getMessage());
            $this->isAvailable = false;
        }
    }
    
    /**
     * Check if PDF generation is available
     */
    public function isAvailable() {
        return $this->isAvailable;
    }
    
    /**
     * Get installation instructions if dependencies are missing
     */
    public function getInstallationInstructions() {
        return [
            'dompdf' => 'Run: composer require dompdf/dompdf',
            'autoloader' => 'Ensure vendor/autoload.php exists',
            'permissions' => 'Check write permissions for temp directory'
        ];
    }
    
    /**
     * Generate salary slip PDF
     */
    public function generateSalarySlip($slipId) {
        global $pdo;
        
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available. Please install domPDF library.');
        }
        
        // Validate input
        if (empty($slipId) || !is_string($slipId)) {
            throw new Exception('Invalid slip ID provided.');
        }
        
        // Sanitize input to prevent SQL injection
        $slipId = sanitizeSQL($slipId);
        
        try {
            // Get salary slip details with proper error handling
            $stmt = $pdo->prepare("
                SELECT ss.*, e.*, s.*, u.username as generated_by_name
                FROM salary_slips ss 
                JOIN employees e ON ss.employee_id = e.id 
                JOIN salaries s ON ss.salary_id = s.id 
                JOIN users u ON ss.generated_by = u.id 
                WHERE ss.slip_id = ?
            ");
            $stmt->execute([$slipId]);
            $slip = $stmt->fetch();
            
            if (!$slip) {
                throw new Exception('Salary slip not found with ID: ' . htmlspecialchars($slipId));
            }
            
            // Calculate totals with validation
            $total_earnings = $this->calculateTotalEarnings($slip);
            $total_deductions = $this->calculateTotalDeductions($slip);
            
            // Validate net salary calculation
            $calculated_net = $total_earnings - $total_deductions;
            if (abs($calculated_net - $slip['net_salary']) > 0.01) {
                error_log("Salary calculation mismatch for slip $slipId: expected {$slip['net_salary']}, calculated $calculated_net");
            }
            
            // Generate HTML content
            $html = $this->generateSalarySlipHTML($slip, $total_earnings, $total_deductions);
            
            // Load HTML into domPDF
            $this->dompdf->loadHtml($html);
            
            // Set paper size and orientation
            $this->dompdf->setPaper('A4', 'portrait');
            
            // Render the PDF
            $this->dompdf->render();
            
            return $this->dompdf;
            
        } catch (PDOException $e) {
            error_log("Database error in PDF generation: " . $e->getMessage());
            throw new Exception('Database error occurred while generating PDF.');
        } catch (Exception $e) {
            error_log("PDF generation error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Calculate total earnings with validation
     */
    private function calculateTotalEarnings($slip) {
        $earnings = [
            'basic_salary' => floatval($slip['basic_salary'] ?? 0),
            'hra' => floatval($slip['hra'] ?? 0),
            'transport_allowance' => floatval($slip['transport_allowance'] ?? 0),
            'food_allowance' => floatval($slip['food_allowance'] ?? 0),
            'other_allowances' => floatval($slip['other_allowances'] ?? 0),
            'bonus' => floatval($slip['bonus'] ?? 0),
            'overtime' => floatval($slip['overtime'] ?? 0)
        ];
        
        return array_sum($earnings);
    }
    
    /**
     * Calculate total deductions with validation
     */
    private function calculateTotalDeductions($slip) {
        $deductions = [
            'tax_deduction' => floatval($slip['tax_deduction'] ?? 0),
            'loan_deduction' => floatval($slip['loan_deduction'] ?? 0),
            'pf_deduction' => floatval($slip['pf_deduction'] ?? 0),
            'absence_deduction' => floatval($slip['absence_deduction'] ?? 0),
            'other_deductions' => floatval($slip['other_deductions'] ?? 0)
        ];
        
        return array_sum($deductions);
    }
    
    /**
     * Generate salary slip HTML content
     */
    private function generateSalarySlipHTML($slip, $total_earnings, $total_deductions) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $company_address = getCompanySetting('company_address', 'Company Address');
        $company_logo = getCompanySetting('company_logo', '');
        
        // Ensure all values are properly escaped
        $slip = array_map('htmlspecialchars', $slip);
        
        // Handle company logo
        $logo_html = '';
        if (!empty($company_logo) && file_exists(__DIR__ . '/../' . $company_logo)) {
            $logo_path = __DIR__ . '/../' . $company_logo;
            $logo_base64 = 'data:image/' . pathinfo($logo_path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logo_path));
            $logo_html = '<img src="' . $logo_base64 . '" alt="Company Logo" style="max-width: 80px; max-height: 80px; margin-right: 15px;">';
        }
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Salary Slip - ' . $slip['slip_id'] . '</title>
            <style>
                @page {
                    size: A4;
                    margin: 10mm;
                }
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                body {
                    font-family: "Segoe UI", Arial, sans-serif;
                    font-size: 11px;
                    color: #333;
                    line-height: 1.5;
                    background: #f5f5f5;
                }
                .salary-slip {
                    width: 210mm;
                    height: 297mm;
                    background: white;
                    margin: 0 auto;
                    padding: 15mm;
                    page-break-after: always;
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                }
                .header {
                    display: flex;
                    align-items: center;
                    border-bottom: 3px solid #0d6efd;
                    padding-bottom: 15px;
                    margin-bottom: 15px;
                }
                .logo-section {
                    display: flex;
                    align-items: center;
                    flex: 1;
                }
                .company-info {
                    flex: 1;
                    text-align: center;
                }
                .company-info h1 {
                    font-size: 18px;
                    color: #0d6efd;
                    margin: 0 0 3px 0;
                }
                .company-info p {
                    font-size: 10px;
                    color: #666;
                    margin: 2px 0;
                }
                .slip-badge {
                    text-align: right;
                    flex: 1;
                }
                .slip-id-box {
                    background: #0d6efd;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 4px;
                    font-weight: bold;
                    font-size: 12px;
                }
                .section {
                    margin-bottom: 12px;
                    page-break-inside: avoid;
                }
                .section-title {
                    background: #f0f4ff;
                    border-left: 4px solid #0d6efd;
                    padding: 8px 10px;
                    font-weight: bold;
                    font-size: 11px;
                    color: #0d6efd;
                    margin-bottom: 8px;
                }
                .employee-info {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 10px;
                    padding: 10px;
                    background: #f9f9f9;
                    border: 1px solid #e0e0e0;
                    border-radius: 3px;
                }
                .info-item {
                    display: flex;
                    flex-direction: column;
                }
                .info-label {
                    font-weight: bold;
                    color: #666;
                    font-size: 9px;
                    text-transform: uppercase;
                    margin-bottom: 2px;
                }
                .info-value {
                    color: #000;
                    font-size: 11px;
                }
                .salary-breakdown {
                    margin-bottom: 12px;
                }
                .breakdown-table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 10px;
                    margin-top: 5px;
                }
                .breakdown-table th {
                    background: #0d6efd;
                    color: white;
                    padding: 6px 5px;
                    text-align: left;
                    font-weight: bold;
                }
                .breakdown-table td {
                    padding: 5px;
                    border-bottom: 1px solid #e0e0e0;
                }
                .breakdown-table tr:nth-child(even) {
                    background: #f9f9f9;
                }
                .earnings-row {
                    color: #198754;
                }
                .deductions-row {
                    color: #dc3545;
                }
                .total-row {
                    background: #f0f4ff;
                    font-weight: bold;
                    border-top: 2px solid #0d6efd;
                    border-bottom: 2px solid #0d6efd;
                }
                .net-salary-section {
                    background: linear-gradient(135deg, #0d6efd, #0a58ca);
                    color: white;
                    padding: 12px;
                    border-radius: 4px;
                    text-align: center;
                    margin: 15px 0;
                    page-break-inside: avoid;
                }
                .net-salary-section h2 {
                    font-size: 14px;
                    margin: 0 0 5px 0;
                }
                .net-salary-amount {
                    font-size: 20px;
                    font-weight: bold;
                }
                .signatures {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 15px;
                    margin: 20px 0;
                    page-break-inside: avoid;
                }
                .signature-box {
                    text-align: center;
                }
                .signature-line {
                    border-top: 1px solid #000;
                    width: 100%;
                    height: 50px;
                    margin-bottom: 5px;
                }
                .signature-label {
                    font-size: 9px;
                    font-weight: bold;
                    color: #333;
                }
                .footer {
                    background: #f9f9f9;
                    border-top: 1px solid #e0e0e0;
                    padding: 8px;
                    text-align: center;
                    color: #666;
                    font-size: 8px;
                    margin-top: 15px;
                    page-break-inside: avoid;
                }
                .footer p {
                    margin: 2px 0;
                }
                .watermark {
                    position: fixed;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%) rotate(-45deg);
                    font-size: 100px;
                    color: rgba(0,0,0,0.03);
                    z-index: -1;
                    pointer-events: none;
                }
                @media print {
                    body {
                        background: white;
                        margin: 0;
                        padding: 0;
                    }
                    .salary-slip {
                        box-shadow: none;
                        margin: 0;
                        page-break-after: always;
                    }
                    .watermark {
                        display: none;
                    }
                }
            </style>
        </head>
        <body>
            <div class="watermark">💰</div>
            
            <div class="salary-slip">
                <!-- Header with Logo and Company Info -->
                <div class="header">
                    <div class="logo-section">
                        ' . $logo_html . '
                    </div>
                    <div class="company-info">
                        <h1>SALARY SLIP</h1>
                        <p>' . $company_name . '</p>
                        <p>' . htmlspecialchars($company_address) . '</p>
                    </div>
                    <div class="slip-badge">
                        <div class="slip-id-box">' . $slip['slip_id'] . '</div>
                        <p style="font-size: 9px; margin-top: 5px; color: #666;">
                            ' . $this->getMonthName($slip['month']) . ' ' . $slip['year'] . '
                        </p>
                    </div>
                </div>
                
                <!-- Employee Information Section -->
                <div class="section">
                    <div class="section-title">👤 EMPLOYEE INFORMATION</div>
                    <div class="employee-info">
                        <div class="info-item">
                            <span class="info-label">Employee Name</span>
                            <span class="info-value">' . $slip['name'] . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Employee ID</span>
                            <span class="info-value">' . $slip['employee_id'] . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Designation</span>
                            <span class="info-value">' . $slip['designation'] . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Department</span>
                            <span class="info-value">' . $slip['department'] . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Joining Date</span>
                            <span class="info-value">' . date('M j, Y', strtotime($slip['joining_date'])) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Bank Account</span>
                            <span class="info-value">' . ($slip['bank_account'] ?: 'N/A') . '</span>
                        </div>
                    </div>
                </div>
                
                <!-- Salary Breakdown Section -->
                <div class="section salary-breakdown">
                    <div class="section-title">💰 SALARY BREAKDOWN</div>
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th style="width: 55%;">Description</th>
                                <th style="width: 20%; text-align: right;">Amount</th>
                                <th style="width: 25%; text-align: right;">Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="earnings-row">
                                <td><strong>EARNINGS</strong></td>
                                <td style="text-align: right;"></td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Basic Salary</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['basic_salary']) . '</td>
                                <td style="text-align: right;">' . ($total_earnings > 0 ? number_format(($slip['basic_salary'] / $total_earnings) * 100, 1) : 0) . '%</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;House Rent Allowance (HRA)</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['hra']) . '</td>
                                <td style="text-align: right;">' . ($total_earnings > 0 ? number_format(($slip['hra'] / $total_earnings) * 100, 1) : 0) . '%</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Transport Allowance</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['transport_allowance']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Food Allowance</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['food_allowance']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Other Allowances</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['other_allowances']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Bonus</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['bonus']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Overtime</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['overtime']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr class="total-row">
                                <td>Total Earnings</td>
                                <td style="text-align: right;">' . $this->formatCurrency($total_earnings) . '</td>
                                <td style="text-align: right;">100%</td>
                            </tr>
                            <tr>
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr class="deductions-row">
                                <td><strong>DEDUCTIONS</strong></td>
                                <td style="text-align: right;"></td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Income Tax</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['tax_deduction']) . '</td>
                                <td style="text-align: right;">' . ($total_earnings > 0 ? number_format(($slip['tax_deduction'] / $total_earnings) * 100, 1) : 0) . '%</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Loan Deduction</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['loan_deduction']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Provident Fund (PF)</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['pf_deduction']) . '</td>
                                <td style="text-align: right;">' . ($total_earnings > 0 ? number_format(($slip['pf_deduction'] / $total_earnings) * 100, 1) : 0) . '%</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Absence Deduction</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['absence_deduction']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Other Deductions</td>
                                <td style="text-align: right;">' . $this->formatCurrency($slip['other_deductions']) . '</td>
                                <td style="text-align: right;"></td>
                            </tr>
                            <tr class="total-row">
                                <td>Total Deductions</td>
                                <td style="text-align: right;">' . $this->formatCurrency($total_deductions) . '</td>
                                <td style="text-align: right;">' . ($total_earnings > 0 ? number_format(($total_deductions / $total_earnings) * 100, 1) : 0) . '%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Net Salary Highlight -->
                <div class="net-salary-section">
                    <h2>Net Salary Payable</h2>
                    <div class="net-salary-amount">' . $this->formatCurrency($slip['net_salary']) . '</div>
                </div>
                
                <!-- Signatures Section -->
                <div class="signatures">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">Authorized By</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">HR Manager</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">Employee Signature</div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="footer">
                    <p><strong>This is a system-generated payslip. No manual signature required.</strong></p>
                    <p>Generated on: ' . date('F j, Y \a\t g:i A', strtotime($slip['generated_at'])) . '</p>
                    <p>For queries, please contact HR Department | ' . htmlspecialchars($company_name) . '</p>
                </div>
            </div>
        </body>
        </html>';
    }
        
        // Ensure all values are properly escaped
        $slip = array_map('htmlspecialchars', $slip);
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Salary Slip - ' . $slip['slip_id'] . '</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    background: #f8f9fa;
                    font-size: 12px;
                }
                .salary-slip {
                    max-width: 800px;
                    margin: 0 auto;
                    background: white;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                    overflow: hidden;
                }
                .header {
                    background: linear-gradient(135deg, #0d6efd, #0a58ca);
                    color: white;
                    padding: 20px;
                    text-align: center;
                    position: relative;
                }
                .header h1 {
                    margin: 0;
                    font-size: 24px;
                    font-weight: bold;
                }
                .header p {
                    margin: 5px 0 0 0;
                    font-size: 14px;
                    opacity: 0.9;
                }
                .slip-id {
                    position: absolute;
                    top: 15px;
                    right: 15px;
                    background: rgba(255,255,255,0.2);
                    padding: 5px 10px;
                    border-radius: 15px;
                    font-size: 12px;
                    font-weight: bold;
                }
                .content {
                    padding: 20px;
                }
                .employee-info {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                }
                .employee-info h3 {
                    margin: 0 0 10px 0;
                    color: #0d6efd;
                    font-size: 16px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                }
                .info-item {
                    display: flex;
                    justify-content: space-between;
                    padding: 5px 0;
                    border-bottom: 1px solid #e9ecef;
                }
                .info-item:last-child {
                    border-bottom: none;
                }
                .info-label {
                    font-weight: bold;
                    color: #495057;
                }
                .info-value {
                    color: #212529;
                }
                .salary-breakdown {
                    margin-bottom: 20px;
                }
                .salary-breakdown h3 {
                    margin: 0 0 10px 0;
                    color: #0d6efd;
                    font-size: 16px;
                }
                .breakdown-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 15px;
                }
                .breakdown-table th,
                .breakdown-table td {
                    padding: 8px;
                    text-align: left;
                    border-bottom: 1px solid #e9ecef;
                }
                .breakdown-table th {
                    background: #f8f9fa;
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
                    background: linear-gradient(135deg, #198754, #146c43);
                    color: white;
                    padding: 15px;
                    border-radius: 8px;
                    text-align: center;
                    margin: 20px 0;
                }
                .net-salary h2 {
                    margin: 0;
                    font-size: 24px;
                    font-weight: bold;
                }
                .net-salary p {
                    margin: 5px 0 0 0;
                    opacity: 0.9;
                }
                .signatures {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 20px;
                    margin-top: 20px;
                }
                .signature-box {
                    text-align: center;
                    padding: 15px;
                    border: 2px dashed #dee2e6;
                    border-radius: 8px;
                }
                .signature-box h4 {
                    margin: 0 0 8px 0;
                    color: #495057;
                    font-size: 14px;
                }
                .signature-line {
                    width: 120px;
                    height: 2px;
                    background: #495057;
                    margin: 15px auto 8px auto;
                }
                .footer {
                    background: #f8f9fa;
                    padding: 15px;
                    text-align: center;
                    color: #6c757d;
                    font-size: 12px;
                    border-top: 1px solid #e9ecef;
                }
                .watermark {
                    position: fixed;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%) rotate(-45deg);
                    font-size: 80px;
                    color: rgba(0,0,0,0.05);
                    z-index: -1;
                    pointer-events: none;
                }
                @media print {
                    body { margin: 0; }
                    .salary-slip { box-shadow: none; }
                }
            </style>
        </head>
        <body>
            <div class="watermark">💰</div>
            
            <div class="salary-slip">
                <div class="header">
                    <div class="slip-id">' . $slip['slip_id'] . '</div>
                    <h1>💰 Salary Slip</h1>
                    <p>' . $company_name . '</p>
                    <p>' . $this->getMonthName($slip['month']) . ' ' . $slip['year'] . '</p>
                </div>
                
                <div class="content">
                    <div class="employee-info">
                        <h3>👤 Employee Information</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Employee Name:</span>
                                <span class="info-value">' . $slip['name'] . '</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Employee ID:</span>
                                <span class="info-value">' . $slip['employee_id'] . '</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Designation:</span>
                                <span class="info-value">' . $slip['designation'] . '</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Department:</span>
                                <span class="info-value">' . $slip['department'] . '</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Joining Date:</span>
                                <span class="info-value">' . date('M j, Y', strtotime($slip['joining_date'])) . '</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Bank Account:</span>
                                <span class="info-value">' . ($slip['bank_account'] ?: 'N/A') . '</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="salary-breakdown">
                        <h3>💰 Salary Breakdown</h3>
                        
                        <table class="breakdown-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Basic Salary</strong></td>
                                    <td class="earnings">' . $this->formatCurrency($slip['basic_salary']) . '</td>
                                </tr>
                                <tr>
                                    <td>House Rent Allowance (HRA)</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['hra']) . '</td>
                                </tr>
                                <tr>
                                    <td>Transport Allowance</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['transport_allowance']) . '</td>
                                </tr>
                                <tr>
                                    <td>Food Allowance</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['food_allowance']) . '</td>
                                </tr>
                                <tr>
                                    <td>Other Allowances</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['other_allowances']) . '</td>
                                </tr>
                                <tr>
                                    <td>Bonus</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['bonus']) . '</td>
                                </tr>
                                <tr>
                                    <td>Overtime</td>
                                    <td class="earnings">' . $this->formatCurrency($slip['overtime']) . '</td>
                                </tr>
                                <tr style="background: #f8f9fa;">
                                    <td><strong>Total Earnings</strong></td>
                                    <td class="earnings"><strong>' . $this->formatCurrency($total_earnings) . '</strong></td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="padding: 8px 0; border: none;"></td>
                                </tr>
                                <tr>
                                    <td>Tax Deduction</td>
                                    <td class="deductions">-' . $this->formatCurrency($slip['tax_deduction']) . '</td>
                                </tr>
                                <tr>
                                    <td>Loan Deduction</td>
                                    <td class="deductions">-' . $this->formatCurrency($slip['loan_deduction']) . '</td>
                                </tr>
                                <tr>
                                    <td>Provident Fund (PF)</td>
                                    <td class="deductions">-' . $this->formatCurrency($slip['pf_deduction']) . '</td>
                                </tr>
                                <tr>
                                    <td>Absence Deduction</td>
                                    <td class="deductions">-' . $this->formatCurrency($slip['absence_deduction']) . '</td>
                                </tr>
                                <tr>
                                    <td>Other Deductions</td>
                                    <td class="deductions">-' . $this->formatCurrency($slip['other_deductions']) . '</td>
                                </tr>
                                <tr style="background: #f8f9fa;">
                                    <td><strong>Total Deductions</strong></td>
                                    <td class="deductions"><strong>-' . $this->formatCurrency($total_deductions) . '</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="net-salary">
                        <h2>Net Salary</h2>
                        <p>' . $this->formatCurrency($slip['net_salary']) . '</p>
                    </div>
                    
                    <div class="signatures">
                        <div class="signature-box">
                            <h4>Approved By</h4>
                            <div class="signature-line"></div>
                            <p>CEO / HR Manager</p>
                        </div>
                        <div class="signature-box">
                            <h4>Employee Signature</h4>
                            <div class="signature-line"></div>
                            <p>' . $slip['name'] . '</p>
                        </div>
                    </div>
                </div>
                
                <div class="footer">
                    <p><strong>This is a system-generated payslip. No manual signature required.</strong></p>
                    <p>Generated on: ' . date('F j, Y \a\t g:i A', strtotime($slip['generated_at'])) . ' | Generated by: ' . $slip['generated_by_name'] . '</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Get month name from number
     */
    private function getMonthName($month) {
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];
        return $months[intval($month)] ?? 'Unknown';
    }
    
    /**
     * Format currency
     */
    private function formatCurrency($amount) {
        return '$' . number_format(floatval($amount), 2);
    }
    
    /**
     * Generate employee list PDF
     */
    public function generateEmployeeList($employees) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available. Please install domPDF library.');
        }
        
        $html = $this->generateEmployeeListHTML($employees);
        
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate employee list HTML
     */
    private function generateEmployeeListHTML($employees) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Employee List</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
                .header { text-align: center; margin-bottom: 20px; }
                .header h1 { color: #0d6efd; margin: 0; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f8f9fa; font-weight: bold; }
                .footer { margin-top: 20px; text-align: center; color: #6c757d; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <h2>Employee List</h2>
                <p>Generated on: ' . date('F j, Y \a\t g:i A') . '</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($employees as $employee) {
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($employee['employee_id']) . '</td>
                        <td>' . htmlspecialchars($employee['name']) . '</td>
                        <td>' . htmlspecialchars($employee['department']) . '</td>
                        <td>' . htmlspecialchars($employee['designation']) . '</td>
                        <td>' . htmlspecialchars($employee['email']) . '</td>
                        <td>' . htmlspecialchars($employee['phone']) . '</td>
                        <td>' . htmlspecialchars($employee['status']) . '</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p>Total Employees: ' . count($employees) . '</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Output PDF to browser
     */
    public function outputPDF($filename, $download = false) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        if ($download) {
            $this->dompdf->stream($filename, ['Attachment' => true]);
        } else {
            $this->dompdf->stream($filename, ['Attachment' => false]);
        }
    }
    
    /**
     * Save PDF to file
     */
    public function savePDF($filename, $path = null) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        if (!$path) {
            $path = 'pdfs/';
        }
        
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
        
        $filepath = $path . $filename;
        file_put_contents($filepath, $this->dompdf->output());
        
        return $filepath;
    }
    
    /**
     * Generate Salary Report PDF
     */
    public function generateSalaryReport($data = [], $filters = []) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        $html = $this->generateSalaryReportHTML($data, $filters);
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'landscape');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate Salary Report HTML
     */
    private function generateSalaryReportHTML($data, $filters) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $start_date = $filters['start_date'] ?? date('Y-m-01');
        $end_date = $filters['end_date'] ?? date('Y-m-t');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Salary Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 15px; font-size: 11px; }
                .header { text-align: center; margin-bottom: 15px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 18px; }
                .header p { margin: 2px 0; font-size: 10px; color: #666; }
                .filter-info { background: #f8f9fa; padding: 8px; margin-bottom: 15px; border-radius: 4px; font-size: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #ddd; padding: 6px; text-align: right; }
                th { background-color: #0d6efd; color: white; font-weight: bold; }
                td:first-child, th:first-child { text-align: left; }
                .total-row { background-color: #f8f9fa; font-weight: bold; }
                .footer { margin-top: 15px; text-align: center; color: #666; font-size: 9px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <p>Salary Report</p>
            </div>
            
            <div class="filter-info">
                <p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
                <p><strong>Generated on:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Basic Salary</th>
                        <th>Allowances</th>
                        <th>Total Earnings</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                    </tr>
                </thead>
                <tbody>';
        
        $total_earnings = 0;
        $total_deductions = 0;
        $total_net = 0;
        
        foreach ($data as $row) {
            $earnings = floatval($row['total_earnings'] ?? 0);
            $deductions = floatval($row['total_deductions'] ?? 0);
            $net = floatval($row['net_salary'] ?? 0);
            
            $total_earnings += $earnings;
            $total_deductions += $deductions;
            $total_net += $net;
            
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($row['employee_id'] ?? '') . '</td>
                        <td>' . htmlspecialchars($row['name'] ?? '') . '</td>
                        <td>' . htmlspecialchars($row['department'] ?? '') . '</td>
                        <td>' . htmlspecialchars($row['designation'] ?? '') . '</td>
                        <td>' . $this->formatCurrency($row['basic_salary'] ?? 0) . '</td>
                        <td>' . $this->formatCurrency($row['allowances'] ?? 0) . '</td>
                        <td>' . $this->formatCurrency($earnings) . '</td>
                        <td>' . $this->formatCurrency($deductions) . '</td>
                        <td>' . $this->formatCurrency($net) . '</td>
                    </tr>';
        }
        
        $html .= '
                    <tr class="total-row">
                        <td colspan="6"><strong>TOTAL</strong></td>
                        <td>' . $this->formatCurrency($total_earnings) . '</td>
                        <td>' . $this->formatCurrency($total_deductions) . '</td>
                        <td>' . $this->formatCurrency($total_net) . '</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="footer">
                <p>This is an automatically generated report. For queries, please contact HR.</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate Attendance Report PDF
     */
    public function generateAttendanceReport($data = [], $filters = []) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        $html = $this->generateAttendanceReportHTML($data, $filters);
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'landscape');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate Attendance Report HTML
     */
    private function generateAttendanceReportHTML($data, $filters) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $start_date = $filters['start_date'] ?? date('Y-m-01');
        $end_date = $filters['end_date'] ?? date('Y-m-t');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Attendance Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 15px; font-size: 11px; }
                .header { text-align: center; margin-bottom: 15px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 18px; }
                .header p { margin: 2px 0; font-size: 10px; color: #666; }
                .filter-info { background: #f8f9fa; padding: 8px; margin-bottom: 15px; border-radius: 4px; font-size: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #ddd; padding: 6px; text-align: center; }
                th { background-color: #0d6efd; color: white; font-weight: bold; }
                td:first-child, th:first-child { text-align: left; }
                .present { color: #198754; font-weight: bold; }
                .absent { color: #dc3545; font-weight: bold; }
                .total-row { background-color: #f8f9fa; font-weight: bold; }
                .footer { margin-top: 15px; text-align: center; color: #666; font-size: 9px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <p>Attendance Report</p>
            </div>
            
            <div class="filter-info">
                <p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
                <p><strong>Generated on:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Employee Name</th>
                        <th>Employee ID</th>
                        <th>Department</th>
                        <th>Present Days</th>
                        <th>Absent Days</th>
                        <th>Leave Days</th>
                        <th>Working Days</th>
                        <th>Attendance %</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($data as $row) {
            $present = intval($row['present_days'] ?? 0);
            $absent = intval($row['absent_days'] ?? 0);
            $leave = intval($row['leave_days'] ?? 0);
            $working = $present + $absent + $leave;
            $percentage = $working > 0 ? ($present / $working) * 100 : 0;
            
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($row['name'] ?? '') . '</td>
                        <td>' . htmlspecialchars($row['employee_id'] ?? '') . '</td>
                        <td>' . htmlspecialchars($row['department'] ?? '') . '</td>
                        <td class="present">' . $present . '</td>
                        <td class="absent">' . $absent . '</td>
                        <td>' . $leave . '</td>
                        <td>' . $working . '</td>
                        <td>' . number_format($percentage, 2) . '%</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p>This is an automatically generated report. For queries, please contact HR.</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate Leave Report PDF
     */
    public function generateLeaveReport($data = [], $filters = []) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        $html = $this->generateLeaveReportHTML($data, $filters);
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'landscape');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate Leave Report HTML
     */
    private function generateLeaveReportHTML($data, $filters) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $start_date = $filters['start_date'] ?? date('Y-m-01');
        $end_date = $filters['end_date'] ?? date('Y-m-t');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Leave Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 15px; font-size: 11px; }
                .header { text-align: center; margin-bottom: 15px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 18px; }
                .header p { margin: 2px 0; font-size: 10px; color: #666; }
                .filter-info { background: #f8f9fa; padding: 8px; margin-bottom: 15px; border-radius: 4px; font-size: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #ddd; padding: 6px; text-align: center; }
                th { background-color: #0d6efd; color: white; font-weight: bold; }
                td:first-child, th:first-child { text-align: left; }
                .approved { color: #198754; }
                .rejected { color: #dc3545; }
                .pending { color: #ffc107; }
                .total-row { background-color: #f8f9fa; font-weight: bold; }
                .footer { margin-top: 15px; text-align: center; color: #666; font-size: 9px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <p>Leave Analysis Report</p>
            </div>
            
            <div class="filter-info">
                <p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
                <p><strong>Generated on:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Leave Type</th>
                        <th>Total Requests</th>
                        <th class="approved">Approved</th>
                        <th class="rejected">Rejected</th>
                        <th class="pending">Pending</th>
                        <th>Approval Rate</th>
                    </tr>
                </thead>
                <tbody>';
        
        $total_requests = 0;
        $total_approved = 0;
        
        foreach ($data as $row) {
            $total = intval($row['total_requests'] ?? 0);
            $approved = intval($row['approved'] ?? 0);
            $rejected = intval($row['rejected'] ?? 0);
            $pending = intval($row['pending'] ?? 0);
            $rate = $total > 0 ? ($approved / $total) * 100 : 0;
            
            $total_requests += $total;
            $total_approved += $approved;
            
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($row['leave_type'] ?? '') . '</td>
                        <td>' . $total . '</td>
                        <td class="approved">' . $approved . '</td>
                        <td class="rejected">' . $rejected . '</td>
                        <td class="pending">' . $pending . '</td>
                        <td>' . number_format($rate, 2) . '%</td>
                    </tr>';
        }
        
        $overall_rate = $total_requests > 0 ? ($total_approved / $total_requests) * 100 : 0;
        
        $html .= '
                    <tr class="total-row">
                        <td><strong>TOTAL</strong></td>
                        <td>' . $total_requests . '</td>
                        <td class="approved">' . $total_approved . '</td>
                        <td colspan="2"></td>
                        <td>' . number_format($overall_rate, 2) . '%</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="footer">
                <p>This is an automatically generated report. For queries, please contact HR.</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate Department Analysis PDF
     */
    public function generateDepartmentAnalysis($data = [], $filters = []) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        $html = $this->generateDepartmentAnalysisHTML($data, $filters);
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate Department Analysis HTML
     */
    private function generateDepartmentAnalysisHTML($data, $filters) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $start_date = $filters['start_date'] ?? date('Y-m-01');
        $end_date = $filters['end_date'] ?? date('Y-m-t');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Department Analysis</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 15px; font-size: 12px; }
                .header { text-align: center; margin-bottom: 15px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 18px; }
                .header p { margin: 2px 0; font-size: 10px; color: #666; }
                .filter-info { background: #f8f9fa; padding: 10px; margin-bottom: 15px; border-radius: 4px; font-size: 10px; }
                .department-section { margin-bottom: 20px; page-break-inside: avoid; }
                .dept-name { background: #0d6efd; color: white; padding: 8px; font-weight: bold; border-radius: 4px; }
                .dept-stats { background: #f8f9fa; padding: 10px; margin: 8px 0; border-left: 4px solid #0d6efd; }
                .stat-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 5px 0; }
                .stat-item { padding: 5px; }
                .stat-label { font-weight: bold; color: #495057; }
                .stat-value { color: #0d6efd; font-weight: bold; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #ddd; padding: 6px; text-align: right; }
                th { background-color: #f8f9fa; font-weight: bold; }
                td:first-child, th:first-child { text-align: left; }
                .footer { margin-top: 15px; text-align: center; color: #666; font-size: 9px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <p>Department-wise Analysis Report</p>
            </div>
            
            <div class="filter-info">
                <p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
                <p><strong>Generated on:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>';
        
        foreach ($data as $dept) {
            $html .= '
            <div class="department-section">
                <div class="dept-name">' . htmlspecialchars($dept['department'] ?? 'N/A') . '</div>
                <div class="dept-stats">
                    <div class="stat-row">
                        <div class="stat-item">
                            <div class="stat-label">Employee Count:</div>
                            <div class="stat-value">' . intval($dept['employee_count'] ?? 0) . '</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">Average Salary:</div>
                            <div class="stat-value">' . $this->formatCurrency($dept['avg_salary'] ?? 0) . '</div>
                        </div>
                    </div>
                    <div class="stat-row">
                        <div class="stat-item">
                            <div class="stat-label">Total Salary:</div>
                            <div class="stat-value">' . $this->formatCurrency($dept['total_salary'] ?? 0) . '</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">% of Total Payroll:</div>
                            <div class="stat-value">' . number_format($dept['percentage_of_payroll'] ?? 0, 2) . '%</div>
                        </div>
                    </div>
                </div>
            </div>';
        }
        
        $html .= '
            <div class="footer">
                <p>This is an automatically generated report. For queries, please contact Finance/HR.</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate Audit Log PDF
     */
    public function generateAuditLogReport($data = [], $filters = []) {
        if (!$this->isAvailable) {
            throw new Exception('PDF generation is not available.');
        }
        
        $html = $this->generateAuditLogReportHTML($data, $filters);
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'landscape');
        $this->dompdf->render();
        
        return $this->dompdf;
    }
    
    /**
     * Generate Audit Log Report HTML
     */
    private function generateAuditLogReportHTML($data, $filters) {
        $company_name = getCompanySetting('company_name', 'Your Company Name');
        $start_date = $filters['start_date'] ?? date('Y-m-01');
        $end_date = $filters['end_date'] ?? date('Y-m-t');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Audit Log Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 15px; font-size: 10px; }
                .header { text-align: center; margin-bottom: 15px; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
                .header h1 { color: #0d6efd; margin: 0; font-size: 18px; }
                .header p { margin: 2px 0; font-size: 10px; color: #666; }
                .filter-info { background: #f8f9fa; padding: 8px; margin-bottom: 15px; border-radius: 4px; font-size: 9px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #ddd; padding: 4px; }
                th { background-color: #0d6efd; color: white; font-weight: bold; font-size: 9px; }
                .footer { margin-top: 15px; text-align: center; color: #666; font-size: 8px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . htmlspecialchars($company_name) . '</h1>
                <p>System Audit Log Report</p>
            </div>
            
            <div class="filter-info">
                <p><strong>Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
                <p><strong>Generated on:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity Type</th>
                        <th>Entity ID</th>
                        <th>Changes</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($data as $log) {
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($log['timestamp'] ?? '') . '</td>
                        <td>' . htmlspecialchars($log['username'] ?? '') . '</td>
                        <td>' . htmlspecialchars($log['action'] ?? '') . '</td>
                        <td>' . htmlspecialchars($log['entity_type'] ?? '') . '</td>
                        <td>' . htmlspecialchars($log['entity_id'] ?? '') . '</td>
                        <td style="word-break: break-word; word-wrap: break-word;">' . htmlspecialchars(substr($log['changes'] ?? '', 0, 100)) . '</td>
                        <td>' . htmlspecialchars($log['ip_address'] ?? '') . '</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p>This is an automatically generated audit report. Total Records: ' . count($data) . '</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
}
