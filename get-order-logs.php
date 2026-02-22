<?php
// get_order_logs.php

// Start session and include database connection
session_start();
include 'includes/db_connection.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['partner_id'])) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized access.'
    ]);
    exit;
}

// Get and validate order_id
 $order_id = $_GET['order_id'] ?? null;
if (!$order_id || !is_numeric($order_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or missing order ID.'
    ]);
    exit;
}
 $order_id = (int)$order_id;

try {
    // Check if order belongs to the current partner
    $checkStmt = $pdo->prepare("SELECT o.id FROM orders o 
                               JOIN leads l ON o.lead_id = l.id 
                               WHERE o.id = ? AND l.partner_id = ?");
    $checkStmt->execute([$order_id, $_SESSION['partner_id']]);
    
    if ($checkStmt->rowCount() === 0) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'You do not have permission to view logs for this order.'
        ]);
        exit;
    }
    
    // Prepare statement to fetch logs for the given order_id
    $stmt = $pdo->prepare("SELECT log_time, log_message, user_name FROM order_logs WHERE order_id = ? ORDER BY log_time DESC");
    $stmt->execute([$order_id]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return logs in JSON
    echo json_encode([
        'status' => 'success',
        'logs' => $logs
    ]);
} catch (PDOException $e) {
    // Handle database errors
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    // Handle other errors
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>