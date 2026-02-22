<?php
// Admin logout
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

// Log logout activity if admin is logged in
if (isset($_SESSION['admin_id'])) {
    logAdminActivity($_SESSION['admin_id'], 'logout');
    
    // Clear remember token if exists
    if (isset($_COOKIE['admin_remember_token'])) {
        $stmt = $pdo->prepare("UPDATE admin_users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        setcookie('admin_remember_token', '', time() - 3600, '/admin/', '', true, true);
    }
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
?>