<?php
/**
 * User Logout Handler
 * Destroys user session and redirects to login page
 *
 * Version: 2.0
 * Developed by: Mohammad Sheikh Shahinur Rahman
 * Website: https://shahinurrahman.com/
 * Email: info@shahinurrahman.com
 */

require_once 'includes/security.php';
require_once 'includes/db.php';

// Log audit trail before destroying session
if (isset($_SESSION['user_id'])) {
    logSecurityEvent('Logout', 'User logged out successfully');
}

// Destroy session
session_destroy();

// Clear all session variables
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect to login page
header('Location: login.php');
exit();
?>
