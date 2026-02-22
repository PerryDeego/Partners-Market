<?php
// update-commission-status.php
session_start();
include 'includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON data
 $data = json_decode(file_get_contents('php://input'), true);
 $commissionId = $data['id'] ?? 0;
 $newStatus = $data['status'] ?? '';
 $partnerId = $_SESSION['partner_id'];

// Validate input
if (empty($commissionId) || empty($newStatus)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Validate status
 $validStatuses = ['paid', 'pending', 'cancelled'];
if (!in_array($newStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get current commission status
    $stmt = $pdo->prepare("SELECT status, order_id FROM commissions WHERE id = ? AND partner_id = ?");
    $stmt->execute([$commissionId, $partnerId]);
    $commission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$commission) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Commission not found']);
        exit;
    }
    
    // Update commission status
    $stmt = $pdo->prepare("
        UPDATE commissions 
        SET status = ?, updated_at = NOW()
        WHERE id = ? AND partner_id = ?
    ");
    $stmt->execute([$newStatus, $commissionId, $partnerId]);
    
    // Check if commission_logs table exists
    $tableExists = false;
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'commission_logs'");
        $stmt->execute();
        $tableExists = $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        // Table doesn't exist, we'll skip logging
    }
    
    // Add commission log if table exists
    if ($tableExists) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO commission_logs 
                (commission_id, previous_status, new_status, notes, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $commissionId, 
                $commission['status'], 
                $newStatus, 
                'Status updated via quick action',
                $partnerId
            ]);
        } catch (PDOException $e) {
            // Log failed, but continue with the transaction
            error_log("Failed to add commission log: " . $e->getMessage());
        }
    }
    
    // If status is being changed to 'paid', add a log to the order as well
    if ($newStatus === 'paid' && $commission['status'] !== 'paid') {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO order_logs 
                (order_id, log_time, log_message, user_name)
                VALUES (?, NOW(), ?, ?)
            ");
            $stmt->execute([
                $commission['order_id'], 
                "Commission of $" . number_format($commission['commission_amount'], 2) . " marked as paid",
                'Partner'
            ]);
        } catch (PDOException $e) {
            // Log failed, but continue with the transaction
            error_log("Failed to add order log: " . $e->getMessage());
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Commission status updated successfully']);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>