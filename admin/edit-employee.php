<?php
require_once '../includes/security.php';
requireAdmin();
$page_title = "Edit Employee";
require_once '../includes/header.php';

$message = '';
$error = '';

// Get employee ID from URL
$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$employee_id) {
    header('Location: employees.php');
    exit();
}

// Get employee data
try {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        header('Location: employees.php');
        exit();
    }
} catch(PDOException $e) {
    $error = "Error loading employee: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    // Validate and sanitize input
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name = sanitizeInput($_POST['last_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $department = sanitizeInput($_POST['department']);
    $position = sanitizeInput($_POST['position']);
    $hire_date = sanitizeInput($_POST['hire_date']);
    $salary = sanitizeInput($_POST['salary']);
    $bank_account = sanitizeInput($_POST['bank_account']);
    $tax_id = sanitizeInput($_POST['tax_id']);
    $status = sanitizeInput($_POST['status']);
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) {
        $errors[] = "First name is required.";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    }
    
    if (empty($department)) {
        $errors[] = "Department is required.";
    }
    
    if (empty($position)) {
        $errors[] = "Position is required.";
    }
    
    if (empty($hire_date)) {
        $errors[] = "Hire date is required.";
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    
    // Handle file upload
    $photo = $employee['photo']; // Keep existing photo by default
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['photo']['type'], $allowed_types)) {
            $errors[] = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
        }
        
        if ($_FILES['photo']['size'] > $max_size) {
            $errors[] = "File size too large. Maximum size is 5MB.";
        }
        
        if (empty($errors)) {
            $upload_dir = '../uploads/photos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_photo = $employee['employee_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_photo;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                // Delete old photo if exists
                if (!empty($employee['photo']) && file_exists($upload_dir . $employee['photo'])) {
                    unlink($upload_dir . $employee['photo']);
                }
                $photo = $new_photo;
            } else {
                $errors[] = "Error uploading file.";
            }
        }
    }
    
    // If no errors, update employee
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE employees 
                SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, 
                    department = ?, position = ?, hire_date = ?, salary = ?, 
                    bank_account = ?, tax_id = ?, photo = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $first_name, $last_name, $email, $phone, $address,
                $department, $position, $hire_date, $salary, 
                $bank_account, $tax_id, $photo, $status, $employee_id
            ]);
            
            $message = "Employee updated successfully.";
            logSecurityEvent('Update Employee', "Updated employee: $name (ID: $employee_id)");
            
            // Refresh employee data
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
            $stmt->execute([$employee_id]);
            $employee = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = "Error updating employee: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-gear me-2"></i>Edit Employee</h2>
    <a href="employees.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to Employees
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

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-person me-2"></i>Employee Information
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id" class="form-label">Employee ID</label>
                            <input type="text" class="form-control" id="employee_id" value="<?= htmlspecialchars($employee['employee_id']) ?>" readonly>
                            <div class="form-text">Employee ID cannot be changed</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($employee['first_name']) ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($employee['last_name']) ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($employee['email']) ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="position" class="form-label">Position *</label>
                            <input type="text" class="form-control" id="position" name="position" value="<?= htmlspecialchars($employee['position']) ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department *</label>
                            <select class="form-select" id="department" name="department" required>
                                <option value="">Select Department</option>
                                <option value="IT" <?= $employee['department'] == 'IT' ? 'selected' : '' ?>>IT</option>
                                <option value="Human Resources" <?= $employee['department'] == 'Human Resources' ? 'selected' : '' ?>>Human Resources</option>
                                <option value="Finance" <?= $employee['department'] == 'Finance' ? 'selected' : '' ?>>Finance</option>
                                <option value="Marketing" <?= $employee['department'] == 'Marketing' ? 'selected' : '' ?>>Marketing</option>
                                <option value="Sales" <?= $employee['department'] == 'Sales' ? 'selected' : '' ?>>Sales</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="hire_date" class="form-label">Hire Date *</label>
                            <input type="date" class="form-control" id="hire_date" name="hire_date" value="<?= $employee['hire_date'] ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="salary" class="form-label">Basic Salary</label>
                            <input type="number" step="0.01" class="form-control" id="salary" name="salary" value="<?= htmlspecialchars($employee['salary']) ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?= $employee['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $employee['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($employee['phone']) ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= htmlspecialchars($employee['address']) ?></textarea>
                        </div>
                        

                        
                        <div class="col-md-6 mb-3">
                            <label for="bank_account" class="form-label">Bank Account Number</label>
                            <input type="text" class="form-control" id="bank_account" name="bank_account" value="<?= htmlspecialchars($employee['bank_account']) ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="tax_id" class="form-label">Tax ID</label>
                            <input type="text" class="form-control" id="tax_id" name="tax_id" value="<?= htmlspecialchars($employee['tax_id']) ?>">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="photo" class="form-label">Employee Photo</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                            <div class="form-text">Leave empty to keep current photo. Max size: 5MB</div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Update Employee
                        </button>
                        <a href="employees.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-image me-2"></i>Current Photo
                </h5>
            </div>
            <div class="card-body text-center">
                <?php if (!empty($employee['photo']) && file_exists('../uploads/photos/' . $employee['photo'])): ?>
                    <img src="../uploads/photos/<?= htmlspecialchars($employee['photo']) ?>" 
                         alt="Employee Photo" class="img-fluid rounded" style="max-width: 200px;">
                <?php else: ?>
                    <div class="bg-light rounded p-4">
                        <i class="bi bi-person text-muted" style="font-size: 4rem;"></i>
                        <p class="text-muted mt-2">No photo available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-info-circle me-2"></i>Employee Details
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Employee ID:</strong><br>
                    <span class="text-muted"><?= htmlspecialchars($employee['employee_id']) ?></span>
                </div>
                <div class="mb-2">
                    <strong>Name:</strong><br>
                    <span class="text-muted"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></span>
                </div>
                <div class="mb-2">
                    <strong>Department:</strong><br>
                    <span class="text-muted"><?= htmlspecialchars($employee['department']) ?></span>
                </div>
                <div class="mb-2">
                    <strong>Position:</strong><br>
                    <span class="text-muted"><?= htmlspecialchars($employee['position']) ?></span>
                </div>
                <div class="mb-2">
                    <strong>Status:</strong><br>
                    <span class="badge <?= $employee['status'] == 'active' ? 'bg-success' : 'bg-danger' ?>">
                        <?= ucfirst($employee['status']) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
