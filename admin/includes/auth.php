<?php
// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Check if admin account is active
require_once 'db_connection.php';
$stmt = $pdo->prepare("SELECT status FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin || $admin['status'] !== 'active') {
    // Logout inactive admin
    session_unset();
    session_destroy();
    header("Location: login.php?error=inactive");
    exit;
}
?>