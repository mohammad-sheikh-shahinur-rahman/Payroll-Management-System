<?php
/**
 * Employee Registration Page
 * Allows new employees to create an account in the system
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once 'includes/security.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] == 'admin' ? 'admin/dashboard.php' : 'employee/dashboard.php'));
    exit();
}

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
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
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
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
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
    
    // Check if email already exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email already exists.";
        }
    } catch(PDOException $e) {
        $errors[] = "Error checking email: " . $e->getMessage();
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
            $upload_dir = 'uploads/photos/';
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
            $pdo->beginTransaction();
            
            // Insert employee
            $stmt = $pdo->prepare("
                INSERT INTO employees (employee_id, first_name, last_name, email, phone, address, 
                                     department, position, hire_date, salary, photo, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            
            $stmt->execute([
                $employee_id, $first_name, $last_name, $email, $phone, $address,
                $department, $position, $hire_date, $salary, $photo
            ]);
            
            $employee_db_id = $pdo->lastInsertId();
            
            // Create user account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, role, employee_id) 
                VALUES (?, ?, 'employee', ?)
            ");
            $stmt->execute([$employee_id, $hashed_password, $employee_db_id]);
            
            $pdo->commit();
            
            $message = "Registration successful! You can now login with your Employee ID and password.";
            
            // Clear form data
            $_POST = array();
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Error during registration: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Registration - Payroll System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .registration-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-8 col-lg-6">
                <div class="registration-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-plus text-primary" style="font-size: 3rem;"></i>
                        <h2 class="mt-3 mb-2">Employee Registration</h2>
                        <p class="text-muted">Create your account to access the payroll system</p>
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
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee ID *</label>
                                <input type="text" class="form-control" id="employee_id" name="employee_id" 
                                       value="<?php echo isset($_POST['employee_id']) ? escapeOutput($_POST['employee_id']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please enter employee ID.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo isset($_POST['first_name']) ? escapeOutput($_POST['first_name']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please enter first name.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo isset($_POST['last_name']) ? escapeOutput($_POST['last_name']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please enter last name.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? escapeOutput($_POST['email']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? escapeOutput($_POST['phone']) : ''; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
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
                                <div class="invalid-feedback">Please select department.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="position" class="form-label">Position *</label>
                                <input type="text" class="form-control" id="position" name="position" 
                                       value="<?php echo isset($_POST['position']) ? escapeOutput($_POST['position']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please enter position.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="hire_date" class="form-label">Hire Date *</label>
                                <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                       value="<?php echo isset($_POST['hire_date']) ? $_POST['hire_date'] : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please select hire date.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="salary" class="form-label">Basic Salary</label>
                                <input type="number" step="0.01" class="form-control" id="salary" name="salary" 
                                       value="<?php echo isset($_POST['salary']) ? escapeOutput($_POST['salary']) : ''; ?>">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? escapeOutput($_POST['address']) : ''; ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="invalid-feedback">Please enter password.</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div class="invalid-feedback">Please confirm password.</div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="photo" class="form-label">Profile Photo</label>
                                <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                                <div class="form-text">Max size: 5MB. Allowed formats: JPG, PNG, GIF</div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-person-plus me-2"></i>Register
                            </button>
                        </div>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <p class="mb-0">Already have an account? <a href="login.php" class="text-decoration-none">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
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
    </script>
</body>
</html>
