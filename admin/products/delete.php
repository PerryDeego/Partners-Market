<?php
// Delete product for admin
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

// Get product ID from POST
$product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$product_id) {
    $_SESSION['error_message'] = 'Product ID is required.';
    header("Location: index.php");
    exit;
}

// Get product details for logging and image deletion
try {
    $stmt = $pdo->prepare("SELECT name, image_path FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error_message'] = 'Product not found.';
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
    // Delete product image if exists
    if (!empty($product['image_path']) && file_exists('../' . $product['image_path'])) {
        unlink('../' . $product['image_path']);
    }
    
    // Delete product
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    
    // Commit transaction
    $pdo->commit();
    
    // Log activity
    $stmt = $pdo->prepare("
        INSERT INTO admin_activity (admin_id, activity_type, activity_details, ip_address) 
        VALUES (?, 'delete_product', ?, ?)
    ");
    $details = "Deleted product: " . $product['name'] . " (ID: $product_id)";
    $stmt->execute([$_SESSION['admin_id'], $details, $_SERVER['REMOTE_ADDR']]);
    
    // Set success message and redirect
    $_SESSION['success_message'] = 'Product deleted successfully!';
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