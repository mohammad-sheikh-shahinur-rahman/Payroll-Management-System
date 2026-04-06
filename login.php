<?php
require_once 'includes/security.php';
require_once 'includes/db.php';

// Redirect if already logged in
if (isAuthenticated()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: employee/dashboard.php');
    }
    exit();
}

$error = '';
$timeout = isset($_GET['timeout']) ? true : false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Check for login attempts
        $loginCheck = checkLoginAttempts($username);
        if ($loginCheck['blocked']) {
            $minutes = ceil($loginCheck['time_remaining'] / 60);
            $error = "Too many failed login attempts. Please try again in {$minutes} minutes.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user && verifyPassword($password, $user['password'])) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['employee_id'] = $user['employee_id'];
                    $_SESSION['login_time'] = time();
                    
                    // Update last login time
                    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    // Log successful login
                    logSecurityEvent('Login', 'User logged in successfully');
                    
                    // Redirect based on role
                    if ($user['role'] == 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: employee/dashboard.php');
                    }
                    exit();
                } else {
                    // Log failed login attempt
                    logSecurityEvent('Login Failed', "Failed login attempt for username: {$username}");
                    $error = 'Invalid username or password.';
                }
            } catch(PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'Login failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Payroll Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-lg">
                    <div class="card-header text-center py-4">
                        <h3 class="mb-0">
                            <i class="bi bi-cash-coin text-primary me-2"></i>
                            Payroll System
                        </h3>
                        <p class="text-muted mb-0">Sign in to your account</p>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if ($timeout): ?>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                <i class="bi bi-clock me-2"></i>
                                Your session has expired. Please log in again.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?php echo escapeOutput($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="_token" value="<?php echo generateCSRFToken(); ?>">
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="bi bi-person me-1"></i>Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo isset($_POST['username']) ? escapeOutput($_POST['username']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">
                                    Please enter your username.
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">
                                    <i class="bi bi-lock me-1"></i>Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="invalid-feedback">
                                    Please enter your password.
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                                </button>
                            </div>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="text-center">
                            <small class="text-muted">
                                <strong>Demo Credentials:</strong><br>
                                <strong>Admin:</strong> admin / admin123<br>
                                <strong>Employee:</strong> EMP001 / emp123
                            </small>
                        </div>
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">New employee? <a href="register.php" class="text-decoration-none">Register here</a></p>
                            <p class="mt-2">
                                <a href="pwa-install.php" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-phone me-1"></i>Install Mobile App
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <small class="text-muted d-block mb-2">
                        &copy; <?php echo date('Y'); ?> Payroll Management System. All rights reserved.
                    </small>
                    <small class="text-muted d-block">
                        Developed by <strong>Mohammad Sheikh Shahinur Rahman</strong> | 
                        <a href="https://shahinurrahman.com/" target="_blank" style="color: #6c757d; text-decoration: none;">
                            <i class="bi bi-globe"></i> shahinurrahman.com
                        </a>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Form validation script -->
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
