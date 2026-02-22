<?php
// dashboard_pagination.php - Handles AJAX pagination requests for dashboard tables
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Content-Type: application/json");
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Include database connection and functions
include_once 'includes/db_connection.php';
include_once 'includes/functions.php';

// Get pagination parameters
$page = isset($_GET['partners_page']) ? (int)$_GET['partners_page'] : 
      (isset($_GET['agents_page']) ? (int)$_GET['agents_page'] : 
      (isset($_GET['products_page']) ? (int)$_GET['products_page'] : 
      (isset($_GET['leads_page']) ? (int)$_GET['leads_page'] : 
      (isset($_GET['orders_page']) ? (int)$_GET['orders_page'] : 
      (isset($_GET['activity_page']) ? (int)$_GET['activity_page'] : 1)))));
      
$tableId = isset($_GET['table']) ? $_GET['table'] : '';

// Items per page
$itemsPerPage = 5;

// Calculate offset
$offset = ($page - 1) * $itemsPerPage;

// Check if admin
$isAdmin = $_SESSION['is_admin'] ?? false;

// Initialize response
$response = [
    'success' => false,
    'message' => 'Invalid request',
    'html' => '',
    'pagination' => ''
];

try {
    // Determine which table to fetch based on table ID
    switch ($tableId) {
        case 'top-partners-table':
            // Get top partners by sales
            $topPartners = [];
            $totalPartnersCount = 0;
            
            // Get total count for pagination
            $stmt = $pdo->query("
                SELECT COUNT(DISTINCT p.id) as count
                FROM partners p
                LEFT JOIN orders o ON p.id = o.partner_id
            ");
            $totalPartnersCount = $stmt->fetch()['count'];
            
            // Get paginated data
            $stmt = $pdo->query("
                SELECT p.id, p.name, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_sales
                FROM partners p
                LEFT JOIN orders o ON p.id = o.partner_id
                GROUP BY p.id, p.name
                ORDER BY total_sales DESC
                LIMIT $itemsPerPage OFFSET $offset
            ");
            $topPartners = $stmt->fetchAll();
            
            // Generate HTML for table rows
            $html = '';
            foreach ($topPartners as $partner) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($partner['name']) . '</td>
                    <td>' . number_format($partner['order_count']) . '</td>
                    <td>' . formatCurrency($partner['total_sales']) . '</td>
                </tr>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalPartnersCount, $itemsPerPage, $tableId, 'partners_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        case 'top-agents-table':
            // Get top agents by leads
            $topAgents = [];
            $totalAgentsCount = 0;
            
            // Get total count for pagination
            $stmt = $pdo->query("
                SELECT COUNT(DISTINCT a.id) as count
                FROM agents a
                LEFT JOIN leads l ON a.id = l.agent_id
            ");
            $totalAgentsCount = $stmt->fetch()['count'];
            
            // Get paginated data
            $stmt = $pdo->query("
                SELECT a.id, a.name, COUNT(l.id) as lead_count
                FROM agents a
                LEFT JOIN leads l ON a.id = l.agent_id
                GROUP BY a.id, a.name
                ORDER BY lead_count DESC
                LIMIT $itemsPerPage OFFSET $offset
            ");
            $topAgents = $stmt->fetchAll();
            
            // Generate HTML for table rows
            $html = '';
            foreach ($topAgents as $agent) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($agent['name']) . '</td>
                    <td>' . number_format($agent['lead_count']) . '</td>
                </tr>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalAgentsCount, $itemsPerPage, $tableId, 'agents_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        case 'top-products-table':
            // Get top products by sales
            $topProducts = [];
            $totalProductsCount = 0;
            
            // Get total count for pagination
            $stmt = $pdo->query("
                SELECT COUNT(DISTINCT p.id) as count
                FROM products p
                LEFT JOIN orders o ON p.id = o.product_id
            ");
            $totalProductsCount = $stmt->fetch()['count'];
            
            // Get paginated data
            $stmt = $pdo->query("
                SELECT p.id, p.name, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_sales
                FROM products p
                LEFT JOIN orders o ON p.id = o.product_id
                GROUP BY p.id, p.name
                ORDER BY total_sales DESC
                LIMIT $itemsPerPage OFFSET $offset
            ");
            $topProducts = $stmt->fetchAll();
            
            // Generate HTML for table rows
            $html = '';
            foreach ($topProducts as $product) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($product['name']) . '</td>
                    <td>' . number_format($product['order_count']) . '</td>
                    <td>' . formatCurrency($product['total_sales']) . '</td>
                </tr>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalProductsCount, $itemsPerPage, $tableId, 'products_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        case 'recent-leads-table':
            // Get recent leads needing attention
            $recentLeads = [];
            $totalLeadsCount = 0;
            
            // Get total count for pagination
            $stmt = $pdo->query("
                SELECT COUNT(*) as count
                FROM leads l
                JOIN partners p ON l.partner_id = p.id
                WHERE l.status IN ('New', 'Open', 'Attempted to contact')
            ");
            $totalLeadsCount = $stmt->fetch()['count'];
            
            // Get paginated data
            $stmt = $pdo->query("
                SELECT l.id, l.customer_name, l.status, l.created_at, p.name as partner_name
                FROM leads l
                JOIN partners p ON l.partner_id = p.id
                WHERE l.status IN ('New', 'Open', 'Attempted to contact')
                ORDER BY l.created_at DESC
                LIMIT $itemsPerPage OFFSET $offset
            ");
            $recentLeads = $stmt->fetchAll();
            
            // Generate HTML for table rows
            $html = '';
            foreach ($recentLeads as $lead) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($lead['customer_name']) . '</td>
                    <td>' . htmlspecialchars($lead['partner_name']) . '</td>
                    <td>
                        <span class="status-badge status-' . strtolower(str_replace(' ', '-', $lead['status'])) . '">
                            ' . htmlspecialchars($lead['status']) . '
                        </span>
                    </td>
                    <td>' . formatDate($lead['created_at']) . '</td>
                    <td>
                        <a href="leads/view.php?id=' . $lead['id'] . '" class="btn-action btn-info">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalLeadsCount, $itemsPerPage, $tableId, 'leads_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        case 'recent-orders-table':
            // Get recent orders needing attention
            $recentOrders = [];
            $totalOrdersCount = 0;
            
            // Get total count for pagination
            $stmt = $pdo->query("
                SELECT COUNT(*) as count
                FROM orders o
                JOIN partners p ON o.partner_id = p.id
                WHERE o.status IN ('Pending', 'Processing')
            ");
            $totalOrdersCount = $stmt->fetch()['count'];
            
            // Get paginated data
            $stmt = $pdo->query("
                SELECT o.id, o.order_reference, o.status, o.order_date, o.total_amount, p.name as partner_name
                FROM orders o
                JOIN partners p ON o.partner_id = p.id
                WHERE o.status IN ('Pending', 'Processing')
                ORDER BY o.order_date DESC
                LIMIT $itemsPerPage OFFSET $offset
            ");
            $recentOrders = $stmt->fetchAll();
            
            // Generate HTML for table rows
            $html = '';
            foreach ($recentOrders as $order) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($order['order_reference']) . '</td>
                    <td>' . htmlspecialchars($order['partner_name']) . '</td>
                    <td>' . formatCurrency($order['total_amount']) . '</td>
                    <td>
                        <span class="status-badge status-' . strtolower(str_replace(' ', '-', $order['status'])) . '">
                            ' . htmlspecialchars($order['status']) . '
                        </span>
                    </td>
                    <td>
                        <a href="orders/view.php?id=' . $order['id'] . '" class="btn-action btn-info">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalOrdersCount, $itemsPerPage, $tableId, 'orders_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        case 'recent-activity-list':
            // Get recent activity
            $recentActivity = [];
            $totalActivityCount = 0;
            
            // Try to get admin activity
            $adminActivity = [];
            try {
                $stmt = $pdo->prepare("
                    SELECT 'admin' as user_type, id, activity_type as type, activity_details as details, created_at as date
                    FROM admin_activity 
                    WHERE admin_id = ?
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$_SESSION['admin_id']]);
                $adminActivity = $stmt->fetchAll();
            } catch (PDOException $e) {
                error_log("Error getting admin activity: " . $e->getMessage());
            }
            
            // Try to get partner activity
            $partnerActivity = [];
            try {
                $stmt = $pdo->query("
                    SELECT 'partner' as user_type, id, activity_type, activity_details, created_at as date
                    FROM partner_activity 
                    ORDER BY created_at DESC
                ");
                $partnerActivity = $stmt->fetchAll();
            } catch (PDOException $e) {
                error_log("Error getting partner activity: " . $e->getMessage());
            }
            
            // Merge activities
            $allActivities = array_merge($adminActivity, $partnerActivity);
            
            // Sort by date
            usort($allActivities, function ($a, $b) {
                return strtotime($b['date']) - strtotime($a['date']);
            });
            
            // Get total count for pagination
            $totalActivityCount = count($allActivities);
            
            // Apply pagination
            $recentActivity = array_slice($allActivities, $offset, $itemsPerPage);
            
            // Generate HTML for activity items
            $html = '';
            foreach ($recentActivity as $activity) {
                $html .= '<div class="activity-item">
                    <div class="activity-icon">
                        ' . ($activity['user_type'] === 'admin' ? '<i class="fas fa-user-shield"></i>' : '<i class="fas fa-building"></i>') . '
                    </div>
                    <div class="activity-details">
                        <div class="activity-title">' . htmlspecialchars($activity['type']) . '</div>
                        <div class="activity-description">' . htmlspecialchars($activity['details'] ?: 'No details available') . '</div>
                        <div class="activity-time">' . formatDate($activity['date']) . '</div>
                    </div>
                </div>';
            }
            
            // Generate pagination HTML
            $pagination = renderPagination($page, $totalActivityCount, $itemsPerPage, $tableId, 'activity_page');
            
            $response = [
                'success' => true,
                'html' => $html,
                'pagination' => $pagination
            ];
            break;
            
        default:
            $response = [
                'success' => false,
                'message' => 'Unknown table ID'
            ];
    }
} catch (Exception $e) {
    error_log("Pagination error: " . $e->getMessage());
    $response = [
        'success' => false,
        'message' => 'Server error'
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);