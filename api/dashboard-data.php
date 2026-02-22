<?php
// api/dashboard-data.php
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Include session and database connection
session_start();
include '../includes/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['partner_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

 $partner_id = $_SESSION['partner_id'];

try {
    // Get current dashboard data
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM leads WHERE partner_id = ?) as totalLeadsCount,
            (SELECT COUNT(*) FROM leads WHERE partner_id = ? AND status = 'Connected') as connectedLeadsCount,
            (SELECT COUNT(*) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = ?) as totalOrdersCount,
            (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = ?) as totalSalesAmount,
            (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
             JOIN orders o ON c.order_id = o.id 
             JOIN leads l ON o.lead_id = l.id 
             WHERE l.partner_id = ? AND c.status = 'paid') as totalPaidCommission,
            (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
             JOIN orders o ON c.order_id = o.id 
             JOIN leads l ON o.lead_id = l.id 
             WHERE l.partner_id = ? AND c.status = 'pending') as totalPendingCommission,
            (SELECT COALESCE(SUM(c.commission_amount), 0) FROM commissions c 
             JOIN orders o ON c.order_id = o.id 
             JOIN leads l ON o.lead_id = l.id 
             WHERE l.partner_id = ? AND c.status = 'cancelled') as totalCancelledCommission
    ");
    $stmt->execute([$partner_id, $partner_id, $partner_id, $partner_id, $partner_id, $partner_id, $partner_id]);
    $metrics = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate total commission
    $metrics['totalCommission'] = $metrics['totalPaidCommission'] + $metrics['totalPendingCommission'] + $metrics['totalCancelledCommission'];
    
    // Get recent activity counts
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM leads WHERE partner_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)) as recentLeadsCount,
            (SELECT COUNT(*) FROM orders o JOIN leads l ON o.lead_id = l.id WHERE l.partner_id = ? AND o.order_date > DATE_SUB(NOW(), INTERVAL 1 DAY)) as recentOrdersCount
    ");
    $stmt->execute([$partner_id, $partner_id]);
    $activityCounts = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get commission status distribution
    $stmt = $pdo->prepare("
        SELECT c.status, COUNT(*) as count, COALESCE(SUM(c.commission_amount), 0) as total_amount
        FROM commissions c
        JOIN orders o ON c.order_id = o.id
        JOIN leads l ON o.lead_id = l.id
        WHERE l.partner_id = ?
        GROUP BY c.status
    ");
    $stmt->execute([$partner_id]);
    $commissionStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare commission status data for charts
    $commissionStatusData = [
        'labels' => [],
        'data' => [],
        'details' => []
    ];
    
    foreach ($commissionStatus as $status) {
        $commissionStatusData['labels'][] = ucfirst($status['status']);
        $commissionStatusData['data'][] = floatval($status['total_amount']);
        $commissionStatusData['details'][] = [
            'status' => $status['status'],
            'count' => $status['count'],
            'amount' => $status['total_amount']
        ];
    }
    
    // Get sales by category
    $stmt = $pdo->prepare("
        SELECT c.name AS category_name, COALESCE(SUM(o.total_amount), 0) AS total
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        LEFT JOIN orders o ON p.id = o.product_id
        LEFT JOIN leads l ON o.lead_id = l.id
        WHERE (l.partner_id = ? OR l.partner_id IS NULL)
        GROUP BY c.id, c.name
        ORDER BY total DESC
    ");
    $stmt->execute([$partner_id]);
    $categorySales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare category sales data for charts
    $categorySalesData = [
        'labels' => [],
        'data' => []
    ];
    
    foreach ($categorySales as $category) {
        $categorySalesData['labels'][] = $category['category_name'];
        $categorySalesData['data'][] = floatval($category['total']);
    }
    
    // Get recent activity
    $stmt = $pdo->prepare("
        SELECT 'lead' AS type, id, customer_name AS name, status, DATE_FORMAT(created_at, '%M %d, %Y') as date
        FROM leads 
        WHERE partner_id = ?
        ORDER BY created_at DESC
        LIMIT 3
    ");
    $stmt->execute([$partner_id]);
    $recentLeads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT 'order' AS type, o.id, o.order_reference AS name, o.status, DATE_FORMAT(o.order_date, '%M %d, %Y') as date
        FROM orders o
        JOIN leads l ON o.lead_id = l.id
        WHERE l.partner_id = ?
        ORDER BY o.order_date DESC
        LIMIT 3
    ");
    $stmt->execute([$partner_id]);
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if there are any changes since last update
    $lastUpdate = isset($_GET['lastUpdate']) ? intval($_GET['lastUpdate']) : 0;
    $hasChanges = false;
    $notification = null;
    
    // Check for new commissions with status changes
    $stmt = $pdo->prepare("
        SELECT c.status, COUNT(*) as count
        FROM commissions c
        JOIN orders o ON c.order_id = o.id
        JOIN leads l ON o.lead_id = l.id
        WHERE l.partner_id = ? AND c.updated_at > FROM_UNIXTIME(?)
        GROUP BY c.status
    ");
    $stmt->execute([$partner_id, $lastUpdate]);
    $recentCommissionChanges = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($recentCommissionChanges)) {
        $hasChanges = true;
        
        // Create notification based on the most significant change
        foreach ($recentCommissionChanges as $change) {
            if ($change['status'] === 'paid') {
                $notification = [
                    'type' => 'success',
                    'message' => "{$change['count']} commission(s) have been marked as paid!"
                ];
                break;
            } else if ($change['status'] === 'cancelled') {
                $notification = [
                    'type' => 'warning',
                    'message' => "{$change['count']} commission(s) have been cancelled."
                ];
                break;
            }
        }
        
        // Default notification if no specific status change
        if (!$notification) {
            $notification = [
                'type' => 'info',
                'message' => "Commission status has been updated."
            ];
        }
    }
    
    // Return the data
    echo json_encode([
        'success' => true,
        'metrics' => array_merge($metrics, $activityCounts),
        'charts' => [
            'commissionStatus' => $commissionStatusData,
            'categorySales' => $categorySalesData
        ],
        'activity' => [
            'recentLeads' => $recentLeads,
            'recentOrders' => $recentOrders
        ],
        'hasChanges' => $hasChanges,
        'notification' => $notification,
        'timestamp' => time()
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>