<?php
require_once '../includes/security.php';
requireAdmin();
$page_title = "Add Employee";
require_once '../includes/header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    // Validate and sanitize input
    $employee_id = sanitizeInput($_POST['employee_id']);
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
    
    if (empty($employee_id)) {
        $errors[] = "Employee ID is required.";
    }
    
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
    
    // Check if employee ID already exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_id = ?");
        $stmt->execute([$employee_id]);
        if ($stmt->fetch()) {
            $errors[] = "Employee ID already exists.";
        }
    } catch(PDOException $e) {
        $errors[] = "Error checking employee ID: " . $e->getMessage();
    }
    
    // Handle file upload
    $photo = '';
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
            $photo = $employee_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $photo;
            
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $errors[] = "Error uploading file.";
            }
        }
    }
    
    // If no errors, insert employee
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO employees (employee_id, first_name, last_name, email, phone, address, 
                                     department, position, hire_date, salary, photo, bank_account, tax_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $employee_id, $first_name, $last_name, $email, $phone, $address,
                $department, $position, $hire_date, $salary, $photo, $bank_account, $tax_id, $status
            ]);
            
            $employee_db_id = $pdo->lastInsertId();
            
            // Create user account for employee
            $default_password = password_hash('emp123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, role, employee_id) 
                VALUES (?, ?, 'employee', ?)
            ");
            $stmt->execute([$employee_id, $default_password, $employee_db_id]);
            
            $message = "Employee added successfully! Default password is 'emp123'";
            logSecurityEvent('Add Employee', "Added employee: $name ($employee_id)");
            
            // Clear form data
            $_POST = array();
            
        } catch(PDOException $e) {
            $error = "Error adding employee: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-plus me-2"></i>Add New Employee</h2>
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

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-person me-2"></i>
            Employee Information
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
            <div class="row">
                <!-- Basic Information -->
                <div class="col-md-6">
                    <h6 class="mb-3 text-primary">Basic Information</h6>
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Employee ID *</label>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" 
                               value="<?php echo isset($_POST['employee_id']) ? escapeOutput($_POST['employee_id']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter employee ID.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo isset($_POST['first_name']) ? escapeOutput($_POST['first_name']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter first name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo isset($_POST['last_name']) ? escapeOutput($_POST['last_name']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter last name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? escapeOutput($_POST['email']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter a valid email address.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="position" class="form-label">Position *</label>
                        <input type="text" class="form-control" id="position" name="position" 
                               value="<?php echo isset($_POST['position']) ? escapeOutput($_POST['position']) : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter position.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="department" class="form-label">Department *</label>
                        <select class="form-select" id="department" name="department" required>
                            <option value="">Select Department</option>
                            <option value="IT" <?php echo (isset($_POST['department']) && $_POST['department'] == 'IT') ? 'selected' : ''; ?>>IT</option>
                            <option value="Human Resources" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Human Resources') ? 'selected' : ''; ?>>Human Resources</option>
                            <option value="Finance" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Finance') ? 'selected' : ''; ?>>Finance</option>
                            <option value="Marketing" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Marketing') ? 'selected' : ''; ?>>Marketing</option>
                            <option value="Sales" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Sales') ? 'selected' : ''; ?>>Sales</option>
                            <option value="Operations" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Operations') ? 'selected' : ''; ?>>Operations</option>
                        </select>
                        <div class="invalid-feedback">
                            Please select department.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hire_date" class="form-label">Hire Date *</label>
                        <input type="date" class="form-control" id="hire_date" name="hire_date" 
                               value="<?php echo isset($_POST['hire_date']) ? $_POST['hire_date'] : ''; ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please select hire date.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="salary" class="form-label">Basic Salary</label>
                        <input type="number" step="0.01" class="form-control" id="salary" name="salary" 
                               value="<?php echo isset($_POST['salary']) ? escapeOutput($_POST['salary']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter basic salary.
                        </div>
                    </div>
                </div>
                
                <!-- Contact & Additional Information -->
                <div class="col-md-6">
                    <h6 class="mb-3 text-primary">Contact & Additional Information</h6>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo isset($_POST['phone']) ? escapeOutput($_POST['phone']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? escapeOutput($_POST['address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bank_account" class="form-label">Bank Account Number</label>
                        <input type="text" class="form-control" id="bank_account" name="bank_account" 
                               value="<?php echo isset($_POST['bank_account']) ? escapeOutput($_POST['bank_account']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="tax_id" class="form-label">Tax ID</label>
                        <input type="text" class="form-control" id="tax_id" name="tax_id" 
                               value="<?php echo isset($_POST['tax_id']) ? escapeOutput($_POST['tax_id']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="photo" class="form-label">Employee Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                        <div class="form-text">Max size: 5MB. Allowed formats: JPG, PNG, GIF</div>
                        <div id="photoPreview" class="mt-2" style="display: none;">
                            <img src="" alt="Preview" class="img-thumbnail" style="max-width: 150px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="d-flex justify-content-between">
                <button type="reset" class="btn btn-secondary">
                    <i class="bi bi-arrow-clockwise me-2"></i>Reset Form
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-2"></i>Add Employee
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Photo preview
document.getElementById('photo').addEventListener('change', function() {
    var file = this.files[0];
    var preview = document.getElementById('photoPreview');
    var img = preview.querySelector('img');
    
    if (file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
