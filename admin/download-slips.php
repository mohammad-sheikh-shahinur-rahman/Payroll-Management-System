<?php
/**
 * Download Payslips Page
 * Bulk download salary slips with filtering and ZIP export
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once '../includes/security.php';
requireAdmin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$page_title = "Download Payslips";
require_once '../includes/header.php';

$message = '';
$error = '';

// Handle bulk download request
if ($_POST && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'download_bulk') {
            $slip_ids = $_POST['slip_ids'] ?? [];
            
            if (empty($slip_ids)) {
                $error = "Please select at least one payslip.";
            } else {
                // Create zip file with multiple payslips
                require_once '../includes/PDFGenerator.php';
                
                $pdfGenerator = new PDFGenerator();
                if (!$pdfGenerator->isAvailable()) {
                    throw new Exception('PDF generation is not available.');
                }
                
                $zip_filename = 'payslips_' . date('Y-m-d_His') . '.zip';
                $zip_path = '../temp/' . $zip_filename;
                
                // Create zip file
                $zip = new ZipArchive();
                if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                    foreach ($slip_ids as $slip_id) {
                        $slip_id = sanitizeInput($slip_id);
                        
                        // Get slip data
                        $stmt = $pdo->prepare("
                            SELECT ss.slip_id, ss.generated_at,
                                   CONCAT(e.first_name, ' ', e.last_name) as name,
                                   e.employee_id, e.department, e.designation, e.joining_date, e.bank_account,
                                   s.*
                            FROM salary_slips ss
                            JOIN employees e ON ss.employee_id = e.id
                            JOIN salaries s ON ss.salary_id = s.id
                            WHERE ss.slip_id = ?
                        ");
                        $stmt->execute([$slip_id]);
                        $slip = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($slip) {
                            // Generate PDF
                            try {
                                $pdfGenerator->generateSalarySlip($slip_id);
                                $pdf_content = $pdfGenerator->dompdf->output();
                                $zip->addFromString($slip_id . '.pdf', $pdf_content);
                            } catch (Exception $e) {
                                error_log("Error generating PDF for slip $slip_id: " . $e->getMessage());
                            }
                        }
                    }
                    
                    $zip->close();
                    
                    // Download zip file
                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
                    header('Content-Length: ' . filesize($zip_path));
                    readfile($zip_path);
                    
                    // Clean up
                    unlink($zip_path);
                    exit();
                } else {
                    $error = "Failed to create zip file.";
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
        error_log("Payslip download error: " . $e->getMessage());
    }
}

// Get filters
$month_filter = $_GET['month'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');
$employee_filter = $_GET['employee'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($month_filter) {
    $where_conditions[] = "s.month = ?";
    $params[] = $month_filter;
}

if ($year_filter) {
    $where_conditions[] = "s.year = ?";
    $params[] = $year_filter;
}

if ($employee_filter) {
    $where_conditions[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)";
    $params[] = "%$employee_filter%";
    $params[] = "%$employee_filter%";
    $params[] = "%$employee_filter%";
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get salary slips
try {
    $sql = "
        SELECT ss.slip_id, ss.generated_at,
               CONCAT(e.first_name, ' ', e.last_name) as employee_name,
               e.employee_id,
               s.month, s.year,
               s.basic_salary, s.net_salary
        FROM salary_slips ss
        JOIN employees e ON ss.employee_id = e.id
        JOIN salaries s ON ss.salary_id = s.id
        $where_clause
        ORDER BY ss.generated_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $slips = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error loading slips: " . $e->getMessage();
    $slips = [];
}

// Get employees for filter
try {
    $stmt = $pdo->query("SELECT DISTINCT CONCAT(first_name, ' ', last_name) as name, employee_id FROM employees WHERE status = 'active' ORDER BY first_name");
    $employees = $stmt->fetchAll();
} catch(PDOException $e) {
    $employees = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-download me-2"></i>Download Payslips</h2>
    <a href="view-slips.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Slips
    </a>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Card -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-funnel me-2"></i>Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="month_filter" class="form-label">Month</label>
                <select class="form-select" id="month_filter" name="month">
                    <option value="">All Months</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $month_filter == $i ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="year_filter" class="form-label">Year</label>
                <select class="form-select" id="year_filter" name="year">
                    <?php $current_year = date('Y'); ?>
                    <?php for ($y = $current_year; $y >= $current_year - 5; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $year_filter == $y ? 'selected' : ''; ?>>
                            <?php echo $y; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="employee_filter" class="form-label">Employee</label>
                <input type="text" class="form-control" id="employee_filter" name="employee" 
                       placeholder="Name or ID" value="<?php echo htmlspecialchars($employee_filter); ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-2"></i>Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Payslips List -->
<div class="card">
    <div class="card-header bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-list me-2"></i>Available Payslips
                <span class="badge bg-primary ms-2"><?php echo count($slips); ?></span>
            </h5>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAll()">
                    <i class="bi bi-check-all me-1"></i>Select All
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deselectAll()">
                    <i class="bi bi-x-circle me-1"></i>Deselect
                </button>
                <button type="button" class="btn btn-sm btn-success" onclick="downloadSelected()" id="downloadBtn" disabled>
                    <i class="bi bi-download me-1"></i>Download Selected
                </button>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <form id="downloadForm" method="POST">
            <input type="hidden" name="action" value="download_bulk">
            
            <?php if (empty($slips)): ?>
                <div class="alert alert-info m-3">
                    <i class="bi bi-info-circle me-2"></i>
                    No payslips found matching your criteria.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th width="50" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllCheckbox" 
                                           onclick="toggleSelectAll(this)">
                                </th>
                                <th>Employee</th>
                                <th>Slip ID</th>
                                <th>Month/Year</th>
                                <th>Basic Salary</th>
                                <th>Net Salary</th>
                                <th>Generated</th>
                                <th class="text-center">Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($slips as $slip): ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input slip-checkbox" 
                                               name="slip_ids[]" value="<?php echo htmlspecialchars($slip['slip_id']); ?>"
                                               onchange="updateDownloadButton()">
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($slip['employee_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($slip['employee_id']); ?></small>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($slip['slip_id']); ?></code>
                                    </td>
                                    <td>
                                        <?php echo date('F Y', mktime(0, 0, 0, $slip['month'], 1, $slip['year'])); ?>
                                    </td>
                                    <td>
                                        $<?php echo number_format($slip['basic_salary'], 2); ?>
                                    </td>
                                    <td>
                                        <strong class="text-success">$<?php echo number_format($slip['net_salary'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y', strtotime($slip['generated_at'])); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <a href="../pdf/generate.php?type=slip&slip_id=<?php echo urlencode($slip['slip_id']); ?>&download=1" 
                                           class="btn btn-sm btn-success" title="Download PDF (A4)">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function selectAll() {
    document.querySelectorAll('.slip-checkbox').forEach(checkbox => {
        checkbox.checked = true;
    });
    updateDownloadButton();
}

function deselectAll() {
    document.querySelectorAll('.slip-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    updateDownloadButton();
}

function toggleSelectAll(elem) {
    document.querySelectorAll('.slip-checkbox').forEach(checkbox => {
        checkbox.checked = elem.checked;
    });
    updateDownloadButton();
}

function updateDownloadButton() {
    const checked = document.querySelectorAll('.slip-checkbox:checked').length;
    const downloadBtn = document.getElementById('downloadBtn');
    downloadBtn.disabled = checked === 0;
    downloadBtn.textContent = checked > 0 
        ? '📥 Download ' + checked + ' Selected' 
        : '📥 Download Selected';
}

function downloadSelected() {
    const checked = document.querySelectorAll('.slip-checkbox:checked').length;
    if (checked === 0) {
        alert('Please select at least one payslip.');
        return;
    }
    
    if (confirm('Download ' + checked + ' payslips as ZIP file?')) {
        document.getElementById('downloadForm').submit();
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
