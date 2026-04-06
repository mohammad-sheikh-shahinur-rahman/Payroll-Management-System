<?php
/**
 * Payroll Management System - Home/Redirect Page
 * Redirects authenticated users to their dashboard
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

session_start();

// Redirect based on session status
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] == 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: employee/dashboard.php');
    }
} else {
    header('Location: login.php');
}
exit();
?>
