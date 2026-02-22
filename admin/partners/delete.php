<?php
// Delete partner
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Get partner ID
$partner_id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;

if ($partner_id === 0) {
    header("Location: index.php");
    exit;
}

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Delete partner's orders
    $stmt = $pdo->prepare("
        DELETE o FROM orders o
        JOIN leads l ON o.lead_id = l.id
        WHERE l.partner_id = ?
    ");
    $stmt->execute([$partner_id]);
    
    // Delete partner's leads
    $stmt = $pdo->prepare("DELETE FROM leads WHERE partner_id = ?");
    $stmt->execute([$partner_id]);
    
    // Delete partner's agents
    $stmt = $pdo->prepare("DELETE FROM agents WHERE partner_id = ?");
    $stmt->execute([$partner_id]);
    
    // Delete partner
    $stmt = $pdo->prepare("DELETE FROM partners WHERE id = ?");
    $stmt->execute([$partner_id]);
    
    // Commit transaction
    $pdo->commit();
    
    // Redirect to partners list with success message
    $_SESSION['success_message'] = "Partner deleted successfully.";
    header("Location: index.php");
    exit;
    
} catch (PDOException $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = "System error. Please try again later.";
    header("Location: index.php");
    exit;
}
?>