<?php
/**
 * Main Header Template
 * Displays navigation and page layout for authenticated users
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

// Check if user is logged in
requireAuth();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management System</title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#0d6efd">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Payroll">
    <meta name="msapplication-TileColor" content="#0d6efd">
    <meta name="msapplication-config" content="/browserconfig.xml">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/manifest.json">
    
    <!-- Apple Touch Icons -->
    <link rel="apple-touch-icon" href="/assets/icons/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/assets/icons/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/icon-192x192.png">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/icon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/icon-16x16.png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo isset($page_title) ? '../assets/css/style.css' : 'assets/css/style.css'; ?>" rel="stylesheet">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- PWA Script -->
    <script src="<?php echo isset($page_title) ? '../assets/js/pwa.js' : 'assets/js/pwa.js'; ?>"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-cash-coin me-2"></i>
                Payroll System
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($user_role == 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/employees.php">
                                <i class="bi bi-people me-1"></i>Employees
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/salaries.php">
                                <i class="bi bi-cash-stack me-1"></i>Salaries
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/attendance.php">
                                <i class="bi bi-clock me-1"></i>Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/leave-management.php">
                                <i class="bi bi-calendar-event me-1"></i>Leave
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/generate-slip.php">
                                <i class="bi bi-file-earmark-text me-1"></i>Generate Slips
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/reports.php">
                                <i class="bi bi-graph-up me-1"></i>Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/company-settings.php">
                                <i class="bi bi-gear me-1"></i>Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/db-status.php">
                                <i class="bi bi-database me-1"></i>DB Status
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/pwa-settings.php">
                                <i class="bi bi-phone me-1"></i>PWA Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/notifications.php">
                                <i class="bi bi-bell me-1"></i>Notifications
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../employee/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../employee/view-slip.php">
                                <i class="bi bi-file-earmark-text me-1"></i>My Salary Slips
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo escapeOutput($username); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <div class="container-fluid mt-4">
        <div class="row">
            <?php if ($user_role == 'admin'): ?>
                <!-- Admin Sidebar -->
                <div class="col-md-3 col-lg-2">
                    <div class="list-group">
                        <a href="../admin/dashboard.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                        <a href="../admin/employees.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-people me-2"></i>Employee Management
                        </a>
                        <a href="../admin/salaries.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-cash-stack me-2"></i>Salary Management
                        </a>
                        <a href="../admin/attendance.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-clock me-2"></i>Attendance Management
                        </a>
                        <a href="../admin/leave-management.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-calendar-event me-2"></i>Leave Management
                        </a>
                        <a href="../admin/generate-slip.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-file-earmark-text me-2"></i>Generate Salary Slips
                        </a>
                        <a href="../admin/view-slips.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-file-earmark-text me-2"></i>View Salary Slips
                        </a>
                        <a href="../admin/add-leave-request.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-calendar-plus me-2"></i>Add Leave Request
                        </a>
                        <a href="../admin/reports.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-graph-up me-2"></i>Reports & Analytics
                        </a>
                        <a href="../admin/company-settings.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-gear me-2"></i>Company Settings
                        </a>
                        <a href="../admin/backup-system.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-database me-2"></i>Backup System
                        </a>
                        <a href="../admin/audit-log.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-journal-text me-2"></i>Audit Log
                        </a>
                        <a href="../admin/system-status.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-speedometer2 me-2"></i>System Status
                        </a>
                        <a href="../admin/pwa-settings.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-phone me-2"></i>PWA Settings
                        </a>
                    </div>
                </div>
                <div class="col-md-9 col-lg-10">
            <?php else: ?>
                <div class="col-12">
            <?php endif; ?>
