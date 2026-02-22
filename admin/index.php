<?php
// Admin dashboard
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Include database connection and functions
include_once 'includes/db_connection.php';
include_once 'includes/functions.php';

// Set page variables BEFORE including header
$pageTitle = 'Admin Dashboard';
$pageDescription = 'Admin Dashboard for Partners Market';
$currentPage = 'dashboard';
$pageStyles = '<link rel="stylesheet" href="./assets/css/admin-style.css">';

// Get pagination parameters
$topPartnersPage = isset($_GET['partners_page']) ? (int)$_GET['partners_page'] : 1;
$topAgentsPage = isset($_GET['agents_page']) ? (int)$_GET['agents_page'] : 1;
$topProductsPage = isset($_GET['products_page']) ? (int)$_GET['products_page'] : 1;
$recentLeadsPage = isset($_GET['leads_page']) ? (int)$_GET['leads_page'] : 1;
$recentOrdersPage = isset($_GET['orders_page']) ? (int)$_GET['orders_page'] : 1;
$recentActivityPage = isset($_GET['activity_page']) ? (int)$_GET['activity_page'] : 1;

// Items per page
$itemsPerPage = 5;

// Calculate offsets
$topPartnersOffset = ($topPartnersPage - 1) * $itemsPerPage;
$topAgentsOffset = ($topAgentsPage - 1) * $itemsPerPage;
$topProductsOffset = ($topProductsPage - 1) * $itemsPerPage;
$recentLeadsOffset = ($recentLeadsPage - 1) * $itemsPerPage;
$recentOrdersOffset = ($recentOrdersPage - 1) * $itemsPerPage;
$recentActivityOffset = ($recentActivityPage - 1) * $itemsPerPage;

// Get admin info
$admin = [
    'id' => $_SESSION['admin_id'],
    'username' => $_SESSION['admin_name'] ?? 'Admin',
    'name' => $_SESSION['admin_name'] ?? 'Admin',
    'email' => $_SESSION['admin_email'] ?? 'admin@example.com'
];

