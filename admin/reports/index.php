<?php


session_start();
include '../includes/auth.php';
require '../includes/db_connection.php';
require '../includes/helpers.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);
// Admin Reports KPIs list for admin

// Set page variables
$pageTitle = 'Reports Dashboard';
$pageDescription = 'View system reports and analytics';
$currentPage = 'reports';

// Add page-specific CSS
$pageStyles = '<link rel="stylesheet" href="../assets/css/reports-kpi.css">';


// Initialize variables
$stats = [
    'totalPartners' => 0,
    'totalAgents' => 0,
    'totalLeads' => 0,
    'totalOrders' => 0,
    'totalProducts' => 0,
    'averagePrice' => 0,
    'totalSales' => 0,
    'totalCommission' => 0,
    'conversionRate' => 0,
    'newPartners7' => 0,
    'newLeads7' => 0,
    'newOrders7' => 0,
    'sales30' => 0,
    'commission30' => 0,
    'outOfStock' => 0,
    'recentProducts7' => 0
];

// Fetch core counts
try {

    /* ===============================
       CORE KPI QUERY (Single Query)
    =============================== */
    $stmt = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM partners) AS totalPartners,
            (SELECT COUNT(*) FROM agents) AS totalAgents,
            (SELECT COUNT(*) FROM leads) AS totalLeads,
            (SELECT COUNT(*) FROM orders) AS totalOrders,
            (SELECT COUNT(*) FROM products) AS totalProducts,
            (SELECT COALESCE(AVG(price),0) FROM products) AS averagePrice,
            (SELECT COALESCE(SUM(total_amount),0) FROM orders) AS totalSales,
            (SELECT COALESCE(SUM(commission),0) FROM orders) AS totalCommission,

            (SELECT COUNT(*) FROM partners WHERE created_at >= NOW() - INTERVAL 7 DAY) AS newPartners7,
            (SELECT COUNT(*) FROM leads WHERE created_at >= NOW() - INTERVAL 7 DAY) AS newLeads7,
            (SELECT COUNT(*) FROM orders WHERE order_date >= NOW() - INTERVAL 7 DAY) AS newOrders7,

            (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_date >= NOW() - INTERVAL 30 DAY) AS sales30,
            (SELECT COALESCE(SUM(commission),0) FROM orders WHERE order_date >= NOW() - INTERVAL 30 DAY) AS commission30,

            (SELECT COUNT(*) FROM products WHERE stock = 0) AS outOfStock,
            (SELECT COUNT(*) FROM products WHERE created_at >= NOW() - INTERVAL 7 DAY) AS recentProducts7
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $stats['conversionRate'] = $stats['totalLeads'] > 0
        ? round(($stats['totalOrders'] / $stats['totalLeads']) * 100, 2)
        : 0;

    // Extra variables for display
    $recentProductsCount = $stats['recentProducts7'];
    $stats['recentLeads7'] = $stats['newLeads7'];

    /* ===============================
       PAGINATION SETUP
    =============================== */
    $itemsPerPage = 5;

    /* ===============================
       TOP PARTNERS
    =============================== */
    $topPartnersPage = max(1, (int)($_GET['partners_page'] ?? 1));
    $offsetPartners = ($topPartnersPage - 1) * $itemsPerPage;

    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            COUNT(o.id) AS order_count,
            COALESCE(SUM(o.total_amount),0) AS total_sales
        FROM partners p
        LEFT JOIN products pr ON pr.partner_id = p.id
        LEFT JOIN orders o ON o.product_id = pr.id
        GROUP BY p.id
        ORDER BY total_sales DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offsetPartners, PDO::PARAM_INT);
    $stmt->execute();
    $topPartners = $stmt->fetchAll();
    $totalPartnersCount = (int)$pdo->query("SELECT COUNT(*) FROM partners")->fetchColumn();

    /* ===============================
       TOP AGENTS
    =============================== */
    $topAgentsPage = max(1, (int)($_GET['agents_page'] ?? 1));
    $offsetAgents = ($topAgentsPage - 1) * $itemsPerPage;

    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.name,
            COUNT(l.id) AS lead_count
        FROM agents a
        LEFT JOIN products pr ON pr.agent_id = a.id
        LEFT JOIN leads l ON l.product_id = pr.id
        GROUP BY a.id
        ORDER BY lead_count DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offsetAgents, PDO::PARAM_INT);
    $stmt->execute();
    $topAgents = $stmt->fetchAll();
    $totalAgentsCount = (int)$pdo->query("SELECT COUNT(*) FROM agents")->fetchColumn();

    /* ===============================
       TOP PRODUCTS
    =============================== */
    $topProductsPage = max(1, (int)($_GET['products_page'] ?? 1));
    $offsetProducts = ($topProductsPage - 1) * $itemsPerPage;

    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            COUNT(o.id) AS order_count,
            COALESCE(SUM(o.total_amount),0) AS total_sales
        FROM products p
        LEFT JOIN orders o ON o.product_id = p.id
        GROUP BY p.id
        ORDER BY total_sales DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offsetProducts, PDO::PARAM_INT);
    $stmt->execute();
    $topProducts = $stmt->fetchAll();
    $totalProductsCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

    /* ===============================
       RECENT LEADS
    =============================== */
    $recentLeadsPage = max(1, (int)($_GET['leads_page'] ?? 1));
    $offsetLeads = ($recentLeadsPage - 1) * $itemsPerPage;

    $stmt = $pdo->prepare("
        SELECT l.id, l.customer_name, l.status, l.created_at, p.name AS partner_name
        FROM leads l
        JOIN partners p ON l.partner_id = p.id
        WHERE l.status IN ('New','Open','Attempted to contact')
        ORDER BY l.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offsetLeads, PDO::PARAM_INT);
    $stmt->execute();
    $recentLeads = $stmt->fetchAll();
    $totalLeadsCount = (int)$pdo->query("
        SELECT COUNT(*) FROM leads 
        WHERE status IN ('New','Open','Attempted to contact')
    ")->fetchColumn();

    /* ===============================
       RECENT ORDERS
    =============================== */
    $recentOrdersPage = max(1, (int)($_GET['orders_page'] ?? 1));
    $offsetOrders = ($recentOrdersPage - 1) * $itemsPerPage;

    $stmt = $pdo->prepare("
        SELECT 
            o.id,
            o.order_reference,
            o.status,
            o.order_date,
            o.total_amount,
            p.name AS partner_name
        FROM orders o
        JOIN products pr ON o.product_id = pr.id
        JOIN partners p ON pr.partner_id = p.id
        WHERE o.status IN ('Pending','Processing')
        ORDER BY o.order_date DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offsetOrders, PDO::PARAM_INT);
    $stmt->execute();
    $recentOrders = $stmt->fetchAll();
    $totalOrdersCount = (int)$pdo->query("
        SELECT COUNT(*) FROM orders 
        WHERE status IN ('Pending','Processing')
    ")->fetchColumn();

    /* ===============================
       TREND DATA
    =============================== */
    $stmt = $pdo->query("
        SELECT 
            DATE(order_date) as date,
            SUM(total_amount) as sales,
            SUM(commission) as commission
        FROM orders
        WHERE order_date >= NOW() - INTERVAL 30 DAY
        GROUP BY DATE(order_date)
        ORDER BY date ASC
    ");
    $trendData = $stmt->fetchAll();
    $salesTrendData = $trendData;
    $commissionTrendData = $trendData;

    /* ===============================
       STATUS DISTRIBUTION
    =============================== */
    $leadStatusData = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM leads 
        GROUP BY status
    ")->fetchAll();

    $orderStatusData = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM orders 
        GROUP BY status
    ")->fetchAll();
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

// Pagination rendering helper
function renderPagination($currentPage, $totalItems, $itemsPerPage, $tableId, $pageParam)
{
    $totalPages = ceil($totalItems / $itemsPerPage);
    if ($totalPages <= 1) return '';
    $html = '<div class="pagination" data-table="' . htmlspecialchars($tableId) . '" data-page-param="' . htmlspecialchars($pageParam) . '">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = ($i == $currentPage) ? 'active' : '';
        $html .= "<button class='pagination-btn $active' data-page='$i'>$i</button> ";
    }
    $html .= '</div>';
    return $html;
}
?>

<!-- ===========================
     DASHBOARD HTML
=========================== -->
<?php include '../includes/header.php'; ?>
<h1><?= htmlspecialchars($pageTitle) ?></h1>
<p><?= htmlspecialchars($pageDescription) ?></p>

<!-- ==========================
     DASHBOARD KPI SECTION
     ========================== -->

<section class="dashboard-kpis-container">

    <!-- Top KPIs -->
    <div class="dashboard-kpis">
        <div class="kpi-card primary">
            <h4>Total Products</h4>
            <p><?= number_format($stats['totalProducts']) ?></p>
            <span class="kpi-subtext">Current Inventory</span>
        </div>
        <div class="kpi-card success">
            <h4>Average Price</h4>
            <p><?= formatCurrency($stats['averagePrice']) ?></p>
            <span class="kpi-subtext">Per Product</span>
        </div>
        <div class="kpi-card warning">
            <h4>Recent Additions (7d)</h4>
            <p><?= number_format($recentProductsCount) ?></p>
            <span class="kpi-subtext">New Products</span>
        </div>
        <div class="kpi-card danger">
            <h4>Out of Stock</h4>
            <p><?= number_format($stats['outOfStock']) ?></p>
            <span class="kpi-subtext">Needs Attention</span>
        </div>
    </div>

    <!-- Partners & Sales -->
    <div class="dashboard-kpis">
        <div class="kpi-card primary">
            <h4>Total Partners</h4>
            <p><?= html($stats['totalPartners']) ?></p>
            <span class="kpi-subtext">As of today</span>
        </div>
        <div class="kpi-card success">
            <h4>Total Sales</h4>
            <p><?= formatCurrency($stats['totalSales']) ?></p>
            <span class="kpi-subtext">This Month</span>
        </div>
        <div class="kpi-card info">
            <h4>Total Agents</h4>
            <p><?= html($stats['totalAgents']) ?></p>
            <span class="kpi-subtext">Active</span>
        </div>
        <div class="kpi-card warning">
            <h4>Total Leads</h4>
            <p><?= html($stats['totalLeads']) ?></p>
            <span class="kpi-subtext">Generated</span>
        </div>
    </div>

    <!-- Additional Metrics -->
    <h2 class="section-title">Additional Metrics</h2>
    <div class="dashboard-kpis">
        <div class="kpi-card success">
            <h4>Total Commission</h4>
            <p><?= formatCurrency($stats['totalCommission']) ?></p>
        </div>
        <div class="kpi-card info">
            <h4>Conversion Rate</h4>
            <p><?= $stats['conversionRate'] ?>%</p>
        </div>
        <div class="kpi-card primary">
            <h4>New Partners (7d)</h4>
            <p><?= number_format($stats['newPartners7']) ?></p>
        </div>
        <div class="kpi-card warning">
            <h4>New Leads (7d)</h4>
            <p><?= number_format($stats['newLeads7']) ?></p>
        </div>
        <div class="kpi-card success">
            <h4>New Orders (7d)</h4>
            <p><?= number_format($stats['newOrders7']) ?></p>
        </div>
        <div class="kpi-card info">
            <h4>Sales (30d)</h4>
            <p><?= formatCurrency($stats['sales30']) ?></p>
        </div>
        <div class="kpi-card primary">
            <h4>Commission (30d)</h4>
            <p><?= formatCurrency($stats['commission30']) ?></p>
        </div>
    </div>
</section>

<!-- Charts Overview -->
<h3>Charts Overview</h3>
<canvas id="overviewChart" style="height: 300px;"></canvas>

<!-- Additional sections for Top Performers, Recent Leads & Orders, Trend Charts, Status Charts, Funnel would go here -->
<?php include '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('overviewChart').getContext('2d');
    const overviewChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Partners', 'Agents', 'Leads', 'Orders'],
            datasets: [{
                label: 'Count',
                data: [<?= $stats['totalPartners'] ?>, <?= $stats['totalAgents'] ?>, <?= $stats['totalLeads'] ?>, <?= $stats['totalOrders'] ?>],
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>


<!-- Top Performers, Recent Leads & Orders, Trend Charts, Status Charts, Funnel -->
<!-- Similar to your previous HTML, just ensure all tables have proper IDs:
     top-partners-table, top-agents-table, top-products-table,
     recent-leads-table, recent-orders-table -->

<!-- Sales & Commission Trend Charts -->
<script>
    const salesCtx = document.getElementById('salesTrendChart')?.getContext('2d');
    if (salesCtx) {
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: [<?php foreach ($salesTrendData as $d) {
                                echo "'" . date('M j', strtotime($d['date'])) . "',";
                            } ?>],
                datasets: [{
                    label: 'Sales',
                    data: [<?php foreach ($salesTrendData as $d) {
                                echo (float)$d['sales'] . ',';
                            } ?>],
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    const commissionCtx = document.getElementById('commissionTrendChart')?.getContext('2d');
    if (commissionCtx) {
        new Chart(commissionCtx, {
            type: 'line',
            data: {
                labels: [<?php foreach ($commissionTrendData as $d) {
                                echo "'" . date('M j', strtotime($d['date'])) . "',";
                            } ?>],
                datasets: [{
                    label: 'Commission',
                    data: [<?php foreach ($commissionTrendData as $d) {
                                echo (float)$d['commission'] . ',';
                            } ?>],
                    borderColor: 'rgba(255, 159, 64, 1)',
                    backgroundColor: 'rgba(255, 159, 64, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
</script>

<!-- Lead Conversion Funnel -->
<script>
    const funnelCtx = document.getElementById('conversionFunnelChart')?.getContext('2d');
    if (funnelCtx) {
        new Chart(funnelCtx, {
            type: 'bar',
            data: {
                labels: ['New Leads (7d)', 'Total Leads', 'Converted Orders'],
                datasets: [{
                    label: 'Count',
                    data: [<?= (int)$stats['newLeads7'] ?>, <?= (int)$stats['totalLeads'] ?>, <?= (int)$stats['totalOrders'] ?>],
                    backgroundColor: ['#007bff', '#17a2b8', '#28a745'],
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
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
    }
</script>

<!-- Status Distribution Charts -->
<script>
    const leadStatusCtx = document.getElementById('leadStatusChart')?.getContext('2d');
    if (leadStatusCtx) {
        new Chart(leadStatusCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($leadStatusData as $d) {
                                echo "'" . htmlspecialchars($d['status']) . "',";
                            } ?>],
                datasets: [{
                    data: [<?php foreach ($leadStatusData as $d) {
                                echo $d['count'] . ',';
                            } ?>],
                    backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }

    const orderStatusCtx = document.getElementById('orderStatusChart')?.getContext('2d');
    if (orderStatusCtx) {
        new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($orderStatusData as $d) {
                                echo "'" . htmlspecialchars($d['status']) . "',";
                            } ?>],
                datasets: [{
                    data: [<?php foreach ($orderStatusData as $d) {
                                echo $d['count'] . ',';
                            } ?>],
                    backgroundColor: ['#17a2b8', '#ffc107', '#28a745', '#dc3545', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }
</script>