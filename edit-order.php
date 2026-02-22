<?php
/* edit-order.php */

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$partner_id = $_SESSION['partner_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }
    // Get and validate inputs
    $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $estimated_delivery = $_POST['estimated_delivery'] ?? '';
    $order_reference = trim($_POST['order_reference'] ?? '');
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    // Allowed statuses
    $valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    // Validate required inputs
    if (!$order_id || empty($order_reference) || !in_array($status, $valid_statuses, true)) {
        $_SESSION['error_message'] = "Invalid input. Please fill all required fields correctly.";
        header("Location: orders.php");
        exit;
    }
    // Validate estimated_delivery date format if provided
    if ($estimated_delivery !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $estimated_delivery)) {
        $_SESSION['error_message'] = "Invalid date format for estimated delivery. Use YYYY-MM-DD.";
        header("Location: orders.php");
        exit;
    }
    // Optional: check estimated_delivery date is today or in future
    if ($estimated_delivery !== '') {
        $today = new DateTime('today');
        $inputDate = DateTime::createFromFormat('Y-m-d', $estimated_delivery);
        if (!$inputDate || $inputDate < $today) {
            $_SESSION['error_message'] = "Estimated delivery date cannot be in the past.";
            header("Location: orders.php");
            exit;
        }
    }
    // Validate quantity
    if ($quantity === false || $quantity < 1) {
        $_SESSION['error_message'] = "Quantity must be a positive integer.";
        header("Location: orders.php");
        exit;
    }
    // Confirm order belongs to partner and fetch current status
    $stmt = $pdo->prepare("
        SELECT o.id, o.status
        FROM orders o
        JOIN leads l ON o.lead_id = l.id
        WHERE o.id = ? AND l.partner_id = ?");
    $stmt->execute([$order_id, $partner_id]);
    $orderData = $stmt->fetch();
    if (!$orderData) {
        $_SESSION['error_message'] = "Order not found or access denied.";
        header("Location: orders.php");
        exit;
    }
    $current_status = $orderData['status'];
    // Prepare update parameters
    $params = [$status, $estimated_delivery ?: null, $order_reference, $quantity, $order_id];
    // Update the order
    $update = $pdo->prepare("
        UPDATE orders 
        SET status = ?, estimated_delivery = ?, order_reference = ?, quantity = ?
        WHERE id = ?
    ");
    $update->execute($params);
    // Record status change if status has changed
    if ($status !== $current_status) {
        try {
            // First, try the simple insert (works if table has AUTO_INCREMENT)
            $stmt_history = $pdo->prepare("
                INSERT INTO order_status_history (order_id, status, changed_at)
                VALUES (?, ?, NOW())
            ");
            $stmt_history->execute([$order_id, $status]);
        } catch (PDOException $e) {
            // If that fails, try with explicit ID generation
            if ($e->errorInfo[1] == 1364) { // Field 'id' doesn't have a default value
                // Get the next available ID
                $stmt = $pdo->query("SELECT MAX(id) as max_id FROM order_status_history");
                $result = $stmt->fetch();
                $next_id = $result['max_id'] + 1;
                
                $stmt_history = $pdo->prepare("
                    INSERT INTO order_status_history (id, order_id, status, changed_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt_history->execute([$next_id, $order_id, $status]);
            } else {
                // Re-throw if it's a different error
                throw $e;
            }
        }
    }
    if ($update->rowCount() > 0) {
        $_SESSION['success_message'] = "Order updated successfully.";
    } else {
        $_SESSION['success_message'] = "No changes were made.";
    }
    // Redirect back to orders list
    header("Location: orders.php");
    exit;
}
// Block non-POST requests
die("Invalid request.");
?>