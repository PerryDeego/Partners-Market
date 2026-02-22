<?php
// Delete agent for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Check if agent ID is provided
if (!isset($_POST['id']) || empty($_POST['id'])) {
    $_SESSION['error_message'] = 'Agent ID is required.';
    header("Location: index.php");
    exit;
}

$agent_id = (int)$_POST['id'];

try {
    // Get agent details for logging
    $stmt = $pdo->prepare("
        SELECT a.*, p.name as partner_name 
        FROM agents a 
        JOIN partners p ON a.partner_id = p.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch();
    
    if (!$agent) {
        $_SESSION['error_message'] = 'Agent not found.';
        header("Location: index.php");
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Delete agent contacts if they exist
    try {
        $stmt = $pdo->prepare("DELETE FROM agent_contacts WHERE agent_id = ?");
        $stmt->execute([$agent_id]);
    } catch (PDOException $e) {
        // Table might not exist, continue
    }
    
    // Delete agent
    $stmt = $pdo->prepare("DELETE FROM agents WHERE id = ?");
    $stmt->execute([$agent_id]);
    
    // Log activity
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
        VALUES (?, 'delete_agent', ?, ?)
    ");
    $details = "Deleted agent: {$agent['name']} (ID: $agent_id) from partner: {$agent['partner_name']}";
    $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
    
    // Commit transaction
    $pdo->commit();
    
    // Set success message and redirect
    $_SESSION['success_message'] = 'Agent deleted successfully!';
    header("Location: index.php");
    exit;
} catch (PDOException $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header("Location: index.php");
    exit;
}