// Try to get more details from database if available
try {
    $stmt = $pdo->prepare("SELECT id, username, name, email FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $adminData = $stmt->fetch();

    if ($adminData) {
        $admin = array_merge($admin, $adminData);

        // Update session variables if needed
        if (!isset($_SESSION['admin_name']) || empty($_SESSION['admin_name'])) {
            $_SESSION['admin_name'] = $adminData['name'] ?? $adminData['username'];
        }

        if (!isset($_SESSION['admin_email']) || empty($_SESSION['admin_email'])) {
            $_SESSION['admin_email'] = $adminData['email'];
        }
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    // Continue with default admin info
}

// Check if role variables are already set in session (from header.php)
if (!isset($_SESSION['admin_roles']) || !isset($_SESSION['is_admin']) || !isset($_SESSION['is_super_admin'])) {
    // If not set, determine roles now
    try {
        // Get admin roles
        $adminRoles = getAdminRoles($_SESSION['admin_id']);
        $roleNames = array_column($adminRoles, 'name');

        // Set session variables
        $_SESSION['admin_roles'] = $roleNames;
        $_SESSION['is_admin'] = in_array('admin', $roleNames) || in_array('super admin', $roleNames);
        $_SESSION['is_super_admin'] = in_array('super admin', $roleNames);
    } catch (Exception $e) {
        error_log("Error getting admin roles: " . $e->getMessage());
        // Default to regular user if there's an error
        $_SESSION['admin_roles'] = [];
        $_SESSION['is_admin'] = false;
        $_SESSION['is_super_admin'] = false;
    }
}

// Use session variables for role checking
$isAdmin = $_SESSION['is_admin'];
$isSuperAdmin = $_SESSION['is_super_admin'];

// Now include header with all variables set
include 'includes/header.php';

// Get dashboard statistics
try {
    // Overall stats
    $stats = [
        'totalPartners' => 0,
        'totalAgents' => 0,
        'totalLeads' => 0,
        'totalOrders' => 0,
        'totalSales' => 0,
        'totalProducts' => 0
    ];

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM partners");
        $stats['totalPartners'] = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        error_log("Error getting partners count: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM agents");
        $stats['totalAgents'] = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        error_log("Error getting agents count: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM leads");
        $stats['totalLeads'] = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        error_log("Error getting leads count: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
        $stats['totalOrders'] = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        error_log("Error getting orders count: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders");
        $stats['totalSales'] = $stmt->fetch()['total'];
    } catch (PDOException $e) {
        error_log("Error getting total sales: " . $e->getMessage());
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
        $stats['totalProducts'] = $stmt->fetch()['count'];
    } catch (PDOException $e) {
        error_log("Error getting products count: " . $e->getMessage());
    }

    // Calculate conversion rate
    $conversionRate = 0;
    if ($stats['totalLeads'] > 0 && $stats['totalOrders'] > 0) {
        $conversionRate = round(($stats['totalOrders'] / $stats['totalLeads']) * 100, 2);
    }

    // Calculate total commission
    $totalCommission = 0;
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(commission), 0) as total FROM orders");
        $totalCommission = $stmt->fetch()['total'];
    } catch (PDOException $e) {
        error_log("Error getting total commission: " . $e->getMessage());
    }

    // Calculate average order value
    $avgOrderValue = 0;
    try {
        $stmt = $pdo->query("SELECT COALESCE(AVG(total_amount), 0) as avg FROM orders");
        $avgOrderValue = $stmt->fetch()['avg'];
    } catch (PDOException $e) {
        error_log("Error getting average order value: " . $e->getMessage());
    }

    // Calculate commission rate
    $commissionRate = 0;
    try {
        $stmt = $pdo->query("
            SELECT COALESCE(SUM(commission), 0) as total_commission, 
                   COALESCE(SUM(total_amount), 0) as total_sales
            FROM orders
        ");
        $commissionData = $stmt->fetch();
        if ($commissionData['total_sales'] > 0) {
            $commissionRate = round(($commissionData['total_commission'] / $commissionData['total_sales']) * 100, 2);
        }
    } catch (PDOException $e) {
        error_log("Error getting commission rate: " . $e->getMessage());
    }

    // Recent activity
    $recentActivity = [];
    $totalActivityCount = 0;
    try {
        $recentActivityLimit = $isAdmin ? 10 : 5;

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
        $recentActivity = array_slice($allActivities, $recentActivityOffset, $itemsPerPage);
    } catch (Exception $e) {
        error_log("Error getting recent activity: " . $e->getMessage());
    }

    // If admin, get system-wide stats
    if ($isAdmin) {
        // New partners in last 7 days
        $newPartners = 0;
        try {
            $stmt = $pdo->query("
                SELECT COUNT(*) as count 
                FROM partners 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $newPartners = $stmt->fetch()['count'];
        } catch (PDOException $e) {
            error_log("Error getting new partners: " . $e->getMessage());
        }

        // New leads in last 7 days
        $newLeads = 0;
        try {
            $stmt = $pdo->query("
                SELECT COUNT(*) as count 
                FROM leads 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $newLeads = $stmt->fetch()['count'];
        } catch (PDOException $e) {
            error_log("Error getting new leads: " . $e->getMessage());
        }

        // New orders in last 7 days
        $newOrders = 0;
        try {
            $stmt = $pdo->query("
                SELECT COUNT(*) as count 
                FROM orders 
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $newOrders = $stmt->fetch()['count'];
        } catch (PDOException $e) {
            error_log("Error getting new orders: " . $e->getMessage());
        }

        // Sales in last 30 days
        $recentSales = 0;
        try {
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as total 
                FROM orders 
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $recentSales = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Error getting recent sales: " . $e->getMessage());
        }

        // Commission in last 30 days
        $recentCommission = 0;
        try {
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(commission), 0) as total 
                FROM orders 
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $recentCommission = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Error getting recent commission: " . $e->getMessage());
        }

        // Lead status distribution
        $leadStatusData = [];
        try {
            $stmt = $pdo->query("
                SELECT status, COUNT(*) as count
                FROM leads
                GROUP BY status
                ORDER BY count DESC
            ");
            $leadStatusData = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting lead status data: " . $e->getMessage());
        }

        // Order status distribution
        $orderStatusData = [];
        try {
            $stmt = $pdo->query("
                SELECT status, COUNT(*) as count
                FROM orders
                GROUP BY status
                ORDER BY count DESC
            ");
            $orderStatusData = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting order status data: " . $e->getMessage());
        }

        // Top partners by sales
        $topPartners = [];
        $totalPartnersCount = 0;
        try {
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
                LIMIT $itemsPerPage OFFSET $topPartnersOffset
            ");
            $topPartners = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting top partners: " . $e->getMessage());
        }

        // Top agents by leads
        $topAgents = [];
        $totalAgentsCount = 0;
        try {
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
                LIMIT $itemsPerPage OFFSET $topAgentsOffset
            ");
            $topAgents = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting top agents: " . $e->getMessage());
        }

        // Top products by sales
        $topProducts = [];
        $totalProductsCount = 0;
        try {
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
                LIMIT $itemsPerPage OFFSET $topProductsOffset
            ");
            $topProducts = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting top products: " . $e->getMessage());
        }

        // Recent leads needing attention
        $recentLeads = [];
        $totalLeadsCount = 0;
        try {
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
                LIMIT $itemsPerPage OFFSET $recentLeadsOffset
            ");
            $recentLeads = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting recent leads: " . $e->getMessage());
        }

        // Recent orders needing attention
        $recentOrders = [];
        $totalOrdersCount = 0;
        try {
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
                LIMIT $itemsPerPage OFFSET $recentOrdersOffset
            ");
            $recentOrders = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting recent orders: " . $e->getMessage());
        }

        // Sales trend data (last 30 days)
        $salesTrendData = [];
        try {
            $stmt = $pdo->query("
                SELECT DATE(order_date) as date, SUM(total_amount) as total
                FROM orders
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(order_date)
                ORDER BY date ASC
            ");
            $salesTrendData = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting sales trend data: " . $e->getMessage());
        }

        // Commission trend data (last 30 days)
        $commissionTrendData = [];
        try {
            $stmt = $pdo->query("
                SELECT DATE(order_date) as date, SUM(commission) as total
                FROM orders
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(order_date)
                ORDER BY date ASC
            ");
            $commissionTrendData = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error getting commission trend data: " . $e->getMessage());
        }

        // Funnel data
        $funnelData = [
            'new_leads' => 0,
            'open_leads' => 0,
            'in_progress_leads' => 0,
            'open_deal_leads' => 0,
            'unqualified_leads' => 0,
            'converted_leads' => 0
        ];

        try {
            $stmt = $pdo->query("
                SELECT 
                    SUM(CASE WHEN status = 'New' THEN 1 ELSE 0 END) as new_leads,
                    SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END) as open_leads,
                    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_leads,
                    SUM(CASE WHEN status = 'Open deal' THEN 1 ELSE 0 END) as open_deal_leads,
                    SUM(CASE WHEN status = 'Unqualified' THEN 1 ELSE 0 END) as unqualified_leads
                FROM leads
            ");
            $funnelData = $stmt->fetch();

            $stmt = $pdo->query("SELECT COUNT(*) as converted_leads FROM orders");
            $converted = $stmt->fetch();
            $funnelData['converted_leads'] = $converted['converted_leads'];
        } catch (PDOException $e) {
            error_log("Error getting funnel data: " . $e->getMessage());
        }

        // Notifications
        $notifications = [
            ['type' => 'info', 'message' => 'System is running smoothly'],
            ['type' => 'warning', 'message' => count($recentLeads) . ' leads require attention'],
            ['type' => 'success', 'message' => $newPartners . ' new partners joined this week']
        ];
    }
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $errorMessage = "System error. Please try again later.";
}
?>

<div class="dashboard-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <b><?= htmlspecialchars($admin['name'] ?? $admin['username'] ?? 'Admin') ?></b></p>
</div>

<?php if (isset($errorMessage)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php else: ?>
    <!-- Stats Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-building"></i></div>
            <div class="stat-content">
                <h3><?= number_format($stats['totalPartners']) ?></h3>
                <p>Total Partners</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
            <div class="stat-content">
                <h3><?= number_format($stats['totalAgents']) ?></h3>
                <p>Total Agents</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-address-book"></i></div>
            <div class="stat-content">
                <h3><?= number_format($stats['totalLeads']) ?></h3>
                <p>Total Leads</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-content">
                <h3><?= number_format($stats['totalOrders']) ?></h3>
                <p>Total Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-box"></i></div>
            <div class="stat-content">
                <h3><?= number_format($stats['totalProducts']) ?></h3>
                <p>Total Products</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
            <div class="stat-content">
                <h3><?= formatCurrency($stats['totalSales']) ?></h3>
                <p>Total Sales</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-percentage"></i></div>
            <div class="stat-content">
                <h3><?= $conversionRate ?>%</h3>
                <p>Conversion Rate</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-coins"></i></div>
            <div class="stat-content">
                <h3><?= formatCurrency($totalCommission) ?></h3>
                <p>Total Commission</p>
            </div>
        </div>
    </div>

    <?php if ($isAdmin): ?>
        <!-- Recent Trends -->
        <div class="dashboard-section">
            <h2>Recent Trends</h2>
            <div class="trends-grid">
                <div class="trend-card">
                    <div class="trend-content">
                        <h3><?= number_format($newPartners) ?></h3>
                        <p>New Partners (7 days)</p>
                    </div>
                    <div class="trend-icon positive"><i class="fas fa-arrow-up"></i></div>
                </div>
                <div class="trend-card">
                    <div class="trend-content">
                        <h3><?= number_format($newLeads) ?></h3>
                        <p>New Leads (7 days)</p>
                    </div>
                    <div class="trend-icon positive"><i class="fas fa-arrow-up"></i></div>
                </div>
                <div class="trend-card">
                    <div class="trend-content">
                        <h3><?= number_format($newOrders) ?></h3>
                        <p>New Orders (7 days)</p>
                    </div>
                    <div class="trend-icon positive"><i class="fas fa-arrow-up"></i></div>
                </div>
                <div class="trend-card">
                    <div class="trend-content">
                        <h3><?= formatCurrency($recentSales) ?></h3>
                        <p>Sales (30 days)</p>
                    </div>
                    <div class="trend-icon positive"><i class="fas fa-arrow-up"></i></div>
                </div>
                <div class="trend-card">
                    <div class="trend-content">
                        <h3><?= formatCurrency($recentCommission) ?></h3>
                        <p>Commission (30 days)</p>
                    </div>
                    <div class="trend-icon positive"><i class="fas fa-arrow-up"></i></div>
                </div>
            </div>
        </div>

        <!-- System Notifications -->
        <div class="dashboard-section">
            <h2>System Notifications</h2>
            <div class="notifications-container">
                <?php foreach ($notifications as $notification): ?>
                    <div class="alert alert-<?= $notification['type'] ?>">
                        <i class="fas fa-<?= $notification['type'] === 'warning' ? 'exclamation-triangle' : ($notification['type'] === 'info' ? 'info-circle' : 'check-circle') ?>"></i>
                        <?= htmlspecialchars($notification['message']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="dashboard-section">
            <h2>Sales Analytics</h2>
            <div class="charts-container">
                <div class="chart-card">
                    <h3>Sales Trend (Last 30 Days)</h3>
                    <canvas id="salesTrendChart"></canvas>
                </div>

                <div class="chart-card">
                    <h3>Commission Trend (Last 30 Days)</h3>
                    <canvas id="commissionTrendChart"></canvas>
                </div>

                <div class="chart-card">
                    <h3>Lead Status Distribution</h3>
                    <canvas id="leadStatusChart"></canvas>
                </div>

                <div class="chart-card">
                    <h3>Order Status Distribution</h3>
                    <canvas id="orderStatusChart"></canvas>
                </div>

                <div class="chart-card large">
                    <h3>Lead Conversion Funnel</h3>
                    <canvas id="conversionFunnelChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Performers Section -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2>Top Performers</h2>
            </div>
            <div class="performers-grid">
                <div class="performer-table" id="top-partners-table">
                    <h3>Top Partners by Sales</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Partner</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topPartners as $partner): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($partner['name']) ?></td>
                                        <td><?= number_format($partner['order_count']) ?></td>
                                        <td><?= formatCurrency($partner['total_sales']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($totalPartnersCount > $itemsPerPage) {
                        echo renderPagination($topPartnersPage, $totalPartnersCount, $itemsPerPage, 'top-partners-table', 'partners_page');
                    }
                    ?>
                </div>

                <div class="performer-table" id="top-agents-table">
                    <h3>Top Agents by Leads</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Agent</th>
                                    <th>Leads</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topAgents as $agent): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($agent['name']) ?></td>
                                        <td><?= number_format($agent['lead_count']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($totalAgentsCount > $itemsPerPage) {
                        echo renderPagination($topAgentsPage, $totalAgentsCount, $itemsPerPage, 'top-agents-table', 'agents_page');
                    }
                    ?>
                </div>

                <div class="performer-table" id="top-products-table">
                    <h3>Top Products by Sales</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topProducts as $product): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($product['name']) ?></td>
                                        <td><?= number_format($product['order_count']) ?></td>
                                        <td><?= formatCurrency($product['total_sales']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($totalProductsCount > $itemsPerPage) {
                        echo renderPagination($topProductsPage, $totalProductsCount, $itemsPerPage, 'top-products-table', 'products_page');
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Items Needing Attention Section -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2>Items Needing Attention</h2>
            </div>
            <div class="attention-grid">
                <div class="attention-card" id="recent-leads-table">
                    <h3>Recent Leads</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Partner</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLeads as $lead): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($lead['customer_name']) ?></td>
                                        <td><?= htmlspecialchars($lead['partner_name']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $lead['status'])) ?>">
                                                <?= htmlspecialchars($lead['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= formatDate($lead['created_at']) ?></td>
                                        <td>
                                            <a href="leads/view.php?id=<?= $lead['id'] ?>" class="btn-action btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($totalLeadsCount > $itemsPerPage) {
                        echo renderPagination($recentLeadsPage, $totalLeadsCount, $itemsPerPage, 'recent-leads-table', 'leads_page');
                    }
                    ?>
                    <div class="card-footer">
                        <a href="leads/index.php" class="btn btn-sm btn-primary">View All Leads</a>
                    </div>
                </div>

                <div class="attention-card" id="recent-orders-table">
                    <h3>Recent Orders</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Partner</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($order['order_reference']) ?></td>
                                        <td><?= htmlspecialchars($order['partner_name']) ?></td>
                                        <td><?= formatCurrency($order['total_amount']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>">
                                                <?= htmlspecialchars($order['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="orders/view.php?id=<?= $order['id'] ?>" class="btn-action btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($totalOrdersCount > $itemsPerPage) {
                        echo renderPagination($recentOrdersPage, $totalOrdersCount, $itemsPerPage, 'recent-orders-table', 'orders_page');
                    }
                    ?>
                    <div class="card-footer">
                        <a href="orders/index.php" class="btn btn-sm btn-primary">View All Orders</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI Summary Section -->
        <div class="dashboard-section">
            <h2>Performance Metrics</h2>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <h3>Average Order Value</h3>
                    <div class="kpi-value"><?= formatCurrency($avgOrderValue) ?></div>
                    <div class="kpi-description">Average value per order</div>
                </div>

                <div class="kpi-card">
                    <h3>Lead Conversion Rate</h3>
                    <div class="kpi-value"><?= $conversionRate ?>%</div>
                    <div class="kpi-description">Percentage of leads converted to orders</div>
                </div>

                <div class="kpi-card">
                    <h3>Commission Rate</h3>
                    <div class="kpi-value"><?= $commissionRate ?>%</div>
                    <div class="kpi-description">Average commission on sales</div>
                </div>

                <div class="kpi-card">
                    <h3>Partners Growth</h3>
                    <div class="kpi-value">
                        <?= $stats['totalPartners'] > 0 ? '+' . round(($newPartners / $stats['totalPartners']) * 100, 1) . '%' : 'N/A' ?>
                    </div>
                    <div class="kpi-description">Weekly growth rate</div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Recent Activity Section -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>Recent Activity</h2>
            <?php if ($isAdmin): ?>
                <a href="activity/index.php" class="btn btn-sm btn-secondary">View All</a>
            <?php endif; ?>
        </div>

        <?php if (empty($recentActivity)): ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>No recent activity found.</p>
            </div>
        <?php else: ?>
            <div class="activity-list" id="recent-activity-list">
                <?php foreach ($recentActivity as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <?php if ($activity['user_type'] === 'admin'): ?>
                                <i class="fas fa-user-shield"></i>
                            <?php else: ?>
                                <i class="fas fa-building"></i>
                            <?php endif; ?>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title"><?= htmlspecialchars($activity['type']) ?></div>
                            <div class="activity-description"><?= htmlspecialchars($activity['details'] ?: 'No details available') ?></div>
                            <div class="activity-time"><?= formatDate($activity['date']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
            if ($totalActivityCount > $itemsPerPage) {
                echo renderPagination($recentActivityPage, $totalActivityCount, $itemsPerPage, 'recent-activity-list', 'activity_page');
            }
            ?>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <?php if ($isAdmin): ?>
        <div class="dashboard-section">
            <h2>Quick Actions</h2>
            <div class="quick-actions">
                <a href="partners/add.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Partner
                </a>
                <a href="agents/add.php" class="btn btn-secondary">
                    <i class="fas fa-user-plus"></i> Add Agent
                </a>
                <a href="leads/add.php" class="btn btn-secondary">
                    <i class="fas fa-plus"></i> Add Lead
                </a>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($isAdmin): ?>

            // Helper function to create line charts with common options
            function createLineChart(ctx, labels, data, borderColor, fillColor) {
                return new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '',
                            data: data,
                            borderColor: borderColor,
                            backgroundColor: fillColor,
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2,
                            pointRadius: 3
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: v => '$' + v.toLocaleString()
                                }
                            }
                        }
                    }
                });
            }

            // --- Charts Initialization ---

            // Sales Trend Chart
            const ctxSales = document.getElementById('salesTrendChart').getContext('2d');
            const salesLabels = [
                <?php
                foreach ($salesTrendData as $d) {
                    echo "'" . date('M j', strtotime($d['date'])) . "',";
                }
                ?>
            ];
            const salesData = [
                <?php
                foreach ($salesTrendData as $d) {
                    echo $d['total'] . ',';
                }
                ?>
            ];
            const salesChart = createLineChart(
                ctxSales,
                salesLabels,
                salesData,
                'hsl(176, 35%, 55%)',
                'rgba(44, 122, 90, 0.1)'
            );

            // Commission Trend Chart
            const ctxComm = document.getElementById('commissionTrendChart').getContext('2d');
            const commLabels = salesLabels; // same as sales
            const commData = [
                <?php
                foreach ($commissionTrendData as $d) {
                    echo $d['total'] . ',';
                }
                ?>
            ];
            const commissionChart = createLineChart(
                ctxComm,
                commLabels,
                commData,
                'hsl(210, 10%, 50%)',
                'rgba(54,54,54,0.1)'
            );

            // Lead Status Doughnut Chart
            const ctxLeadStatus = document.getElementById('leadStatusChart').getContext('2d');
            const leadLabels = [
                <?php
                foreach ($leadStatusData as $d) {
                    echo "'" . $d['status'] . "',";
                }
                ?>
            ];
            const leadCounts = [
                <?php
                foreach ($leadStatusData as $d) {
                    echo $d['count'] . ',';
                }
                ?>
            ];
            const leadStatusChart = new Chart(ctxLeadStatus, {
                type: 'doughnut',
                data: {
                    labels: leadLabels,
                    datasets: [{
                        data: leadCounts,
                        backgroundColor: [
                            'hsl(176, 35%, 55%)',
                            'hsl(210, 10%, 50%)',
                            'hsl(44, 100%, 55%)',
                            'hsl(1, 79%, 64%)',
                            'hsl(145, 63%, 49%)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });

            // Order Status Doughnut Chart
            const ctxOrderStatus = document.getElementById('orderStatusChart').getContext('2d');
            const orderLabels = [
                <?php
                foreach ($orderStatusData as $d) {
                    echo "'" . $d['status'] . "',";
                }
                ?>
            ];
            const orderCounts = [
                <?php
                foreach ($orderStatusData as $d) {
                    echo $d['count'] . ',';
                }
                ?>
            ];
            const orderStatusChart = new Chart(ctxOrderStatus, {
                type: 'doughnut',
                data: {
                    labels: orderLabels,
                    datasets: [{
                        data: orderCounts,
                        backgroundColor: [
                            'hsl(176, 35%, 55%)',
                            'hsl(210, 10%, 50%)',
                            'hsl(44, 100%, 55%)',
                            'hsl(1, 79%, 64%)',
                            'hsl(145, 63%, 49%)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });

            // Lead Conversion Funnel - Horizontal Bar
            const ctxFunnel = document.getElementById('conversionFunnelChart').getContext('2d');
            const funnelChart = new Chart(ctxFunnel, {
                type: 'bar',
                data: {
                    labels: ['New Leads', 'Open Leads', 'In Progress', 'Open Deal', 'Converted'],
                    datasets: [{
                        label: 'Lead Count',
                        data: [
                            <?= $funnelData['new_leads'] ?>,
                            <?= $funnelData['open_leads'] ?>,
                            <?= $funnelData['in_progress_leads'] ?>,
                            <?= $funnelData['open_deal_leads'] ?>,
                            <?= $funnelData['converted_leads'] ?>
                        ],
                        backgroundColor: [
                            'hsl(176, 35%, 55%)',
                            'hsl(210, 10%, 50%)',
                            'hsl(44, 100%, 55%)',
                            'hsl(1, 79%, 64%)',
                            'hsl(145, 63%, 49%)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true
                        }
                    }
                }
            });

        <?php endif; ?>

        // Dynamic pagination functionality
        function handlePaginationClick(e) {
            if (e.target.closest('.pagination-btn') && !e.target.closest('.pagination-btn.disabled')) {
                e.preventDefault();

                const pagination = e.target.closest('.pagination');
                const tableId = pagination.dataset.table;
                const pageParam = pagination.dataset.pageParam;
                const page = e.target.closest('.pagination-btn').dataset.page;

                if (!page) return;

                // Show loading indicator
                const tableContainer = document.getElementById(tableId);
                let tableBody;

                // Special handling for activity list (which is not a table)
                if (tableId === 'recent-activity-list') {
                    tableBody = tableContainer; // The container is the activity list itself
                } else {
                    tableBody = tableContainer.querySelector('tbody');
                }

                const originalContent = tableBody.innerHTML;

                // Create loading indicator
                const loadingIndicator = document.createElement('div');
                loadingIndicator.className = 'loading-indicator active';
                loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';

                // Replace content with loading indicator
                tableBody.innerHTML = '';
                tableBody.appendChild(loadingIndicator);

                // Fetch new page data
                fetch(`dashboard_pagination.php?${pageParam}=${page}&table=${tableId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Update content
                            tableBody.innerHTML = data.html;

                            // Update pagination
                            const paginationContainer = tableContainer.querySelector('.pagination');
                            if (paginationContainer) {
                                paginationContainer.outerHTML = data.pagination;
                            }

                            // Re-attach event listeners to new pagination
                            attachPaginationListeners();
                        } else {
                            // Restore original content on error
                            tableBody.innerHTML = originalContent;
                            console.error('Error loading data:', data.message);

                            // Show error message
                            const errorDiv = document.createElement('div');
                            errorDiv.className = 'alert alert-danger';
                            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${data.message}`;
                            tableContainer.prepend(errorDiv);

                            // Remove error after 3 seconds
                            setTimeout(() => {
                                errorDiv.remove();
                            }, 3000);
                        }
                    })
                    .catch(error => {
                        // Restore original content on error
                        tableBody.innerHTML = originalContent;
                        console.error('Fetch error:', error);

                        // Show error message
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'alert alert-danger';
                        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Failed to load data. Please try again.';
                        tableContainer.prepend(errorDiv);

                        // Remove error after 3 seconds
                        setTimeout(() => {
                            errorDiv.remove();
                        }, 3000);
                    });
            }
        }

        // Function to attach event listeners to pagination elements
        function attachPaginationListeners() {
            document.querySelectorAll('.pagination').forEach(pagination => {
                pagination.addEventListener('click', handlePaginationClick);
            });
        }

        // Initial attachment of event listeners
        attachPaginationListeners();
    });
</script>