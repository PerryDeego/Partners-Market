<?php
// update_priority.php

// This script updates the priority of an order based on partner input.
session_start();
include 'includes/db_connection.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Parse JSON input
$input = json_decode(file_get_contents('php://input'), true);
$order_id = $input['order_id'] ?? null;
$priority = $input['priority'] ?? null;

// Validate input
$valid_priorities = ['Low', 'Medium', 'High'];
if (!$order_id || !$priority || !in_array($priority, $valid_priorities)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
    exit;
}

// Optional: Verify order belongs to partner
$stmt = $pdo->prepare("SELECT o.id FROM orders o JOIN leads l ON o.lead_id = l.id WHERE o.id = ? AND l.partner_id = ?");
$stmt->execute([$order_id, $_SESSION['partner_id']]);
if ($stmt->rowCount() === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Order not found or not authorized']);
    exit;
}

// Update priority
$updateStmt = $pdo->prepare("UPDATE orders SET priority = ? WHERE id = ?");
$updateStmt->execute([$priority, $order_id]);

if ($updateStmt->rowCount() > 0) {
    echo json_encode(['status' => 'success', 'message' => 'Priority updated']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No change made']);
}
?>