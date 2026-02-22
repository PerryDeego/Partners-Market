<?php
// roles/delete.php
session_start();
include '../includes/auth.php';
include '../includes/functions.php';
include '../includes/db_connection.php';

require_permission('super admin');

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    $_SESSION['error'] = 'Invalid role ID.';
    header('Location: index.php');
    exit;
}

$roleId = (int)$_POST['id'];

// Protect default roles
if ($roleId <= 4) {
    $_SESSION['error'] = 'Default roles cannot be deleted.';
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
    $stmt->execute([$roleId]);
    $role = $stmt->fetch();

    if (!$role) {
        $_SESSION['error'] = 'Role not found.';
        header('Location: index.php');
        exit;
    }

    $deleteStmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $deleteStmt->execute([$roleId]);

    $_SESSION['success'] = "Role '{$role['name']}' has been deleted.";
} catch (PDOException $e) {
    $_SESSION['error'] = 'An error occurred.';
}

header('Location: index.php');
exit;
?>