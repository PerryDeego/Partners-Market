<?php
// Delete lead for admin
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Redirect to login page with the current URL as a return parameter
    $current_url = urlencode($_SERVER['REQUEST_URI']);
    header("Location: ../login.php?redirect=$current_url");
    exit;
}

// Include database connection
include '../includes/db_connection.php';

// Include functions
include '../includes/functions.php';

// Get lead ID from POST
$lead_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$lead_id) {
    $_SESSION['error_message'] = 'Lead ID is required.';
    header("Location: index.php");
    exit;
}

// Get lead details for logging
try {
    $stmt = $pdo->prepare("SELECT customer_name FROM leads WHERE id = ?");
    $stmt->execute([$lead_id]);
    $lead = $stmt->fetch();
    
    if (!$lead) {
        $_SESSION['error_message'] = 'Lead not found.';
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = 'System error. Please try again later.';
    header("Location: index.php");
    exit;
}

// Begin transaction
$pdo->beginTransaction();

try {
    // Delete lead messages
    $stmt = $pdo->prepare("DELETE FROM messages WHERE lead_id = ?");
    $stmt->execute([$lead_id]);
    
    // Delete lead orders
    $stmt = $pdo->prepare("DELETE FROM orders WHERE lead_id = ?");
    $stmt->execute([$lead_id]);
    
    // Delete lead activities
    $stmt = $pdo->prepare("DELETE FROM lead_activities WHERE lead_id = ?");
    $stmt->execute([$lead_id]);
    
    // Delete lead
    $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
    $stmt->execute([$lead_id]);
    
    // Commit transaction
    $pdo->commit();
    
    // Log activity
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
        VALUES (?, 'delete_lead', ?, ?)
    ");
    $details = "Deleted lead: " . $lead['customer_name'] . " (ID: $lead_id)";
    $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
    
    // Set success message and redirect
    $_SESSION['success_message'] = 'Lead deleted successfully!';
    header("Location: index.php");
    exit;
} catch (PDOException $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = 'System error. Please try again later.';
    header("Location: index.php");
    exit;
}